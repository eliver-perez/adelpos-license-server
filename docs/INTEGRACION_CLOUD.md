# Licencias en ADEL POS Cloud — guía de orientación

Para el proyecto **ADEL POS Cloud**, el servicio en la nube de AD-EL POS. La nube **solo verifica** licencias: con la licencia que le entrega cada instalación vinculada, decide si la función `cloud` está activa. No emite ni modifica licencias y no habla con el servidor de licencias (contrato §1 y §10.1).

**No sustituye al contrato.** Las reglas están en [`CONTRATO_LICENCIAS_ADEL_POS.md`](CONTRATO_LICENCIAS_ADEL_POS.md), **versión 1.1** (SHA-256 `bb0e1cfed215ec58d7b63fa1535ff3c66ee62c1266caba00e67aa6370edf0341`). Si esta guía y el contrato difieren, manda el contrato. Ningún proyecto cambia el contrato por su cuenta: una incompatibilidad se registra como propuesta para la versión siguiente.

La integración en el servidor Go del restaurante tiene su propia guía: [`INTEGRACION_ADEL_POS.md`](INTEGRACION_ADEL_POS.md).

---

## 1. Qué leer del contrato

| Sección | Para qué sirve en la nube |
| --- | --- |
| §1 Responsabilidades | Qué hace ADEL POS Cloud y qué no. |
| §2 Identificadores | La identidad de una instalación es el par `server_id` + `installation_public_key`. |
| §3 Formatos y criptografía | JWS Compact, encabezado exacto, `typ` y entornos de firma `test` y `production`. |
| §4 Contenido de la licencia | Los campos, con `features` y `feature_terms`, y la compatibilidad entre 1.0 y 1.1. |
| §4.1 Funciones y sus condiciones | **La regla que decide.** Las cuatro condiciones de «función activa». |
| §10 Verificación | Las comprobaciones 1 a 4, las mismas que hace AD-EL POS. |
| §10.1 Verificación en ADEL POS Cloud | Lo propio de la nube: llaves, destinatario, revisión, hora y retiro anticipado. |
| §11.5 ADEL POS Cloud | De dónde salen `source`, `until` y `grace_days` (por plan o como agregado). Es del servidor de licencias: la nube no lo recalcula. |
| §12 Privacidad y seguridad | Los datos que se envían a la nube nunca pasan por el servidor de licencias. |
| §13 Archivos de prueba | Los casos para probar la verificación. |
| §15 Fuera de V1.1 | Lo que no existe todavía, como la consulta directa al servidor de licencias. |

---

## 2. Llaves públicas, por entorno

La nube confía **solo en las llaves públicas de su propio entorno** (§10.1):

| Nube | Confía en | De dónde salen |
| --- | --- | --- |
| De pruebas | Solo las llaves `test` | La exportación de `licensing.sicrat.com` (el servidor de pruebas) |
| De producción | Solo las llaves `production` | La exportación del servidor de licencias de producción (todavía no existe) |
| Pruebas automáticas de la nube | Solo las de los archivos de prueba | `signing_keys` de `contracts/v1/fixtures/vectors.json`, con semillas públicas |

- Una licencia de prueba nunca funciona en la nube de producción, y al revés (§3).
- Las llaves de los archivos de prueba son públicas: ninguna nube real confía en ellas.

**Cómo se exportan.** En cada servidor de licencias, el propietario exporta las llaves públicas de su entorno con `bin/signing-key.php --action=export`. En `licensing.sicrat.com`:

```sh
cd /srv/adelpos-license/app
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/signing-key.php --action=export | sudo tee /srv/adelpos-license/shared/llaves-publicas-test.json
```

Es la misma exportación que usa AD-EL POS (`DEPLOY_UBUNTU_24_04.md`, paso 8). El resultado es público:

```json
{
    "environment": "test",
    "keys": [
        { "kid": "adelpos-test-202611-1", "environment": "test", "public_key": "base64url de 32 bytes" }
    ]
}
```

- Guarda **todas** las llaves de la exportación, cada una con su `kid`: la activa, las preparadas y las anteriores. Así las licencias firmadas con una llave anterior siguen valiendo.
- Comprueba que el `environment` de la exportación sea el de tu nube antes de cargarla.
- **Al rotar la llave**, la nube también tiene que confiar en la llave nueva antes de que el propietario la active, igual que AD-EL POS: si no, rechazaría las licencias firmadas con ella.

---

## 3. Reglas de verificación (§10.1)

La nube verifica la licencia que le entrega una instalación vinculada con **las mismas comprobaciones 1 a 4 de la §10**, con estas precisiones:

1. **Encabezado y firma.** El encabezado exacto `{"alg":"EdDSA","kid":"<kid>","typ":"adelpos-lic+jws"}`, un `kid` de confianza **para el entorno de la nube** y una firma Ed25519 válida. Un desbloqueo de hora (`adelpos-unlock+jws`) nunca pasa como licencia (§3).
2. **Contenido.** Cumple la §4; `product_id` es `adel_pos`; `environment` es el entorno de la llave que firmó.
3. **Destinatario.** `server_id` e `installation_public_key` son exactamente los de **la instalación vinculada**.
4. **Revisión.** La nube guarda la licencia con la `license_revision` **más alta por `license_id`** y rechaza las menores. Una revisión igual solo se acepta si es idéntica byte por byte (§10). **No usa `issued_at` para ordenar.**

Con la licencia aceptada, **decide con la regla de «función activa» de la §4.1 y la hora de su propio servidor**: no con la hora de la instalación ni con el `issued_at` de la licencia. El reloj del servidor de la nube debe estar sincronizado.

Lo que la nube **no** hace: no recalcula fechas, cobros ni tolerancias (§11.5 es del servidor de licencias), no calcula la «última hora confiable» de una instalación (§5.6 es de AD-EL POS) y no acepta desbloqueos de hora.

---

## 4. Evaluar `cloud` con el verificador de referencia

La base es el **verificador de referencia de la etiqueta `v1.1.0`**, en `contracts/v1/verify/` (§13: «es la base para la integración de AD-EL POS y para la verificación en ADEL POS Cloud»). Es código de referencia en Go, sin dependencias externas: se puede copiar y adaptar. Copia `contracts/v1/` desde esa etiqueta, sin cambios, y anota de dónde salió.

```go
verifier := Verifier{
	Environment:  "test",                                // el entorno de esta nube
	Keys:         trustedKeys,                           // solo las llaves de ese entorno, por kid
	Installation: Installation{ServerID: linked.ServerID, PublicKey: linked.PublicKey},
}
// accepted: la revisión más alta guardada para ese license_id (número y SHA-256), o nil si no hay.
license, err := verifier.Verify(jws, accepted)
if err != nil {
	// Rechazada: se conserva la licencia guardada y se decide con ella (sección 5).
	return
}
result := EvaluateFeature(license, "cloud", time.Now().UTC())
// result.Active dice si acepta los envíos; result.Reason, qué condición lo decidió.
```

`EvaluateFeature` aplica las cuatro condiciones de la §4.1:

| Condición | Si no se cumple, `Reason` es |
| --- | --- |
| 1. La licencia es válida y su `license_status` es `active` | `license_revoked` (también las revisiones de cierre: liberada, transferida o revocada) |
| 2. Su estado temporal, **con la hora de la nube**, es vigente o tolerancia | `license_expired` |
| 3. `cloud` está en `features` con `true` y en `feature_terms` con una condición bien formada | `not_in_features`, `without_terms` o `malformed_terms` |
| 4. `ahora < until + grace_days × 86 400 s` | `expired` |

Activa, `Reason` es `active` (antes de `until`) o `grace` (en su tolerancia).

- Una licencia `"1.0"` no trae condiciones: `cloud` queda inactiva (`without_terms`).
- Un problema dentro de `feature_terms` no rechaza la licencia: solo deja inactiva la función (§4).
- `source` (`plan` o `addon`) es informativo: no cambia la decisión (§4.1).
- La nube pregunta solo por `cloud` e ignora las demás claves de `features`.

Para probarlo, los casos de `feature_cases` de `vectors.json` traen el instante exacto (`now`, que en la nube es la hora de su servidor) y el resultado esperado de cada condición.

---

## 5. Qué hacer en cada caso

| Llega | Qué hace la nube |
| --- | --- |
| Una revisión **mayor** que la guardada, válida para la instalación vinculada | La guarda en lugar de la anterior y decide con ella. Puede traer `cloud` o ya no traerla (por ejemplo, porque se quitó el agregado). |
| La **misma** revisión, idéntica byte por byte | Nada cambia. |
| Una revisión **menor**, o igual con otro contenido | **La rechaza** y conserva la guardada (§10, comprobación 4). No usa `issued_at` para decidir cuál es más nueva. |
| Una licencia de **otro destinatario** (otro `server_id` u otra llave) | **La rechaza** y conserva la guardada (comprobación 3). No es de esa instalación. |
| Una licencia con un `kid` desconocido, de otro entorno o con la firma alterada | **La rechaza** (comprobaciones 1 y 2). |
| La revisión de cierre de la instalación vinculada (`revoked`) | La acepta si es mayor: `cloud` queda inactiva (condición 1). |

**Transferencias.** Cuando una licencia se transfiere, pasa a **otra instalación**: otra computadora, con otro `server_id` y otra llave (§2 y §8.4).

- La revisión de la computadora nueva es de otro destinatario: la nube la rechaza mientras siga vinculada la computadora anterior.
- **Para seguir enviando datos, hay que volver a vincular** la computadora nueva. Cómo se vincula lo define el proyecto de la nube (§15).
- Ya vinculada, la nube acepta su revisión: el contador de revisiones es de la licencia, no de la computadora, y la de la computadora nueva es mayor que las de la anterior (§4 y §8.4).
- La función y sus condiciones se conservan al transferir: la computadora nueva trae el mismo `until` (§11.5, «Transferencias»).
- La computadora anterior, cuando consulte, recibe su cierre `revoked` / `transferred`: si se lo entrega a la nube, `cloud` queda inactiva para ella.

**Renovaciones y pagos.** Una renovación o un pago del agregado firman una revisión con un `until` posterior, pero la nube solo la conoce cuando la instalación se la entrega. AD-EL POS la consulta poco antes de que venza el `until` de `cloud` (§8.5; `INTEGRACION_ADEL_POS.md`, sección 6.4). La tolerancia de la función (`grace_days`) da margen.

---

## 6. Limitación: el retiro anticipado

Si a una licencia se le quita `cloud` antes de su `until` (por ejemplo, el propietario quita el agregado, §11.5), la nube **sigue aceptando envíos** hasta que:

- reciba una revisión mayor sin la función, o
- se cumpla la condición de la que ya tiene: `until` + `grace_days`.

**Es una limitación aceptada del contrato** (§10.1 y §11.5): lo más que se pierde es un mes. No es un defecto de la nube y no se resuelve consultando al servidor de licencias (sección 7).

Por la misma razón, la nube conoce una revocación o una transferencia solo cuando recibe la revisión que la contiene. Mientras tanto decide con la que tiene, y la condición de `cloud` pone el tope.

---

## 7. Fuera de V1.1

- **Una consulta directa de la nube al servidor de licencias** queda fuera de esta versión (§10.1 y §15). La API en línea (§8) es de las instalaciones de AD-EL POS: cada operación exige la prueba de posesión con la llave privada de la instalación.
- El contrato entre AD-EL POS y ADEL POS Cloud (la vinculación y el envío de datos) le corresponde al proyecto de la nube (§15).
- Los reembolsos del agregado (§15).

---

## 8. Qué probar

**Con los archivos de prueba** (`contracts/v1/fixtures/vectors.json`, con las llaves de prueba):

| Casos | Qué comprueban en la nube |
| --- | --- |
| `feature_cases` | La regla de «función activa» en instantes exactos: activa, en tolerancia, vencida, licencia vencida o revocada con `cloud` vigente, claves sin pareja y condiciones mal formadas |
| `feature_licenses`, `feature_edge_licenses` y `feature_negative_licenses` | Qué licencias 1.1 se aceptan y cuáles se rechazan por completo |
| `negative_licenses` | `kid` desconocido, llave de prueba presentada como de producción, entorno distinto, otra instalación, otro producto, revisión menor |
| `revision_cases` | La revisión que nunca retrocede, incluidas las de una transferencia |
| `unlock_cases` | Un desbloqueo de hora presentado como licencia se rechaza |

**Contra `licensing.sicrat.com`**, con la nube de pruebas (solo llaves `test`) y una versión de desarrollo de AD-EL POS:

| # | Prueba | Resultado esperado |
| --- | --- | --- |
| 1 | Vincular la instalación sin ADEL POS Cloud en su licencia | Licencia aceptada; `cloud` inactiva (`not_in_features`) |
| 2 | El propietario activa el agregado (o un plan que la incluye); AD-EL POS consulta y entrega la revisión | Revisión mayor aceptada; `cloud` activa |
| 3 | Entregar otra vez una revisión anterior | Rechazada; sigue la guardada |
| 4 | El propietario quita el agregado; AD-EL POS entrega la revisión nueva | `cloud` inactiva desde ese momento |
| 5 | No entregar esa revisión | La nube sigue aceptando envíos hasta `until` + `grace_days` (sección 6) |
| 6 | Transferir la licencia a otra computadora y entregar su revisión | Rechazada hasta vincular la computadora nueva; ya vinculada, aceptada y con el mismo `until` |
| 7 | Revocar la licencia en el panel; la instalación entrega su cierre | `cloud` inactiva (`license_revoked`) |
| 8 | Entregar una licencia firmada con una llave de otro entorno | Rechazada |

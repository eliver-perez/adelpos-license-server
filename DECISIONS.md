# Decisiones — Servidor de licencias de AD-EL POS

Registro de las decisiones que dan forma a este repositorio. El detalle de cada cambio, con sus pruebas, está en [AVANCE.md](AVANCE.md). Las reglas técnicas del producto están en el contrato [docs/CONTRATO_LICENCIAS_ADEL_POS.md](docs/CONTRATO_LICENCIAS_ADEL_POS.md).

**Prioridad:**
1. las decisiones del propietario;
2. el contrato;
3. las especificaciones de cada etapa.

---

## 1. Procedencia

Este servidor deriva del servidor de licencias de **AIDEX**. Es la única mención de ese producto en el código y la documentación, junto con la guía de despliegue, que indica que ambos conviven en el mismo VPS.

| Dato | Valor |
| --- | --- |
| Fecha de la copia | 2026-11-16 |
| Commit de origen | `ef537cde356c101e56349bb45cba6e5769fb681c` (2026-11-03) |
| SHA-256 de `composer.lock` de origen | `7f996783b79412c73ad00d23e5354a5141517ca93da5d294370f353aab9f1730` |
| Primer commit de este repositorio | `3c0c87b` «Copia base desde AIDEX (sin secretos ni artefactos)» |

- **Qué se copió:** solo una lista de permitidos (código, plantillas, migraciones, CLI, despliegue, contrato heredado, pruebas y siete documentos).
- **Qué no se copió:** configuración local, datos (`var/`), dependencias instaladas, logos, documentación histórica ni las pruebas que dependían del cliente de origen.
- **Uso del commit raíz:** conserva la cadena de migraciones original. `tests/Integration/InitialSchemaTest.php` la lee de ahí para comprobar la equivalencia del esquema.

## 2. Contrato

| Documento | Versión | SHA-256 |
| --- | --- | --- |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` | **V1.1 con su revisión editorial**, vigente: adoptada el 2026-12-02 al empezar la etapa 7 (Fase 0). Es el contenido de `CONTRATO_LICENCIAS_ADEL_POS_v6.md`, sin cambios, con el nombre de siempre en el repositorio. **Sus cambios respecto de la 1.0 están en su Anexo B** (B1 a B10) y **los de la revisión editorial, en su Anexo C** (C1 a C10). No cambia el formato firmado ni la API | `4c9ca4f6fea4e35c2c09549d6772a9c3e807aa8a778e47a921faeedad4459ef0` |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` en la etapa 6 y la versión 1.1.0 | **V1.1**, adoptada el 2026-11-30 al empezar la etapa 6 (Fase 0): el contenido de `CONTRATO_LICENCIAS_ADEL_POS_v4.md`. Su revisión editorial la sustituye | `bb0e1cfed215ec58d7b63fa1535ff3c66ee62c1266caba00e67aa6370edf0341` |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` en las etapas 5 y la versión 1.0.0 | **V1.0 definitiva**, adoptada el 2026-11-17 al empezar la etapa 5 (Fase 0): el contenido de `CONTRATO_LICENCIAS_ADEL_POS_v3.md`. La V1.1 la sustituye y es compatible hacia atrás | `e3435f16e27e11c85ac263ef2accfa72aad07cf30dbcdee0a0b8b22326314058` |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` hasta la etapa 4 | Borrador inicial del 16 de noviembre de 2026, que la V1.0 definitiva sustituye | `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb` |

**La V1.1 es el contrato vigente desde la etapa 6.** Las licencias nuevas se firman con `schema_version: "1.1"` y el campo `feature_terms`; una instalación que solo conoce la 1.0 las acepta igual (contrato §4, «Compatibilidad entre 1.0 y 1.1»). Los cambios (la función `cloud` y sus condiciones, las reglas de cobro de ADEL POS Cloud, el estado «hora no confiable», el desbloqueo `.unlock`, los cupos por terminal, el formato del código comercial, el `server_time` del desafío, el `409 REQUEST_CONFLICT` antes de verificar la prueba y los archivos de prueba nuevos) están en el **Anexo B** del contrato. **No se edita**: una ambigüedad se registra como consulta al propietario.

**Revisión editorial de la V1.1 (etapa 7).** Sigue siendo la V1.1: las licencias siguen firmando `schema_version: "1.1"` y ni el formato firmado ni la API cambian. Su **Anexo C** corrige la contradicción sobre una `source` desconocida (C1), define la condición bien formada (C2), corrige la cita de «§10.2» (C3), precisa dos reglas del agregado ADEL POS Cloud (C4: no se vende mientras la licencia conserve la función por plan; C5: su fecha de pago la limitan los pagos del agregado) y recoge los cuatro puntos de la primera revisión de la Fase 0 (C6 a C10), dos de ellos tal como ya hacía el servidor (C7 y C8). Se adoptó después de una revisión completa (AVANCE, E7-0.2).

**Historia de la V1.0.** La V1.0 definitiva incorpora las 37 aclaraciones registradas durante las etapas 2 a 4 (secciones 9 y 15) y no cambia el formato firmado: las licencias siguen llevando `schema_version: "1.0"`. **No se edita.** Desde la etapa 5 una ambigüedad se registra como consulta al propietario, y cualquier cambio espera a la versión 1.1.

Las **decisiones comerciales del propietario** están en la **sección 14 del contrato**. Hasta la etapa 4, el borrador inicial las numeraba así:

1. licencia atada al servidor Go del restaurante;
2. sin comunicación periódica obligatoria;
3. suscripciones en meses de calendario;
4. reglas de renovación;
5. tolerancia de 5 días;
6. periodos de prueba;
7. perpetua con 0, 6 o 12 meses de actualizaciones;
8. transferencia por autoservicio;
9. planes básico, elemental y premium;
10. qué se permite al vencer;
11. tabla de estados;
12. `licensing.sicrat.com` solo para pruebas.

**En la etapa 1 no se implementan.** El motor de licencias heredado sigue activo y está marcado para reemplazarse en las etapas 2 a 4 (sección 6).

## 3. Decisiones del propietario durante la etapa 1

Todas son del 2026-11-16.

| # | Decisión |
| --- | --- |
| 1 | Versiones del VPS: **PHP 8.3.6, MySQL 8.0.46 (`8.0.46-0ubuntu0.24.04.5`), Nginx 1.24.0**, Ubuntu 24.04. El código se mantiene compatible con ellas. |
| 2 | Paquete Composer `adelpos/license-server` y paquete npm **`@adelpos/license-server`**: npm no acepta el nombre sin `@`. |
| 3 | Corregir en la Fase 1, en un commit propio, la incompatibilidad de los respaldos con MySQL 8.0 (sección 5, punto 1). |
| 4 | **Ningún nombre del producto anterior** en código, plantillas, pruebas ni configuración, y no dejarlos para fases posteriores. Por eso la marca se adelantó a la Fase 3 y el marcador de herencia no nombra el producto anterior (sección 6). |
| 5 | **Logos** de `logos-adelpos/`, usados **sin modificar sus bytes**:<br>• sin versiones verticales; donde había una, va el horizontal claro sobre fondo claro y el oscuro sobre fondo oscuro;<br>• constancias PDF con el logo claro;<br>• `icon.png` como ícono de pestaña. |
| 6 | En lo no previsto: «haz lo que creas necesario, es un proyecto nuevo». Las decisiones técnicas de la sección 5 se tomaron bajo esta indicación. |

## 4. Esquema de base de datos

- **Esquema inicial en una sola migración:** `database/migrations/001_esquema_inicial.sql`. Las migraciones `002` en adelante son de la etapa 2 (sección 10). Equivale al esquema final de la cadena heredada 001-007, sin sus datos ni sus pasos de historia: catálogo del producto anterior, migración de identidad y relleno de datos.
- **Endurecimiento:** `license_credentials.credential_encrypted` y `code_format` son `NOT NULL`. **Motivo:** no existen credenciales anteriores al formato 3-4-4-4, que exige la copia protegida del código. Es la única diferencia que admite la prueba de equivalencia.
- **Datos iniciales:**
  - el producto `adel_pos` («AD-EL POS»), **sin módulos**, que coincide con `features: {}` del contrato;
  - la fila de `security_state` y la cabeza de auditoría.

  Los planes iniciales se crean en la etapa 2 (migración `003`); su editor y sus reglas, en la etapa 3.
- **Sin cambios en el migrador.** Conserva el control por checksum, el bloqueo y la verificación de integridad. El nombre del bloqueo respeta el límite de 64 caracteres de MySQL.

## 5. Decisiones técnicas de la etapa 1

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | Los respaldos ya no pasan `--no-login-paths` a `mysql`/`mysqldump`; los ejecutan con `MYSQL_TEST_LOGIN_FILE` apuntando a una ruta inexistente y sin otras variables de entorno. | Los clientes de MySQL 8.0 no aceptan esa opción. Se comprobó con 8.0.46 que leen `~/.mylogin.cnf` aun con `--defaults-file` y que esta variable lo impide. |
| 2 | Nombres de bloqueo de MySQL de hasta 64 caracteres: el hash de migraciones va truncado a 32 hexadecimales, y el bloqueo de restauración usa un hash del nombre de la base. | Con el prefijo `adelpos-license-` el nombre anterior superaba el límite. |
| 3 | Contextos HKDF unificados bajo `adelpos-license/…/v1`. `Crypto` reserva el propósito `offline-evidence`. | Sin esa reserva, un registro con ese propósito derivaría la misma llave que la evidencia sin internet. |
| 4 | `bin/check-secrets.php` revisa el índice de git y los archivos nuevos. Acepta las semillas públicas de prueba solo si derivan exactamente del prefijo público. | Requisito de la etapa: revisión antes de cada commit. Los archivos de prueba del contrato contienen semillas públicas a propósito. |
| 5 | `bin/build-release.php` empaqueta solo archivos versionados de su lista. Aborta si aparece configuración local, `var/`, `.DS_Store` o una llave. | Antes recorría las carpetas del disco y habría incluido archivos locales; además buscaba documentos inexistentes. |
| 6 | Constancias PDF con el logo claro: su SHA-256 se verifica y se reduce **en memoria** a 812 px. Si el archivo falta, se muestra el nombre en texto. | El PNG completo agregaba unos 300 KB a cada constancia guardada (324 KB contra 74.5 KB). El archivo original no se modifica. |
| 7 | Folio de constancias con prefijo `ADELPOS-`. | El prefijo anterior era la abreviatura del producto de origen. |
| 8 | Las pruebas y los archivos de prueba del contrato usan un producto sintético: `producto_prueba`, con módulos `prueba_a` a `prueba_e` y una dependencia `prueba_e → prueba_a`. | El catálogo del producto anterior desaparece. Los nombres conservan el orden alfabético de los anteriores. |
| 9 | Se quitaron de `CatalogService` las reglas fijas del catálogo anterior. | Solo aplicaban a un producto que ya no existe. |
| 10 | Se eliminaron las pruebas de rutas de actualización de la historia anterior. Las sustituye `InitialSchemaTest`, que incluye pruebas genéricas del migrador. | Con un esquema inicial único esas rutas no existen. El detalle está en AVANCE.md, Fase 3. |
| 11 | Textos visibles en español claro: «sin internet», «en línea» y «verificación en dos pasos», y todas las operaciones de auditoría con etiqueta (`AuditLabelsTest`). | Requisito de la etapa. |
| 12 | Pruebas del panel con Playwright, usando el Chrome del equipo, instalado con `npm ci --ignore-scripts`. `tests/run-panel-tests.php` garantiza la limpieza. | Ejecutarlas sin dejar bases, usuarios ni configuraciones de prueba. |
| 13 | Se corrigió la prueba de renovación sin internet: el panel lee las fechas en `America/Monterrey` y firma en UTC. | Defecto heredado: la conversión entró después de la última actualización de la prueba. El código no cambió. |

## 6. Herencia temporal (cerrada en la etapa 2)

En la etapa 1 el motor de licencias recibido siguió activo, sin cambios de lógica. Cada regla fija en el código llevaba un comentario marcador de herencia, con la forma «(marcador): se reemplaza en etapa 2–4 según CONTRATO_LICENCIAS_ADEL_POS.md (regla)». La especificación pedía un marcador que nombraba el producto de origen; se cambió por la decisión 4 de la sección 3.

Las reglas marcadas eran cuatro: una instalación por licencia, tolerancia de 15 días, huella del equipo versión `'1'` y lista de límites. Sumaban 20 puntos, enumerados en AVANCE.md (etapa 1, Fase 4, y etapa 2, sección E2-0.2).

**La etapa 2 resolvió los 20.** La búsqueda del marcador ya no da resultados en el código, las plantillas, las migraciones, las pruebas ni los documentos de operación. Solo lo conservan AVANCE.md, que guarda el registro de las dos etapas, y la especificación de la etapa 2, que lo nombra.

Lo que queda para otras etapas se marca con `PENDIENTE etapa N:` y se lista con:

```sh
git grep -n "PENDIENTE etapa" -- src bin templates
```

## 7. Archivos de marca

Copiados sin modificar desde `logos-adelpos/` a `public/assets/brand/`. `ProductionHttpTest` comprueba que se sirven con estos SHA-256:

| Archivo | Uso | SHA-256 |
| --- | --- | --- |
| `adel-pos-tema-claro.png` | Fondos claros y constancias PDF | `fece00410137a618703c5921d2ce2aac5ef06227836b75505201e58125e05434` |
| `adel-pos-tema-oscuro.png` | Fondos oscuros: barra lateral y panel de acceso | `82e1a563a24ebe59fa3676fbb8cae430da4ddc263034583a0f40bbd985e29116` |
| `icon.png` | Ícono de pestaña | `241504ff0356a39044862474bf3b071d82418a20763f001ba5e2f6287804456c` |

Observación: `adel-pos-tema-oscuro.png` tiene píxeles blancos sueltos alrededor de «ADEL». Se usa tal cual.

## 8. Decisiones del propietario durante la etapa 2

Todas son del 2026-11-16, al cerrar la Fase 0. El detalle de cada consulta está en AVANCE.md, sección E2-0.5.

| # | Decisión |
| --- | --- |
| 1 | **Marcas de herencia dentro de `001_esquema_inicial.sql`:** se quitan solo esas dos líneas de comentario cuando una migración nueva reemplace su regla. El esquema no cambia. Es la única excepción a «la migración 001 no se modifica». |
| 2 | **Tres migraciones en lugar de una:** `002` en la Fase 1 (entornos de firma), `003` en la Fase 2 (modelo nuevo) y `004` en la Fase 4 (retira la huella, `license_limits` y las fechas heredadas, cuando el contenido deja de firmarlas). |
| 3 | **`product_id` fijo:** el esquema de la licencia fija `adel_pos` y el servidor no firma otro producto. Las pruebas pasan a `adel_pos`. |
| 4 | **`licensee_name`:** la razón social del cliente si está capturada; si no, el nombre comercial. |
| 5 | **HTTP de los errores de transporte:** se conservan 404, 405, 413 y 415 con `code: INVALID_REQUEST`, documentados en OpenAPI. |
| 6 | **Hora que no existe por un cambio de horario:** se usa el primer instante después del salto (lectura literal de la sección 5.1). |
| 7 | **Desactivar una activación que ya terminó:** responde 200 con su revisión de cierre, sea cual sea el motivo. `REVOKED` queda solo para `activate`. |
| 8 | Los criterios de AVANCE.md, sección E2-0.6, se aplican sin objeción. |
| 9 | **Código legible (2026-11-16):** el código no se ofusca ni se minifica. Se escribe con saltos de línea e indentación con tabuladores. Aplica a todo el código propio, existente y nuevo. |

## 9. Propuestas V1.1 del contrato

> **Nota de la etapa 5 (Fase 0).** Las «propuestas V1.1» n.º 1 a 37 de esta sección están **incorporadas en la V1.0 definitiva** del contrato, con la misma numeración en su anexo de trazabilidad. Las n.º 36 y 37 quedaron aprobadas como están implementadas (sección 17, decisión 1). El número 1.1 queda reservado para el primer cambio posterior; desde la etapa 5 las ambigüedades se registran como consultas al propietario.

Hasta la etapa 4, el contrato V1.0 (el borrador inicial) no se modificó. Estas aclaraciones quedaron propuestas para una V1.1; la lista completa, con su texto, está en AVANCE.md, sección E2-0.5.

| N.º | Sección | Aclaración | Estado |
| --- | --- | --- | --- |
| 1 | §2, §4 | `product_id` fijo en `adel_pos` también en el servidor | Aprobada (decisión 3) |
| 2 | §4 | Origen de `licensee_name` | Aprobada (decisión 4) |
| 3 | §8.7 | HTTP de los errores de transporte | Aprobada (decisión 5) |
| 4 | §5.1 | Hora inexistente por cambio de horario | Aprobada (decisión 6) |
| 5 | §8.6 | `deactivate` sobre una activación terminada | Aprobada (decisión 7) |
| 6 a 13 | §13, §8.7, §4, §11, §5.2, §9.1, §2 | Casos de renovación en la etapa 3, uso de `INCOMPATIBLE_SCHEMA`, `request_id` nulo, nombres de los planes, motivo de la liberación forzada, edición del periodo inicial, casos sin internet y formatos menores | Aplicadas sin objeción (decisión 8) |

**Propuestas encontradas al implementar las fases 4 a 8 de la etapa 2.** Se aplicaron con el criterio indicado para no detener el trabajo. **El propietario las aprobó el 2026-11-16** (sección 11, decisión 1). El detalle está en AVANCE.md, sección E2-9.4.

| N.º | Sección | Qué no queda definido | Criterio aplicado |
| --- | --- | --- | --- |
| 14 | §8.6 | La respuesta de desactivar fija `"status": "deactivated"`. No dice qué valor lleva cuando la activación ya había terminado por una transferencia o una revocación. | Siempre `deactivated`. El motivo real está en `status_reason` de la licencia firmada que viaja en la misma respuesta. |
| 15 | §9.1 | No dice si una solicitud `renew` o `deactivate` se atiende cuando la licencia fue revocada. | Se atiende y entrega la revisión de cierre: es la única forma de que una computadora sin internet se entere. Amplía la propuesta n.º 12. |
| 16 | §9.1, §3 | `created_at` de una solicitud: no fija los decimales ni si admite `+00:00`. | Solo UTC terminado en `Z`, con 0 a 9 decimales. Es un dato informativo: ninguna fecha de la licencia sale de él. |
| 17 | §4 | El contenido lleva `schema_version: "1.0"` y el cliente debe aceptar cualquier versión que empiece con `1.`. No dice cuál de las dos reglas va en el esquema publicado. | El esquema fija `1.0`, que es lo que el servidor firma. El verificador de referencia acepta cualquier `1.x`. |
| 18 | §3 | El servidor emite instantes con 6 decimales y el cliente acepta de 0 a 9. No dice cuál describe el esquema. | El esquema admite de 0 a 9; el servidor se exige 6 exactos antes de firmar. |
| 19 | §8.7 | La tabla no incluye el HTTP de una petición que llega sin TLS. La decisión 5 del propietario enumeró 404, 405, 413 y 415. | Se conserva `403` con `INVALID_REQUEST`, que ya existía. En producción Nginx no deja pasar HTTP. |
| 20 | §8.3 | Define «la misma instalación» como el mismo `server_id` y la misma llave. La especificación aclara el caso del mismo `server_id` con otra llave; no el de la misma llave con otro `server_id`. | Los dos casos son otra instalación: reciben `ACTIVATION_LIMIT`. |

**Propuestas de la etapa 3.** Las dos primeras son decisiones del propietario que amplían o precisan el contrato (sección 11). Se incorporan al contrato `_v2` al cerrar la etapa 4.

| N.º | Sección | Qué cambia | Estado |
| --- | --- | --- | --- |
| 21 | §11 | **Sustituye** la frase «aplica a licencias nuevas o en su siguiente renovación». Al renovar, la licencia conserva sus números: un cambio en el catálogo **nunca reduce** las licencias existentes, ni siquiera al renovar. Los aumentos del catálogo se aplican a las existentes solo si el propietario lo elige al guardar. Cómo avisar al cliente de los cambios de catálogo se decide después. | Decisión del propietario (sección 11, decisión 9) |
| 22 | §5.3, §5.4, §5.5, §11 | Reglas comerciales: precios opcionales en MXN y registro del monto cobrado, sin IVA ni facturas; mantenimiento de una perpetua solo por 12 meses; una prueba se convierte en cualquier tipo y plan; subir de plan con bonificación (suscripción) o pagando la diferencia (perpetua); bajar de plan al vencer lo pagado, y una perpetua no baja; cambios mixtos cupo por cupo. | Decisión del propietario (sección 11, decisiones 3 a 8) |

**Propuestas encontradas al implementar la etapa 3.** Se aplicaron con el criterio más conservador y coherente con el contrato para no detener el trabajo. **El propietario las resolvió el 2026-11-17, al empezar la etapa 4** (sección 13, decisiones 1 a 3). El detalle, con su alternativa, está en AVANCE.md, sección E3-9.4. La propuesta n.º 6 (casos de renovación en `contracts/v1/fixtures/` en la etapa 3) quedó cumplida en la Fase 8 de esa etapa.

| N.º | Sección | Qué no queda definido | Criterio aplicado en la etapa 3 | Estado |
| --- | --- | --- | --- | --- |
| 23 | §4, §5.3 | `period_starts_at` de una suscripción renovada. | La base de la renovación: el vencimiento anterior si pagó a tiempo, o la fecha de pago. En una renovación anticipada queda en el futuro hasta que termina el periodo anterior. | Aprobada, con una regla para el contrato `_v2`: un `period_starts_at` en el futuro es válido y el estado se calcula solo con `expires_at` (§5.6) |
| 24 | §5.3 | Límites de la fecha de pago. | No puede ser futura ni anterior al último pago registrado de la licencia. | Aprobada |
| 25 | §5.3, §9.1 | Registrar una renovación al aprobar un `renew` de una computadora que ya liberó la licencia. | Se rechaza: esa computadora recibe su cierre, y la renovación se registra desde el detalle de la licencia. | Aprobada |
| 26 | §4, §5.4 | `period_starts_at` de una prueba convertida en perpetua (§4 dice «la activación»; §5.4, «el nuevo periodo empieza en la fecha de pago»). | La fecha de pago de la conversión, desde la que se cuentan las actualizaciones. | Aprobada |
| 27 | Decisión 6 | Bonificación cuando el pago es anterior al inicio del periodo vigente (por ejemplo, después de una renovación anticipada). | Se acotaba al periodo: nunca más de lo pagado por él. | **Se adoptó la alternativa** (etapa 4, Fase 0): la bonificación suma la parte no consumida de **todos** los periodos pagados que no han terminado, incluidos el periodo en curso y el pagado por adelantado |
| 28 | Decisión 6 | «Monto pagado del periodo» cuando ese pago ya llevaba una bonificación. | El monto cobrado, sin sumar la bonificación anterior. | **Se adoptó la alternativa** (etapa 4, Fase 0): el valor del periodo es lo cobrado más la bonificación aplicada en ese pago |
| 29 | Decisiones 6 y 7 | Un cambio que no sube ningún cupo pero cambia el plan (mismos números u otra marca de personalizada). | En una suscripción se programa para el vencimiento; en una perpetua se rechaza. | Aprobada |
| 30 | §4, decisión 8 | Qué firma una licencia que espera la reducción de un cambio mixto. | El plan nuevo con `custom: false` y el número mayor de los cupos que bajan, hasta que la reducción se aplica. | Aprobada, con una regla para el contrato `_v2`: mientras espera su reducción, una licencia puede firmar cupos mayores que los de su plan, con `custom: false` |
| 31 | Decisión 6, §5.3 | Pagos registrados después del vencimiento. | Decide la fecha de pago: pagado antes del vencimiento es cambio de plan con bonificación; después, renovación con plan nuevo. Una reducción pura que se pide ya vencida es una renovación con plan nuevo y su cobro. | Aprobada |
| 32 | §5.2 | Si editar el periodo inicial registra un pago. | No registra ninguno: es una corrección antes de activar. | Aprobada |

**Propuestas de la etapa 4.** La especificación de la etapa fijó tres, y **el propietario las aprobó tal como están escritas** al encargar la etapa (sección 13, decisión 7). Las que aparezcan al implementar se agregan desde la n.º 36, con su alternativa, y quedan pendientes de su respuesta.

| N.º | Sección | Regla | Estado |
| --- | --- | --- | --- |
| 33 | §8.4 | `transfer` sin ninguna activación vigente hace una **activación normal**, que no cuenta como transferencia; si es la primera activación, calcula el primer periodo. Alternativa descartada: responder con un error y pedir a AD-EL POS que use `activate`. | Aprobada |
| 34 | §8.4, §9.1 | La transferencia también **se confirma sin internet**, al aprobar el `.licreq` de `renew` o `deactivate` de la computadora anterior: la solicitud firmada demuestra lo mismo que `refresh` o `deactivate` en línea. | Aprobada |
| 35 | §8.4 | **Liberación manual del contador** por el superadministrador, con motivo obligatorio y nueva autenticación, cuando la computadora anterior nunca va a volver a conectarse. La transferencia queda confirmada con la forma `manual` y el motivo, en la auditoría. | Aprobada |
| 36 | §8.4, §8.7 | Un código **retirado de una licencia revocada** (al revocar, el código vigente queda retirado). La especificación pone primero «código retirado → `LICENSE_NOT_FOUND`» y después «revocada → `REVOKED`», con lo que `REVOKED` nunca llegaría. **Criterio aplicado:** `REVOKED`, igual que `activate` desde la etapa 2. Mismo código, misma respuesta en las dos rutas. **Alternativa:** `LICENSE_NOT_FOUND` para los códigos que se retiraron antes de revocar (por un reemplazo de código). | Pendiente |
| 37 | §8.4, regla 5 | Si una transferencia hecha **exactamente** 12 meses de calendario antes (mismo día y misma hora local del cliente) cuenta para la alerta «más de una transferencia en 12 meses». **Criterio aplicado:** sí cuenta; la ventana es `[ahora − 12 meses, ahora]`, con su inicio incluido. Es lo más conservador para una alerta: avisar de más cuesta menos que no avisar. **Alternativa:** ventana `(ahora − 12 meses, ahora]`, sin el instante inicial. | Pendiente |

## 10. Decisiones técnicas de la etapa 2

### Fase 1 — Entornos de firma

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `LICENSE_ENVIRONMENT` no tiene valor por omisión. Sin ella no arranca el servidor ni ningún comando. | Nunca se firma en un entorno que nadie eligió. |
| 2 | `LICENSE_ENVIRONMENT=production` solo se acepta con `APP_ENV=production`. La combinación inversa sí se permite: `licensing.sicrat.com` usa `APP_ENV=production` con `LICENSE_ENVIRONMENT=test`. | Las llaves de producción no deben usarse con las facilidades de desarrollo (HTTP local, cookie sin prefijo, sin revisión de permisos). No lo pedía la especificación. |
| 3 | Las semillas públicas de prueba se rechazan con `LICENSE_ENVIRONMENT=production` y también con `APP_ENV=production`. | La segunda condición era la regla de la etapa 1; así tampoco el servidor de pruebas desplegado puede firmar con llaves que cualquiera conoce. |
| 4 | Una base de datos pertenece a un solo entorno de licencias. Si la llave activa es de otro, el arranque se detiene. Por HTTP responde 503 sin explicar el motivo; el mensaje completo solo aparece en la terminal. | Evita que una licencia emitida en pruebas reciba después una firma de producción. El motivo no se muestra a quien no administra el servidor. |
| 5 | `SIGNING_KEY_DIR` sigue siendo la carpeta exacta de las llaves; no se le agrega el entorno. Por omisión es `var/keys/<entorno>`. La separación se comprueba con el registro: `generate` y `bin/preflight.php` rechazan una carpeta que contenga llaves registradas en otro entorno. | Los respaldos y la restauración dependen de esa ruta exacta (`keys/` dentro del archivo cifrado). La comprobación no necesita abrir ningún archivo privado. |
| 6 | Sin `--kid`, `generate` asigna `adelpos-test-AAAAMM-n` o `adelpos-prod-AAAAMM-n`. Se aceptan otros identificadores, salvo los que lleven la etiqueta del otro entorno. | El formato es el sugerido por la especificación; lo que se impide es una etiqueta engañosa. |
| 7 | La exportación es un documento JSON con `environment` y `keys`, y cada llave con `kid`, `environment` y `public_key`. Incluye las llaves preparadas, la activa y las anteriores, solo de propósito `license`. | AD-EL POS debe confiar en una llave antes de que se active y seguir verificando licencias firmadas con las anteriores. |
| 8 | `002_entornos_de_firma.sql` no convierte llaves de los entornos anteriores (`development`, `testing`): se detiene si existen. | No hay instalaciones con datos, y un archivo de llave declara su entorno: no se puede renombrar sin invalidarlo. |
| 9 | Sin dependencias nuevas de Composer en esta fase. | — |

### Fase 2 — Modelo de datos

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | La emisión pasa al modelo del contrato en esta fase: tipo, su condición propia (periodo, duración de la prueba o meses de actualizaciones), plan y cupos. No fija fechas. | El esquema nuevo no admite una licencia sin plan ni condiciones, y el contrato fija las fechas al activar (sección 5.2). |
| 2 | Renovación y mantenimiento se rechazan desde esta fase. Su código se eliminó; no quedó desactivado. Lo mismo la ampliación de vigencia al aprobar una solicitud sin internet. | Dependían de las fechas escritas a mano. La especificación pide que no sigan funcionando con las reglas anteriores. |
| 3 | El panel recibe ya los ajustes que la emisión nueva hace necesarios: formulario con tipo, condición y plan; detalle sin el formulario de renovación, con «Disponible próximamente»; etiqueta «Prueba»; y «Empieza al activar» donde antes había una fecha. El resto de la Fase 8 no cambia: cupos personalizados en el formulario, selector de zona horaria, detalle completo y constancias. | Un formulario que pidiera fechas que el servidor ignora, o un botón que siempre falla, sería peor que adelantar esos ajustes. Así Playwright sigue pasando en cada fase. |
| 4 | Las restricciones `CHECK` de las condiciones y del periodo comparan primero con `IS NULL` o `IS NOT NULL`. | En MySQL una restricción con resultado nulo se da por válida: sin esa comparación, una perpetua sin meses de actualizaciones pasaría. |
| 5 | Los cupos son `SMALLINT` con signo y una restricción de 0 a 999. | Así un número negativo lo rechaza la misma restricción que uno mayor que 999, y no un error de rango del tipo. |
| 6 | `plans` solo tiene identificador, nombre y los tres cupos, y la cuenta de aplicación solo lo lee. | El editor y la propagación son de la etapa 3. |
| 7 | La licencia guarda una copia del plan (`plan_id`, `plan_name`, `plan_custom`) y además una llave foránea al plan. | El contrato firma números, no paquetes: la copia no cambia si el catálogo cambia. La llave foránea impide borrar un plan en uso y permitirá encontrar las licencias que siguen un plan. |
| 8 | El periodo se guarda completo o vacío. La hora ancla lleva microsegundos. La licencia no guarda zona horaria: se usa la del cliente. | Contrato, secciones 5.1 y 5.2, y criterio 4 de AVANCE.md E2-0.6. |
| 9 | `activations.state` admite `transferred`. `license_revisions.status_reason` queda opcional hasta la Fase 4. El entorno de la revisión es llave foránea compuesta `(kid, environment)` a la llave de firma. | El contenido heredado no conoce el motivo hasta la Fase 4. La llave foránea garantiza que el entorno guardado es el de la llave que firmó. |
| 10 | La identidad se llama `server_id` en `activations`, `activation_challenges` y `license_requests`. La API sigue recibiendo `installation_id` hasta la Fase 5. | El renombre de la base no depende del protocolo. |
| 11 | La zona horaria del cliente debe estar en la lista de zonas de PHP. No se aceptan abreviaturas ni alias antiguos (`CST`, `US/Pacific`). Sin dato, se usa `America/Monterrey` al registrar y se conserva al actualizar. | Especificación, Fase 2, punto 1. |
| 12 | Las pruebas existentes siguen con el producto sintético; las nuevas usan `adel_pos`. El paso general a `adel_pos` (decisión 3 del propietario) se hace en la Fase 4. | Es la fase en la que el servidor empieza a negarse a firmar otro producto. |
| 13 | Se quitó de `001_esquema_inicial.sql` el comentario de herencia de la tolerancia (decisión 1 del propietario). El de `license_limits` se quita en la Fase 4. | La migración `003` reemplaza esa regla. |
| 14 | Sin dependencias nuevas de Composer en esta fase. | — |

### Fase 3 — Motor de fechas

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `Domain\CalendarPeriod` no tiene reloj propio: recibe el instante de inicio. Quien lo llama lo toma del reloj de la aplicación, que es el que se sustituye en las pruebas. | Un componente puro se prueba con casos exactos. El «reloj inyectable» de la especificación es el de la aplicación. |
| 2 | La hora local se convierte a UTC con las transiciones de la zona (`DateTimeZone::getTransitions`), no con el ajuste automático de PHP. | Para una hora que no existe, PHP la adelanta lo que dura el salto (02:30 pasa a 03:30). La decisión 6 del propietario es el primer instante después del salto (03:00). |
| 3 | En una hora inexistente el resultado es el instante exacto del cambio, sin fracción de segundo. El ancla no cambia, y el periodo siguiente vuelve a su hora. | Es el primer instante válido. Lo contrario recorrería la hora ancla para siempre. |
| 4 | Los meses se suman al mes **local** del instante de partida, y el día y la hora salen del ancla. | El día que cuenta es el de la zona del cliente: las 03:30Z del 1 de marzo son todavía 28 de febrero en Monterrey. |
| 5 | En una perpetua con 0 meses, `updates_until` es el instante de inicio tal cual, sin pasar por la hora local. | Si la activación ocurre en la segunda vuelta de una hora repetida, recalcular esa hora local daría el primer instante, una hora **antes** de la activación. |
| 6 | La prueba de «15 días» suma 15 fechas de calendario a la misma hora local. | Contrato, sección 5.1. A través de un cambio de horario no son 15 × 24 horas. |
| 7 | Los casos exactos usan `America/Monterrey` y `America/Tijuana`. Las demás zonas (`America/Santiago`, `Australia/Lord_Howe`, `Europe/Madrid`) se comprueban contra una definición independiente de la regla, con los datos de zonas de la máquina. | Las reglas de Monterrey y Tijuana son estables. Los resultados de otras zonas dependen de la versión de los datos de zonas horarias instalada. |
| 8 | Límite conocido: el mes de partida se toma de la fecha local del instante de partida. Si un cambio de horario hiciera inexistente la última hora del último día de un mes y el ancla cayera ahí, el periodo siguiente se contaría desde el mes siguiente. | Ninguna zona de México ni de Estados Unidos cambia de horario a medianoche. Se registra para la etapa 3, que encadena periodos al renovar. |
| 9 | Sin dependencias nuevas de Composer en esta fase. | — |

### Fase 4 — Contenido y firma de la licencia

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `Domain\LicenseContent` reúne los campos del contenido, su orden y sus reglas. `RevisionPublisher` arma el contenido y lo pasa por `LicenseContent::assertValid()` antes de firmar. Si no cumple, lanza una excepción que nombra el campo (nunca su valor) y la transacción se revierte. | Especificación, Fase 4, punto 5: validar en código hasta que exista el esquema JSON. En la Fase 7 una prueba comprueba que este validador y `license.schema.json` dan el mismo resultado. |
| 2 | El validador comprueba además lo que un esquema JSON no puede expresar: `updates_until = expires_at` en suscripción y prueba, vencimiento posterior al inicio del periodo y actualizaciones de la perpetua no anteriores a la activación. | Contrato, secciones 5.4 y 5.5. |
| 3 | `Application\LicenseActivator` es el único lugar que crea una activación. Lo usan la API en línea y la aprobación sin internet. Ahí se fija el primer periodo de la licencia, con un solo instante para el inicio del periodo y la fecha de activación. | Contrato, sección 5.2. Así las dos vías firman exactamente lo mismo. |
| 4 | Las fechas son de la licencia: si ya tiene periodo, una activación posterior en otra computadora no lo recalcula. | Criterio 5 de AVANCE.md, sección E2-0.6. |
| 5 | El motivo de cierre sale del estado en que terminó la activación: `deactivated`, `transferred` o `revoked`. La transferencia forzada y la liberación forzada del panel dejan la activación en `transferred`. | Especificación, Fase 4, punto 3, y propuesta V1.1 n.º 10. |
| 6 | La emisión rechaza cualquier producto que no sea `adel_pos`. El catálogo de productos se conserva. | Decisión 3 del propietario: el servidor no firma otro producto. Una licencia de otro producto no podría activarse nunca. **El propietario puede revertirlo:** el validador seguiría impidiendo la firma. |
| 7 | `features` lleva solo los módulos habilitados, como `clave → true`, y se serializa siempre como objeto. | Contrato, sección 4. |
| 8 | La migración `004` exige el motivo en toda revisión `revoked` y lo prohíbe en las `active`. | El contenido firmado ya lo incluye siempre. |
| 9 | La versión de AD-EL POS (`app_version`) se guarda al activar en línea. Las solicitudes sin internet todavía no la traen: llega en la Fase 6. | El alta de la activación se reescribió en esta fase. |
| 10 | La constancia PDF muestra el plan y los tres cupos en lugar de «instalaciones autorizadas». | La tabla `license_limits` ya no existe. El diseño final de las constancias es de la etapa 5. |
| 11 | Los archivos de `contracts/v1/` siguen siendo los heredados hasta la Fase 7. La prueba que comparaba el JWS publicado con esos archivos se sustituye por una del encabezado exacto. | Criterio 8 de AVANCE.md, sección E2-0.6. |
| 12 | Sin dependencias nuevas de Composer en esta fase. | — |

### Fase 5 — API en línea

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `ApiProblem::STATUS` es la tabla de códigos y HTTP del contrato (sección 8.7). Solo los errores de transporte de `INVALID_REQUEST` llevan otro HTTP: 404, 405, 413 y 415, y 403 si la petición llega sin TLS fuera del desarrollo local. | Decisión 5 del propietario. El 403 sin TLS ya existía; en producción Nginx no deja pasar HTTP, así que solo protege una mala configuración. |
| 2 | `request_id` de un error: el que envió el cliente si es un UUID válido, con sus mismos bytes; `null` en el desafío, cuando falta o cuando no es válido. El servidor ya no inventa uno. Para el registro de fallas usa una referencia propia. | Propuesta V1.1 n.º 8. |
| 3 | `details` es siempre un objeto JSON: `{}` si no aplica y `{"transfer_available": false}` en `ACTIVATION_LIMIT`. | Contrato, secciones 8.3 y 8.7. |
| 4 | La misma instalación es la misma identidad (`server_id`) **y** la misma llave pública, con una activación vigente de esa licencia. Recibe su revisión vigente con `200`. La misma identidad con otra llave, o la misma llave con otra identidad, es otra instalación y recibe `ACTIVATION_LIMIT`. | Contrato, sección 8.3, y especificación, Fase 5, punto 3. |
| 5 | Desactivar una activación que ya terminó responde `200` con su revisión de cierre, sea cual sea el motivo, y con `"status": "deactivated"`. El motivo real está en `status_reason` de la licencia firmada. No se firma otra revisión. | Decisión 7 del propietario. El contrato fija el valor de `status` en la respuesta. |
| 6 | `REVOKED` solo lo responde `activate` sobre una licencia revocada, incluso a la computadora que la tenía. | Decisión 7 del propietario. |
| 7 | `server_id` se acepta solo como UUID versión 4 en minúsculas. Los demás UUID se aceptan en cualquier caja y la prueba de posesión usa los bytes recibidos. | Propuesta V1.1 n.º 13. |
| 8 | La versión de AD-EL POS (`app_version`) se guarda en la activación en cada operación autenticada: activar, volver a activar, consultar y desactivar. | Especificación, inventario de la Fase 0: se recibía y no se guardaba. |
| 9 | `transfer` no existe todavía: el desafío con esa acción recibe `INVALID_REQUEST` y la ruta `/v1/activations/transfer` responde 404. `TRANSFER_LIMIT` queda definido sin uso y `transfer_available` es siempre `false`. Los tres puntos llevan la marca `PENDIENTE etapa 4`. | Especificación, Fase 5, puntos 1, 3 y 6. |
| 10 | El fallo de arranque (`public/index.php`) responde a `/v1/…` con el formato de error del contrato, con `request_id: null`. | Sin arranque no se puede leer la petición. |
| 11 | Las rutas (`ApiKernel::ROUTES`) y el tamaño máximo (`MAX_BODY_BYTES`, 16 KiB) son constantes públicas. | La Fase 7 las compara con `openapi.yaml`. |
| 12 | Sin dependencias nuevas de Composer en esta fase. | — |

### Fase 6 — Archivos sin internet

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | El contenido de un `.licreq` tiene exactamente los campos de la sección 9.1: `server_id` y `app_version`, sin huella. `license_key` es opcional y **solo se acepta en `activate`**. | Contrato, sección 9.1: «en `activate`, opcionalmente `license_key`». Antes se aceptaba en cualquier acción. |
| 2 | `created_at` debe ser UTC terminado en `Z`, con 0 a 9 decimales. Ya no se acepta `+00:00`. Es un dato informativo: ninguna fecha de la licencia sale de él. | Contrato, sección 3. |
| 3 | `renew` entrega la revisión vigente de la activación, tal como está firmada. No firma otra ni avanza el contador. La decisión guardada apunta a esa misma revisión. | Especificación, Fase 6, punto 2. Si los derechos cambiaron, la revisión vigente ya es la nueva. |
| 4 | `renew` y `deactivate` se atienden aunque la activación haya terminado o la licencia esté revocada: la computadora recibe su revisión de cierre. `activate` sigue exigiendo una licencia vigente. | Propuesta V1.1 n.º 12. Una computadora sin internet solo se entera de su revocación o de su transferencia por esta vía. |
| 5 | `activate` de la misma instalación (misma identidad y misma llave, con activación vigente) entrega su revisión vigente sin crear otra activación. No es una transferencia y no puede forzarse contra sí misma. La misma identidad con otra llave es otra instalación y necesita la transferencia del propietario. | Propuesta V1.1 n.º 12, con la misma definición de «misma instalación» que la API en línea. |
| 6 | La versión de AD-EL POS que firmó la solicitud se guarda en la activación, igual que en la API en línea. | Decisión 8 de la Fase 5. |
| 7 | El panel muestra `server_id` y la versión de AD-EL POS en la revisión de una solicitud, y avisa cuando la computadora que pide activar ya tiene la licencia. | La huella ya no existe. |
| 8 | La transferencia forzada y la liberación forzada del panel siguen como estaban, con su confirmación de identidad. Firman `transferred` desde la Fase 4. | Especificación, Fase 6, punto 5. Su relación con el autoservicio es de la etapa 4. |
| 9 | Sin dependencias nuevas de Composer en esta fase. | — |

### Fase 7 — Archivos del contrato y verificador de referencia

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Dos dependencias nuevas, solo de desarrollo** (`require-dev`): `opis/json-schema` 2.6 (Apache-2.0), que valida JSON Schema 2020-12, y `symfony/yaml` 7.4 (MIT), que lee `openapi.yaml`. Traen `opis/string`, `opis/uri` y `symfony/polyfill-ctype`. Ninguna va al servidor: el paquete de despliegue instala con `composer install --no-dev`. | Las pruebas deben comparar el esquema y el OpenAPI publicados con el código y con las respuestas reales. Escribir a mano un validador de JSON Schema y un lector de YAML sería más código que mantener y menos confiable. Las dos son compatibles con PHP 8.3 y no tenían avisos de seguridad al instalarlas (2026-11-16). |
| 2 | El servidor sigue validando con su propio código (`Domain\LicenseContent`) antes de firmar; no carga el esquema en producción. La «conexión» con `license.schema.json` es una prueba: cada regla del validador está en el esquema, salvo 11 casos que un esquema no puede expresar, y los dos coinciden en todos los archivos de prueba. | Criterio 2 de AVANCE.md, sección E2-0.6. |
| 3 | Lo que el validador exige y el esquema no: seis decimales exactos en los instantes (el esquema admite de 0 a 9, que es lo que debe aceptar el cliente), fechas de calendario reales, `updates_until` y `expires_at` coherentes entre sí, el orden de los campos, y la diferencia entre `7` y `7.0`, que en JSON no existe. | El esquema describe lo que AD-EL POS debe aceptar; el validador, lo que el servidor se permite firmar. |
| 4 | El esquema fija `schema_version` en `1.0` y `product_id` en `adel_pos`, y permite campos adicionales. | Contrato, sección 4, y decisión 3 del propietario. El verificador de referencia acepta cualquier versión que empiece con `1.`, como pide el contrato al cliente. |
| 5 | Las llaves de los archivos de prueba se llaman `adelpos-test-fixture-a`, `adelpos-test-fixture-b`, `adelpos-prod-fixture-a`, `installation-fixture-a` e `installation-fixture-b`. Su semilla es pública: `sha256("ADELPOS LICENSE PUBLIC TEST ONLY V1 " + nombre)`. `SigningKeys::FIXTURE_SEEDS` las rechaza en producción y una prueba comprueba que la lista es la misma. | Contrato, sección 3. `adelpos-prod-fixture-a` solo hace de llave de producción en los casos negativos. |
| 6 | El generador de archivos de prueba no usa el código del servidor: arma cada contenido a mano, con resultados esperados escritos como constantes. Las pruebas comparan después el servidor contra ellos. | Si el generador usara el servidor, un error del servidor se copiaría a los archivos y nadie lo vería. |
| 7 | Los casos de fechas los comprueba la suite de PHP, no el verificador en Go. | El contrato dice que las fechas las calcula únicamente el servidor de licencias. |
| 8 | El verificador de referencia es un módulo de Go independiente, solo con la biblioteca estándar, dividido en `license.go`, `state.go`, `protocol.go` y `main.go`. Devuelve el motivo del rechazo como un texto estable (`unknown_kid`, `stale_revision`…). | Especificación, Fase 7, punto 4. Es la base que la integración de AD-EL POS puede copiar. |
| 9 | Además de los casos que pide la especificación, hay casos de: encabezado con el tipo anterior o en otro orden, contenido alterado, la misma identidad con otra llave, un cupo vacío, una hora con desfase, una revocada sin motivo y una licencia firmada con una segunda llave de confianza. | Son los errores más probables al integrar. |
| 10 | Las respuestas reales de la API se validan contra `openapi.yaml` en `HttpApiTest`, en cada petición: el cuerpo cumple el esquema de su ruta y de su código HTTP, la petición aceptada cumple el esquema de petición, y la respuesta trae exactamente los campos obligatorios. | Especificación, Fase 7: «las respuestas reales cumplen el esquema y el OpenAPI». |
| 11 | La prueba del verificador en Go se omite si Go no está instalado. `composer test:contract` sigue comprobando los archivos de prueba. | El servidor de producción no necesita Go. |

### Fase 8 — Panel: emisión con el modelo nuevo

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | Las fechas de una licencia (inicio del periodo, vencimiento y fin de actualizaciones) se muestran en la **zona horaria de su cliente**, con el nombre de la zona a la vista. Las fechas de eventos del panel (auditoría, activaciones, revisiones, historial) siguen en la zona del panel, `America/Monterrey`, también con su nombre. | Especificación, Fase 8, punto 6. Toda fecha lleva su zona escrita, así que no hay ambigüedad aunque en una pantalla convivan las dos. |
| 2 | La zona horaria del cliente se elige de una lista con las zonas IANA que conoce el servidor. Por omisión, `America/Monterrey`. Cambiarla no modifica fechas ya firmadas. | Contrato, sección 5.1. |
| 3 | En el formulario de emisión, el plan llena los tres cupos. Si se cambia un número aparece de inmediato el aviso «Licencia personalizada», y desaparece si se vuelve al valor del plan. El servidor es quien decide: compara lo recibido con el plan. | Especificación, Fase 8, punto 2. El aviso es una ayuda; la regla está en `LicenseService`. |
| 4 | El detalle de la licencia muestra tipo con su condición, plan y si está personalizada, los tres cupos, «1 computadora principal a la vez», inicio, vencimiento, tolerancia, fin de actualizaciones y la zona del cliente. Una licencia sin activar muestra «Empieza al activar». | Especificación, Fase 8, punto 3. Sustituye a «Instalaciones: 1 autorizada», la última marca de herencia. |
| 5 | Cada revisión firmada muestra su estado y, si es de cierre, su motivo: «licencia liberada», «transferida a otra computadora» o «revocada por el propietario». | Especificación, Fase 8, punto 3. |
| 6 | Las constancias PDF guardan en su instantánea las condiciones, el periodo y la zona del cliente, y muestran modalidad, plan, cupos, inicio, vencimiento y fin de actualizaciones. | Especificación, Fase 8, punto 5. Su diseño final es de la etapa 5. |
| 7 | Renovación y mantenimiento siguen como quedaron en la Fase 2: la tarjeta «Disponible próximamente» y el rechazo del servidor, con sus pruebas. | Especificación, Fase 8, punto 4. |
| 8 | Sin dependencias nuevas. | — |

### Repaso de formato

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | El formato lo aplica Prettier 3.10.1 con `@prettier/plugin-php` 0.26.0 (`.prettierrc.json`: tabuladores, 120 columnas). Son dependencias de desarrollo de npm, con versión exacta. | Un formateador da el mismo resultado siempre y evita discutir el estilo archivo por archivo. npm ya se usaba para Playwright; no se añade nada a Composer ni al paquete de despliegue. |
| 2 | Las plantillas (`templates/`) no pasan por Prettier: se indentaron con una herramienta propia y las líneas densas se reescribieron a mano. | El complemento de PHP no formatea bien archivos que mezclan HTML y PHP. |
| 3 | El límite que comprueba la prueba de estilo es de 140 columnas, con el tabulador contado como 4. Prettier apunta a 120. | Prettier no parte cadenas ni expresiones regulares, y el HTML anidado ocupa columnas con la indentación. |
| 4 | `001_esquema_inicial.sql` queda fuera del repaso. | La especificación de la etapa 2 prohíbe modificarlo. Queda como consulta al propietario en AVANCE.md, sección E2-F.2. **El propietario lo autorizó al empezar la etapa 3 (decisión D) y se reformateó en su Fase 0.** |
| 5 | El SQL dentro del código se parte por cláusula, y cada `CHECK` de las migraciones nuevas lleva una condición por línea. | Es la parte del código que más se lee al revisar una regla. |

## 11. Decisiones del propietario para la etapa 3

Todas son del 2026-11-16 y están al inicio de la especificación de la etapa (`docs/ETAPA_3_PLANES_Y_CICLO_COMERCIAL.md`).

| # | Decisión |
| --- | --- |
| 1 | **Aprobadas** las propuestas V1.1 n.º 14 a 20 (sección 9) y las decisiones A, B y C de la etapa 2 (AVANCE.md, sección E2-9.4): la emisión solo de `adel_pos`, `license_key` solo en `activate` y las dos dependencias de desarrollo. |
| 2 | **Autorizado** reformatear `001_esquema_inicial.sql` con la regla de código legible (decisión D). El esquema que produce no cambia. |
| 3 | **Precios:** se capturan en el panel, en el catálogo de planes; son opcionales, y si falta uno el panel pide el monto a mano; moneda única **MXN**; se registra el monto tal como se cobra, sin calcular IVA ni emitir facturas. |
| 4 | **Mantenimiento de una perpetua:** solo por un año, 12 meses. |
| 5 | **Una prueba se convierte en cualquier tipo:** suscripción con cualquier periodo o perpetua, con cualquier plan. |
| 6 | **Subir de plan** o aumentar cupos. Suscripción: el periodo nuevo empieza en la fecha de pago y se descuenta una bonificación por los días que faltaban del periodo pagado. Perpetua: se paga la diferencia entre los precios perpetuos de los dos planes y el cambio aplica de inmediato. |
| 7 | **Bajar de plan** o reducir cupos: el plan nuevo empieza cuando vence el tiempo pagado. Una perpetua no puede bajar de plan. |
| 8 | **Cambio que sube unos cupos y baja otros:** los aumentos como en el punto 6 y las reducciones como en el punto 7, cupo por cupo. |
| 9 | **Al renovar, la licencia conserva sus números.** Un cambio en el catálogo nunca reduce las licencias existentes. Los aumentos se aplican a las existentes si el propietario lo elige al guardar. Sustituye una frase del contrato §11: propuesta V1.1 n.º 21. |
| 10 | Las decisiones 3 a 8 se registran como propuesta V1.1 n.º 22, para incorporarlas al contrato `_v2`. |


## 12. Decisiones técnicas de la etapa 3

### Fase 1 — Precios y registro de pagos

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | Los montos viajan en el código como **centavos enteros** (`Domain\Money`) y se guardan como `DECIMAL(10,2)`: hasta 99,999,999.99 MXN. Se escriben con números y punto decimal, sin comas ni signo de pesos. | Una proporción o una resta en punto flotante puede perder un centavo. La bonificación de la Fase 5 se calcula con enteros. |
| 2 | Un solo registro, **`license_payments`**, de solo inserción, reemplaza a `subscription_periods` y `maintenance_purchases`, que se eliminan en la migración `005`. Cada pago guarda su concepto, su plazo (`term`) y el periodo que cubre (`covers_from`, `covers_until`). | Especificación, Fase 1, punto 5: que no haya dos fuentes de verdad. Las dos tablas no tenían escrituras ni instalaciones con datos. |
| 3 | `licenses.period_payment_id` apunta al pago que cubre el periodo vigente, con una llave foránea compuesta que exige que sea de la misma licencia. | La bonificación de un cambio de plan usa «el monto pagado del periodo vigente». Un vínculo explícito no depende de ordenar pagos que pueden compartir la misma marca de tiempo. |
| 4 | Lo sugerido es el precio del catálogo menos la bonificación, nunca menos de 0. El motivo es **obligatorio** si el monto cobrado es otro, y se **rechaza** si el monto es el sugerido o no hay sugerencia. Lo comprueban `Payments` y la base. | Especificación, Fase 1, punto 2. Un motivo que no corresponde no se descarta en silencio; el formulario deshabilita ese campo cuando no aplica. |
| 5 | La fecha de pago se captura en la zona del cliente, con minutos o segundos, o como instante UTC exacto cuando la fija una pantalla de revisión. Vacía es ahora. No puede ser futura ni anterior al último pago registrado de la licencia. Una hora local repetida o inexistente sigue la sección 5.1. | Especificación, Fase 1, punto 2. Un pago con fecha anterior a otro ya registrado desordenaría el historial comercial y sus cálculos. |
| 6 | Al emitir, el monto es obligatorio, salvo en una prueba, que registra un pago de alta de 0. Una licencia personalizada no tiene precio de catálogo: su monto se escribe a mano. | Especificación, Fase 1, punto 3: «se captura el monto de alta» y «las pruebas tienen monto 0». Así toda licencia tiene su pago de alta. |
| 7 | Cada pago se audita como `payment.recorded`, con sus montos y si se cambió el sugerido, además del evento propio de la operación (por ejemplo, `license.issued`). | Especificación, Fase 1: «la auditoría registra cada pago». |
| 8 | `license_payments.operation_id` es único y llave foránea a `admin_operations`: un pago pertenece a una operación del panel, y una operación registra a lo sumo un pago. | Idempotencia por identificador de operación, también en la base. |
| 9 | El formulario de emisión pide el monto, lo sugiere a partir de los precios del plan y del plazo, y el detalle de la licencia muestra sus pagos. | Como en la etapa 2 (Fase 2, decisión 3): el panel recibe ya lo que la emisión nueva hace necesario, para que Playwright siga pasando en cada fase. |
| 10 | Sin dependencias nuevas. | — |

### Fase 2 — Editor de planes y propagación de aumentos

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `Application\PlanService` crea, edita y archiva planes, solo para el superadministrador. La cuenta de la aplicación recibe `INSERT` y `UPDATE` sobre `plans`, pero no `DELETE`: un plan nunca se borra, se archiva. Archivar es reversible («Volver a ofrecer»). | Especificación, Fase 2, punto 1. Un plan que nadie usa tampoco se borra: los pagos y el historial lo nombran. |
| 2 | La propagación es **de todo o nada**: el plan, las licencias, sus revisiones y la auditoría van en una sola transacción. Si falla a la mitad (por ejemplo, falta la llave de firma), no cambia nada, ni el plan; la misma operación se puede reintentar y se aplica completa. | Especificación, Fase 2, punto 4. Es la opción más simple de razonar; los lotes reanudables solo harían falta con muchos miles de licencias por plan. |
| 3 | Solo propagan los cupos que **subieron en el catálogo**, y en cada licencia el número nuevo solo se aplica si es mayor que el suyo. Una licencia con un número mayor que el del plan nunca baja. | Decisión 9 del propietario y propuesta V1.1 n.º 21. Las dos comprobaciones se vigilan por separado. |
| 4 | Siguen el plan: licencias no personalizadas ni revocadas; perpetuas; sin activar; y suscripciones y pruebas con `ahora < expires_at + grace_days × 24 h`. En el límite exacto de la tolerancia ya están vencidas. | Especificación, Fase 2, punto 2, con el límite exclusivo del contrato §5.6. |
| 5 | El nombre firmado del plan se toma del catálogo **cada vez que se firma**, por el motivo que sea (`RevisionPublisher`). Cambiar el nombre no firma por sí solo. | Especificación, Fase 2, punto 3. |
| 6 | El orden de bloqueo es producto, plan y licencias (por `license_id`), y la cabeza de auditoría al final, como en el resto de las operaciones. | Evita bloqueos cruzados con la emisión, que bloquea el plan antes de crear la licencia. |
| 7 | Cada licencia actualizada deja su cambio en `license_changes` («Aumento del catálogo aplicado»). La auditoría del plan guarda cada campo con su valor anterior y el nuevo, los cupos que subieron, a qué licencias se aplicó y cuántas licencias y revisiones cambiaron. | Especificación, Fase 2, puntos 1 y 5. |
| 8 | El identificador de un plan tiene en la base el formato con que se firma (`chk_plan_identifier`), igual que en el servicio. | El validador del contenido firmado lo exige; un plan con otro identificador dejaría licencias imposibles de firmar. |
| 9 | Pantallas mínimas: «Planes» en la navegación, con la lista, el formulario del plan, la elección «solo licencias nuevas» o «también las existentes» (por omisión, solo nuevas) y el resultado visible de la propagación. | Especificación, Fase 2, punto 5. Las pantallas definitivas son de la etapa 5. |
| 10 | Sin dependencias nuevas. | — |

### Fase 3 — Renovación de suscripciones

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `CalendarPeriod::renewal()` aplica la regla de §5.3 tal cual: límite = vencimiento + `grace_days` × 24 horas exactas, en UTC, y exclusivo. Antes del límite, la base es el vencimiento y se conserva el ancla; desde el límite, la base es la fecha de pago y el ancla pasa a ser la del pago. | Contrato §5.3. Un cambio de horario dentro de la tolerancia no la alarga ni la acorta. |
| 2 | **El límite conocido del motor de fechas (etapa 2, Fase 3, decisión 8) aplica y se corrigió.** Si la hora ancla del último día de un mes no existía, el vencimiento cayó en el primer instante del mes siguiente, y el periodo encadenado se saltaba un mes. Ahora `addMonths` cuenta desde el mes del ancla cuando el instante de partida es justamente ese ancla resuelto. | Hay casos reales en los datos de zonas horarias: Singapur y Kuala Lumpur (31 dic 1981, 23:30 → 1 ene 00:00), Sofía (31 mar 1979) y Kanton y Kiritimati (31 dic 1994). Se comprueban con los tres primeros. |
| 3 | **`period_starts_at` de una suscripción renovada es la base de la renovación:** el vencimiento anterior si pagó a tiempo, o la fecha de pago si no. En una renovación anticipada queda en el futuro hasta que termina el periodo anterior. | El contrato define `period_starts_at` como «inicio del periodo vigente» y la renovación calcula el periodo nuevo desde la base. **Propuesta V1.1 n.º 23.** |
| 4 | **La fecha de pago no puede ser futura ni anterior al último pago registrado de la licencia.** | El contrato solo dice «por omisión, la actual». Un pago fechado antes que otro ya registrado desordenaría el historial y la regla de la tolerancia. **Propuesta V1.1 n.º 24.** |
| 5 | La renovación conserva los cupos y la marca de personalizada, y puede cambiar la duración: `billing_period` y `updates_until` se actualizan. Sugiere el precio del plan para la duración elegida; una personalizada pide el monto a mano. | Especificación, Fase 3, puntos 2 a 4, y decisión 9 del propietario. |
| 6 | No se renueva una perpetua (no vence; se extiende con mantenimiento), una prueba (se convierte), una suscripción sin activar (se edita su periodo inicial) ni una licencia revocada. | Especificación, Fase 3, punto 7. |
| 7 | La aprobación de un `renew` sin internet puede registrar ahí mismo la renovación con su pago, en la misma transacción, y entrega la revisión nueva. **Solo si la computadora de la solicitud sigue activa**: si ya liberó la licencia, recibe su cierre y la renovación se registra desde el detalle. | Especificación, Fase 3, punto 6. Entregar una renovación a una computadora que ya no tiene la licencia no tendría efecto. **Propuesta V1.1 n.º 25.** |
| 8 | Cada operación del ciclo comercial tiene una vista previa en el panel (GET) que calcula lo mismo que la confirmación (POST) sin escribir nada. La confirmación lleva la fecha de pago exacta de la vista previa, así que el cálculo no cambia entre una y otra. | El operador ve el vencimiento nuevo y el monto sugerido antes de cobrar. |
| 9 | El historial comercial se escribe con una clase compartida, `LicenseHistory`, que usan la emisión, el catálogo y el ciclo comercial. | Antes cada servicio tenía su propia copia. |
| 10 | Sin dependencias nuevas. | — |

### Fase 4 — Conversión de prueba a pago

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `CommercialService::convert()` convierte una prueba en suscripción (cualquier periodo) o perpetua (0, 6 o 12 meses; 6 por omisión), con cualquier plan del catálogo que se ofrezca o con cupos personalizados. Sin bonificación: lo sugerido es el precio del catálogo. | Contrato §5.4 y decisión 5 del propietario; especificación, Fase 4. |
| 2 | Prueba activada: el periodo nuevo se calcula con `CalendarPeriod::firstPeriod()` desde la fecha de pago, con su día y su hora como ancla, y se firma una revisión nueva para la misma activación. Prueba sin activar: solo cambian sus condiciones; las fechas se fijan al activar. | Contrato §5.4 y especificación, Fase 4, puntos 2 y 3. |
| 3 | **En una perpetua convertida, `period_starts_at` es la fecha de pago** y las actualizaciones se cuentan desde ella. | El contrato dice que en una perpetua `period_starts_at` es «la activación», y en §5.4 que el periodo nuevo empieza en la fecha de pago. Se sigue §5.4, como pide la especificación (Fase 4, punto 2). **Propuesta V1.1 n.º 26.** |
| 4 | La fecha de pago de la conversión de una prueba activada no puede ser anterior al inicio de la prueba. | «Se puede convertir durante la prueba o después de vencida»: nunca antes. Un periodo que empezara antes de la activación no tiene sentido. |
| 5 | El plan de destino se bloquea (`FOR SHARE`) antes que la licencia, igual que en la emisión, para que una propagación del catálogo no se cruce con la conversión. Un plan archivado no se acepta. | Mismo orden de bloqueo que el resto de las operaciones (Fase 2, decisión 6). |
| 6 | Sin dependencias nuevas. | — |

### Fase 5 — Cambio de plan con bonificación

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `Domain\Credit` calcula la bonificación con enteros: monto pagado × segundos restantes ÷ segundos del periodo, con segundos completos (la diferencia en microsegundos, truncada) y redondeo al centavo con la mitad hacia arriba. | Especificación, Fase 5.1, punto 2: «se redondea a centavos». Con montos de hasta 99,999,999.99 MXN y periodos de un año, el producto cabe en 64 bits. |
| 2 | **Los segundos restantes nunca son más que el periodo:** si el pago es anterior al inicio del periodo vigente (por ejemplo, después de una renovación anticipada), la bonificación es a lo sumo lo pagado por ese periodo; lo que faltaba del periodo anterior no se bonifica. | La fórmula daría más de lo pagado. Es la lectura más conservadora. **Propuesta V1.1 n.º 27.** **Sustituida en la etapa 4, Fase 0:** el propietario adoptó la alternativa (sección 14). |
| 3 | **«Monto pagado del periodo vigente» es el monto cobrado** del pago que cubre el periodo (`period_payment_id`), sin sumar la bonificación que ese pago ya descontó. Sin ese pago, el precio del catálogo vigente del plan y el periodo; sin precio o con una licencia personalizada, no hay sugerencia y el monto se escribe a mano. | Especificación, Fase 5.1: «el monto pagado es el del registro de pagos». En dos subidas seguidas en el mismo periodo, la segunda bonifica menos que el valor completo del periodo. **Propuesta V1.1 n.º 28**, con la alternativa de sumar la bonificación. **Sustituida en la etapa 4, Fase 0:** el propietario adoptó la alternativa (sección 14). |
| 4 | Clasificación cupo por cupo contra los números vigentes. **Un cambio que no sube ningún cupo pero cambia el plan** (otro plan con los mismos números, o una personalizada que vuelve a su plan) es, en una suscripción, un cambio programado para el vencimiento; en una perpetua se rechaza. | Solo «sube» cuando un cupo sube (especificación, Fase 5). **Propuesta V1.1 n.º 29.** |
| 5 | Mientras espera la reducción de un cambio mixto, la licencia firma **el plan nuevo con `custom: false`** y el número mayor de los cupos que bajan. | No es una licencia personalizada: llega a los números del plan al aplicarse la reducción. Por eso la propagación del catálogo la sigue tratando como del plan. **Propuesta V1.1 n.º 30.** |
| 6 | La decisión entre cambio de plan y renovación con plan nuevo mira **la fecha de pago**: pagado antes del vencimiento es un cambio de plan con bonificación, aunque se registre después. Una reducción pura que se registra cuando ya venció es una renovación con plan nuevo, con su cobro. | Especificación, Fase 5.1, punto 5. **Propuesta V1.1 n.º 31.** |
| 7 | `license_scheduled_changes` (migración `007`) guarda el cambio programado con su instante y su destino. Un índice único sobre una columna generada impide dos pendientes por licencia; uno nuevo deja el anterior como `replaced`. Cualquier cambio de plan inmediato también sustituye al pendiente. | Especificación, Fase 5.2, punto 3. |
| 8 | Antes de clasificar un cambio de plan se aplica el cambio programado que ya llegó a su instante (`ScheduledChanges::applyDue`), en la misma transacción. La vista previa lo da por aplicado. | El cambio se compara con los números vigentes. La tarea programada de la Fase 7 usa el mismo método. |
| 9 | Una propagación del catálogo también sube los cupos de los cambios programados hacia ese plan (solo aumentos y solo si su destino no es personalizado). | Al aplicarse, la licencia seguirá al plan con sus números nuevos. Es la consecuencia de la decisión 9 del propietario para lo programado. |
| 10 | La pantalla de revisión muestra los días restantes, el monto pagado (o el precio del catálogo que lo sustituye), la bonificación, el precio nuevo y el monto sugerido, y cuándo entran en vigor las reducciones. | Especificación, Fase 5.1, punto 2, y Fase 9. |
| 11 | `AuditLabelsTest` revisa también las operaciones del historial comercial (`LicenseHistory::record`), hasta el final de la sentencia. | Las operaciones nuevas se registran ahí; antes la prueba no las veía. |
| 12 | Sin dependencias nuevas. | — |

### Fase 6 — Mantenimiento de la perpetua y periodo inicial

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `CalendarPeriod::maintenance()`: nuevo `updates_until` = máximo(fecha de pago, fin vigente) + 12 meses. Si la base es el fin vigente, conserva el ancla; si es la fecha de pago, el ancla pasa a ser la del pago y se guarda en la licencia. Un pago justo en el fin vigente cuenta desde el fin. | Contrato §5.5 y decisión 4 del propietario. Guardar el ancla nueva permite encadenar compras sin que el día se recorra. |
| 2 | Solo para perpetuas activadas y no revocadas. Sugiere el precio de mantenimiento anual del plan; una personalizada pide el monto a mano. El pago (`maintenance`) cubre los 12 meses comprados y no cambia el pago del periodo de la licencia. Firma una revisión nueva. | Especificación, Fase 6, punto 1. |
| 3 | **Editar el periodo inicial no registra un pago.** Cambia tipo, condición, plan y cupos de una licencia sin activar y no revocada; no hay fechas que mover ni revisiones que firmar. La auditoría guarda cada campo con su valor anterior y nuevo. | La especificación no prevé un cobro en esta operación: es una corrección antes de activar. **Propuesta V1.1 n.º 32**, con la alternativa de registrar un pago de ajuste. |
| 4 | La lectura del tipo y su condición (`LicenseTerms::fromInput`) es la misma en la emisión y en el periodo inicial: un dato de otro tipo de licencia se rechaza, nunca se ignora. | Una sola regla en el dominio. |
| 5 | La renovación y el mantenimiento dejaron de ser cambios genéricos de `LicenseService::change()`: sus rutas van a `CommercialService` y las etiquetas del motor anterior se retiraron. En el panel ya no queda «Disponible próximamente». | Especificación, Fase 6, punto 3. Con esto no queda ninguna marca `PENDIENTE etapa 3` en el código. |
| 6 | Sin dependencias nuevas. | — |

### Fase 7 — Tarea programada de reducciones

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `bin/apply-scheduled-changes.php` aplica los cambios pendientes con `effective_at <= ahora`, cada uno en su propia transacción y con el mismo orden de bloqueo que el resto (producto, licencia, cambio). Un cambio ya aplicado o cancelado por otra ejecución se omite. Va en la tarea diaria, después de la limpieza y antes del anclaje de auditoría y el respaldo. | Especificación, Fase 7, puntos 1 y 4: idempotente y seguro ante dos ejecuciones simultáneas. Así el respaldo del día ya incluye lo aplicado. |
| 2 | La renovación aplica antes el cambio vencido que la tarea no aplicó, **sin firmarlo aparte**: una sola revisión trae el periodo renovado y los números nuevos. Si se renueva antes del instante, firma los números mayores y la tarea firma la reducción después. | Especificación, Fase 7, punto 2. |
| 3 | La renovación sugiere el precio del plan de destino de un cambio pendiente, aunque todavía no se aplique. | Especificación, Fase 5.2, punto 1: «la siguiente renovación sugiere el precio del plan nuevo». El periodo renovado empieza, a más tardar, en el instante del cambio. |
| 4 | Una licencia vencida sin renovarse recibe su cambio igual (sin revisión si no tiene activación vigente). | Especificación, Fase 7, punto 3. |
| 5 | La auditoría del cambio aplicado por la tarea es del sistema (`actor_id` nulo); el historial de la licencia lo atribuye a quien lo programó. Cada ejecución deja un evento `maintenance.scheduled_changes` con lo aplicado, lo firmado y lo omitido. | Quién decidió y quién ejecutó quedan separados. |
| 6 | La limitación sin internet se documenta en `SECURITY.md`, sección 8. | Especificación, Fase 7, punto 5. |
| 7 | Sin dependencias nuevas. | — |

### Fase 8 — Archivos del contrato

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | Seis licencias nuevas del ciclo comercial, cada una como revisión mayor de una licencia con su misma activación. Para no reutilizar un número de revisión, la renovada parte de la suscripción anual (que solo tenía la revisión 1) y las demás usan identificadores nuevos (`…0008` a `…0011`). | El contrato prohíbe reutilizar un número de revisión de una licencia; las licencias de la etapa 2 ya tenían su revisión 2 de cierre. |
| 2 | Las fechas del ciclo comercial (`dates.renewal`, `dates.conversion`, `dates.maintenance`) y las bonificaciones (`credits`) llevan entradas y resultados escritos a mano. `ContractFilesTest` los reproduce con `CalendarPeriod::renewal()`, `firstPeriod()`, `maintenance()` y `Domain\Credit`. | Igual que en la etapa 2 (Fase 7, decisión 6): si el generador usara el servidor, un error del servidor se copiaría a los archivos. |
| 3 | El verificador en Go no calcula fechas ni bonificaciones: acepta las licencias nuevas y el caso de revisión de la renovación. | Las fechas las calcula únicamente el servidor (contrato §5, y etapa 2, Fase 7, decisión 7). La bonificación tampoco es una regla del cliente. |
| 4 | `openapi.yaml` y `license.schema.json` no cambian. | Especificación, Fase 8, punto 4: esta etapa no agrega rutas ni campos. Con esto queda resuelta la propuesta V1.1 n.º 6 (casos de renovación en la etapa 3). |

### Fase 9 — Panel y cierre

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | Pantallas mínimas: «Planes» con su lista y su formulario; en el detalle de la licencia, las tarjetas de renovar, convertir, cambiar de plan, cambio programado (con cancelar), mantenimiento y periodo inicial, cada una con su pantalla de revisión; y la tabla «Pagos». Las fechas de una licencia, en la zona de su cliente. | Especificación, Fase 9, punto 1. Las pantallas definitivas son de la etapa 5. |
| 2 | Las licencias sintéticas de Playwright (`tests/prepare-panel.php`) son ahora una perpetua, una suscripción y una prueba, las tres activadas, y `tests/commercial-panel.cjs` recorre con ellas el ciclo comercial. La activación usa el mismo ayudante que la suite (`tests/Installation.php`). | Especificación, Fase 9, punto 2. |
| 3 | El paquete de despliegue incluye `bin/apply-scheduled-changes.php` (todo lo versionado en `bin/` entra) y la tarea diaria lo ejecuta. | La tarea programada debe correr en el VPS. |
| 4 | Sin dependencias nuevas en toda la etapa: ni de Composer ni de npm. | — |

## 13. Decisiones del propietario para la etapa 4

Todas son del 2026-11-17 y están al inicio de la especificación de la etapa (`docs/ETAPA_4_TRANSFERENCIAS_Y_ALERTAS.md`), salvo la 7, que el propietario dio al encargar la etapa.

| # | Decisión |
| --- | --- |
| 1 | **Aprobadas** las propuestas V1.1 n.º 24, 25, 26, 29, 31 y 32, como están, y las decisiones E a I de la etapa 3 (AVANCE.md, sección E3-9.4): un plan nunca se borra, el motivo del cambio de monto solo cuando corresponde, pago de alta de 0 en las pruebas, «solo licencias nuevas» preseleccionado en el editor de planes y montos de hasta 99,999,999.99 MXN. |
| 2 | **Aprobadas las propuestas n.º 23 y 30, con una regla adicional** que irá en el contrato `_v2` para la integración. N.º 23: un `period_starts_at` en el futuro es válido; el estado se calcula solo con `expires_at` (§5.6). N.º 30: mientras espera su reducción, una licencia puede firmar cupos mayores que los de su plan, con `custom: false`. |
| 3 | **Propuestas n.º 27 y 28: se adoptan las alternativas.** N.º 28: el valor de un periodo es lo cobrado más la bonificación aplicada en ese pago. N.º 27: la bonificación suma la parte proporcional, aún no consumida, de todos los periodos ya pagados que no han terminado, incluidos el periodo en curso y el que se pagó por adelantado con una renovación anticipada. |
| 4 | **Alertas** en el resumen del panel y en un botón de notificaciones de la barra superior, con el número sin revisar y su lista. Se marcan como «revisada». No se envían correos. |
| 5 | **Una prueba también se transfiere por autoservicio**, con las mismas reglas. **Transferir nunca reinicia, extiende ni modifica las fechas de ninguna licencia:** las fechas son de la licencia, no de la activación. |
| 6 | **Reglas de transferencia** (contrato §8.4 y §14, punto 8): una sola transferencia por autoservicio pendiente de confirmar; un segundo intento antes de la confirmación recibe `TRANSFER_LIMIT` y genera una alerta; hay alerta cuando una licencia suma más de una transferencia en 12 meses, confirmadas o no; las transferencias que hace el propietario desde el panel no consumen la del autoservicio, pero cuentan para esa alerta. |
| 7 | **Aprobadas** las propuestas V1.1 n.º 33, 34 y 35, tal como las escribe la especificación (fases 2 y 3). Se registran como aprobadas en la sección 9. |

## 14. Decisiones técnicas de la etapa 4

### Fase 0 — Verificación y corrección de la bonificación

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `Application\PaidPeriods` reconstruye la cadena de periodos pagados que terminan en el periodo vigente (`period_payment_id`). Solo una renovación anticipada empieza después del pago: entonces el periodo anterior termina donde ella empieza y sigue contando. El anterior es el pago que cubre hasta ese instante; si ninguno lo hace, es el primer periodo, cuyo pago (alta o conversión sin activar) no tiene fechas porque se fijaron al activar. | Decisión 3 del propietario. Un cambio de plan con bonificación, una conversión o el alta empiezan una cadena nueva: lo que quedaba de los periodos anteriores ya está dentro del valor de ese pago, así que no se cuenta dos veces. |
| 2 | El primer periodo empieza en la **primera activación** de la licencia (`MIN(activations.activated_at)`): `LicenseActivator` usa el mismo instante para las dos. | El pago del alta no guarda fechas (se fijan al activar) y `license_payments` es de solo inserción. No hizo falta una migración. |
| 3 | `Domain\Credit::total()` suma las partes, cada una redondeada al centavo con la regla de siempre. El valor de un periodo admite hasta dos veces el monto máximo (lo cobrado más una bonificación) y un periodo hasta 400 días; con eso el cálculo cabe en 64 bits. Si la suma pasa de 99,999,999.99 MXN, el cambio se rechaza: no se puede registrar. | Especificación, Fase 0, punto 3. |
| 4 | Si el periodo vigente no tiene pago (licencia emitida antes de la etapa 3), vale el precio del catálogo vigente de su plan y su periodo, como en la etapa 3. Si el que no tiene pago es un periodo anterior (una renovación anticipada sobre una licencia así), no hay sugerencia y el monto se escribe a mano. | Especificación, Fase 0, punto 3. Del periodo anterior no se sabe el plazo que cubría: el precio del periodo actual podría ser de otra duración. No existen licencias así: el servidor no tiene instalaciones con datos. |
| 5 | La pantalla de revisión del cambio de plan muestra cada periodo que aporta: sus fechas, su valor (lo cobrado más la bonificación aplicada), los días sin usar y su parte. El historial guarda las mismas partes (`credit_parts`). | El operador ve de dónde sale la bonificación antes de cobrar. |
| 6 | Los casos `credits` de `contracts/v1/fixtures/` cambian de forma: cada caso trae la lista de periodos (con lo cobrado, la bonificación aplicada y su valor) y el resultado de cada parte. Los 8 casos anteriores se conservan con un solo periodo; hay 3 nuevos. | Especificación, Fase 0, punto 4. |


### Fase 1 — Modelo de datos

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `license_transfers` se amplía en lugar de crear otra tabla: `via` (`self_service` u `owner`), `state` (`pending` o `confirmed`), `confirmed_at`, `confirmation` y, para la liberación manual, `released_by` y `release_reason`. `admin_id` y `offline_limit_accepted` admiten vacío: una de autoservicio no tiene administrador ni aceptación del límite sin internet. | Especificación, Fase 1, puntos 1 y 2: un solo registro para toda transferencia, que es lo que cuenta la alerta de 12 meses. |
| 2 | Las formas de confirmación son `refresh`, `deactivate`, `offline_renew`, `offline_deactivate`, `manual` y `owner`. Las del propietario nacen confirmadas con `owner`; las filas que ya existían se convierten así en la misma migración. | Especificación, Fase 3, puntos 1, 3 y 5. Distinguir `renew` de `deactivate` sin internet dice qué hizo la computadora anterior. |
| 3 | Una sola transferencia de autoservicio pendiente por licencia, con un índice único sobre la columna generada `pending_license_id`. Una pendiente solo puede ser de autoservicio. | Especificación, Fase 1: «debe estar garantizado en la base». Es la defensa final ante dos transferencias simultáneas. |
| 4 | Cada lista cerrada (vías, estados, acciones del desafío, tipos de alerta) tiene su propia restricción `CHECK`, y las condiciones por rama comparan con `<>` contra el otro caso, como en la `001`. | Al quitar una restricción una a la vez, las listas de vías, estados y acciones no se detectaban: las ramas que nombraban cada valor ya las cubrían. Así cada regla depende de una sola restricción. |
| 5 | `license_alerts`: tipo, licencia, creación, último caso (`last_seen_at`), número de veces (`attempts`), detalle en JSON y revisión. Una abierta por tipo y licencia con un índice único sobre `(open_license_id, alert_type)`; revisada, deja de contar como abierta. | Especificación, Fase 1, punto 3. |
| 6 | La cuenta de la aplicación solo actualiza la confirmación de una transferencia y el contador, el detalle, el último caso y la revisión de una alerta (permisos por columna). No borra ninguna de las dos. `bin/preflight.php` sigue comprobando que no puede modificar el resto de `license_transfers`. | Mismo criterio que `activations` y `license_scheduled_changes`: lo demás es historia. |
| 7 | El desafío admite `transfer` en la base desde esta fase, sin activación, como `activate`. `Protocol` lo sigue rechazando hasta la Fase 2. | El esquema de la etapa va en una sola migración, la `008`. |
| 8 | `Application\Transfers::recordOwner()` registra las transferencias del propietario (transferencia sin internet con destino y «recuperar plaza»). El apartado sin internet del detalle muestra solo esas. | Especificación, Fase 1, punto 2. Las de autoservicio no son operaciones sin internet; el historial completo llega en la Fase 4. |
| 9 | Las etiquetas de auditoría de la etapa se agregan en esta fase. | Especificación, Fase 1, punto 4. |

### Fase 2 — Transferencia por autoservicio

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `transfer` comparte con `activate` la búsqueda del código (`licenseForCode`), el límite de intentos por código (10 cada 15 minutos, en el mismo contador), la verificación de la prueba con la llave enviada y la definición de «la misma instalación». Las reglas se aplican en el orden de la especificación. | Especificación, Fase 2, puntos 2 y 5. Un mismo código no debe tener dos cupos de intentos ni dos respuestas. |
| 2 | Un código retirado de una licencia revocada responde `REVOKED`, como en `activate`. | **Propuesta V1.1 n.º 36.** |
| 3 | `LicenseActivator::attach()` crea la activación y firma su revisión sin tocar las fechas; `activate()` fija el primer periodo y después la usa. La transferencia usa solo `attach()` y se niega a correr sobre una licencia sin periodo. | Decisión 5 del propietario: transferir nunca cambia las fechas. |
| 4 | En una sola transacción y en este orden: la activación anterior pasa a `transferred` y se firma su cierre; se crea la nueva y se firma su revisión (número mayor); se registra la transferencia `self_service` / `pending`; se audita (`license.transferred`, del sistema). La cabeza de la auditoría es el último bloqueo. | Contrato §8.4, regla 3. |
| 5 | `TRANSFER_LIMIT` se guarda como respuesta, consume el desafío y abre o actualiza la alerta `transfer_blocked`. El detalle guarda el `server_id` y la versión del último intento, las computadoras que lo intentaron (hasta 20), la transferencia pendiente y desde cuándo, y de qué computadora a cuál fue. El número de intentos es el contador de la alerta. Cada intento se audita (`license.transfer_blocked`) con la alerta que provocó. | Especificación, Fase 2, punto 2.5, y Fase 4, punto 1. |
| 6 | `Alerts` no escribe en la auditoría: lo hace el evento que provoca la alerta, al final de la transacción. | El orden de bloqueo de todo el servidor deja la cabeza de la auditoría al final. |
| 7 | `transfer_available` es `true` si no hay una transferencia por autoservicio pendiente. `ACTIVATION_LIMIT` nunca se responde a una licencia revocada (antes responde `REVOKED`), así que la otra condición siempre se cumple ahí. | Especificación, Fase 2, punto 3. |
| 8 | La ruta, la acción y el error se documentan en `openapi.yaml` en esta fase. | La prueba que compara las rutas de `ApiKernel` con el OpenAPI debe pasar en cada commit. En la Fase 5 se completan los archivos de prueba y el README. |
| 9 | El «historial de la licencia» de una transferencia por autoservicio es su registro en `license_transfers` (que el detalle mostrará en la Fase 4) más la auditoría. No se escribe en `license_changes`. | `license_changes` es el historial **comercial**: cada fila es una versión de los derechos (`row_version`), y la transferencia no cambia derechos. Escribir ahí obligaría a subir la versión de la licencia y haría fallar los formularios abiertos del panel («Los derechos cambiaron»). Las transferencias del propietario tampoco escriben ahí. Va como decisión más allá de la especificación en las consultas del cierre. |


### Fase 3 — Confirmación y liberación manual

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `Transfers::confirm()` confirma la transferencia por autoservicio pendiente **que sale de la activación** que se autenticó: con `refresh` o `deactivate` en línea, o al aprobar su `.licreq` de `renew` o `deactivate` (`offline_renew`, `offline_deactivate`). Sin una pendiente que salga de ella no cambia nada, así que es idempotente. | Contrato §8.4, regla 4, y propuesta V1.1 n.º 34 (aprobada). La computadora nueva y una llave ajena nunca confirman: la primera no es el origen y la segunda no pasa la prueba de posesión. |
| 2 | La confirmación se audita (`license.transfer_confirmed`) al final de la transacción de quien confirmó: del sistema en línea, y del administrador que aprobó la solicitud sin internet. | La cabeza de la auditoría es el último bloqueo. |
| 3 | `Transfers::release()`: solo el superadministrador, con motivo obligatorio y nueva autenticación **dentro del servicio** (contraseña y código nuevo), como al consultar un código comercial. El rol se comprueba antes de pedir la identidad, para que otra cuenta no gaste su código, y otra vez dentro de la operación. Idempotente por su identificador de operación; una transferencia ya confirmada no se libera (`409`). | Especificación, Fase 3, punto 3, y propuesta n.º 35 (aprobada). Con la identidad dentro del servicio, la regla no depende de que el panel la pida y se prueba sin navegador. |
| 4 | La computadora anterior no se entera de una liberación manual: si vuelve a conectarse, recibe su revisión de cierre, como siempre. | La liberación solo pone en 0 el contador de autoservicio. |
| 5 | El detalle de la licencia tiene una sección «Transferencias»: la pendiente con su origen, destino y fecha; el historial (fecha, vía, origen y destino, estado, forma y fecha de confirmación, y quién y por qué en las del propietario y las liberadas a mano), y el formulario «Liberar el contador» para el superadministrador. Las recuperaciones del propietario dejan de repetirse en el apartado sin internet. | Especificación, Fase 3, punto 3, y Fase 4, punto 4: se adelanta a esta fase porque el botón de liberación necesita mostrar la pendiente. |
| 6 | Se quitó la comprobación «la activación está transferida» de `confirm()`: solo una activación transferida puede ser el origen de una pendiente, así que sobraba y ocultaba la regla que de verdad importa (el origen). | Al quitar las reglas una a la vez, ninguna de las dos se detectaba por separado. |

### Fase 4 — Alertas en el panel

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `Alerts::frequentTransfers()` se evalúa después de registrar **cada** transferencia, de autoservicio o del propietario (con destino o «recuperar plaza»), con la licencia bloqueada. Cuenta las transferencias de la licencia con `created_at` en `[ahora − 12 meses, ahora]`, confirmadas o no; con dos o más, abre la alerta o suma un caso a la abierta. | Contrato §8.4, reglas 5 y 6, y decisión 6 del propietario. La ventana incluye su inicio: **propuesta V1.1 n.º 37**. |
| 2 | `CalendarPeriod::monthsBefore()` calcula «12 meses antes» en la zona del cliente, con las reglas de §5.1: el mismo día y la misma hora local, el último día del mes si el día no existe, el primer instante después del salto si la hora no existe y la primera vez si se repite. | Especificación, Fase 4, punto 2: «se calculan con el motor de fechas». |
| 3 | En la alerta de transferencias frecuentes, `attempts` es el número de veces que se repitió la situación mientras la alerta estuvo abierta (una por transferencia), y el detalle guarda cuántas hay en la ventana, su inicio, la zona y las 20 más recientes con su vía. | La especificación pide el número de intentos para el intento bloqueado; para las frecuentes se usa el mismo contador. |
| 4 | Revisar una alerta: el operador y el superadministrador, idempotente por su identificador de operación; una ya revisada se rechaza (`409`). Queda quién y cuándo, y el evento `alert.reviewed` en la auditoría. La cuenta de consulta solo las ve. | Especificación, Fase 4, punto 3. |
| 5 | **Panel:** botón de notificaciones en la barra superior de todas las pantallas, con el número sin revisar (sin número si no hay) y un menú con las 5 más recientes y «Ver todas las alertas»; pantalla «Alertas» (también en la navegación) con las sin revisar primero, filtro por estado y por tipo, y paginación; sección «Alertas» en el resumen; y las alertas de la licencia en su sección «Transferencias». Cada alerta enlaza a su licencia y tiene «Marcar como revisada», que vuelve a la pantalla de donde se pidió. | Especificación, Fase 4, punto 3, y decisión 4 del propietario. Las pantallas definitivas son de la etapa 5. |
| 6 | La auditoría de cada transferencia (`license.transferred`, `offline.transferred`, `license.force_release`) nombra la alerta de transferencias frecuentes que abrió o actualizó; la de un intento bloqueado (`license.transfer_blocked`), la suya. `Alerts` nunca escribe en la auditoría por su cuenta. | La cabeza de la auditoría es el último bloqueo de la transacción. |


### Fase 5 — Archivos del contrato y verificador

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | Tres licencias nuevas en `fixtures/`: la revisión 1 que tenía la computadora anterior, su cierre `revoked` / `transferred` (revisión 2) y la revisión `active` de la nueva (revisión 3, otra activación y otra instalación), las dos firmadas en el mismo instante y con las mismas fechas, cupos, plan, módulos y titular. Usan una licencia propia (`…0012`) para no reutilizar números de revisión. | Especificación, Fase 5, punto 2. El contrato prohíbe reutilizar un número de revisión de una licencia. |
| 2 | Cada licencia y cada caso de revisión dicen qué instalación los verifica (`installation`). El verificador en Go usa esa instalación en lugar de suponer siempre la `a`. | Después de una transferencia, la revisión nueva es de la instalación `b`: con la instalación fija, el verificador la habría rechazado. |
| 3 | Tres casos de revisión nuevos: la computadora nueva acepta su primera revisión de una licencia con revisiones previas; la anterior acepta su cierre, mayor que su revisión; y la revisión de la nueva se rechaza en la anterior (`other_installation`). | Especificación, Fase 5, punto 2, más el error de integración más probable. |
| 4 | `openapi.yaml` ya tenía la ruta desde la Fase 2; aquí se agregó en `refresh` y `deactivate` que confirman la transferencia pendiente. `HttpApiTest` recorre la transferencia por HTTP real (éxito, `ACTIVATION_LIMIT` con `false`, `TRANSFER_LIMIT`, cierre y transferencia otra vez disponible) y valida cada respuesta contra el OpenAPI. | Especificación, Fase 5, punto 1. |
| 5 | `contracts/v1/README.md` describe el flujo desde AD-EL POS: qué hacer con `ACTIVATION_LIMIT` y `transfer_available`, qué mostrar con `TRANSFER_LIMIT`, que la anterior conoce su cierre al consultar y que eso confirma la transferencia, y la limitación de una computadora anterior sin internet. | Especificación, Fase 5, punto 4. |

## 15. Tabla consolidada de propuestas V1.1 (insumo para el contrato `_v2`)

> **Nota de la etapa 5 (Fase 0).** Esta tabla fue el insumo del contrato definitivo. Sus 37 reglas están **incorporadas en la V1.0 definitiva** (`docs/CONTRATO_LICENCIAS_ADEL_POS.md`, anexo de trazabilidad, con la misma numeración), y las n.º 36 y 37 quedaron **aprobadas** como están implementadas (sección 17, decisión 1). La columna «Estado» se conserva como registro de la etapa 4. El número 1.1 queda reservado para el primer cambio posterior.

Todas las propuestas V1.1 registradas entre las etapas 2 y 4, de la n.º 1 a la última, con el texto final de cada regla **tal como quedó implementada** al cerrar la etapa 4 (commit de la Fase 6). El propietario la usará para redactar `CONTRATO_LICENCIAS_ADEL_POS_v2.md`. **El contrato V1.0 no se modificó.**

**Estados:** *aprobada* (como se propuso); *aprobada con nota* (el propietario agregó una regla o eligió la alternativa; la nota dice cuál); *pendiente* (aplicada con el criterio más conservador, espera su respuesta).

| N.º | Sección | Regla final, tal como quedó implementada | Estado |
| --- | --- | --- | --- |
| 1 | §2, §4 | `product_id` es siempre `adel_pos`: el esquema publicado lo fija y el servidor no emite ni firma licencias de otro producto. | Aprobada |
| 2 | §4 | `licensee_name` es la razón social del cliente si está capturada; si no, su nombre comercial. Máximo 190 caracteres. | Aprobada |
| 3 | §8.7 | Los errores de transporte llevan `code: INVALID_REQUEST` con su HTTP estándar: `404` (ruta inexistente), `405` (otro método, con `Allow: POST`), `413` (cuerpo de más de 16 KiB) y `415` (otro tipo de contenido). AD-EL POS decide por `code`. | Aprobada |
| 4 | §5.1 | Una hora local que no existe por un cambio de horario es el primer instante después del salto (02:30 inexistente → 03:00); una hora que se repite es su primera vez. El día y la hora ancla no cambian. | Aprobada |
| 5 | §8.6 | `deactivate` de una activación que ya terminó responde `200` con su revisión de cierre existente (`deactivated`, `transferred` o `revoked`), sin firmar otra. `REVOKED` solo lo responde `activate` (y `transfer`, n.º 36). | Aprobada |
| 6 | §13 | Los casos de renovación, conversión, cambio de plan, mantenimiento y bonificación están en `contracts/v1/fixtures/` desde la etapa 3, y los de la transferencia por autoservicio desde la etapa 4. Corrige la frase de §13 que los asignaba a la etapa 2. | Aprobada |
| 7 | §8.7, §9.1 | `INCOMPATIBLE_SCHEMA` se usa al importar un `.licreq` con una `schema_version` que no se admite. Las peticiones de la API en línea no llevan versión. | Aprobada |
| 8 | §8.7 | El `request_id` de un error es el que envió el cliente, si es un UUID válido; `null` en el desafío y cuando falta o no es válido. | Aprobada |
| 9 | §4, §11 | Los nombres firmados de los planes iniciales son «Plan básico», «Plan elemental» y «Plan premium». El nombre firmado se toma del catálogo cada vez que se firma. | Aprobada |
| 10 | §4 | Retirar la licencia de una computadora desde el panel sin computadora de destino («recuperar plaza») firma su cierre con `status_reason: transferred`, igual que la transferencia del propietario con destino. | Aprobada |
| 11 | §5.2 | El periodo inicial de una licencia sin activar se edita en el panel: tipo, condición, plan y cupos (ver n.º 32). | Aprobada |
| 12 | §9.1 | `renew` de una activación terminada entrega su revisión de cierre; `activate` de la misma instalación (mismo `server_id` y misma llave) que ya está activa entrega su revisión vigente, sin crear otra activación. | Aprobada |
| 13 | §2, §8.3, §9.1 | `app_version` tiene de 1 a 100 caracteres, sin caracteres de control. `server_id` es UUID versión 4 solo en minúsculas; los demás UUID se aceptan en cualquier caja. | Aprobada |
| 14 | §8.6 | La respuesta de desactivar lleva siempre `"status": "deactivated"`; el motivo real va en `status_reason` de la licencia firmada de la misma respuesta. | Aprobada |
| 15 | §9.1 | Un `renew` o `deactivate` sin internet se atiende aunque la licencia esté revocada: la computadora recibe su revisión de cierre. `activate` sí exige una licencia vigente. | Aprobada |
| 16 | §9.1, §3 | `created_at` de un `.licreq` es un instante UTC terminado en `Z`, con 0 a 9 decimales. Es informativo: ninguna fecha de la licencia sale de él. | Aprobada |
| 17 | §4 | El esquema publicado fija `schema_version: "1.0"`, que es lo que el servidor firma; el cliente acepta cualquier versión que empiece con `1.`. | Aprobada |
| 18 | §3 | El esquema publicado admite instantes con 0 a 9 decimales; el servidor firma siempre exactamente 6. | Aprobada |
| 19 | §8.7 | Una petición a la API que llega sin TLS, fuera del desarrollo local, recibe `403` con `INVALID_REQUEST`. | Aprobada |
| 20 | §8.3 | La misma identidad con otra llave, o la misma llave con otra identidad, es otra instalación: recibe `ACTIVATION_LIMIT` (y puede transferir). | Aprobada |
| 21 | §11 | **Sustituye** «aplica a licencias nuevas o en su siguiente renovación»: al renovar, la licencia conserva sus números, y un cambio del catálogo nunca reduce las licencias existentes, ni siquiera al renovar. Los aumentos del catálogo se aplican a las existentes que siguen el plan solo si el propietario lo elige al guardar; cada licencia sube, nunca baja. | Aprobada (decisión del propietario) |
| 22 | §5.3, §5.4, §5.5, §11 | Precios opcionales en MXN y registro del monto cobrado, sin IVA ni facturas; mantenimiento de una perpetua solo por 12 meses; una prueba se convierte en cualquier tipo y plan, desde la fecha de pago; subir de plan con bonificación (suscripción) o pagando la diferencia de los precios perpetuos (perpetua); bajar de plan al vencer lo pagado, y una perpetua no baja; los cambios mixtos se tratan cupo por cupo. | Aprobada (decisión del propietario) |
| 23 | §4, §5.3, §5.6 | `period_starts_at` de una suscripción renovada es la base de la renovación: el vencimiento anterior si pagó antes de que terminara la tolerancia, o la fecha de pago si no. Después de una renovación anticipada queda en el futuro hasta que termina el periodo anterior. | Aprobada con nota: **un `period_starts_at` en el futuro es válido; el estado se calcula solo con `expires_at` (§5.6)** |
| 24 | §5.3 | La fecha de pago no puede ser futura ni anterior al último pago registrado de la licencia. | Aprobada |
| 25 | §5.3, §9.1 | Al aprobar el `renew` sin internet de una computadora que ya liberó la licencia no se registra la renovación: esa computadora recibe su cierre, y la renovación se registra desde el detalle de la licencia. | Aprobada |
| 26 | §4, §5.4 | En una prueba convertida en perpetua, `period_starts_at` es la fecha de pago de la conversión, y las actualizaciones se cuentan desde ella. | Aprobada |
| 27 | §11 (decisión 6 del propietario) | La bonificación de un cambio de plan suma, por **cada periodo pagado que todavía no termina** en el instante del pago (el periodo en curso y los renovados por adelantado), `valor del periodo × segundos no consumidos ÷ segundos del periodo`, con segundos completos. Un periodo que todavía no empieza cuenta completo. Cada parte se redondea al centavo, la mitad hacia arriba, y después se suman. Lo sugerido es `máximo(0, precio nuevo − bonificación)`. | Aprobada con nota: **se adoptó la alternativa** (antes se acotaba al periodo vigente) |
| 28 | §11 (decisión 6 del propietario) | El **valor de un periodo** es lo cobrado más la bonificación que se aplicó en ese pago. Si el periodo vigente no tiene pago registrado, vale el precio del catálogo vigente de su plan y su periodo. | Aprobada con nota: **se adoptó la alternativa** (antes era solo lo cobrado) |
| 29 | §11 (decisiones 6 y 7) | Un cambio que no sube ningún cupo pero cambia el plan (otro plan con los mismos números, u otra marca de personalizada) se programa para el vencimiento en una suscripción, y se rechaza en una perpetua. | Aprobada |
| 30 | §4, §11 (decisión 8) | Mientras espera la reducción de un cambio mixto, la licencia firma el plan nuevo con `custom: false` y el número mayor de los cupos que bajan, hasta que la reducción se aplica. | Aprobada con nota: **mientras espera su reducción, una licencia puede firmar cupos mayores que los de su plan con `custom: false`** |
| 31 | §5.3, §11 (decisión 6) | Decide la fecha de pago, no la de registro: pagado antes del vencimiento es un cambio de plan con bonificación; después, una renovación con plan nuevo, sin bonificación. Una reducción pura que se pide ya vencida es una renovación con plan nuevo y su cobro. | Aprobada |
| 32 | §5.2 | Editar el periodo inicial de una licencia sin activar no registra un pago: es una corrección antes de activar. | Aprobada |
| 33 | §8.4 | `transfer` sobre una licencia sin ninguna activación vigente es una **activación normal**, que no cuenta como transferencia; si es la primera activación, empieza el primer periodo. | Aprobada |
| 34 | §8.4, §9.1 | La transferencia por autoservicio pendiente también **se confirma sin internet**, al aprobar el `.licreq` de `renew` o `deactivate` de la computadora anterior: su solicitud firmada demuestra que es ella, y recibe su cierre. | Aprobada |
| 35 | §8.4 | El superadministrador puede **liberar a mano el contador** de autoservicio cuando la computadora anterior nunca va a volver a conectarse, con motivo obligatorio y nueva autenticación. La transferencia queda confirmada con la forma `manual`, quién y por qué, en la auditoría. La computadora anterior no se entera: si vuelve, recibe su cierre. | Aprobada |
| 36 | §8.4, §8.7 | Un código **retirado de una licencia revocada** (al revocar, el código vigente se retira) responde `403 REVOKED` en `activate` y en `transfer`. Un código retirado de una licencia vigente responde `404 LICENSE_NOT_FOUND`. | **Pendiente.** Alternativa: `LICENSE_NOT_FOUND` para los códigos retirados antes de revocar |
| 37 | §8.4, regla 5 | La ventana de la alerta «más de una transferencia en 12 meses» es `[ahora − 12 meses de calendario, ahora]` en la zona horaria del cliente, **con su inicio incluido**: una transferencia hecha exactamente 12 meses antes, al mismo día y hora local, cuenta. Cuentan las de autoservicio y las del propietario, confirmadas o no. | **Pendiente.** Alternativa: ventana sin su instante inicial |

**Otras decisiones del propietario que el `_v2` puede recoger como texto** (no son propuestas V1.1, porque el contrato ya las implica o son del panel): una prueba también se transfiere por autoservicio, con las mismas reglas; transferir nunca reinicia, extiende ni modifica las fechas de ninguna licencia, porque son de la licencia y no de la activación (decisión 5 de la etapa 4); las alertas se ven en el resumen y en el botón de notificaciones de la barra superior, se marcan como revisadas y no se envían correos (decisión 4 de la etapa 4).

## 16. Decisiones técnicas de la etapa 4: Fase 6 — Panel y cierre

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | `tests/transfers-panel.cjs` simula a AD-EL POS con `tests/panel-api.php`, que usa la API a través de los servicios (como `prepare-panel.php`) sobre la base sintética del panel, y después recorre el panel: alerta en la barra, menú y resumen, detalle con la pendiente, marcar como revisada, liberar el contador y transferencias frecuentes. | Especificación, Fase 6, punto 1. |
| 2 | Antes de liberar el contador, el recorrido vacía el contador de confirmaciones de identidad de la base sintética (`panel-api.php reauth-window`). | Todo el recorrido de Playwright usa la misma cuenta, y sus confirmaciones anteriores agotan el límite real de 10 cada 15 minutos (`429`). El límite no se cambia; solo se reinicia en la base de prueba. |
| 3 | La suite completa se corrió en PHP 8.3 en cada fase desde la 2, y en PHP 8.5 una sola vez, en este cierre. Playwright, en las fases que cambiaron el panel (0, 1, 3 y 4) y en el cierre. | Indicación del propietario a mitad de la etapa. |
| 4 | Sin dependencias nuevas en toda la etapa: ni de Composer ni de npm. | — |

## 17. Decisiones del propietario para la etapa 5

Todas son del 2026-11-17 y están al inicio de la especificación de la etapa (`docs/ETAPA_5_PANEL_CONSTANCIAS_Y_DESPLIEGUE_v2.md`).

| # | Decisión |
| --- | --- |
| 1 | **El contrato definitivo es la V1.0 de `CONTRATO_LICENCIAS_ADEL_POS_v3.md`.** Sustituye al borrador del 16 de noviembre e incorpora las 37 aclaraciones registradas como «propuestas V1.1». Las n.º 36 y 37 quedan **aprobadas** como están implementadas. El formato firmado no cambia: `schema_version: "1.0"`. Se adopta en la Fase 0 con el nombre `docs/CONTRATO_LICENCIAS_ADEL_POS.md` (sección 2). |
| 2 | **Aprobadas** las decisiones J a O de la etapa 4 (AVANCE.md, sección E4-6.4). |
| 3 | **Panel:** se conserva el estilo de base actual (Bootstrap, barra lateral oscura y marca de AD-EL POS). Se puede cambiar lo que haga falta para que sea más profesional, más funcional y más eficiente. Toda decisión de diseño que no esté en la especificación se registra en este documento (sección 18). |
| 4 | **Despliegue:** lo hace el propietario, clonando el repositorio en el VPS, con el mismo patrón de AIDEX: raíz en `public/` y nombres propios en Nginx. En el VPS ya están Nginx 1.24.0, PHP 8.3.6 y MySQL 8.0.46, y AIDEX convive en él. Claude Code no accede al VPS: entrega instrucciones completas y herramientas de verificación. |
| 5 | **Versiones de PHP:** en cada fase, la suite completa solo en PHP 8.3; PHP 8.5 una sola vez, en el cierre. Playwright en las fases que cambian el panel y en el cierre. |

## 18. Decisiones técnicas de la etapa 5

### Fase 0 — Verificación y adopción del contrato definitivo

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | El commit de partida es `b02a14f`, no `315b8e5`: el propietario reescribió el historial con un rebase después del cierre de la etapa 4, y los dos commits tienen **el mismo árbol** (`c637d214…`). Los hashes que citan las secciones anteriores de AVANCE.md son los del historial previo; AVANCE.md, sección E5-0.1, tiene la tabla de equivalencias de la etapa 4. | La especificación pide «`315b8e5` o posterior»; el contenido es idéntico. |
| 2 | Los borradores `docs/CONTRATO_LICENCIAS_ADEL_POS_v2.md` (la «V1.1» que la definitiva sustituye) y `docs/CONTRATO_LICENCIAS_ADEL_POS_v3.md` (idéntico, byte por byte, al contrato adoptado) no se versionan ni se borran: son archivos del propietario. Se versiona la especificación de la etapa. | Conservar el nombre del contrato en el repositorio y no tocar archivos que no son de esta sesión. |
| 3 | Las referencias del código a «propuesta V1.1 n.º N» pasan a «aclaración n.º N del contrato», la numeración de su anexo. El generador de los archivos de prueba (`contracts/v1/generate-fixtures.php`) y el verificador Go no se tocan, ni siquiera sus comentarios. | El número 1.1 queda reservado para un cambio futuro; la especificación pide que los archivos de prueba y el verificador no cambien. |

### Fase 1 — Revisión del panel y propuesta de diseño

El diseño completo está en [docs/PANEL.md](docs/PANEL.md). Estas son las decisiones que la especificación no fija:

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Estado de una licencia en el panel:** revocada, sin activar, vigente, en tolerancia o vencida, calculado con la hora del servidor y las reglas del contrato (§5.6). La prueba vigente se muestra en azul; la revocada en rojo oscuro; la activación transferida o liberada en gris; la licencia sin activar en gris con borde. | La especificación da los colores; el estado «Emitida» de hoy no dice si hay que cobrar. Rojo para lo que pide acción (vencida) y también para lo definitivo (revocada), en otro tono, porque el contrato los agrupa. |
| 2 | **«Por vencer en N días» y «vencidas en los últimos 30 días» se cuentan por fechas de calendario en la zona del cliente**, no por múltiplos de 24 horas desde ahora. Una licencia que vence hoy a las 23:00 entra en «7 días» como «vence hoy». | Es como el propietario piensa los vencimientos y como se firman las fechas (§5.1); la especificación pide probar «el día exacto de vencimiento en la zona del cliente». Incluir el día completo es lo más conservador para cobrar a tiempo. |
| 3 | **Cobros del periodo:** los meses se cortan en la zona del panel (`America/Monterrey`); el alta de 0 de una prueba cuenta como operación y suma 0. | Los pagos son de clientes de varias zonas; el mes que importa es el del propietario. |
| 4 | **Detalle por secciones del lado del servidor** (`?section=`), con una consulta por sección. | Cada sección tiene su URL (se puede compartir y volver), funciona sin JavaScript y no consulta lo que no se muestra. |
| 5 | **Una página por operación comercial** con sus datos ajustables, su resultado y su confirmación. La renovación y el mantenimiento calculan de inmediato con sus valores por omisión; la conversión y el cambio de plan piden primero el destino. | Hoy la vista previa no deja corregir los datos sin volver al detalle; los valores por omisión de la renovación y del mantenimiento son evidentes, los de una conversión o un cambio de plan no. |
| 6 | **Las operaciones sensibles van en su propia página de confirmación** (qué pasará, casilla «Entiendo…», motivo y nueva autenticación): revocar, reemplazar la clave, revelar el código, liberar el contador y recuperar plaza. La transferencia forzada sin internet sigue en la revisión de su solicitud, con la misma confirmación. | La especificación pide confirmación explícita; una página propia deja leer las consecuencias antes de escribir la contraseña. |
| 7 | **Un error de validación en un formulario del panel vuelve a mostrar ese formulario** con el mensaje y lo escrito (nunca contraseñas ni códigos), con el mismo código HTTP (422 o 409). El formulario lleva la dirección de la pantalla de origen y el panel la vuelve a pintar en la misma respuesta, sin guardar nada. | La especificación pide conservar lo escrito. Volver a pintar en la misma respuesta no necesita guardar lo escrito en la sesión ni en una cookie. |
| 8 | **Detalle del cliente** con sus datos, sus licencias y sus pagos; su edición pasa a `/admin/customers/{id}/edit`, y «Emitir licencia para este cliente» abre el formulario con el cliente elegido. | Hoy el «detalle» es solo el formulario. |
| 9 | **Conteo previo a propagar en el catálogo:** la página del plan lleva, agrupados por cupos, los números de las licencias que la propagación alcanzaría, y el navegador calcula cuántas cambiarían y cuántas revisiones se firmarían mientras se escriben los cupos. El servidor aplica la regla de siempre al guardar. | Da la cifra antes de guardar sin una petición por tecla; el resultado real lo sigue diciendo el aviso de después de guardar. |
| 10 | **Navegación en tres grupos** (Operación, Catálogo, Control) con íconos SVG propios; el número de alertas sin revisar y de solicitudes pendientes también en la navegación. Se quita del resumen el aviso de la marca, y de la lista de licencias el filtro por producto (solo existe AD-EL POS). | Menos ruido y lo pendiente a la vista. |
| 11 | **La búsqueda por `server_id` incluye las computadoras anteriores** de la licencia, no solo la activa. | Sirve para encontrar la licencia de una computadora que se transfirió o se liberó. |
| 12 | **Orden por omisión de la lista de licencias:** alta más reciente, como hoy; por vencimiento, las licencias sin fecha van al final. | No cambia lo que el propietario ya conoce; la nueva emisión aparece primero. |

### Fase 2 — Panel definitivo: estructura y pantallas principales

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Las consultas nuevas del panel están en `Infrastructure\PanelQueries`** (resumen, «por vencer», cobros, lista de licencias y de clientes, licencias y pagos de un cliente), y el estado de una licencia en `Domain\LicenseState`, sin base de datos. `ReadRepository` conserva el detalle, las alertas, las solicitudes y la auditoría. | Separar lo nuevo de lo que ya probaba la etapa 4, y probar el estado como regla pura. |
| 2 | **Lo que depende de la fecha de calendario en la zona del cliente se acota en SQL y se termina en PHP**: un rango sobre `expires_at` (índice `ix_license_expiry`) y después `LicenseState::calendarDays` fila por fila. No se usa `CONVERT_TZ`. | `CONVERT_TZ` con nombres de zona necesita las tablas de zonas de MySQL cargadas, que no se pueden dar por hechas en el VPS. |
| 3 | **Migración `009_indice_de_cobros.sql`:** índice `ix_payment_paid_concept(paid_at, concept, amount)` en `license_payments`. | Los cobros del mes suman pagos de todas las licencias por fecha; el único índice con `paid_at` empezaba por `license_id`. `EXPLAIN` sobre el esquema: sin el índice, recorrido completo (`ALL`); con él, el índice cubre la consulta. La tabla es de solo inserción. |
| 4 | **Ningún otro índice nuevo:** «por vencer» y las vencidas recientes usan `ix_license_expiry`; el detalle de un cliente, `ix_license_customer` e `ix_payment_license`; la búsqueda por computadora, `ix_activation_identity`; el filtro de transferencia pendiente, `uq_transfer_pending`; la auditoría de una licencia, `ix_audit_target`. | La especificación pide agregar un índice solo si una consulta lo necesita. |
| 5 | **El filtro de moneda de los cobros no existe:** la base exige `currency='MXN'` (`chk_payment_currency`). | La condición nunca podía fallar (comprobado al quitarla: ninguna prueba la detectaba), y sin ella el índice cubre la consulta. |
| 6 | **Detalle por secciones con su URL** (`?section=summary`, `payments`, `computers`, `revisions`, `offline`, `documents` y `history`); `ReadRepository::license()` carga la cabecera siempre y cada sección solo cuando se abre. Sin sección, carga todo, como antes, para las vistas previas y las pruebas existentes. Una sección desconocida muestra el resumen. | Decisión 4 de la Fase 1. |
| 7 | **Las páginas de confirmación explícita** (revelar código, reemplazar clave, revocar, recuperar plaza y liberar el contador) llegan en esta fase, junto con la barra de acciones que las abre. La casilla «Entiendo…» es obligatoria en el formulario; el servidor sigue exigiendo lo de siempre (motivo y nueva autenticación). | Sin ellas, la barra de acciones no tendría a dónde llevar al quitar los formularios del detalle. Exigir también la casilla en el servidor cambiaría las peticiones de las pruebas y de cualquier herramienta, sin agregar seguridad a la nueva autenticación. |
| 8 | **Las vistas previas de renovación y mantenimiento calculan con sus valores por omisión; las de conversión y cambio de plan muestran primero el formulario del destino.** Un dato que no se puede calcular (por ejemplo, una fecha de pago futura) se muestra junto al formulario con código 422, en lugar de la página de error. | Decisión 5 de la Fase 1. El diseño final del resultado de cada operación es de la Fase 3. |
| 9 | **El detalle del cliente es su pantalla principal** (`/admin/customers/{id}`); su edición pasa a `/admin/customers/{id}/edit`, y guardar vuelve al detalle con un aviso. | Decisión 8 de la Fase 1. |
| 10 | **«Marcar como revisada» desde una licencia vuelve a su sección de computadoras y transferencias** (`return_to` admite `?section=computers`). | Que la alerta revisada se vea donde estaba. |
| 11 | **La lista de secciones del teléfono es un formulario con el botón «Ver»**, sin envío automático al cambiar. | WCAG 3.2.2: elegir una opción no debe cambiar de pantalla sin avisar. |
| 12 | **Las fechas de las alertas, las activaciones, las transferencias, las revisiones, las solicitudes y las constancias de una licencia van en la zona de su cliente**; las de la auditoría y las sesiones, en la del panel. | Regla de texto de `docs/PANEL.md`, sección 7. |
| 13 | La constancia de entrega para activación se llama en el panel **«Constancia de activación y entrega»**, como en la especificación. | Mismo nombre que la Fase 4. |

### Fase 3 — Panel definitivo: operaciones, catálogo y acabado

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Un formulario rechazado vuelve a su pantalla en la misma respuesta.** Cada formulario lleva la dirección de su pantalla (`form_origin`, que agrega `View::fields`); si el envío falla con 422 (un dato) o 401 (la identidad), el panel vuelve a pintar esa pantalla con el mensaje y lo escrito, sin contraseñas ni códigos. Con 409 (otro administrador cambió algo) la vuelve a pintar con los datos actuales y el mensaje, **sin** lo escrito. Sin `form_origin`, o si la pantalla también falla, se muestra la página de error de siempre. | La especificación pide conservar lo escrito ante un error de validación. Con un conflicto, devolver lo escrito podría pisar el cambio del otro administrador al volver a enviar. Las peticiones que no vienen de un formulario del panel (pruebas, herramientas) no cambian. |
| 2 | **Conteo previo a propagar un plan:** la pantalla del plan lleva las licencias que la propagación alcanzaría, agrupadas por sus cupos (`PanelQueries::propagationGroups`, con las condiciones de `PlanService::propagate`), y el navegador calcula con la regla de `PanelQueries::propagationImpact` cuántas cambiarían y cuántas revisiones se firmarían mientras se escriben los cupos. Muestra hasta cinco de esas licencias como ejemplo. | Decisión 9 de la Fase 1. Una prueba de integración compara el cálculo con el resultado real de guardar. |
| 3 | **La revisión de una solicitud sin internet empieza por «Qué pasará al aprobar»**, con el caso exacto (primera activación, misma computadora, transferencia del propietario, renovación, cierre, liberación o licencia revocada) y el estado de la licencia elegida. | La especificación pide la información para decidir. |
| 4 | **La búsqueda de la auditoría también encuentra por el nombre en español** de la operación (por ejemplo, «renovada»). | Antes solo encontraba por el nombre técnico (`license.renewed`). |
| 5 | **Repaso de contraste del estilo heredado:** el pie, los encabezados de las tablas, las etiquetas de los datos, la actividad reciente, la línea del rol de los administradores y el texto de ejemplo de los campos pasan a grises de al menos 4.5:1. | Requisito de accesibilidad de la especificación; varios grises heredados estaban entre 2.5:1 y 3.7:1. |
| 6 | **Los mensajes de validación nombran el campo en español** (`Input::LABELS`): «Escribe o elige el campo «Nombre de contacto»: es obligatorio.» en lugar de «Revisa el campo contact_name.». Un campo sin nombre registrado usa su clave. | Mensajes de error en español claro (especificación, Fase 3, punto 6). |
| 7 | **La lista de solicitudes sin internet muestra el cliente también de una solicitud pendiente** de renovación o desactivación (el de la licencia que trae la solicitud); una activación pendiente dice «Por asignar». Se quitó el filtro por producto. | La información para decidir; solo existe AD-EL POS. |
| 8 | **La revisión de una alerta, el formulario de emisión y las vistas previas conservan lo escrito con el mismo mecanismo**; el JavaScript del formulario de emisión no pisa los cupos ni el monto que volvieron (`data-restored`). | Que el mecanismo de la decisión 1 sirva en los formularios largos. |

### Fase 4 — Constancias PDF definitivas

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **La referencia comercial ya no se imprime en las constancias.** | Es un dato interno: el formulario de emisión la sugiere para «pedido, factura o acuerdo», y una factura es un dato de pago; la especificación pide que las constancias no muestren montos ni pagos. Sigue en el panel. Una prueba de la etapa 2 comprobaba que la constancia nueva la mostraba; ahora comprueba que no aparece en ninguna. |
| 2 | **«Revisión» son dos datos:** la revisión de la constancia (r1, r2…) junto al folio, y la **revisión firmada más reciente** de la licencia al generarla (o «Todavía no se firma» si no se ha activado). | La revisión firmada es la que el restaurante ve en AD-EL POS; la de la constancia identifica el documento en la verificación pública. |
| 3 | **La computadora de la constancia de activación y entrega:** sin internet, la del archivo firmado; en línea, la computadora activa al generarla, o «Se registra al activar». | La especificación pide el `server_id`; en una entrega en línea antes de activar todavía no existe. |
| 4 | **Todas las fechas de la constancia van en la zona del titular, con su nombre**, también la de generación. | Antes la generación iba en la zona del panel. |
| 5 | **Una página A4:** la de licenciamiento con el estilo de base; la de activación y entrega con tamaños y espacios más compactos. Las cinco muestras (tres tipos de licencia y los dos métodos de entrega) caben en una página, y las pruebas lo comprueban. | «Una página A4 cuando sea posible». |
| 6 | **La verificación pública muestra el estado actual con los nombres del panel** (vigente, en tolerancia, vencida, revocada) y agrega **«Sin activar»**; el tipo se llama como el documento. Sigue sin mostrar datos del titular ni de la licencia. | Que coincida con el panel y no diga «Emitida» de una licencia que todavía no se activa. |

### Fase 5 — Nginx: límites de intentos y configuración del sitio

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Un solo archivo de ejemplo**, `deploy/nginx.conf.example`, con el `map`, las zonas, el bloque de HTTP (Certbot y redirección 301 a HTTPS) y el de HTTPS. Se retira `deploy/nginx-http.conf.example`. | La especificación pide la configuración completa del dominio en ese archivo; la prueba con Nginx real la carga entera, con el bloque de HTTP en otro puerto. |
| 2 | **Límites:** API `/v1/` 60 peticiones por minuto por IP con ráfagas de 20; inicio de sesión y verificación en dos pasos 10 envíos por minuto con ráfagas de 5. **Solo los envíos (POST) cuentan** para el inicio de sesión: la clave es vacía en los demás métodos y Nginx no los limita. | Más amplios que los de la aplicación, que se conservan: Nginx detiene ráfagas antes de PHP. Abrir la página de acceso no debe gastar intentos. |
| 3 | **Los errores de la API que responde Nginx (413, 429 y 503) siguen el formato del contrato:** `request_id: null` y `details: {}`. El identificador de correlación va en la cabecera `X-Request-Id`. | El ejemplo heredado ponía el identificador de correlación en `request_id` y no tenía `details`, contra §8.7 (el `request_id` es el del cliente o `null`, y `details` siempre es un objeto). Nginx no lee el cuerpo, así que no conoce el `request_id` del cliente. |
| 4 | **El 429 del inicio de sesión es texto en español** («Demasiados intentos…»), con `Retry-After: 60`. | No es la API: lo lee una persona en el navegador. |
| 5 | **Los archivos ocultos responden 404** (antes 403, con `deny all`). | La especificación pide 404; con la raíz en `public/` no hacen falta otros bloqueos. |
| 6 | **La raíz es `/srv/adelpos-license/app/public`:** el clon del repositorio vive en `/srv/adelpos-license/app` (Fase 6). La tarea diaria entra a esa carpeta. | El despliegue es un clon actualizado por etiquetas, no un paquete por versión con un enlace `current`. |
| 7 | **Nginx 1.24.0:** el ejemplo no usa la directiva `http2` (1.25.1) ni ninguna posterior; `listen 443 ssl` sin parámetros nuevos. Las pruebas locales corren con Nginx 1.31.3; para las directivas usadas (`map`, `limit_req_zone`, `limit_req`, `limit_req_status`, `error_page`, `return`, `add_header … always`) no hay diferencia de comportamiento entre las dos versiones. | Compatibilidad pedida por la especificación. |
| 8 | **Hallazgo: una variable de `map` repetida no hace fallar `nginx -t`** en Nginx 1.31.3 (en 1.24.0 no se pudo comprobar aquí); una definición sustituye a la otra sin aviso (sí falla con una zona repetida). La prueba de convivencia lo documenta, y otra exige el prefijo `adelpos_` en todo lo declarado en el contexto `http`. | La especificación supone que cualquier choque haría fallar `nginx -t`; con las variables no es así, y por eso los nombres propios importan más. |

### Fase 6 — Instrucciones de despliegue

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Un solo clon en `/srv/adelpos-license/app`, de `root`, en una etiqueta** (`git checkout --detach vX.Y.Z`). Actualizar es cambiar de etiqueta en el mismo clon; volver atrás, regresar a la anterior. | La especificación pide clonar el repositorio y desplegar etiquetas («git pull de una etiqueta»). Se descarta el esquema heredado de un paquete por versión con un enlace `current`. |
| 2 | **El clon y `composer install` son de `root`**, con `--no-dev --no-scripts --no-plugins` y `COMPOSER_ALLOW_SUPERUSER=1`. La llave de despliegue vive en `/root/.ssh`, con un alias de SSH propio. | La tarea diaria corre como `root` y ejecuta este código: solo `root` debe poder modificarlo. Sin scripts ni complementos, Composer no ejecuta nada de los paquetes. |
| 3 | **Configuración, llaves, registros, temporales y respaldos fuera del clon** (`shared/` y `backup/`), con los permisos de la guía. La aplicación no usa `var/` con `SIGNING_KEY_DIR` apuntando a `shared/keys/test`. | Se puede volver a clonar o cambiar de versión sin tocarlos. |
| 4 | **El certificado se obtiene con un sitio temporal de solo HTTP** (Certbot en modo `webroot`) y después se instala el sitio definitivo; las renovaciones usan el bloque HTTP del sitio definitivo y un gancho que recarga Nginx solo si `nginx -t` pasa. | El sitio definitivo no pasa `nginx -t` sin los archivos del certificado; el modo `--nginx` de Certbot editaría la configuración de Nginx. |
| 5 | **La tarea diaria llama a `php8.3`** en lugar de `php`. | El nombre exacto del PHP del VPS; no depende de qué versión apunte `php`. Una prueba de la etapa 3 buscaba la línea con `php` y se actualizó. |
| 6 | **La exportación de las llaves públicas** se guarda en `shared/llaves-publicas-test.json` y se copia al proyecto de AD-EL POS para sus versiones de desarrollo. | La especificación pide decir dónde guardarla; es pública. |
| 7 | **`DeployGuideTest`** comprueba que cada herramienta (`bin/`) y archivo (`deploy/`) que la guía nombra existe, que despliega etiquetas desde un clon sin dependencias de desarrollo, que tiene sus 16 secciones y que sus rutas son las de los ejemplos de `deploy/`. | Que la guía no quede vieja cuando cambie el código. |

### Fase 7 — Verificación del despliegue e integración

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **`bin/verify-deployment.php` no abre el panel.** Las cabeceras se revisan en `/assets/app.css` (las pone Nginx) y en la respuesta de la API (la de PHP, a través de Nginx). La API se prueba con `Content-Type: text/plain`, que se rechaza con 415 antes de contar intentos. Una prueba compara `CHECKSUM TABLE` de todas las tablas antes y después. | La especificación pide comprobar «sin modificar nada», y cualquier GET al panel crea una sesión anónima en `admin_sessions`. Alternativa: revisar también `/login`, a costa de una fila que la limpieza diaria borra. |
| 2 | **Permisos esperados, los de la guía:** configuración 0600, carpeta de llaves 0700 y llaves 0600, `shared/log` y `shared/tmp` 0700, todo de `adelpos-license`; respaldos 0700 y `recovery.key` 0600 de `root`; **todo el código** (con `.git`, sin seguir enlaces) de `root` y sin escritura para el grupo ni para otros. La configuración y las llaves deben estar fuera del clon. | La tarea diaria corre como `root` y ejecuta el código: un archivo que otro usuario pueda modificar sería una escalada de privilegios. |
| 3 | **Los permisos de la cuenta de MySQL se comparan exactos** con `SHOW GRANTS FOR CURRENT_USER()`: es un error cualquier privilegio de más o de menos (con las columnas de los UPDATE limitados), cualquier permiso global o sobre toda la base (salvo `USAGE`), sobre otra base o por un rol. La lista pasó de `bin/grants.php` a `Infrastructure\RuntimeGrants`, que comparten los dos comandos; la salida de `grants.php` no cambió (se comparó byte por byte). | La especificación pide «sus permisos exactos». `preflight` solo prueba que no haya UPDATE ni DELETE en las tablas de historia. |
| 4 | **Una migración registrada en la base que este código no tiene es un error.** | Pasa al volver a una etiqueta anterior después de migrar sin restaurar el respaldo, que la guía (paso 14) prohíbe. |
| 5 | **El entorno de firma esperado es `test` por omisión** (`--license-environment`). | El VPS es de pruebas (contrato §3). Alternativa: exigir la opción siempre. |
| 6 | **Tarea diaria:** el timer debe estar cargado, activo y habilitado, y la última ejecución terminar con 0 (si no, Error); es Advertencia si todavía no ha corrido, si pasaron más de 36 horas o si no se puede consultar systemd. **Certificado:** Advertencia si vence en menos de 14 días (Certbot renueva a los 30). Solo los Error dan el código de salida 1. | Advertencia para lo que puede ser normal justo después de instalar; Error para lo que deja el servicio mal. |
| 7 | **Opciones para pruebas** (`--ca-file`, `--systemctl`, `--code-dir`, `--app-user`, `--admin-user`, `--backup-dir`, `--http-url`), documentadas en `--help`. Las pruebas corren el comando contra la pila real (TLS, Nginx, PHP-FPM y MySQL), un systemd de prueba y un sitio mal configurado servido con `php -S`. | Que cada regla se pruebe con su caso, sin necesitar root ni systemd. |
| 8 | **PHP 8.3, las extensiones y MySQL 8** se revisan con las mismas reglas que `preflight`. No se comprobaron quitándolas: necesitarían otro PHP u otro servidor de base de datos. | Son reglas heredadas de la etapa 1; se registra para no darlas por probadas. |
| 9 | **`docs/INTEGRACION_ADEL_POS.md`** recomienda copiar `contracts/v1/` al proyecto de AD-EL POS desde la etiqueta `v1.0.0`, sin cambios, y distingue tres juegos de llaves: las de los archivos de prueba (solo pruebas automáticas), las del entorno `test` (versiones de desarrollo) y las de producción (otro servidor). | Es orientación: cada regla remite a su sección del contrato. |

## 19. Decisiones del propietario para la etapa 6

Todas son del 2026-11-30 y están al inicio de la especificación de la etapa (`docs/ETAPA_6_CONTRATO_V1_1_CLOUD_Y_DESBLOQUEO.md`).

| # | Decisión |
| --- | --- |
| 1 | **Contrato V1.1** (`CONTRATO_LICENCIAS_ADEL_POS_v4.md`): compatible con los clientes 1.0. Las licencias nuevas se firman con `schema_version: "1.1"`. Se adopta en la Fase 0 con el nombre `docs/CONTRATO_LICENCIAS_ADEL_POS.md` (sección 2) y no se modifica después. |
| 2 | **ADEL POS Cloud:** código `cloud`, nombre visible «ADEL POS Cloud»; se firma en `features` (`"cloud": true`) y sus condiciones en `feature_terms` (contrato §4.1); reglas de venta y cobro del contrato §11.5. **Catálogo inicial:** ningún plan la incluye y el precio del agregado queda vacío; el propietario los configura en el panel. |
| 3 | **Desbloqueo de hora:** archivo `.unlock` firmado (contrato §9.3). El trato con el cliente y la entrega del archivo los hace el equipo de AD-EL POS. |
| 4 | **G-1:** se corrige el servidor. Un `request_id` reutilizado con otro contenido responde `409 REQUEST_CONFLICT` antes de verificar la prueba (contrato §8.7). |
| 5 | **Cupos por terminal**, también en cajas que comparten turno (contrato §7). No cambia nada del servidor: solo se documenta para la integración. |
| 6 | **Correcciones del primer despliegue** (Fase 1): se incluyen en esta misma versión, para que el VPS se actualice una sola vez. |
| 7 | **Versiones de PHP:** en cada fase la suite completa solo en PHP 8.3; PHP 8.5 una sola vez, en el cierre. Playwright en las fases que cambian el panel y en el cierre. |
| 8 | **Claude Code no accede al VPS.** El propietario actualiza con las instrucciones de la Fase 7. |

## 20. Decisiones técnicas de la etapa 6

### Fase 0 — Adopción del contrato V1.1

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | El contrato V1.1 se copió byte por byte de `docs/CONTRATO_LICENCIAS_ADEL_POS_v4.md`, el único archivo con ese nombre en el equipo. La especificación lo cita como `../CONTRATO_LICENCIAS_ADEL_POS_v4.md` (relativo a la especificación, en `docs/`, no existe; en la carpeta superior del repositorio solo está el borrador del 16 de noviembre). El borrador `_v4` queda sin versionar y sin tocar, como los `_v2` y `_v3` de la etapa 5. | Es el archivo que el propietario dejó junto con la especificación; la prueba del SHA-256 lo fija. |
| 2 | **Formato del código comercial (§8.3):** el alfabeto, la longitud, la agrupación 3-4-4-4, la ausencia de dígito de control, los guiones opcionales y las mayúsculas o minúsculas ya cumplían el contrato. **Única diferencia:** el normalizador usaba `trim()`, que además del espacio quita tabuladores, saltos de línea, retornos, tabulador vertical y el carácter nulo en los extremos; ahora solo quita espacios (U+0020). **No cambia nada observable:** por la API esos caracteres nunca llegan al normalizador, porque la validación general de cada campo rechaza los caracteres de control antes (`400 INVALID_REQUEST`), y el `license_key` de un `.licreq` nunca se busca. No se detuvo la etapa por eso; queda como consulta al propietario. | El contrato acepta «espacios al inicio o al final»; cualquier otro texto está mal formado. Que la función pura acepte solo lo que el contrato escribe evita que un uso futuro (o una copia en AD-EL POS) acepte de más. |


### Fase 1 — Correcciones del primer despliegue y G-1

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **G-1 en línea:** si el `request_id` ya existe, `ActivationService` compara primero vía, acción y el digest del contenido normalizado (que cubre todos los campos, incluidos el desafío y la prueba). Distinto: `409 REQUEST_CONFLICT`, sin verificar la prueba, sin tocar el desafío nuevo y sin guardar nada. Idéntico: la respuesta guardada, **sin volver a verificar la prueba**: el digest coincide solo si la prueba es la misma que ya se verificó al guardarla. La misma comparación se repite dentro de la transacción, para dos peticiones simultáneas con el mismo `request_id`. | Contrato §8.7 y decisión 4 del propietario. Antes se verificaba la prueba nueva contra el mensaje guardado, y un desafío nuevo bien firmado recibía `401 INVALID_PROOF`. |
| 2 | **G-1 sin internet:** al importar un `.licreq`, el sobre y su contenido se leen y se compara su `request_id` con lo ya guardado **antes de verificar la firma** (`OfflineRequest::parse` separado de `verify`). Otro contenido o la vía en línea: 409. | El contrato §8.7 pide el mismo orden «en línea o sin internet». Antes, una firma inválida con un `request_id` ya usado recibía 401. |
| 3 | **`configure.php`:** la prueba de conexión **no elige la base** (quita `dbname` del DSN): en una instalación nueva la cuenta de la aplicación recibe sus permisos en el paso 6, y con la base elegida MySQL responde 1044 aunque la contraseña sea correcta (lo detectó la revisión de la guía y se comprobó en MySQL 8.0.46). La pregunta nombra la cuenta («Contraseña de la cuenta de la aplicación (adelpos_license_app)»), y se rechaza una contraseña vacía. Si MySQL no responde en ese DSN (error 2002), el mensaje es el de 1.3, «No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.», en lugar de «Revisa la contraseña»; cualquier otra falla da el mensaje de 1.2. En ningún caso se escribe el archivo. | Nombrar la cuenta evita confundirla con la de migración (fue lo que pasó en el primer despliegue). Pedir revisar la contraseña cuando el servicio está caído haría perder tiempo. |
| 4 | **Mensajes de la consola sin comillas invertidas:** «Revisa DB_PASSWORD en la configuración.». Solo se reconoce el `PDOException` que llega a `consoleRun`, no uno envuelto en otra excepción. **Con `--user`** (`migrate.php` y `signing-key.php`), la contraseña no sale de la configuración sino de lo que se escribió: un 1045 dice «MySQL rechazó la contraseña que escribiste para la cuenta de --user. Vuelve a ejecutar el comando.». | En una terminal las comillas de Markdown se verían tal cual. Los comandos conectan con `Database::connect`, que deja pasar el `PDOException` sin envolverlo. Pedir revisar `DB_PASSWORD` cuando se escribió mal la de migración llevaría a cambiar la configuración que está bien. |
| 5 | **Conflicto al guardar (1.4):** un formulario cuya versión ya no es la vigente lanza `Problem::stale` (409 con qué se editaba, la versión vista y la actual). El panel vuelve a pintar la pantalla con los datos actuales, **lo escrito** (nunca contraseñas ni códigos; las casillas «Entiendo…» y la nueva autenticación no se rellenan nunca) y la lista «Qué cambió mientras editabas» (operación, fecha, quién y su nota). El formulario ya lleva la versión nueva: guardarlo otra vez es la confirmación. Aplica a todos los formularios con versión: las operaciones de la licencia (renovar, convertir, cambiar de plan, mantenimiento, periodo inicial, cancelar el cambio programado, revocar y reemplazar la clave), su información administrativa, la decisión y la liberación sin internet, los planes (editar y archivar), los clientes y los productos. Los demás 409 siguen como en la etapa 5: datos actuales, sin lo escrito. | La especificación lo pide para la licencia y la Fase 6 «en todos los formularios que lo usan». «Qué cambió» sale del historial de la licencia (`license_changes`, versionado), de los cambios administrativos y, para planes, clientes y productos, de sus eventos de auditoría, uno por versión. |
| 6 | **Guía de despliegue (1.5):** además de lo pedido, todo comando que pide contraseña va solo en su bloque con la marca `# Pide contraseña`, también en el ensayo de restauración (12.3); `sudo -v` antes de pegar bloques largos (sudo también puede pedir contraseña a mitad de un pegado); `sudo nginx -t` antes de buscar los nombres `adelpos_` (si la configuración falla, `nginx -T` no imprime nada y la búsqueda vacía parecería correcta); la revisión posterior de los nombres antes de recargar Nginx; `install -d` de la carpeta `acme-challenge` antes del archivo de prueba (Certbot puede borrarla); y en 12.3, `REVOKE IF EXISTS` como alternativa si algún permiso ya se había quitado. `shared/keys/test` se crea en el paso 2 con su dueño, y se comprueba después del 5 y justo después de generar la llave. | Errores reales del primer despliegue y sus variantes. `DeployGuideTest` comprueba cada corrección leyendo la guía (39 textos quitados uno a uno, todos detectados). |
| 7 | **La sección 14 de la guía no se tocó en esta fase:** la reescribe la Fase 7 con el paso de `v1.0.0` a `v1.1.0`. La prueba de «un comando por bloque» excluye por ahora esa sección. | La especificación pone el procedimiento de actualización en la Fase 7. |


### Fase 2 — Contenido firmado 1.1 y verificador

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **El servidor firma `schema_version: "1.1"` y solo la función `cloud`** (`LicenseContent::FEATURES`). Su validación, además de lo que pide la especificación (claves iguales en los dos objetos, valores `true`, condición con exactamente `source` `plan`/`addon`, `until` con seis decimales y `grace_days` 0 a 30), exige los valores de la tabla del §11.5: una perpetua nunca por plan, una prueba nunca como agregado, la tolerancia de la licencia por plan y 5 como agregado, y, salvo en una perpetua, `until` nunca después de `expires_at`. | El contrato dice que en V1.1 la única función definida es `cloud`, y el §11.5 fija sus condiciones. Validarlas al firmar es la última defensa si el ciclo comercial (Fase 3) se equivoca. |
| 2 | **Los módulos del catálogo de productos ya no se habilitan en una licencia.** El servicio rechaza una lista no vacía (al emitir y al cambiar), el panel ya no muestra esas casillas (en su lugar, una nota de ADEL POS Cloud) y, si una licencia tuviera un módulo habilitado por datos anteriores, se firmaría sin condición y la validación lo rechaza: **no se firma nada** hasta deshabilitarlo (guardar la lista vacía sigue permitido). El catálogo de módulos del producto y sus tablas no se tocan. | Desde V1.1 el servidor nunca firma una función sin su condición, y los módulos no tienen condiciones en el contrato. AD-EL POS nunca tuvo módulos (etapa 1: `features: {}`); en el VPS no debería haber ninguno, y la guía de actualización lo comprueba antes de migrar. Alternativa: descartarlos en silencio al firmar, que cambiaría derechos firmados sin una decisión. |
| 3 | **El estado de ADEL POS Cloud vive en la licencia** (migración `010_funciones_de_la_licencia.sql`): `cloud_source`, `cloud_until`, `cloud_grace_days` y, solo en un agregado de perpetua, su ancla (`cloud_anchor_day`, `cloud_anchor_local_time`). Una restricción `CHECK` exige que esté completo o vacío, la tolerancia de 0 a 30, el ancla solo en un agregado, y que una perpetua no la tenga por plan ni una prueba como agregado. Cada firma lee esas columnas: las transferencias y las revisiones de cierre las conservan sin código adicional. | La función es de la licencia, como las fechas (§8.4 y §11.5, «Transferencias»). La Fase 3 decide esos valores; la firma solo los refleja. |
| 4 | **`server_time` del desafío se adelantó a esta fase** (era de la Fase 5). | El OpenAPI nuevo se preparó junto con los esquemas y el verificador, y sus pruebas comparan las respuestas reales del servidor: sin `server_time`, fallarían. Es una línea, sin otra consecuencia. |
| 5 | **Los archivos del contrato (esquemas, verificador, casos de prueba, OpenAPI y la prueba de compatibilidad) los preparó un agente en una copia aislada**, a partir del contrato, sin usar el código del servidor; los integré y concilié con el servidor. La prueba `LegacyVerifierCompatibilityTest` extrae el verificador de la etiqueta `v1.0.0` con `git archive`, lo corre con Go sin red contra las 14 licencias 1.1 y exige que las acepte; como control, una firma alterada debe rechazarse. | La especificación pide un generador independiente del servidor; la comparación con el servidor la hacen `ContractFilesTest` y las pruebas de integración. |
| 6 | **Las licencias 1.0 de los archivos de prueba se conservan sin cambios**: cumplen el esquema (que admite 1.0 y 1.1) y su firma, pero el validador del servidor ya no las acepta tal cual. Las 1.1 que el servidor debe poder firmar son las de `feature_licenses`; `unknown-feature` (una función desconocida, para el cliente) es la excepción: el servidor no la firma. | El contrato pide que la 1.0 siga siendo válida para los clientes; el servidor firma solo 1.1. |
| 7 | **Las pruebas que necesitaban «un cambio de derechos firmado»** (antes, cambiar módulos) usan `MySqlFixture::toggleCloud`, que pone o quita ADEL POS Cloud y firma, con los bloqueos de una operación comercial. | Sustituye a los módulos hasta que la Fase 3 dé las operaciones reales. |
| 8 | **El paquete de despliegue incluye `contracts/v1/unlock.schema.json`**, junto al esquema de la licencia y el OpenAPI. | El OpenAPI lo referencia. |

### Fase 3 — Reglas comerciales de ADEL POS Cloud

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **La función por plan es una regla pura (`Domain\CloudEntitlement`)** que se aplica al activar (la primera vez), renovar, convertir, cambiar de plan, aplicar un cambio programado y propagar el catálogo, con el catálogo vigente en ese momento. Las transferencias, las revocaciones, el mantenimiento y la edición del periodo inicial no la cambian. Si cambia, se guarda en la licencia, queda un evento en `license_cloud_events` y la operación firma su revisión, en la misma transacción. | Contrato §11.5: «al emitir, activar, renovar, convertir, cambiar de plan o propagar el catálogo, la función por plan se decide con el catálogo vigente en ese momento». Al emitir no hay fechas: se decide al activar. |
| 2 | **Cuando el plan deja de incluirla** (porque el catálogo la quitó o porque la licencia pasó a un plan que no la incluye), la licencia conserva la condición que tenía **con el mismo `until`, sin extenderlo nunca**, y la deja en la primera decisión posterior a su tolerancia (`until` + días de tolerancia). **Termina de inmediato** al aplicarse una bajada programada (la tarea diaria firma la revisión sin la función), al convertir una prueba (reglas del tipo nuevo) y cuando una prueba cambia de plan («sigue a su plan»). | Contrato §11.5: «una renovación, anticipada o no, firma la función con ese mismo `until` y nunca la extiende»; con la renovación dentro de la tolerancia todavía está activa, por eso no se quita antes de que pase. La subida de una suscripción a un plan que no la incluye no está escrita: se trata como la bajada, conservándola hasta el vencimiento pagado. |
| 3 | **Una renovación anticipada con una bajada programada pendiente** firma `cloud` solo hasta el instante de la bajada, aunque el periodo renovado sea más largo. | §11.5: «se conserva hasta el instante programado de la bajada». |
| 4 | **El agregado se conserva** al renovar o cambiar de plan si el plan no la incluye, pero nunca pasa del vencimiento de la suscripción: si un cambio de plan deja un periodo más corto, su `until` se recorta. | §11.5: «`until` nunca pasa de `expires_at`». |
| 5 | **El cálculo del cobro (`Domain\CloudCharge`)** sigue al pie de la letra el §11.5: cortes de la licencia en suscripción (con su ancla vigente, también después de una renovación tardía que la cambió), ancla del primer pago en perpetua, tolerancia de 5 días exclusiva para el pago siguiente, proporcional con días de calendario locales y redondeo al centavo con la mitad hacia arriba en enteros. Reproduce los 25 cobros que los archivos de prueba calcularon a mano. Pagar el día del corte, aunque sea antes de su hora, cubre el periodo completo hasta el corte siguiente (la regla compara fechas locales). | Contrato §11.5. |
| 6 | **La fecha de pago del agregado no puede ser anterior al último pago de la licencia**, de cualquier concepto, ni futura: la misma regla de toda operación de la licencia. | §11.2: los pagos del agregado «se registran igual, como operaciones propias de la licencia»; la especificación pide «no anterior al último pago del agregado», que esta regla también cumple. Alternativa: comparar solo con los pagos del agregado. |
| 7 | **El agregado se puede activar sobre una suscripción que conserva la función por plan** después de que su plan dejó de incluirla (la condición pasa a «agregado» desde la fecha de pago). | El contrato solo prohíbe el agregado si el plan «ya incluye» la función. Alternativa: no venderlo hasta que pase el `until` que conserva, para no cobrar días que ya tiene. |
| 8 | **Quitar ADEL POS Cloud de un plan exige confirmarlo** cuando alguna licencia la tiene por ese plan (`confirm_cloud_removal`); el servicio lo rechaza sin la confirmación y dice cuántas licencias son. Al guardar deja una alerta `cloud_plan_removed` por licencia (una abierta por licencia; si se repite antes de revisarla, suma un caso). | §11.5: el panel muestra cuántas licencias y clientes quedan afectados y pide confirmar. Exigirlo también en el servidor protege de un envío sin la vista previa. |
| 9 | **La propagación de «Incluye ADEL POS Cloud»** alcanza a las mismas licencias que la de los cupos (que siguen el plan, no personalizadas, no revocadas, vigentes o en tolerancia), y solo si se elige «también a las existentes». Una licencia personalizada la recibe por plan en su siguiente decisión (por ejemplo, al renovar). | §11.1: una licencia personalizada «deja de seguir al plan» para la propagación; §11.5 decide la función por plan con el catálogo vigente en cada operación. |
| 10 | **El precio del agregado vive en el producto `adel_pos`** (`products.cloud_addon_price`), con su versión y su evento de auditoría `catalog.cloud_addon_price_updated`. | Es un precio único del catálogo, igual para todos los planes; la tabla del producto ya tiene versión y permisos de actualización. |
| 11 | **El formulario del plan ya tiene la casilla «Incluye ADEL POS Cloud»** y la confirmación para quitarla (la vista previa del impacto llega en la Fase 6). | Sin la casilla, guardar un plan desde el panel la desmarcaría. |

### Fase 4 — Desbloqueo de hora

La preparó un agente en una copia aislada, a partir del commit de la Fase 2; la integré sobre la Fase 3 y la revisé.

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Roles:** superadministrador y operador, los que aprueban una solicitud sin internet, sin permiso adicional; la cuenta de consulta nunca. | Especificación, Fase 4. Alternativa: exigir al operador el permiso «descargar archivos sin internet», o solo el superadministrador. |
| 2 | **El formulario lleva la computadora (`activation_id`) que mostró la confirmación**, no la versión de la licencia: si la computadora activa cambió mientras tanto, responde 409 y no firma. Una nota administrativa u otro cambio comercial no lo bloquea. | El desbloqueo depende de la computadora, no de los datos comerciales. Alternativa: `row_version` con `Problem::stale`. |
| 3 | **El mismo formulario enviado dos veces no firma otro ni entrega nada**: `Operations` no guarda el archivo (igual que la clave comercial), y el segundo envío vuelve a la sección con «Ese formulario ya había generado su desbloqueo de hora, y el archivo no se guarda. Si no se descargó, genera otro.». | §9.3 y la especificación: no se guarda una copia descargable. Alternativa: firmar otro en cada envío. |
| 4 | **`license_unlocks` guarda para qué licencia y activación, quién, con qué operación, la llave y su entorno, la vigencia y el motivo**, sin el JWS ni su SHA-256. Es de solo inserción; la cuenta de la aplicación solo tiene `SELECT, INSERT`, y `bin/preflight.php` la revisa como tabla de historia. | Especificación: quién, cuándo, motivo, `unlock_id` y vigencia; sin copia. Alternativa: guardar el SHA-256 para reconocer un archivo presentado después. |
| 5 | **Nombre del archivo:** `adelpos-desbloqueo-<8 del server_id>-<AAAAMMDD-HHMM>.unlock`, con la hora de `issued_at` **en la zona del cliente** (si la zona no es válida, la del panel). `Content-Type: application/jose` (JWS compacto, RFC 7515), `Content-Disposition: attachment` y `Cache-Control: no-store`. | Las fechas de una licencia se muestran en la zona de su cliente; `application/jose` evita que el navegador agregue `.txt`. Alternativas: UTC; `text/plain`, como el `.lic`. |
| 6 | **`Jws::sign` acepta solo los dos `typ` del contrato** (licencia y desbloqueo), y `SigningKeys::sign` firma el desbloqueo con la misma llave activa y las mismas protecciones. `Domain\UnlockContent` arma y valida los diez campos de §9.3 antes de firmar (`expires_at` = `issued_at` + 24 horas exactas; `unlock_id` UUID v4 en minúsculas, más estricto que el esquema). | §3 y §9.3. |
| 7 | **Respuestas:** licencia revocada, sin computadora activa o con otra computadora: 409; `activation_id` mal formado: 400; sin motivo: 422; identidad: 401; cuenta de consulta: 403. | Los códigos del panel para cada caso. |
| 8 | **Panel:** el botón «Generar desbloqueo de hora» en la barra de acciones, después de «Constancias», solo con computadora activa; la confirmación con el estilo de las operaciones sensibles (qué pasará, la computadora abreviada, «vence en 24 horas», motivo, «Entiendo…», contraseña y código); y la sección «Desbloqueos de hora» (`?section=unlocks`) con quién, cuándo, la computadora, el motivo, la vigencia («Vigente» o «Vencido») y el `unlock_id`, hasta 50 filas. | Especificación, Fases 4 y 6. |
| 9 | **Una defensa no se puede comprobar quitándola:** que el entorno de la llave que firmó sea el del contenido. La llave activa sale del ámbito del entorno configurado y la llave foránea de `signing_scopes` impide que difieran; se conserva por paridad con `RevisionPublisher`. | Se registra para no darla por probada. |

### Fase 5 — API, OpenAPI y casos de prueba

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Lo que pide la Fase 5 se hizo en la Fase 2**, junto con los esquemas y el verificador: el `server_time` del desafío, el OpenAPI (con `server_time`, el patrón de `license_key`, la regla del `409 REQUEST_CONFLICT` y los dos esquemas) y todos los casos nuevos del §13, generados y comprobados con `--check`, que el verificador de referencia ejecuta junto con los de la 1.0 (DECISIONS, Fase 2, n.º 4 y 5). Esta fase agrega la comprobación que faltaba contra el servidor real. | El generador, el verificador y el OpenAPI se prepararon a la vez y sus pruebas comparan las respuestas reales del servidor. |

### Fase 6 — Panel

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **ADEL POS Cloud tiene su propia sección del detalle** (`?section=cloud`, después de «Resumen»), con el estado, la vigencia, la tolerancia, el próximo corte, el precio del agregado, el aviso de retiro del plan, las acciones que aplican y el historial de la función. El resumen muestra el estado con un enlace a la sección. | La especificación pide la sección «ADEL POS Cloud»; el detalle ya se organiza por secciones con su dirección (decisión 4 de la Fase 1 de la etapa 5). |
| 2 | **Estados en el panel** (`Domain\CloudState`), con la hora del servidor: «Incluida en el plan» (verde), «Agregado mensual» (azul), «Vencida» (rojo, cuando pasó `until` + tolerancia) y «No la tiene» (gris con borde). «Próximo corte»: con el agregado, su `until`; sin él, en una suscripción activada, el corte siguiente de la licencia; en una perpetua sin agregado, no hay. | Los cuatro estados de la especificación, con los colores de estado del panel. |
| 3 | **Activar y pagar el agregado comparten una página** (`/admin/licenses/{id}/cloud`): el servicio sabe si es el primer pago o uno siguiente; la página se titula «Activar el agregado…» o «Registrar pago del agregado…». **Quitarlo** tiene su página con qué pasará, motivo y la casilla «Entiendo…», **sin nueva autenticación**. | La especificación pide motivo obligatorio y auditoría para quitarlo, no nueva autenticación; las demás operaciones comerciales tampoco la piden. Alternativa: pedirla, como en revocar. |
| 4 | **El precio del agregado se edita debajo del catálogo de planes** (`/admin/plans`), y el catálogo muestra la columna «ADEL POS Cloud». | Es la configuración del catálogo; el propietario ya administra ahí los precios. |
| 5 | **«Por vencer» de los agregados:** solo los de 7 días de calendario en la zona del cliente, en un bloque propio debajo de la lista de licencias por vencer, con enlace a su sección. | La especificación pide «los agregados de ADEL POS Cloud que vencen en 7 días»; separarlos evita mezclar el vencimiento de la licencia con el corte del agregado. |
| 6 | **Las alertas de ADEL POS Cloud enlazan a la sección «ADEL POS Cloud»** de la licencia; las de transferencias, a «Computadoras y transferencias». | Que la alerta lleve a donde se ve lo que pasó. |

### Fase 7 — Documentación y actualización del VPS

Las guías de integración, la sección 14 de la guía de despliegue y las comprobaciones nuevas de `verify-deployment` las preparó un agente en una copia aislada; `docs/PANEL.md` y `OPERATIONS.md` los actualicé yo, con el panel ya terminado.

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **`verify-deployment` comprueba el `server_time` del desafío en el código instalado** (`ActivationService::challengeResponse`, la función pura que usa `challenge()`), **no con una petición real**. | Una petición real escribe en `activation_challenges` y `rate_limit_buckets` (comprobado: la comparación de tablas falla) y gasta un intento del límite por IP; la especificación pide «sin modificar nada». No demuestra que PHP-FPM ya sirva el código nuevo: lo cubren la recarga de la guía y la comprobación siguiente. Alternativa: la petición real, exceptuando esas dos tablas. |
| 2 | **«Versión de la licencia firmada»:** Error si el código instalado no firma `"1.1"`; OK sin revisiones, con la última en 1.1 o con una 1.0 anterior a la actualización (el `applied_at` de la migración 010); **Advertencia** si la última es 1.0 y posterior a la actualización (la firmó un código distinto del instalado: falta recargar PHP-FPM). | Una 1.0 de antes de actualizar es lo normal justo después; advertirla sería una advertencia permanente. |
| 3 | **Sección 14 de la guía, de `v1.0.0` a `v1.1.0`:** subir la etiqueta; aviso de mantenimiento comprobado (503); respaldo previo anotado; **ninguna licencia con módulos** (después del aviso y del respaldo, para que nadie habilite uno en medio; si hay alguno, no actualizar y consultar); `fetch --tags` y el error `--detach`; Composer; las migraciones **010, 011 y 012** exactas; `grants.php` con las tablas nuevas; `preflight --require-signer`; `deploy/` sin cambios desde `v1.0.0` (una prueba lo comprueba con git); recarga y `verify-deployment`. Cada comando con contraseña va solo en su bloque, también aquí (la prueba ya no excluye la sección 14). | Especificación, Fase 7. |
| 4 | **Paso atrás:** si la 010 no se aplicó, volver a `v1.0.0`; si se aplicó, **solo si no se firmó ninguna revisión después de la 010**, restaurar el respaldo previo en una base nueva `adelpos_license_restaurada` con la cuenta de migración, quitarle todo a la de la aplicación y volver a darle sus permisos sobre la base restaurada, y cambiar solo `DB_DSN`. Si ya se firmó algo, no restaurar y consultar. | La regla de la guía (las migraciones no se deshacen) y del contrato §10: una base restaurada volvería a usar números de revisión que AD-EL POS rechaza. Alternativa: una cuenta de restauración y otra configuración, como en el ensayo 12.3. |
| 5 | **`docs/INTEGRACION_ADEL_POS.md`** se reescribió para la V1.1 (contenido 1.1 y compatibilidad, evaluar una función, `server_time`, formato del código, G-1, consulta antes del `until` de `cloud`, `.unlock`, «hora no confiable» y cupos por terminal), y **`docs/INTEGRACION_CLOUD.md`** es nuevo, para el proyecto ADEL POS Cloud (llaves por entorno, §10.1, `EvaluateFeature`, qué hacer con cada caso y la limitación del retiro anticipado). Las dos citan el SHA-256 del contrato y `IntegrationGuidesTest` comprueba que cada sección, ruta, nombre de Go, cifra y motivo que citan existe. La guía de la nube va en el paquete de despliegue. | Especificación, Fase 7. |
| 6 | **`docs/PANEL.md`** tiene las secciones 3.8 (ADEL POS Cloud) y 3.9 (desbloqueo de hora); **`OPERATIONS.md`**, cómo configurar y cobrar ADEL POS Cloud, cómo generar un desbloqueo, la alerta nueva, las dos comprobaciones nuevas, el paquete y que **al rotar la llave, ADEL POS Cloud también debe confiar en la nueva antes de activarla**. | Especificación, Fase 7. |

### Fase 8 — Cierre

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Los documentos generales describen la versión 1.1.0** y el contrato V1.1: el estado de `README.md`, `ARCHITECTURE.md`, `SCHEMA.md`, `SECURITY.md`, `OPERATIONS.md` y `TEST_PLAN.md`. `ARCHITECTURE.md` tiene la sección 14 nueva (contenido 1.1, quién tiene la función, cobro del agregado, catálogo, desbloqueo, compatibilidad y las correcciones del primer despliegue), y «Pendiente para después» pasa a la 15. | Que lo que lee quien llega al proyecto coincida con el código etiquetado. |
| 2 | **Las referencias a «V1.0» de los registros de las etapas anteriores** (AVANCE, DECISIONS, las especificaciones y los borradores del contrato) y la línea de la guía que dice que en la 1.0.0 los módulos se ven en el detalle **no se cambian**. | Son el registro de lo que era cierto entonces; la guía habla del VPS que todavía tiene la 1.0.0. |
| 3 | **El borrador `docs/CONTRATO_LICENCIAS_ADEL_POS_v4.md` no lo versiono ni lo borro.** Es idéntico al contrato adoptado. Los `_v2` y `_v3` los versionó el propietario en su propio commit (`b70f0f3`). | El propietario decide qué hacer con sus borradores. |
| 4 | **Las consultas al propietario del cierre son 20** (AVANCE, E6-8.5). Dos son detalles del texto del contrato (§4 frente al §4.1 y la cita de §10.2 del §9.3) que no se corrigieron porque el contrato no se modifica después de adoptarlo. | La especificación: «Después de adoptarlo, no lo modifiques». |
| 5 | **Defecto visual corregido al revisar las capturas:** en el formulario del plan, el bloque de ADEL POS Cloud ponía «ADEL POS Cloud» dentro del círculo numerado, que lo partía en tres líneas. Ahora es el bloque **04, «ADEL POS Cloud»**, y «¿A qué licencias aplican los cupos nuevos?» pasa a ser el 05. `docs/PANEL.md` lo nombra entre los bloques del formulario. | Los demás bloques llevan un número en ese círculo. |

## 21. Decisiones del propietario para la etapa 7

Son del 2026-12-01 y el 2026-12-02 y están al inicio de la especificación de la etapa (`docs/ETAPA_7_V1_1_1_LISTA_PARA_LA_NUBE_v2.md`, que sustituye a la primera versión).

| # | Decisión |
| --- | --- |
| 1 | **Contrato:** se adopta el `_v6`, que sustituye al `_v5`: la V1.1 con su revisión editorial (Anexo C, C1 a C10). **C7:** el servidor queda como está; los pagos del agregado sí limitan la fecha de los pagos de la licencia. **C8:** el servidor queda como está; `400 INVALID_REQUEST` para un `license_key` vacío, de más de 256 caracteres o con caracteres de control. |
| 2 | **Fecha de pago del agregado ADEL POS Cloud:** no puede ser futura, ni anterior a la activación de la licencia, ni anterior al último pago **del agregado** en esa licencia. Los pagos de la licencia ya no la limitan. |
| 3 | **Plan que dejó de incluir la nube:** mientras la licencia conserve la función por plan, el agregado no se puede activar ni cobrar. El panel muestra «Incluida en el plan hasta el …; el agregado se puede activar después». |
| 4 | **Consultas de la etapa 6 (AVANCE, E6-8.5):** aprobadas como están implementadas todas las que no cambian estas decisiones. |
| 5 | **El VPS sigue en `v1.0.0`:** las instrucciones van de `v1.0.0` a `v1.1.1` en un solo paso; la `v1.1.0` nunca se instaló. |
| 6 | **Versiones de PHP:** en cada fase la suite completa solo en PHP 8.3; PHP 8.5 una vez, en el cierre. Playwright en las fases que cambian el panel y en el cierre. |
| 7 | **Claude Code no accede al VPS ni sube nada al remoto.** |

## 22. Decisiones técnicas de la etapa 7

### Fase 0 — Revisión y adopción del contrato

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **La primera revisión (del `_v5`) se detuvo sin adoptar** y entregó cuatro puntos: la introducción decía «dos proyectos» y enumeraba tres; la decisión 9 de la §14 decía que el catálogo «nunca reduce las licencias existentes» frente a la §11.5 («la única regla del catálogo que reduce algo»); la decisión 7 contaba las actualizaciones «desde la activación» frente a la §5.4 (prueba convertida); y la §5.3 quedaba ambigua frente a los pagos del agregado. El propietario los resolvió en el `_v6` (C6, C7, C9 y C10) y agregó C8. | La especificación pide detenerse ante cualquier contradicción y no adoptar. |
| 2 | **El `_v6` se copió byte por byte** desde `docs/` y se borraron de `docs/` el `_v5` y el `_v6`. La primera versión de la especificación (`docs/ETAPA_7_V1_1_1_LISTA_PARA_LA_NUBE.md`) **no la versiono ni la borro**; se versiona la `_v2`, la vigente. | Lo pidió el propietario para los borradores del contrato; con la especificación anterior no dijo nada, y decide él qué hacer con sus archivos. |
| 3 | **Las dos guías de integración citan el SHA-256 nuevo** desde esta fase. El resto de su texto se alinea en la Fase 2. | `IntegrationGuidesTest` exige que citen el del contrato vigente. |
| 4 | **«Caracteres» en los límites de la petición** (§2: `app_version` de 1 a 100; C8: `license_key` de más de 256): el servidor los mide en **bytes** UTF-8, y los caracteres de control son U+0000–U+001F y U+007F, como en el verificador de referencia. Solo cambia algo con texto que no es ASCII, que nunca es un código comercial ni una versión válidos. Se deja así y queda como consulta. | Decisión 1 (C8): «el servidor queda como está». Así es desde la 1.0, también en `openapi.yaml`. |

### Fase 1 — Reglas del agregado y condiciones de las funciones

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **C4, cuándo se bloquea:** la licencia tiene `cloud` con `source: plan`, su plan ya no la incluye y **este momento es anterior a su `until`**. Desde el `until` (aunque la función siga en su tolerancia de 5 días) el agregado se activa con las reglas normales: primer pago proporcional. Es una función pura, `CloudState::keptByPlanUntil`, que usan el servicio y el panel. | La especificación: «bloqueado antes del `until` por plan; permitido después», y el contrato: la licencia «conserva la función hasta el `expires_at` que tenía». |
| 2 | **C4, también con la fecha escrita:** pasado el `until`, un pago del agregado **con fecha anterior al `until`** se rechaza con el mismo motivo. | Conservador: si no, el agregado cubriría días que ya cubría el plan. El contrato dice «el agregado se puede activar después». |
| 3 | **C4 vale para los dos casos en que la licencia la conserva por plan sin que su plan la incluya:** el plan dejó de incluirla en el catálogo, o la licencia cambió a un plan que no la incluye y la conserva hasta su vencimiento pagado (consulta 12 de la etapa 6). | El contrato remite a «Cambios del catálogo», pero la especificación da el criterio general: «`source: plan` y su plan ya no la incluya». |
| 4 | **El motivo es un solo texto** (`CloudState::keptByPlanReason`): «Incluida en el plan hasta el 16/12/2026 · 10:00 America/Monterrey; el agregado se puede activar después.», con el formato de fechas del panel y la zona del cliente. El panel lo muestra en la línea de «por qué» de la sección y no muestra «Activar agregado»; por la dirección directa, la página del agregado muestra el mismo texto como error. El aviso naranja de siempre («El plan de esta licencia ya no incluye ADEL POS Cloud…») se conserva. | La especificación pide el mismo motivo en el panel y por otra vía. |
| 5 | **C5, «la activación de la licencia» es la primera** (`MIN(activated_at)` de sus activaciones), la misma que usa `PaidPeriods` para el inicio del primer periodo. Después de una transferencia, un pago del agregado puede tener una fecha anterior a ella. | Contrato §5.2: «las fechas pertenecen a la licencia, no a la activación», y el agregado se conserva al transferir. |
| 6 | **C5, orden de las comprobaciones:** futura, antes de la activación, antes del último pago del agregado. En el mismo instante que el límite se acepta («anterior» es estricto), como en los pagos de la licencia. | Igual que la regla anterior. |
| 7 | **C7 no cambia el código:** `Payments::paidAt` ya contaba los pagos de cualquier concepto. Se agregó la prueba que faltaba (una renovación no puede quedar antes de un pago del agregado). | Decisión 1 del propietario: «el servidor queda como está». |
| 8 | **El esquema publicado admite cualquier `source` de texto no vacío** (`"type": "string", "minLength": 1`); el servidor sigue firmando solo `plan` o `addon` (`LicenseContent::FEATURE_SOURCES`). El caso `source: "gift"` de `LicenseContentTest` pasa a ser una regla que solo comprueba el servidor, y se agrega `source: ""`, que el esquema rechaza. | Especificación 1.3: la restricción es del servidor al firmar, no del esquema que usan los clientes. |
| 9 | **Una `source` de solo espacios es texto no vacío:** la condición está bien formada. El verificador no recorta el texto. | El contrato dice «texto no vacío», sin más; recortar sería una regla que no está escrita. |
| 10 | **Casos nuevos:** cuatro licencias en `feature_edge_licenses` con el problema en la condición de `cloud` misma (`cloud-source-unknown`, activa; `cloud-source-empty`, `cloud-terms-extra-field` y `cloud-grace-out-of-range`, inactivas), con sus evaluaciones, y `source_vacia` en la licencia de condiciones mal formadas. Entran solas en la lista del verificador `v1.0.0`, que las acepta. | Especificación 1.3. Las de la etapa 6 tenían esos problemas en claves que no son `cloud`. |
| 11 | **Playwright:** el paso 6 del recorrido de ADEL POS Cloud marca el plan premium «también para las existentes» (la suscripción «Cocina Regional» la recibe por plan) y un paso 8 nuevo se la quita al plan y comprueba la sección y la página del agregado. No se agregó otra licencia a los datos del panel. | Otra licencia cambiaría las cuentas que comprueban otros recorridos (por ejemplo, las 3 filas de la lista). |

### Fase 2 — Documentación

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **La sección 14 de la guía de despliegue conserva su estructura** (la de la etapa 6, que ya tenía casi todo lo que pide la especificación) y pasa a `v1.1.1`: etiqueta, qué trae la versión (lo de la 1.1.0 más lo de la 1.1.1) y la nota de que se va **directo** desde `v1.0.0`. Las migraciones nuevas siguen siendo las tres de la 1.1.0 (`010` a `012`): la etapa 7 no agrega ninguna. Composer y `deploy/` no cambiaron desde `v1.0.0` (comprobado con `git diff`). | Decisión 5 del propietario: un solo paso, sin pasar por la `v1.1.0`. |
| 2 | **Paso 14.10 nuevo, «Configurar ADEL POS Cloud en el panel»** (los planes que la incluyen, con «solo a licencias nuevas» o «también a las existentes», y el precio del agregado), con los textos exactos que muestra el panel; el paso atrás pasa a ser el 14.11. `DeployGuideTest` comprueba que esos textos estén en las plantillas. | La especificación lo pide como paso de la actualización; en la 1.1.0 era una línea al final del 14.9. |
| 3 | **`docs/INTEGRACION_CLOUD.md`** tiene dos subsecciones nuevas: 4.1, la condición bien formada (tabla de cada campo con ejemplos de los casos, `source` desconocida, solo espacios) y 4.2, los nueve pasos de la verificación sin el verificador de Go. Pide expresamente el verificador de la `v1.1.1`, porque el de la `v1.1.0` aceptaba una `source` vacía. | Especificación: la guía, con el contrato, debe bastar para implementar la verificación sin preguntar nada. |
| 4 | **`docs/INTEGRACION_ADEL_POS.md`** recibe las mismas precisiones de la §4.1 y la excepción C8 del código comercial, con la nota de que el servidor cuenta los 256 en bytes UTF-8 (DECISIONS, sección 22, Fase 0, n.º 4). | Especificación, Fase 2. |
| 5 | **Los documentos generales** (`README.md`, `ARCHITECTURE.md`, `SCHEMA.md`, `SECURITY.md`, `TEST_PLAN.md` y el estado de `OPERATIONS.md`) pasan a la 1.1.1 en el cierre, como en la etapa 6. | Describen la versión cerrada. |

### Fase 3 — Cierre

| # | Decisión | Motivo |
| --- | --- | --- |
| 1 | **Los documentos generales describen la versión 1.1.1** y el contrato V1.1 con su revisión editorial: el estado de `README.md`, `ARCHITECTURE.md` (sección 15 nueva, «Revisión editorial del contrato y versión 1.1.1»; «Pendiente para después» pasa a la 16), `SECURITY.md`, `OPERATIONS.md` y `TEST_PLAN.md`. `SCHEMA.md` no cambia: no hay migraciones nuevas. | Describen la versión cerrada. |
| 2 | **`TEST_PLAN.md` lista ahora todas las pruebas**, también las de la etapa 6 que no estaban en sus tablas (`CloudChargeTest`, `CloudEntitlementTest`, `UnlockContentTest`, `IntegrationGuidesTest`, `LegacyVerifierCompatibilityTest`, `CloudCommerceTest`, `TimeUnlockTest`, `ConsoleCommandsTest`, `cloud-panel.cjs` y `unlock-panel.cjs`) y la nueva `CloudStateTest`. | Al revisar el plan para el cierre faltaban once archivos. |
| 3 | **La tabla de consultas de la etapa 6 (AVANCE, E6-8.5) tiene una columna nueva con su resolución**, sin cambiar el texto original: 3 resueltas en el contrato (C1, C3 y C8), 2 cambiadas en el código por las decisiones 2 y 3 (la n.º 10 y la n.º 11) y 15 aprobadas como estaban. | Lo pide la especificación: «la tabla E6-8.5 con su resolución». |
| 4 | **La etiqueta `v1.1.1` es anotada**, como `v1.0.0` y `v1.1.0`, en el commit del cierre. No se sube nada al remoto. | Decisión 7 del propietario. |
| 5 | **El MySQL de pruebas** (el mismo `mysqld` 8.0.46 como proceso del usuario, en el puerto 3307) se detiene al terminar, y su carpeta temporal se borra. | Lo pidió el propietario al empezar la etapa. |

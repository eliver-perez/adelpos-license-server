# Servidor de licencias AD-EL POS — Etapa 6: contrato V1.1, ADEL POS Cloud y desbloqueo de hora

## Objetivo

Llevar el servidor de licencias de la versión 1.0.0 a la **1.1.0**:

- **contrato:** adoptar la V1.1 y publicar sus archivos formales (esquemas, OpenAPI, casos de prueba y verificador de referencia);
- **ADEL POS Cloud:** la función `cloud` en la licencia firmada, con sus reglas de cobro y su panel;
- **desbloqueo de hora:** el archivo firmado `.unlock`, generado desde el panel;
- **correcciones:** el defecto G-1, `server_time` en el desafío y lo que salió en el primer despliegue;
- **despliegue:** instrucciones para actualizar la instalación de `licensing.sicrat.com` de `v1.0.0` a `v1.1.0`.

## Documentos de referencia

| Documento | Uso |
| --- | --- |
| `CONTRATO_LICENCIAS_ADEL_POS_v4.md` | **Contrato V1.1.** Se adopta en la Fase 0 y no se edita. |
| `DECISIONS.md` y `AVANCE.md` | Estado al cerrar la etapa 5: etiqueta `v1.0.0`, commit `309dcff`, 506 pruebas |
| `DEPLOY_UBUNTU_24_04.md` | Guía vigente. La instalación real está en `/srv/adelpos-license`, como dice la guía. |
| Esta especificación | Alcance, decisiones del propietario y pruebas |

**Prioridad:** primero las decisiones del propietario, luego el contrato y al final esta especificación.

## Decisiones del propietario para esta etapa (2026-11-30)

1. **Contrato V1.1** (`CONTRATO_LICENCIAS_ADEL_POS_v4.md`): compatible con los clientes 1.0. Las licencias nuevas se firman con `schema_version: "1.1"`.
2. **ADEL POS Cloud:**
   - código `cloud`, nombre visible **«ADEL POS Cloud»**;
   - se firma en `features` (`"cloud": true`) y sus condiciones van en el campo nuevo `feature_terms` (contrato §4.1);
   - reglas de venta y cobro: contrato §11.5;
   - **catálogo inicial:** ningún plan la incluye y el precio del agregado queda vacío. El propietario los configura en el panel.
3. **Desbloqueo de hora:** archivo `.unlock` firmado (contrato §9.3). El trato con el cliente y la entrega del archivo los hace el equipo de AD-EL POS.
4. **G-1:** se corrige el servidor. Un `request_id` reutilizado con otro contenido responde `409 REQUEST_CONFLICT` antes de verificar la prueba (contrato §8.7).
5. **Cupos por terminal**, también en cajas que comparten turno (contrato §7). No cambia nada del servidor: solo se documenta para la integración.
6. **Correcciones del primer despliegue** (Fase 1): se incluyen en esta misma versión, para que el VPS se actualice una sola vez.
7. **Versiones de PHP:** en cada fase la suite completa se corre solo en **PHP 8.3**. **PHP 8.5** se corre una sola vez, en el cierre. Playwright se corre en las fases que cambian el panel y en el cierre.
8. **Claude Code no accede al VPS.** El propietario actualiza con las instrucciones de la Fase 7.

## Reglas generales

- Revisar secretos antes de cada commit (`bin/check-secrets.php`).
- Datos sintéticos que se borran al terminar.
- Textos en español claro, sin términos técnicos en el panel.
- Código legible, con tabuladores.
- Migraciones nuevas a partir de la `010`. **Nunca** se modifica una migración ya publicada.
- Un commit por fase, con todas las pruebas pasando y el resultado anotado en `AVANCE.md`, incluida la versión de PHP usada.
- Comprobar cada regla nueva quitándola una a la vez: alguna prueba debe fallar.
- Toda decisión de diseño que no esté en esta especificación se registra en `DECISIONS.md`.

**Ambigüedades:** se resuelven con el criterio más conservador y coherente con el contrato, y se registran como **consultas al propietario** en el cierre, con su alternativa.

**Detenerse y consultar solo si:**
- cumplir esta especificación obliga a modificar el contrato;
- una prueba no puede pasar sin debilitar una regla;
- hace falta una acción irreversible o fuera del repositorio que no esté aquí;
- **el verificador de la etiqueta `v1.0.0` rechaza una licencia 1.1** (Fase 2). Eso rompería a las instalaciones 1.0 y es una decisión del propietario.

---

## Fase 0 — Adopción del contrato V1.1

1. Comprobar que el árbol está limpio y en la etiqueta `v1.0.0` o después; correr la suite en PHP 8.3 (506 pruebas).
2. Reemplazar `docs/CONTRATO_LICENCIAS_ADEL_POS.md` con el contenido de `../CONTRATO_LICENCIAS_ADEL_POS_v4.md` (se conserva el nombre en el repositorio). Actualizar su SHA-256 en `DECISIONS.md` y en la prueba que lo comprueba.
3. **Formato del código comercial (contrato §8.3):** comprobar que el generador y el normalizador del repositorio cumplen exactamente lo escrito (alfabeto de 31 símbolos, 15 símbolos, grupos 3-4-4-4, sin dígito de control, entrada con o sin guiones, mayúsculas o minúsculas, espacios en los extremos). Agregar las pruebas que falten. **Si el código difiere del contrato, detenerse y consultar.**
4. Anotar en `DECISIONS.md` que el contrato vigente es la V1.1 y que los cambios están en su Anexo B.

---

## Fase 1 — Correcciones del primer despliegue y G-1

### 1.1 G-1: `request_id` reutilizado

- Cuando el `request_id` ya existe para ese `product_id`, se compara el **contenido normalizado** de la petición con el guardado **antes de verificar la prueba y antes de consumir el desafío**:
  - idéntico → la respuesta guardada, igual que hoy;
  - distinto → `409 REQUEST_CONFLICT`, sin verificar la prueba, sin consumir el desafío nuevo y sin registrar otra respuesta idempotente.
- Aplica a `activate`, `transfer`, `refresh` y `deactivate`, y a los `.licreq` (que ya responden `409`; agregar la prueba si falta).
- Pruebas: el mismo `request_id` con otro desafío (válido, firmado correctamente) responde `409`; el desafío nuevo sigue disponible después; un reintento idéntico sigue recibiendo la respuesta guardada.

### 1.2 `configure.php`

- Pide la contraseña de la cuenta de la aplicación **dos veces** y exige que coincidan.
- **Prueba la conexión** con el DSN y esa cuenta antes de escribir el archivo. Si falla, no escribe nada y dice «No se pudo entrar a MySQL con la cuenta de la aplicación. Revisa la contraseña.», sin mostrar el DSN ni la contraseña.
- Opción `--skip-connection-test` solo para las pruebas automatizadas, documentada como tal.

### 1.3 Mensajes de la consola

- En `consoleRun`, un `PDOException` de acceso denegado (código de MySQL 1045) muestra «MySQL rechazó la contraseña de la cuenta configurada. Revisa `DB_PASSWORD` en la configuración.».
- Uno de conexión imposible (2002) muestra «No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.».
- Nunca se imprimen el DSN, el usuario, la contraseña, los parámetros ni el mensaje original. Los demás errores se quedan como están.
- Pruebas para los dos casos y para comprobar que no se filtra nada.

### 1.4 Conflicto al guardar en el panel

- Cuando otro administrador cambió la licencia mientras se editaba, el formulario vuelve **con lo que el usuario escribió**, muestra qué cambió y pide confirmar de nuevo.
- Nunca se guarda sobre el cambio del otro sin esa confirmación. Las contraseñas y la nueva autenticación nunca se rellenan.

### 1.5 Guía de despliegue (`DEPLOY_UBUNTU_24_04.md`)

Corregir la guía vigente, sin cambiar la ubicación (`/srv/adelpos-license`):

- **1.3:** comprobar Certbot (`certbot --version`) y cómo instalarlo si falta.
- **1.2 y 3.2:** antes de clonar, subir la rama **y la etiqueta** (`git push origin main` y `git push origin v1.x.y`) y comprobarlo con `git ls-remote --tags origin`. Explicar que el error `--detach does not take a path argument` significa que la etiqueta no está en el clon, y cómo resolverlo con `git fetch --tags`.
- **5:** advertir que la contraseña que pide es la de **`adelpos_license_app`**, no la de migración, y que ahora la pide dos veces y prueba la conexión.
- **5 a 8:** indicar que los comandos que piden contraseña se pegan **uno por uno**, nunca junto con otros.
- **Después del 5:** comprobar el dueño de `shared/keys/test` y cómo corregirlo si quedó de `root`. Si `configure.php` crea esa carpeta, corregir el código para que la cree con el dueño correcto o no la cree; la guía describe lo que realmente pasa.
- **8:** dejar claro que `adelpos-test-AAAAMM-1` es un ejemplo y que el identificador real sale de `--action=list`. Mostrar el comando `list` justo antes de `activate`.
- **10.2:** antes de instalar el sitio, revisar con `sudo nginx -T` que ningún nombre `adelpos_` exista ya; después, que solo aparezcan en el sitio de AD-EL POS.
- **10.3:** comprobar que el sitio definitivo atiende `/.well-known/acme-challenge/` en el puerto 80 desde `/var/www/letsencrypt`, y que el ejemplo de Nginx lo incluye (agregarlo si falta, con su prueba).
- **12.3:** al terminar el ensayo de restauración, quitarle a `adelpos_license_app` los permisos sobre `adelpos_license_restore_check` antes de borrar la base (con `SHOW GRANTS` y `REVOKE` de cada permiso que la mencione).
- **16 (problemas comunes):** agregar `PDOException` / acceso denegado en `preflight` → la contraseña de `config.php`; y «La llave no existe en el entorno test» → identificador de ejemplo en lugar del real.

---

## Fase 2 — Contenido firmado 1.1 y verificador

### 2.1 Firma

- El servidor firma `schema_version: "1.1"` y siempre incluye `feature_terms`.
- Antes de firmar valida (contrato §4 y §4.1): las claves de `features` y de `feature_terms` coinciden exactamente; cada valor de `features` es `true`; cada condición tiene exactamente `source` (`plan` o `addon`), `until` (instante con seis decimales) y `grace_days` (0 a 30). Si algo falla, no firma y la operación se revierte.
- Las licencias sin funciones firman `"features": {}` y `"feature_terms": {}`.
- Las revisiones de cierre (`revoked`) conservan las funciones y condiciones de la licencia en ese momento.

### 2.2 Esquemas y verificador

- `contracts/v1/license.schema.json`: admite `"1.0"` (sin `feature_terms`) y `"1.1"` (con `feature_terms` obligatorio); `features` con valores `true`.
- `contracts/v1/unlock.schema.json`: el contenido de §9.3.
- `contracts/v1/verify/` (Go):
  - acepta 1.0 y 1.1 como dice el contrato;
  - expone la evaluación de una función: dada una licencia aceptada, un nombre y un instante, dice si está activa según §4.1 (regla de cuatro condiciones);
  - un problema dentro de `feature_terms` deja la función inactiva sin rechazar la licencia; `features.cloud` con un valor distinto de `true` sí la rechaza;
  - verifica desbloqueos (§9.3), incluido el `typ` cruzado en los dos sentidos;
  - ejecuta todos los casos de la Fase 5.

### 2.3 Compatibilidad con 1.0 (obligatoria)

- Extraer `contracts/v1/verify/` de la etiqueta `v1.0.0` a una carpeta temporal (por ejemplo con `git archive v1.0.0 contracts/v1/verify`) y correrlo contra las licencias 1.1 con y sin `cloud`.
- **Debe aceptarlas.** Si las rechaza, **detenerse y consultar** con la causa exacta.
- Dejar el procedimiento como prueba automatizada que se pueda repetir (`tests/` o un script de `bin/` que use la etiqueta).

---

## Fase 3 — Reglas comerciales de ADEL POS Cloud

Implementar el contrato §11.5 tal como está escrito. Resumen de lo que debe existir:

**Catálogo:**
- cada plan tiene «Incluye ADEL POS Cloud» (sí o no), auditado como los demás cambios del catálogo;
- un precio mensual único del agregado, en MXN, opcional, editable por el superadministrador y auditado.

**Estado por licencia:**
- si tiene `cloud`, su origen (`plan` o `addon`), su `until`, su `grace_days` y, en un agregado de perpetua, su ancla;
- el historial de activaciones, pagos, renovaciones y retiros del agregado.

**Cálculo (servicio puro, con pruebas en instantes exactos y en la zona del cliente):**
- cortes de suscripción con el ancla de la licencia; cortes de perpetua con el ancla del primer pago;
- primer pago proporcional: días restantes ÷ días del periodo, redondeo al centavo con la mitad hacia arriba;
- pagos siguientes: dentro de la tolerancia (`until` + 5 días, exclusivo) → +1 mes; fuera → proporcional otra vez (suscripción) o ancla nueva (perpetua);
- tope: en suscripción `until` nunca pasa de `expires_at`; si tocaría, no se registra y se pide renovar la licencia;
- la fecha de pago no puede ser futura ni anterior al último pago del agregado.

**Reglas de venta:**
- agregado solo en licencias activadas, no revocadas, cuyo plan no la incluya, y nunca en pruebas;
- `source: plan` en suscripciones y pruebas cuyo plan la incluye; nunca en perpetuas;
- al emitir, activar, renovar, convertir, cambiar de plan o propagar el catálogo, la función por plan se decide con el catálogo vigente en ese momento;
- subir a un plan que la incluye (o propagar un plan que ahora la incluye) termina el agregado sin reembolso y pasa a `source: plan`;
- bajar a un plan que no la incluye: se conserva hasta el instante programado de la bajada; ahí la tarea diaria firma la revisión sin la función;
- quitar `cloud` de un plan: no cambia nada en ese momento; cada licencia de ese plan la conserva hasta el `expires_at` que tenía al quitarla. Una renovación, anticipada o no, firma la función con ese mismo `until` y nunca la extiende; las pruebas la conservan hasta su fin. Al guardar, el panel muestra el número de licencias y los clientes afectados, y deja una alerta «Avisar al cliente: ADEL POS Cloud deja de estar incluida» por licencia;
- quitar el agregado: en ese momento, con motivo obligatorio y auditado, sin reembolso;
- transferir conserva la función y sus condiciones.

**Firma:** cada activación, renovación, retiro o cambio de origen de la función firma una revisión nueva para la activación vigente, en la misma transacción que el cambio.

**Pagos:** los pagos del agregado entran al registro de solo inserción con un tipo propio, con el motivo obligatorio si el monto difiere del sugerido. No entran en la bonificación de §11.4.

**Pruebas obligatorias:** cada fila y cada regla de §11.5, incluidos los meses de 28, 29, 30 y 31 días, pago en el día del corte (cobra el periodo completo hasta el corte siguiente) y el día anterior (cobra 1 día), cambios de horario en la zona del cliente, el tope de `expires_at`, y la interacción con renovación anticipada, renovación tardía, conversión de prueba y bajada programada.

---

## Fase 4 — Desbloqueo de hora

- Acción «Generar desbloqueo de hora» en el detalle de la licencia, solo con activación vigente. La pueden usar los mismos roles que aprueban solicitudes sin internet.
- Pide motivo obligatorio y nueva autenticación; muestra a qué computadora (`server_id` abreviado) va dirigido y que vence en 24 horas.
- Firma el contenido de §9.3 con la llave activa del entorno y `typ` `adelpos-unlock+jws`; `unlock_id` nuevo; `issued_at` = hora del servidor; `expires_at` = +24 horas.
- Descarga `adelpos-desbloqueo-<primeros 8 de server_id>-<AAAAMMDD-HHMM>.unlock`.
- Queda en la auditoría y en una sección «Desbloqueos de hora» del detalle de la licencia: quién, cuándo, motivo, `unlock_id` y vigencia. No se guarda una copia descargable: si se pierde, se genera otro.
- No firma revisión de la licencia ni cambia nada de ella.
- Pruebas: permisos, licencia revocada o sin activar (rechazada), contenido exacto, `typ`, firma verificable con el verificador de referencia, auditoría.

---

## Fase 5 — API, OpenAPI y casos de prueba

- **Desafío:** agregar `server_time` a la respuesta (contrato §8.1).
- **`contracts/v1/openapi.yaml`:** el `server_time` del desafío, el formato de `license_key` (patrón de §8.3), la regla de `409 REQUEST_CONFLICT` y la referencia a los dos esquemas.
- **`contracts/v1/fixtures/`:** todos los casos nuevos del contrato §13, generados con `generate-fixtures.php` y comprobados con `--check`. Los cobros de ADEL POS Cloud se documentan con su resultado esperado, como las bonificaciones.
- El verificador de referencia ejecuta todos los casos, los nuevos y los de la 1.0.

---

## Fase 6 — Panel

Mantener el estilo y la estructura definidos en la etapa 5 (`docs/PANEL.md`).

- **Editor de planes:** casilla «Incluye ADEL POS Cloud». Al quitarla de un plan, la vista previa muestra cuántas licencias y qué clientes la perderán en su siguiente renovación, y pide confirmar.
- **Configuración del catálogo:** precio mensual del agregado ADEL POS Cloud.
- **Detalle de la licencia**, sección «ADEL POS Cloud»:
  - estado: «Incluida en el plan», «Agregado mensual», «No la tiene» o «Vencida»; hasta cuándo, con su tolerancia; próximo corte;
  - acciones: **Activar agregado**, **Registrar pago del agregado** y **Quitar agregado**, cada una con vista previa: cobro proporcional o completo calculado, fecha de corte y nueva vigencia;
  - las acciones que no aplican no se muestran (por ejemplo, si el plan la incluye, si es prueba o si no está activada), y si se intenta por otra vía, se explica por qué;
  - aviso si el plan va a dejar de incluirla en la siguiente renovación.
- **Lista de licencias:** filtro «Con ADEL POS Cloud» (por plan, agregado o ninguna).
- **Resumen:** en «Por vencer», los agregados de ADEL POS Cloud que vencen en 7 días; en «Cobros del mes», los pagos del agregado con su nombre.
- **Alertas:** «Avisar al cliente: ADEL POS Cloud deja de estar incluida», que se marca como atendida.
- **Detalle del cliente:** en sus licencias, si tienen ADEL POS Cloud.
- **Constancias:** una línea «ADEL POS Cloud: incluida en el plan / agregado mensual, vigente hasta …», sin montos. Sin la función, no aparece.
- **Desbloqueos de hora:** la acción y la sección de la Fase 4.
- **Conflicto al guardar:** el comportamiento de 1.4 en todos los formularios que lo usan.
- Capturas de Playwright de cada pantalla nueva en escritorio y teléfono (390 px).

---

## Fase 7 — Documentación y actualización del VPS

- **`docs/INTEGRACION_ADEL_POS.md`:** contenido 1.1 y compatibilidad; evaluar una función (§4.1); estado «hora no confiable» y su tabla (§6); importar un `.unlock` (§9.3); `server_time` del desafío y por qué no se usa como hora confiable; G-1 (`request_id` nuevo para un desafío nuevo); cupos por terminal (§7); formato del código comercial; consulta de actualización antes de que venza el `until` de `cloud`.
- **`docs/INTEGRACION_CLOUD.md`** (nuevo), para el proyecto ADEL POS Cloud: qué llaves públicas exportar y por entorno; las reglas de §10.1; cómo evaluar `cloud` con el verificador de referencia; qué hacer ante una revisión menor, una licencia de otro destinatario o una transferencia; la limitación del retiro anticipado.
- **`OPERATIONS.md` y `docs/PANEL.md`:** ADEL POS Cloud y desbloqueo de hora.
- **`DEPLOY_UBUNTU_24_04.md`, sección 14:** el procedimiento concreto para pasar de `v1.0.0` a `v1.1.0` en el VPS: subir la etiqueta, aviso de mantenimiento, respaldo previo, `fetch --tags`, cambio de etiqueta, Composer, migraciones (con la lista exacta de las nuevas), permisos, `preflight --require-signer`, si cambió algún archivo de `deploy/` y qué reinstalar, recarga de PHP-FPM, `verify-deployment.php` y el paso atrás.
- **`bin/verify-deployment.php`:** comprobar que la versión instalada firma `"1.1"` y que el desafío devuelve `server_time`, sin modificar nada.

---

## Fase 8 — Cierre

- Suite completa en **PHP 8.3 y PHP 8.5**; Playwright completo; verificador Go con todos los casos; la prueba de compatibilidad con el verificador `v1.0.0`; formato; revisión de secretos; paquete de despliegue.
- Sin marcas pendientes ni bases de prueba.
- `AVANCE.md` y `DECISIONS.md` al día.
- Crear la etiqueta **`v1.1.0`**. No subir nada al remoto.
- Entregar el resumen: commits por fase, cifras, reglas quitadas, capturas principales, consultas al propietario, los pasos de actualización del VPS en orden y lo que el propietario debe configurar en el panel (qué planes incluyen ADEL POS Cloud y el precio del agregado).

---

## Criterios de aceptación

- El contrato del repositorio es idéntico a `CONTRATO_LICENCIAS_ADEL_POS_v4.md` y su SHA-256 se comprueba en una prueba.
- Las licencias 1.1, con y sin `cloud`, son aceptadas por el verificador de `v1.0.0`.
- Todos los casos de §13 existen y pasan en el verificador de referencia.
- Cada regla de §11.5 tiene al menos una prueba que falla al quitarla.
- G-1: el mismo `request_id` con otro desafío responde `409` sin consumir el desafío.
- Un `.unlock` generado en el panel lo verifica el verificador de referencia, y una licencia nunca pasa por desbloqueo ni al revés.
- La guía de despliegue incluye las correcciones de 1.5 y el paso de `v1.0.0` a `v1.1.0`.
- PHP 8.3 y 8.5 en verde en el cierre.

## Fuera de esta etapa

- El servicio ADEL POS Cloud y su contrato con AD-EL POS (proyecto aparte).
- La integración en AD-EL POS (etapa de AD-EL POS).
- Desbloqueo de hora en línea, reembolsos y consulta directa del Cloud al servidor de licencias.
- Mover la instalación a otra ruta del VPS.

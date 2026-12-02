# Servidor de licencias AD-EL POS — Etapa 7: versión 1.1.1, lista para ADEL POS Cloud

## Objetivo

Dejar el servidor de licencias en la **1.1.1**, para que el proyecto ADEL POS Cloud arranque sobre un contrato sin contradicciones y un servidor que ya no necesite cambios:

- adoptar la revisión editorial del contrato V1.1 (`CONTRATO_LICENCIAS_ADEL_POS_v6.md`);
- ajustar dos reglas del agregado ADEL POS Cloud;
- cerrar las consultas de la etapa 6;
- dejar las instrucciones para actualizar el VPS **directamente de `v1.0.0` a `v1.1.1`**: el VPS sigue en `v1.0.0` y nunca tuvo la `v1.1.0`.

El formato firmado y la API **no cambian**. Las licencias siguen firmando `schema_version: "1.1"`.

## Documentos de referencia

| Documento | Uso |
| --- | --- |
| `CONTRATO_LICENCIAS_ADEL_POS_v6.md` | Contrato V1.1 con su revisión editorial (Anexo C). Se adopta en la Fase 0 y no se edita. |
| `AVANCE.md` (sección E6-8.5) y `DECISIONS.md` | Estado al cerrar la etapa 6: etiqueta `v1.1.0`, commit `05c3df2`, 628 pruebas, y las 20 consultas |
| Esta especificación | Alcance, decisiones del propietario y pruebas |

## Decisiones del propietario (2026-12-01)

1. **Contrato:** se adopta el `_v6`, que sustituye al `_v5`. Corrige la contradicción sobre una `source` desconocida (vale la §4.1: la función se evalúa igual), define la condición bien formada, corrige la referencia «§10.2», precisa dos reglas del agregado y resuelve los cuatro puntos de la primera revisión de la Fase 0 (Anexo C, C1 a C10).
   - **C7:** el servidor queda como está: los pagos del agregado sí limitan la fecha de los pagos de la licencia.
   - **C8:** el servidor queda como está: `400 INVALID_REQUEST` para un `license_key` vacío, de más de 256 caracteres o con caracteres de control.
2. **Agregado ADEL POS Cloud, fecha de pago:** no puede ser futura, ni anterior a la activación de la licencia, ni anterior al último pago **del agregado** en esa licencia. Los pagos de la licencia ya no la limitan.
3. **Agregado ADEL POS Cloud, plan que dejó de incluirla:** mientras la licencia conserve la función por plan, el agregado **no** se puede activar ni cobrar. El panel muestra «Incluida en el plan hasta el …; el agregado se puede activar después».
4. **Consultas de la etapa 6 (E6-8.5):** quedan **aprobadas como están implementadas** todas las que no cambian estas decisiones, en particular:
   - los módulos de datos anteriores impiden firmar hasta deshabilitarlos;
   - quitar el agregado pide motivo y «Entiendo…», sin nueva autenticación;
   - una licencia personalizada no recibe la nube por cambios del catálogo, solo en su decisión siguiente;
   - el desbloqueo lo generan el superadministrador y el operador, y no se guarda el archivo ni su SHA-256;
   - `verify-deployment` comprueba `server_time` en el código instalado, sin un desafío real.
5. **El VPS no se ha actualizado.** Las instrucciones van de `v1.0.0` a `v1.1.1` en un solo paso.
6. **Versiones de PHP:** en cada fase la suite completa solo en **PHP 8.3**; **PHP 8.5** una vez, en el cierre. Playwright en las fases que cambien el panel y en el cierre.
7. **Claude Code no accede al VPS ni sube nada al remoto.**

## Reglas generales

Las mismas de la etapa 6: revisión de secretos antes de cada commit, datos sintéticos que se borran, textos en español claro, tabuladores, migraciones nuevas a partir de la `013` (si hacen falta; nunca se modifica una publicada), un commit por fase con todas las pruebas pasando y anotado en `AVANCE.md`, y cada regla nueva comprobada quitándola una a la vez.

**Ambigüedades:** criterio más conservador y coherente con el contrato, registrado como consulta al propietario en el cierre, con su alternativa.

**Detenerse y consultar solo si:**
- la revisión de la Fase 0 encuentra una contradicción o una referencia rota en el `_v6`;
- cumplir esta especificación obliga a modificar el contrato;
- una prueba no puede pasar sin debilitar una regla;
- hace falta una acción irreversible o fuera del repositorio que no esté aquí.

---

## Fase 0 — Revisión y adopción del contrato

1. Comprobar que el árbol está limpio en `v1.1.0` y correr la suite en PHP 8.3 (628 pruebas).
2. **Revisión completa de `CONTRATO_LICENCIAS_ADEL_POS_v6.md` antes de adoptarlo** (está en `docs/` o en `../`; usa el que encuentres y bórralo de `docs/` al adoptarlo):
   - cada referencia `§…` apunta a una sección o punto que existe;
   - ninguna regla contradice a otra dentro del documento;
   - cada regla coincide con lo que hace el servidor, salvo las dos que cambian en la Fase 1.

   Si aparece cualquier contradicción, referencia rota o diferencia con el servidor que no sea de la Fase 1, **detenerse y entregar la lista** con la sección, el texto y la propuesta de corrección. No adoptar el contrato en ese caso.
3. Si la revisión sale limpia: reemplazar `docs/CONTRATO_LICENCIAS_ADEL_POS.md` con el contenido del `_v6` (se conserva el nombre), actualizar su SHA-256 en `DECISIONS.md` y en la prueba que lo comprueba, y anotar que el contrato vigente es la V1.1 con su revisión editorial (Anexo C).

---

## Fase 1 — Reglas del agregado y condiciones de las funciones

### 1.1 Fecha de pago del agregado (contrato §11.5, Anexo C5)

- Por omisión, la fecha actual. Se rechaza si es futura, anterior a la activación de la licencia o anterior al último pago del agregado en esa licencia.
- Los pagos de la licencia ya no la limitan: debe poder registrarse un pago del agregado con fecha de ayer aunque la licencia se haya renovado hoy.
- Pruebas para cada límite y para ese caso.

### 1.2 Plan que dejó de incluir la nube (contrato §11.5, Anexo C4)

- Mientras la licencia tenga `cloud` con `source: plan` y su plan ya no la incluya, no se puede activar ni cobrar el agregado. El panel no muestra esas acciones y muestra «Incluida en el plan hasta el …; el agregado se puede activar después». Si se intenta por otra vía, se rechaza con ese mismo motivo.
- Al terminar esa vigencia por plan, el agregado se puede activar con las reglas normales (primer pago proporcional).
- Pruebas: bloqueado antes del `until` por plan; permitido después; sin cambios para las licencias cuyo plan nunca la incluyó.

### 1.3 Condiciones de las funciones (contrato §4 y §4.1, Anexo C1 y C2)

- **Servidor:** solo firma `source` `plan` o `addon`, como hoy.
- **`license.schema.json`:** `source` es cualquier texto no vacío. La restricción a `plan` o `addon` es una regla del servidor al firmar, no del esquema que usan los clientes.
- **Verificador de referencia:** la condición está bien formada solo con exactamente `source` (texto no vacío), `until` (instante válido según §3) y `grace_days` (entero de 0 a 30). Una `source` desconocida no apaga la función.
- **Casos de prueba nuevos**, generados y comprobados con `--check`: `source` desconocida con la función activa; `source` vacía, campo de más en la condición y `grace_days` fuera de rango, con la función inactiva y la licencia aceptada. Correr también estos casos con el verificador de `v1.0.0`, que debe aceptar las licencias.

---

## Fase 2 — Documentación

- **`docs/INTEGRACION_CLOUD.md`:** alinearlo con el `_v6`: regla de la condición bien formada, `source` desconocida, y cómo evaluar `cloud` con el verificador de referencia. Debe bastar, junto con el contrato, para que el proyecto ADEL POS Cloud implemente la verificación sin preguntar nada.
- **`docs/INTEGRACION_ADEL_POS.md`:** las mismas precisiones de §4.1.
- **`OPERATIONS.md` y `docs/PANEL.md`:** las dos reglas del agregado.
- **`DEPLOY_UBUNTU_24_04.md`, sección 14:** reescribir la actualización como **de `v1.0.0` a `v1.1.1`**, en orden y con lo que se debe ver en cada paso. Incluye: subir la rama y la etiqueta; aviso de mantenimiento; respaldo previo a mano; la comprobación de módulos (debe dar 0); `fetch --tags` y cambio de etiqueta; Composer; la lista exacta de migraciones nuevas desde `v1.0.0` (las de la `010` en adelante), con `migrate.php` **en un comando aparte** porque pide contraseña; `grants.php`; `preflight --require-signer`; si cambió algún archivo de `deploy/` desde `v1.0.0`; recarga de PHP-FPM; quitar el aviso; `verify-deployment.php`; arrancar la tarea diaria; configurar en el panel los planes con ADEL POS Cloud y el precio del agregado; y el paso atrás.
- Una nota en `AVANCE.md` de que la `v1.1.0` nunca se instaló en el VPS.

---

## Fase 3 — Cierre

- Suite completa en **PHP 8.3 y PHP 8.5**; Playwright completo; verificador Go con todos los casos; compatibilidad con el verificador de `v1.0.0`; `generate-fixtures.php --check`; formato; revisión de secretos; paquete de despliegue.
- Sin marcas pendientes ni bases de prueba.
- `AVANCE.md` y `DECISIONS.md` al día; la tabla E6-8.5 con su resolución.
- Crear la etiqueta **`v1.1.1`**. No subir nada al remoto.
- Entregar el resumen: commits, cifras, reglas quitadas, capturas de lo que cambió en el panel, el resultado de la revisión del contrato, consultas pendientes y los pasos de actualización del VPS de `v1.0.0` a `v1.1.1` en orden.

---

## Criterios de aceptación

- La revisión de la Fase 0 no deja contradicciones ni referencias rotas, y el contrato del repositorio es idéntico al `_v6`.
- Las dos reglas del agregado tienen pruebas que fallan al quitarlas.
- Una `source` desconocida deja la función activa en el verificador de referencia y en los casos de prueba.
- Las licencias 1.1 siguen siendo aceptadas por el verificador de `v1.0.0`.
- La guía lleva al VPS de `v1.0.0` a `v1.1.1` sin pasar por la `v1.1.0`.
- PHP 8.3 y 8.5 en verde en el cierre.

## Fuera de esta etapa

- El servicio ADEL POS Cloud y su contrato con AD-EL POS.
- La integración en AD-EL POS.
- Cualquier cambio al formato firmado o a la API.

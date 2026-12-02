# Avance — Etapa 1: copia base y renombre

Especificación: `ETAPA_1_COPIA_BASE_Y_RENOMBRE.md`. Contrato de referencia (no se implementa en esta etapa): `CONTRATO_LICENCIAS_ADEL_POS.md` V1.0.

| Fase | Estado |
| --- | --- |
| 0 — Verificación contra el código | **Cerrada.** Línea base: 147 pruebas, 20 904 aserciones, 1 error con MySQL 8.0.46. El propietario decidió corregirlo en la Fase 1. |
| 1 — Repositorio y copia limpia | **Cerrada.** 161 pruebas, 20 994 aserciones, todas OK. |
| 2 — Renombre de la identidad interna | **Cerrada.** 162 pruebas, 20 997 aserciones, todas OK. Verificador Go OK con archivos regenerados. |
| 3 — Esquema inicial consolidado | **Cerrada.** 161 pruebas, 20 980 aserciones, todas OK. Equivalencia con la cadena original comprobada. |
| 4 — Retirar lo exclusivo de AIDEX | **Cerrada.** 163 pruebas, 21 368 aserciones, todas OK. Verificador Go OK. 20 puntos heredados marcados. |
| 5 — Marca y textos | **Cerrada.** 164 pruebas, 21 370 aserciones, todas OK. Playwright: panel y dispositivos de confianza OK. |
| 6 — Documentación y cierre | **Cerrada.** 164 pruebas, 21 384 aserciones, todas OK. Playwright OK. Etapa 1 cerrada. |

---

## Fase 0 — Verificación contra el código (sin cambios)

Fecha: 2026-11-16. No se modificó la copia de AIDEX: todas las ejecuciones se hicieron sobre una copia temporal.

### 0.1 Origen

| Dato | Valor |
| --- | --- |
| Ruta de la copia de AIDEX (solo lectura) | `/Applications/XAMPP/xamppfiles/htdocs/adelposlicensing/aidexlicense` |
| Último commit del repositorio de AIDEX | `ef537cde356c101e56349bb45cba6e5769fb681c` — 2026-11-03 21:27:52 -0600 — «Guardar Dispositivo de Confianza 2FA» |
| Fechas de los archivos (sin `.git`, `vendor/`, `node_modules/`) | del 2026-09-25 19:00 al 2026-11-03 21:24 |
| Fecha de `composer.lock` | 2026-10-21 20:18 |
| SHA-256 de `composer.lock` | `7f996783b79412c73ad00d23e5354a5141517ca93da5d294370f353aab9f1730` |

### 0.2 Línea base de pruebas

La copia temporal se hizo con `rsync` sin `.git/`; `diff -rq` contra el original no mostró diferencias. Tras un reinicio del equipo, que borró el directorio temporal, se volvió a copiar: idéntica y con el mismo SHA-256 de `composer.lock`.

Entorno: PHP 8.5.7, PHPUnit 12.5.36 y **MySQL 8.0.46**, la misma versión del VPS. MySQL está instalado por el propietario en `/usr/local/mysql`, con socket `/tmp/mysql.sock` y usuario `root` exclusivo de pruebas. El servidor estaba vacío: solo las bases del sistema. Nginx 1.31.3, PHP-FPM 8.5.7 y `pdftotext` 26.08.0.

**Línea base medida (2026-11-16), copia sin cambios:**

| Conjunto | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| `unit` (`tests/Unit`) | 57 | 20 116 | OK |
| `integration` (`tests/Integration`) | 90 | 788 | 89 OK, **1 error** (`BackupTest`) |
| **Total de `phpunit.xml`** | **147** | **20 904** | **146 OK, 1 error**, sin omisiones ni advertencias. Duración: 1 min 5 s. |

**Diagnóstico en una segunda copia temporal** (la de la línea base no se tocó): al quitar solo la opción `--no-login-paths` de `src/Infrastructure/MySqlFiles.php`, la suite completa da **147 pruebas y 20 937 aserciones, todas OK**. `BackupTest` pasa de 2 aserciones antes del error a 35. Detalle en 0.7, punto 1.

Limpieza: después de cada corrida quedan 0 bases y 0 usuarios `aibid_test_*` en MySQL, y ninguna carpeta temporal `aibid-*`.

Pruebas por archivo:

| Unitarias | Pruebas | Integración | Pruebas |
| --- | --- | --- | --- |
| ActivationCodeTest | 2 | ActivationsTest | 20 |
| EncryptedArchiveTest | 3 | AdministrationTest | 17 |
| OfflineRequestTest | 15 | BackupTest | 1 |
| ProductionConfigTest | 14 | CommercialDeliveryTest | 7 |
| ProtectedRecordTest | 1 | CommercialMigrationTest | 1 |
| ProtocolTest | 13 | HttpApiTest | 2 |
| RulesTest | 9 | OfflineTest | 19 |
| | | ProductionHttpTest | 3 |
| | | TrustedDevicesHttpTest | 3 |
| | | TrustedDevicesTest | 17 |

**Excluidas por depender del cliente real de AIDEX (`../expediente`):**

| Archivo | Motivo |
| --- | --- |
| `tests/System/RealClientTest.php` | 2 pruebas. Necesita `TEST_CLIENT_SOURCE` con el código Go del cliente AIDEX. No está en ningún `testsuite` de `phpunit.xml`, así que no forma parte de los 147. |
| `tests/RealClientBridge.php` | Auxiliar de la prueba anterior; no contiene pruebas. |
| `tests/client-bridge_test.go` | Prueba Go que se ejecuta dentro de la copia del cliente AIDEX. |

Lo que necesita la integración, además de MySQL 8:

| Requisito | Pruebas que lo usan | Disponible aquí |
| --- | --- | --- |
| `TEST_MYSQL_DSN` (+ `TEST_MYSQL_USER`/`TEST_MYSQL_PASSWORD` si no es `root` sin contraseña) | todas las de integración | Sí: MySQL 8.0.46 en `/tmp/mysql.sock` |
| `mysql` y `mysqldump` de MySQL 8 (`TEST_MYSQL_BIN`, `TEST_MYSQLDUMP_BIN`) | BackupTest | Sí: `/usr/local/mysql/bin/` (8.0.46) |
| `php-fpm`, `nginx`, `openssl` | ProductionHttpTest, TrustedDevicesHttpTest | Sí |
| `pdftotext` (`TEST_PDFTOTEXT_BIN`) | pruebas de constancias PDF | Sí |

### 0.3 Verificador del contrato heredado

```
$ go run contracts/v1/verify-vectors.go contracts/v1/fixtures/vectors.json
OK: 5 JWS, 3 proofs, 3 offline requests, 3 negative JWS; PHP/Go signatures match.
Client entitlement/state cases are specified in fixtures, not executed by this crypto oracle.
```

Resultado esperado: **OK**. También pasa `php contracts/v1/generate-fixtures.php --check` («Verified 5 JWS, 3 proofs, 3 offline requests and 3 negative JWS fixtures»).

### 0.4 Versiones disponibles en este equipo

| Herramienta | Versión | Nota |
| --- | --- | --- |
| PHP (CLI y FPM) | 8.5.7 | Es la única instalada. Los alias de Homebrew `php@8.1`, `php@8.3`, `php@8.4` y `php@8.5` apuntan todos a 8.5.7. |
| Extensiones | sodium (libsodium 1.0.22), pdo_mysql (mysqlnd 8.5.7), mbstring (oniguruma 6.9.10), gd 2.3.3, xmlwriter (libxml 2.9.13), openssl 3.6.2, intl (ICU 78.3), ctype, curl, dom, fileinfo, iconv, json, zip | Están todas las que exige `composer.json`. |
| Composer | 2.8.6 | Muestra avisos de obsolescencia propios bajo PHP 8.5; no afectan. |
| MySQL | 8.0.46 (MySQL Community Server, paquete oficial) | Instalado por el propietario en `/usr/local/mysql`. La MariaDB 10.4.21 de XAMPP no se usa y debe estar detenida, porque ambas usan el puerto 3306. Ver 0.7. |
| Go | 1.25.5 | Las pruebas de AIDEX registran 1.27.1; el verificador funciona con 1.25.5. |
| Node / npm | 22.15.0 / 11.6.3 | |
| Nginx | 1.31.3 | |
| OpenSSL | 3.6.3 | |
| Google Chrome | 157.0.8103.78 | Para Playwright y `bin/render-brand.cjs`. |
| Poppler `pdftotext` | 26.08.0 | |

**Versiones del VPS (confirmadas por el propietario el 2026-11-16):**

| Componente | VPS (Ubuntu 24.04) | Este equipo | Comprobación |
| --- | --- | --- | --- |
| PHP / PHP-FPM | **8.3.6** | 8.5.7 | `composer.json` exige `php ^8.3` y todos los paquetes de `composer.lock` admiten 8.3 (PHPUnit 12.5 pide `>=8.3`). Una búsqueda en `src/`, `bin/`, `public/`, `templates/`, `tests/` y `contracts/` no encontró sintaxis ni funciones de PHP 8.4 u 8.5. No se pueden ejecutar pruebas en 8.3 en este equipo. |
| MySQL | **8.0.46** (`8.0.46-0ubuntu0.24.04.5`) | 8.0.46 | Misma versión. Los clientes `mysql`/`mysqldump` 8.0 no aceptan `--no-login-paths` (ver 0.7, punto 1). |
| Nginx | **1.24.0** | 1.31.3 | `deploy/nginx.conf.example` y `nginx-http.conf.example` no usan directivas posteriores a 1.24 (por ejemplo, no usan `http2 on`). Las pruebas con Nginx real corren aquí con 1.31.3. |

### 0.5 Inventario de referencias a la identidad de AIDEX

Búsqueda sin distinguir mayúsculas de: `aibid`, `aidex`, `gestor_documental`, `expediente` (incluye `expedientes`), `licensing.aidex.com.mx`, `linked_libraries`, `managed_libraries`, `ocr` (como palabra completa) y `review_workflow`. Se excluyen `.git/` y `vendor/`. Resultado: **164 archivos**. De ellos, **139 entran en la lista de permitidos de la Fase 1** y deben limpiarse en las fases 2 a 6; los otros 25 no se copian.

Clasificación: **código** (`src/`, `public/`, `templates/`, `bin/`, `database/`, scripts de `contracts/`), **configuración** (`config/`, `deploy/`, `composer.*`, `package*.json`, `phpunit.xml`), **pruebas** (`tests/`), **documentación** (`*.md`) y **artefactos** (archivos generados, logos, `var/`, cachés).

#### Lo que se copia (139 archivos)

| Categoría | Término | Archivos | Ocurrencias | Fase que lo resuelve |
| --- | --- | --- | --- | --- |
| Código | `aibid` | 93 | 196 | 2 (namespace `Aibid\`, HKDF, respaldos, bloqueos) |
| Código | `aidex` | 15 | 32 | 2 y 5 |
| Código | `gestor_documental` | 6 | 17 | 3 y 4 |
| Código | `expediente(s)` | 7 | 12 | 3, 4 y 5 |
| Código | `review_workflow` | 3 | 5 | 3 y 4 |
| Código | `linked_libraries`, `managed_libraries`, `ocr` | 2 c/u | 2 c/u | 3 y 4 |
| Código | `licensing.aidex.com.mx` | 1 | 1 | 2 |
| Configuración | `aidex` | 10 | 41 | 2 |
| Configuración | `aibid` | 4 | 6 | 2 |
| Configuración | `licensing.aidex.com.mx` | 3 | 6 | 2 |
| Pruebas | `aibid` | 26 | 135 | 2 |
| Pruebas | `aidex` | 9 | 18 | 2 y 5 |
| Pruebas | `gestor_documental` | 13 | 33 | 3 (producto sintético) |
| Pruebas | `expediente(s)` | 7 | 12 | 3 |
| Pruebas | `review_workflow` | 5 | 9 | 3 |
| Pruebas | `ocr` | 6 | 8 | 3 |
| Pruebas | `linked_libraries` | 5 | 7 | 3 |
| Pruebas | `managed_libraries` | 5 | 5 | 3 |
| Pruebas | `licensing.aidex.com.mx` | 2 | 3 | 2 |
| Documentación | `aidex` | 5 | 117 | 6 (se reescriben) |
| Documentación | `aibid` | 6 | 33 | 6 |
| Documentación | `licensing.aidex.com.mx` | 3 | 14 | 6 |
| Documentación | módulos (`expediente`, `gestor_documental`, etc.) | 1–4 | 18 en total | 6 |
| Artefactos | módulos de AIDEX en `contracts/v1/fixtures/vectors.json` | 1 | 39 | 2 (se regeneran) |

Detalle de los archivos fuera de `aibid`:

- **Código:**
  - `aidex`: `bin/build-release.php`, `bin/configure.php`, `bin/grants.php`, `bin/render-brand.cjs`, `public/index.php`, `src/Application/CatalogService.php`, `src/Http/ApiKernel.php`, `src/Infrastructure/Crypto.php`, `src/Infrastructure/Totp.php`, `templates/certificate-pdf.php`, `templates/dashboard.php`, `templates/layout.php`, `templates/products.php`, `templates/verify-document.php`, `database/migrations/005_aidex_identity.sql`.
  - Módulos de AIDEX: `database/migrations/002_aibid_catalog.sql`, `database/migrations/005_aidex_identity.sql`, `contracts/v1/generate-fixtures.php`, `src/Application/CatalogService.php`, `templates/certificate-pdf.php`, `templates/layout.php`, `templates/product-form.php`, `templates/products.php`.
  - `licensing.aidex.com.mx`: `bin/configure.php`.
- **`aibid` en código, por carpeta:** `bin/` 15 archivos (59), `src/Application/` 13 (39), `src/Infrastructure/` 15 (35), `templates/` 28 (29), `src/Http/` 4 (12), `src/Domain/` 11 (11), `src/App.php` (4), `src/Config.php` (2), `contracts/` 2 (2), `database/` 2 (2), `public/index.php` (1).
- **Configuración:** `composer.json`, `package.json`, `package-lock.json`, `config/local.example.php`, `deploy/aidex-maintenance.service`, `deploy/aidex-maintenance.sh`, `deploy/aidex-maintenance.timer`, `deploy/nginx.conf.example`, `deploy/nginx-http.conf.example`, `deploy/php-fpm-pool.conf.example`.
- **Pruebas:** `tests/FrozenClock.php`, `tests/MySqlFixture.php`, `tests/NativeStackFixture.php`, los 10 archivos de `tests/Integration/`, los 7 de `tests/Unit/`, `tests/activation-worker.php`, `tests/offline-worker.php`, `tests/race-worker.php`, `tests/prepare-panel.php`, `tests/prepare-trusted-panel.php`, `tests/panel.cjs`, `tests/offline-panel.cjs`.
- **Documentación:** `README.md`, `ARCHITECTURE.md`, `SCHEMA.md`, `SECURITY.md`, `OPERATIONS.md`, `TEST_PLAN.md`, `DEPLOY_UBUNTU_24_04.md`.

#### Lo que no se copia (25 archivos con referencias)

| Categoría | Archivos |
| --- | --- |
| Documentación (10) | `ACTUALIZACION-FASE1.md`, `API.md`, `DECISIONS.md`, `DESPLIEGUE-PRODUCCION.md`, `DISPOSITIVOS-DE-CONFIANZA.md`, `INFORME-TRANSICION-AIDEX.md`, `INTEGRACION-LICENCIAMIENTO.md`, `LICENCIAMIENTO-COMERCIAL-FASE1.md`, `LICENSE_CONTRACT.md`, `STATUS.md`, `prompt_2_servidor_licencias_php_v1_2.md` |
| Configuración local con secretos (1) | `config/local.php` (permisos 600; no se abrió) |
| Pruebas del cliente real (3) | `tests/System/RealClientTest.php`, `tests/RealClientBridge.php`, `tests/client-bridge_test.go` |
| Logos de AIDEX (4 con referencias) | `public/assets/brand/logo-h.svg`, `logo-dark-h.svg`, `logo-v.svg`, `logo-dark-v.svg`. La carpeta también tiene `logo-h-pdf.png`, `logo-h-pdf.json` y `.DS_Store`. |
| Artefactos (6) | `var/client-integration-report.json`, tres `.sha256` de `var/releases/`, `.phpunit.cache/test-results`, `node_modules/.package-lock.json` |

Otros artefactos sin referencias en texto, que tampoco se copian: `var/releases/` (3 paquetes `.tar.gz`), `var/screenshots/` (12 PNG), `var/phase1-evidence/` (3 PDF), `.DS_Store` en `public/`, `public/assets/` y `public/assets/brand/`. No hay carpetas `__MACOSX`.

### 0.6 Logos de AD-EL POS

- `adelpos-license/public/assets/brand/` **todavía no existe** en el repositorio nuevo. Por indicación del propietario, los logos se copian sin cambios desde `./logos-adelpos/` en la Fase 5.
- Archivos disponibles en `./logos-adelpos/`:

| Archivo | Formato | Tamaño | SHA-256 |
| --- | --- | --- | --- |
| `adel-pos-tema-claro.png` | PNG con transparencia | 2048 × 682 | `fece00410137a618703c5921d2ce2aac5ef06227836b75505201e58125e05434` |
| `adel-pos-tema-oscuro.png` | PNG con transparencia | 2048 × 682 | `82e1a563a24ebe59fa3676fbb8cae430da4ddc263034583a0f40bbd985e29116` |

- Las plantillas de AIDEX usan cuatro SVG (horizontal claro, horizontal oscuro, vertical claro y vertical oscuro) y un PNG para las constancias PDF, generado desde el SVG con `bin/render-brand.cjs`. Ver la discrepancia 5.

### 0.7 Discrepancias y pendientes

1. **`BackupTest` falla con MySQL 8.0.46.** **Decisión del propietario (2026-11-16):** corregirlo en la Fase 1, en un commit propio después de la copia base. Ver 1.5.
   - **Causa:** `src/Infrastructure/MySqlFiles.php`, línea 51, pasa `--no-login-paths` a `mysqldump` (respaldo) y a `mysql` (restauración). Esa opción **no existe en los clientes de MySQL 8.0**, incluida la 8.0.46 del VPS: `mysqldump: [ERROR] unknown option '--no-login-paths'`. AIDEX se probó con MySQL 8.4.11, que sí la tiene.
   - **Efecto:** `bin/backup.php --action=create` y la restauración en base vacía fallan con MySQL 8.0. La prueba lo reporta como «No se pudo completar el comando (RuntimeException)».
   - **Comprobación:** en una segunda copia temporal, sin esa opción, la suite completa pasa: 147 pruebas y 20 937 aserciones.
   - **Para qué servía la opción:** impide que `mysql`/`mysqldump` lean credenciales guardadas en `~/.mylogin.cnf`, que se leen aun con `--defaults-file`. En MySQL 8.0 esa protección debe lograrse de otra forma; por ejemplo, con la variable de entorno `MYSQL_TEST_LOGIN_FILE` apuntando a un archivo inexistente.
   - **Informativo:** AIDEX convive en el mismo VPS con MySQL 8.0.46, así que su comando de respaldo probablemente también falle allí. No se modifica AIDEX en esta etapa.
2. **MySQL 8 de pruebas:** resuelto.
   - **Intento descartado 1:** el paquete oficial 8.0.46 descargado al directorio temporal no se pudo ejecutar por el control de permisos de la herramienta, y se borró con el reinicio.
   - **Intento descartado 2:** la MariaDB 10.4.21 de XAMPP no sirve como línea base, por cuatro motivos:
     - no tiene `performance_schema.data_locks` ni `data_lock_waits`, que usan las pruebas de concurrencia de `ActivationsTest`, `AdministrationTest` y `OfflineTest`;
     - trata distinto las 37 restricciones `CHECK`, las columnas `JSON` y las columnas generadas de las migraciones;
     - su `mysqldump` no es el de MySQL 8;
     - no está aislada: tiene 33 bases de otros proyectos.
   - **Solución:** el propietario instaló MySQL 8.0.46 oficial en `/usr/local/mysql` y detuvo la MariaDB de XAMPP, porque ambas usan el puerto 3306. La primera instalación no arrancó por ese choque y dejó a `root` sin la contraseña elegida; se reinstaló y funciona.
   - **Si se vuelve a encender la MariaDB de XAMPP,** hay que mover MySQL 8 a otro puerto, por ejemplo el 3307.
3. **Versiones del VPS:** resuelto. PHP 8.3.6, MySQL 8.0.46 y Nginx 1.24.0 en Ubuntu 24.04 (ver 0.4).
4. **Solo PHP 8.5.7 en este equipo.** La especificación lo permite. La compatibilidad con 8.3.6 se comprueba con `composer.json`/`composer.lock` y con una búsqueda de sintaxis nueva, pero no ejecutando las pruebas en 8.3.
5. **Nombre del paquete npm.** La tabla de la Fase 2 pide `adelpos/license-server` para Composer y npm. Es válido en Composer, pero **npm lo rechaza** («name can only contain URL-friendly characters»). **Decisión del propietario (2026-11-16):** en npm se usa `@adelpos/license-server`; en Composer, `adelpos/license-server`.
6. **Logos.** AD-EL POS tiene dos PNG horizontales (claro y oscuro) y no tiene SVG ni versión vertical o ícono. En la Fase 5:
   - las referencias horizontales se ajustarán a los PNG;
   - **decisión del propietario (2026-11-16):** no hay versiones verticales. Donde AIDEX usaba un logo vertical (barra lateral, ícono de pestaña, pantalla de acceso y página de verificación) se usa el horizontal de `logos-adelpos/`: el claro sobre fondo claro y el oscuro sobre fondo oscuro. Se aplica en la Fase 5;
   - sin SVG no se puede regenerar el PNG para PDF con `bin/render-brand.cjs`. **Decisión del propietario (2026-11-16):** las constancias PDF usan `adel-pos-tema-claro.png` tal cual, sin modificar sus bytes, en lugar del nombre en texto. Se registrará en `DECISIONS.md` en la Fase 6.
7. **`INTEGRACION-LICENCIAMIENTO.md`** existe en AIDEX y no aparece ni en la lista de permitidos ni en la de excluidos de la Fase 1. Como la Fase 1 copia solo lo permitido, **no se copia**.
8. Informativo: la documentación de AIDEX registra corridas anteriores (por ejemplo, 96 pruebas/571 aserciones o 127/20 802). La línea base vale solo con lo medido aquí: 147 pruebas y 20 904 aserciones en `phpunit.xml`.

### 0.8 Comandos para reproducir

```sh
# Copia temporal (el original no se toca)
rsync -a --exclude '.git/' aidexlicense/ "$TMP/aidex/"
cd "$TMP/aidex"

# Verificador del contrato heredado
env GOTOOLCHAIN=local GOPROXY=off GOSUMDB=off GOCACHE="$TMP/go-cache" \
  go run contracts/v1/verify-vectors.go contracts/v1/fixtures/vectors.json
php contracts/v1/generate-fixtures.php --check

# Unitarias
php vendor/bin/phpunit --testsuite unit

# Suite completa contra el MySQL 8.0.46 de pruebas de este equipo
# (MariaDB de XAMPP detenida; la contraseña de root de pruebas no se escribe en el repositorio)
export TEST_MYSQL_PASSWORD='<contraseña de root de pruebas>'
env TEST_MYSQL_DSN='mysql:unix_socket=/tmp/mysql.sock;charset=utf8mb4' \
    TEST_MYSQL_USER=root \
    TEST_MYSQL_BIN=/usr/local/mysql/bin/mysql TEST_MYSQLDUMP_BIN=/usr/local/mysql/bin/mysqldump \
    TEST_FPM_BIN=/opt/homebrew/sbin/php-fpm TEST_NGINX_BIN=/opt/homebrew/bin/nginx \
    TEST_OPENSSL_BIN=/opt/homebrew/opt/openssl@3/bin/openssl TEST_PDFTOTEXT_BIN=/opt/homebrew/bin/pdftotext \
    php vendor/bin/phpunit

# Residuos después de las pruebas (debe dar 0 y 0)
php -r '$p=new PDO("mysql:unix_socket=/tmp/mysql.sock","root",getenv("TEST_MYSQL_PASSWORD"));
  echo $p->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE \"aibid\\_test\\_%\"")->fetchColumn(), " ",
       $p->query("SELECT COUNT(*) FROM mysql.user WHERE user LIKE \"aibid\\_test\\_%\"")->fetchColumn(), "\n";'

# Inventario: búsqueda sin distinguir mayúsculas, sin .git ni vendor
grep -rIciE --exclude-dir=.git --exclude-dir=vendor \
  -e 'aibid|aidex|gestor_documental|expediente|licensing\.aidex\.com\.mx|linked_libraries|managed_libraries|\bocr\b|review_workflow' .
```

---

## Fase 1 — Repositorio y copia limpia

Fecha: 2026-11-16. Estado: **cerrada**.

### 1.1 Repositorio

Repositorio git independiente en `adelpos-license/`, rama `main`. La carpeta de trabajo superior no tiene git.

| Commit | Contenido |
| --- | --- |
| `3c0c87b` | **Copia base desde AIDEX (sin secretos ni artefactos).** Solo la lista de permitidos, más `.gitignore` ampliado y `var/.gitkeep`. |
| `295961f` | Compatibilidad de respaldos con MySQL 8.0 (ver 1.5) |
| `50b22e9` | Funcionar sin los logos de AIDEX (ver 1.5) |
| `9adde0e` | Revisión de secretos, su prueba, sección en `README.md` y este registro |

### 1.2 Copia

- Se copiaron 169 archivos de AIDEX según la lista de permitidos. Todos son **idénticos byte a byte** al original (comprobado con `cmp`), y el SHA-256 de `composer.lock` coincide.
- Se comprobó que no hay `.DS_Store`, `__MACOSX`, `config/local.php`, `var/` (salvo `.gitkeep`), `vendor/`, `node_modules/`, `.phpunit.cache/`, logos de AIDEX, pruebas del cliente real, ni archivos `*.key` o `*.pem`.
- `tests/System/` no existe, porque su única prueba es del cliente real.
- `INTEGRACION-LICENCIAMIENTO.md` no se copió (0.7, punto 7).

### 1.3 `.gitignore`

Al original se agregaron `/var/keys/`, `*.key`, `*.pem`, `*.aibidbackup`, `*.adelposbackup` y `__MACOSX/`. Ya cubría `config/local.php`, `var/*` (excepto `.gitkeep`), `vendor/`, `node_modules/`, `.phpunit.cache/` y `.DS_Store`. Se verificó con `git check-ignore` que cada caso queda ignorado y que `var/.gitkeep` sí se versiona. La extensión `*.aibidbackup` se retira en la Fase 2, junto con el formato heredado.

### 1.4 Revisión de secretos

- `bin/check-secrets.php`. Revisa el índice de git y los archivos nuevos no ignorados, y falla si encuentra:
  - un valor no vacío en `DB_PASSWORD` o `*_KEY` (en PHP, por análisis de tokens; en otros archivos, por patrones de asignación);
  - llaves privadas PEM, o semillas o llaves secretas Ed25519;
  - archivos bajo `var/keys/`, o archivos `*.key` o `*.pem`.
- Nunca imprime el valor encontrado. No necesita `composer install`.
- Excepción: las semillas de `contracts/v1/fixtures/vectors.json` se aceptan solo si son exactamente `sha256('AIBIDLICENSE PUBLIC TEST ONLY V1 ' + nombre)`, el prefijo público de prueba. En la Fase 2 cambia junto con las semillas.
- La regla de claves de configuración no revisa `public/assets/vendor/`, que es Bootstrap de terceros y define constantes de teclado como `ESCAPE_KEY`. Las reglas de llaves sí lo revisan.
- `tests/Unit/SecretsCheckTest.php` (14 pruebas). Cubre:
  - un repositorio limpio con marcadores vacíos y semillas públicas;
  - 11 tipos de hallazgo, incluido un archivo nuevo sin agregar;
  - un secreto en el índice aunque la copia de trabajo esté limpia;
  - el propio repositorio sin hallazgos.
- Resultado antes de cada commit de la fase: «sin hallazgos».
- Documentada en `README.md`, con un gancho `pre-commit` opcional.

### 1.5 Ajustes necesarios fuera de la copia

1. **Respaldos con MySQL 8.0** (decisión del propietario; 0.7, punto 1). `src/Infrastructure/MySqlFiles.php`:
   - se quita `--no-login-paths`;
   - las utilidades se ejecutan con `MYSQL_TEST_LOGIN_FILE` apuntando a una ruta inexistente, y con ninguna otra variable de entorno.

   Comprobado con el cliente 8.0.46 y `--print-defaults`:
   - un `.mylogin.cnf`, por la variable o por `HOME`, se lee aun con `--defaults-file`, y sus valores sustituyen a los del archivo privado;
   - con la variable apuntando a una ruta inexistente, no se lee ninguno.

   Verificado sobre la copia de AIDEX con los logos: 147 pruebas, 20 937 aserciones, OK.
2. **Funcionar sin los logos de AIDEX.** La Fase 1 no copia los logos, y sin ellos fallaban 7 pruebas: 5 errores al generar constancias PDF y 2 fallas en `ProductionHttpTest`.
   - `src/Infrastructure/CertificatePdf.php` y `templates/certificate-pdf.php`: si no hay archivos de marca, la constancia muestra el nombre en texto. Es el criterio de la Fase 5 cuando faltan logos. Si existen, se conservan las comprobaciones de integridad.
   - `tests/Integration/ProductionHttpTest.php`: la comprobación de recursos estáticos usa `app.css` y `app.js` en lugar de los 4 SVG de AIDEX. **Prueba sustituida parcialmente:** son 8 aserciones menos. **Pendiente para la Fase 5:** volver a comprobar la marca con los logos de AD-EL POS.
   - Mientras tanto, el panel muestra imágenes rotas donde AIDEX tenía logos. Las plantillas se cambian en la Fase 5.

### 1.6 Pruebas de la fase

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Línea base de AIDEX (Fase 0) | 147 | 20 904 | 146 OK, 1 error (`BackupTest`) |
| AIDEX + corrección de MySQL 8.0 (copia de diagnóstico) | 147 | 20 937 | OK |
| Copia pura en el repositorio (`3c0c87b`) | 147 | 20 822 | 5 errores y 2 fallas por los logos ausentes |
| Tras «Funcionar sin los logos de AIDEX» (`50b22e9`) | 147 | 20 929 | OK |
| **Cierre de la Fase 1** | **161** | **20 994** | **OK**: unitarias 71/20 181, integración 90/813, sin omisiones ni advertencias |

Diferencias contra la línea base, justificadas:
- **+14 pruebas y +65 aserciones:** `SecretsCheckTest` es nueva.
- **−8 aserciones:** la sustitución parcial en `ProductionHttpTest` (1.5, punto 2).
- **+33 aserciones:** `BackupTest` llega al final con MySQL 8.0.
- No hay pruebas eliminadas. Las 2 del cliente real nunca estuvieron en `phpunit.xml`.

Otras comprobaciones:
- `composer install` funciona y no modifica `composer.lock`.
- El verificador Go da «OK: 5 JWS, 3 proofs, 3 offline requests, 3 negative JWS».
- `php contracts/v1/generate-fixtures.php --check` da OK.
- `php bin/check-secrets.php` no encuentra nada.
- En MySQL quedan 0 bases y 0 usuarios de prueba.

---

## Fase 2 — Renombre de la identidad interna

Fecha: 2026-11-16. Estado: **cerrada**.

### 2.1 Renombres aplicados

| Concepto | Antes | Ahora |
| --- | --- | --- |
| Namespace PHP | `Aibid\`, `Aibid\Tests\` | `AdelPos\License\`, `AdelPos\License\Tests\` (115 archivos PHP y `composer.json`) |
| Paquete Composer | `aidex/license-server` | `adelpos/license-server`. En `composer.lock` solo cambió el `content-hash`, sin versiones nuevas. |
| Paquete npm | `aidex-license-panel-tests` | `@adelpos/license-server` (decisión del propietario; 0.7, punto 5) |
| Variable del archivo de configuración | `AIBID_CONFIG` | `ADELPOS_LICENSE_CONFIG` |
| Cookie de desarrollo | `aibid_admin_dev` | `adelpos_admin_dev` |
| Cookie de dispositivo de confianza | `__Host-license_trusted_device` | `__Host-adelpos_trusted_device` |
| Contextos HKDF | `aidex/<propósito>/v1`, `aibid/offline-evidence/v1` | `adelpos-license/<propósito>/v1`, `adelpos-license/offline-evidence/v1` |
| Formato y extensión de respaldos | `AIBID-BACKUP-V1`, `.aibidbackup` | `ADELPOS-LICENSE-BACKUP-V1`, `.adelposbackup` |
| Bloqueos y temporales | `aibid-migrations-`, `aibid:restore:`, `.aibid-backup-*`, `aibid-mysql-*` | `adelpos-license-migrations-`, `adelpos-license-restore-`, `.adelpos-license-backup-*`, `adelpos-license-mysql-*` |
| Semillas públicas de prueba | `AIBIDLICENSE PUBLIC TEST ONLY V1 …` | `ADELPOS LICENSE PUBLIC TEST ONLY V1 …` (generador, verificador Go, `SigningKeys`, pruebas y revisión de secretos) |
| Emisor TOTP | `AIDEX Licencias` | `AD-EL POS Licencias` |
| Prefijos de registro | `AIDEX [`, `AIDEX API [` | `adelpos-license [`, `adelpos-license API [` |
| Bases y usuarios de prueba | `aibid_test_*` | `adelpos_license_test_*` (31 caracteres; el límite de usuario de MySQL es 32) |
| Temporales de pruebas | `aibid-*`, `aidex-pdf-*` | `adelpos-license-*` |
| `deploy/` | `aidex-maintenance.*`, pool y usuario `aidex`/`aidexlicense`, `/srv/aidexlicense`, `licensing.aidex.com.mx` | `adelpos-license-maintenance.*`, pool y usuario `adelpos-license`, `/srv/adelpos-license`, `licensing.sicrat.com` |
| Ejemplos de configuración y CLI | `aidex_licenses`, `aidex_app`, `licensing.aidex.com.mx` | `adelpos_license`, `adelpos_license_app`, `licensing.sicrat.com` |

**Sin cambios, como pide la especificación:** las rutas `/v1/...` y los mensajes del protocolo heredado (`LIC-V1`, `LICREQ-V1`, `lic+jws`). En los archivos regenerados solo cambian las llaves, las semillas y las firmas; el encabezado JWS es idéntico.

### 2.2 Decisiones técnicas de la fase

1. **Límite de 64 caracteres en los bloqueos de MySQL.**
   - El de migraciones usa 32 hexadecimales del hash de la base (27 + 32 = 59). Con el prefijo nuevo y los 40 originales serían 67, y MySQL lo rechazaría.
   - El de restauración usa un hash del nombre de la base en vez del nombre (24 + 40 = 64), para no depender de su largo.
2. **Separación de llaves.** Al unificar los contextos HKDF bajo `adelpos-license/`, un registro con propósito `offline-evidence` podría haber derivado la misma llave que la evidencia sin internet. `Crypto::seal`/`open` ahora rechazan ese propósito y cualquier nombre fuera de `[a-z][a-z0-9-]*`. Nueva prueba: `ProtectedRecordTest::testRecordPurposesCannotAliasTheOfflineEvidenceKeyContext`.
3. **Llave de prueba en producción.** `ActivationsTest::testProductionRejectsPublicFixtureKeyEvenWhenRelabeled` deriva la llave de la semilla nueva y comprueba que producción la rechaza.
4. **Archivos de prueba del contrato.** Se regeneraron con `php contracts/v1/generate-fixtures.php` (9 archivos).
5. **Datos sintéticos de prueba sin la marca anterior.** `ADELPOS-…` como código inválido, `ADELPOS-sensitive-optional` y `adelpos-license-legacy-synthetic`. Conservan la misma función en cada prueba.
6. **`ProductionHttpTest`.** Se quitó la aserción «la pantalla de acceso no contiene AIBID» (−1). En la Fase 5 se agrega su equivalente: «no contiene AIDEX».
7. **`bin/build-release.php`.** Se cambió el prefijo del paquete a `adelpos-license/` y se quitó de su lista `INFORME-TRANSICION-AIDEX.md`, que no existe. El resto de la lista se corrige en la Fase 4.
8. **Scripts de Playwright.** `tests/*.cjs` y `tests/prepare-*.php` usan las cookies y rutas nuevas, pero no se ejecutan hasta la Fase 5.
9. **Documentación (`*.md`).** Se reescribe en la Fase 6.
10. **Dominio en la configuración de ejemplo.** `config/local.example.php` usa `licensing.sicrat.com` con `APP_ENV=production`. El contrato reserva ese dominio para pruebas; la separación de entornos de firma (`test`/`production`) se implementa en la etapa 2.

### 2.3 Búsqueda de `aibid` y `aidex`

En código, configuración, pruebas, `deploy/` y `bin/` (sin `*.md`): **cero** en `bin/`, `deploy/`, `config/`, `composer.json`, `package*.json`, `contracts/` y en toda la identidad interna de `src/` y `tests/`.

Quedan 27 líneas con menciones que **no son identidad interna**. Cada una tiene su propia fase y su propia búsqueda de cierre:

| Archivo | Líneas | Qué es | Fase |
| --- | --- | --- | --- |
| `database/migrations/002_aibid_catalog.sql`, `005_aidex_identity.sql` | 3 | Catálogo e historia de AIDEX | 3 (se reemplazan por `001_esquema_inicial.sql`) |
| `tests/Integration/AdministrationTest.php` | 4 | Prueba de la migración 005 y del nombre del producto AIDEX | 3 |
| `src/Application/CatalogService.php` | 2 | Mensajes del catálogo de AIDEX | 4 |
| `templates/` (5 archivos) | 15 | Textos visibles y `alt` de logos | 5 |
| `public/index.php` | 1 | Texto visible de la página de mantenimiento | 5 |
| `tests/Integration/ProductionHttpTest.php` | 2 | Aserciones de esos textos visibles | 5 |

**Criterio aplicado:** la Fase 2 cubre la identidad interna (tabla 2.1). Los textos visibles y el catálogo de AIDEX tienen sus propias búsquedas de cierre en las fases 3, 4 y 5, que eliminan esas menciones.

### 2.4 Pruebas de la fase

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Cierre de la Fase 1 | 161 | 20 994 | OK |
| **Cierre de la Fase 2** | **162** | **20 997** | **OK**: unitarias 72/20 185, integración 90/812, sin omisiones ni advertencias |

Diferencias: +1 prueba y +4 aserciones por la prueba nueva de `ProtectedRecordTest`, y −1 aserción en `ProductionHttpTest` (2.2, punto 6).

Otras comprobaciones:
- El verificador Go da «OK: 5 JWS, 3 proofs, 3 offline requests, 3 negative JWS» con los archivos regenerados.
- `generate-fixtures.php --check` da OK.
- `composer validate` da OK.
- `php bin/check-secrets.php` no encuentra nada.
- Quedan 0 bases y 0 usuarios de prueba, tanto con el prefijo viejo como con el nuevo.

---

## Fase 3 — Esquema inicial consolidado

Fecha: 2026-11-16. Estado: **cerrada**.

**Instrucción del propietario (2026-11-16):** eliminar desde ahora cualquier mención de `aibid` o `aidex` en código, plantillas, pruebas y configuración, sin dejarlas para fases posteriores. Esta fase quita las del esquema, el catálogo y las pruebas. El commit siguiente, «Marca AD-EL POS», quita las de textos visibles y logos.

### 3.1 Migración consolidada

- `database/migrations/001_esquema_inicial.sql` sustituye a las migraciones heredadas 001 a 007, que siguen disponibles en el commit raíz `3c0c87b`.
- Conserva el orden de tablas, columnas y llaves foráneas de la cadena heredada. Las columnas que agregaban las migraciones 006 y 007 quedan al final de su tabla, como antes. Así también coinciden las posiciones de columna y los nombres automáticos de las llaves foráneas (`*_ibfk_N`).
- **Se eliminaron los datos y pasos que solo existían por la historia de AIDEX:**
  - el catálogo heredado de producto y módulos (migración 002);
  - la migración de identidad 005;
  - el relleno de la referencia comercial desde `license_changes` (migración 006).
- **Endurecimiento registrado:** `license_credentials.credential_encrypted` y `code_format` pasan a `NOT NULL`, porque no existen credenciales anteriores al formato 3-4-4-4. Se anotará en `DECISIONS.md` (Fase 6). No hay otros cambios de esquema.
- **Datos iniciales:**
  - solo el producto `adel_pos` («AD-EL POS», «Punto de venta para restaurantes»), **sin módulos**;
  - las filas técnicas de siempre: `security_state` y la cabeza de auditoría `admin`.
- **Sin cambios:** el migrador (control por checksum, bloqueo e integridad), `bin/migrate.php` y `bin/grants.php`. El esquema tiene las mismas 33 tablas, más `schema_migrations`. Una prueba comprueba que los permisos cubren exactamente esas tablas.

### 3.2 Producto sintético de prueba

`tests/MySqlFixture.php` crea, después de migrar, un producto sintético con módulos sintéticos. Los nombres conservan el orden alfabético de los anteriores, así que no cambia ningún resultado que dependa del orden.

| Antes (catálogo heredado) | Ahora (sintético) |
| --- | --- |
| producto del gestor documental | `producto_prueba` («Producto de prueba») |
| `expedientes` | `prueba_a` |
| `linked_libraries` | `prueba_b` |
| `managed_libraries` | `prueba_c` |
| `ocr` | `prueba_d` |
| `review_workflow`, que requiere `expedientes` | `prueba_e`, que requiere `prueba_a` |

- Se conservan las pruebas de dependencias y ciclos.
- El generador de `contracts/v1/fixtures/` también usa el producto sintético. Los archivos se regeneraron y el verificador Go da OK.
- El protocolo heredado no cambia (campos, `LIC-V1`, `LICREQ-V1`, `lic+jws`). Los límites heredados (`max_libraries`, `max_documents`) se conservan hasta la etapa 2 y se marcan en la Fase 4.
- Los scripts de Playwright (`tests/*.cjs`, `tests/prepare-panel.php`) usan los mismos nombres sintéticos.

### 3.3 Código

`src/Application/CatalogService.php`: se quitaron las tres reglas fijas del catálogo heredado y sus dos mensajes con el nombre AIDEX. Solo aplicaban a un producto que ya no existe, y ninguna prueba las ejercitaba. Las reglas genéricas de dependencias y ciclos (`Capabilities`) no cambian.

### 3.4 Pruebas eliminadas, sustituidas y nuevas

**Eliminadas (5).** Probaban rutas de actualización de la historia de AIDEX, que no existen con un esquema inicial único:

| Prueba | Qué probaba |
| --- | --- |
| `AdministrationTest::testIdentityMigrationPreservesCustomCatalogAndLicenseData` | Migración de identidad 005 |
| `AdministrationTest::testStageThreeMigrationPreservesExistingCommercialRecords` | Actualización de la etapa 2 a la 3 (migraciones 003 y 004 sobre datos) |
| `OfflineTest::testMigrationFourPreservesOnlineHistoryAndCredentials` | Actualización de la etapa 3 a la 4 (migración 004 sobre datos) |
| `TrustedDevicesTest::testMigrationPreservesExistingUsersSessionsAndExpiry` | Migración 007 sobre datos |
| `CommercialMigrationTest` (archivo completo) | Actualización desde 5 migraciones y relleno de datos de la 006 |

**Nueva: `tests/Integration/InitialSchemaTest.php` (4 pruebas).** Sustituye a las anteriores y cubre:

1. **Equivalencia.** La cadena heredada 001-007 se lee del commit raíz, identificado por el SHA-256 de su `composer.lock` sin nombrarlo, y se aplica en una base temporal. `001_esquema_inicial.sql` se aplica en otra. Se comparan tablas, columnas (posición, tipo, nulabilidad, valor por omisión, juego de caracteres, columnas generadas), índices, llaves foráneas y restricciones `CHECK`. **Las únicas diferencias admitidas son los dos endurecimientos.** Para comprobar que detecta cambios, se alteró temporalmente un índice: la prueba falló como debía, y el archivo se restauró idéntico.
2. **Base vacía.** Crea solo `adel_pos`, sin módulos, licencias, usuarios ni llaves. Repetir la migración no aplica nada y deja el esquema idéntico.
3. **Migrador genérico.** Con una migración sintética, aplica solo lo pendiente sin tocar los datos existentes, y rechaza un archivo modificado o una migración incompleta. Antes no había pruebas de estas dos reglas.
4. **Permisos.** Los de `bin/grants.php` cubren exactamente las tablas del esquema.

**Ajustadas:**
- `AdministrationTest::testMigrationIsRepeatableAndBootstrapIsSingleUse` comprueba ahora `adel_pos` sin módulos, en vez del producto heredado.
- `AdministrationTest::testUniqueCredentialAndCommercialChecksExistInDatabase`:
  - antes, la segunda credencial activa se rechazaba por cualquier error;
  - ahora se envían todos los campos obligatorios y se exige el error de unicidad (1062);
  - se agregó la comprobación del endurecimiento: rechazar una credencial sin copia protegida (1364).
- `CommercialDeliveryTest`: la simulación de credencial heredada (copia protegida en NULL, ya imposible) se cambió por un formato de código desconocido. Ejercita la misma rama (409) y la misma reemisión sin revelar el código.
- `RulesTest`: dos métodos renombrados con la terminología sintética.

### 3.5 Pruebas de la fase

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Cierre de la Fase 2 | 162 | 20 997 | OK |
| **Cierre de la Fase 3** | **161** | **20 980** | **OK**: unitarias 72/20 185, integración 89/795, sin omisiones ni advertencias |

Diferencias: −5 pruebas eliminadas y +4 nuevas (3.4).

Otras comprobaciones:
- El verificador Go da OK con los archivos regenerados.
- `generate-fixtures.php --check` da OK.
- `php bin/check-secrets.php` no encuentra nada.
- Quedan 0 bases y 0 usuarios de prueba.

---

## Marca AD-EL POS (adelantada de la Fase 5)

Fecha: 2026-11-16. Por instrucción del propietario, se quitan desde ahora todas las menciones del producto anterior, y se usan los logos de `logos-adelpos/`.

### Logos

Copiados **sin modificar sus bytes** a `public/assets/brand/`:

| Archivo | Uso | SHA-256 |
| --- | --- | --- |
| `adel-pos-tema-claro.png` | Fondos claros: acceso en móvil, resumen, productos, verificación de constancias, página de mantenimiento y constancias PDF | `fece00410137a618703c5921d2ce2aac5ef06227836b75505201e58125e05434` |
| `adel-pos-tema-oscuro.png` | Fondos oscuros: barra lateral y panel de acceso | `82e1a563a24ebe59fa3676fbb8cae430da4ddc263034583a0f40bbd985e29116` |

- **Sin versiones verticales** (decisión del propietario). Donde había logo vertical se usa el horizontal del tema que corresponde.
- **Sin ícono de pestaña.** Se quitaron las referencias porque no hay ícono. Pendiente, si el propietario entrega uno.
- **Observación:** `adel-pos-tema-oscuro.png` tiene píxeles blancos sueltos alrededor de «ADEL». Se usa tal cual.
- `public/assets/app.css`: el logo de la barra lateral usa alto automático, porque el alto fijo de 90 px deformaba el PNG de proporción 3:1.

### Textos

- Nombre visible: **«AD-EL POS — Licencias»** en títulos, metadatos, pie del panel, pantalla de acceso, verificación de constancias y página de mantenimiento.
- La pantalla de acceso tenía un lema del producto anterior sobre bibliotecas digitales. Ahora dice «Licencias de AD-EL POS, en orden y bajo control.» y «Administración de licencias».
- `product-form.php`: se quitó la nota del «modo híbrido», que era del catálogo anterior y solo aparecía para ese producto.
- `products.php`: la tarjeta de `adel_pos` muestra su logo; los demás productos, su nombre.
- **Folio de constancias:** el prefijo `ADX-`, abreviatura del producto anterior, pasa a `ADELPOS-`.

### Constancias PDF

- Usan `adel-pos-tema-claro.png` (decisión del propietario). `CertificatePdf` verifica su SHA-256 fijo antes de usarlo y, si el archivo falta, muestra el nombre en texto.
- **Copia reducida en memoria.** Para el PDF se reduce a 812 px de ancho (300 ppp al ancho de 195 pt). El archivo original no se modifica.

  | Medida | PNG original | Copia reducida |
  | --- | --- | --- |
  | Peso de cada constancia | 324 KB | 74.5 KB |
  | Tiempo de generación | 0.65 s | 0.14 s |

  Cada constancia se guarda cifrada en la base, así que la diferencia se acumula.
- Se revisó visualmente una constancia sintética: el logo se ve nítido, con el nombre y el pie de AD-EL POS. Pesó 94.6 KB.
- Se eliminó `bin/render-brand.cjs`. Generaba el derivado PNG desde el SVG del producto anterior, y ya no hay SVG.

### Pruebas

- `ProductionHttpTest` comprueba que:
  - la pantalla de acceso dice «AD-EL POS — Licencias» y usa el logo oscuro;
  - los dos logos se sirven byte a byte, como `image/png`, con su SHA-256 original;
  - la página de mantenimiento muestra el nombre nuevo.
- Se quitó la aserción «la pantalla de acceso no contiene el nombre anterior», porque nombraba la marca. La comprobación queda en la búsqueda de cierre de abajo.

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Cierre de la Fase 3 | 161 | 20 980 | OK |
| **Marca AD-EL POS** | **161** | **20 988** | **OK**: unitarias 72/20 185, integración 89/803 |

### Búsqueda de cierre

```sh
git grep -n -i -E 'aibid|aidex' -- . ':!*.md'      # 0 resultados
git grep -n -E 'ADX' -- . ':!*.md'                 # 0 resultados
```

**Quedan menciones solo en documentación (`*.md`):**

| Documento | Líneas | Por qué siguen |
| --- | --- | --- |
| `AVANCE.md` | 82 | Registro de procedencia y de cada cambio de esta etapa |
| `DEPLOY_UBUNTU_24_04.md`, `OPERATIONS.md`, `README.md`, `TEST_PLAN.md`, `SCHEMA.md`, `SECURITY.md`, `ARCHITECTURE.md` | 135 en total | Son los documentos del producto anterior, copiados como base. La Fase 6 los reescribe completos; cambiar solo los nombres dejaría afirmaciones falsas sobre un gestor documental. |

---

## Fase 4 — Retirar lo exclusivo del producto anterior

Fecha: 2026-11-16. Estado: **cerrada**.

### 4.1 Lo que se eliminó

- **Interfaz y constancias.** Ya no aparecen límites ni módulos del producto anterior:
  - en el formulario de licencia: «Usuarios ilimitados» y «Sin límites de documentos ni bibliotecas»;
  - en el detalle de licencia: «Usuarios y documentos: Sin límite»;
  - en las constancias PDF: «Usuarios permitidos» y «Módulos autorizados».

  AD-EL POS no cobra por usuario, y sus planes y cupos se definen en la etapa 5.
- **Ya quitado antes:** los mensajes y reglas del catálogo anterior (Fase 3) y la nota del «modo híbrido» (commit de marca).
- **Se conserva** la selección genérica de módulos del panel. Corresponde a `features` del contrato, que en V1 va vacío.
- **Pruebas del cliente real del producto anterior:** no quedaba ninguna referencia.
- **Documentación:** sus menciones de módulos y límites desaparecen con la reescritura de la Fase 6.

### 4.2 Motor de licencias heredado: marcado, sin cambios de lógica

- **Marcador.** La especificación pide `// HEREDADO AIDEX: se reemplaza en etapa 2–4 según CONTRATO_LICENCIAS_ADEL_POS.md`. Por la instrucción del propietario de no nombrar el producto anterior, el marcador es:

  ```
  HEREDADO: se reemplaza en etapa 2–4 según CONTRATO_LICENCIAS_ADEL_POS.md (<regla>)
  ```

  Va como `//` en PHP, `--` en SQL y `<?php /* … */ ?>` en plantillas, este último sin cambiar el HTML generado.
- **Dónde va:** solo donde la regla está fija en el código:
  - `max_installations=1` y una activación vigente por licencia;
  - tolerancia de 15 días;
  - `fingerprint_version` `'1'`;
  - la lista de límites.
- **Sin cambios de lógica:** el generador del contrato produce exactamente los mismos archivos (`--check` OK).

**Lista de puntos heredados, insumo para las etapas 2 a 4.** Se genera con:

```sh
git grep -n -o -E "HEREDADO: se reemplaza en etapa 2–4 según CONTRATO_LICENCIAS_ADEL_POS\.md \([^)]*\)"
```

Total: 20 marcas.

| Regla heredada | Ubicaciones |
| --- | --- |
| huella del equipo en el contenido de la licencia | `src/Application/RevisionPublisher.php:34` |
| huella del equipo, versión '1' | `contracts/v1/generate-fixtures.php:84`, `contracts/v1/generate-fixtures.php:143`, `src/Domain/OfflineRequest.php:29`, `src/Domain/Protocol.php:51` |
| lista de límites en el contenido de la licencia | `src/Application/RevisionPublisher.php:23` |
| lista de límites en las constancias | `src/Application/DocumentService.php:27` |
| tolerancia de 15 días en suscripción | `contracts/v1/generate-fixtures.php:102`, `database/migrations/001_esquema_inicial.sql:110`, `src/Application/LicenseService.php:31`, `templates/license-detail.php:4`, `templates/license-form.php:6`, `templates/license-form.php:8` |
| una instalación activa por licencia | `src/Application/ActivationService.php:75`, `src/Application/OfflineService.php:79` |
| una instalación por licencia | `templates/license-detail.php:4`, `templates/license-form.php:13` |
| una instalación por licencia y lista de límites | `contracts/v1/generate-fixtures.php:94`, `database/migrations/001_esquema_inicial.sql:127`, `src/Application/LicenseService.php:34` |

### 4.3 Paquete de despliegue (`bin/build-release.php`)

- **Lista explícita.** Toma `composer.json`, `composer.lock`, `config/local.example.php` y los siete documentos existentes. Se quitaron 11 documentos del producto anterior que ya no existen; antes el comando fallaba por ellos. `DECISIONS.md` y `docs/` se agregan en la Fase 6.
- **Solo archivos versionados.** De `bin/`, `src/`, `public/`, `templates/`, `database/` y `deploy/` toma únicamente lo que está en git (`git ls-files`). Antes recorría las carpetas del disco y habría metido archivos locales, como los `.DS_Store` de macOS.
- **Barrera adicional.** Aborta si aparece `config/local.php`, algo bajo `var/`, un `.DS_Store` o un archivo `.key` o `.pem`.
- **Sin cambios:** el prefijo `adelpos-license/`, el manifiesto `RELEASE.json` con el SHA-256 de cada archivo, el `.sha256` del paquete y la exclusión de `vendor/`, pruebas y `contracts/`.
- **Paquete real de prueba:** 120 archivos más `RELEASE.json`, 1.4 MB.

**Nueva prueba: `tests/Unit/ReleasePackageTest.php` (2 pruebas).**
1. Arma el paquete desde un repositorio temporal con los archivos versionados actuales. En él siembra:
   - `config/local.php`;
   - una llave bajo `var/keys/`;
   - un respaldo `.adelposbackup`;
   - un `.DS_Store` en `public/`;
   - un `.key` en `bin/`;
   - un PHP sin versionar en `src/`.

   Exige que el paquete contenga exactamente los archivos permitidos, y nada de configuración local, `var/`, pruebas, `vendor/`, `contracts/`, `AVANCE.md` ni artefactos. También comprueba el manifiesto contra cada archivo y el `.sha256` del paquete.
2. Si alguien versiona una llave a la fuerza, el empaquetado se aborta sin dejar archivos.

### 4.4 Pruebas de la fase

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Marca AD-EL POS | 161 | 20 988 | OK |
| **Cierre de la Fase 4** | **163** | **21 368** | **OK**: unitarias 74/20 565, integración 89/803, sin omisiones ni advertencias |

Diferencia: +2 pruebas y +380 aserciones, todas de `ReleasePackageTest`.

Otras comprobaciones:
- El verificador Go da OK y `generate-fixtures.php --check` también.
- `php bin/check-secrets.php` no encuentra nada.
- No hay menciones de `aibid` ni `aidex` fuera de `*.md`.

---

## Fase 5 — Marca y textos

Fecha: 2026-11-16. Estado: **cerrada**. El nombre, los logos y las constancias se adelantaron en el commit «Marca AD-EL POS» (sección anterior). Esta fase completa la revisión de textos y las pruebas del panel.

### 5.1 Textos en español claro

**26 textos cambiados en 14 archivos** (plantillas, mensajes de `src/`, títulos de página y nombres de permisos):

| Antes | Ahora |
| --- | --- |
| «offline» / «online» (menú, títulos, solicitudes, entregas, transferencias, mensajes, constancias) | «sin internet» / «en línea» |
| «MFA» (emisión, seguridad, administradores) | «verificación en dos pasos» |
| «ID de solicitud» | «Identificador de la solicitud» |
| «Huella · versión» | «Huella del equipo · versión» |
| «Descargar archivo(s) offline» | «Descargar archivo(s) de licencia (.lic)» |
| «Verifica firma Ed25519, producto, identidad y revisión.» (constancia) | «AD-EL POS comprueba la firma, el producto, la identidad del equipo y la revisión.» |

Otros cambios:
- **Auditoría.** 16 operaciones se mostraban con su clave interna; por ejemplo, «credential.disclosed_on_issue» aparecía en «Actividad reciente». Ahora tienen etiqueta en español, y «Segundo factor configurado» pasa a «Verificación en dos pasos configurada». La prueba nueva `tests/Unit/AuditLabelsTest.php` recorre `src/` y falla si una operación queda sin etiqueta. Se comprobó que, sin las etiquetas, lista exactamente las que faltaban.
- **Frase eliminada.** «Las credenciales antiguas de desarrollo no son recuperables» (detalle de licencia) ya no aplica: el esquema exige la copia protegida.
- **Términos técnicos que se conservan a propósito**, porque el panel los necesita y están en español:
  - las extensiones `.lic` y `.licreq`;
  - «SHA-256 del PDF original», el dato que el cliente debe comparar;
  - «Clave pública de instalación» y «Huella del equipo».

### 5.2 Pruebas del panel con Playwright

- **Entorno:** Playwright 1.63.0, la versión fijada en `package-lock.json`, instalado con `npm ci --ignore-scripts`, sin descargar navegadores, y Google Chrome 157 del equipo.
- **Nuevo `tests/run-panel-tests.php`.** Hace cuatro cosas:
  - prepara los datos sintéticos;
  - levanta el servidor local (`panel`) o la pila Nginx + PHP-FPM + TLS (`trusted`);
  - ejecuta el script de Playwright;
  - **siempre** elimina la base, el usuario, las llaves y la configuración temporal.

  La conexión se toma de las variables `TEST_*`, sin contraseñas en el código.
- **Ajustes a los scripts:**
  1. **Marca.** `panel.cjs` comprueba, en la pantalla de acceso, el resumen y la vista móvil, que el título termina en «AD-EL POS — Licencias», que se ve un logo `adel-pos-tema-*.png` y que ninguna imagen visible falla al cargar.
  2. **Producto.** Los dos formularios de emisión eligen `producto_prueba`, porque el esquema inicial ahora también trae `adel_pos` y el formulario lo mostraba primero.
  3. **Defecto heredado del producto anterior.** La renovación sin internet escribía una hora UTC y esperaba recibirla igual, pero el panel interpreta las fechas en `America/Monterrey`, como indica junto al campo, y firma en UTC. La conversión entró en el commit `0759474` del origen (2026-10-22 12:35) y la prueba se actualizó por última vez en `c0e0305` (10:45 del mismo día): nunca se ajustó. Ahora la prueba calcula el UTC esperado con las reglas de la zona horaria. El código no cambia.
  4. **Ícono de pestaña.** No hay ícono, así que el navegador pide `/favicon.ico` y recibe 404. Los scripts ya intentaban ignorar ese error, pero filtraban por el texto del mensaje, y Chrome ya no incluye ahí la URL. Ahora filtran por la URL del recurso, y cualquier otro error se reporta con su URL.
  5. **Datos sintéticos.** Los clientes de archivos y bibliotecas pasan a ser restaurantes: «Restaurante del Norte», «Cocina Regional», «Café Central» y «Restaurante de Pruebas».
- **Resultados:**
  - **Panel OK:** acceso, verificación en dos pasos, roles, CSRF y origen, emisión, mantenimiento, renovación, flujo sin internet completo (importar, revisar, aprobar, rechazar, descargar), transferencia forzada con nueva autenticación, desactivación firmada y navegación en móvil.
  - **Dispositivos de confianza OK:** sobre Nginx, PHP-FPM y TLS reales.
  - **12 capturas** en `var/screenshots/` (ignorada por git). Se revisaron el acceso, el resumen, el detalle de licencia y la vista móvil.

### 5.3 Búsqueda de cierre

```sh
git grep -n -i -E "aidex|gestor documental|gestor_documental" -- templates public src   # 0 resultados
```

### 5.4 Pruebas de la fase

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Cierre de la Fase 4 | 163 | 21 368 | OK |
| **Cierre de la Fase 5** | **164** | **21 370** | **OK**: unitarias 75/20 567, integración 89/803 |

Diferencia: +1 prueba y +2 aserciones, de `AuditLabelsTest`. Además: verificador Go OK, Playwright OK en los dos scripts, revisión de secretos sin hallazgos y 0 bases o usuarios de prueba residuales.

**Pendientes del propietario:**
- un ícono de pestaña, si quiere tenerlo;
- el logo oscuro tiene píxeles sueltos alrededor de «ADEL» (observación; se usa tal cual).

---

## Fase 6 — Documentación y cierre

Fecha: 2026-11-16. Estado: **cerrada**.

### 6.1 Contrato

`docs/CONTRATO_LICENCIAS_ADEL_POS.md` se copió **sin cambios** (comparado con `cmp`). SHA-256: `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb`, registrado en `DECISIONS.md`.

### 6.2 `DECISIONS.md`, escrito desde cero

Contiene:
- la procedencia (fecha de la copia, commit de origen y SHA-256 de su `composer.lock`);
- el SHA-256 del contrato;
- las decisiones del propietario, con referencia a la sección 14 del contrato y las tomadas en esta etapa;
- el endurecimiento del esquema;
- 13 decisiones técnicas con su motivo;
- el marcador de herencia;
- los SHA-256 de los archivos de marca.

### 6.3 Documentos reescritos para AD-EL POS

| Documento | Contenido | Herencia temporal señalada |
| --- | --- | --- |
| `README.md` | Requisitos, instalación, llaves de firma, pruebas, revisión de secretos, paquete, índice y procedencia breve | Tabla por etapa, de la 2 a la 5 |
| `ARCHITECTURE.md` | Límites, componentes, panel, API `/v1`, firma, flujo sin internet, auditoría, respaldos, constancias y datos protegidos | Protocolo `LIC-V1`/`LICREQ-V1`/`lic+jws` y puntos `HEREDADO` (etapa 2); tipos, fechas, renovación y planes (etapa 3); transferencias y alertas (etapa 4); pantallas, constancias y VPS (etapa 5) |
| `SCHEMA.md` | Las 33 tablas por área, más `schema_migrations`; datos iniciales, endurecimiento, permisos por tabla, transacciones, migrador y prueba de equivalencia | `license_limits`, `chk_license_terms` (15 días), huella, acciones de desafío, entornos de firma y módulos |
| `SECURITY.md` | Amenazas, secretos y contextos HKDF, llaves de firma, acceso, sesiones, límites de intentos, API, flujo sin internet, constancias, auditoría, respaldos, repositorio y paquete; qué queda fuera del alcance | Entornos de firma `test`/`production` (etapa 2), protocolo y huella (etapa 2), una instalación y 15 días (etapas 2 a 4), alertas (etapa 4) |
| `OPERATIONS.md` | Configuración, base de datos, administradores, llaves, operación sin internet, mantenimiento, respaldos, revisión previa, paquete, revisión de secretos y vigilancia | Tabla por etapa y puntos `HEREDADO` |
| `TEST_PLAN.md` | Requisitos, comandos, datos sintéticos y limpieza, qué cubre cada archivo de prueba, Playwright y qué se probará en las etapas 2 a 5. Las cifras remiten a este archivo. | Pruebas del motor heredado y su sustitución por etapa |
| `DEPLOY_UBUNTU_24_04.md` | **Solo se renombró**: usuario, pool, rutas, servicios, variables, cuentas de MySQL y dominio de pruebas `licensing.sicrat.com`. Tiene una nota de que la revisión completa es de la etapa 5, las versiones del VPS y la sección «Convivencia» con recursos separados. | El ejemplo de configuración del cliente queda como referencial (integración de AD-EL POS) |

- **Cifras y evidencias históricas:** se quitaron todas. Los enlaces apuntan solo a archivos que existen.
- **Correcciones hechas durante la revisión, contrastando los documentos con el código:**
  - la guía de despliegue no instalaba `php8.3-gd`, aunque `composer.json` lo exige; ahora sí;
  - la guía describía las migraciones antiguas; ahora describe la migración única;
  - la guía citaba las versiones de MySQL de las pruebas del origen; ahora cita MySQL 8.0.46;
  - dos operaciones de auditoría registradas desde `bin/` no tenían etiqueta en español: `maintenance.cleanup` y `admin.recovered_via_cli`. Ya la tienen, y `AuditLabelsTest` revisa ahora también `bin/`;
  - dos mensajes de la terminal decían «MFA»; ahora dicen «verificación en dos pasos»;
  - `npm run test:panel` ejecuta ahora `tests/run-panel-tests.php all`.
- **Diferencia entre la documentación anterior y el código, que queda pendiente para la etapa 5:** `deploy/nginx.conf.example` no configura `limit_req`. Los límites de intentos los aplica solo la aplicación, y la respuesta JSON de Nginx para 429 nunca se activa.

### 6.4 Ícono de pestaña

**Decisión del propietario (2026-11-16):** usar `logos-adelpos/icon.png`.
- **Archivo:** se copió sin modificar a `public/assets/brand/icon.png` (1024 × 1024, SHA-256 `241504ff0356a39044862474bf3b071d82418a20763f001ba5e2f6287804456c`).
- **Dónde se enlaza:** el panel, la verificación de constancias y la página de mantenimiento.
- **Pruebas:**
  - `ProductionHttpTest` comprueba el enlace y que el archivo se sirve intacto;
  - `panel.cjs` comprueba que el enlace existe y carga.
- **Filtro de `/favicon.ico` en Playwright:** se conserva para las peticiones que Chrome hace por su cuenta, por ejemplo en descargas.

### 6.5 Paquete de despliegue

`bin/build-release.php` y `ReleasePackageTest` incluyen ahora `DECISIONS.md` y `docs/CONTRATO_LICENCIAS_ADEL_POS.md`.

### 6.6 Historial sin secretos

Se revisaron todos los commits de la etapa:

| Comprobación | Resultado |
| --- | --- |
| Rutas agregadas alguna vez (`config/local.php`, `var/` salvo `.gitkeep`, `vendor/`, `node_modules/`, `.phpunit.cache/`, `.DS_Store`, `*.key`, `*.pem`) | Ninguna |
| Llaves privadas PEM en cualquier versión | Ninguna. Solo `SecretsCheckTest` las arma por partes, en memoria. |
| `bin/check-secrets.php` sobre cada commit, en un árbol de trabajo temporal | Sin hallazgos desde la Fase 2. Los cuatro commits anteriores solo marcan las 4 semillas de `contracts/v1/fixtures/vectors.json`; se verificó que todas son las semillas **públicas** de prueba derivadas del prefijo anterior, que la revisión actual ya no reconoce. |

---

## Cierre de la etapa 1

### Línea base contra resultado final

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Línea base del producto de origen (Fase 0) | 147 | 20 904 | 146 OK, 1 error (respaldos con MySQL 8.0) |
| **Final de la etapa 1** | **164** | **21 384** | **Todas OK**: unitarias 75/20 576, integración 89/808, sin omisiones ni advertencias |

**Cambios en el número de pruebas, cada uno justificado:**

| Cambio | Pruebas | Detalle |
| --- | --- | --- |
| Excluidas desde la Fase 0 | 0 | Las 2 del cliente real nunca estuvieron en `phpunit.xml` (Fase 0). |
| Nuevas | +22 | `SecretsCheckTest` (14), `ReleasePackageTest` (2), `InitialSchemaTest` (4), `ProtectedRecordTest::testRecordPurposesCannotAliasTheOfflineEvidenceKeyContext` (1) y `AuditLabelsTest` (1). |
| Eliminadas | −5 | Rutas de actualización de la historia anterior, sustituidas por `InitialSchemaTest` (Fase 3). |
| **Total** | **147 + 22 − 5 = 164** | |

**Aserciones:** las variaciones se explican fase por fase (secciones 1.6, 2.4, 3.5, 4.4, 5.4 y la marca).

### Otras comprobaciones finales

- **Verificador Go:** «OK: 5 JWS, 3 proofs, 3 offline requests, 3 negative JWS», con los archivos de prueba regenerados.
- **`php contracts/v1/generate-fixtures.php --check`:** OK.
- **Playwright:** panel y dispositivos de confianza OK, con la marca nueva y el ícono.
- **`php bin/check-secrets.php`:** sin hallazgos.
- **Paquete de despliegue:** 123 archivos más `RELEASE.json`, 1.8 MB; incluye `DECISIONS.md`, el contrato y el ícono; sin `vendor/`, pruebas, `var/`, `contracts/` ni configuración local.
- **Búsquedas de cierre:**
  - `git grep -n -i -E 'aibid|aidex' -- . ':!*.md'` da 0 resultados.
  - En la documentación quedan solo las menciones permitidas: procedencia en `README.md` y `DECISIONS.md`, convivencia en el VPS en `DEPLOY_UBUNTU_24_04.md` y el registro de esta etapa en `AVANCE.md`.
- **Residuos:** 0 bases y 0 usuarios de prueba en MySQL.

### Criterios de aceptación

- [x] El repositorio es independiente, con un primer commit de la copia limpia y commits por fase. La Fase 1 tiene 4 commits: copia base, compatibilidad con MySQL 8.0 por decisión del propietario, funcionamiento sin los logos anteriores y cierre. Además hay un commit de marca, adelantado por instrucción del propietario.
- [x] Ningún secreto, llave privada, configuración local ni artefacto del producto anterior está en el historial (6.6).
- [x] No hay referencias a la identidad del producto anterior fuera de las menciones de procedencia (búsquedas de cierre).
- [x] Hay un único esquema inicial, con prueba de equivalencia contra la cadena original, y los datos iniciales son solo `adel_pos`, sin módulos (Fase 3).
- [x] La suite completa pasa. Las pruebas eliminadas y nuevas están justificadas arriba.
- [x] El verificador en Go pasa con los archivos de prueba regenerados.
- [x] El paquete de despliegue se genera sin secretos (`ReleasePackageTest`).
- [x] El panel muestra la marca de AD-EL POS, con logos e ícono (Playwright y capturas revisadas).
- [x] Los puntos heredados están marcados y listados para las etapas 2 a 4 (Fase 4: 20 puntos).
- [x] El contrato está copiado sin cambios y su SHA-256 está registrado (6.1).

### Pendientes para etapas posteriores

- **Etapa 2:**
  - implementar el contrato de AD-EL POS: contenido de la licencia, rutas, prueba de posesión y archivos de prueba nuevos;
  - separar los entornos de firma `test` y `production`.

  `config/local.example.php` ya usa `licensing.sicrat.com`.
- **Etapas 2 a 4:** reemplazar los 20 puntos marcados como heredados (Fase 4).
- **Etapa 5:**
  - pantallas nuevas del panel y contenido de las constancias (planes y cupos);
  - revisión completa de `DEPLOY_UBUNTU_24_04.md` y despliegue en el VPS.
- **Etapa 5:** configurar `limit_req` en Nginx o retirar la respuesta 429 de su ejemplo (6.3).
- **Observación del propietario:** el logo oscuro tiene píxeles blancos sueltos alrededor de «ADEL».

### Comandos para reproducir la verificación

```sh
cd adelpos-license
composer install
export TEST_MYSQL_DSN='mysql:unix_socket=/tmp/mysql.sock;charset=utf8mb4' TEST_MYSQL_USER=root
export TEST_MYSQL_PASSWORD='<contraseña de root de pruebas>'
export TEST_MYSQL_BIN=/usr/local/mysql/bin/mysql TEST_MYSQLDUMP_BIN=/usr/local/mysql/bin/mysqldump
export TEST_FPM_BIN=/opt/homebrew/sbin/php-fpm TEST_NGINX_BIN=/opt/homebrew/bin/nginx
export TEST_OPENSSL_BIN=/opt/homebrew/opt/openssl@3/bin/openssl TEST_PDFTOTEXT_BIN=/opt/homebrew/bin/pdftotext

php vendor/bin/phpunit                                  # suite completa (MySQL 8.0 aislado)
php contracts/v1/generate-fixtures.php --check          # archivos de prueba del contrato
env GOTOOLCHAIN=local GOPROXY=off GOSUMDB=off go run contracts/v1/verify-vectors.go contracts/v1/fixtures/vectors.json
npm ci --ignore-scripts --no-audit --no-fund
php tests/run-panel-tests.php all                       # Playwright, con limpieza garantizada
php bin/check-secrets.php                               # antes de cada commit
php bin/build-release.php --output=/ruta/fuera/de/public/adelpos-license.tar.gz
git grep -n -i -E 'aibid|aidex' -- . ':!*.md'           # debe dar 0 resultados
```

---

# Avance — Etapa 2: contrato (licencia, firma y API)

Especificación: `docs/ETAPA_2_CONTRATO_LICENCIA_FIRMA_API.md`. Fuente de verdad: `docs/CONTRATO_LICENCIAS_ADEL_POS.md` V1.0, que no se modifica.

| Fase | Estado |
| --- | --- |
| 0 — Verificación contra el código | **Cerrada.** 164 pruebas, 21 384 aserciones, todas OK. Sin cambios de código. El propietario aprobó las 7 consultas (E2-0.5). |
| 1 — Entornos de firma | **Cerrada.** 176 pruebas, 21 578 aserciones, todas OK. Verificador Go OK. Playwright OK. |
| 2 — Modelo de datos | **Cerrada.** 186 pruebas, 21 918 aserciones, todas OK. Verificador Go OK. Playwright OK. Quedan 14 de las 20 marcas de herencia. |
| 3 — Motor de fechas | **Cerrada.** 258 pruebas, 26 242 aserciones, todas OK. Verificador Go OK. |
| Repaso de formato (regla del propietario) | **Hecho.** 261 pruebas, 26 248 aserciones, todas OK. Verificador Go OK. Playwright OK. |
| 4 — Contenido y firma de la licencia | **Cerrada.** 340 pruebas, 26 412 aserciones, todas OK. Verificador Go OK. Playwright OK. Quedan 7 de las 20 marcas de herencia. |
| 5 — API en línea | **Cerrada.** 344 pruebas, 26 611 aserciones, todas OK. Verificador Go OK. Playwright OK. Quedan 6 de las 20 marcas de herencia. |
| 6 — Archivos sin internet | **Cerrada.** 357 pruebas, 26 674 aserciones, todas OK. Verificador Go OK. Playwright OK. Quedan 5 de las 20 marcas de herencia. |
| 7 — Archivos del contrato y verificador de referencia | **Cerrada.** 369 pruebas, 27 283 aserciones, todas OK. Verificador de referencia en Go OK. Playwright OK. Queda 1 de las 20 marcas de herencia. |
| 8 — Panel: emisión con el modelo nuevo | **Cerrada.** 373 pruebas, 27 330 aserciones, todas OK. Verificador Go OK. Playwright OK. **Cero** marcas de herencia. |
| 9 — Cierre | **Cerrada.** 377 pruebas, 27 440 aserciones, todas OK. Verificador Go OK. Playwright OK. Paquete de despliegue generado. **Etapa 2 terminada.** |

---

## Etapa 2 · Fase 0 — Verificación contra el código (sin cambios)

Fecha: 2026-11-16. No se modificó código, pruebas ni configuración. El commit de la fase contiene solo este registro y la especificación de la etapa.

### E2-0.1 Estado de partida

| Comprobación | Resultado |
| --- | --- |
| Commit | `ec61425` «Fase 6: documentación y cierre de la etapa 1», rama `main` |
| Árbol de trabajo | Limpio, salvo `docs/ETAPA_2_CONTRATO_LICENCIA_FIRMA_API.md`, que estaba sin versionar. Se versiona en el commit de esta fase. No entra en el paquete de despliegue, que toma `docs/` por lista explícita. |
| Contrato | SHA-256 `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb`: el registrado en `DECISIONS.md` e idéntico a la copia de la carpeta superior |
| Suite completa (`phpunit.xml`) | **164 pruebas, 21 384 aserciones, todas OK.** Unitarias 75/20 576, integración 89/808. Sin omisiones ni advertencias. Duración: 1 min 4 s. |
| Verificador Go | «OK: 5 JWS, 3 proofs, 3 offline requests, 3 negative JWS; PHP/Go signatures match.» |
| `generate-fixtures.php --check` | «Verified 5 JWS, 3 proofs, 3 offline requests and 3 negative JWS fixtures.» |
| `bin/check-secrets.php` | Sin hallazgos en 175 archivos |
| Residuos en MySQL | 0 bases y 0 usuarios `adelpos_license_test_*`, antes y después |

Entorno: el mismo de la etapa 1. PHP 8.5.7, PHPUnit 12.5.36, MySQL 8.0.46 en `/tmp/mysql.sock`, Go 1.25.5. Las variables `TEST_*` son las de «Comandos para reproducir la verificación» de la etapa 1.

Playwright no se ejecutó: la Fase 0 no lo pide. Se actualiza y se ejecuta en las fases 8 y 9, igual que en la etapa 1.

**Observación:** en la carpeta temporal del sistema quedan dos registros de Playwright de la etapa 1 (`adelpos-license-panel-*.log`, 66 KB y 77 KB). `tests/run-panel-tests.php` crea ese registro y no lo borra. Se corrigió en la Fase 1 (E2-1.3).

### E2-0.2 Los 20 puntos heredados y la fase que los resuelve

Lista regenerada con el comando de `DECISIONS.md`, sección 6. Da 24 coincidencias: **20 marcas en el código**, las mismas de la etapa 1, y 4 menciones del propio marcador en la documentación (`ARCHITECTURE.md`, `AVANCE.md`, `DECISIONS.md` y `README.md`).

| # | Ubicación | Regla marcada | Fase que la resuelve |
| --- | --- | --- | --- |
| 1 | `database/migrations/001_esquema_inicial.sql:110` | Tolerancia de 15 días (`chk_license_terms`) | **2.** Una migración nueva reemplaza la restricción. La línea del comentario depende de la consulta 1. |
| 2 | `src/Application/LicenseService.php:31` | Tolerancia de 15 días al emitir | **2** |
| 3 | `database/migrations/001_esquema_inicial.sql:127` | Tabla `license_limits` | **4.** Una migración nueva elimina la tabla (consulta 2). La línea del comentario depende de la consulta 1. |
| 4 | `src/Application/LicenseService.php:34` | Inserta `license_limits` con una instalación | **4** |
| 5 | `src/Application/RevisionPublisher.php:23` | Lista de límites en el contenido firmado | **4** |
| 6 | `src/Application/RevisionPublisher.php:34` | Huella del equipo en el contenido firmado | **4** |
| 7 | `src/Domain/Protocol.php:51` | Huella versión `'1'` en la API | **5** |
| 8 | `src/Application/ActivationService.php:75` | Una instalación activa por licencia (en línea) | **5.** Reactivación de la misma instalación y `ACTIVATION_LIMIT` con `details`. |
| 9 | `src/Domain/OfflineRequest.php:29` | Huella versión `'1'` en `.licreq` | **6** |
| 10 | `src/Application/OfflineService.php:79` | Una instalación activa por licencia (sin internet) | **6** |
| 11 | `contracts/v1/generate-fixtures.php:84` | Huella en las licencias de prueba | **7** |
| 12 | `contracts/v1/generate-fixtures.php:94` | Una instalación y lista de límites en las licencias de prueba | **7** |
| 13 | `contracts/v1/generate-fixtures.php:102` | Tolerancia de 15 días en la suscripción de prueba | **7** |
| 14 | `contracts/v1/generate-fixtures.php:143` | Huella en los `.licreq` de prueba | **7** |
| 15 | `src/Application/DocumentService.php:27` | Lista de límites en las constancias | **8.** Deja de leer la tabla en la Fase 4 y muestra plan y cupos en la Fase 8. |
| 16 | `templates/license-detail.php:4` | «Instalaciones: 1 autorizada» | **8** |
| 17 | `templates/license-detail.php:4` | Texto de los 15 días de tolerancia | **8** |
| 18 | `templates/license-form.php:6` | «15 días de tolerancia» | **8** |
| 19 | `templates/license-form.php:8` | «La tolerancia dura 15 días…» | **8** |
| 20 | `templates/license-form.php:13` | «Una instalación por licencia» | **8** |

Por fase: 2 en la Fase 2, 4 en la Fase 4, 2 en la Fase 5, 2 en la Fase 6, 4 en la Fase 7 y 6 en la Fase 8.

**Ninguno pasa completo a la etapa 3 o 4.** Al resolverlos quedan estas partes, que se marcarán en el cierre (Fase 9):

| Marca nueva | Dónde |
| --- | --- |
| `PENDIENTE etapa 3` | Renovación con fecha de pago y regla de tolerancia, conversión de prueba a pago y compra de mantenimiento: operaciones deshabilitadas en `LicenseService`, `OfflineService`, `Kernel` y sus plantillas. |
| `PENDIENTE etapa 3` | Editor de planes y propagación: en esta etapa la tabla `plans` solo se lee. |
| `PENDIENTE etapa 4` | Acción `transfer`, ruta `/v1/activations/transfer`, `TRANSFER_LIMIT` y el cálculo real de `details.transfer_available`. |
| `PENDIENTE etapa 4` | Relación de la transferencia forzada del panel con el autoservicio y las alertas. |

### E2-0.3 Inventario: dónde se construye y se valida cada cosa

| Tema | Archivos | Qué hace hoy |
| --- | --- | --- |
| Contenido de la licencia | `src/Application/RevisionPublisher.php` (`publish`, `commercialChange`), `src/Domain/Jws.php`, `src/Domain/Protocol.php` (`json`, `utc`) | Arma 18 campos desde `licenses`, `activations`, `license_features` y `license_limits`, firma y guarda la revisión. Incrementa `licenses.revision_counter`, que ya es global por licencia. No valida el contenido antes de firmar. |
| Entradas de la API | `src/Http/ApiKernel.php` (rutas, tamaño, tipo de contenido, límites por IP), `src/Domain/Protocol.php` (`input`, `proofMessage`, `uuid`, `decode`), `src/Domain/StrictJson.php`, `src/Application/ActivationService.php`, `src/Domain/ApiProblem.php`, `src/Domain/ApiResponse.php` | Cuatro rutas `POST /v1/activations[/challenge\|/refresh\|/deactivate]`. Campos exactos, sin sobrantes. Reintentos en `license_requests`. |
| Solicitudes sin internet | `src/Domain/OfflineRequest.php` (sobre, campos y firma), `src/Application/OfflineService.php` (`import`, `decide`, `release`), `src/Http/Kernel.php` (rutas `/admin/offline/…` y `/admin/licenses/{id}/release`), `templates/offline-detail.php`, `templates/license-offline.php` | Importa, guarda el original cifrado, aprueba o rechaza y firma. La aprobación de `renew` puede ampliar la vigencia (`renewal_mode=extend`). |
| Llaves de firma | `src/Infrastructure/SigningKeys.php`, `bin/signing-key.php`, `bin/preflight.php` (`--require-signer`), tablas `signing_keys` y `signing_scopes`, `src/Infrastructure/RecoveryVerifier.php` | El entorno de firma **es `APP_ENV`** (`production`, `development` o `testing`). Carpeta `var/keys/<APP_ENV>`. Rechaza las cuatro semillas públicas de prueba solo si `APP_ENV=production`. |
| Configuración | `src/Config.php`, `config/local.example.php`, `bin/configure.php`, `bin/recovery-config.php` | No existe `LICENSE_ENVIRONMENT`. |
| Límites | Tabla `license_limits` (`max_installations=1`, `max_users`, `max_libraries`, `max_documents`), `LicenseService::issue`, `RevisionPublisher`, `DocumentService::generate`, `templates/certificate-pdf.php`, `bin/grants.php` | Solo `max_installations` tiene efecto: la constancia lo imprime. No hay planes ni cupos. |
| Emisión | `src/Application/LicenseService.php` (`issue`), `src/Http/Kernel.php` (`/admin/licenses/create`), `templates/license-form.php` | Tipos `perpetual` y `subscription`. El administrador escribe a mano el vencimiento o la fecha de versiones. Tolerancia fija de 15 días. |
| Renovación y mantenimiento | `LicenseService::change` (`renew`, `maintenance`), `renewTerms`, `recordOfflineRenewal`, `OfflineService::decide` (`renewal_mode=extend`), `Kernel` (`/admin/licenses/{id}/renew\|maintenance`), `templates/license-detail.php` (formulario lateral), `templates/offline-detail.php`, tablas `subscription_periods` y `maintenance_purchases` | Fecha nueva escrita a mano, sin regla de pago ni de tolerancia. |
| Otras operaciones comerciales | `LicenseService::change` (`features`, `reissue`, `revoke`), `LicenseService::administrative` | Se conservan. `revoke` firma `revoked` para la activación vigente. |
| Clientes | `src/Application/CatalogService.php` (`saveCustomer`), `templates/customer-form.php`, `src/Http/View.php` | Sin zona horaria. El panel muestra y lee todas las fechas en `America/Monterrey`, fijo en `View::TIMEZONE`. |
| Archivos del contrato | `contracts/v1/generate-fixtures.php`, `contracts/v1/verify-vectors.go`, `contracts/v1/fixtures/` (10 archivos), `tests/Unit/ProtocolTest.php` | Protocolo heredado con el producto sintético. El verificador Go solo comprueba firmas. No hay JSON Schema ni OpenAPI. |

Tamaño del cambio, sin contar documentación ni archivos generados:

| Rastro | Archivos | Ocurrencias |
| --- | --- | --- |
| `installation_id` | 20 | 63 |
| `fingerprint_version` / `fingerprint_hash` | 16 | 56 |
| `license_limits` y `max_*` | 8 | 35 |
| `entitled_release_until` | 17 | 28 |
| `maintenance_until` | 9 | 24 |
| `LICREQ-V1` | 8 | 8 |
| `lic+jws` | 5 | 6 |
| `LIC-V1` como prefijo de la prueba de posesión | 3 | 3 |
| `server_id`, `status_reason`, `LICENSE_ENVIRONMENT` | 0 | 0 |

Pruebas del motor heredado que se reescriben: `ActivationsTest` (20), `OfflineTest` (18), `AdministrationTest` (15, de las que 4 son de renovación y mantenimiento), `HttpApiTest` (2), `ProtocolTest` (6), `OfflineRequestTest` (4), más los datos de `BackupTest`, `CommercialDeliveryTest`, `ProductionHttpTest` y los scripts de Playwright.

### E2-0.4 Diferencias entre el contrato y el código

**Formatos y firma (§2 y §3)**

| Punto | Contrato | Código actual |
| --- | --- | --- |
| Identidad de la instalación | `server_id`, UUID v4 **en minúsculas** | `installation_id`. Acepta mayúsculas y las usa tal cual en la prueba de posesión (`testUppercaseUuidBytesAreUsedInProofWithoutNormalization`). |
| Encabezado JWS | `typ: adelpos-lic+jws` | `typ: lic+jws`. El orden `alg`, `kid`, `typ` ya coincide. |
| Entornos de firma | `test` y `production`, independientes del entorno de la aplicación | `APP_ENV` hace de entorno de firma. La restricción `chk_signing_environment` solo admite `production`, `development` y `testing`. |
| Semillas públicas de prueba | Rechazadas en `production` | Rechazadas con `APP_ENV=production`. Los nombres de las llaves de prueba cambian con los archivos nuevos. |
| Instantes | Seis decimales y `Z` | Ya coincide (`Protocol::utc`). |
| Base64url | Sin relleno; se rechaza lo no canónico | Ya coincide (`Protocol::decode`). |

**Contenido de la licencia (§4)**

| Campo | Contrato | Código actual |
| --- | --- | --- |
| `environment`, `licensee_name`, `billing_period`, `status_reason`, `period_starts_at`, `updates_until`, `plan` | Obligatorios | No existen |
| `server_id` | Sí | Se llama `installation_id` |
| `fingerprint_version`, `fingerprint_hash`, `maintenance_until`, `entitled_release_until` | No existen | Se firman |
| `license_type` | `perpetual`, `subscription` o `trial` | Sin `trial` |
| `grace_days` | 5 en suscripción; 0 en prueba y perpetua | 15 en suscripción; 0 en perpetua |
| `limits` | `cash_registers`, `order_takers`, `kitchen_displays`, de 0 a 999 | `max_installations`, `max_users`, `max_libraries`, `max_documents` |
| `features` | Solo los módulos habilitados, como `clave → true` | Todos los módulos del producto, con `true` o `false` |
| `license_status` | `active` o `revoked` | Ya coincide, con la misma regla |
| `license_revision` | Contador global por licencia | Ya coincide |
| Orden de los campos | El del ejemplo del contrato | Otro orden |
| Validación antes de firmar | Sí (etapa 2, Fase 4) | No existe |

**Fechas (§5)**

| Punto | Contrato | Código actual |
| --- | --- | --- |
| Quién fija las fechas | El servidor, al activar en línea o al aprobar sin internet | El administrador, a mano, al emitir |
| Licencia emitida sin activar | Sin fechas | Con fechas desde la emisión. `chk_license_terms` exige vencimiento en toda suscripción. |
| Meses de calendario con día ancla | Sí | No hay cálculo. `modify('+1 month')` de PHP no sirve: 31 de enero más un mes da 3 de marzo. |
| Zona horaria | La del cliente | `America/Monterrey` fija en el panel; el cliente no tiene zona |
| Pruebas (15 días, 1 mes, 3 meses) | Sí | No existen |
| Actualizaciones de la perpetua | 0, 6 o 12 meses desde la activación | Fecha escrita a mano |

**API en línea (§8)**

| Punto | Contrato | Código actual |
| --- | --- | --- |
| Rutas | Las cuatro actuales, más `transfer` (etapa 4) | Las cuatro ya coinciden |
| Desafío | `action`, `product_id`, `server_id`, `activation_id` | Igual, con `installation_id`. `transfer` ya se rechaza con `INVALID_REQUEST`. Los 5 minutos y el uso único ya coinciden. |
| Prueba de posesión | Prefijo `ADELPOS-LIC-V1` y `server_id` | Prefijo `LIC-V1` e `installation_id`. La estructura del mensaje ya coincide. |
| Activar: campos | 8 campos | 10: sobran `fingerprint_version` y `fingerprint_hash` |
| `app_version` | Se recibe | Se valida (hasta 100 caracteres) y **no se guarda** |
| La misma instalación vuelve a activar | Devuelve su revisión vigente | Responde `ACTIVATION_LIMIT` |
| Otra instalación | `409 ACTIVATION_LIMIT` con `details.transfer_available` | `409 ACTIVATION_LIMIT`, sin `details` |
| Consultar actualización | Devuelve la revisión vigente, aunque la activación haya terminado | Ya coincide |
| Desactivar: respuesta | `activation_id`, `deactivated_at`, `status`, `license_jws`, `server_time`, `request_id` | Solo los tres primeros |
| Desactivar una activación revocada | No lo define (propuesta V1.1 n.º 5) | `403 REVOKED` |
| Formato de error | Incluye `details` y `request_id` «UUID o null» | Sin `details`. `request_id` nunca es `null`: si falta, el servidor inventa uno. |
| `request_id` reutilizado con otro contenido | `409 REQUEST_CONFLICT` | `409` con código `INVALID_REQUEST` |
| `TRANSFER_LIMIT`, `REQUEST_CONFLICT` | Definidos | No existen en `ApiProblem` |
| HTTP de `INVALID_REQUEST` | 400 | 400, y además 403, 404, 405, 413 y 415 para errores de transporte (propuesta V1.1 n.º 3) |
| Tamaño de 16 KiB, reintentos idénticos, límites de intentos, código comercial fuera de los registros, negativa comercial que consume el desafío | Sí | Ya coincide |

**Archivos sin internet (§9)**

| Punto | Contrato | Código actual |
| --- | --- | --- |
| Sobre | `schema_version`, `payload_b64u`, `signature_b64u` | Ya coincide |
| Contenido | `server_id` y `app_version`; sin huella | `installation_id`, huella y sin `app_version` |
| Firma | Prefijo `ADELPOS-LICREQ-V1` | Prefijo `LICREQ-V1` |
| `created_at` | UTC terminado en `Z` | Acepta también `+00:00` |
| `renew` | Entrega la revisión vigente | Firma una revisión nueva cada vez y permite ampliar la vigencia |
| `activate` | El primer periodo empieza al aprobar | Sin cálculo de periodo |
| `.lic` | El mismo JWS de la API | Ya coincide |
| Original cifrado sin cambios, recibir no concede nada, código comercial oculto, reintentos compartidos con la API | Sí | Ya coincide |

**Planes y archivos del contrato (§11 y §13)**

| Punto | Contrato | Código actual |
| --- | --- | --- |
| Planes `basico`, `elemental` y `premium` | Sí | No existen |
| `license.schema.json` y `openapi.yaml` | Sí | No existen |
| Archivos de prueba | Licencias, casos negativos, fechas, estado temporal, pruebas de posesión y `.licreq`, con `adel_pos` | 5 licencias, 3 pruebas de posesión, 3 `.licreq` y 3 negativos, del protocolo heredado y con `producto_prueba` |
| Verificador Go | Aplica §5.6 y §10 y ejecuta todos los casos | Solo comprueba firmas. Los casos de estado están descritos pero no se ejecutan. |

### E2-0.5 Consultas al propietario

**Respuesta del propietario (2026-11-16): aprobadas las 7 propuestas**, es decir, las dos de la especificación y las propuestas V1.1 n.º 1 a 5. Los criterios de E2-0.6 se aplican sin objeción. Quedaron registradas en `DECISIONS.md`, secciones 8 y 9.

**Sobre la especificación de la etapa**

| # | Consulta | Propuesta |
| --- | --- | --- |
| 1 | **Dos reglas chocan.** La especificación dice que `001_esquema_inicial.sql` no se modifica, y también que el marcador de herencia debe dar cero resultados. Dos de las 20 marcas son comentarios dentro de ese archivo (líneas 110 y 127). | Quitar solo esas dos líneas de comentario cuando una migración nueva reemplace su regla. El esquema no cambia y `InitialSchemaTest` sigue pasando. Cambia el checksum del archivo, sin consecuencias porque no hay instalaciones. La alternativa es dejarlas y excluir ese archivo de la búsqueda de cierre. |
| 2 | **El esquema cambia antes que el código que lo usa.** La Fase 2 elimina la huella y `license_limits`, pero el contenido firmado los usa hasta la Fase 4 (que es donde la especificación resuelve esas marcas), y la Fase 1 necesita cambiar la restricción del entorno de las llaves. Con todo en una sola migración en la Fase 2 habría que adelantar parte de las fases 4 a 6 para que la suite pase. | Tres migraciones: `002` en la Fase 1 (entornos de firma), `003` en la Fase 2 (todo lo nuevo, el renombre a `server_id` y la emisión con el modelo nuevo) y `004` en la Fase 4 (retira la huella, `license_limits` y las dos fechas heredadas, cuando el contenido deja de firmarlas). Cada commit queda con la suite completa pasando. |

**Propuestas V1.1: ambigüedades del contrato**

Ninguna obliga a cambiar el contrato ahora. Si se aprueban, quedan como aclaraciones para una V1.1 y se anotan en `DECISIONS.md` en la Fase 9.

| # | Sección | Qué no queda definido | Propuesta |
| --- | --- | --- | --- |
| 1 | §2, §4 | `product_id` es fijo (`adel_pos`), pero el servidor es de varios productos y sus pruebas usan `producto_prueba`. | El esquema fija `product_id` en `adel_pos` y el servidor no firma otro producto. Las pruebas pasan a `adel_pos`; las de módulos agregan módulos sintéticos a ese producto. El caso «otro producto» lo arma el generador de archivos de prueba. |
| 2 | §4 | `licensee_name` es «nombre o razón social», y el cliente tiene los dos campos. | La razón social si está capturada; si no, el nombre comercial. Máximo 190 caracteres. |
| 3 | §8.7 | La tabla asigna 400 a `INVALID_REQUEST`. No dice qué HTTP llevan una ruta inexistente, otro método, otro tipo de contenido o un cuerpo mayor de 16 KiB. | Conservar el HTTP estándar (404, 405, 415, 413) con `code: INVALID_REQUEST`, y documentarlo en OpenAPI. AD-EL POS decide por `code`. La alternativa es responder siempre 400. |
| 4 | §5.1 | «Si la hora local no existe, se usa el siguiente instante válido» admite dos lecturas. Ejemplo en `America/Tijuana`: 2027-03-14 02:30 no existe. PHP devuelve 03:30 (10:30 UTC); la lectura literal es 03:00 (10:00 UTC). | La lectura literal: el primer instante después del salto, 03:00. Se calcula con las transiciones de la zona, sin depender de PHP. El ancla no cambia. |
| 5 | §8.6 | No dice qué responde `deactivate` si la activación ya terminó. La §8.4 espera que la computadora anterior reciba así su revisión de cierre. Hoy una activación revocada recibe `403 REVOKED`. | Responder `200` con la revisión de cierre que ya existe, sea `deactivated`, `transferred` o `revoked`, sin firmar otra. `REVOKED` queda solo para `activate`. |
| 6 | §13 | Dice que la etapa 2 publica los casos de renovación, cambio de plan, conversión de prueba y mantenimiento. La especificación los pasa a la etapa 3. | Seguir la especificación (**se aplica**, E2-0.6) y corregir esa frase en V1.1. |
| 7 | §8.7 | `INCOMPATIBLE_SCHEMA` no tiene cuándo ocurrir en la API en línea: ninguna petición lleva versión. Solo el sobre `.licreq` la lleva. | Queda definido y se usa al importar un `.licreq` con otra `schema_version` (**se aplica**, E2-0.6). |
| 8 | §8.7 | `request_id` «UUID o null» no dice cuándo es `null`. | El `request_id` del cliente si es un UUID válido; `null` en el desafío y cuando falta o no es válido (**se aplica**, E2-0.6). |
| 9 | §4, §11 | El ejemplo dice «Plan elemental» y la tabla de planes, «Elemental». | «Plan básico», «Plan elemental» y «Plan premium», como en el ejemplo de la §4 (**se aplica**, E2-0.6). |
| 10 | §4 | No dice qué `status_reason` lleva la liberación forzada del panel sin computadora de destino («Recuperar plaza por equipo averiado»). | `transferred`, igual que la transferencia forzada con destino: el propietario retiró la licencia de esa computadora (**se aplica**, E2-0.6). |
| 11 | §5.2 | «Su periodo inicial se puede editar en el panel» no está asignado a ninguna etapa. | `PENDIENTE etapa 3`, junto con la renovación (**se aplica**, E2-0.6). |
| 12 | §9.1 | No define `renew` para una activación terminada, ni `activate` de la misma instalación que ya está activa. | Igual que en línea: `renew` entrega la revisión de cierre, y `activate` de la misma instalación entrega su revisión vigente sin crear otra activación (**se aplica**, E2-0.6). |
| 13 | §2, §8.3, §9.1 | No fija el largo de `app_version` ni si los demás UUID admiten mayúsculas. | `app_version`: de 1 a 100 caracteres, sin caracteres de control, como hoy. `server_id` solo en minúsculas; los demás UUID se aceptan en cualquier caja, como hoy (**se aplica**, E2-0.6). |

Las consultas que necesitaban respuesta eran las dos de la especificación y las propuestas V1.1 n.º 1 a 5. Todas quedaron aprobadas.

### E2-0.6 Criterios que se aplican salvo indicación contraria

1. Las propuestas V1.1 n.º 6 a 13 se aplican como están escritas arriba.
2. **Validación antes de firmar** (Fase 4 y Fase 7). Un validador en código, sin dependencias nuevas en producción. Una biblioteca de JSON Schema solo en `require-dev` comprueba que el validador y `license.schema.json` dan el mismo resultado en todos los archivos de prueba y en las respuestas reales. Así se respeta la preferencia de la especificación por `require-dev`.
3. **Semillas públicas de prueba.** Se rechazan con `LICENSE_ENVIRONMENT=production`, como pide la especificación, y también con `APP_ENV=production`, que es la regla actual. Así `licensing.sicrat.com` tampoco puede firmar con ellas.
4. **Fechas con precisión completa.** La hora ancla se guarda con microsegundos: el vencimiento cae a la misma hora local exacta del inicio.
5. **Fechas de la licencia, no de la activación.** El primer periodo se fija en la primera activación de la licencia. Si se libera y se activa en otra computadora, conserva sus fechas.
6. **El servidor no rechaza por vencimiento.** Una suscripción o prueba vencida se puede activar: el servidor firma su fecha y AD-EL POS calcula el estado. El contrato no tiene un código de error para eso.
7. **Renovación y mantenimiento se deshabilitan en la Fase 2**, con su prueba de rechazo, porque dependen de las columnas que cambian. El panel las oculta en la Fase 8.
8. **Pruebas por fase.** PHPUnit completo y verificador Go en cada commit. Las pruebas del motor heredado se eliminan en la fase que retira su regla y las nuevas llegan en la fase que la implementa; el total baja y vuelve a subir, con cada cambio justificado. Los archivos de `contracts/v1/` siguen siendo los heredados hasta la Fase 7.
9. **Búsqueda de cierre del marcador de herencia.** Se hace fuera de `AVANCE.md`, que conserva el registro de las dos etapas.

### E2-0.7 Riesgos y observaciones

- **La Fase 2 es la más grande.** Cambia la emisión al modelo nuevo y arrastra los 8 archivos de `tests/` que emiten licencias: 7 de integración y `prepare-panel.php`.
- **Zonas horarias.** La lista y las reglas dependen de los datos de zonas de PHP: aquí son los de 2026.1 (419 zonas) y el VPS usa PHP 8.3.6. Los casos de prueba usan `America/Monterrey`, sin cambio de horario, y `America/Tijuana`, con las reglas vigentes de Estados Unidos.
- **Propósito `manifest` de las llaves.** Es heredado y el contrato deja los manifiestos fuera de V1 (§15). Se conserva sin uso.
- **`subscription_periods` y `maintenance_purchases`.** Quedan sin escrituras en esta etapa. Su rediseño es de la etapa 3.
- **YAML.** La prueba que compara `ApiKernel` con `openapi.yaml` necesita leer YAML: será otra dependencia de `require-dev`, que se justificará en `DECISIONS.md` en la Fase 7.

### E2-0.8 Comandos para reproducir

```sh
cd adelpos-license
git status --porcelain                                  # árbol limpio
git log --oneline -1
shasum -a 256 docs/CONTRATO_LICENCIAS_ADEL_POS.md       # a4c3bfd0…f554bb

# Variables TEST_* de «Comandos para reproducir la verificación» de la etapa 1
php vendor/bin/phpunit                                  # 164 pruebas, 21 384 aserciones
php contracts/v1/generate-fixtures.php --check
env GOTOOLCHAIN=local GOPROXY=off GOSUMDB=off go run contracts/v1/verify-vectors.go contracts/v1/fixtures/vectors.json
php bin/check-secrets.php

# Los 20 puntos heredados (más 4 menciones del marcador en la documentación)
git grep -n -o -E "HEREDADO: se reemplaza en etapa 2–4 según CONTRATO_LICENCIAS_ADEL_POS\.md \([^)]*\)"

# Rastros del protocolo heredado, sin documentación ni archivos generados
git grep -c -E "installation_id|fingerprint_(version|hash)|LIC-V1|LICREQ-V1|lic\+jws|license_limits" -- . ':!*.md' ':!contracts/v1/fixtures/*'
```

---

## Etapa 2 · Fase 1 — Entornos de firma (contrato §3)

Fecha: 2026-11-16. Estado: **cerrada**.

### E2-1.1 Qué cambió

| Punto de la especificación | Cómo quedó |
| --- | --- |
| 1. Configuración obligatoria `LICENSE_ENVIRONMENT` | `Config` la exige con valor `test` o `production`, sin valor por omisión. Es independiente de `APP_ENV`. `config/local.example.php` la trae como `test`, junto al dominio de pruebas, y `bin/configure.php` exige `--license-environment`. |
| 2. Cada llave es de un solo entorno | `SigningKeys` usa el entorno de licencias, ya no `APP_ENV`. El registro y la carpeta (`var/keys/<entorno>` por omisión) están separados. El servidor firma solo con la llave activa de su entorno. |
| 2. El arranque y `bin/preflight.php` fallan si la llave activa no corresponde | `App::boot()` se detiene si la llave activa de la base es de otro entorno. Por HTTP responde 503 sin explicar el motivo; en la terminal el mensaje nombra la llave y los dos entornos. `bin/preflight.php` muestra el entorno y revisa además la carpeta. |
| 2. Formato sugerido de `kid` | Sin `--kid`, `generate` asigna `adelpos-test-AAAAMM-n` o `adelpos-prod-AAAAMM-n`. Rechaza un `kid` con la etiqueta del otro entorno. |
| 3. Semillas públicas de prueba | Rechazadas con `LICENSE_ENVIRONMENT=production`, aunque se cambie el nombre en el archivo y en el registro. También con `APP_ENV=production` (criterio 3 de E2-0.6). |
| 4. `bin/signing-key.php` | Cada operación empieza con `Entorno de licencias: <entorno>`. La acción nueva `export` imprime las llaves públicas de licencias del entorno. |

**Migración nueva: `database/migrations/002_entornos_de_firma.sql`.** Cambia la restricción `chk_signing_environment` de `signing_keys` a `test` y `production`, y agrega la misma restricción a `signing_scopes` (`chk_scope_environment`). No crea tablas, así que `bin/grants.php` no cambia. Se detiene si la base tiene llaves de los entornos anteriores.

**Respaldos.** El archivo cifrado guarda `LICENSE_ENVIRONMENT` en su configuración y `license_environment` en su manifiesto. Una restauración conserva el entorno.

Salida real de la exportación, con una base sintética:

```json
{
    "environment": "test",
    "keys": [
        {
            "kid": "adelpos-test-202611-1",
            "environment": "test",
            "public_key": "Spf1kXd0rOukj-5SVljReAPOC4DCZ2TVHisvd5gMIAk"
        },
        {
            "kid": "adelpos-test-202611-2",
            "environment": "test",
            "public_key": "RFWeYgwWKDQBNTnBUuvDzYHxmhGPlJjsbUUDBaaKGLA"
        }
    ]
}
```

Archivos de código modificados: `src/Config.php`, `src/App.php`, `src/Infrastructure/SigningKeys.php`, `src/Infrastructure/Backup.php`, `bin/signing-key.php`, `bin/preflight.php`, `bin/configure.php` y `config/local.example.php`.

### E2-1.2 Decisiones técnicas

Están en `DECISIONS.md`, sección 10. Tres van más allá de la letra de la especificación y el propietario puede revertirlas:

1. **`LICENSE_ENVIRONMENT=production` solo se acepta con `APP_ENV=production`.** La especificación dice que las dos son independientes, y lo son en el caso que describe: `APP_ENV=production` con `LICENSE_ENVIRONMENT=test`. Lo que se impide es lo contrario: firmar licencias de producción desde un servidor en modo de desarrollo.
2. **Una base de datos pertenece a un solo entorno.** No se puede cambiar `LICENSE_ENVIRONMENT` en una instalación que ya tiene una llave activa: el servidor deja de arrancar. Pasar de pruebas a producción es instalar otro servidor, con otra base y otras llaves.
3. **`SIGNING_KEY_DIR` sigue siendo la carpeta exacta.** No se le agrega el entorno, porque los respaldos y la restauración usan esa ruta tal cual. La guía de despliegue pasa a usar `shared/keys/test`. La separación se comprueba con el registro: una carpeta no puede contener llaves registradas en otro entorno.

### E2-1.3 Pruebas

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Cierre de la Fase 0 | 164 | 21 384 | OK |
| **Cierre de la Fase 1** | **176** | **21 578** | **OK**: unitarias 79/20 604, integración 97/974, sin omisiones ni advertencias |

**Cambios en el número de pruebas (+12):**

| Cambio | Pruebas | Detalle |
| --- | --- | --- |
| Nuevas | +7 | `SigningEnvironmentsTest` (archivo nuevo) |
| Nuevas | +4 | `ProductionConfigTest`: entorno obligatorio y sin valor por omisión; independencia de `APP_ENV`; producción solo con `APP_ENV=production`; ejemplo y configurador |
| Nueva | +1 | `InitialSchemaTest::testSigningKeysBelongOnlyToTheTestOrProductionLicenseEnvironment` |
| Nueva | +1 | `HttpApiTest::testServerAnswersUnavailableWhenItsActiveKeyBelongsToAnotherLicenseEnvironment` |
| Movida | −1 | `ActivationsTest::testProductionRejectsPublicFixtureKeyEvenWhenRelabeled` pasa a `SigningEnvironmentsTest::testPublicFixtureSeedsAreRejectedForProductionLicensesAndOnProductionServers`, ampliada de un caso a seis |

**Ajustadas, sin cambiar lo que prueban:**
- `InitialSchemaTest`: la equivalencia compara `001_esquema_inicial.sql` sola, y la base vacía se comprueba con todas las migraciones.
- `ProductionConfigTest::testProductionRequiresRealApplicationKeys` y `RulesTest::testDevelopmentHttpCannotBeUsedOnPublicOrigin` indican el entorno de licencias, para seguir fallando por su motivo original. La primera ahora comprueba además el mensaje.
- `BackupTest`: comprueba que el respaldo conserva el entorno de licencias.
- `MySqlFixture`: usa `LICENSE_ENVIRONMENT=test` y limpia las carpetas de llaves de otros entornos.

**Las pruebas que pedía la fase:**

| Prueba pedida | Dónde |
| --- | --- |
| No se puede firmar con una llave de otro entorno | `SigningEnvironmentsTest::testServerSignsOnlyWithTheActiveKeyOfItsLicenseEnvironment`: sin llave propia no firma; el registro no admite cruzar entornos; cambiar la etiqueta en el registro o copiar el archivo a la otra carpeta tampoco sirve |
| `preflight` detecta cuando no coinciden | `SigningEnvironmentsTest::testPreflightDetectsLicenseEnvironmentMismatchAndSharedKeyFolders`, con el comando real. El arranque: `testServerDoesNotBootWhenItsActiveKeyBelongsToAnotherLicenseEnvironment` y, por HTTP, `HttpApiTest` |
| Producción rechaza las semillas de prueba | `SigningEnvironmentsTest::testPublicFixtureSeedsAreRejectedForProductionLicensesAndOnProductionServers`, con las cuatro semillas |
| La exportación no incluye ningún secreto | `SigningEnvironmentsTest::testPublicKeyExportContainsOnlyPublicLicenseKeysOfTheEnvironment`: busca en la salida la llave secreta, la semilla y la referencia de cada archivo privado |

**Comprobación de las pruebas.** Se quitó cada regla por separado, 14 veces, y en las 14 falló alguna prueba: la comprobación del arranque; cada una de las dos condiciones de las semillas; la revisión de la carpeta al generar y en `preflight`; la etiqueta del `kid`; los tres filtros de la exportación; el uso del entorno de licencias en lugar de `APP_ENV`; las dos reglas de `Config`; la restricción de la migración, y el entorno en el respaldo. El código se restauró idéntico después de cada una.

**Otras comprobaciones:**
- Verificador Go: «OK: 5 JWS, 3 proofs, 3 offline requests, 3 negative JWS». Los archivos de `contracts/v1/` siguen siendo los heredados hasta la Fase 7.
- `generate-fixtures.php --check`: OK.
- `bin/check-secrets.php`: sin hallazgos.
- Playwright: panel y dispositivos de confianza OK. No lo pedía la fase; se corrió porque cambió el arranque.
- Residuos: 0 bases y 0 usuarios de prueba; ninguna carpeta ni registro temporal.

**Registro de Playwright (observación de E2-0.1, adelantada de la Fase 8).** `tests/run-panel-tests.php` borra ahora el registro del servidor local cuando las pruebas pasan, y lo conserva solo si fallan. Se eliminaron los dos registros que quedaban de la etapa 1 y el de esta corrida.

### E2-1.4 Documentación

Actualizados solo en lo que cambia esta fase: `README.md` (configuración y llaves de firma), `OPERATIONS.md` (tabla de configuración, llaves y revisión previa), `SECURITY.md` (validación y entornos de firma), `SCHEMA.md` (migraciones y entornos de las llaves), `ARCHITECTURE.md` (firma), `TEST_PLAN.md` (pruebas nuevas) y `DEPLOY_UBUNTU_24_04.md` (el dominio de pruebas usa `--license-environment=test`, la carpeta `shared/keys/test` y la exportación de llaves). `DECISIONS.md` tiene las secciones 8 a 10, nuevas.

### E2-1.5 Pendientes que deja la fase

- **Fase 4:** el campo `environment` todavía no está en el contenido firmado. Al agregarlo, la firma debe rechazar un contenido cuyo entorno no sea el de la llave.
- **Fase 7:** los nombres de las semillas públicas de prueba cambian con los archivos nuevos; hay que actualizar la lista de `SigningKeys` y agregar al verificador Go la confianza por entorno.
- **Etapa 5:** la guía de despliegue solo se ajustó en la configuración y las llaves.

---

## Etapa 2 · Fase 2 — Modelo de datos

Fecha: 2026-11-16. Estado: **cerrada**.

### E2-2.1 Migración `003_contrato_v1.sql`

| Punto de la especificación | Cómo quedó |
| --- | --- |
| 1. Clientes | `customers.time_zone`, con `America/Monterrey` por omisión. `CatalogService` la valida contra la lista de zonas de PHP. |
| 2. Planes | Tabla `plans` con `basico` (1, 0, 0), `elemental` (3, 3, 3) y `premium` (5, 10, 5), llamados «Plan básico», «Plan elemental» y «Plan premium». Sin editor: la cuenta de aplicación solo la lee. |
| 3. Licencias | `license_type` con `trial` (lo limita `chk_license_terms`); `billing_period`, `trial_duration` y `updates_months`, cada uno solo en su tipo; copia del plan (`plan_id`, `plan_name`, `plan_custom`); cupos `cash_registers`, `order_takers` y `kitchen_displays` de 0 a 999; periodo vigente (`period_starts_at`, `expires_at`, `anchor_day`, `anchor_local_time`, `updates_until`); y `grace_days` de 5 en suscripción y 0 en prueba y perpetua. Todo con restricciones `CHECK`. |
| 4. Activaciones | La identidad se llama `server_id`, también en `activation_challenges` y `license_requests`. Columna `app_version`. El estado admite `transferred`. |
| 5. Revisiones | `status_reason` (`transferred`, `deactivated` o `revoked`, solo en revisiones `revoked`) y `environment`, que es llave foránea compuesta a la llave que firmó. |
| 6. Módulos | `license_features` y la selección de módulos se conservan sin cambios. |
| 7. Permisos y documentación | `bin/grants.php`: `plans` de solo lectura y `app_version` entre las columnas actualizables de `activations`. `SCHEMA.md` actualizado. La prueba de permisos cubre las 35 tablas. |

**Lo que no hace todavía, según la decisión 2 del propietario:** la huella (`fingerprint_version`, `fingerprint_hash`), la tabla `license_limits` y las fechas `maintenance_until` y `entitled_release_until` siguen en el esquema hasta la migración `004` de la Fase 4, porque el contenido firmado todavía las usa. `entitled_release_until` pasó a admitir `NULL`, y las dos fechas quedan vacías.

**`001_esquema_inicial.sql`:** se quitó la línea de comentario de herencia de la tolerancia (decisión 1 del propietario). El esquema que produce es el mismo y la prueba de equivalencia sigue pasando.

### E2-2.2 Código

- **Emisión con el modelo del contrato** (`LicenseService::issue`). Recibe el tipo y su condición propia, el plan y, si se quiere, los tres cupos.
  - Sin cupos, la licencia toma los del plan. Con algún número distinto queda personalizada (`plan_custom`), y conserva el plan del que partió.
  - **No fija fechas.** El primer periodo se calcula al activar: el motor es de la Fase 3 y su conexión, de las fases 4 a 6. Hasta entonces una licencia activada firma `expires_at` vacío.
  - Rechaza un dato de otro tipo de licencia en lugar de ignorarlo, por ejemplo un periodo de cobro en una perpetua.
- **Renovación y mantenimiento deshabilitados.** `LicenseService::change` rechaza `renew` y `maintenance` con «…estará disponible próximamente», antes de registrar ninguna operación. `OfflineService` rechaza igual la ampliación de vigencia al aprobar una solicitud. El código anterior se eliminó (`renewTerms`, `recordOfflineRenewal`, la compra de mantenimiento). Quedan dos marcas `PENDIENTE etapa 3`.
- **Zona horaria del cliente** (`CatalogService::saveCustomer`, `Domain\TimeZones`).
- **Dominio:** `Domain\LicenseTerms` reúne tipos, periodos, duraciones, meses de actualizaciones, cupos y tolerancia.
- **Renombre `server_id`** en `ActivationService`, `OfflineService`, `RevisionPublisher`, `DocumentService` y `ReadRepository`. La API y los `.licreq` siguen recibiendo `installation_id` hasta las fases 5 y 6.
- **Revisiones:** cada una guarda el entorno de la llave que la firmó.

### E2-2.3 Panel: ajustes que la emisión nueva hace necesarios

Adelantados de la Fase 8, y solo estos (decisión técnica 3 de la fase, en `DECISIONS.md`):

| Pantalla | Cambio |
| --- | --- |
| Emitir licencia | Tipo (perpetua, suscripción o prueba), su condición y el plan. Ya no pide fechas. |
| Detalle de licencia | El formulario de renovación o mantenimiento se sustituye por «Disponible próximamente». Muestra «Empieza al activar» mientras no hay fechas y la tolerancia real. |
| Listados, resumen, solicitud sin internet, constancia PDF y verificación pública | Reconocen el tipo «Prueba». Una suscripción o prueba sin activar ya no aparece como «Sin vencimiento». |

**Sigue en la Fase 8:** cambiar los cupos desde el formulario con su aviso de licencia personalizada, el selector de zona horaria del cliente, el detalle con plan, cupos y motivo de las revisiones, y el contenido de las constancias.

### E2-2.4 Puntos heredados

Quedan **14** de las 20 marcas. Esta fase resolvió 6:

| Marca | Ubicación |
| --- | --- |
| Tolerancia de 15 días | `001_esquema_inicial.sql` (comentario retirado), `LicenseService`, `templates/license-form.php` (2) y `templates/license-detail.php` |
| Una instalación por licencia, en el formulario | `templates/license-form.php` |

Las cuatro marcas de plantillas estaban clasificadas en la Fase 8 (E2-0.2) y se resolvieron aquí por los ajustes del panel. De las plantillas queda una, «Instalaciones: 1 autorizada», en el detalle de licencia.

### E2-2.5 Pruebas

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Cierre de la Fase 1 | 176 | 21 578 | OK |
| **Cierre de la Fase 2** | **186** | **21 918** | **OK**: unitarias 82/20 660, integración 104/1 258, sin omisiones ni advertencias |

**Cambios en el número de pruebas (+10):**

| Cambio | Pruebas | Detalle |
| --- | --- | --- |
| Nuevas | +4 | `ContractDataModelTest` (archivo nuevo): reglas de la base con escrituras directas |
| Nuevas | +4 | `AdministrationTest`: los tres tipos con sus condiciones y los cupos de su plan (11 casos); licencia personalizada; 22 entradas inválidas de emisión; zona horaria del cliente |
| Nuevas | +3 | `RulesTest`: enteros del formulario dentro de su rango, condiciones de licencia del contrato y zonas horarias válidas. No necesitan MySQL |
| Sustituidas | −2, +1 | `AdministrationTest`: las pruebas de renovación y de compra de mantenimiento se sustituyen por `testRenewalAndMaintenanceAreRejectedUntilTheirStage` |

**Sustituidas una por una, porque probaban reglas que ya no existen:**

| Antes | Ahora |
| --- | --- |
| `AdministrationTest::testPerpetualDoesNotIncludeMaintenanceAndKeyIsNeverArchived` | `testPerpetualIsIssuedWithoutDatesAndKeyIsNeverArchived` |
| `AdministrationTest::testTwoProcessesRenewingSameRequestCommitOnlyOnce` | `testTwoProcessesSendingTheSameChangeCommitOnlyOnce`: la misma concurrencia, con un cambio de módulos |
| `ActivationsTest::testExpiredSubscriptionRefreshDoesNotExtendDatesOrFreeSlot` | `testSubscriptionRefreshedLaterKeepsItsRevisionAndSlotAndRenewalIsNotAvailableYet`. La parte de fechas vuelve en la Fase 5, cuando el periodo se calcule al activar. |
| `ActivationsTest::testMissingSigningFileRollsBackActivationAndCommercialRenewal` | `testMissingSigningFileRollsBackActivationAndCommercialChange`: la misma reversión, con un cambio de módulos |
| `OfflineTest::testRenewExtendsOnlyExplicitDatesAndKeepsIdentity` | `testRenewDeliversCurrentRightsAndRecordingARenewalIsNotAvailableYet` |

**Ajustadas:** las entradas de emisión de los 8 archivos que emiten licencias (`MySqlFixture::terms`), `InitialSchemaTest` (tres migraciones, catálogo de planes y 35 tablas) y `ActivationsTest::testAdministrativeRightsAndRevocationPublishAtomically` (usa dos cambios de módulos en lugar de una compra de mantenimiento).

**Las pruebas que pedía la fase:**

| Prueba pedida | Dónde |
| --- | --- |
| La migración se aplica sobre una base vacía y, repetida, no hace nada | `InitialSchemaTest::testEmptyDatabaseGetsOnlyAdelPosWithoutModulesAndRepeatingDoesNothing` |
| Periodo de cobro en una perpetua; meses de actualización en una suscripción; tolerancia que no corresponde al tipo | `ContractDataModelTest::testTermsMustMatchTheLicenseType` |
| Un cupo negativo o mayor que 999 | `ContractDataModelTest::testCountsStayBetweenZeroAndNineHundredNinetyNineAndThePlanMustExist` |
| La prueba de permisos pasa | `InitialSchemaTest::testRuntimeGrantsCoverExactlyTheSchemaTables`, y `ContractDataModelTest` comprueba los permisos nuevos |

**Comprobación de las pruebas.** Se quitó o debilitó cada regla por separado, 38 veces, y en las 38 falló alguna prueba: 24 de la migración (condiciones por tipo, cupos, plan, periodo, motivo y entorno de las revisiones, estados, zona horaria y catálogo inicial), 3 de los permisos y 11 del código (emisión, rechazo de renovación y mantenimiento, zona horaria, tolerancia y entorno de la revisión). El código se restauró idéntico después de cada una.

La primera pasada detectó 37. La que faltaba no era un hueco de las pruebas sino una regla redundante: `chk_license_type` repetía lo que `chk_license_terms` ya exige. Se quitó de la migración en lugar de conservar una regla que ninguna prueba puede distinguir.

**Otras comprobaciones:**
- Verificador Go y `generate-fixtures.php --check`: OK, con los archivos heredados.
- `bin/check-secrets.php`: sin hallazgos.
- Playwright: panel y dispositivos de confianza OK, con los dos scripts adaptados al formulario nuevo y al rechazo de renovación y mantenimiento. Se revisaron las capturas del formulario de emisión y del detalle de licencia.
- Residuos: 0 bases y 0 usuarios de prueba; ningún archivo temporal.

### E2-2.6 Estado intermedio y pendientes

- **Fechas.** Entre esta fase y la 5, una licencia activada no tiene periodo: el contenido firmado lleva `expires_at` vacío también en suscripciones y pruebas. Es un estado de desarrollo, sin despliegue.
- **Contenido firmado.** Sigue siendo el heredado, con huella y `limits` anteriores, hasta la Fase 4.
- **`app_version`.** La columna existe; se empieza a guardar con la API nueva (Fase 5).
- **Pruebas con `adel_pos`.** Las nuevas ya lo usan; las demás cambian en la Fase 4 (decisión 3 del propietario).
- **`PENDIENTE etapa 3`:** renovación con fecha de pago, conversión de prueba a pago, compra de mantenimiento, editor de planes y edición del periodo inicial de una licencia sin activar.

---

## Etapa 2 · Fase 3 — Motor de fechas (contrato §5.1, §5.2, §5.4 y §5.5)

Fecha: 2026-11-16. Estado: **cerrada**.

### E2-3.1 El componente

`src/Domain/CalendarPeriod.php`, puro: no usa la base de datos ni la hora del sistema.

| Punto de la especificación | Cómo quedó |
| --- | --- |
| 1. `addMonths(inicio, meses, zona, día_ancla, hora_ancla)` | Suma meses al mes local del inicio y devuelve el instante UTC del día y la hora ancla. Si el día no existe en ese mes, usa el último. |
| 1. Hora inexistente | El primer instante después del salto (decisión 6 del propietario). En Tijuana, el 14 de marzo de 2027 a las 02:30 da las 10:00:00Z, que son las 03:00 locales. |
| 1. Hora repetida | El primero de los dos instantes. En Tijuana, el 7 de noviembre de 2027 a las 01:30 da las 08:30Z, no las 09:30Z. |
| 2. `addDays(inicio, días, zona)` | Días de calendario a la misma hora local. |
| 3. Primer periodo | `firstPeriod(condiciones, inicio, zona)` devuelve inicio, vencimiento, fin de actualizaciones, día ancla y hora ancla. Suscripción: 1, 3, 6 o 12 meses. Prueba: 15 días, 1 mes o 3 meses. Perpetua: sin vencimiento, con actualizaciones por 0, 6 o 12 meses. |
| 4. Licencia sin activar | Ya estaba desde la Fase 2: no tiene fechas y el panel muestra «Empieza al activar». |
| 5. Formato de los instantes | `CalendarPeriod::utc` escribe seis decimales y termina en `Z`; `CalendarPeriod::sql` da el valor para las columnas `DATETIME(6)`. |

**Reloj inyectable.** El motor no tiene reloj propio: recibe el instante de inicio. Quien lo llame al activar se lo dará desde el reloj de la aplicación, que es el que las pruebas sustituyen.

**Todavía no está conectado.** Nada lo llama al activar: eso es de las fases 4 a 6. El estado intermedio de E2-2.6 sigue igual.

`Domain\LicenseTerms` recibió los meses de cada periodo de cobro y la duración de cada prueba.

### E2-3.2 Casos exactos

Todos los resultados esperados se calcularon a mano con las reglas del contrato, antes de ejecutar el motor. Coincidieron en la primera ejecución.

| Caso pedido | Resultado |
| --- | --- |
| 31 de enero más 1, 2 y 3 meses | 28 de febrero, 31 de marzo y 30 de abril. Encadenando un mes cada vez con el ancla guardada: 28 feb → 31 mar → 30 abr → 31 may. |
| Año bisiesto y no bisiesto | 31 de enero más 1 mes: 29 de febrero en 2028 y 28 de febrero en 2027. También 2000 (bisiesto) y 2100 (no bisiesto). |
| 29 de febrero más 12 meses | 28 de febrero de 2029. Año tras año sigue en 28 hasta 2032, que vuelve al 29. |
| 15 días, 1 mes y 3 meses | Desde el 16 nov 2026 06:30Z: 1 dic, 16 dic y 16 feb 2027, a las 06:30Z. |
| Las cuatro duraciones de suscripción | 16 dic 2026, 16 feb 2027, 16 may 2027 y 16 nov 2027, a las 06:30Z. La mensual es el ejemplo de la sección 4 del contrato. |
| Perpetua con 0, 6 y 12 meses | Sin vencimiento. Actualizaciones hasta el inicio mismo, el 16 may 2027 y el 16 nov 2027. |
| Hora inexistente en `America/Tijuana` | 02:00, 02:30 y 02:59:59.999999 dan las 10:00:00.000000Z. 01:59:59.999999 y 03:00 existen y se conservan. El mes siguiente vuelve a las 02:30. |
| Hora repetida en `America/Tijuana` | 01:00, 01:30 y 01:59:59.999999 dan el primer instante. 00:59:59.999999 y 02:00 ocurren una vez. |
| `America/Monterrey` cerca de la medianoche UTC | Las 03:30Z del 1 de marzo son 28 de febrero en Monterrey: más 1 mes da el 28 de marzo (29 mar 03:30Z), no el 1 de abril. |

Otros casos: cambio de año (31 dic → 31 ene → 28 feb), microsegundos conservados, la hora local que se mantiene a través de un cambio de horario (la hora UTC cambia), y 15 días que caen en una hora inexistente o repetida.

**Una activación dentro de una hora repetida.** Si el servidor confirma la activación en la segunda vuelta de las 01:30, una perpetua con 0 meses termina sus actualizaciones en ese mismo instante. Recalcular la hora local daría el primer instante, una hora antes de la activación, y la base lo rechazaría.

### E2-3.3 Pruebas

| Momento | Pruebas | Aserciones | Resultado |
| --- | --- | --- | --- |
| Cierre de la Fase 2 | 186 | 21 918 | OK |
| **Cierre de la Fase 3** | **258** | **26 242** | **OK**: unitarias 153/24 941, integración 105/1 301, sin omisiones ni advertencias |

**Cambios en el número de pruebas (+72):**

| Cambio | Pruebas | Detalle |
| --- | --- | --- |
| Nuevas | +71 | `tests/Unit/CalendarPeriodTest.php`: 8 pruebas con 71 casos. PHPUnit cuenta cada caso: 42 de meses, 11 de días, 12 de primer periodo y 6 pruebas sin tabla de casos. No necesitan MySQL y tardan medio segundo. |
| Nueva | +1 | `ContractDataModelTest::testTheFirstPeriodOfTheDateEngineFitsTheDatabaseRulesForEveryLicenseType`: 40 primeros periodos calculados por el motor se guardan sin que ninguna restricción los rechace, y se leen idénticos al microsegundo. |

Además de los casos exactos, `CalendarPeriodTest` tiene dos pruebas generales:

- **Contra una definición independiente.** Recorre cada hora local alrededor de los cambios de horario de 2027 en cinco zonas, incluidos un cambio a medianoche (`America/Santiago`) y uno de 30 minutos (`Australia/Lord_Howe`). Compara el motor con la regla escrita de otra forma: el primer instante cuya hora local no es anterior a la buscada. Esa definición no usa las tablas de transiciones.
- **Propiedades.** 900 inicios al azar con semilla fija, en tres zonas: el resultado siempre es posterior al inicio, cae en el mes esperado y en el día ancla o el último del mes, y conserva la hora local salvo dentro de una hora inexistente.

**Comprobación de las pruebas.** Se quitó o debilitó cada regla por separado, 26 veces, y en las 26 falló alguna prueba: el recorte al último día del mes, el mes y el día locales, la hora repetida, la hora inexistente (tres variantes, incluida la forma en que PHP la resuelve por su cuenta), los microsegundos, los días de calendario, la perpetua con 0 meses, el fin de las actualizaciones, el paso a UTC, el formato, las validaciones y las cinco duraciones. El código se restauró idéntico después de cada una.

**Otras comprobaciones:**
- Verificador Go y `generate-fixtures.php --check`: OK, con los archivos heredados.
- `bin/check-secrets.php`: sin hallazgos.
- Playwright: no se ejecutó, porque la fase no toca el panel ni el arranque.
- Residuos: 0 bases y 0 usuarios de prueba; ningún archivo temporal.

### E2-3.4 Decisiones y límites

Están en `DECISIONS.md`, sección 10, Fase 3. Dos conviene tenerlas presentes:

1. **Datos de zonas horarias.** Los resultados dependen de los datos de zonas de PHP: aquí, los de 2026.1. Los casos exactos usan solo `America/Monterrey` y `America/Tijuana`, cuyas reglas son estables. Si México o Estados Unidos cambian sus reglas, cambian los resultados futuros; las fechas ya firmadas no se recalculan.
2. **Límite conocido.** El mes de partida se toma de la fecha local del instante de partida. Solo importaría si un cambio de horario eliminara la última hora del último día de un mes y el ancla cayera ahí. Ninguna zona de México o de Estados Unidos cambia a medianoche. Queda anotado para la etapa 3, que encadena periodos al renovar.

### E2-3.5 Pendientes que deja la fase

- **Fases 4 a 6:** llamar a `firstPeriod` en la primera activación en línea y al aprobar una solicitud sin internet, y guardar el periodo en la licencia.
- **Fase 7:** publicar estos casos como archivos de prueba del contrato, con entrada y resultado esperado.
- **Fase 8:** mostrar las fechas en la zona horaria del cliente; el panel las muestra todavía en `America/Monterrey`.
- **Etapa 3:** renovación (sección 5.3 del contrato), que usa `addMonths` con el ancla guardada.

---

## Etapa 2 · Repaso de formato — código legible (regla del propietario)

**Regla (2026-11-16):** el código no se ofusca ni se minifica. Se escribe con saltos de línea e indentación con **tabuladores**, para que se entienda al leerlo. Aplica a todo el código propio y a todo lo que se escriba en adelante.

Este repaso no cambia el comportamiento: solo cambia espacios, saltos de línea y la forma de escribir algunas plantillas.

### E2-F.1 Qué se hizo

| Archivos | Cómo | Cómo se comprobó que nada cambió |
| --- | --- | --- |
| 101 archivos PHP (`src`, `bin`, `tests`, `config`, `public`, `contracts/v1`), `app.js`, `app.css` y las pruebas `.cjs` | Formateador Prettier 3.10.1 con `@prettier/plugin-php` 0.26.0: tabuladores, 120 columnas, una sentencia por línea. Configuración en `.prettierrc.json`. | El árbol sintáctico de cada archivo PHP es idéntico antes y después (comparado con `nikic/php-parser`), comentarios incluidos. |
| 107 consultas SQL largas dentro del código | Se partieron por cláusula (`SELECT`, `FROM`, `WHERE`…), una por línea. | El texto de cada consulta es igual salvo espacios en blanco. |
| 11 mensajes largos | Se partieron en cadenas concatenadas. | La salida real de los comandos es idéntica. |
| 30 plantillas del panel (`templates/`) | Indentación del HTML con tabuladores, un atributo por línea en las etiquetas largas y espacios normales en el PHP (`$a === 'b' ? 'c' : 'd'`). Las líneas que juntaban varias sentencias o listas se reescribieron: los datos van en variables al inicio de la plantilla y cada etiqueta PHP lleva una sola sentencia. | Los tokens PHP de cada plantilla son idénticos antes y después del espaciado. Las 258 pruebas y las pruebas del panel con Playwright pasan, y se revisaron las capturas de pantalla. |
| Hoja de estilos de las constancias PDF (`templates/certificate-pdf.php`) | Una declaración CSS por línea. | Las pruebas de constancias comparan el PDF generado. |
| Migraciones `002` y `003` | `003` pasa a tabuladores y a una condición por línea en cada `CHECK`. `002` ya cumplía. | El SQL es igual salvo espacios en blanco, y `InitialSchemaTest` compara el esquema resultante. |

### E2-F.2 Lo que queda fuera

- **`database/migrations/001_esquema_inicial.sql` no se tocó.** La especificación de la etapa 2 dice que no se modifica, y la única excepción aprobada son sus comentarios de herencia. Tiene líneas densas (hasta 238 columnas). **Consulta al propietario:** si lo autoriza, se puede reformatear igual que `003`; no hay instalaciones, así que el cambio de checksum no afecta a nadie.
- **`contracts/v1/verify-vectors.go`:** la Fase 7 lo sustituye por el verificador nuevo, que se escribe ya con `gofmt` y líneas cortas.
- **Archivos de terceros** (`vendor/`, `node_modules/`, Bootstrap en `public/assets/vendor/`), archivos generados (`contracts/v1/fixtures/`) y documentos Markdown.

### E2-F.3 Cómo se mantiene

- `npm run format` aplica el formato y `npm run format:check` lo comprueba.
- **Prueba nueva `tests/Unit/CodeStyleTest.php`** (3 pruebas): ninguna línea indentada con espacios, ninguna termina con espacios, ninguna pasa de 140 columnas; en las plantillas, cada etiqueta PHP de una línea lleva una sola sentencia; y el formateador no encuentra diferencias. Las tres fallan si se quita la regla (comprobado con un cambio temporal).
- Prettier y su complemento de PHP son dependencias de desarrollo de npm. No van en el paquete de despliegue.

### E2-F.4 Resultado

- PHPUnit: **261 pruebas, 26 248 aserciones, todas OK** (258 anteriores + 3 de estilo).
- Verificador Go y `generate-fixtures.php --check`: OK.
- Playwright (`php tests/run-panel-tests.php all`): OK, datos sintéticos eliminados.

---

## Etapa 2 · Fase 4 — Contenido y firma de la licencia (contrato §4)

Desde esta fase, todo lo que el servidor firma tiene el contenido exacto del contrato. La API y los archivos sin internet todavía **reciben** el protocolo heredado (fases 5 y 6).

### E2-4.1 Qué cambió

| Tema | Antes | Ahora |
| --- | --- | --- |
| Encabezado del JWS | `typ: lic+jws` | `{"alg":"EdDSA","kid":"<kid>","typ":"adelpos-lic+jws"}`, exacto |
| Contenido | 18 campos heredados: `installation_id`, huella, `maintenance_until`, `entitled_release_until`, límites anteriores | Los 21 campos de la sección 4, en el orden del contrato (`Domain\LicenseContent::FIELDS`) |
| `environment` | No existía | El entorno configurado, que además debe coincidir con el de la llave que firma |
| `licensee_name` | No existía | Razón social del cliente; si no está capturada, el nombre comercial |
| `plan` y `limits` | Límites heredados | Copia del plan de la licencia (`plan_id`, `name`, `custom`) y los tres cupos |
| `features` | Todos los módulos, con `true` o `false` | Solo los habilitados, como `clave → true`; siempre un objeto JSON (`{}` si no hay) |
| `license_status` y `status_reason` | `active` o `revoked`, sin motivo | `active` solo si la licencia y la activación están vigentes. Si no, `revoked` con su motivo: `deactivated`, `transferred` o `revoked` |
| Fechas | Vacías hasta esta fase | El primer periodo se calcula al activar (en línea) o al aprobar (sin internet), con el motor de la Fase 3 y en la zona horaria del cliente |
| Validación antes de firmar | No existía | `LicenseContent::assertValid()`: si el contenido no cumple, no se firma y la transacción se revierte |
| Producto | Cualquiera del catálogo | Solo `adel_pos`: la emisión rechaza otro producto y el validador impide firmarlo |

**Archivos nuevos:** `src/Domain/LicenseContent.php`, `src/Application/LicenseActivator.php`, `database/migrations/004_retiro_de_lo_heredado.sql` y `tests/Unit/LicenseContentTest.php`.

### E2-4.2 Migración `004_retiro_de_lo_heredado.sql`

- Elimina `activations.fingerprint_version` y `fingerprint_hash`.
- Elimina la tabla `license_limits`. El esquema queda en 33 tablas, más `schema_migrations`.
- Elimina `licenses.maintenance_until` y `entitled_release_until`. Las sustituye `updates_until`, que ya existía.
- `chk_revision_reason`: el motivo es obligatorio en las revisiones `revoked` y queda vacío en las `active`.
- De `001_esquema_inicial.sql` se quitó solo la línea del comentario de herencia de `license_limits` (decisión 1 del propietario). `InitialSchemaTest` sigue comparando el esquema.
- `bin/grants.php` ya no concede permisos sobre `license_limits`.

### E2-4.3 Estados de una activación y motivo de cierre

| Qué ocurre | Estado de la activación | `status_reason` firmado |
| --- | --- | --- |
| La computadora libera la licencia, en línea o sin internet | `deactivated` | `deactivated` |
| El propietario la transfiere a otra computadora desde el panel | `transferred` | `transferred` |
| El propietario la retira sin destino («Recuperar plaza por equipo averiado») | `transferred` | `transferred` |
| El propietario revoca la licencia | `revoked` | `revoked` |

El panel ya muestra «Transferida» en el detalle de la licencia.

### E2-4.4 Marcas de herencia

Quedan **7 de 20**. Se resolvieron 7 en esta fase:

| Archivo | Regla | Cómo quedó |
| --- | --- | --- |
| `RevisionPublisher` (2) | Huella y lista de límites en el contenido | Contenido del contrato |
| `LicenseService` | Fila de `license_limits` al emitir | Eliminada con la tabla |
| `001_esquema_inicial.sql` | Comentario de `license_limits` | Línea quitada; la migración `004` elimina la tabla |
| `DocumentService` | Lista de límites en las constancias | Plan y cupos |
| `ActivationService`, `OfflineService` | Una instalación activa por licencia | Es la regla del contrato (sección 1): una sola computadora principal. La respuesta cuando vuelve a activar la misma computadora cambia en las fases 5 y 6 |

Las 7 que quedan: `Protocol` (Fase 5), `OfflineRequest` (Fase 6), `contracts/v1/generate-fixtures.php` ×4 (Fase 7) y `templates/license-detail.php` (Fase 8).

### E2-4.5 Pruebas

**Resultado:** PHPUnit **340 pruebas, 26 412 aserciones, todas OK**. Verificador Go y `generate-fixtures.php --check` OK (archivos heredados). Playwright OK.

| Lo que pide la especificación | Prueba |
| --- | --- |
| El contenido de cada tipo coincide campo por campo y en orden | `ActivationsTest::testPerpetualContentMatchesTheContractExactlyAndRefreshReusesSignedBytes` y `testSubscriptionTrialAndCustomContentMatchTheContractExactly`: perpetua, suscripción, prueba de 15 días y personalizada con razón social, sin módulos y en `America/Tijuana` (cruza el fin del horario de verano y un mes sin día 31) |
| Revocación, desactivación y transferencia forzada firman `revoked` con su motivo | `ActivationsTest` (desactivación y revocación), `OfflineTest` (desactivación sin internet, transferencia forzada y liberación forzada) y `offline-panel.cjs` |
| Las revisiones aumentan de forma global entre activaciones | `ActivationsTest::testDeactivationReleasesSlotAndOldIdentityKeepsTerminalRevision`: 1, 2 (cierre) y 3 en otra computadora, días después y con las mismas fechas |
| Un contenido inválido no se firma y no deja cambios | `ActivationsTest::testInvalidContentIsNotSignedAndLeavesNoChanges`: ni activación, ni revisión, ni periodo, ni desafío consumido; tampoco en un cambio de módulos ni en una revocación. `LicenseContentTest`: 71 reglas rotas, una por caso |

**Pruebas nuevas (79):** `LicenseContentTest` (74 casos), 3 en `ActivationsTest`, `AdministrationTest::testOnlyAdelPosLicensesCanBeIssued` y `ProtocolTest::testJwsHasTheExactContractHeaderAndAVerifiableSignature`.

**Pruebas sustituidas:**

- `ActivationsTest::testActivationHasExactRightsAndRefreshReusesSignedBytes` comprobaba 18 campos heredados; ahora compara el contenido completo del contrato.
- `ProtocolTest::testJwsPublisherMatchesAllSharedFixturesByteForByte` comparaba el JWS con los archivos heredados. Queda `testProofMessageMatchesTheSharedFixtures` hasta la Fase 5; la comparación byte a byte vuelve en la Fase 7 con los archivos nuevos.
- En `OfflineTest` la huella ya no forma parte de la identidad de una instalación: la identidad es `server_id` más la llave pública.

**Las pruebas pasan a `adel_pos`:** `MySqlFixture` ya no crea `producto_prueba`; agrega a `adel_pos` los módulos sintéticos `prueba_a` a `prueba_e`.

**Comprobación de las reglas:** se quitaron una a la vez **24 reglas** de esta fase (encabezado, validación previa, motivo de cierre, razón social, módulos deshabilitados, contador global, primer periodo, zona del cliente, producto fijo, restricciones de la migración `004` y siete reglas del validador). Las 24 hicieron fallar alguna prueba. La primera corrida dejó una sin detectar: «la revisión es `active` aunque la licencia esté revocada». Se agregó `testARevisionIsActiveOnlyWhileLicenseAndActivationAreBothInForce`.

### E2-4.6 Decisiones y pendientes

Las decisiones técnicas están en `DECISIONS.md`, sección 10, Fase 4. Una va más allá de la especificación y el propietario puede revertirla: **la emisión rechaza productos distintos de `adel_pos`**.

- **Fase 5:** `server_id` y `ADELPOS-LIC-V1` en la API; la API deja de recibir la huella; la misma computadora que vuelve a activar recibe su revisión vigente.
- **Fase 6:** `.licreq` con `server_id` y `app_version`; `renew` deja de firmar una revisión nueva.
- **Fase 7:** conectar `license.schema.json` a la validación y publicar los archivos de prueba nuevos.
- **Fase 8:** mostrar en el panel el motivo de cierre de cada revisión, y el plan y los cupos en el detalle.

---

## Etapa 2 · Fase 5 — API en línea (contrato §8)

La API en línea habla el protocolo del contrato y ya no acepta el anterior.

### E2-5.1 Qué cambió

| Tema | Antes | Ahora |
| --- | --- | --- |
| Identidad de la instalación | `installation_id`, en cualquier caja | `server_id`, UUID versión 4 en minúsculas |
| Prueba de posesión | Prefijo `LIC-V1` | `ADELPOS-LIC-V1`, con `server_id` |
| Activar | 10 campos, con huella | Los 8 campos de la sección 8.3; la huella se rechaza |
| La misma computadora vuelve a activar | `409 ACTIVATION_LIMIT` | `200` con su revisión vigente; sin otra activación ni otras fechas |
| Otra computadora | `409 ACTIVATION_LIMIT` sin detalles | `409 ACTIVATION_LIMIT` con `details.transfer_available: false` |
| Desactivar | Respuesta de 3 campos | `activation_id`, `deactivated_at`, `status`, `license_jws` (revisión de cierre), `server_time` y `request_id` |
| Desactivar una activación terminada | `403 REVOKED` si estaba revocada | `200` con su revisión de cierre, sea cual sea el motivo |
| Formato de error | Sin `details`; `request_id` inventado | `{ "error": { "code", "message", "request_id", "details" } }`; `request_id` del cliente o `null`; `details` siempre objeto |
| `request_id` reutilizado con otro contenido | `409 INVALID_REQUEST` | `409 REQUEST_CONFLICT`, también entre la API y una solicitud sin internet |
| Códigos | Faltaban `TRANSFER_LIMIT` y `REQUEST_CONFLICT` | Los 10 de la tabla del contrato, con su HTTP (`ApiProblem::STATUS`) |
| `app_version` | No se guardaba | Se guarda en la activación en cada operación autenticada |
| `transfer` | — | Rechazado con `INVALID_REQUEST` hasta la etapa 4 |

**Se conserva sin cambios:** el máximo de 16 KiB, los reintentos por `product_id` y `request_id` con la respuesta exacta, los límites de intentos, el desafío de 5 minutos y un solo uso, que una negativa comercial autenticada consume el desafío, y que el código comercial nunca se guarda ni se registra.

### E2-5.2 Marcas

- **Herencia:** quedan **6 de 20**. Se resolvió la de `Protocol` (huella en la API). Quedan `OfflineRequest` (Fase 6), `generate-fixtures.php` ×4 (Fase 7) y `templates/license-detail.php` (Fase 8).
- **`PENDIENTE etapa 4`** (nuevas, 3): la acción `transfer` del desafío (`Protocol`), la ruta `/v1/activations/transfer` (`ApiKernel`) y el cálculo de `transfer_available` (`ActivationService`).
- **`PENDIENTE etapa 3`** (2, sin cambio): renovación en `LicenseService` y en `OfflineService`.

### E2-5.3 Pruebas

**Resultado:** PHPUnit **344 pruebas, 26 611 aserciones, todas OK**. Verificador Go y `generate-fixtures.php --check` OK (archivos heredados). Playwright OK.

| Lo que pide la especificación | Prueba |
| --- | --- |
| Cada ruta, con éxito y con sus errores | `ActivationsTest`, y por HTTP real `HttpApiTest::testOnlineLifecycleThroughRealHttpDoesNotCreatePanelSessions` y `testHttpValidationTlsAndRateLimitsUseStableJsonErrors` |
| Reintento idéntico y `request_id` reutilizado con otro contenido | `testIdenticalReplaySurvivesChallengeCleanupAndCredentialRetirement` (`REQUEST_CONFLICT`) y `OfflineTest::testOnlineAndOfflineShareRequestIdNamespaceInBothDirections` |
| Desafío vencido, ya usado, de otra acción y de otra instalación | `testChallengeExpiresAtExactBoundaryAndInvalidProofDoesNotConsumeIt`, `testCommercialRefusalIsPersistedAndDoesNotConsumeAnotherRequest` y `testBoundKeyAndChallengeActionCannotBeSubstituted` |
| Prueba de posesión de otra llave | `testBoundKeyAndChallengeActionCannotBeSubstituted` |
| Reactivación desde la misma instalación | `testTheSameInstallationActivatesAgainAndReceivesItsCurrentRevision`: mismos bytes firmados, una activación, una revisión, mismas fechas; con derechos cambiados recibe la revisión vigente |
| Una segunda instalación recibe `ACTIVATION_LIMIT` | La misma prueba (otra llave con la misma identidad, y la misma llave con otra identidad) y `testCommercialRefusalIsPersisted…` (cuerpo exacto del error) |
| Desactivar y volver a activar en otra instalación | `testDeactivationReleasesSlotAndOldIdentityKeepsTerminalRevision` |
| Consulta y desactivación de una activación terminada | La anterior y `testEndedActivationsReceiveTheirClosingRevisionAndOnlyActivateAnswersRevoked` (transferida, revocada y desactivada) |
| Concurrencia | `testTwoProcessesWithDistinctRequestsCannotOccupyTwoSlots` (dos computadoras, exactamente una activación), `testTwoProcessesWithIdenticalRequestReturnIdenticalBytes` y `OfflineTest::testOnlineAndOfflineRaceCannotOccupyTwoSlots` |
| Ni respuestas ni registros contienen el código comercial | `testIdenticalReplaySurvives…`, `testUnknownKeyIsUniformAndArchivedWithoutTheSecret` y `HttpApiTest` (registro del servidor) |
| El protocolo anterior ya no se acepta | `testThePreviousProtocolIsNoLongerAccepted` y `ProtocolTest::testRequestsHaveExactlyTheFieldsOfTheContract` (27 peticiones inválidas) |

**Pruebas nuevas (6):** 3 en `ActivationsTest` y 3 en `ProtocolTest` (mensaje exacto de la prueba de posesión, campos exactos de cada petición, y códigos, HTTP y formato de los errores).

**Pruebas sustituidas (2):**

- `ActivationsTest::testUppercaseUuidBytesAreUsedInProofWithoutNormalization` aceptaba la identidad en mayúsculas. Ahora `testServerIdMustBeLowercaseAndOtherUuidsKeepTheirReceivedBytesInTheProof` comprueba que se rechaza y que los demás UUID conservan sus bytes.
- `ProtocolTest::testProofMessageMatchesTheSharedFixtures` y `testSchemaDoesNotCoerceOrAllowUnknownFields` comparaban con los archivos heredados y con el protocolo anterior. La comparación con archivos vuelve en la Fase 7.

**Ajustes en pruebas existentes:** las peticiones en línea de `ActivationsTest`, `HttpApiTest`, `ContractDataModelTest`, `OfflineTest` y `prepare-panel.php` usan `server_id` y ya no envían huella. Dos pruebas de `OfflineTest` usaban la misma computadora por las dos vías y esperaban un rechazo; ahora usan otra computadora, porque la misma recibe su revisión vigente. `panel.cjs` y `ProductionHttpTest` esperan `request_id: null`.

**Comprobación de las reglas:** se quitaron una a la vez **19 reglas**. La primera corrida detectó 16. Las otras tres llevaron a mejorar las pruebas o el código:

- *Aceptar la acción `transfer`:* seguía rechazada por otra regla (falta de `activation_id`). Se agregó el caso con `activation_id`.
- *La misma llave con otra identidad recibe la licencia:* faltaba ese caso en la prueba.
- *Límite de 16 KiB:* estaba escrito dos veces, en `ApiKernel` y en `StrictJson`. Ahora `ApiKernel::MAX_BODY_BYTES` es el único valor.

Las 19 quedan detectadas.

### E2-5.4 Pendientes que deja la fase

- **Fase 6:** `.licreq` con `server_id` y `app_version`, sin huella y con `ADELPOS-LICREQ-V1`; `renew` y la reactivación sin internet entregan la revisión vigente sin firmar otra.
- **Fase 7:** `openapi.yaml` con estas rutas, peticiones, respuestas y errores, y la prueba que lo compara con `ApiKernel::ROUTES`.
- **Etapa 4:** `transfer`, `TRANSFER_LIMIT` y `transfer_available`.

---

## Etapa 2 · Fase 6 — Archivos sin internet (contrato §9)

Las solicitudes `.licreq` usan el formato del contrato y el servidor ya no acepta el anterior. El `.lic` sigue siendo el mismo JWS de la API en línea.

### E2-6.1 Qué cambió

| Tema | Antes | Ahora |
| --- | --- | --- |
| Contenido del `.licreq` | `installation_id` y huella | `server_id` (UUID v4 en minúsculas) y `app_version`; la huella se rechaza |
| Firma | Prefijo `LICREQ-V1` | `ADELPOS-LICREQ-V1\n` + `payload_b64u` |
| `license_key` | Opcional en cualquier acción | Opcional y solo en `activate` |
| `created_at` | `Z` o `+00:00` | Solo `Z`, con 0 a 9 decimales |
| `activate` | Sin cálculo de periodo hasta la Fase 4 | El primer periodo empieza al aprobar (Fase 4). La misma computadora que vuelve a pedirlo recibe su revisión vigente |
| `renew` | Firmaba una revisión nueva cada vez | Entrega la revisión vigente, sin firmar otra |
| `deactivate` | Liberaba y firmaba el cierre | Igual; si la activación ya terminó, entrega el cierre que existe |
| Activación terminada o licencia revocada | `renew` y `deactivate` se rechazaban | Reciben su revisión de cierre |

**Se conserva sin cambios:** el sobre (`schema_version`, `payload_b64u`, `signature_b64u`), el original guardado cifrado y sin cambios, que recibir la solicitud no concede nada sin la aprobación, el código comercial que nunca se muestra, los reintentos compartidos con la API en línea y la transferencia forzada desde el panel.

### E2-6.2 Marcas

- **Herencia:** quedan **5 de 20**. Se resolvió la de `OfflineRequest`. Quedan `generate-fixtures.php` ×4 (Fase 7) y `templates/license-detail.php` (Fase 8).
- **`PENDIENTE etapa 3`** (sin cambio): registrar una renovación al aprobar un `renew` (`OfflineService`).

### E2-6.3 Pruebas

**Resultado:** PHPUnit **357 pruebas, 26 674 aserciones, todas OK**. Verificador Go y `generate-fixtures.php --check` OK (archivos heredados). Playwright OK.

| Lo que pide la especificación | Prueba |
| --- | --- |
| Las tres acciones, de punta a punta | `OfflineTest` (importar, aprobar y leer el `.lic`) y `offline-panel.cjs` (subir, revisar, aprobar y descargar desde el navegador) |
| Firma inválida | `OfflineRequestTest::testTamperedSignatureAndDuplicateOuterKeys` y `OfflineTest::testModifiedSignedBytesConflictAndInvalidSignatureReservesNothing` |
| Solicitud con huella o con el prefijo anterior | `OfflineTest::testRequestsOfTheReplacedFormatAreRejected` (6 casos; nada queda reservado) y `OfflineRequestTest::testTheReplacedFormatIsRejected` |
| El periodo empieza al aprobar, con reloj congelado | `OfflineTest::testThePeriodStartsWhenTheRequestIsApprovedAndTheStoredCopyNeverChanges`: se importa un día y se aprueba tres días después; el periodo, el ancla y la fecha de activación son los de la aprobación |
| Solicitud repetida | `testImportIsPendingEncryptedAndDuplicateFormattingIsHarmless` y `testApprovalIsIdempotentAndOppositeOrSecondDecisionCannotChangeIt` |
| La copia guardada no cambia | La prueba del periodo: el original descifrado es idéntico byte por byte después de aprobar. `testEvidenceTamperingAndSqlMutationAreRejected` |

**Pruebas nuevas (13):** 4 en `OfflineTest` (la misma computadora que vuelve a activar, periodo al aprobar, formato anterior rechazado, licencia revocada) y 9 en `OfflineRequestTest` (formato anterior y 8 casos más de contenido inválido).

**Pruebas que cambiaron de resultado esperado:**

- `testRenewDelivers…` y `testPerpetualRenew…`: `renew` devolvía la revisión 2; ahora devuelve la misma revisión 1, byte a byte, y no se firma nada.
- `testBoundIdentityChecksAllSignedFieldsAndRechecksAtApproval`: aprobar el `renew` de una activación terminada se rechazaba; ahora entrega su revisión de cierre `transferred`.
- `OfflineRequestTest` ya no lee los archivos heredados de `contracts/v1/fixtures/`: son del formato anterior. La lectura de los archivos nuevos vuelve en la Fase 7.

**Comprobación de las reglas:** se quitaron una a la vez **15 reglas** (prefijo de la firma, código comercial fuera de `activate`, fecha con desfase o con más de 9 decimales, versión sin límite, identidad en cualquier caja, `renew` que firma, misma computadora, otra llave, licencia revocada, activación terminada y versión guardada). Las 15 hicieron fallar alguna prueba.

### E2-6.4 Pendientes que deja la fase

- **Fase 7:** archivos de prueba `.licreq` de las tres acciones con el formato nuevo, y el verificador de referencia.
- **Fase 8:** el detalle de la licencia en el panel (plan, cupos, fechas y motivo de cierre).
- **Etapa 3:** registrar una renovación al aprobar una solicitud `renew`.

---

## Etapa 2 · Fase 7 — Archivos del contrato y verificador de referencia (contrato §13)

La carpeta `contracts/v1/` se reemplazó por completo. Ya no queda ningún archivo del protocolo anterior.

### E2-7.1 Qué hay ahora en `contracts/v1/`

| Archivo | Contenido |
| --- | --- |
| `license.schema.json` | Contenido de la licencia (sección 4) en JSON Schema 2020-12: los 21 campos obligatorios, las condiciones por tipo y por estado, los formatos de UUID, instantes y base64url, y los cupos de 0 a 999. Permite campos adicionales |
| `openapi.yaml` | API en línea (sección 8) en OpenAPI 3.1: las 4 rutas, sus peticiones, respuestas, errores y 17 ejemplos. El contenido de la licencia hace referencia a `license.schema.json` |
| `fixtures/vectors.json` | Todos los casos, con su resultado esperado |
| `fixtures/licenses/*.lic` | Las 11 licencias válidas, tal como viajan |
| `fixtures/requests/*.licreq` | Las 3 solicitudes sin internet |
| `generate-fixtures.php` | Generador, con `--check` |
| `verify/` | Verificador de referencia en Go |
| `README.md` | Qué es cada cosa y cómo se usa |

**Se eliminaron:** `verify-vectors.go` y los 10 archivos de prueba heredados (`perpetual.lic`, `renewed.lic`, `activate.licreq`, `deactivate-response.json`…).

### E2-7.2 Archivos de prueba

| Grupo | Casos |
| --- | --- |
| Licencias válidas | 11: perpetua con 0, 6 y 12 meses; suscripción mensual (el ejemplo del contrato) y anual; prueba de 15 días; personalizada; cierres `deactivated`, `transferred` y `revoked`; y una firmada con otra llave de confianza |
| Casos negativos | 17, cada uno con su motivo de rechazo |
| Regla de la revisión | 6: primera licencia, revisión mayor, misma revisión idéntica, misma revisión con otros bytes, revisión menor y otra licencia |
| Fechas | 24: 12 de meses de calendario, 2 de días y 10 de primer periodo |
| Estado temporal | 13: límites exactos de vigente, tolerancia y vencida; reloj atrasado; licencias revocadas |
| Pruebas de posesión | 4 acciones (`transfer` como vector criptográfico) |
| Solicitudes `.licreq` | 3 acciones |

Los casos de renovación, cambio de plan, conversión de prueba y compra de mantenimiento se agregan en la etapa 3 (propuesta V1.1 n.º 6).

### E2-7.3 Verificador de referencia en Go

`contracts/v1/verify/` aplica las reglas de las secciones 5.6 y 10 del contrato: encabezado exacto, `kid` de confianza por entorno, firma, contenido de la sección 4, entorno igual al de la llave, identidad y llave de la instalación, revisión que nunca retrocede y estado temporal con `ahora_efectivo`. Ejecuta todos los casos de licencias, negativos, revisión, estado, pruebas de posesión y `.licreq`:

```
OK: 11 licencias, 17 casos negativos, 6 casos de revisión, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes .licreq.
```

Acertó todos los casos en su primera ejecución, sin ajustar los archivos de prueba.

### E2-7.4 Marcas de herencia

Queda **1 de 20**: `templates/license-detail.php` («Instalaciones: 1 autorizada»), que se resuelve en la Fase 8. Las 4 marcas de `generate-fixtures.php` desaparecieron con el generador anterior.

### E2-7.5 Dependencias nuevas

Dos, **solo de desarrollo**: `opis/json-schema` 2.6.2 y `symfony/yaml` 7.4.23, con sus dependencias `opis/string`, `opis/uri` y `symfony/polyfill-ctype`. No van al servidor. La justificación está en `DECISIONS.md`, sección 10, Fase 7, decisión 1.

### E2-7.6 Pruebas

**Resultado:** PHPUnit **369 pruebas, 27 283 aserciones, todas OK**. Verificador en Go OK. `generate-fixtures.php --check` OK. Playwright OK.

| Lo que pide la especificación | Prueba |
| --- | --- |
| Cada archivo de prueba cumple o incumple el esquema según lo esperado | `ContractFilesTest::testValidLicensesComply…` y `testNegativeLicensesFailTheSchemaAndTheValidatorExactlyWhenExpected` |
| Las respuestas reales de la API cumplen el esquema y el OpenAPI | `HttpApiTest` valida cada respuesta por HTTP real; `ActivationsTest` y `OfflineTest` validan cada licencia firmada contra `license.schema.json` |
| Las rutas de `ApiKernel` coinciden con las de `openapi.yaml` | `testOpenApiRoutesAreExactlyTheRoutesOfTheApi`, y también los campos de cada petición y los códigos de error |
| El verificador Go pasa sobre todos los casos | `testGoReferenceVerifierRunsEveryFixtureCase` |
| `generate-fixtures.php --check` da OK | `testFixturesAreExactlyWhatTheirGeneratorWrites` |

**Pruebas nuevas (12):** las de `ContractFilesTest`. Vuelven, con los archivos nuevos, las dos comparaciones que se habían retirado en las fases 4 y 6: el servidor firma byte a byte los mismos JWS que los archivos de prueba, y acepta sus `.licreq`.

**Conexión con la validación previa a la firma (Fase 4):** de los 71 casos inválidos de `LicenseContentTest`, el esquema rechaza 60. Los otros 11 son reglas que un esquema JSON no puede expresar y que el servidor sí comprueba; están marcados uno por uno y la prueba falla si el esquema empieza a rechazarlos o deja de rechazar alguno de los 60.

**Comprobación de las reglas:** se quitaron una a la vez **24 reglas**: 5 del esquema, 6 del OpenAPI, 3 del código y del generador, y 10 del verificador en Go. La primera corrida detectó 22. Las otras dos llevaron a mejoras:

- *Una respuesta del OpenAPI con menos campos obligatorios:* las respuestas reales seguían cumpliendo. Ahora `HttpApiTest` exige que cada respuesta traiga exactamente los campos obligatorios del OpenAPI.
- *El verificador acepta una llave conocida de otro entorno:* no se notaba porque cada entorno tenía su propia lista de llaves. Se agregó el caso de una versión de producción que incluye por error una llave de pruebas.

Las 24 quedan detectadas.

### E2-7.7 Pendientes que deja la fase

- **Fase 9:** incluir `openapi.yaml` y `license.schema.json` en el paquete de despliegue, como documentación.
- **Etapa 3:** casos de prueba de renovación y cambio de plan.
- **Etapa 4:** agregar `transfer` a `openapi.yaml`.

---

## Etapa 2 · Fase 8 — Panel: emisión con el modelo nuevo

Es el ajuste mínimo para emitir y consultar con el contrato. Las pantallas definitivas son de la etapa 5.

### E2-8.1 Qué cambió

| Pantalla | Cambio |
| --- | --- |
| Ficha del cliente | Selector de **zona horaria**, con `America/Monterrey` por omisión |
| Emitir licencia | El plan llena los cupos de cajas, comanderos y pantallas de cocina. Se pueden ajustar; al cambiar uno aparece el aviso **«Licencia personalizada»** |
| Detalle de la licencia | Tipo con su condición («Suscripción trimestral», «Perpetua · 6 meses de actualizaciones», «Prueba de 1 mes»), plan y etiqueta «Personalizada», los tres cupos, inicio del periodo, vencimiento, tolerancia, fin de actualizaciones y zona horaria del cliente. Sin activar: «Empieza al activar» |
| Revisiones firmadas | Cada revisión de cierre dice su motivo: «Revocada · licencia liberada», «Revocada · transferida a otra computadora» o «Revocada · revocada por el propietario» |
| Instalaciones | El estado «Transferida» (desde la Fase 4) |
| Solicitud sin internet | Tipo, plan y fechas de la licencia en la zona del cliente; identidad `server_id` y versión de AD-EL POS (desde la Fase 6) |
| Constancias PDF | Modalidad, plan (y si es personalizada), cupos, inicio del periodo, vencimiento y fin de actualizaciones, en la zona del cliente |
| Renovación y mantenimiento | Sin cambio: «Disponible próximamente», y el servidor las rechaza |

Todas las fechas de una licencia se muestran en la zona horaria de su cliente, con el nombre de la zona escrito. Ejemplo real de la prueba: `16/05/2027 · 19:13 America/Tijuana`.

### E2-8.2 Marcas de herencia

**Quedan 0 de 20.** La última, «Instalaciones: 1 autorizada» en `templates/license-detail.php`, se sustituyó por los cupos del contrato y por «Computadoras principales: 1 a la vez».

### E2-8.3 Pruebas

**Resultado:** PHPUnit **373 pruebas, 27 330 aserciones, todas OK**. Verificador en Go OK. Playwright OK (panel y dispositivos de confianza).

| Lo que pide la especificación | Prueba |
| --- | --- |
| Emitir los tres tipos | `panel.cjs`: perpetua, prueba de 1 mes y suscripción trimestral, y su tipo en el detalle. `AdministrationTest` (desde la Fase 2) |
| Personalizar un plan | `panel.cjs`: el plan llena los cupos, cambiar uno muestra el aviso, volver al valor del plan lo quita, y la licencia emitida aparece como «Plan elemental · Personalizada» con 4, 3 y 3. `AdministrationTest` (Fase 2) para la regla del servidor |
| Validaciones del formulario | `panel.cjs`: mínimo 0, máximo 999 y obligatorio en el formulario; `422` del servidor con «Cajas debe ser un número entero entre 0 y 999» al enviarlo directamente |
| Rechazo de renovación y mantenimiento | `panel.cjs` y `ActivationsTest`, sin cambio |
| Detalle antes y después de activar | `panel.cjs`: antes, «Empieza al activar»; después, inicio y fin de actualizaciones con `America/Tijuana`, y los estados firmados de las cuatro revisiones |
| Playwright: panel y dispositivos de confianza | `php tests/run-panel-tests.php all` |

**Pruebas nuevas (4):** `ViewTest` (3: fechas con su zona, nombre de cada tipo de licencia y motivo de cierre) y `CommercialDeliveryTest::testCertificateShowsTermsPlanLimitsAndDatesInTheCustomerTimeZone`, que lee el texto del PDF antes y después de activar, y con un cliente en `America/Tijuana`.

**Comprobación de las reglas:** se quitaron una a la vez **14 reglas**: 9 con PHPUnit y 5 con Playwright (aviso de personalizada, llenado de cupos, motivo de cierre, selector de zona y etiqueta «Personalizada»). La primera corrida detectó 13. La que faltaba, quitar la fila «Plan» de la constancia, pasaba porque la prueba buscaba el nombre del plan y no su etiqueta; ya comprueba las dos. Las 14 quedan detectadas.

**Corrección encontrada con las pruebas:** `View::revisionStatus` usaba un valor vacío como índice de un arreglo, algo que PHP 8.5 marca como obsoleto. Corregido.

### E2-8.4 Pendientes que deja la fase

- **Etapa 3:** editar el periodo inicial de una suscripción sin activar (propuesta V1.1 n.º 11), renovación, mantenimiento y editor de planes.
- **Etapa 5:** pantallas definitivas y diseño final de las constancias.

---

## Etapa 2 · Fase 9 — Cierre

### E2-9.1 Cifras por fase

| Fase | Commit | Pruebas | Aserciones | Reglas comprobadas quitándolas una a la vez |
| --- | --- | --- | --- | --- |
| 0 — Verificación contra el código | `792e9f3` | 164 | 21 384 | — |
| 1 — Entornos de firma | `6b9a5a1` | 176 | 21 578 | Ver E2-1.3 |
| 2 — Modelo de datos | `d087f05` | 186 | 21 918 | 38 |
| 3 — Motor de fechas | `e8af6c8` | 258 | 26 242 | Ver E2-3.3 |
| Repaso de formato | `349b4f7` | 261 | 26 248 | 2 (la prueba de estilo) |
| 4 — Contenido y firma | `bdf7773` | 340 | 26 412 | 24 |
| 5 — API en línea | `6ba5409` | 344 | 26 611 | 19 |
| 6 — Archivos sin internet | `da21c61` | 357 | 26 674 | 15 |
| 7 — Archivos del contrato y verificador | `1553559` | 369 | 27 283 | 24 |
| 8 — Panel | `f4da774` | 373 | 27 330 | 14 |
| 9 — Cierre | este commit | **377** | **27 440** | — |

La etapa 1 cerró con 164 pruebas y 21 384 aserciones. La etapa 2 cierra con **213 pruebas más**.

En las fases 4 a 8, quitar reglas una a una encontró **7 reglas que ninguna prueba vigilaba** (1 en la Fase 4, 3 en la 5, 2 en la 7 y 1 en la 8). Las siete tienen ahora su prueba, y una llevó además a simplificar el código: el límite de 16 KiB estaba escrito dos veces.

### E2-9.2 Pruebas eliminadas, sustituidas y nuevas

Ninguna prueba se eliminó sin sustituto. El detalle está en la sección de pruebas de cada fase:

| Fase | Sustituidas | Motivo | Diferencia neta de pruebas |
| --- | --- | --- | --- |
| 1 | Ver E2-1.3 | Entorno de firma independiente de `APP_ENV` | +12 |
| 2 | Ver E2-2.5 | Emisión con el modelo del contrato; renovación y mantenimiento deshabilitados | +10 |
| 3 | — | — | +72 (casos del motor de fechas) |
| Formato | — | — | +3 |
| 4 | 2, en su mismo lugar | Contenido firmado heredado; comparación con archivos heredados | +79 |
| 5 | 2 | Identidad en mayúsculas; protocolo anterior | +4 (6 nuevas menos 2 sustituidas) |
| 6 | 3 (cambian de resultado esperado) | `renew` ya no firma; una activación terminada recibe su cierre | +13 |
| 7 | — (vuelven las dos comparaciones con archivos de prueba) | — | +12 |
| 8 | — | — | +4 |
| 9 | — | — | +4 (`StageClosureTest`) |

### E2-9.3 Qué se hizo en esta fase

- **Marcas.** La búsqueda del marcador de herencia da cero resultados fuera de `AVANCE.md` y de la especificación de la etapa, que lo nombra. Lo que pasa a otra etapa está marcado con `PENDIENTE etapa N:` en 8 archivos: etapa 3 (renovación, mantenimiento, periodo inicial y editor de planes), etapa 4 (transferencia por autoservicio y alertas) y etapa 5 (diseño final de las constancias).
- **Documentos.** `README.md`, `ARCHITECTURE.md`, `SCHEMA.md`, `SECURITY.md`, `OPERATIONS.md` y `TEST_PLAN.md` describen la etapa 2 cerrada. Las secciones de herencia se sustituyeron por «Pendiente para las etapas siguientes».
- **`DECISIONS.md`.** Sección 6 cerrada, sección 9 con las propuestas V1.1 nuevas y sección 10 con las decisiones técnicas de cada fase y las dos dependencias de desarrollo.
- **Paquete de despliegue.** Incluye `contracts/v1/license.schema.json` y `contracts/v1/openapi.yaml` como documentación. No incluye archivos de prueba, llaves de prueba, generador ni verificador. Generado y revisado: 133 archivos más `RELEASE.json`.
- **Panel.** El alias interno de la identidad de la computadora dejó de llamarse como en el protocolo anterior.
- **Prueba nueva `StageClosureTest`:** el contrato conserva su SHA-256, no queda marcador de herencia, no queda protocolo anterior en el código del servidor y toda marca de pendiente nombra su etapa.
- **Datos sintéticos.** No queda ninguna base ni usuario `adelpos_license_test_*` en MySQL, ni archivos temporales de las pruebas.

### E2-9.4 Consultas al propietario

Se trabajaron las fases 4 a 9 sin detenerse, como se pidió. Estas decisiones se tomaron con el criterio indicado y **quedan a su aprobación**. Ninguna modifica el contrato y todas se pueden revertir.

**Propuestas V1.1 nuevas** (ambigüedades del contrato encontradas al implementar):

| N.º | Sección | Qué no queda definido | Criterio aplicado | Alternativa |
| --- | --- | --- | --- | --- |
| 14 | §8.6 | El contrato fija `"status": "deactivated"` en la respuesta de desactivar. No dice qué lleva si la activación ya había terminado por transferencia o revocación. | Siempre `deactivated`; el motivo real va en `status_reason` de la licencia firmada de esa misma respuesta. | Devolver el estado real (`transferred` o `revoked`), lo que obligaría a AD-EL POS a manejar tres valores. |
| 15 | §9.1 | No dice si `renew` o `deactivate` sin internet se atienden cuando la licencia fue revocada. | Se atienden y entregan la revisión de cierre. | Rechazarlas: la computadora sin internet nunca se enteraría de la revocación. |
| 16 | §9.1, §3 | Formato de `created_at` en un `.licreq`. | Solo UTC terminado en `Z`, con 0 a 9 decimales. | Aceptar también `+00:00`, como antes. |
| 17 | §4 | El contenido dice `schema_version: "1.0"`; el cliente acepta cualquier `1.x`. | El esquema publicado fija `1.0`; el verificador de referencia acepta `1.x`. | Que el esquema acepte `1.x`. |
| 18 | §3 | El servidor emite 6 decimales; el cliente acepta de 0 a 9. | El esquema admite de 0 a 9; el servidor se exige 6 antes de firmar. | Que el esquema exija 6. |
| 19 | §8.7 | HTTP de una petición que llega sin TLS. | `403 INVALID_REQUEST`, como ya estaba. | `400`. |
| 20 | §8.3 | La misma llave con otro `server_id`. | Es otra instalación: `ACTIVATION_LIMIT`. | — |

**Decisiones que van más allá de la especificación:**

| # | Decisión | Por qué | Cómo revertirla |
| --- | --- | --- | --- |
| A | La emisión rechaza productos distintos de `adel_pos` (Fase 4). | El contrato solo permite firmar ese producto: una licencia de otro no podría activarse. | Quitar la comprobación de `LicenseService::issue`; el validador seguiría impidiendo la firma. |
| B | `license_key` en un `.licreq` solo se acepta en `activate` (Fase 6). | Es lo que dice el contrato; antes se aceptaba en cualquier acción. | — |
| C | Dos dependencias nuevas de desarrollo: `opis/json-schema` y `symfony/yaml` (Fase 7). | La especificación las prevé para comparar el esquema y el OpenAPI con el código. No van al servidor. | — |

**Pendiente de su autorización:**

| # | Asunto |
| --- | --- |
| D | `database/migrations/001_esquema_inicial.sql` es el único archivo propio que no cumple la regla de código legible: tiene líneas de hasta 238 columnas e indentación con espacios. La especificación prohíbe modificarlo. Si lo autoriza, se reformatea igual que la `003`; no hay instalaciones, así que el cambio de checksum no afecta a nadie. |

### E2-9.5 Criterios de aceptación

| Criterio | Estado | Evidencia |
| --- | --- | --- |
| Todo lo que el servidor firma, recibe y devuelve coincide con el contrato V1.0. El contrato no se modificó | Cumplido | `ContractFilesTest`, `ActivationsTest`, `HttpApiTest` y `OfflineTest`. SHA-256 del contrato sin cambio (`StageClosureTest`) |
| No queda rastro del protocolo anterior | Cumplido | `StageClosureTest::testThePreviousProtocolIsGoneFromTheServerCode`. Los prefijos y campos anteriores solo aparecen en pruebas y casos negativos que comprueban su rechazo, y en las migraciones `003` y `004`, que retiran sus columnas |
| Entornos de firma `test` y `production`, separados y comprobados. Producción rechaza las llaves de prueba | Cumplido | `SigningEnvironmentsTest` y `ContractFilesTest::testEveryFixtureKeyIsRejectedByTheServerInProduction` |
| El primer periodo se calcula con el motor de fechas, al activar en línea o al aprobar sin internet, con casos exactos | Cumplido | `CalendarPeriodTest`, `ActivationsTest` (contenido exacto de cada tipo), `OfflineTest::testThePeriodStartsWhenTheRequestIsApproved…` y los 24 casos de fechas de `fixtures/` |
| API, archivos sin internet, errores y reintentos probados, incluida la concurrencia | Cumplido | Secciones E2-5.3 y E2-6.3 |
| Existen `license.schema.json`, `openapi.yaml`, los archivos de prueba y el verificador Go, y coinciden con el código | Cumplido | `ContractFilesTest` (12 pruebas) y el verificador en Go |
| El panel emite los tres tipos con plan o personalizada. Renovación y mantenimiento deshabilitados, con prueba | Cumplido | `panel.cjs` y `AdministrationTest` |
| Cero marcadores de herencia. Los pendientes quedan marcados con su etapa | Cumplido | `StageClosureTest` |
| La suite completa, Playwright, la revisión de secretos y el paquete de despliegue pasan | Cumplido | Ver E2-9.7 |

### E2-9.6 Pendientes para las etapas 3 a 5

**Etapa 3 — Renovación, mantenimiento y planes**

- Renovación con fecha de pago y la regla de tolerancia (contrato, sección 5.3). `CalendarPeriod::addMonths` ya admite el ancla guardada.
- Conversión de una prueba en pago y compra de mantenimiento de una perpetua.
- Registrar una renovación al aprobar una solicitud `renew` sin internet.
- Editar el periodo inicial de una suscripción sin activar.
- Editor de planes y su propagación a las licencias existentes; una reducción nunca se aplica a licencias vigentes.
- Rediseño de `subscription_periods` y `maintenance_purchases`, hoy sin escrituras.
- Casos de prueba de renovación y cambio de plan en `contracts/v1/fixtures/`.
- Límite conocido del motor de fechas (DECISIONS.md, sección 10, Fase 3, decisión 8), que importa al encadenar periodos.

**Etapa 4 — Transferencia por autoservicio y alertas**

- Ruta `POST /v1/activations/transfer` y acción `transfer` del desafío.
- `TRANSFER_LIMIT` y el cálculo real de `transfer_available`.
- Confirmación de la transferencia por la computadora anterior.
- Alertas del panel: transferencia pendiente y más de una transferencia en 12 meses.
- Agregar `transfer` a `openapi.yaml`.

**Etapa 5 — Panel definitivo y despliegue**

- Pantallas definitivas y diseño final de las constancias.
- `limit_req` de Nginx para la API.
- Despliegue en `licensing.sicrat.com` con `APP_ENV=production` y `LICENSE_ENVIRONMENT=test`.

**Integración de AD-EL POS (fuera de este repositorio)**

- `contracts/v1/verify/` es la base del verificador del servidor Go del restaurante.
- Las llaves públicas del entorno se exportan con `php bin/signing-key.php --action=export`.

### E2-9.7 Comandos para reproducir la verificación

```sh
# Dependencias (las de npm y las dos de desarrollo de Composer no van al servidor)
composer install
npm ci --ignore-scripts

# Suite completa contra MySQL 8.0.46 aislado (377 pruebas, 27 440 aserciones)
env TEST_MYSQL_DSN='mysql:unix_socket=/tmp/mysql.sock;charset=utf8mb4' TEST_MYSQL_USER=root \
    TEST_MYSQL_PASSWORD='<contraseña de root de pruebas>' \
    TEST_MYSQL_BIN=/ruta/mysql TEST_MYSQLDUMP_BIN=/ruta/mysqldump \
    TEST_FPM_BIN=/ruta/php-fpm TEST_NGINX_BIN=/ruta/nginx TEST_OPENSSL_BIN=/ruta/openssl \
    TEST_PDFTOTEXT_BIN=/ruta/pdftotext \
    php vendor/bin/phpunit

# Archivos del contrato
php contracts/v1/generate-fixtures.php --check
env GOTOOLCHAIN=local GOPROXY=off GOSUMDB=off go run -C contracts/v1/verify . ../fixtures/vectors.json

# Formato del código
npm run format:check

# Panel y dispositivos de confianza con Playwright (mismas variables TEST_*)
php tests/run-panel-tests.php all

# Antes de cada commit
php bin/check-secrets.php

# Paquete de despliegue (el destino no debe existir)
php bin/build-release.php --output=/ruta/nueva/adelpos-license.tar.gz

# Cierre: marcas de herencia (solo deben aparecer AVANCE.md y la especificación de la etapa)
git grep -l "HEREDADO"
git grep -n "PENDIENTE etapa" -- src bin templates
```

**Resultado de la verificación final (2026-11-16):**

| Comprobación | Resultado |
| --- | --- |
| PHPUnit | 377 pruebas, 27 440 aserciones, todas OK |
| `generate-fixtures.php --check` | Comprobado: 11 licencias, 17 casos negativos, 6 de revisión, 24 de fechas, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes `.licreq` |
| Verificador de referencia en Go | OK en todos los casos |
| `npm run format:check` | Sin diferencias |
| Playwright | Panel y dispositivos de confianza OK; datos sintéticos eliminados |
| `bin/check-secrets.php` | Sin hallazgos |
| `bin/build-release.php` | Paquete de 133 archivos más `RELEASE.json`; del contrato, solo el esquema y el OpenAPI |
| Contrato | SHA-256 `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb`, sin cambio |

---

# Avance — Etapa 3: planes y ciclo comercial

Especificación: [docs/ETAPA_3_PLANES_Y_CICLO_COMERCIAL.md](docs/ETAPA_3_PLANES_Y_CICLO_COMERCIAL.md). Fuente de verdad: el contrato V1.0, que no se modifica. Las decisiones del propietario para la etapa están en `DECISIONS.md`, sección 11.

El propietario pidió trabajar las fases 0 a 9 sin detenerse entre ellas. Lo que el contrato o la especificación no resuelven se decide con el criterio más conservador y coherente con el contrato, se aplica y queda como propuesta V1.1 nueva (desde la n.º 23) en las consultas del cierre.

## Etapa 3 · Fase 0 — Verificación y preparación

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-0.1 Estado de partida

| Comprobación | Resultado |
| --- | --- |
| Commit | `72b9098` «Etapa 2, Fase 9: cierre de la etapa». Árbol limpio, salvo la especificación de esta etapa, que llegó sin versionar y se agrega en este commit. |
| PHPUnit, PHP 8.5.7 | 377 pruebas, 27 440 aserciones, todas OK (1 min 46 s) |
| `generate-fixtures.php --check` | Comprobado: 11 licencias, 17 casos negativos, 6 de revisión, 24 de fechas, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes |
| Verificador de referencia en Go 1.25.5 | OK en todos los casos |
| Contrato | SHA-256 `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb`, sin cambio |
| `bin/check-secrets.php` y `npm run format:check` | Sin hallazgos; sin diferencias |

### E3-0.2 PHP 8.3 real

**Instalación.** Homebrew trae `php@8.3` en su repositorio principal, así que no hizo falta el tap `shivammathur/php`. Se instaló como *keg-only* en `/opt/homebrew/opt/php@8.3`: no reemplaza al `php` 8.5 que usa el resto del equipo.

- Se descartó un contenedor: desde Docker en macOS no se alcanza el socket `/tmp/mysql.sock`, y las cuentas que crean las pruebas son `@'localhost'`.
- Para instalarlo, Homebrew actualizó 27 bibliotecas compartidas (curl, openldap, sqlite, pcre2, krb5, libzip, freetype y otras) e instaló `openssl@4`, `icu4c@79` y `aspell`. No se actualizaron los programas que dependen de ellas. Después se comprobó que PHP 8.5.7, PHP-FPM 8.5.7, Nginx 1.31.3, OpenSSL 3.6.3 y pdftotext 26.08.0 siguen funcionando, y la suite volvió a pasar en 8.5.

| Dato | Valor |
| --- | --- |
| Versión | PHP 8.3.36 (cli y fpm-fcgi), compilado el 2026-10-19, Zend OPcache 8.3.36 |
| Extensiones que exige `composer.json` | gd, mbstring, PDO, pdo_mysql 8.3.36, sodium (libsodium 1.0.22) y xmlwriter: todas presentes |
| Otras extensiones de la prueba | intl (ICU 79.1), openssl, zip, curl, json, ctype, tokenizer, dom |
| Datos de zonas horarias | 2026.1, 419 zonas: los mismos que PHP 8.5.7 |
| PHP-FPM de las pruebas con Nginx | `TEST_FPM_BIN=/opt/homebrew/opt/php@8.3/sbin/php-fpm` |
| Resultado | **377 pruebas, 27 440 aserciones, todas OK** (1 min 29 s), incluidos el motor de fechas (`CalendarPeriodTest`), los archivos del contrato (`ContractFilesTest`), las pruebas con Nginx y PHP-FPM reales y los respaldos con `mysqldump` 8.0.46 |
| `generate-fixtures.php --check` con PHP 8.3 | Comprobado, mismos 81 casos |

El VPS usará PHP 8.3.6 (decisión 1 de la etapa 1); aquí es 8.3.36, la misma versión menor. **Nada falló en PHP 8.3**, así que no hubo commit de corrección.

### E3-0.3 Migración inicial reformateada (decisión D)

- `001_esquema_inicial.sql` se reescribió con la regla de código legible: una columna o restricción por línea, tabuladores, y cada `CHECK` con una condición por línea. Las líneas pasaron de hasta 238 columnas a menos de 120.
- **No cambió el orden** de tablas, columnas, índices ni llaves foráneas. MySQL nombra las llaves foráneas sin nombre (`admin_sessions_ibfk_1`…) según su orden, así que cambiarlo habría cambiado el esquema.
- `InitialSchemaTest` sigue pasando: el esquema que produce es idéntico al de la cadena heredada, salvo el endurecimiento ya registrado.
- `CodeStyleTest` ya no excluye este archivo. **Regla comprobada:** con una línea indentada con espacios dentro de la `001`, la prueba falla y nombra la línea.
- Cambia el checksum del archivo. No hay instalaciones, así que no afecta a nadie.

### E3-0.4 `DECISIONS.md`

- Sección 9: las propuestas V1.1 n.º 14 a 20 quedan aprobadas, y se agregan la **n.º 21** (un cambio de catálogo nunca reduce licencias existentes, ni al renovar: sustituye una frase de §11) y la **n.º 22** (reglas de precios, conversión, cambio de plan, bonificación y mantenimiento).
- Sección 10, repaso de formato: la decisión 4 registra la autorización de la decisión D.
- Sección 11, nueva: las 10 decisiones del propietario para esta etapa.

### E3-0.5 Marcas `PENDIENTE etapa 3` y la fase que las resuelve

```sh
git grep -n "PENDIENTE etapa 3" -- src bin templates
```

| Archivo | Qué queda pendiente | Fase |
| --- | --- | --- |
| `src/Application/LicenseService.php:10` | Renovación con fecha de pago y tolerancia | 3 |
| | Conversión de prueba a pago | 4 |
| | Compra de mantenimiento y edición del periodo inicial | 6 |
| | Editor de planes y propagación | 2 |
| `src/Application/OfflineService.php:109` | Registrar una renovación al aprobar un `renew` sin internet | 3 |
| `src/Http/Kernel.php:491` | Rutas de renovación y mantenimiento, hoy rechazadas | 3 y 6 |
| `templates/license-detail.php:184` | Formularios de renovación y mantenimiento («Disponible próximamente») | 6 y 9 |

Los pendientes de etapa 3 que `AVANCE.md` (E2-9.6) y `DECISIONS.md` registran fuera del código:

| Pendiente | Fase |
| --- | --- |
| Rediseño de `subscription_periods` y `maintenance_purchases`, hoy sin escrituras | 1 |
| Límite conocido del motor de fechas al encadenar periodos (`DECISIONS.md`, sección 10, Fase 3, decisión 8) | 3 |
| Casos de renovación, conversión, cambio de plan y mantenimiento en `contracts/v1/fixtures/` (propuesta V1.1 n.º 6) | 8 |
| Edición del periodo inicial de una licencia sin activar (propuesta V1.1 n.º 11) | 6 |

### E3-0.6 Plan de la etapa

| Fase | Migración | Contenido |
| --- | --- | --- |
| 1 | `005` | Precios opcionales en `plans`; tabla de pagos de solo inserción que reemplaza a `subscription_periods` y `maintenance_purchases`; monto de alta al emitir |
| 2 | `006` | Estado y versión de los planes; editor solo para el superadministrador; propagación de aumentos en una sola transacción |
| 3 | — | Renovación (§5.3), su vía sin internet y el límite del motor de fechas |
| 4 | — | Conversión de prueba a cualquier tipo y plan |
| 5 | `007` | Cambio de plan con bonificación y cambios programados |
| 6 | — | Mantenimiento anual y edición del periodo inicial |
| 7 | — | `bin/apply-scheduled-changes.php` en la tarea diaria |
| 8 | — | Archivos del contrato nuevos |
| 9 | — | Panel, Playwright, documentación y paquete |

### E3-0.7 Pruebas de la fase

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 377 pruebas, 27 440 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 377 pruebas, 27 440 aserciones, todas OK |
| Playwright (panel y dispositivos de confianza) | OK |
| Archivos del contrato y verificador Go | Sin cambios; OK |

### E3-0.8 Comandos para reproducir

```sh
# PHP 8.3 sin reemplazar al PHP del equipo (Homebrew, keg-only)
HOMEBREW_NO_AUTO_UPDATE=1 HOMEBREW_NO_INSTALL_UPGRADE=1 HOMEBREW_NO_INSTALLED_DEPENDENTS_CHECK=1 \
    brew install php@8.3

# Suite completa en PHP 8.3 (variables TEST_* de E2-9.7, con el PHP-FPM de 8.3)
env TEST_FPM_BIN=/opt/homebrew/opt/php@8.3/sbin/php-fpm ... \
    /opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit
/opt/homebrew/opt/php@8.3/bin/php contracts/v1/generate-fixtures.php --check
```

---

## Etapa 3 · Fase 1 — Precios y registro de pagos

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-1.1 Qué cambió

- **Migración `005_precios_y_pagos.sql`:**
  - seis precios opcionales en `plans` (mensual, trimestral, semestral, anual, perpetua y mantenimiento anual), `DECIMAL(10,2)`, vacíos o no negativos;
  - tabla `license_payments`, de solo inserción, con concepto, plazo, fecha de pago, monto cobrado en MXN, precio sugerido, bonificación, motivo, referencia, periodo que cubre, administrador y fecha de registro;
  - `licenses.period_payment_id`: el pago que cubre el periodo vigente;
  - se eliminan `subscription_periods` y `maintenance_purchases`, que nunca tuvieron escrituras.
- **`Domain\Money`:** montos en centavos enteros; lectura estricta de lo que escribe el administrador y formato `$1,500.50 MXN`.
- **`Application\Payments`:** registra cada pago en la transacción de su operación, valida el motivo frente al monto sugerido, lee la fecha de pago en la zona del cliente y audita el pago (`payment.recorded`).
- **Emisión (`LicenseService::issue`):** pide el monto de alta y registra su pago. Sugiere el precio del catálogo del plan y del plazo; una licencia personalizada no tiene precio; una prueba vale 0.
- **`CalendarPeriod::localInstant()`:** fecha y hora locales a UTC con las reglas de la sección 5.1 (hora repetida y hora inexistente).
- **Permisos y auditoría:** `license_payments` con `SELECT, INSERT`; `bin/preflight.php` comprueba en producción que no se pueda modificar ni borrar; etiqueta «Pago registrado».
- **Panel:** el formulario de emisión tiene la sección «Pago de alta», con el monto sugerido, la fecha de pago y el motivo, que solo se habilita si el monto cambia. El detalle de la licencia muestra la tabla «Pagos».

### E3-1.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Unit/MoneyTest.php` (nueva) | 3 | Montos escritos a centavos exactos; negativos, comas, signo de pesos, más de dos decimales y montos mayores que el máximo rechazados; formato y valores guardados |
| `tests/Integration/PaymentsTest.php` (nueva) | 5 | Precios opcionales y no negativos; monto sugerido y modificable con motivo, personalizada y sin precio, prueba en 0; fecha de pago en la zona del cliente, nunca futura; solo inserción y reglas de la base; idempotencia y auditoría de cada pago |
| `AdministrationTest` | — (cambian 2 aserciones) | Las que contaban filas de `subscription_periods` y `maintenance_purchases` cuentan ahora los pagos de alta |
| `OfflineTest` | — (cambia 1 aserción) | Igual: entregar los derechos vigentes no registra ningún pago además del de alta |
| `InitialSchemaTest` | — | Lista de migraciones con la `005`; 33 tablas con `schema_migrations` |
| `tests/panel.cjs` | — | Monto sugerido con el precio del catálogo, motivo al cambiarlo, prueba en 0, personalizada sin precio y la tabla de pagos del detalle |

`MySqlFixture::terms()` envía ahora un monto de 0: el catálogo inicial no tiene precios, así que no hay nada sugerido.

### E3-1.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **23 reglas**, una a la vez, con `PaymentsTest`, `MoneyTest` o `AdministrationTest`:

- precios no negativos; monto no negativo y monto máximo al escribirlo;
- motivo obligatorio si el monto cambia, y rechazado si no cambia;
- prueba con monto 0; fecha de pago no futura y leída en la zona del cliente;
- monto obligatorio al emitir; licencia personalizada sin precio de catálogo;
- el pago de alta paga el periodo; auditoría del pago; permisos de solo inserción;
- en la base: lo sugerido igual al catálogo menos la bonificación, el motivo en los dos sentidos, la prueba sin costo, MXN, montos no negativos, concepto cerrado, plazo de mantenimiento, periodo completo y el pago del periodo de la misma licencia.

**22 se detectaron a la primera.** La de montos no negativos en la base no: el `-1.00` de la prueba lo rechazaba también otra restricción. Se agregaron tres casos negativos que cumplen las demás reglas, y ahora se detecta.

### E3-1.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 385 pruebas, 27 603 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 385 pruebas, 27 603 aserciones, todas OK |
| Playwright | Panel y dispositivos de confianza OK |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

### E3-1.5 Pendientes que deja la fase

- Los precios todavía no se editan en el panel: el editor de planes es de la Fase 2.
- La regla «la fecha de pago no es anterior al último pago de la licencia» se ejercita en la Fase 3, cuando una licencia ya tiene un pago anterior.

---

## Etapa 3 · Fase 2 — Editor de planes y propagación de aumentos (contrato §11 y decisión 9)

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-2.1 Qué cambió

- **Migración `006_editor_de_planes.sql`:** `plans.state` (`active` o `archived`), `plans.row_version` y el formato del identificador en la base.
- **`Application\PlanService`**, solo para el superadministrador:
  - crea un plan con su identificador, nombre, cupos y precios;
  - edita nombre, cupos y precios, con bloqueo optimista por `row_version`;
  - archiva un plan o lo vuelve a ofrecer. Un plan nunca se borra: la cuenta de la aplicación no tiene `DELETE` sobre `plans`.
- **Propagación:** al guardar se elige «solo licencias nuevas» o «también las existentes que siguen este plan». Con la segunda, solo suben los cupos que subieron en el catálogo, y solo en licencias no personalizadas ni revocadas: perpetuas, sin activar, y suscripciones y pruebas vigentes o en tolerancia. Se firma una revisión para cada activación vigente. Todo va en una transacción: si algo falla a la mitad, no cambia nada.
- **Nombre del plan:** `RevisionPublisher` toma el nombre del catálogo cada vez que firma, por cualquier motivo. Renombrar un plan no firma por sí solo.
- **Emisión:** un plan archivado ya no se ofrece ni se acepta.
- **Panel:** «Planes» en la navegación, con la lista de planes (cupos, precios y estado), el formulario del plan, la elección de a qué licencias aplica y el resultado: «Licencias actualizadas: N. Revisiones firmadas: M.».
- **Auditoría:** `plan.created`, `plan.updated` (cada campo con su valor anterior y nuevo, los cupos que subieron y el resultado), `plan.archived`, `plan.restored`, y en el historial de cada licencia, «Aumento del catálogo aplicado».

### E3-2.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/PlanCatalogTest.php` (nueva) | 8 | Crear, editar y archivar, y que un plan archivado no se ofrece; formato del identificador y estado en la base; permisos (operador y consulta reciben 403); propagación solo a nuevas y también a existentes, con la licencia sin activar que firma los números nuevos al activarse; cambio mixto (sube cajas y baja comanderos); una licencia con un número mayor que el del plan no baja; personalizadas, revocadas y vencidas sin tolerancia no cambian, con el límite exacto de la tolerancia; reintento idéntico; fallo a la mitad sin la llave de firma y reintento completo; nombre firmado al volver a firmar |
| `tests/Installation.php` (nuevo) | — | Instalación sintética que activa en línea y lee el contenido firmado; la usan las pruebas de esta etapa |
| `ContractDataModelTest` | — (cambia 1 aserción) | La cuenta de la aplicación ya inserta y actualiza planes; borrar sigue prohibido |
| `tests/panel.cjs` | — | Las páginas del catálogo responden, y la cuenta de consulta las ve pero no puede crear planes |

### E3-2.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **24 reglas** con `PlanCatalogTest`: permisos de crear, editar y archivar; propagar solo si se elige; solo aumentos del catálogo; nunca bajar una licencia; excluir personalizadas, revocadas y vencidas; límite exclusivo de la tolerancia; incluir sin activar y perpetuas; firmar al propagar; historial por licencia; formulario obsoleto; auditoría con valores anteriores y nuevos; plan archivado al emitir y en la lista; nombre firmado al volver a firmar; identificador en el servicio y en la base; estado en la base; sin permiso de borrar; y todo o nada al fallar.

**23 se detectaron.** «Solo aumentos del catálogo» no: la comprobación de cada licencia la cubría, y al revés. Se agregaron dos aserciones que las distinguen: la auditoría registra solo los cupos que subieron, y una licencia con un número mayor que el del plan no baja. Ahora se detectan las dos.

### E3-2.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 393 pruebas, 27 697 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 393 pruebas, 27 697 aserciones, todas OK |
| Playwright | Panel y dispositivos de confianza OK |

### E3-2.5 Pendientes que deja la fase

- Los cambios de plan programados (Fase 5) que apunten a un plan con un aumento también deben subir sus números: se agrega en la Fase 5, cuando existan.
- El recorrido completo del editor con Playwright (editar y propagar) es de la Fase 9.

---

## Etapa 3 · Fase 3 — Renovación de suscripciones (contrato §5.3)

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-3.1 Qué cambió

- **`CalendarPeriod::renewal()`:** la regla de la fecha base de §5.3, con la tolerancia en horas exactas y exclusiva.
- **Límite del motor de fechas, resuelto.** Se buscó en los datos de zonas horarias un cambio de horario que hiciera inexistente la hora ancla del último día de un mes y la llevara al mes siguiente. Hay cinco casos reales (Singapur y Kuala Lumpur en 1981, Sofía en 1979, Kanton y Kiritimati en 1994). `addMonths` cuenta ahora desde el mes del ancla cuando el instante de partida es ese ancla resuelto, y el periodo encadenado ya no se salta un mes.
- **`Application\CommercialService`:** renovación con vista previa (`quoteRenewal`) y confirmación (`renew`). Registra el pago (`renewal`, con el periodo que cubre), cambia las fechas y, si se elige, la duración, firma una revisión nueva para la activación vigente y deja el cambio en el historial (`license.renewed`).
- **Sin internet:** al aprobar un `renew`, «Registrar la renovación con su pago y entregarla». Resuelve el `PENDIENTE etapa 3` de `OfflineService`.
- **Panel:** tarjeta «Renovar la suscripción» en el detalle de una suscripción activada; pantalla «Renovar suscripción» con vencimiento actual, fin de la tolerancia, fecha de pago, periodo nuevo y monto sugerido; y los campos de la renovación en la aprobación sin internet.
- `LicenseService::PENDING` ya no incluye la renovación; la ruta `/renew` va a `CommercialService`.

### E3-3.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Unit/RenewalDatesTest.php` (nueva) | 5 | Los cuatro ejemplos de §5.3; el límite exacto de la tolerancia (un microsegundo antes, en el límite) y las 120 horas exactas a través de un cambio de horario; renovación encadenada con día ancla 31; cambio de duración; zona del cliente con cambio de horario; y el periodo encadenado que no se salta un mes en Singapur, Kuala Lumpur y Sofía |
| `tests/Integration/RenewalTest.php` (nueva) | 7 | Los cuatro ejemplos y el límite con la licencia activada, recibidos por la computadora en línea en la misma activación; cupos, marca de personalizada, cambio de duración y pago con su periodo; monto sugerido de la duración elegida y vista previa sin escrituras; cadena de día ancla 31; zona de Tijuana con cambio de horario y pago tardío; rechazos (perpetua, prueba, sin activar, revocada, fecha futura o anterior al último pago, sin monto, cuenta de consulta); reintento idéntico y **dos operadores a la vez** en dos procesos reales: uno renueva y el otro recibe 409 |
| `tests/Concurrency.php` y `tests/commerce-worker.php` (nuevos) | — | Procesos separados que se bloquean sobre la misma licencia; los usan las pruebas de concurrencia de esta etapa |
| `OfflineTest` | 1 sustituida | `testRenewDeliversCurrentRightsOrRecordsARenewalWithItsPayment`: sin monto no se registra; con monto se registra y se entrega la revisión 2; una desactivación no puede registrar una renovación; una computadora que liberó la licencia recibe su cierre, no una renovación |
| `ActivationsTest` | 1 sustituida | La renovación firma una revisión nueva y la consulta en línea la entrega |
| `AdministrationTest` | 1 sustituida | Solo el mantenimiento sigue rechazado; la renovación dejó de ser un cambio genérico |
| `StageClosureTest` | — | `OfflineService` ya no tiene marca de etapa 3 |
| `panel.cjs`, `offline-panel.cjs` | — | Renovar una perpetua se rechaza con el mensaje nuevo; la aprobación sin internet entrega la revisión vigente o registra la renovación trimestral y entrega la revisión 2 |

### E3-3.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **26 reglas**, todas detectadas: tolerancia exclusiva y en horas exactas; base y ancla según la tolerancia; mes del ancla al encadenar; duración elegida y duraciones válidas; cupos y marca de personalizada conservados; rechazo de perpetua, prueba, sin activar y revocada; firma de la revisión; pago del periodo y periodo que cubre; precio de la duración elegida; personalizada sin precio; monto obligatorio; versión de la licencia; permisos; fecha no anterior al último pago; y, sin internet, solo con `renew`, registrar la renovación, entregar la revisión nueva y exigir la computadora activa (esta última tuvo su prueba después de quitarla: no la había).

### E3-3.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 405 pruebas, 27 823 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 405 pruebas, 27 823 aserciones, todas OK |
| Playwright | Panel, sin internet y dispositivos de confianza OK |

### E3-3.5 Pendientes que deja la fase

- Renovación con un cambio programado pendiente (Fase 7) y renovación con plan nuevo después del vencimiento (Fase 5).
- El recorrido de renovar desde el detalle con Playwright es de la Fase 9.

---

## Etapa 3 · Fase 4 — Conversión de prueba a pago (contrato §5.4 y decisión 5)

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-4.1 Qué cambió

- **`CommercialService::convert()` y `quoteConversion()`:** de una prueba a una suscripción con cualquier periodo o a una perpetua con 0, 6 o 12 meses de actualizaciones, con cualquier plan o cupos personalizados, durante la prueba o después de vencida. El pago se registra con el concepto `conversion`, sin bonificación.
  - **Prueba activada:** el periodo nuevo empieza en la fecha de pago, los días de prueba no se acumulan, la tolerancia pasa a ser la del tipo nuevo y se firma una revisión nueva para la misma activación.
  - **Prueba sin activar:** cambian sus condiciones y las fechas se fijan al activar, como en cualquier licencia.
- **Panel:** tarjeta «Convertir en licencia de pago» en el detalle de una prueba, con tipo, periodo o meses de actualizaciones, plan y cupos; pantalla «Convertir la prueba en licencia de pago» con el periodo nuevo y el monto sugerido. Fragmento `target-fields.php` para elegir plan y cupos, que reutilizan las fases 5 y 6.

### E3-4.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/ConversionTest.php` (nueva) | 4 | Prueba activada a suscripción durante la prueba: misma activación, revisión 2, periodo desde el pago, tolerancia de 5 días, plan nuevo, pago de conversión con su periodo; vista previa sin escrituras, personalizada sin precio y 6 meses por omisión; prueba vencida a perpetua con 0, 6 y 12 meses; prueba sin activar a suscripción personalizada y a perpetua, con las fechas al activar; rechazos (no es prueba, tipo de destino, sin plan, plan inexistente o archivado, pago antes del inicio de la prueba, sin monto, cupo fuera de rango, revocada) |

### E3-4.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **16 reglas** con `ConversionTest`: solo una prueba, no revocada, destino suscripción o perpetua, plan archivado, plan existente y bloqueado, pago no anterior al inicio de la prueba, periodo desde la fecha de pago, fechas al activar si no está activada, tolerancia del tipo nuevo, marca de personalizada, personalizada sin precio, firma para la misma activación, pago del periodo, periodo que cubre el pago, monto obligatorio y 6 meses por omisión.

**14 se detectaron a la primera.** «Personalizada sin precio» no: el plan de la prueba no tenía precios, y además la vista previa calculaba la sugerencia por separado. Se unificó el cálculo y se agregó un caso con un plan con precio. «6 meses por omisión» tampoco: se agregó la aserción. Ahora se detectan las dos.

### E3-4.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 409 pruebas, 27 865 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 409 pruebas, 27 865 aserciones, todas OK |
| Playwright | Panel, sin internet y dispositivos de confianza OK |

### E3-4.5 Pendientes que deja la fase

- El recorrido de convertir una prueba con Playwright es de la Fase 9.

---

## Etapa 3 · Fase 5 — Cambio de plan con bonificación (decisiones 6, 7 y 8)

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-5.1 Qué cambió

- **`Domain\Credit`:** la bonificación exacta, al centavo, con enteros.
- **Migración `007_cambios_programados.sql`:** tabla `license_scheduled_changes`, con un pendiente como máximo por licencia.
- **`Application\ScheduledChanges`:** programa, sustituye, cancela y aplica un cambio programado (al llegar su instante).
- **`CommercialService::changePlan()`, `quotePlanChange()` y `cancelScheduledChange()`.** Se clasifica cupo por cupo:

  | Licencia | Cambio | Qué pasa |
  | --- | --- | --- |
  | Prueba | Cualquiera | Inmediato, sin cobro, sin cambiar fechas |
  | Perpetua | Sube | Inmediato; se sugiere la diferencia de los precios perpetuos; `updates_until` no cambia |
  | Perpetua | Baja o mixto | Se rechaza |
  | Suscripción vigente | Aumento o mixto | Periodo nuevo desde la fecha de pago, con bonificación; aumentos inmediatos; reducciones programadas para el vencimiento anterior |
  | Suscripción vigente | Solo reducción | Programado para el vencimiento, sin cobro |
  | Suscripción pagada después del vencimiento | Cualquiera | Renovación con plan nuevo, sin bonificación, con los números nuevos |

- **Editor de planes:** un aumento del catálogo también sube los cambios programados hacia ese plan.
- **Panel:** tarjeta «Cambiar de plan o de cupos» en el detalle; pantalla de revisión con días restantes, monto pagado, bonificación, precio nuevo, monto sugerido y fecha de las reducciones; tarjeta «Cambio programado» con «Cancelar el cambio programado».
- **Auditoría:** «Plan cambiado», «Cambio de plan programado», «Cambio programado cancelado» y «Cambio programado aplicado», y `AuditLabelsTest` las vigila.

### E3-5.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Unit/CreditTest.php` (nueva) | 2 | Bonificación de 900.00 y 850.00 con 16 de 31 días; inicio y fin del periodo; redondeo de la mitad hacia arriba; segundos completos; pago antes del periodo o después del vencimiento; el monto más alto con un año bisiesto; montos y periodos inválidos |
| `tests/Integration/PlanChangeTest.php` (nueva) | 8 | Aumento con bonificación exacta con el monto pagado registrado (438.71) y con el precio de catálogo (464.52); monto modificado con motivo; bonificación mayor que el precio nuevo, cobro 0; cambio mixto con aumento inmediato, número mayor conservado y reducción programada al vencimiento anterior, que sube con la propagación y se aplica antes del siguiente cambio; reducción pura programada sin cobro, sustituida, cancelada y única en la base; pago en tolerancia y después de ella tratados como renovación; perpetua que sube con la diferencia y rechaza bajar, el cambio mixto y otro plan con los mismos números; prueba sin cobro en los dos sentidos; personalizada sin precio y que pierde la marca al elegir un plan; rechazos; **dos operadores a la vez** |
| `AuditLabelsTest` | — | También las operaciones del historial comercial |

Los montos esperados de las bonificaciones se calcularon por separado, con enteros, fuera del código del servidor.

### E3-5.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **28 reglas**, todas detectadas a la primera: redondeo, límites y segundos completos de la bonificación; monto pagado como base y precio del catálogo sin pago; sugerido nunca menor que 0; destino personalizado sin precio; periodo desde la fecha de pago; en el mixto, el número mayor y la reducción al vencimiento anterior; reducción programada y sin cobro; un solo pendiente (en el servicio y en la base); cancelar; pago después del vencimiento como renovación, con los números nuevos; perpetua que no baja, que tiene que subir algo y que paga la diferencia; prueba sin cobro; aplicar antes el cambio vencido; propagación a lo programado; mismo plan y cupos; sin activar; revocada; y el pago del cambio como pago del periodo. Además, dos etiquetas de auditoría: la segunda no se detectaba por un límite de la prueba de etiquetas, que se corrigió.

### E3-5.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 419 pruebas, 27 951 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 419 pruebas, 27 951 aserciones, todas OK |
| Playwright | Panel, sin internet y dispositivos de confianza OK |

### E3-5.5 Pendientes que deja la fase

- La tarea programada que aplica los cambios al llegar su instante, y su relación con la renovación, son de la Fase 7.
- El recorrido de subir de plan con bonificación y de programar y cancelar una reducción con Playwright es de la Fase 9.

---

## Etapa 3 · Fase 6 — Mantenimiento de la perpetua y periodo inicial

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-6.1 Qué cambió

- **`CalendarPeriod::maintenance()`** y **`CommercialService::buyMaintenance()` / `quoteMaintenance()`:** 12 meses de actualizaciones desde la fecha posterior entre el pago y el fin vigente, con el precio de mantenimiento anual del plan, el pago `maintenance` y una revisión nueva.
- **`CommercialService::editInitialTerms()`:** tipo, periodo o duración, meses de actualizaciones, plan y cupos de una licencia sin activar (propuesta V1.1 n.º 11). Sin pago y sin firma.
- **`LicenseTerms::fromInput()`:** la lectura del tipo y su condición, compartida con la emisión.
- **Panel:** tarjetas «Comprar 12 meses de actualizaciones» (perpetua activada) y «Editar antes de activar» (licencia sin activar); pantallas «Comprar mantenimiento» y «Editar el periodo inicial». Se retiró «Disponible próximamente» y la nota equivalente del formulario de emisión.
- **Marcas:** ya no queda ninguna `PENDIENTE etapa 3` en `src`, `bin` ni `templates`; `StageClosureTest` lo comprueba.

### E3-6.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/MaintenanceTest.php` (nueva) | 5 | Mantenimiento antes de que terminen las actualizaciones y encadenado dos veces, con su pago y la misma activación; después de que terminaron (perpetua de 0 meses), desde la fecha de pago con su ancla; personalizada sin precio; rechazos en suscripción, prueba, perpetua sin activar, revocada y sin monto; edición del periodo inicial (a perpetua personalizada y a prueba), con la auditoría de cada campo, sin pagos, con las fechas al activar, y rechazos (ya activada, sin cambios, dato de otro tipo, plan archivado, revocada); y el motor de fechas del mantenimiento, con el pago justo en el fin y el 29 de febrero |
| `AdministrationTest` | 1 sustituida | La renovación y el mantenimiento ya no son cambios genéricos: responden 404 |
| `AuditLabelsTest` | — | Etiquetas de las operaciones nuevas; se retiran las dos del motor anterior |
| `StageClosureTest` | — | Solo quedan marcas de las etapas 4 y 5 |
| `tests/panel.cjs` | — | Una licencia sin activar ofrece editar su periodo inicial y no ofrece renovar ni mantenimiento; el servidor rechaza el mantenimiento de una perpetua sin activar |

### E3-6.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **18 reglas**, todas detectadas: base posterior entre pago y fin vigente, el pago justo en el fin, el ancla del pago y que se guarde, solo 12 meses, solo perpetuas, activadas y no revocadas, precio de mantenimiento del plan y personalizada sin precio, firma de la revisión, plazo que cubre el pago, monto obligatorio; y en el periodo inicial: solo sin activar, no revocada, algo debe cambiar, tolerancia del tipo nuevo y auditoría con valores anteriores y nuevos. El script de mutaciones aprendió a buscar a partir de un ancla, porque la conversión y el mantenimiento comparten fragmentos idénticos.

### E3-6.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 424 pruebas, 27 997 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 424 pruebas, 27 997 aserciones, todas OK |
| Playwright | Panel, sin internet y dispositivos de confianza OK |

**Falla intermitente observada.** En la primera corrida de esta fase, `TrustedDevicesHttpTest` falló una vez en cada versión de PHP: en 8.5 al iniciar sesión con TOTP (línea 99) y en 8.3 al levantar Nginx y PHP-FPM (línea 24). Es una prueba de la etapa 1 que no cambió, con Nginx, PHP-FPM y TLS reales. La siguiente corrida completa pasó en las dos versiones, y la prueba sola también. Queda vigilada en las fases siguientes (ver E3-9).

### E3-6.5 Pendientes que deja la fase

- El recorrido de mantenimiento con Playwright es de la Fase 9.

---

## Etapa 3 · Fase 7 — Tarea programada de reducciones

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-7.1 Qué cambió

- **`bin/apply-scheduled-changes.php`** y **`ScheduledChanges::applyAllDue()`:** aplican los cambios programados cuyo instante ya llegó; cambian plan y cupos, firman una revisión para la activación vigente y registran la auditoría. Idempotente y seguro ante dos ejecuciones a la vez.
- **Tarea diaria:** `deploy/adelpos-license-maintenance.sh` ejecuta el comando después de la limpieza (`OPERATIONS.md`, sección 7).
- **Renovación:** después del instante aplica la reducción en su misma revisión; antes, firma los números mayores y la tarea firma la reducción al llegar el instante. Sugiere el precio del plan de destino del cambio pendiente.
- **`SECURITY.md`:** limitación aceptada para las computadoras sin internet.

### E3-7.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/ScheduledChangesTest.php` (nueva) | 6 | Con reloj congelado: un microsegundo antes, justo en el instante y después; auditoría del sistema e historial de quien programó; **dos ejecuciones simultáneas** en procesos reales que aplican el cambio una sola vez; renovación antes del instante (números mayores, y la tarea firma la reducción después); renovación después del instante (una sola revisión con la reducción); licencia vencida que recibe el cambio y cuya renovación sugiere el precio del plan nuevo; cambio cancelado que ya no se aplica; y el comando real, con su archivo de configuración y el reloj real, ejecutado dos veces, y su presencia en la tarea diaria |

### E3-7.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **12 reglas**, todas detectadas: instante incluido en la tarea y al aplicar, nada antes del instante, una sola vez, firma de la reducción, la renovación tardía aplica la reducción y en la misma revisión, precio del plan nuevo al renovar, se aplica aunque haya vencido, auditoría del sistema, evento de cada ejecución y el comando en la tarea diaria.

### E3-7.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 430 pruebas, 28 041 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 430 pruebas, 28 041 aserciones, todas OK |
| Playwright | Panel, sin internet y dispositivos de confianza OK |

Las corridas de esta fase coincidieron con dos emuladores de Android del equipo (carga promedio de hasta 250): la suite tardó cerca de una hora por versión en lugar de dos minutos y medio, y pasó completa. La falla intermitente de E3-6.4 no se repitió.

---

## Etapa 3 · Fase 8 — Archivos del contrato (propuesta V1.1 n.º 6)

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-8.1 Qué cambió

`contracts/v1/generate-fixtures.php` escribe ahora, comprobado con `--check`:

| Sección | Antes | Ahora | Casos nuevos |
| --- | --- | --- | --- |
| `licenses` | 11 | 17 | Suscripción renovada (revisión 2, misma activación), prueba convertida a suscripción, prueba convertida a perpetua, perpetua con mantenimiento, subida de plan y reducción aplicada por la tarea (revisión 3) |
| `revision_cases` | 6 | 7 | La renovación llega como revisión mayor de la misma activación y se acepta |
| `dates` | 24 | 40 | `renewal` (9): los cuatro ejemplos de §5.3, un microsegundo antes del límite, el límite exacto, día ancla 31 encadenado, cambio de duración y Tijuana con cambio de horario. `conversion` (4): prueba a suscripción mensual y anual, y a perpetua con 6 y con 0 meses. `maintenance` (3): antes de que terminen las actualizaciones, encadenado y después de que terminaron |
| `credits` | — | 8 | Monto pagado, inicio, vencimiento, instante del pago y bonificación al centavo: 900.00 y 850.00 con 16 de 31 días, anual mayor que el precio nuevo, al empezar y al vencer, pago anterior al periodo, la mitad de un centavo y segundos completos |

`openapi.yaml` y `license.schema.json` no cambian. `contracts/v1/README.md` describe los casos nuevos.

### E3-8.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `ContractFilesTest` | +2 (`testCommercialDateCasesAreReproducedByTheDateEngine`, `testCreditCasesAreReproducedToTheCent`) | El motor de fechas y la bonificación del servidor dan exactamente los resultados escritos a mano. Las licencias nuevas cumplen el esquema, las acepta el validador y el servidor firma sus mismos bytes (prueba existente, con la lista ampliada) |
| Verificador de referencia en Go | — | Acepta las 17 licencias y los 7 casos de revisión |

### E3-8.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **10 reglas** con `ContractFilesTest`: límite exclusivo de la tolerancia, ancla del pago tardío, cambio de duración, mantenimiento desde la fecha posterior, redondeo y segundos completos de la bonificación, un archivo publicado distinto del generador y una licencia alterada en el generador. **Todas se detectaron**, menos la perpetua de 0 meses que termina en el pago: en Monterrey no hay horas repetidas, así que los casos del contrato no la distinguen. La vigila `CalendarPeriodTest` (etapa 2, Fase 3, decisión 5), y con ella sí se detecta.

### E3-8.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 432 pruebas, 28 135 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 432 pruebas, 28 135 aserciones, todas OK |
| `generate-fixtures.php --check` | 17 licencias, 17 casos negativos, 7 de revisión, 40 de fechas, 8 de bonificación, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes |
| Verificador de referencia en Go | OK en todos los casos |
| Playwright | Sin cambios en el panel en esta fase; la última corrida (Fase 7) pasó |

---

## Etapa 3 · Fase 9 — Panel y cierre

Fecha: 2026-11-17. Estado: **cerrada**.

### E3-9.1 Cifras por fase

| Fase | Commit | Pruebas | Aserciones | Reglas comprobadas quitándolas una a la vez |
| --- | --- | --- | --- | --- |
| Partida (etapa 2) | `72b9098` | 377 | 27 440 | — |
| 0 — Verificación y PHP 8.3 | `589b68c` | 377 | 27 440 | 1 (estilo de la `001`) |
| 1 — Precios y pagos | `92e1c7f` | 385 | 27 603 | 23 |
| 2 — Editor de planes | `520adb5` | 393 | 27 697 | 24 |
| 3 — Renovación | `f2774b1` | 405 | 27 823 | 26 |
| 4 — Conversión de prueba | `f8d19a6` | 409 | 27 865 | 16 |
| 5 — Cambio de plan | `b2ab2e9` | 419 | 27 951 | 30 (28 y 2 etiquetas) |
| 6 — Mantenimiento y periodo inicial | `8f3e3ae` | 424 | 27 997 | 18 |
| 7 — Tarea programada | `fa76f62` | 430 | 28 041 | 12 |
| 8 — Archivos del contrato | `3f3fae3` | 432 | 28 135 | 10 |
| 9 — Panel y cierre | este commit | **432** | **28 135** | — (Playwright) |

La etapa cierra con **55 pruebas más** que la etapa 2, en **PHP 8.5.7 y PHP 8.3.36**. Se quitaron **160 reglas**, una a la vez. **Seis no tenían ninguna prueba que las vigilara** (una en cada una de las fases 1, 2 y 3, dos en la 4 y una etiqueta en la 5); las seis tienen ahora la suya, y una llevó a unificar un cálculo duplicado. Otra (la perpetua de 0 meses en los archivos del contrato) ya la vigilaba `CalendarPeriodTest`.

### E3-9.2 Pruebas nuevas y sustituidas

Ninguna prueba se eliminó sin sustituto.

| Fase | Nuevas | Sustituidas o con aserciones cambiadas | Motivo |
| --- | --- | --- | --- |
| 1 | `MoneyTest` (3), `PaymentsTest` (5) | 2 aserciones de `AdministrationTest` y 1 de `OfflineTest` | Contaban filas de `subscription_periods` y `maintenance_purchases`, que se reemplazaron por `license_payments` |
| 2 | `PlanCatalogTest` (8) | 1 aserción de `ContractDataModelTest` | La cuenta de la aplicación ya inserta y actualiza planes |
| 3 | `RenewalDatesTest` (5), `RenewalTest` (7) | 3 pruebas (`OfflineTest`, `ActivationsTest`, `AdministrationTest`) | Comprobaban que la renovación estaba deshabilitada |
| 4 | `ConversionTest` (4) | — | — |
| 5 | `CreditTest` (2), `PlanChangeTest` (8) | `AuditLabelsTest` revisa también el historial | Las operaciones nuevas se registran con `LicenseHistory` |
| 6 | `MaintenanceTest` (5) | 1 prueba (`AdministrationTest`) | Comprobaba que el mantenimiento estaba deshabilitado |
| 7 | `ScheduledChangesTest` (6) | — | — |
| 8 | 2 en `ContractFilesTest` | Lista de licencias y cifras de los archivos | 6 licencias, 1 caso de revisión, 16 de fechas y 8 de bonificación nuevos |
| 9 | `tests/commercial-panel.cjs` (Playwright) | `prepare-panel.php` activa también una suscripción y una prueba | Recorrido del ciclo comercial |

### E3-9.3 Qué se hizo en esta fase

- **Playwright:** `tests/commercial-panel.cjs` recorre renovar (con la vista previa y el monto sugerido), subir de plan con la bonificación visible, programar y cancelar una reducción, convertir una prueba, comprar mantenimiento y editar el catálogo propagando un aumento («Licencias actualizadas: 2. Revisiones firmadas: 2.»).
- **Marcas:** cero `PENDIENTE etapa 3` (se resolvieron entre las fases 3 y 6). Quedan 4 de la etapa 4 y 1 de la etapa 5.
- **Documentos:** `README.md`, `ARCHITECTURE.md` (sección 11 nueva, «Ciclo comercial»), `SCHEMA.md`, `SECURITY.md`, `OPERATIONS.md`, `TEST_PLAN.md` y `contracts/v1/README.md` describen la etapa 3 cerrada.
- **`DECISIONS.md`:** sección 11 (decisiones del propietario), sección 9 con las propuestas V1.1 n.º 21 a 32, y sección 12 con las decisiones técnicas de cada fase.
- **Paquete de despliegue:** generado y revisado: 153 archivos más `RELEASE.json` (eran 133). Incluye `bin/apply-scheduled-changes.php` y las migraciones `005` a `007`; no incluye pruebas, archivos de prueba del contrato, llaves, configuración local ni `var/`.
- **Datos sintéticos:** después de todas las corridas no queda ninguna base ni usuario `adelpos_license_test_*`.

### E3-9.4 Consultas al propietario

Se trabajaron las fases 0 a 9 sin detenerse, como se pidió. Nada obligó a modificar el contrato, ninguna prueba se hizo pasar debilitando una regla y no hizo falta ninguna acción fuera del repositorio, salvo instalar PHP 8.3.

**Propuestas V1.1 nuevas** (ambigüedades del contrato o de la especificación). Se aplicó el criterio más conservador y coherente con el contrato; todas se pueden revertir sin tocarlo.

| N.º | Sección | Qué no queda definido | Criterio aplicado | Alternativa |
| --- | --- | --- | --- | --- |
| 23 | §4, §5.3 | `period_starts_at` de una suscripción renovada | La base de la renovación: el vencimiento anterior si pagó a tiempo, o la fecha de pago. En una renovación anticipada queda en el futuro hasta que termina el periodo anterior | Conservar el inicio del periodo en curso y cambiar solo el vencimiento |
| 24 | §5.3 | Límites de la fecha de pago | No puede ser futura ni anterior al último pago de la licencia | Aceptar cualquier fecha pasada |
| 25 | §5.3, §9.1 | Renovar al aprobar el `renew` de una computadora que ya liberó la licencia | Se rechaza; la computadora recibe su cierre y la renovación se registra desde el detalle | Registrar la renovación y entregar el cierre |
| 26 | §4, §5.4 | `period_starts_at` de una prueba convertida en perpetua | La fecha de pago de la conversión (§5.4), desde la que cuentan las actualizaciones | La activación original de la prueba (§4: «en perpetua, la activación») |
| 27 | Decisión 6 | Bonificación con un pago anterior al inicio del periodo vigente (renovación anticipada) | Nunca más de lo pagado por ese periodo; lo que faltaba del periodo anterior no se bonifica | Sumar la parte proporcional del periodo anterior |
| 28 | Decisión 6 | «Monto pagado» de un periodo que ya se pagó con bonificación | El monto cobrado, sin la bonificación anterior | El monto cobrado más la bonificación aplicada (valor completo del periodo) |
| 29 | Decisiones 6 y 7 | Cambio que no sube ningún cupo pero cambia el plan | Suscripción: se programa al vencimiento. Perpetua: se rechaza | Aplicarlo de inmediato y sin cobro |
| 30 | §4, decisión 8 | Qué firma una licencia que espera la reducción de un cambio mixto | El plan nuevo con `custom: false` y el número mayor de los cupos que bajan | Firmar `custom: true` hasta que se aplique la reducción |
| 31 | Decisión 6, §5.3 | Pagos registrados después del vencimiento | Decide la fecha de pago. Una reducción pura pedida ya vencida es una renovación con plan nuevo y su cobro | Decidir por el momento del registro |
| 32 | §5.2 | Si editar el periodo inicial registra un pago | No registra ninguno | Capturar un pago de ajuste |

**Decisiones que van más allá de la especificación:**

| # | Decisión | Por qué | Cómo revertirla |
| --- | --- | --- | --- |
| E | Un plan nunca se borra, aunque nadie lo use: solo se archiva. La cuenta de la aplicación no tiene `DELETE` sobre `plans` | Los pagos y el historial lo nombran | Agregar el permiso y una acción de borrar planes sin licencias ni pagos |
| F | El motivo del cambio de monto se rechaza si el monto es el sugerido o no hay sugerencia (el formulario lo deshabilita) | Un dato que no corresponde no se ignora en silencio | Aceptarlo y guardarlo como nota |
| G | Una prueba registra un pago de alta de 0 | Toda licencia tiene su pago de alta | No registrar pago en las pruebas |
| H | En el editor de planes, la opción preseleccionada es «solo licencias nuevas» | Que una propagación nunca ocurra sin elegirla | Preseleccionar la otra o no preseleccionar ninguna |
| I | Montos de hasta 99,999,999.99 MXN, escritos sin comas ni signo de pesos | Cabe en `DECIMAL(10,2)` y en el cálculo entero de la bonificación | Ampliar la columna y aceptar separadores |

**Observaciones:**

- **PHP 8.3.** Para instalarlo, Homebrew actualizó 27 bibliotecas compartidas del equipo (E3-0.2). PHP 8.5, Nginx, OpenSSL y pdftotext siguen funcionando.
- **Falla intermitente.** `TrustedDevicesHttpTest` (etapa 1, con Nginx, PHP-FPM y TLS reales) falló una vez en cada versión de PHP durante la Fase 6, y nunca más en las corridas siguientes. Esas corridas coincidieron con una carga muy alta del equipo: dos emuladores de Android activos llevaron la carga promedio hasta 250 en la Fase 7. No se cambió la prueba.

### E3-9.5 Criterios de aceptación

| Criterio | Estado | Evidencia |
| --- | --- | --- |
| La suite pasa también en PHP 8.3, con resultado registrado | Cumplido | E3-0.2 y cada fase; final: 432 pruebas en 8.3.36 |
| Precios opcionales y registro de pagos de solo inserción, con cada operación comercial registrada | Cumplido | `PaymentsTest` y las pruebas de cada operación |
| El editor propaga solo aumentos y solo cuando se elige; las reducciones del catálogo nunca alcanzan licencias existentes | Cumplido | `PlanCatalogTest` |
| La renovación cumple §5.3, con día ancla, cambio de duración y la vía sin internet | Cumplido | `RenewalDatesTest`, `RenewalTest`, `OfflineTest` |
| La conversión de prueba funciona a cualquier tipo y plan, desde la fecha de pago | Cumplido | `ConversionTest` |
| Bonificación sugerida exacta, aumentos inmediatos, reducciones al vencimiento pagado; la perpetua solo sube pagando la diferencia | Cumplido | `CreditTest`, `PlanChangeTest` |
| Mantenimiento anual y encadenable; periodo inicial editable antes de activar | Cumplido | `MaintenanceTest` |
| Tarea programada idempotente y segura ante concurrencia | Cumplido | `ScheduledChangesTest` |
| Los archivos de prueba nuevos pasan el verificador Go | Cumplido | 17 licencias y 7 casos de revisión |
| El contenido firmado no cambia de formato y el contrato no se modificó | Cumplido | `license.schema.json` sin cambios; `StageClosureTest` (SHA-256 del contrato) |
| Cero `PENDIENTE etapa 3`; pasan la suite, Playwright, secretos, formato y paquete | Cumplido | E3-9.7 |

### E3-9.6 Pendientes para las etapas 4 y 5

**Etapa 4 — Transferencia por autoservicio y alertas**

- Ruta `POST /v1/activations/transfer`, acción `transfer` del desafío, `TRANSFER_LIMIT`, `transfer_available` calculado y confirmación por la computadora anterior.
- Alertas del panel: transferencia pendiente y más de una transferencia en 12 meses, incluidas las del propietario.
- `transfer` en `openapi.yaml`.
- **Contrato `_v2`** al cerrar la etapa, con las propuestas V1.1 n.º 1 a 32 que el propietario apruebe (las n.º 23 a 32 están pendientes de su respuesta).

**Etapa 5 — Panel definitivo y despliegue**

- Pantallas definitivas, también del ciclo comercial (las de esta etapa son mínimas), y diseño final de las constancias, que podrían incluir los pagos.
- `limit_req` de Nginx para la API.
- Despliegue en `licensing.sicrat.com` con `APP_ENV=production` y `LICENSE_ENVIRONMENT=test`, con la tarea diaria que ya incluye `bin/apply-scheduled-changes.php`.

**Sin etapa asignada:** avisos a los clientes por cambios del catálogo (decisión 9 del propietario); pasarela de pagos, facturación e impuestos.

### E3-9.7 Comandos para reproducir la verificación

```sh
# Suite completa contra MySQL 8.0.46 aislado (432 pruebas, 28 135 aserciones), con las variables TEST_* de E2-9.7
php vendor/bin/phpunit

# La misma suite en PHP 8.3
env TEST_FPM_BIN=/opt/homebrew/opt/php@8.3/sbin/php-fpm … /opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit

# Archivos del contrato
php contracts/v1/generate-fixtures.php --check
env GOTOOLCHAIN=local GOPROXY=off GOSUMDB=off go run -C contracts/v1/verify . ../fixtures/vectors.json

# Panel y dispositivos de confianza con Playwright (mismas variables TEST_*)
php tests/run-panel-tests.php all

# Formato, secretos y paquete
npm run format:check
php bin/check-secrets.php
php bin/build-release.php --output=/ruta/nueva/adelpos-license.tar.gz

# Marcas: sin pendientes de la etapa 3
git grep -n "PENDIENTE etapa" -- src bin templates
```

**Resultado de la verificación final (2026-11-17):**

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 432 pruebas, 28 135 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 432 pruebas, 28 135 aserciones, todas OK |
| `generate-fixtures.php --check` | 17 licencias, 17 casos negativos, 7 de revisión, 40 de fechas, 8 de bonificación, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes |
| Verificador de referencia en Go | OK en todos los casos |
| Playwright | Panel (con el ciclo comercial), sin internet y dispositivos de confianza OK; datos sintéticos eliminados |
| `npm run format:check` | Sin diferencias |
| `bin/check-secrets.php` | Sin hallazgos |
| `bin/build-release.php` | 153 archivos más `RELEASE.json` |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |
| Marcas `PENDIENTE etapa 3` | 0 |
| Contrato | SHA-256 `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb`, sin cambio |

---

# Avance — Etapa 4: transferencias y alertas

Especificación: [docs/ETAPA_4_TRANSFERENCIAS_Y_ALERTAS.md](docs/ETAPA_4_TRANSFERENCIAS_Y_ALERTAS.md). Fuente de verdad: el contrato V1.0, que no se modifica. Las decisiones del propietario para la etapa están en `DECISIONS.md`, sección 13.

El propietario pidió trabajar las fases 0 a 6 sin detenerse entre ellas, y aprobó al encargarla las propuestas V1.1 n.º 33, 34 y 35 tal como las escribe la especificación. Lo que el contrato o la especificación no resuelven se decide con el criterio más conservador y coherente con el contrato, se aplica y queda como propuesta V1.1 nueva (desde la n.º 36) en las consultas del cierre.

## Etapa 4 · Fase 0 — Verificación y corrección de la bonificación

Fecha: 2026-11-17. Estado: **cerrada**.

### E4-0.1 Estado de partida

| Comprobación | Resultado |
| --- | --- |
| Commit | `d45651a` «Etapa 3, Fase 9: panel y cierre de la etapa». Árbol limpio, salvo la especificación de esta etapa, que llegó sin versionar y se agrega en este commit. |
| PHPUnit, PHP 8.5.7 | 432 pruebas, 28 135 aserciones, todas OK (3 min 18 s) |
| PHPUnit, PHP 8.3.36 | 432 pruebas, 28 135 aserciones, todas OK. Se corrió en una copia limpia de `d45651a` (`git worktree`, con su propia copia de `vendor/`), porque una primera corrida empezó junto con los primeros cambios de esta fase y cargó código a medio editar. |
| `generate-fixtures.php --check` | Comprobado: 17 licencias, 17 casos negativos, 7 de revisión, 40 de fechas, 8 de bonificación, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes |
| Verificador de referencia en Go 1.25.5 | OK en todos los casos |
| Contrato | SHA-256 `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb`, sin cambio |

### E4-0.2 `DECISIONS.md`

- **Sección 9:** las propuestas n.º 23 a 32 llevan su estado: aprobadas (24, 25, 26, 29, 31 y 32), aprobadas con una regla para el contrato `_v2` (23 y 30) o sustituidas por su alternativa (27 y 28). Se agrega la tabla de las propuestas de la etapa 4 con las n.º 33, 34 y 35, **aprobadas**.
- **Sección 12:** las decisiones de la etapa 3 que aplicaban las n.º 27 y 28 quedan marcadas como sustituidas.
- **Sección 13, nueva:** las decisiones 1 a 6 del propietario para esta etapa, más la 7, la aprobación de las n.º 33 a 35.
- **Sección 14, nueva:** decisiones técnicas de la etapa 4, por fase.

### E4-0.3 Bonificación corregida (decisión 3)

```
valor_del_periodo(pago) = monto_cobrado + bonificación_aplicada_en_ese_pago

bonificación = Σ sobre cada periodo pagado que todavía no termina en el instante del nuevo pago:
               valor_del_periodo × segundos_no_consumidos ÷ segundos_del_periodo
```

- **`Application\PaidPeriods` (nueva):** reconstruye la cadena de periodos pagados que todavía corren. Parte del periodo vigente (`period_payment_id`). Si ese periodo todavía no empieza (renovación anticipada), el anterior termina donde él empieza y también cuenta; así hasta llegar a uno que ya empezó. El anterior es el pago que cubre hasta ese instante o, si ninguno, el primer periodo, que empieza en la primera activación.
- **`Domain\Credit::total()`:** cada parte con `Credit::remaining()` (segundos completos, tope en el periodo, redondeo de la mitad hacia arriba) y después la suma. Un periodo que no empieza cuenta completo.
- **El monto sugerido** sigue siendo `máximo(0, precio_nuevo − bonificación)`. Sin pago del periodo vigente se usa el precio del catálogo, como hasta ahora.
- **Pantalla de revisión:** una tabla con cada periodo que aporta (fechas, valor con lo cobrado y la bonificación aplicada, días sin usar y su parte) y la bonificación total. El historial guarda las partes (`credit_parts`).

### E4-0.4 Marcas `PENDIENTE etapa 4` y la fase que las resuelve

```sh
git grep -n "PENDIENTE etapa 4" -- src bin templates
```

| Archivo | Qué queda pendiente | Fase |
| --- | --- | --- |
| `src/Domain/Protocol.php:56` | Aceptar la acción `transfer` en el desafío y la petición de transferencia | 2 |
| `src/Http/ApiKernel.php:12` | Ruta `POST /v1/activations/transfer` | 2 |
| `src/Application/ActivationService.php:185` | Calcular `transfer_available` en `ACTIVATION_LIMIT` | 2 |
| `src/Application/OfflineService.php:311` | Las transferencias del propietario se registran con la vía `owner` (Fase 1), no consumen el autoservicio (Fase 3) y cuentan para la alerta de 12 meses (Fase 4) | 1, 3 y 4 |

Los pendientes de etapa 4 que `AVANCE.md` (E3-9.6) y `SCHEMA.md` (sección 9) registran fuera del código:

| Pendiente | Fase |
| --- | --- |
| `activation_challenges.action` sin `transfer` | 1 (esquema) y 2 (protocolo) |
| `license_transfers` solo con las transferencias del panel | 1 |
| Alertas del panel | 1 (esquema) y 4 (panel) |
| `transfer` en `openapi.yaml` | 5 |
| Tabla consolidada de propuestas V1.1 para el contrato `_v2` | 6 |

### E4-0.5 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Unit/CreditTest.php` | +1 (3 en total) | `Credit::total()`: renovación anticipada (116.13 + 900.00), cada parte redondeada por separado (dos medios centavos son 2), sin periodos; el valor máximo de un periodo y la duración máxima |
| `tests/Integration/PlanChangeTest.php` | +4 (12 en total) | **Renovación anticipada con subida de plan:** 4 días del periodo en curso más el mes pagado por adelantado, 1,016.13, y el periodo nuevo desde la fecha de pago. **Segunda subida sobre un periodo pagado con bonificación:** vale 693.55 + 206.45 = 900.00 y bonifica 435.48 (con solo lo cobrado habrían sido 335.59). **Combinación:** 174.19 + 900.00 = 1,074.19, y el 20 de abril solo cuenta el mes renovado (780.00). **Cadenas poco comunes:** pago anterior a la activación (el periodo cuenta completo), periodo anterior sin pago (sin sugerencia) y bonificación mayor que el máximo (rechazada). Las pruebas existentes leen la bonificación de sus partes |
| `tests/Unit/ContractFilesTest.php` | — | Los 11 casos `credits` se reproducen al centavo con `Credit::total()`, y en cada periodo el valor es lo cobrado más la bonificación aplicada |
| `tests/commercial-panel.cjs` | — | La vista previa del cambio de plan muestra los dos periodos que aportan (el alta de 0.00 y el trimestre renovado por adelantado) y la bonificación de 1,500.00 |

Los montos esperados se calcularon a mano, por separado, y están escritos en las pruebas y en el generador con su cuenta.

### E4-0.6 Reglas comprobadas quitándolas una a la vez

Se quitaron **14 reglas** con `PlanChangeTest`, `CreditTest` y `ContractFilesTest`:

| Regla | Resultado |
| --- | --- |
| El valor del periodo suma la bonificación aplicada | Detectada |
| Un periodo que no empieza cuenta completo (tope en el periodo) | Detectada |
| Una renovación anticipada suma el periodo anterior | Detectada |
| El anterior es el pago que cubre hasta el inicio | Detectada |
| Sin ese pago, el primer periodo (alta o conversión sin fechas) | Detectada |
| El primer periodo empieza en la primera activación | Detectada |
| Cada parte se redondea por separado | Detectada |
| Solo cuentan los periodos que no terminan | **No detectada:** la condición nunca podía fallar. Todo periodo de la cadena termina después del pago (el vigente, porque un pago posterior a su vencimiento es una renovación; cada anterior, porque termina donde empieza uno futuro). Se quitó del código y se dejó la explicación en un comentario |
| Solo una renovación anticipada busca el periodo anterior | Detectada (pago anterior a la activación) |
| La bonificación no pasa del monto máximo | Detectada |
| Un periodo anterior sin pago deja sin sugerencia | Detectada |
| Valor máximo de un periodo | Detectada |
| Duración máxima de un periodo | Detectada |
| Lo sugerido descuenta la bonificación total | Detectada |

### E4-0.7 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 437 pruebas, 28 203 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 437 pruebas, 28 203 aserciones, todas OK |
| `generate-fixtures.php --check` | 17 licencias, 17 casos negativos, 7 de revisión, 40 de fechas, **11 de bonificación**, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes |
| Verificador de referencia en Go | Sin cambios en lo que verifica; OK |
| Playwright | Panel (con el ciclo comercial), sin internet y dispositivos de confianza OK; datos sintéticos eliminados |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

Una corrida detenida a mano dejó una base sintética `adelpos_license_test_*` sin limpiar; se eliminó. No quedan bases ni usuarios de prueba.

### E4-0.8 Plan de la etapa

| Fase | Migración | Contenido |
| --- | --- | --- |
| 1 | `008` | `license_transfers` con vía, estado y confirmación, y una sola pendiente por licencia en la base; `license_alerts` con una abierta por tipo y licencia; desafío `transfer` en la base |
| 2 | — | `POST /v1/activations/transfer`, `transfer_available` y `TRANSFER_LIMIT` |
| 3 | — | Confirmación por `refresh`, `deactivate` y sin internet; liberación manual |
| 4 | — | Alertas en la barra superior y en el resumen; transferencias en el detalle |
| 5 | — | `openapi.yaml`, archivos de prueba, verificador Go y `contracts/v1/README.md` |
| 6 | — | Playwright, documentación, tabla consolidada de propuestas V1.1 y paquete |

---

## Etapa 4 · Fase 1 — Modelo de datos

Fecha: 2026-11-17. Estado: **cerrada**.

### E4-1.1 Qué cambió

- **Migración `008_transferencias_y_alertas.sql`:**
  - `license_transfers` gana la vía (`self_service` u `owner`), el estado (`pending` o `confirmed`), el instante y la forma de la confirmación, y el administrador y el motivo de una liberación manual. Una sola de autoservicio pendiente por licencia, garantizada por un índice único. Las filas existentes quedan como del propietario, confirmadas al crearse.
  - `license_alerts`, nueva: tipo (`transfer_blocked` o `frequent_transfers`), licencia, creación, último caso, número de veces, detalle y revisión. Una abierta por tipo y licencia, garantizada por un índice único.
  - El desafío admite la acción `transfer`, sin activación.
- **`Application\Transfers` (nueva):** `recordOwner()` registra las transferencias del propietario con la vía `owner`, ya confirmadas. La usa `OfflineService` en la transferencia sin internet con destino y en «recuperar plaza».
- **`bin/grants.php`:** permisos por columna para las dos tablas; sin `DELETE`.
- **Etiquetas de auditoría** de la etapa: transferencia por autoservicio, bloqueada, confirmada y liberada a mano; alerta revisada; transferencia en línea.
- **`SCHEMA.md`:** 34 tablas, la tabla de transferencias y sus columnas, `license_alerts`, permisos y defensas finales.

### E4-1.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/TransferModelTest.php` (nueva) | 5 | **Una sola pendiente por licencia** en la base, independiente por licencia, sin chocar con las del propietario y libre otra vez al confirmarse; una activación sale una sola vez. **Vías y estados:** 8 combinaciones válidas y 27 rechazadas por las restricciones, más el destino de otra licencia, que rechaza la llave foránea (vía, estado y forma desconocidos; del propietario sin administrador, motivo o aceptación, pendiente o confirmada de otra forma; de autoservicio con administrador, motivo o aceptación, sin destino o como del propietario; pendiente con datos de confirmación; confirmada sin instante, sin forma o antes de crearse; liberación sin quién o sin motivo; origen igual al destino; destino de otra licencia). **Una alerta abierta por tipo y licencia**, otra después de revisar, y 7 alertas inválidas. **Permisos** de la cuenta de la aplicación. **Desafío** `transfer` sin activación |
| `InitialSchemaTest` | +1 | Una transferencia registrada antes de la `008` queda con la vía `owner`, confirmada en su creación y sin ocupar el lugar de la pendiente. La lista de migraciones y el número de tablas incluyen la `008` |
| `OfflineTest` | — | La transferencia sin internet con destino y «recuperar plaza» quedan con la vía `owner`, confirmadas, con su administrador, motivo y aceptación |

### E4-1.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **36 reglas** de la migración, de los permisos y de `Transfers`. **Tres no se detectaban** en la primera pasada:

- **Las listas cerradas de vías, de estados y de acciones del desafío.** Las condiciones por rama nombraban cada valor (`via='self_service'`, `state='confirmed'`, `action IN ('refresh','deactivate')`), así que ya rechazaban cualquier otro: la restricción de la lista sobraba. Se reescribieron las ramas comparando con `<>` contra el otro caso, como en la `001` (decisión 4 de la fase). Así las listas se detectan.
- **El estado desconocido** seguía sin detectarse: la prueba solo lo intentaba sin datos de confirmación, y otra regla lo rechazaba. Se agregó el caso con todos los datos.

Las 36 se detectan ahora: la pendiente única, las 2 listas de la transferencia, las 5 condiciones de una del propietario, las 5 de una de autoservicio, las 8 de la confirmación y la liberación manual, la conversión de las filas existentes, la alerta abierta única y sus 6 restricciones, las 3 del desafío, los 2 permisos por columna y que las del propietario nacen confirmadas.

### E4-1.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.5.7 | 443 pruebas, 28 282 aserciones, todas OK |
| PHPUnit, PHP 8.3.36 | 443 pruebas, 28 282 aserciones, todas OK |
| Playwright | Panel, sin internet y dispositivos de confianza OK |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |


---

## Etapa 4 · Fase 2 — Transferencia por autoservicio (contrato §8.4)

Fecha: 2026-11-17. Estado: **cerrada**.

**Versiones de PHP desde esta fase.** A mitad de la etapa el propietario pidió correr en cada fase la suite completa **solo en PHP 8.3** (la versión del VPS), y PHP 8.5 una sola vez en el cierre (Fase 6), junto con la verificación final. Playwright, solo en las fases que cambian el panel y en el cierre. Las fases 0 y 1 se corrieron en las dos versiones.

### E4-2.1 Qué cambió

- **`Protocol`:** la acción `transfer` en el desafío (sin activación) y la petición de transferencia, con los mismos campos que activar. Se quitó su marca `PENDIENTE etapa 4`.
- **`ApiKernel`:** la ruta `POST /v1/activations/transfer`. Se quitó su marca.
- **`ActivationService::transfer()`**, con las reglas en el orden de la especificación: código inexistente, retirado o de otro producto (`404`); revocada (`403`); la misma instalación (su revisión vigente); sin activación vigente (activación normal, propuesta n.º 33); con una pendiente (`409 TRANSFER_LIMIT` y la alerta); si no, la transferencia. La búsqueda del código es la misma que la de activar.
- **`transfer_available`** en `ACTIVATION_LIMIT`: `true` si no hay una transferencia por autoservicio pendiente. Se quitó su marca.
- **`Transfers::selfService()`:** cierre `revoked` / `transferred` de la anterior, activación nueva con `LicenseActivator::attach()` (sin tocar fechas), registro `self_service` / `pending` y auditoría, en una transacción.
- **`Alerts::transferBlocked()`:** una alerta abierta por licencia; cada intento suma uno a su contador y actualiza su detalle.
- **`openapi.yaml`:** la ruta, la acción `transfer`, `TRANSFER_LIMIT` y ejemplos de `transfer_available` en los dos valores.

### E4-2.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/SelfServiceTransferTest.php` (nueva) | 8 | **Cada tipo de licencia:** prueba vigente y vencida, suscripción vigente, en tolerancia y vencida, y perpetua. La licencia queda idéntica (fechas al microsegundo, derechos y versión), la computadora nueva firma las mismas fechas y derechos, la anterior recibe su cierre con las mismas fechas y la transferencia queda pendiente. **Revisiones:** el cierre de la anterior (2) y la nueva (3), y la anterior conserva su cierre al volver a consultar. **Lo que no es transferencia:** sin activación vigente (primer periodo y, después de liberar, activación sin cambiar fechas), la misma instalación, revocada, y código inexistente, mal formado, retirado o de otro producto con la misma respuesta. **`TRANSFER_LIMIT`:** respuesta exacta, desafío consumido, reintento idéntico, una sola alerta con su detalle y su contador (3 intentos, de otra computadora y de la anterior). **`transfer_available`** verdadero y falso. **Reintentos, conflictos, desafío de otra acción, prueba con otra llave y límite compartido por código**; el código no se guarda. **Concurrencia:** dos transferencias simultáneas (gana una, la otra recibe `TRANSFER_LIMIT`) y una transferencia contra la desactivación de la anterior (las dos terminan bien y el resultado es coherente con su orden) |
| `ProtocolTest` | — | `transfer` con los mismos campos que activar; su desafío sin activación; transferir con activación o sin llave se rechaza |
| `ActivationsTest`, `HttpApiTest` | — | `transfer_available` es `true` sin transferencia pendiente; la ruta de transferir existe (`400` con un cuerpo vacío) y una desconocida responde `404` |
| `ContractFilesTest` | — | La ruta en el OpenAPI, sus códigos HTTP y 7 ejemplos nuevos que cumplen su esquema (24 en total) |
| `StageClosureTest`, `AuditLabelsTest` | — | Queda una marca `PENDIENTE etapa 4` (la alerta de 12 meses, Fase 4); `activation.transfer` tiene etiqueta |

Las dos pruebas de concurrencia se corrieron tres veces seguidas, sin fallas.

### E4-2.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **20 reglas**, todas detectadas: la búsqueda compartida del código con `REVOKED`; la misma instalación; la activación normal sin activación vigente; `TRANSFER_LIMIT` con una pendiente; la negativa guardada que consume el desafío; la alerta y su auditoría; la alerta única, su contador, su último instante y las computadoras que lo intentaron; la anterior transferida y su cierre firmado; las fechas sin cambio; la transferencia pendiente; `transfer_available`; el límite por código al transferir; el desafío sin activación y la ruta. Una primera versión de la mutación «queda pendiente» rompía la sentencia en lugar de quitar la regla; se repitió registrándola como confirmada.

### E4-2.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | 451 pruebas, 28 542 aserciones, todas OK |
| PHPUnit, PHP 8.5.7 | No se corrió (se corre en el cierre, Fase 6) |
| Playwright | No se corrió: la fase no cambia el panel |
| `generate-fixtures.php --check` y verificador Go | Sin cambios; OK |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

---

## Etapa 4 · Fase 3 — Confirmación y liberación manual

Fecha: 2026-11-17. Estado: **cerrada**.

### E4-3.1 Qué cambió

- **`Transfers::confirm()`:** la computadora anterior confirma su transferencia pendiente cuando se autentica con su llave y recibe su cierre: `refresh` o `deactivate` en línea (`ActivationService`), o la aprobación de su `.licreq` de `renew` o `deactivate` (`OfflineService`, propuesta n.º 34). El contador vuelve a 0. Es idempotente y se audita.
- **`Transfers::release()`:** liberación manual por el superadministrador, con motivo y nueva autenticación dentro del servicio (propuesta n.º 35). La transferencia queda `confirmed` / `manual` con quién y por qué, en la auditoría. Ruta del panel `POST /admin/licenses/{id}/transfer-release`.
- **Panel:** sección «Transferencias» en el detalle de la licencia (pendiente, historial y «Liberar el contador»), y aviso de liberación.
- **`App`:** la autenticación y las operaciones se arman antes que las transferencias, que ahora las usan.

### E4-3.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/TransferConfirmationTest.php` (nueva) | 5 | **Las cuatro formas de confirmar** (`refresh`, `deactivate`, `renew` y `deactivate` sin internet): la transferencia queda confirmada con su forma y su instante, la anterior recibe su cierre `transferred`, la confirmación se audita y después es posible otra transferencia. **Lo que no confirma:** la consulta de la computadora nueva y una llave ajena; una segunda consulta o desactivación de la anterior no cambia nada. **Liberación manual:** el operador y la cuenta de consulta se rechazan sin gastar su confirmación de identidad; sin motivo, con contraseña o código incorrectos se rechaza; con todo, queda `manual` con quién, motivo y auditoría; repetir la operación no vuelve a liberar y otra operación recibe `409`; AD-EL POS vuelve a transferir. **Las del propietario no consumen el autoservicio.** **Concurrencia:** confirmación contra un intento de transferencia, con resultado coherente en los dos órdenes |
| `tests/TransferScenario.php` (nuevo) | — | Rasgo con el escenario común de las pruebas de transferencia, que antes estaba dentro de `SelfServiceTransferTest` |
| `SelfServiceTransferTest` | — | La consulta de la computadora anterior ahora confirma: se comprueba pendiente antes y confirmada con `refresh` después |

### E4-3.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **18 reglas**. **Tres no se detectaban** en la primera pasada:

- «Solo confirma una activación transferida» y «solo la pendiente que sale de esa activación» se cubrían entre sí. Se quitó la primera, que sobraba (decisión 6 de la fase), y la segunda quedó vigilada por la consulta de la computadora nueva.
- «Solo el superadministrador libera» se comprueba dos veces. La prueba ahora exige que otra cuenta se rechace antes de pedir su identidad (sin evento `session.reauth…`), que es lo que protege la primera comprobación.
- Una mutación («quién y motivo») no cambiaba nada (`CONCAT(?, '')`); se repitió con tres mutaciones reales: quién la liberó, el motivo y la forma `manual`.

Las 18 se detectan ahora.

### E4-3.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | 456 pruebas, 28 688 aserciones, todas OK |
| PHPUnit, PHP 8.5.7 | No se corrió (se corre en el cierre, Fase 6) |
| Playwright | Panel, sin internet y dispositivos de confianza OK (la fase cambia el detalle de la licencia) |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

---

## Etapa 4 · Fase 4 — Alertas en el panel (decisión 4)

Fecha: 2026-11-17. Estado: **cerrada**.

### E4-4.1 Qué cambió

- **`Alerts::frequentTransfers()`:** después de cada transferencia (de autoservicio o del propietario, con destino o «recuperar plaza»), cuenta las de la licencia en los 12 meses de calendario anteriores, en la zona del cliente, con el inicio incluido (propuesta n.º 37); con dos o más, abre la alerta o suma un caso. Se quitó la última marca `PENDIENTE etapa 4` (`OfflineService`).
- **`CalendarPeriod::monthsBefore()`:** «12 meses antes» con las reglas de §5.1.
- **`Alerts::review()`:** «Marcar como revisada», para el operador y el superadministrador, con quién y cuándo en la alerta y en la auditoría.
- **Panel:** botón de notificaciones en la barra superior, con el número sin revisar y las más recientes; pantalla «Alertas» con filtro; sección «Alertas» en el resumen; alertas de la licencia en su detalle. Cada una enlaza a su licencia.
- **Detalle de la licencia:** el historial de transferencias, la pendiente y la liberación manual ya quedaron en la Fase 3 (punto 4 de esta fase).

### E4-4.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/AlertsTest.php` (nueva) | 6 | **Creación de cada tipo:** el intento bloqueado, y las transferencias frecuentes en la segunda transferencia (una sola no basta), con su detalle (cuántas, inicio de la ventana, zona y vías) y la auditoría que la nombra. **Una abierta con su contador** (3 transferencias: 2 casos) y **una nueva después de revisar**, para los dos tipos. **Límite exacto de los 12 meses en la zona del cliente** (Tijuana, con cambio de horario entre los dos años): el instante exacto cuenta, un microsegundo después ya no, y una transferencia que en UTC quedaría fuera entra en la zona del cliente. **Las del propietario cuentan** («recuperar plaza» antes y después de una de autoservicio). **Permisos para revisar:** la cuenta de consulta no puede, el operador sí, queda quién y cuándo y la auditoría; repetir la operación no cambia nada y revisar dos veces se rechaza. **Número sin revisar en la barra:** la plantilla muestra el número y las alertas recientes, y no muestra número sin alertas; la lista empieza por las sin revisar y filtra por estado y tipo |
| `CalendarPeriodTest` | +1 | 12 meses antes: horario de verano en un año y estándar en otro, 29 de febrero, hora inexistente, hora repetida, microsegundos y límites |
| `ViewTest` | +1 | Los textos de las dos alertas, con la ventana en la zona del cliente |
| `StageClosureTest` | — | Ya no queda ninguna marca `PENDIENTE etapa 4` |

### E4-4.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **18 reglas**: dos o más transferencias; el inicio exacto de la ventana; la zona del cliente; los 12 meses; las del propietario; confirmadas y pendientes; la evaluación después de cada transferencia de autoservicio y del propietario; quién puede revisar, quién revisó, la auditoría y una sola revisión; el resumen solo con las sin revisar; la lista con las sin revisar primero y el filtro de revisadas; el número de la barra solo con alertas; el mismo día y hora locales en `monthsBefore`, y la ventana mostrada en la zona del cliente. **Todas se detectan.** Tres mutaciones se rehicieron porque no probaban la regla: dos rompían la sintaxis de PHP y una elegía al administrador por fecha de alta, que es la misma para todos con el reloj fijo.

La primera corrida completa encontró una prueba de la Fase 3 que esperaba cero alertas en la carrera entre una confirmación y una transferencia: cuando gana la confirmación, la licencia suma dos transferencias y ahora se abre, correctamente, la alerta de transferencias frecuentes. La prueba cuenta desde entonces solo las alertas de intento bloqueado, y se corrió tres veces seguidas sin fallas.

### E4-4.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | 464 pruebas, 28 867 aserciones, todas OK |
| PHPUnit, PHP 8.5.7 | No se corrió (se corre en el cierre, Fase 6) |
| Playwright | Panel, sin internet y dispositivos de confianza OK, con la barra superior nueva en todas las pantallas. Los recorridos de las alertas se agregan en la Fase 6 |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

---

## Etapa 4 · Fase 5 — Archivos del contrato y verificador

Fecha: 2026-11-17. Estado: **cerrada**.

### E4-5.1 Qué cambió

| Archivo | Cambio |
| --- | --- |
| `openapi.yaml` | Ruta `POST /v1/activations/transfer` con sus respuestas y errores (`TRANSFER_LIMIT` incluido), acción `transfer` en el desafío, `transfer_available` en los dos valores y ejemplos (desde la Fase 2). En esta fase: `refresh` y `deactivate` confirman la transferencia pendiente |
| `fixtures/` | `licenses`: de 17 a **20** (la revisión previa, el cierre `transferred` y la revisión nueva de una transferencia por autoservicio). `revision_cases`: de 7 a **10**. `credits`: los 11 de la Fase 0. Cada licencia y cada caso de revisión nombran la instalación que los verifica |
| `verify/main.go` | Verifica cada licencia y cada caso de revisión con su instalación |
| `contracts/v1/README.md` | Flujo de la transferencia desde AD-EL POS y las cifras nuevas |

### E4-5.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `ContractFilesTest` | +1 | Las tres licencias de la transferencia: mismas fechas, plan, cupos, módulos y titular; la anterior con su activación y su cierre `transferred` (revisión 2); la nueva en otra activación y otra instalación (revisión 3), en el mismo instante; y sus tres casos de revisión. Cada licencia va a la instalación que la verifica. El verificador en Go acepta 20 licencias y 10 casos de revisión |
| `HttpApiTest` | +1 | La transferencia por HTTP real, con cada respuesta validada contra el OpenAPI |

### E4-5.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **10 reglas**, todas detectadas: en el generador (cambiándolo y regenerando los archivos antes de correr las pruebas), el cierre `transferred`, las fechas de la nueva, la otra instalación, el número de revisión mayor y la instalación de cada caso; en el verificador en Go, la instalación de cada licencia y de cada caso de revisión; y en el OpenAPI, `TRANSFER_LIMIT` en la ruta, la acción `transfer` del desafío y la petición de transferir igual a la de activar.

### E4-5.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | 466 pruebas, 28 983 aserciones, todas OK |
| PHPUnit, PHP 8.5.7 | No se corrió (se corre en el cierre, Fase 6) |
| Playwright | No se corrió: la fase no cambia el panel |
| `generate-fixtures.php --check` | 20 licencias, 17 casos negativos, 10 de revisión, 40 de fechas, 11 de bonificación, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes |
| Verificador de referencia en Go | OK en todos los casos |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

---

## Etapa 4 · Fase 6 — Panel y cierre

Fecha: 2026-11-17. Estado: **cerrada**.

### E4-6.1 Cifras por fase

| Fase | Commit | Pruebas | Aserciones | PHP de la suite | Reglas quitadas una a la vez |
| --- | --- | --- | --- | --- | --- |
| Partida (etapa 3) | `d45651a` | 432 | 28 135 | 8.5.7 y 8.3.36 | — |
| 0 — Verificación y bonificación | `4b178fc` | 437 | 28 203 | 8.5.7 y 8.3.36 | 14 |
| 1 — Modelo de datos | `e61aa05` | 443 | 28 282 | 8.5.7 y 8.3.36 | 36 |
| 2 — Transferencia por autoservicio | `e2661ae` | 451 | 28 542 | 8.3.36 | 20 |
| 3 — Confirmación y liberación manual | `3f07a19` | 456 | 28 688 | 8.3.36 | 18 |
| 4 — Alertas en el panel | `bbb943e` | 464 | 28 867 | 8.3.36 | 18 |
| 5 — Archivos del contrato | `17201e4` | 466 | 28 983 | 8.3.36 | 10 |
| 6 — Panel y cierre | este commit | **466** | **28 983** | **8.3.36 y 8.5.7** | — (Playwright) |

Playwright corrió en las fases que cambiaron el panel (0, 1, 3 y 4) y en este cierre. Desde la Fase 2, por indicación del propietario, la suite de cada fase se corrió solo en PHP 8.3 (la versión del VPS), y PHP 8.5 una vez, aquí.

La etapa cierra con **34 pruebas más** que la etapa 3 (466 contra 432), en **PHP 8.3.36 y PHP 8.5.7**. Se quitaron **116 reglas**, una a la vez, y todas quedaron vigiladas por una prueba. En la primera pasada **siete no se detectaban**, por tres motivos, y cada uno se corrigió en su fase:

- **Comprobaciones que no podían fallar** (una en la Fase 0): se quitaron del código, con la explicación en un comentario.
- **Reglas que otra cubría** (cinco: las listas cerradas de vías, estados y acciones en la Fase 1, y «activación transferida» y «origen de la pendiente» en la Fase 3): se reescribieron para que cada regla dependa de una sola condición. A la de estados le faltaba además un caso en la prueba (un estado desconocido con todos los datos de confirmación).
- **Un caso que faltaba en la prueba** (el rol que se revisa antes de pedir la identidad, en la Fase 3): se agregó.

Cinco mutaciones se rehicieron porque no quitaban la regla (rompían la sintaxis o no cambiaban nada); con la versión correcta se detectaron.

### E4-6.2 Pruebas nuevas y sustituidas

Ninguna prueba se eliminó sin sustituto.

| Fase | Nuevas | Sustituidas o con aserciones cambiadas | Motivo |
| --- | --- | --- | --- |
| 0 | 1 en `CreditTest`, 4 en `PlanChangeTest` | Los casos `credits` del contrato y las aserciones de la bonificación de `PlanChangeTest` y de Playwright | La bonificación suma todos los periodos pagados (decisión 3) |
| 1 | `TransferModelTest` (5), 1 en `InitialSchemaTest` | Lista de migraciones y número de tablas de `InitialSchemaTest`; 2 aserciones de `OfflineTest` | Migración `008` |
| 2 | `SelfServiceTransferTest` (8) | `transfer_available` es `true` en `ActivationsTest` y `HttpApiTest`; `transfer` deja de ser inválido en `ProtocolTest` y `ActivationsTest`; marcas de `StageClosureTest`; ejemplos del OpenAPI | La transferencia existe |
| 3 | `TransferConfirmationTest` (5) | `SelfServiceTransferTest` comprueba la confirmación al consultar | La consulta de la anterior confirma |
| 4 | `AlertsTest` (6), 1 en `CalendarPeriodTest`, 1 en `ViewTest` | `TransferConfirmationTest` cuenta solo las alertas de intento bloqueado; marcas de `StageClosureTest` | La alerta de transferencias frecuentes |
| 5 | 1 en `ContractFilesTest`, 1 en `HttpApiTest` | Cifras de los archivos del contrato y del verificador Go | 3 licencias y 3 casos de revisión nuevos |
| 6 | `tests/transfers-panel.cjs` (Playwright), `tests/panel-api.php` | — | Recorrido de transferencias y alertas |

### E4-6.3 Qué se hizo en esta fase

- **Playwright:** `tests/transfers-panel.cjs` simula a AD-EL POS por la API (`tests/panel-api.php`) y recorre: la transferencia por autoservicio y su reflejo en el detalle; el intento bloqueado con su alerta en la barra superior, su menú y el resumen; marcar como revisada; la liberación manual del contador con nueva autenticación; y la alerta de transferencias frecuentes en «Alertas», con su filtro, también en el teléfono.
- **Marcas:** cero `PENDIENTE etapa 4`. Queda una de la etapa 5 (diseño final de las constancias).
- **Documentos:** `README.md`, `ARCHITECTURE.md` (sección 12 nueva, «Transferencias y alertas»), `SCHEMA.md`, `SECURITY.md` (con la limitación conocida de la computadora anterior sin internet), `OPERATIONS.md` (cómo atender cada alerta y cuándo liberar el contador), `TEST_PLAN.md` y `contracts/v1/README.md`.
- **`DECISIONS.md`:** sección 13 (decisiones del propietario), sección 9 con las propuestas n.º 33 a 37, sección 14 y 16 con las decisiones técnicas de cada fase, y **sección 15: la tabla consolidada y final de las propuestas V1.1, de la n.º 1 a la n.º 37**, con el texto de cada regla tal como quedó implementada y su estado.
- **Paquete de despliegue:** generado y revisado: 160 archivos más `RELEASE.json` (eran 153). Los 7 nuevos son la migración `008`, `Alerts`, `Transfers`, `PaidPeriods` y las plantillas `alerts.php`, `alert-item.php` y `license-transfers.php`. No incluye pruebas, archivos de prueba del contrato, llaves, configuración local ni `var/`; su SHA-256 verifica.

### E4-6.4 Consultas al propietario

Se trabajaron las fases 0 a 6 sin detenerse, como se pidió. Nada obligó a modificar el contrato, ninguna prueba se hizo pasar debilitando una regla y no hizo falta ninguna acción irreversible ni fuera del repositorio.

**Propuestas V1.1 nuevas** (pendientes de su respuesta; las dos se pueden revertir sin tocar el contrato):

| N.º | Sección | Qué no queda definido | Criterio aplicado | Alternativa |
| --- | --- | --- | --- | --- |
| 36 | §8.4, §8.7 | Un código retirado de una licencia revocada. La especificación pone «retirado → `LICENSE_NOT_FOUND`» antes que «revocada → `REVOKED`», pero revocar retira el código vigente, así que `REVOKED` nunca llegaría | `REVOKED`, igual que `activate` desde la etapa 2: mismo código, misma respuesta en las dos rutas | `LICENSE_NOT_FOUND` para los códigos que se retiraron antes de revocar, por un reemplazo de código |
| 37 | §8.4, regla 5 | Si una transferencia hecha exactamente 12 meses antes (mismo día y hora local del cliente) cuenta para la alerta | Sí: la ventana incluye su inicio. Avisar de más cuesta menos que no avisar | Ventana sin su instante inicial |

**Decisiones que van más allá de la especificación:**

| # | Decisión | Por qué | Cómo revertirla |
| --- | --- | --- | --- |
| J | El «historial de la licencia» de una transferencia es su registro en `license_transfers` (la sección «Transferencias» del detalle) y la auditoría; no se escribe en `license_changes` | `license_changes` es el historial comercial, una fila por versión de los derechos; la transferencia no cambia derechos, y subir la versión haría fallar los formularios abiertos del panel. Las transferencias del propietario tampoco escribían ahí | Escribir también en `license_changes`, subiendo `row_version` |
| K | En una renovación anticipada sobre una licencia emitida antes de la etapa 3 (sin pago de alta), el periodo anterior no tiene valor conocido: no hay monto sugerido y se escribe a mano | No se sabe qué plazo cubría ni cuánto se cobró. No existen licencias así | Usar el precio del catálogo del plan y del periodo actual |
| L | La liberación manual pide la identidad dentro del servicio (no solo en el panel), y rechaza a otra cuenta antes de pedírsela | La regla no depende de la pantalla y no gasta el código de otra cuenta | Pedirla solo en el panel, como las operaciones forzadas anteriores |
| M | Las recuperaciones del propietario dejan de repetirse en el apartado sin internet del detalle: están en «Transferencias», con su motivo y quién la hizo | Un solo historial de transferencias | Volver a mostrarlas en los dos lugares |
| N | Además del botón de la barra y del resumen, «Alertas» está en la navegación lateral y en el detalle de cada licencia; marcar como revisada vuelve a la pantalla de donde se pidió | Encontrar y atender las alertas sin buscar | Quitar la entrada de la navegación |
| O | En la alerta de transferencias frecuentes, el contador es el número de veces que se repitió la situación mientras estuvo abierta (una por transferencia), y el detalle guarda cuántas hay en la ventana y las 20 más recientes | La especificación define el número de intentos solo para el intento bloqueado | Contar otra cosa, por ejemplo solo las de autoservicio |

**Observaciones:**

- **Partida en PHP 8.3.** Una primera corrida empezó junto con los primeros cambios de la Fase 0 y cargó código a medio editar. Se repitió en una copia limpia de `d45651a` (`git worktree` con su propia copia de `vendor/`): 432 pruebas OK.
- **Datos de prueba.** Una corrida detenida a mano (Fase 0) dejó una base `adelpos_license_test_*`, y dos mutaciones de la Fase 4 que rompían la sintaxis dejaron otras 12 con sus usuarios: el error ocurría al armar el escenario, después de crear la base y antes de que la prueba pudiera limpiarla. Se eliminaron las 13 y sus usuarios; no tenían carpetas de llaves. En `/private/tmp/` queda la carpeta `adelpos-license-stack-b9d1a4a88869`, de una corrida con Nginx del 17 de noviembre a las 06:22, anterior a esta etapa. No se tocó: no la creó esta etapa. Tiene una llave TLS autofirmada de prueba; se puede borrar.
- **Límite de confirmaciones de identidad en Playwright.** El recorrido completo del panel usa una sola cuenta, y con la liberación manual pasa de 10 confirmaciones en 15 minutos. El recorrido reinicia ese contador en la base sintética (`DECISIONS.md`, sección 16); el límite del servidor no cambió.

### E4-6.5 Criterios de aceptación

| Criterio | Estado | Evidencia |
| --- | --- | --- |
| La bonificación suma lo no consumido de todos los periodos pagados, calculado sobre su valor completo, y queda cubierta con casos exactos | Cumplido | `CreditTest`, `PlanChangeTest`, 11 casos `credits` |
| La transferencia por autoservicio cumple §8.4 con las reglas de la especificación, y nunca cambia las fechas | Cumplido | `SelfServiceTransferTest`, `HttpApiTest` |
| `TRANSFER_LIMIT` y `transfer_available` son reales y están probados, con concurrencia | Cumplido | `SelfServiceTransferTest` (dos carreras), `TransferConfirmationTest` (una) |
| La confirmación funciona por las tres formas, más la liberación manual auditada | Cumplido | `TransferConfirmationTest` |
| Las alertas aparecen en el resumen y en la barra superior, sin duplicarse, y se marcan como revisadas | Cumplido | `AlertsTest`, `TransferModelTest`, Playwright |
| `openapi.yaml`, los archivos de prueba y el verificador Go cubren la transferencia | Cumplido | `ContractFilesTest`, verificador Go |
| Tabla consolidada de propuestas V1.1 lista para el contrato `_v2` | Cumplido | `DECISIONS.md`, sección 15 (n.º 1 a 37) |
| Cero `PENDIENTE etapa 4`; pasan la suite en PHP 8.5 y 8.3, Playwright, secretos, formato y paquete | Cumplido | E4-6.7 |
| El contrato no se modificó | Cumplido | `StageClosureTest` (SHA-256) |

### E4-6.6 Pendientes para la etapa 5

- **Pantallas definitivas** del panel: también las del ciclo comercial, las transferencias y las alertas (las de esta etapa son mínimas), y el diseño final de las constancias, que podrían incluir los pagos y las transferencias.
- **`limit_req` de Nginx** para la API.
- **Despliegue en `licensing.sicrat.com`** con `APP_ENV=production` y `LICENSE_ENVIRONMENT=test`, la migración `008` y la tarea diaria.
- **Contrato `_v2`:** lo redacta el propietario con la tabla de `DECISIONS.md`, sección 15. Cuando llegue, conviene repasar las referencias a «V1.0» en `contracts/v1/`, `README.md` y los documentos, y cerrar en el código lo que el `_v2` decida sobre las propuestas n.º 36 y 37.

**Sin etapa asignada:** avisos a los clientes por cambios del catálogo; avisos por correo de las alertas (la decisión 4 los excluye por ahora); pasarela de pagos, facturación e impuestos.

### E4-6.7 Comandos para reproducir la verificación

```sh
# Suite completa contra MySQL 8.0.46 aislado, con las variables TEST_* de E2-9.7 (en PHP 8.3, la del VPS)
env TEST_FPM_BIN=/opt/homebrew/opt/php@8.3/sbin/php-fpm … /opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit

# La misma suite en PHP 8.5
php vendor/bin/phpunit

# Archivos del contrato
php contracts/v1/generate-fixtures.php --check
env GOTOOLCHAIN=local GOPROXY=off GOSUMDB=off go run -C contracts/v1/verify . ../fixtures/vectors.json

# Panel, transferencias, alertas y dispositivos de confianza con Playwright (mismas variables TEST_*)
php tests/run-panel-tests.php all

# Formato, secretos y paquete
npm run format:check
php bin/check-secrets.php
php bin/build-release.php --output=/ruta/nueva/adelpos-license.tar.gz

# Marcas: sin pendientes de la etapa 4
git grep -n "PENDIENTE etapa" -- src bin templates
```

**Resultado de la verificación final (2026-11-17):**

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | 466 pruebas, 28 983 aserciones, todas OK |
| PHPUnit, PHP 8.5.7 | 466 pruebas, 28 983 aserciones, todas OK |
| `generate-fixtures.php --check` | 20 licencias, 17 casos negativos, 10 de revisión, 40 de fechas, 11 de bonificación, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes |
| Verificador de referencia en Go | OK en todos los casos |
| Playwright | Panel (con el ciclo comercial, las transferencias y las alertas), sin internet y dispositivos de confianza OK; datos sintéticos eliminados |
| `npm run format:check` | Sin diferencias |
| `bin/check-secrets.php` | Sin hallazgos |
| `bin/build-release.php` | 160 archivos más `RELEASE.json` |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |
| Marcas `PENDIENTE etapa 4` | 0 (queda 1 de la etapa 5) |
| Contrato | SHA-256 `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb`, sin cambio |

La primera corrida de cierre encontró una sola falla, en las dos versiones: el mensaje final de Playwright, que se había ampliado en esta fase, pasaba de 140 columnas (`CodeStyleTest`). Se partió la línea y se repitieron las dos suites y Playwright.

---

# Avance — Etapa 5: panel definitivo, constancias y despliegue

Especificación: [docs/ETAPA_5_PANEL_CONSTANCIAS_Y_DESPLIEGUE_v2.md](docs/ETAPA_5_PANEL_CONSTANCIAS_Y_DESPLIEGUE_v2.md). Fuente de verdad: el contrato **V1.0 definitivo**, adoptado en la Fase 0, que no se modifica. Las decisiones del propietario para la etapa están en `DECISIONS.md`, sección 17, y las técnicas en la sección 18.

El propietario pidió trabajar las fases 0 a 8 sin detenerse entre ellas. Lo que el contrato o la especificación no resuelven se decide con el criterio más conservador y coherente con el contrato, se aplica y queda como **consulta al propietario** en el cierre, con su alternativa. Desde esta etapa ya no se llaman «propuestas V1.1».

**Versiones de PHP (decisión 5):** en cada fase la suite completa corre solo en PHP 8.3; PHP 8.5 una sola vez, en el cierre. Playwright en las fases que cambian el panel y en el cierre.

## Etapa 5 · Fase 0 — Verificación y adopción del contrato definitivo

Fecha: 2026-11-17. Estado: **cerrada**.

### E5-0.1 Estado de partida

| Comprobación | Resultado |
| --- | --- |
| Commit | `b02a14f` «Etapa 4, Fase 6: panel y cierre de la etapa». Es el `315b8e5` de la especificación con otro hash: el propietario reescribió el historial con un rebase, y los dos tienen **el mismo árbol** (`c637d214…`). Árbol limpio, salvo tres archivos nuevos sin versionar en `docs/`: la especificación de esta etapa y los borradores `_v2` y `_v3` del contrato |
| PHPUnit, PHP 8.3.36 | 466 pruebas, 28 983 aserciones, todas OK (3 min 5 s). Se corrió en una copia limpia de `b02a14f` (`git worktree` con su propia copia de `vendor/`) |
| `generate-fixtures.php --check` | Comprobado: 20 licencias, 17 casos negativos, 10 de revisión, 40 de fechas, 11 de bonificación, 13 estados temporales, 4 pruebas de posesión y 3 solicitudes |
| Verificador de referencia en Go 1.25.5 | OK en todos los casos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

**Equivalencia de hashes.** Los hashes que citan las secciones anteriores de este archivo son los del historial previo al rebase. Cada uno tiene su equivalente con el mismo árbol; los de la etapa 4:

| Antes del rebase | Ahora | Commit |
| --- | --- | --- |
| `d45651a` | `fd51536` | Etapa 3, Fase 9 |
| `4b178fc` | `3a84e38` | Etapa 4, Fase 0 |
| `e61aa05` | `e028716` | Etapa 4, Fase 1 |
| `e2661ae` | `266f9af` | Etapa 4, Fase 2 |
| `3f07a19` | `6e9e969` | Etapa 4, Fase 3 |
| `bbb943e` | `1bba3ec` | Etapa 4, Fase 4 |
| `17201e4` | `f112ae0` | Etapa 4, Fase 5 |
| `315b8e5` | `b02a14f` | Etapa 4, Fase 6 |

Las de etapas anteriores se obtienen igual, comparando árboles (`git rev-parse <hash>^{tree}`).

### E5-0.2 Contrato definitivo

| Archivo | SHA-256 |
| --- | --- |
| `docs/CONTRATO_LICENCIAS_ADEL_POS_v3.md` (recibido) | `e3435f16e27e11c85ac263ef2accfa72aad07cf30dbcdee0a0b8b22326314058` |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` (adoptado, con el nombre de siempre) | `e3435f16e27e11c85ac263ef2accfa72aad07cf30dbcdee0a0b8b22326314058`: idéntico byte por byte |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` hasta la etapa 4 (borrador del 16 de noviembre) | `a4c3bfd0ec428b7dc14434e294d6fbb10940c8992718b7d4db2a0703f1f554bb` |

- **Qué es cada borrador.** La `_v3` es la «V1.0 definitiva». La `_v2` era una «V1.1» con el mismo contenido técnico: solo difiere en el título, la introducción, el nombre de la sección 15 y el del anexo. Se adoptó la `_v3`, como indica la decisión 1.
- **Los dos borradores** quedan sin versionar y sin tocar en `docs/` (`DECISIONS.md`, sección 18, Fase 0, n.º 2). Se versiona la especificación de la etapa.
- **`StageClosureTest`** comprueba el SHA-256 nuevo, y `DECISIONS.md`, sección 2, registra los dos.

### E5-0.3 `DECISIONS.md`

- **Sección 2:** el contrato V1.0 definitivo, con su SHA-256 y el del borrador anterior.
- **Secciones 9 y 15:** nota de que las propuestas n.º 1 a 37 están incorporadas en la V1.0 definitiva, con la misma numeración en su anexo; las n.º 36 y 37 quedan aprobadas como están implementadas, y el número 1.1 queda reservado para el primer cambio posterior.
- **Sección 17, nueva:** las decisiones 1 a 5 del propietario para esta etapa.
- **Sección 18, nueva:** decisiones técnicas de la etapa 5, por fase.

### E5-0.4 Referencias al contrato

| Dónde | Cambio |
| --- | --- |
| `README.md` | «V1.0 definitivo» en el estado y en las tablas; la fila del contrato `_v2` sale de los pendientes, y el párrafo de las propuestas V1.1 dice que la versión definitiva las incorpora y que un cambio espera a la 1.1 |
| `ARCHITECTURE.md` | La fila «Contrato `_v2`» de los pendientes pasa a «V1.0 definitivo, con las 37 aclaraciones incorporadas» |
| `contracts/v1/README.md` | Dice que la carpeta es la forma exacta del contrato en su versión 1.0 definitiva |
| `contracts/v1/openapi.yaml` y `license.schema.json` | **Sin cambios:** ya dicen «contrato de licencias V1.0» y apuntan a `docs/CONTRATO_LICENCIAS_ADEL_POS.md` |
| Comentarios de `src/` y `tests/` | «propuesta V1.1 n.º N» pasa a «aclaración n.º N del contrato», la numeración del anexo (16 referencias en 12 archivos, todas en comentarios; ninguna línea de código) |
| `contracts/v1/generate-fixtures.php` | Sin cambios, ni siquiera el comentario que nombra las propuestas n.º 27 y 28: la especificación pide que los archivos de prueba no cambien |

`SCHEMA.md`, `SECURITY.md`, `OPERATIONS.md` y `TEST_PLAN.md` ya decían «contrato V1.0» y enlazaban el documento vigente; su repaso completo es del cierre (Fase 8).

### E5-0.5 Nada cambió en lo técnico

- **Archivos del contrato:** `git diff` de `contracts/` solo muestra `contracts/v1/README.md`. Los archivos de prueba, su generador, el verificador Go, el JSON Schema y el OpenAPI no cambian. `generate-fixtures.php --check` sigue comprobando lo mismo.
- **Contrato contra código.** Se comparó cada regla de la V1.0 definitiva con la tabla de `DECISIONS.md`, sección 15, y con el código y sus pruebas. Coinciden. Los puntos con texto nuevo en el contrato, y dónde se comprueban:

| Contrato | Regla | Dónde está probada |
| --- | --- | --- |
| §8.4, §8.7 | Código mal formado → `404 LICENSE_NOT_FOUND`, igual que uno desconocido | `SelfServiceTransferTest` («mal formado»), `ActivationsTest` |
| §8.3, §8.4 | Licencia revocada → `403 REVOKED`, también con el código retirado al revocar (n.º 36) | `ActivationsTest`, `SelfServiceTransferTest` |
| §8.4, regla 5 | La negativa `TRANSFER_LIMIT` consume el desafío, queda como respuesta idempotente y genera la alerta | `SelfServiceTransferTest`, `AlertsTest` |
| §8.4 | Ventana de 12 meses con su inicio incluido (n.º 37) | `AlertsTest`, `CalendarPeriodTest` |
| §8.7 | Límite por código comercial compartido entre `activate` y `transfer` (10 cada 15 minutos) | `SelfServiceTransferTest` (activar y transferir alternados agotan el mismo límite), `ActivationsTest` |
| §5.2 | Una suscripción o prueba vencida se puede activar y transferir: el servidor firma sus fechas | `SelfServiceTransferTest` («prueba vencida», «suscripción vencida») |
| §5.4 | La fecha de pago de una conversión no es anterior al inicio de la prueba | `ConversionTest` |
| §11.4 | Sin pago del periodo vigente, vale el precio del catálogo de su plan y su periodo | `PlanChangeTest`, casos `credits` |

### E5-0.6 Marcas `PENDIENTE etapa 5` y la fase que las resuelve

```sh
git grep -n "PENDIENTE etapa" -- src bin templates
```

| Archivo | Qué queda pendiente | Fase |
| --- | --- | --- |
| `templates/certificate-pdf.php:8` | Diseño final de las constancias | 4 |

Los pendientes de la etapa 5 registrados fuera del código (AVANCE.md, E4-6.6):

| Pendiente | Fase |
| --- | --- |
| Pantallas definitivas del panel, también las del ciclo comercial, las transferencias y las alertas | 1 (revisión y diseño), 2 y 3 |
| `limit_req` de Nginx para la API | 5 |
| Despliegue en `licensing.sicrat.com` | 6 (instrucciones) y 7 (verificación) |
| Contrato `_v2` y referencias a «V1.0» | 0 (esta fase): la V1.0 definitiva lo sustituye |

### E5-0.7 Reglas comprobadas quitándolas una a la vez

| Regla | Resultado |
| --- | --- |
| El contrato vigente es el V1.0 definitivo, sin un byte de diferencia | Detectada: con el borrador anterior y con un espacio de más al final, `StageClosureTest::testTheContractWasNotModified` falla |

### E5-0.8 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | 466 pruebas, 28 983 aserciones, todas OK |
| `generate-fixtures.php --check` y verificador Go | Sin cambios; OK |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 5 · Fase 1 — Revisión del panel y propuesta de diseño

Fecha: 2026-11-17. Estado: **cerrada**.

### E5-1.1 Qué se hizo

- **Inventario con capturas.** Un recorrido de Playwright, fuera del repositorio y con los datos sintéticos de `tests/prepare-panel.php`, tomó 52 capturas: las 26 pantallas del panel en escritorio (1440 px) y en teléfono (390 px), en `var/screenshots/inventario-etapa-4/` (no se versiona). Ninguna desborda a lo ancho a 390 px. Los datos sintéticos se eliminaron al terminar (una primera corrida falló al abrir el registro del servidor y dejó una base sintética; se eliminó con su usuario).
- **`docs/PANEL.md`**, nuevo: qué hace el propietario cada día; el inventario de cada pantalla (para qué la usa, qué cuesta trabajo hoy y qué cambia); navegación; diseño de cada pantalla; componentes reutilizables; colores de estado con su contraste y la regla exacta de cada estado; tipografía y espaciado; reglas de texto; accesibilidad, teléfono y rendimiento; y pruebas.
- **`DECISIONS.md`, sección 18, Fase 1:** las 12 decisiones de diseño que la especificación no fija.

### E5-1.2 Lo que más cuesta hoy, según el inventario

| Pantalla | Problema principal |
| --- | --- |
| Detalle de la licencia | 11 bloques en una página de 3,500 px; operaciones repartidas en tres lugares; el estado dice «Emitida» en vez de vigente, en tolerancia o vencida |
| Resumen | Cifras que no piden acción; sin cobros; «vencen en 30 días» no lleva a renovar |
| Licencias | Búsqueda y filtros mínimos; sin plan, cupos ni computadora; en el teléfono el vencimiento y el enlace quedan fuera de la vista |
| Clientes | El detalle es solo el formulario: no muestra licencias ni pagos |
| Operaciones | La vista previa no deja ajustar los datos |
| Formularios | Un error de validación lleva a la página de error y se pierde lo escrito |

### E5-1.3 Contraste de los colores de estado

| Estado | Texto / fondo | Contraste |
| --- | --- | --- |
| Vigente | `#14653a` / `#e3f5ea` | 6.27:1 |
| Prueba vigente | `#1d4fb8` / `#e5eeff` | 6.29:1 |
| En tolerancia y pendiente | `#8a4b00` / `#fff1d6` | 6.09:1 |
| Vencida | `#a1251b` / `#fde8e6` | 6.39:1 |
| Revocada | `#7a1b14` / `#f6dedb` | 8.22:1 |
| Transferida, liberada, cerrada | `#475467` / `#eef1f5` | 6.79:1 |
| Sin activar | `#3d4a5c` / `#ffffff` | 9.00:1 |
| Texto de ayuda | `#5b6678` / `#ffffff` | 5.81:1 |

### E5-1.4 Resultado

Esta fase no cambia código: solo `docs/PANEL.md`, `DECISIONS.md` y este registro.

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | 466 pruebas, 28 983 aserciones, todas OK |
| Playwright | No aplica: el panel no cambió (el recorrido de capturas no es una prueba) |
| `bin/check-secrets.php` | Sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 5 · Fase 2 — Panel definitivo: estructura y pantallas principales

Fecha: 2026-11-17. Estado: **cerrada**.

### E5-2.1 Qué cambió

| Pantalla o pieza | Qué hay ahora |
| --- | --- |
| **Navegación** | Tres grupos (Operación, Catálogo, Control) con íconos SVG propios; el número de alertas sin revisar y de solicitudes sin internet pendientes en la navegación; ruta de la pantalla y «Emitir licencia» en la barra superior |
| **Resumen** | Licencias activas por tipo (con las sin activar), en tolerancia, vencidas en los últimos 30 días y alertas sin revisar, cada tarjeta enlazada a su lista filtrada; «Por vencer» en 7, 15 o 30 días de calendario en la zona del cliente, con «Renovar» o «Convertir»; cobros del mes en curso y del anterior en MXN, con las operaciones por concepto; alertas y actividad recientes |
| **Licencias** | Búsqueda por cliente, razón social, `license_id`, `server_id` (también de las computadoras anteriores) y referencia; filtros por tipo, estado real, plan, personalizadas y transferencia pendiente; orden por alta o por vencimiento; columnas con estado de color, plan y cupos, vencimiento en la zona del cliente y computadora activa; filas como tarjetas en el teléfono |
| **Detalle de la licencia** | Cabecera con cliente, estado, tipo, plan, cupos, vencimiento, actualizaciones y computadora activa, más avisos de cambio programado, transferencia pendiente y alertas; una barra con solo las acciones que aplican a la licencia y al rol (`Application\LicenseActions`); siete secciones con su dirección, que consultan solo lo que muestran |
| **Operaciones** | Renovar, convertir, cambiar de plan y mantenimiento en su propia página: datos ajustables, resultado (antes y después, desde cuándo, monto sugerido y desglose de la bonificación) y confirmación. Los campos de cobro son un fragmento común (`payment-fields.php`) |
| **Confirmaciones explícitas** | Revelar código, reemplazar clave, revocar, recuperar plaza y liberar el contador: qué pasará, casilla «Entiendo…», motivo y nueva autenticación (`license-confirm.php`) |
| **Clientes** | Lista con búsqueda por nombre, razón social, RFC o correo, licencias (y cuántas vigentes) y zona horaria; detalle con sus datos, todas sus licencias con su estado y sus pagos; edición en su propia página; «Emitir licencia para este cliente» |
| **Esquema** | Migración `009_indice_de_cobros.sql`: índice que cubre los cobros del mes |

Plantillas nuevas: `customer-detail.php`, `license-confirm.php`, `payment-fields.php` y las siete `license-section-*.php`. Se retiraron `license-activations.php`, `license-commercial.php`, `license-offline.php`, `license-payments.php` y `license-transfers.php`, sustituidas por las secciones.

### E5-2.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/PanelQueriesTest.php` | 10, nuevo | «Por vencer» con el día exacto en la zona del cliente (7 días de calendario aunque falten 7 días y 23.5 horas; un segundo antes, 8; «vence hoy» un microsegundo antes; al vencer, en tolerancia); solo suscripciones y pruebas activadas y no revocadas; conteos con los límites exactos de vigente, tolerancia y vencida; vencidas recientes por 30 días de calendario contados desde el fin de la tolerancia, también con el cambio de horario de Tijuana; cobros con el corte del mes en Monterrey (un segundo antes de las 00:00 es del mes anterior); búsqueda por cada campo, también por la computadora anterior a una transferencia, con los comodines de `LIKE` como texto; cada filtro y cada orden; páginas de 20; lista y detalle de clientes |
| `tests/Unit/LicenseStateTest.php` | 3, nuevo | Límites exclusivos de vigente, tolerancia y vencida; prueba sin tolerancia; perpetua; revocada antes que sin activar; nombres y colores; días de calendario con cambio de horario y zona inválida |
| `tests/Unit/LicenseActionsTest.php` | 2, nuevo | Acciones según el tipo y la activación, y según el rol y los permisos especiales |
| `tests/Unit/ViewTest.php` | +2 | Insignias (escape y tonos permitidos), cupos, días restantes, identificadores abreviados, direcciones con filtros, fechas en dos partes, fechas largas en español sin `intl`; lo escrito en un formulario rechazado vuelve sin contraseñas ni códigos y solo a su formulario |
| `tests/Integration/AdministrationTest.php` | — | La búsqueda de clientes sin inyección usa la lista nueva (`PanelQueries::customers`), y además busca `%` como texto |
| `tests/Integration/InitialSchemaTest.php` | — | La migración `009` en la lista |
| `tests/screens-panel.cjs` | nuevo (Playwright) | Resumen (conteos, «Por vencer» con sus tres filtros y su acceso directo, cobros), búsqueda, filtros y orden de las licencias, la cabecera y la barra de acciones, cada sección del detalle, una sección desconocida, la confirmación de revocar, la lista y el detalle de un cliente; y las mismas pantallas a 390 px sin desbordamiento, las secciones desde la lista del teléfono y las filas como tarjetas |
| `tests/panel.cjs`, `commercial-panel.cjs`, `transfers-panel.cjs`, `offline-panel.cjs` | — | Mismos recorridos con los selectores nuevos: las operaciones se abren desde la barra de acciones; los pagos, el historial, las revisiones y las constancias en su sección; el detalle del cliente y su edición; la liberación del contador en su página de confirmación. Nuevo: «Emitir licencia para este cliente» abre el formulario con el cliente elegido |

Ninguna prueba se eliminó. Las aserciones que cambiaron son las de los selectores y los textos del panel (por ejemplo, el título «Aumento» pasó a «Cambio de plan: aumento con bonificación», y la bonificación de un pago es ahora una columna).

### E5-2.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **45 reglas**, una a la vez, con `PanelQueriesTest`, `LicenseStateTest`, `LicenseActionsTest` y `ViewTest`. En la primera pasada **seis no se detectaban**:

| Regla | Qué pasó |
| --- | --- |
| La perpetua activada siempre está vigente | **Redundante:** la base exige `expires_at` vacío en la perpetua (`chk_license_period`), y esa condición ya la resuelve. Se quitó del código, con la explicación en un comentario |
| Los cobros solo suman pagos en MXN | **No podía fallar:** la base exige `currency='MXN'` (`chk_payment_currency`). Se quitó; así el índice de la migración `009` cubre la consulta |
| El identificador se busca en minúsculas | **Redundante:** `LIKE` no distingue mayúsculas con la colación de la conexión. Se quitó, con un comentario |
| Las vencidas recientes se cuentan desde el fin de la tolerancia | **Faltaba un caso:** la prueba usaba una prueba gratuita, sin tolerancia. Se agregó una suscripción con el cambio de horario de Tijuana |
| En el instante exacto del vencimiento la suscripción deja de contar como vigente | **Faltaba un caso:** se agregó al conteo y al filtro de vigentes |
| «Sin activar» excluye las revocadas | **Faltaba un caso:** una licencia revocada antes de activarse |

Con esos cambios, las **42 que siguen en el código quedaron detectadas** (las otras tres se quitaron por redundantes o imposibles): estado (límite del vencimiento, tolerancia en segundos, revocada antes que sin activar, días de calendario en la zona del cliente, color de la prueba vigente); resumen (hoy + N días, no revocadas, no vencidas, 30 días con hoy incluido, desde el fin de la tolerancia, límite exclusivo de la tolerancia, vigentes antes de vencer, meses en la zona del panel, ventanas de 7, 15 o 30); búsqueda (computadoras anteriores, comodines, razón social, referencia); orden (sin vencimiento al final); filtros (sin activar, vigente con la perpetua, antes de vencer, personalizadas, transferencia pendiente, plan); clientes (vigentes, RFC); páginas de 20; acciones (cada una de las diez reglas de `LicenseActions` y las licencias revocadas); y lo escrito en un formulario (sin secretos, solo a su formulario, tonos permitidos de la insignia).

### E5-2.4 Rendimiento

| Consulta | Índice | `EXPLAIN` |
| --- | --- | --- |
| Cobros del mes | `ix_payment_paid_concept` (nuevo) | Con el índice lo cubre («Using index»); sin él, recorre la tabla (`ALL`) |
| «Por vencer» y vencidas recientes | `ix_license_expiry` | Rango sobre `expires_at` |
| Detalle del cliente | `ix_license_customer`, `ix_payment_license` | — |
| Búsqueda por computadora | `ix_activation_identity` | — |
| Transferencia pendiente | `uq_transfer_pending` | — |
| Auditoría de una licencia | `ix_audit_target` | — |

### E5-2.5 Capturas revisadas

En `var/screenshots/` (no se versiona): `dashboard-desktop`, `licenses-desktop`, `revoke-confirm-desktop`, `customer-detail-desktop` y sus versiones `-mobile`, además de las del detalle por sección, la renovación, el cambio de plan y las del recorrido de la etapa 4 con el diseño nuevo. Un recorrido previo, fuera del repositorio, tomó las 37 pantallas en escritorio y teléfono (`var/screenshots/fase-2/`): encontró que la ruta de la barra superior desbordaba en el teléfono (una regla nueva la hacía visible); se corrigió y ninguna pantalla desborda a 390 px.

### E5-2.6 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | **483 pruebas, 29 110 aserciones**, todas OK (eran 466) |
| Playwright (panel, ciclo comercial, transferencias, sin internet, pantallas nuevas y dispositivos de confianza) | OK, en escritorio y a 390 px; datos sintéticos eliminados |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

Dos pruebas existentes se ajustaron a cambios esperados de esta fase: la de la migración `008` aplicaba «todas menos la última» y ahora aplica las anteriores a la `008` (ya existe la `009`), y la del botón de notificaciones cuenta los enlaces a la sección de computadoras de la licencia.

---

## Etapa 5 · Fase 3 — Panel definitivo: operaciones, catálogo y acabado

Fecha: 2026-11-17. Estado: **cerrada**.

### E5-3.1 Qué cambió

| Punto de la especificación | Qué hay ahora |
| --- | --- |
| 1. Operaciones comerciales | Las cuatro operaciones con vista previa quedaron en la Fase 2 (datos, resultado con antes y después, desde cuándo, monto sugerido y desglose de la bonificación, y confirmación). El periodo inicial suma su etiqueta visible y conserva lo escrito. Las confirmaciones explícitas: revocar, liberar el contador, revelar el código y reemplazar la clave en su página (Fase 2); la transferencia forzada sin internet, en la revisión de su solicitud, con la casilla y la nueva autenticación |
| 2. Planes | Catálogo con un precio por columna; formulario en cuatro bloques; la propagación explicada con un ejemplo con los números del plan, hasta cinco licencias que la seguirían y **cuántas cambiarían y cuántas revisiones se firmarían**, recalculado mientras se escriben los cupos, antes de guardar |
| 3. Alertas | Filtros con etiqueta, «Limpiar filtros», tarjeta de alerta con insignia, fechas en la zona del cliente y estado vacío que explica cuándo aparecen; la campana de la barra superior lleva a la sección de computadoras de la licencia |
| 4. Sin internet | Importar arriba; lista con la acción, **el cliente** (también de una renovación o liberación pendiente), el estado y la fecha; la revisión empieza por **«Qué pasará al aprobar»**, con el caso exacto, y la licencia elegida con su estado |
| 5. Seguridad y administradores | Mismas reglas; ruta en la barra superior, insignias y lo escrito al crear una cuenta |
| 6. Acabado | Estados vacíos con qué hacer; **un formulario rechazado vuelve a su pantalla con el mensaje y lo escrito** (sin contraseñas ni códigos); mensajes de validación con el nombre del campo en español; fechas en la zona del cliente con su nombre; montos `$1,500.00 MXN`; etiquetas en todos los campos; contraste de al menos 4.5:1 también en los grises heredados; sin desbordamiento a 390 px; la auditoría se busca también por el nombre en español de la operación |
| 7. Dependencias | Ninguna nueva: ni de Composer ni de npm. Bootstrap sigue servido localmente |

### E5-3.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/PanelQueriesTest.php` | +1 (11) | El conteo previo es lo que hace guardar: agrupa solo las licencias que la propagación alcanza (no las personalizadas, revocadas ni vencidas), cuenta las revisiones de las computadoras activas, ignora los cupos que no suben y los que no superan a la licencia (una que se quedó abajo o espera una reducción), y coincide con `licenses_updated` y `revisions_signed` al guardar. La auditoría se busca por las operaciones cuyo nombre coincide |
| `tests/Integration/ProductionHttpTest.php` | +1 | Por HTTP real (TLS, Nginx, PHP-FPM y MySQL): 422 vuelve al formulario con lo escrito (escapado) y sin contraseña; 401 (identidad) vuelve sin ninguna contraseña; 409 muestra los datos actuales sin lo escrito; 404, o una pantalla de origen ausente o fuera del panel, dan la página de error |
| `tests/Unit/InputTest.php` | 1, nuevo | Mensajes con el nombre del campo en español: obligatorio, largo y caracteres de control, valor inválido y opción inválida |
| `tests/screens-panel.cjs` | — | El formulario rechazado en el navegador (422, mensaje y lo escrito); etiquetas en todos los campos de 17 pantallas; el enlace «Saltar al contenido» con el teclado; la búsqueda de la auditoría en español; y planes, plan, alertas, sin internet, auditoría, administradores, seguridad y emisión a 390 px sin desbordamiento |
| `tests/commercial-panel.cjs` | — | El ejemplo de la propagación y el conteo previo (0 con los cupos actuales; 2 licencias y 2 revisiones con una caja más), igual al resultado de guardar |
| `tests/offline-panel.cjs` | — | El cliente de una renovación pendiente en la lista y «Qué pasará al aprobar» en su revisión |

### E5-3.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **11 reglas**. En la primera pasada **tres no se detectaban** y una mutación no aplicaba (la expresión no coincidía); se rehizo y se detectó.

| Regla | Resultado |
| --- | --- |
| Propagación: sin personalizadas, sin revocadas, sin vencidas; revisiones solo de computadoras activas | Detectadas |
| El conteo solo cuenta los cupos que suben en el catálogo | **Faltaba un caso:** una licencia que se quedó abajo porque el plan subió antes solo para las nuevas. Se agregó; detectada |
| El conteo solo cuenta una licencia si el aumento la supera | **Faltaba un caso:** una licencia que espera su reducción, con cupos mayores que el plan. Se agregó; detectada |
| Con 409 vuelve sin lo escrito | Detectada |
| La pantalla de origen debe ser del panel | Detectada |
| Solo 401, 409 y 422 vuelven al formulario | **Faltaba un caso:** un 404 con pantalla de origen. Se agregó; detectada. El 401 se agregó también (cambio de contraseña con la actual incorrecta) |
| Lo escrito nunca trae contraseñas ni códigos | Detectada por `ViewTest`; por HTTP no se observa, porque ninguna plantilla escribe una contraseña |
| El campo obligatorio tiene su propio mensaje | Detectada |

### E5-3.4 Contraste corregido

| Elemento heredado | Antes | Ahora |
| --- | --- | --- |
| Pie de página | 2.47:1 | 5.41:1 |
| Encabezados de las tablas | 3.56:1 | 5.61:1 |
| Etiquetas de los datos (`dt`) | 3.11:1 | 5.81:1 |
| Fechas de la actividad reciente | 2.62:1 | 5.81:1 |
| Línea del rol de un administrador | 3.64:1 | 5.81:1 |
| Texto de ejemplo de los campos | 2.65:1 | 4.97:1 |

### E5-3.5 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | **486 pruebas, 29 220 aserciones**, todas OK |
| Playwright (panel, ciclo comercial, transferencias, sin internet, pantallas nuevas y dispositivos de confianza) | OK, en escritorio y a 390 px; datos sintéticos eliminados |
| Dependencias de producción | Sin cambios en `composer.json` ni en `package.json` |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 5 · Fase 4 — Constancias PDF definitivas

Fecha: 2026-11-17. Estado: **cerrada**.

### E5-4.1 Qué cambió

| Constancia | Contenido |
| --- | --- |
| **De licenciamiento** | Marca (el logo claro con su SHA-256 comprobado), folio con la revisión de la constancia y su fecha; titular con razón social y RFC si existen; producto, licencia, tipo y periodo, plan, cupos y la **revisión firmada más reciente**; fechas (emisión, inicio del periodo, vencimiento, tolerancia y fin de actualizaciones) en la **zona horaria del titular, con su nombre**; aviso de alcance; QR y dirección de verificación |
| **De activación y entrega** | Lo anterior, más el **método** (en línea o sin internet), la **computadora** (`server_id`: la del archivo firmado, o la activa al generar una entrega en línea), el archivo, su revisión y su **SHA-256** si es sin internet, el código si es en línea, e **instrucciones para el restaurante** |
| **Las dos** | **Sin montos ni pagos** (tampoco la referencia comercial, que puede ser una factura); **una página A4**; la marca `PENDIENTE etapa 5` desapareció (cero marcas) |
| **Verificación pública** | Se conserva por folio y SHA-256 del PDF. Muestra el estado actual con los nombres del panel, ahora también «Sin activar», y el tipo con el nombre del documento |

Muestras revisadas a la vista (`var/screenshots/constancias/`, no se versiona): licenciamiento de una perpetua, una suscripción y una prueba de un cliente de Tijuana, y las dos entregas. Las cinco caben en una página.

### E5-4.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/CommercialDeliveryTest.php` | +2 (10) | Con `pdftotext`: la constancia de licenciamiento de una **suscripción, una prueba y una perpetua** de un cliente de **Tijuana** (activada en horario de verano, vencida en horario estándar): titular, razón social, RFC, tipo y periodo, fechas con su zona, tolerancia, revisión firmada, verificación, **una página** y **ningún monto** (ni `$`, ni `MXN`, ni el monto cobrado, ni su motivo); la de entrega **en línea** (código, computadora activa, instrucciones) y **sin internet** (archivo, revisión, SHA-256 exacto, sin el código). La verificación pública: «Sin activar» antes de activar, vigente después, tipo, revisión y SHA-256 del PDF, y nada con una referencia inválida |
| `tests/Integration/CommercialDeliveryTest.php` | — | Las aserciones de la prueba de la etapa 2 siguen el diseño nuevo (etiquetas «Tipo y periodo», «Cupos simultáneos», «cupos personalizados»). La de los datos administrativos comprueba ahora que la referencia comercial **no** aparece en ninguna constancia (antes, que aparecía en la nueva); la constancia anterior sigue sin cambiar |
| `tests/Unit/StageClosureTest.php` | — | Cero marcas `PENDIENTE` |

### E5-4.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **9 reglas**, todas detectadas: sin datos comerciales internos (la referencia), sin montos (un precio de catálogo), la revisión firmada más reciente, la computadora activa en la entrega en línea (una mutación se rehízo porque la primera no aplicaba), «Sin activar» en la verificación pública, las fechas en la zona del titular, el RFC, una página A4 en la entrega y las instrucciones para el restaurante.

### E5-4.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | **488 pruebas, 29 290 aserciones**, todas OK |
| Playwright (panel) | OK; datos sintéticos eliminados |
| Marcas `PENDIENTE etapa` | 0 |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 5 · Fase 5 — Nginx: límites de intentos y configuración del sitio

Fecha: 2026-11-17. Estado: **cerrada**.

### E5-5.1 Qué cambió

`deploy/nginx.conf.example` es ahora la configuración completa de `licensing.sicrat.com`, con el patrón del sitio de AIDEX:

| Pieza | Valor |
| --- | --- |
| Contexto `http` | `map $request_id $adelpos_correlation_id`; `map $request_method $adelpos_login_limit_key` (solo POST); zonas `adelpos_api` y `adelpos_login`. Ningún nombre sin el prefijo `adelpos_` |
| Límites | API `/v1/`: 60 por minuto por IP, ráfagas de 20. Inicio de sesión y verificación en dos pasos: 10 envíos por minuto, ráfagas de 5; abrir la página no cuenta. Los límites de la aplicación se conservan |
| 429 de la API | JSON del contrato (`RATE_LIMITED`, `request_id: null`, `details: {}`), `Retry-After: 60` y la correlación en `X-Request-Id` |
| 413 y 503 de la API | El mismo formato, ahora con `details` y `request_id: null` (el ejemplo heredado ponía la correlación en `request_id`) |
| HTTP | Validación de Certbot en `/var/www/letsencrypt` y redirección 301 a HTTPS |
| HTTPS | `listen 443 ssl`, `server_name` propio, certificados de Let's Encrypt, `TLSv1.2 TLSv1.3`, `server_tokens off`, `client_max_body_size 96k` (16k en la API), HSTS, `nosniff` y `no-store` con `always`, socket del pool propio |
| Raíz | `/srv/adelpos-license/app/public` (el clon, Fase 6). Archivos ocultos: **404**; cualquier otro `.php`: 404 |
| Nginx 1.24.0 | Sin directivas posteriores (ni `http2` como directiva); ver `DECISIONS.md`, sección 18, Fase 5, n.º 7 |

Se retiró `deploy/nginx-http.conf.example` (su bloque está en el archivo completo) y la tarea diaria entra a `/srv/adelpos-license/app`.

### E5-5.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/NativeStackFixture.php` | — | La pila real (TLS, Nginx, PHP-FPM y MySQL) carga el ejemplo completo, con el bloque de HTTP en otro puerto y la carpeta de Certbot; `nginx -t` lo acepta antes de arrancar |
| `tests/Integration/NginxConfigTest.php` | 7, nuevo | 30 peticiones seguidas a la API: la 22.ª responde **429** de Nginx con el JSON exacto del contrato y sus cabeceras, sin que la aplicación llegue a su propio límite; 413 con el formato del contrato; 12 aperturas de `/login` sin límite y el séptimo envío seguido con 429; **404** para `/.htaccess` (que existe en `public/`), `/.env`, `/.git/config`, ocultos en `assets/`, `/router.php` y `/index.php`; redirección 301 de HTTP a HTTPS conservando la ruta y validación de Certbot servida por HTTP; **convivencia con AIDEX**: el ejemplo junto a un bloque con `$aidex_correlation_id` y la zona `aidex_api` pasa `nginx -t`, y con la zona `adelpos_api` repetida falla; todo lo declarado en el contexto `http` lleva el prefijo `adelpos_`, sin directivas posteriores a 1.24 y con la raíz en `public/`; y `public/` solo contiene lo que se sirve |
| `tests/Integration/ProductionHttpTest.php` | — | `/.env` responde 404 (antes 403) |
| `tests/trusted-devices-panel.cjs` (Playwright) | — | Corre sobre la pila con el ejemplo nuevo: sus inicios de sesión no alcanzan el límite de Nginx |

**Hallazgo.** Una variable de `map` repetida en otro sitio **no** hace fallar `nginx -t` en Nginx 1.31.3 (el de las pruebas locales): una definición sustituye a la otra sin aviso. En 1.24.0 no se pudo comprobar aquí; lo prudente es suponer lo mismo. Una zona repetida sí lo hace fallar. La prueba de convivencia lo deja documentado, y la del prefijo protege los nombres.

### E5-5.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **10 reglas**, todas detectadas: el límite de la API, el formato del contrato en el 429 y en el 413, `Retry-After`, que solo los envíos cuenten para el inicio de sesión, el límite del inicio de sesión, el 404 de los ocultos, la redirección a HTTPS, el prefijo propio de las zonas y la raíz en `public/`.

### E5-5.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | **495 pruebas, 29 346 aserciones**, todas OK |
| `nginx -t` con el ejemplo (Nginx 1.31.3 local) | OK, también junto al bloque sintético de AIDEX |
| Playwright de dispositivos de confianza (sobre la pila con el ejemplo) | OK |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

## Etapa 5 · Fase 6 — Instrucciones de despliegue

Fecha: 2026-11-17. Estado: **cerrada**.

### E5-6.1 Qué cambió

`DEPLOY_UBUNTU_24_04.md` se reescribió para `licensing.sicrat.com`, en el mismo VPS que AIDEX, con 16 secciones y cada orden en su bloque:

| Sección | Contenido |
| --- | --- |
| 1–2 | DNS, versiones y reloj; remoto privado y llave de despliegue; extensiones de PHP 8.3; usuario `adelpos-license` y carpetas `shared/` y `backup/` fuera del clon |
| 3 | Llave de despliegue de solo lectura en `/root/.ssh/adelpos_license_deploy` con el alias `github-adelpos-license`; clon en `/srv/adelpos-license/app` con `git checkout --detach v1.0.0`; `composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --no-plugins` como `root` |
| 4–7 | Base y cuentas de MySQL con `IDENTIFIED BY RANDOM PASSWORD` (ninguna contraseña escrita en la guía); configuración con `bin/configure.php`; migraciones, permisos y `bin/preflight.php`; primer administrador |
| 8 | Llave de firma de prueba: generar, listar, exportar a `shared/llaves-publicas-test.json` y activar |
| 9–10 | Pool propio de PHP-FPM; certificado con Certbot (`webroot`, sitio temporal de solo HTTP), sitio definitivo y gancho de renovación que recarga Nginx solo si `nginx -t` pasa |
| 11–12 | Tarea diaria con systemd; respaldos: clave de recuperación en el gestor de contraseñas, copia fuera del VPS con `rsync`, restauración de prueba |
| 13–16 | Verificación final y primer acceso; actualizar por etiqueta y volver a la anterior; convivencia con AIDEX; tabla de problemas comunes |

`deploy/adelpos-license-maintenance.sh` entra al clon (`cd /srv/adelpos-license/app`) y llama a `php8.3`. Las decisiones están en `DECISIONS.md`, sección 18, Fase 6.

### E5-6.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Unit/DeployGuideTest.php` | 3, nuevo | Cada herramienta (`bin/`) y archivo (`deploy/`) que nombra la guía existe (con una excepción temporal para `bin/verify-deployment.php`, que llega en la Fase 7); las 16 secciones; clon con el alias de la llave y en una etiqueta, nunca `main`; **cada** `composer install` (la instalación, la actualización y la vuelta a la versión anterior) lleva `--no-dev`; sin `npm`, sin `current` ni `releases/`; contraseñas generadas por MySQL; las rutas de la guía son las de los ejemplos de Nginx, del pool y de la tarea diaria; la tarea entra al clon y usa `php8.3` |
| `tests/Integration/ScheduledChangesTest.php` | — | La línea de la tarea diaria es ahora `php8.3 bin/apply-scheduled-changes.php` |
| `tests/Integration/CommercialDeliveryTest.php` | — | **Prueba intermitente corregida**: el monto de prueba «850» podía aparecer por azar en el UUID aleatorio de la licencia (ocurrió en la primera corrida de esta fase: `9f5c788f-850a-…`). Ahora el monto es `850.37`, que no puede formar parte de un identificador hexadecimal ni base64url; la regla (ni montos ni pagos en la constancia) no cambió |

### E5-6.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **7 reglas**: que las herramientas nombradas existan, que se desplieguen etiquetas, que no haya dependencias de desarrollo, que las contraseñas las genere MySQL, que la tarea entre al clon, que use `php8.3` y las 16 secciones. Todas detectadas. La de las dependencias de desarrollo **no se detectaba** al principio (la prueba solo buscaba `--no-dev` una vez y la guía lo tiene en tres instalaciones); se reforzó para revisar cada `composer install` y después sí se detectó.

### E5-6.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | **498 pruebas, 29 400 aserciones**, todas OK |
| Playwright | No aplica: el panel no cambió |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

## Etapa 5 · Fase 7 — Verificación del despliegue e integración

Fecha: 2026-11-17. Estado: **cerrada**.

### E5-7.1 Qué cambió

**`bin/verify-deployment.php`** (clase `Infrastructure\DeploymentCheck`). El propietario lo ejecuta en el VPS después de instalar (`DEPLOY_UBUNTU_24_04.md`, paso 13) y **no modifica nada**:

| Comprobación | OK cuando | Si no |
| --- | --- | --- |
| PHP y extensiones | PHP 8.3 o superior, las siete extensiones y Argon2id | Error |
| Permisos | Configuración 0600, llaves 0700 y 0600, `shared/log` y `shared/tmp` 0700, de `adelpos-license`; respaldos 0700 y `recovery.key` 0600, de `root`; todo el código de `root` y sin escritura para nadie más; configuración y llaves fuera del clon | Error; Advertencia si sin `sudo` no se puede revisar la carpeta de respaldos |
| MySQL | Conecta con la cuenta de la configuración, MySQL 8 | Error, sin mostrar el mensaje de PDO |
| Permisos de la cuenta | Exactamente los de `bin/grants.php`, tabla por tabla y columna por columna; nada global, sobre toda la base, sobre otra base ni por un rol | Error con cada diferencia («audit_events: sobra DELETE») |
| Migraciones | Todas aplicadas, completas, sin cambios y ninguna desconocida | Error |
| Llave de firma | El entorno es el esperado (`test`) y su llave activa se puede leer | Error |
| Tarea diaria | Timer cargado, activo y habilitado; última ejecución correcta hace menos de 36 horas | Error si no está instalado o la última falló; Advertencia si no ha corrido, está atrasada o no hay systemd |
| Certificado | TLS verificado para el dominio, con más de 14 días | Error; Advertencia si vence pronto |
| Redirección | `http://…/login` responde 301 (o 308) a `https://<dominio>/login` | Error |
| Archivos ocultos | `/.htaccess` responde 404 | Error |
| API | El desafío con `text/plain` responde 415 con el formato exacto del contrato (`request_id: null`, `details: {}`) | Error |
| Cabeceras | HSTS, `nosniff` y `no-store` en `/assets/app.css` y en la API; Nginx sin versión | Error |

Imprime una línea por comprobación, «Qué hacer» en cada Advertencia o Error, y el resumen; termina con código 1 si hay algún Error.

**`Infrastructure\RuntimeGrants`**: la lista de permisos de la cuenta de la aplicación sale de `bin/grants.php` para compartirla. La salida de `grants.php` es idéntica byte por byte (comparada antes y después, con los valores por omisión y con otros).

**`docs/INTEGRACION_ADEL_POS.md`**: guía de orientación para la integración en AD-EL POS: qué leer del contrato, dónde están el OpenAPI, el esquema, los archivos de prueba y el verificador Go, los tres juegos de llaves y cómo exportar las de `test`, los flujos en línea y sin internet, estados y cupos, y 14 pruebas contra `licensing.sicrat.com`. Remite siempre al contrato.

`DEPLOY_UBUNTU_24_04.md`, paso 13: el resumen esperado y qué significan las advertencias normales. `DeployGuideTest` ya no tiene la excepción de la Fase 6. Las decisiones están en `DECISIONS.md`, sección 18, Fase 7.

### E5-7.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/DeploymentCheckTest.php` | 6, nuevo | Sobre la pila real (TLS, Nginx con el ejemplo, PHP-FPM y MySQL con la cuenta de la aplicación), con la disposición de carpetas de la guía y un systemd de prueba: **una instalación sana da OK en todo** (salvo el certificado de la pila, que dura dos días: Advertencia) **y no cambia ninguna tabla** (`CHECKSUM TABLE` antes y después); cada problema de permisos (modo, dueño, código modificable, dentro del clon, sin `SIGNING_KEY_DIR`, respaldos sin `sudo`); privilegios de más, de menos y sobre toda la base; migraciones cambiada, incompleta, sin aplicar y desconocida; otro entorno y sin llave activa; sin conexión, sin mostrar el mensaje de PDO; los seis estados de la tarea diaria; certificado no confiable; y un sitio mal configurado (`php -S`) que sirve los ocultos, redirige mal, responde la API con otro código o con `request_id` y no pone las cabeceras o muestra la versión de Nginx. El comando completo: resumen en español, código 0 con advertencias y 1 con errores, y la dirección inválida |
| `tests/Unit/RuntimeGrantsTest.php` | 2, nuevo | Las sentencias de `grants.php` comparadas con su propia lista no tienen diferencias; columnas en otro orden; cada tipo de diferencia; las tablas de historia solo con SELECT e INSERT |
| `tests/Unit/DeployGuideTest.php` | — | Sin la excepción: `bin/verify-deployment.php` existe |

### E5-7.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **42 reglas**, todas detectadas (y se comprobó que cada mutación dejaba PHP válido, para que la falla viniera de la regla y no de un error de sintaxis):

| Grupo | Reglas |
| --- | --- |
| Permisos (10) | modo exacto; dueño exacto; registro y temporales; `SIGNING_KEY_DIR` configurado; archivos de llaves; configuración y llaves fuera del código; código sin escritura de otros; código de `root`; respaldos sin `sudo` como Advertencia; clave de recuperación |
| Base (8) | mensaje de PDO oculto; migración sin aplicar, incompleta, cambiada y desconocida; entorno de firma esperado; llave activa legible; y la comparación de permisos entera |
| Permisos de la cuenta (6) | privilegio de más; de menos; global o sobre toda la base; roles; tablas no previstas; columnas de los UPDATE limitados |
| Tarea diaria (5) | timer instalado y activo; habilitado; última ejecución sin error; atrasada; sin ejecuciones |
| HTTPS (11) | certificado verificado; por vencer; redirección permanente; al mismo sitio por HTTPS; ocultos con 404; API con 415; `request_id` null; cabeceras de seguridad; versión de Nginx oculta; sin abrir el panel (con `/login` cambia `admin_sessions` y lo detecta la comparación de tablas); API con tipo inválido |
| Comando (2) | código de salida 1 con errores; dirección `https://` |

No se quitaron las de PHP 8.3, las extensiones y MySQL 8: son las de `preflight` y comprobarlas necesitaría otro PHP u otro servidor de base de datos (`DECISIONS.md`, Fase 7, n.º 8).

### E5-7.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 | **506 pruebas, 29 561 aserciones**, todas OK |
| Playwright | No aplica: el panel no cambió |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

## Etapa 5 · Fase 8 — Cierre de la etapa

Fecha: 2026-11-17. Estado: **cerrada**. Versión **1.0.0**, etiqueta `v1.0.0` en el commit de esta fase.

### E5-8.1 Verificación completa

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, PHP 8.3.36 (la versión del VPS) | **506 pruebas, 29 581 aserciones**, todas OK |
| PHPUnit, PHP 8.5 (una sola vez, en el cierre) | **506 pruebas, 29 581 aserciones (PHP 8.5.7 con su PHP-FPM)**, todas OK |
| Playwright completo (`php tests/run-panel-tests.php all`): panel, pantallas nuevas, ciclo comercial, transferencias, sin internet y dispositivos de confianza, en escritorio (1440 px) y en teléfono (390 px) | OK en 4 min 21 s; 45 capturas; datos sintéticos eliminados |
| Verificador Go (`go run -C contracts/v1/verify . ../fixtures/vectors.json`, Go 1.25.5) | OK: 20 licencias, 17 casos negativos, 10 casos de revisión, 13 estados temporales, 4 pruebas de posesión y 3 `.licreq` |
| `contracts/v1/generate-fixtures.php --check` | Sin cambios: también los 40 casos de fechas y los 11 de bonificación |
| `npm run format:check` | Sin diferencias |
| `bin/check-secrets.php` | Sin hallazgos |
| Paquete (`bin/build-release.php`) | 173 archivos, sin `vendor/`, con `RELEASE.json` y su `.sha256`; incluye `bin/verify-deployment.php`, `docs/PANEL.md` y `docs/INTEGRACION_ADEL_POS.md`, y del contrato solo el esquema y el OpenAPI |
| Marcas `PENDIENTE` en el código | 0 (`StageClosureTest`) |
| Contrato | Sin cambios desde la Fase 0: SHA-256 `e3435f16e27e11c85ac263ef2accfa72aad07cf30dbcdee0a0b8b22326314058` (`StageClosureTest`) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

### E5-8.2 Documentación

`README.md`, `ARCHITECTURE.md` (sección 13 nueva, «Panel definitivo y despliegue», y 14, «Pendiente para después»), `SCHEMA.md`, `SECURITY.md` (límites de Nginx, formularios rechazados, constancias sin montos, despliegue y su verificación), `OPERATIONS.md` (sección 6, **«El panel en el día a día»**: qué revisar en el resumen, cómo buscar, cobrar una renovación, atender una solicitud sin internet o una alerta, consultar un cliente y entregar una constancia) y `TEST_PLAN.md` describen la versión 1.0.0. El paquete incluye ahora `docs/PANEL.md` y `docs/INTEGRACION_ADEL_POS.md`.

### E5-8.3 Cifras por fase

| Fase | Commit | Qué | Pruebas (PHP 8.3) | Reglas quitadas | Playwright |
| --- | --- | --- | --- | --- | --- |
| Partida | `b02a14f` | Cierre de la etapa 4 (el `315b8e5` de la especificación, mismo árbol) | 466 | — | — |
| 0 | `63065ec` | Contrato V1.0 definitivo adoptado | 466 | 1 | No aplica |
| 1 | `aef3287` | Revisión del panel y `docs/PANEL.md` | 466 | — (solo documento) | No aplica |
| 2 | `adaed7d` | Panel: estructura y pantallas principales | 483 | 45 | OK |
| 3 | `b2b3de4` | Panel: operaciones, catálogo y acabado | 486 | 11 | OK |
| 4 | `f9f6faf` | Constancias PDF definitivas | 488 | 9 | OK |
| 5 | `50618ec` | Nginx: límites de intentos y sitio completo | 495 | 10 | OK (dispositivos de confianza) |
| 6 | `37191f4` | Instrucciones de despliegue | 498 | 7 | No aplica |
| 7 | `a794d46` | Verificación del despliegue y guía de integración | 506 | 42 | No aplica |
| 8 | este commit | Cierre | 506 | — | OK |

En total se quitaron **125 reglas**, una a la vez. Las que al principio no se detectaban (seis en la Fase 2, tres en la Fase 3 y una en la Fase 6) se resolvieron reforzando la prueba o quitando la regla redundante, y están descritas en su fase.

### E5-8.4 Capturas revisadas

Del recorrido completo de Playwright, en `var/screenshots/` (git lo ignora), con los datos sintéticos de `tests/prepare-panel.php`:

Revisadas en este cierre, una por una:

| Captura | Qué se revisó |
| --- | --- |
| `dashboard-desktop.png` | Resumen: licencias activas por tipo, en tolerancia, vencidas y alertas; «Por vencer» con sus tres ventanas y la acción directa (Convertir o Renovar); cobros del mes en curso y del anterior en `America/Monterrey`; actividad reciente |
| `license-detail-activated-desktop.png` | Detalle: cabecera con el estado en texto y color, la barra de acciones de una perpetua, las siete secciones y las revisiones firmadas con su motivo de cierre (liberada, transferida). La referencia sintética con `<script>` aparece escapada |
| `license-detail-mobile.png` | El detalle a 390 px: acciones en dos columnas, la lista de secciones con «Ver», sin desbordamiento |
| `renewal-quote-desktop.png` | Vista previa de una renovación: antes y después, «desde cuándo», monto sugerido y la columna de confirmación |
| `customer-detail-desktop.png` | Detalle del cliente: datos, sus licencias con su estado y sus pagos |

Las otras 40 (lista de licencias, clientes, formularios, confirmaciones de revocar y liberar, sin internet, planes con el conteo de la propagación, alertas, menú de notificaciones, seguridad y sus versiones de teléfono) se revisaron en las Fases 2 y 3; en el cierre se comprobó que el recorrido las generara todas sin errores. **Observación:** en las capturas de página completa la barra lateral se corta a la altura de la ventana porque es `position: fixed`; en el navegador ocupa siempre la altura visible. No es un defecto del panel.

Las constancias de muestra de la Fase 4 (tres tipos de licencia y los dos métodos de entrega) están en `var/screenshots/constancias/`.

### E5-8.5 Consultas al propietario

Decisiones que tomé con el criterio más conservador coherente con el contrato. Ninguna cambia el contrato; cada una tiene su alternativa:

| # | Decisión aplicada | Alternativa | Dónde |
| --- | --- | --- | --- |
| 1 | La **referencia comercial no se imprime** en las constancias (puede ser un número de pedido o de factura, un dato de pago) | Imprimirla, si sirve al cliente para identificar su compra | DECISIONS 18, Fase 4, n.º 1 |
| 2 | **«Por vencer» y «vencidas»** se cuentan por **fechas de calendario en la zona del cliente** (vence hoy a las 23:00 cuenta como «hoy») | Contar múltiplos de 24 horas desde ahora | Fase 1, n.º 2 |
| 3 | **Los cobros del mes** se cortan en la zona del panel (`America/Monterrey`) | Cortar cada pago en la zona de su cliente | Fase 1, n.º 3 |
| 4 | La casilla **«Entiendo…»** de las operaciones sensibles es obligatoria en el formulario; el servidor exige lo de siempre (motivo y nueva autenticación) | Exigirla también en el servidor | Fase 2, n.º 7 |
| 5 | Un formulario rechazado por **conflicto (409)** vuelve con los datos actuales y **sin lo escrito**, para no pisar el cambio de otro administrador | Devolver también lo escrito | Fase 3, n.º 1 |
| 6 | **Límites de Nginx:** API 60 por minuto con ráfagas de 20; inicio de sesión 10 envíos por minuto con ráfagas de 5, **solo los POST** | Otros valores; limitar también abrir la página | Fase 5, n.º 2 |
| 7 | **Los errores de la API que responde Nginx** llevan `request_id: null` y la correlación en `X-Request-Id` (el ejemplo heredado la ponía en `request_id`, contra el contrato §8.7) | — (el contrato no deja otra) | Fase 5, n.º 3 |
| 8 | **Hallazgo:** una variable de `map` repetida en otro sitio no hace fallar `nginx -t` (comprobado en 1.31.3; en 1.24.0 no se pudo aquí). Los nombres llevan el prefijo `adelpos_` y una prueba lo exige | Comprobarlo en el VPS con `nginx -T` antes de recargar | Fase 5, n.º 8 |
| 9 | **El clon y `composer install` son de `root`** (sin scripts ni complementos), porque la tarea diaria corre como `root` | Un usuario de despliegue propio con `sudo` limitado | Fase 6, n.º 2 |
| 10 | La tarea diaria llama a **`php8.3`**, no a `php` | `php`, si el VPS siempre apunta a 8.3 | Fase 6, n.º 5 |
| 11 | La verificación pública dice **«Sin activar»** de una licencia todavía sin fechas (antes decía «Emitida») | Conservar «Emitida» | Fase 4, n.º 6 |
| 12 | `bin/verify-deployment.php` **no abre el panel** (crearía una sesión anónima); el entorno esperado es **`test`** por omisión; el certificado se advierte a **14 días** y la tarea a las **36 horas** | Revisar también `/login`; exigir la opción del entorno; otros plazos | Fase 7, n.º 1, 5 y 6 |
| 13 | Los borradores `docs/CONTRATO_LICENCIAS_ADEL_POS_v2.md` y `_v3.md` **no se versionan ni se borran** (el v3 es idéntico al adoptado) | Borrarlos | Fase 0, n.º 2 |
| 14 | Queda en `/private/tmp/adelpos-license-stack-b9d1a4a88869` una carpeta de una corrida **anterior a esta etapa**; no la borré porque no la creó esta etapa | Borrarla (son datos sintéticos de prueba) | — |

### E5-8.6 Pendiente para después del despliegue

| Qué | Quién |
| --- | --- |
| Desplegar con `DEPLOY_UBUNTU_24_04.md` y correr `bin/verify-deployment.php`: todo en OK salvo, como mucho, la tarea diaria hasta su primera ejecución | El propietario |
| Copiar `shared/llaves-publicas-test.json` al proyecto de AD-EL POS antes de activar la llave (paso 8) | El propietario |
| Ensayar la restauración (paso 12.3) y comprobar que el respaldo diario llega fuera del VPS | El propietario |
| Revisar con `nginx -T` que ningún nombre de AIDEX choque con los `adelpos_` (consulta 8) | El propietario |
| Integración en AD-EL POS con `docs/INTEGRACION_ADEL_POS.md` y sus 14 pruebas contra `licensing.sicrat.com` | Etapa de integración |
| Llaves de producción y dominio definitivo; avisos por correo y a los clientes; pasarela de pagos, facturación e impuestos | Sin etapa asignada |

---

# Avance — Etapa 6: contrato V1.1, ADEL POS Cloud y desbloqueo de hora

Especificación: [docs/ETAPA_6_CONTRATO_V1_1_CLOUD_Y_DESBLOQUEO.md](docs/ETAPA_6_CONTRATO_V1_1_CLOUD_Y_DESBLOQUEO.md). Fuente de verdad: el contrato **V1.1**, adoptado en la Fase 0 y sin cambios después. Las decisiones del propietario para la etapa están en `DECISIONS.md`, sección 19, y las técnicas en la sección 20.

El propietario pidió trabajar las fases 0 a 8 sin detenerse. Lo que el contrato o la especificación no resuelven se decide con el criterio más conservador y coherente con el contrato, se aplica y queda como **consulta al propietario** en el cierre, con su alternativa.

**Versiones de PHP (decisión 7):** en cada fase la suite completa corre solo en PHP 8.3; PHP 8.5 una sola vez, en el cierre. Playwright en las fases que cambian el panel y en el cierre.

**Entorno de pruebas.** El de la etapa 5: MySQL 8.0.46 oficial (`/usr/local/mysql`), socket `/tmp/mysql.sock`, usuario `root` de pruebas, PHP 8.3.36 con su PHP-FPM, Nginx, OpenSSL 3 y `pdftotext` de Homebrew, Go 1.25.5 y Node 26. Al empezar, la MariaDB de XAMPP ocupaba el puerto 3306 y el servicio de MySQL estaba detenido; sin `sudo` no se puede arrancar el servicio del sistema, así que las pruebas corren con **el mismo binario `mysqld` 8.0.46** como proceso del usuario, con sus datos en una carpeta temporal fuera del repositorio, el mismo socket y la misma cuenta de pruebas (`--no-defaults`, puerto 3307, sin X Protocol). Es una base solo de pruebas que se borra al terminar.

## Etapa 6 · Fase 0 — Adopción del contrato V1.1

Fecha: 2026-11-30. Estado: **cerrada**.

### E6-0.1 Estado de partida

| Comprobación | Resultado |
| --- | --- |
| Commit | `b70f0f3` «Contrato de Licencias», del propietario, un commit después de la etiqueta `v1.0.0` (`309dcff`): solo agrega los borradores `docs/CONTRATO_LICENCIAS_ADEL_POS_v2.md` y `_v3.md`. Árbol limpio, salvo dos archivos nuevos sin versionar en `docs/`: la especificación de esta etapa y el contrato `_v4` |
| PHPUnit, PHP 8.3.36 | **506 pruebas, 29 578 aserciones**, todas OK (3 min 39 s), en una copia limpia de `b70f0f3` (`git worktree` con su propia copia de `vendor/`). Una prueba omitida: `CodeStyleTest::testFormatterAgreesWithTheCommittedCode`, porque la copia limpia no tiene `node_modules`; en el árbol de trabajo sí corre (las 29 581 aserciones de la etapa 5 son estas más sus 3) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

### E6-0.2 Contrato V1.1

| Archivo | SHA-256 |
| --- | --- |
| `docs/CONTRATO_LICENCIAS_ADEL_POS_v4.md` (recibido) | `bb0e1cfed215ec58d7b63fa1535ff3c66ee62c1266caba00e67aa6370edf0341` |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` (adoptado, con el nombre de siempre) | `bb0e1cfed215ec58d7b63fa1535ff3c66ee62c1266caba00e67aa6370edf0341`: idéntico byte por byte (`cmp`) |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` en la versión 1.0.0 (V1.0 definitiva) | `e3435f16e27e11c85ac263ef2accfa72aad07cf30dbcdee0a0b8b22326314058` |

- La especificación cita el archivo como `../CONTRATO_LICENCIAS_ADEL_POS_v4.md`; el único con ese nombre está en `docs/` (DECISIONS, sección 20, Fase 0, n.º 1). Queda sin versionar y sin tocar, como los borradores de la etapa 5; se versiona la especificación de la etapa.
- `StageClosureTest::testTheContractWasNotModified` comprueba el SHA-256 nuevo, y `DECISIONS.md`, sección 2, registra los tres.
- `DECISIONS.md`: sección 2 (la V1.1 es el contrato vigente y sus cambios están en su Anexo B), sección 19 (las 8 decisiones del propietario) y sección 20 (decisiones técnicas de la etapa).

### E6-0.3 Formato del código comercial (§8.3)

| Regla del contrato | Código | Prueba |
| --- | --- | --- |
| Alfabeto `23456789ABCDEFGHJKMNPQRSTUVWXYZ`, 31 símbolos, sin `0`, `1`, `I`, `L` ni `O` | `ActivationCode::ALPHABET`, idéntico | `testTheAlphabetIsTheContractsThirtyOneSymbols` (nueva) |
| 15 símbolos elegidos al azar de forma independiente | `random_int` por símbolo | `testEverySymbolCanAppearInEveryPositionIndependently` (nueva): en 6 000 códigos, cada símbolo aparece en cada una de las 15 posiciones |
| Grupos 3-4-4-4 con guiones | `format()` | `testRepresentativeRandomCodesUseExactAlphabetAndDoNotCollide` |
| Sin dígito de control | No hay | `testThereIsNoCheckDigit` (nueva): cambiar cualquier símbolo de cualquier posición deja un código bien formado |
| Con o sin guiones (exactamente en esa agrupación o los 15 seguidos), mayúsculas o minúsculas, espacios en los extremos | `normalize()` | `testAcceptedInputIsExactlyWhatTheContractLists` (nueva): 8 formas aceptadas y 21 rechazadas (otras agrupaciones, guiones de más o en los extremos, símbolos de más o de menos, espacios en medio, tabulador, salto de línea, retorno, tabulador vertical, nulo, espacio duro, solo espacios) |
| Cualquier otro texto recibe la misma respuesta que un código desconocido (`404 LICENSE_NOT_FOUND`) | `ActivationService::licenseForCode` | `ActivationsTest::testTheApiAcceptsTheCodeFormatOfTheContractAndNothingElse` (nueva): por la API, con espacios y en minúsculas activa; cuatro códigos mal formados reciben exactamente el mismo error que uno desconocido |

**Única diferencia encontrada y corregida:** el normalizador quitaba con `trim()` también tabuladores, saltos de línea, retornos, el tabulador vertical y el carácter nulo de los extremos; ahora solo el espacio. **No cambia nada observable**: por la API esos caracteres se rechazan antes, en la validación general de cada campo (`400 INVALID_REQUEST`), y el código de un `.licreq` nunca se busca. Por eso no se detuvo la etapa; queda como consulta al propietario (DECISIONS, sección 20, Fase 0, n.º 2).

### E6-0.4 Reglas comprobadas quitándolas una a la vez

| Regla | Resultado |
| --- | --- |
| El contrato vigente es la V1.1 sin un byte de diferencia (un espacio de más en el título) | Detectada: `StageClosureTest` |
| Solo el espacio se quita de los extremos (`trim()` sin lista) | Detectada: `ActivationCodeTest` |
| Se aceptan minúsculas (sin `strtoupper`) | Detectada: `ActivationCodeTest` |
| Exactamente 15 símbolos seguidos (16 en el patrón) | Detectada: `ActivationCodeTest` |

### E6-0.5 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **511 pruebas, 36 116 aserciones**, todas OK (3 min 38 s). Las 5 pruebas nuevas son las del formato del código comercial |
| Playwright | No aplica: el panel no cambió |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos (293 archivos) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 6 · Fase 1 — Correcciones del primer despliegue y G-1

Fecha: 2026-11-30. Estado: **cerrada**.

### E6-1.1 Qué cambió

| Punto | Cambio |
| --- | --- |
| 1.1 G-1 en línea | `ActivationService::execute` compara primero el `request_id` guardado (vía, acción y digest del contenido normalizado) y, si es distinto, responde `409 REQUEST_CONFLICT` **sin verificar la prueba**, sin consumir el desafío nuevo y sin guardar otra respuesta. Un reintento idéntico recibe la respuesta guardada. La comparación se repite dentro de la transacción para dos peticiones simultáneas |
| 1.1 G-1 sin internet | Al importar un `.licreq`, el `request_id` se compara antes de verificar la firma (`OfflineRequest::parse`, separado de `verify`) |
| 1.2 `configure.php` | Pide la contraseña de la cuenta de la aplicación dos veces (y la rechaza vacía), prueba la conexión sin elegir la base y, si falla, no escribe nada y dice «No se pudo entrar a MySQL con la cuenta de la aplicación. Revisa la contraseña.» (o, si MySQL no responde, el mensaje de conexión de 1.3), sin el DSN ni la contraseña. `--skip-connection-test`, solo para las pruebas, documentada en la ayuda |
| 1.3 Consola | `consoleFailure`: 1045 → «MySQL rechazó la contraseña de la cuenta configurada. Revisa DB_PASSWORD en la configuración.» (o, con `--user`, «…la contraseña que escribiste…»); 2002 → «No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.». Nunca el DSN, la cuenta, la contraseña ni el mensaje original. `Database::errorCode` lee el código de MySQL de un `PDOException` |
| 1.4 Conflicto al guardar | `Problem::stale` en todos los formularios con versión (licencia, información administrativa, decisiones y liberación sin internet, planes, clientes y productos). El panel vuelve a pintar el formulario con lo escrito, la lista «Qué cambió mientras editabas» (`ReadRepository::changesSince`) y la versión nueva: guardarlo otra vez es la confirmación. Nunca se rellenan contraseñas, códigos ni casillas «Entiendo…» |
| 1.5 Guía | `DEPLOY_UBUNTU_24_04.md`: Certbot (1.3); subir rama y etiqueta y comprobarlas, y el error `--detach does not take a path argument` con `fetch --tags` (1.2 y 3.2, ya con `v1.1.0`); la contraseña de `adelpos_license_app` dos veces y la prueba de conexión (5); comandos con contraseña uno por uno (5 a 8, y 12.3); `shared/keys/test` creada en el paso 2 y comprobada después del 5 y del 8; el identificador real con `--action=list` justo antes de `activate` (8); `nginx -T` antes y después de instalar el sitio (10.2); la comprobación de `/.well-known/acme-challenge/` en el puerto 80 (10.3; el ejemplo de Nginx ya lo tenía, con su prueba en `NginxConfigTest`); `REVOKE` de los permisos de `adelpos_license_app` sobre la base del ensayo antes de borrarla (12.3); y tres filas nuevas en problemas comunes (16) |

La guía la redactó un agente en una copia aislada y la integré revisándola; su revisión encontró el defecto de la prueba de conexión con la base elegida (error 1044 en una instalación nueva), que se corrigió aquí (DECISIONS, sección 20, Fase 1, n.º 3).

### E6-1.2 Pruebas

| Archivo | Pruebas | Qué comprueba |
| --- | --- | --- |
| `tests/Integration/ActivationsTest.php` | 3 nuevas | El mismo `request_id` con otro desafío válido y bien firmado, en `activate`, `refresh`, `transfer` y `deactivate`: 409, el desafío nuevo sin consumir, sin respuestas ni eventos nuevos, el reintento idéntico byte por byte y el desafío usable con un `request_id` nuevo; el conflicto con una prueba que no verifica; y dos procesos simultáneos con el mismo `request_id` y desafíos distintos: uno 200 y otro `REQUEST_CONFLICT`, con el desafío del segundo sin usar |
| `tests/Integration/OfflineTest.php` | 1 nueva | Un `.licreq` con un `request_id` ya usado, otro contenido y una firma inválida recibe 409, no 401 |
| `tests/Integration/ConsoleCommandsTest.php` | 6, nuevo | `configure.php` con una terminal de verdad (pty): las dos contraseñas, distintas, vacía, rechazada por MySQL, MySQL sin responder, una cuenta todavía sin permisos sobre la base, `--skip-connection-test` y su ayuda; `preflight.php` y `migrate.php` con la contraseña rechazada y sin conexión, sin filtrar nada; `migrate.php --user` con una contraseña mal escrita |
| `tests/Integration/ProductionHttpTest.php` | 1 ampliada | El conflicto real de un cliente y de una licencia: 409, lo escrito, «Qué cambió…» con la operación, la fecha, quién y la nota, la versión nueva, nada guardado encima del otro y la segunda confirmación que sí guarda |
| `tests/Unit/DeployGuideTest.php` | 10 nuevas | Cada corrección de 1.5 leyendo la guía, con su orden (por ejemplo, `list` inmediatamente antes de `activate`, `REVOKE` antes de `DROP DATABASE`) y que la sustitución `GRANT` → `REVOKE` de 12.3 produce las sentencias exactas de `RuntimeGrants` |

### E6-1.3 Reglas comprobadas quitándolas una a la vez

Código (15, todas detectadas): comparar antes de verificar la prueba; volver a verificar la prueba antes de comparar (el defecto G-1); la comparación dentro de la transacción (con la prueba de dos procesos); el `.licreq` que compara antes de la firma; las dos contraseñas iguales; la contraseña vacía; la prueba de conexión; la conexión sin `dbname`; el mensaje 2002 de `configure.php`; los mensajes 1045 y 2002 de la consola y el de `--user`; el formulario en conflicto con lo escrito; la lista de cambios de la licencia y la de la auditoría.

Guía (39, todas detectadas por `DeployGuideTest`): cada texto nuevo de 1.5, quitado uno a la vez (detalle en DECISIONS, sección 20, Fase 1, n.º 6).

Una regla que agregué y quité por redundante: no volver a marcar las casillas «Entiendo…» después de un conflicto. Ninguna plantilla las vuelve a marcar nunca, así que no tenía efecto ni se podía probar.

**Hallazgo de herramientas:** Prettier con su complemento de PHP reescribió `(require $archivo)['clave']` como `require $archivo['clave']`, que cambia el significado. Solo pasó en una prueba nueva y se evitó leyendo el archivo en otro proceso; se revisó el diff completo y no hay otro `require` alterado.

### E6-1.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **531 pruebas, 36 503 aserciones**, todas OK (4 min 7 s) |
| Playwright completo (el panel cambió por 1.4) | OK: panel, pantallas, ciclo comercial, transferencias, sin internet y dispositivos de confianza; 48 capturas; datos sintéticos eliminados |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos (294 archivos) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 6 · Fase 2 — Contenido firmado 1.1 y verificador

Fecha: 2026-11-30. Estado: **cerrada**.

### E6-2.1 Qué cambió

| Pieza | Cambio |
| --- | --- |
| Firma (2.1) | `LicenseContent`: `schema_version: "1.1"` y el campo 22, `feature_terms`, siempre presente. Antes de firmar valida las claves iguales en `features` y `feature_terms`, los valores `true`, y cada condición con exactamente `source`, `until` (seis decimales) y `grace_days`, con los valores del §11.5 según el tipo. `RevisionPublisher` firma `cloud` con las condiciones guardadas en la licencia; sin función, `"features": {}` y `"feature_terms": {}`; las revisiones de cierre conservan lo que había |
| Datos | Migración `010_funciones_de_la_licencia.sql`: el estado de ADEL POS Cloud en `licenses`, con su restricción `chk_license_cloud` |
| Módulos | Ya no se habilitan (contrato V1.1: la única función es `cloud`); el panel muestra una nota de ADEL POS Cloud en su lugar (DECISIONS, sección 20, Fase 2, n.º 2) |
| Esquemas (2.2) | `license.schema.json` admite `"1.0"` (sin `feature_terms`) y `"1.1"` (con `feature_terms` obligatorio). `unlock.schema.json` nuevo, con el contenido de §9.3 |
| Verificador Go (2.2) | Acepta 1.0 y 1.1; `EvaluateFeature` aplica las cuatro condiciones del §4.1 (un problema dentro de `feature_terms` deja inactiva la función sin rechazar la licencia; `features.cloud` distinto de `true` la rechaza); `VerifyUnlock` (§9.3, `typ` cruzado en los dos sentidos); ejecuta todos los casos |
| Casos de prueba | Los nuevos de §13 (generados con `generate-fixtures.php` y comprobados con `--check`): 8 licencias con funciones, 6 que solo evalúa el cliente, 6 negativos de funciones, 34 evaluaciones de funciones, compatibilidad con `v1.0.0`, desbloqueos (1 válido y 23 casos), el reintento `409 REQUEST_CONFLICT` y 25 cobros de ADEL POS Cloud con su resultado esperado. Los de la 1.0, sin cambios |
| Compatibilidad (2.3) | `tests/Unit/LegacyVerifierCompatibilityTest.php`: extrae `contracts/v1/verify/` de la etiqueta `v1.0.0` con `git archive` y lo corre con Go sin red contra las licencias 1.1. **Las acepta todas** (14: con y sin `cloud`, y las que solo evalúa el cliente); solo rechaza, igual que el verificador 1.1, `cloud` con un valor distinto de `true` y un desbloqueo presentado como licencia. No hubo que detenerse |
| OpenAPI | `server_time` en el desafío (y en el servidor, adelantado de la Fase 5), el patrón de `license_key`, la regla del 409 y los dos esquemas |
| Paquete | Incluye `unlock.schema.json` |

Los archivos del contrato los preparó un agente en una copia aislada, a partir del contrato y sin el código del servidor; yo los integré y los concilié con el servidor (DECISIONS, sección 20, Fase 2, n.º 5). Sus decisiones no escritas en el contrato están en las consultas del cierre.

### E6-2.2 Pruebas

| Archivo | Qué comprueba |
| --- | --- |
| `tests/Unit/LicenseContentTest.php` | El contenido 1.1 con y sin `cloud` en cada caso del §11.5 y en un cierre; 36 casos inválidos nuevos (cada regla de `feature_terms` y del §11.5), y cuáles puede expresar el esquema |
| `tests/Unit/ContractFilesTest.php` | 7 pruebas nuevas del agente (archivos, grupos, `--check`, verificador, patrón de `license_key` contra `ActivationCode::normalize`); las licencias 1.0 cumplen el esquema y el servidor ya no las firma; las 1.1 las firma idénticas |
| `tests/Unit/LegacyVerifierCompatibilityTest.php` | La compatibilidad con el verificador `v1.0.0` |
| `tests/Integration/ActivationsTest.php` | Firma con las condiciones guardadas y su orden exacto; una prueba con tolerancia 0; condiciones inválidas que no se firman y revierten todo; el cierre que conserva la función; módulos rechazados y un módulo de datos anteriores que impide firmar; `server_time` del desafío |
| `tests/Integration/ContractDataModelTest.php` | La restricción `chk_license_cloud`: 39 asignaciones aceptadas o rechazadas en los tres tipos |
| Pruebas adaptadas | Las que usaban módulos como «cambio de derechos firmado» usan `MySqlFixture::toggleCloud`; `InitialSchemaTest` con la migración 010 |

### E6-2.3 Reglas comprobadas quitándolas una a la vez

Servidor (24, todas detectadas): la versión 1.1; `feature_terms` como objeto; solo `cloud`; las mismas claves en los dos objetos; los campos exactos de la condición; `source`; `until`; `features.cloud` igual a `true`; perpetua por plan; prueba como agregado; la tolerancia según el origen; `until` no posterior a `expires_at`; la firma de la condición guardada y de su tolerancia; la firma de `cloud` cuando hay estado; el rechazo de módulos; `server_time`; y las cinco condiciones de la restricción de la base. Dos comprobaciones no se detectaban porque eran redundantes (el rango 0 a 30 y el entero de `grace_days`, que la regla de tolerancia del §11.5 ya exige con su valor exacto): se quitaron. Una regla no tenía prueba (`"cloud": false`): se agregó.

Verificador Go (38, todas detectadas, por el agente): ver el detalle en DECISIONS, sección 20, Fase 2, n.º 5, y las consultas del cierre.

### E6-2.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **572 pruebas, 37 642 aserciones**, todas OK |
| `generate-fixtures.php --check` | Sin cambios en los de la 1.0; los de la 1.1, comprobados |
| Verificador Go 1.25.5 | OK en todos los grupos, los de la 1.0 y los de la 1.1 |
| Verificador de `v1.0.0` | Acepta las 14 licencias 1.1 |
| Playwright completo (el panel cambió: sin casillas de módulos) | OK; 48 capturas. La expectativa del resumen pasó de «Módulos» a «ADEL POS Cloud» |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 6 · Fase 3 — Reglas comerciales de ADEL POS Cloud

Fecha: 2026-11-30. Estado: **cerrada**.

### E6-3.1 Qué cambió

| Pieza | Qué hace |
| --- | --- |
| Migración `011_adel_pos_cloud.sql` | `plans.includes_cloud` (ningún plan la incluye al empezar), `products.cloud_addon_price` (vacío al empezar), el concepto y plazo `cloud_addon` en el registro de pagos, la tabla `license_cloud_events` (historial de solo inserción) y la alerta `cloud_plan_removed` |
| `Domain\CloudCharge` | El cobro del agregado: cortes de la licencia en suscripción y ancla del primer pago en perpetua; primer pago proporcional (días restantes ÷ días del periodo, redondeo al centavo con la mitad hacia arriba); pagos siguientes dentro de la tolerancia (`until` + 5 días, exclusivo) por un mes completo y, fuera de ella, proporcional otra vez (suscripción) o ancla nueva (perpetua); el tope de `expires_at` |
| `CalendarPeriod::cutsAround` y `calendarDaysBetween` | El corte siguiente y el anterior a una fecha local, y los días de calendario locales entre dos instantes |
| `Domain\CloudEntitlement` | La función por plan después de cada operación (DECISIONS, sección 20, Fase 3, n.º 1 a 4) |
| `Application\CloudService` | Precio del agregado (solo el superadministrador, auditado); activar y pagar el agregado con su vista previa; quitarlo con motivo; y `decide()`, que usan las demás operaciones |
| Operaciones existentes | La primera activación, la renovación, la conversión, el cambio de plan, el cambio programado (también por la tarea diaria) y la propagación del catálogo deciden la función por plan; quitarla de un plan exige confirmación y deja una alerta por licencia |
| Panel | Solo la casilla «Incluye ADEL POS Cloud» del plan y su confirmación; lo demás es de la Fase 6 |

### E6-3.2 Pruebas

| Archivo | Qué comprueba |
| --- | --- |
| `tests/Unit/CloudChargeTest.php` | Los 25 cobros de los archivos de prueba del contrato, calculados a mano por separado: meses de 28, 29, 30 y 31 días, pago el día del corte (antes y después de su hora) y el día anterior, pagos siguientes en tiempo, en el límite y fuera de tolerancia, en suscripción y en perpetua, el tope de `expires_at`, ancla 31, precio vacío y los cambios de horario de Nueva York (hora inexistente y hora repetida); y un pago cuya fecha local no es la de UTC |
| `tests/Unit/CloudEntitlementTest.php` | Cada rama de la regla por plan |
| `tests/Integration/CloudCommerceTest.php` | 16 pruebas: el catálogo inicial y quién lo configura; por plan al activar en suscripción y prueba, nunca en perpetua; marcar un plan con y sin propagación y al renovar; dónde se vende el agregado; primer pago proporcional, mensual y tardío en suscripción con sus pagos y revisiones; el tope del vencimiento y renovar primero; el ancla de la perpetua; subir a un plan que la incluye y propagar terminan el agregado sin reembolso; la bajada programada con renovación anticipada y la tarea diaria; quitarla de un plan (confirmación, alertas, renovación anticipada que no la extiende, prueba hasta su fin, fin después de la tolerancia); quitar el agregado; transferir; convertir una prueba; la prueba que cambia de plan; una firma imposible que revierte el pago, la condición y el evento; y que los pagos del agregado no entran en la bonificación |
| `tests/Integration/ContractDataModelTest.php` | Las restricciones nuevas de la base (casilla del plan, precio, concepto y plazo del pago, historial y alerta) |

### E6-3.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **51 reglas**, todas detectadas:

| Grupo | Reglas |
| --- | --- |
| Regla por plan (11) | sin activar; la perpetua conserva el agregado y nunca la tiene por plan; por plan hasta el vencimiento; el tope de la bajada programada (y que no aplica si el plan de destino la incluye); el agregado dentro del vencimiento; nunca se extiende; termina en la bajada y en la conversión; la prueba sigue a su plan; termina pasada la tolerancia; solo las operaciones del contrato |
| Cobro (7) | tolerancia de 5 días exclusiva; tope del vencimiento; redondeo con la mitad hacia arriba; ancla en el primer pago; un mes en tiempo; el día del corte cubre el periodo completo; días de calendario locales |
| Servicio (14) | prueba sin agregado; solo activada; no si el plan la incluye (y sí en una perpetua cuyo plan la incluye); no revocada; monto obligatorio; sugerido = cobro calculado; firma al pagar y al quitar; motivo para quitar; quitar exige agregado; evento solo si cambia; ancla solo en perpetua; precio solo del superadministrador |
| Operaciones (12) | se decide al activar, renovar, convertir (y se quita antes de volverse perpetua), cambiar de plan y en la bajada programada; quitarla exige confirmar; una alerta por licencia; incluirla llega a las existentes, solo si se eligió, y firma; la casilla del plan |
| Base (6) | concepto con su plazo; pago solo en un pago del agregado; retiro con motivo; estados completos; precio no negativo; casilla sí o no |

### E6-3.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **599 pruebas, 37 855 aserciones**, todas OK |
| Playwright completo (cambió el formulario del plan) | OK; datos sintéticos eliminados |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 (se revisa al cerrar cada fase) |

---

## Etapa 6 · Fase 4 — Desbloqueo de hora

Fecha: 2026-12-01. Estado: **cerrada**.

La preparó un agente en una copia aislada, a partir del commit de la Fase 2, y la integré sobre la Fase 3 (conflictos solo en `App.php`, `SCHEMA.md` e `InitialSchemaTest`, por las tablas y migraciones de las dos fases).

### E6-4.1 Qué cambió

| Pieza | Qué hace |
| --- | --- |
| `Domain\UnlockContent` | Los diez campos de §9.3 en su orden y su validación antes de firmar: `expires_at` = `issued_at` + 24 horas exactas |
| `Jws` y `SigningKeys` | Firman también con `typ` `adelpos-unlock+jws`, con la misma llave activa del entorno; solo los dos `typ` del contrato |
| `Application\TimeUnlocks` | «Generar desbloqueo de hora»: solo con activación vigente (cualquier tipo y estado temporal, incluso vencida; nunca revocada ni sin activar), roles de las aprobaciones sin internet, motivo obligatorio y nueva autenticación; `unlock_id` nuevo, `issued_at` la hora del servidor; registro y auditoría sin el archivo. No firma revisión ni cambia nada de la licencia |
| Migración `012_desbloqueos_de_hora.sql` | `license_unlocks`, de solo inserción, con sus restricciones; la cuenta de la aplicación, solo `SELECT, INSERT`; `preflight` la revisa |
| Panel | El botón en la barra de acciones, su confirmación (computadora abreviada y «vence en 24 horas»), la descarga `adelpos-desbloqueo-<8>-<AAAAMMDD-HHMM>.unlock` y la sección «Desbloqueos de hora» |

### E6-4.2 Pruebas

| Archivo | Qué comprueba |
| --- | --- |
| `tests/Unit/UnlockContentTest.php` | 4 pruebas: contenido exacto y orden, cada regla de validación, `typ` y el nombre del archivo con horario de verano y cambio de día |
| `tests/Integration/TimeUnlockTest.php` | 9 pruebas: contenido exacto byte por byte, encabezado, firma y `unlock.schema.json`; 24 horas exactas, la licencia intacta, el registro, la auditoría y que el archivo no queda en la base; `unlock_id` distinto en cada generación y el mismo formulario que nunca firma dos veces; roles; licencias revocada, sin activar, liberada, retirada y transferida (rechazadas) y vencida (aceptada); motivo y nueva autenticación; restricciones de la tabla y que la cuenta no puede modificarla ni borrarla; contenido inválido nunca firmado; `preflight`; y **el verificador de referencia en Go**: acepta el `.unlock` del servidor (la hora confiable pasa a ser `issued_at`), lo rechaza vencido, y rechaza el `.unlock` presentado como licencia y la licencia presentada como desbloqueo (`invalid_header`) |
| `tests/Integration/ProductionHttpTest.php` | 1 nueva, con Nginx y PHP-FPM: botón, confirmación, 422 sin motivo, descarga con su nombre y cabeceras, la sección, la auditoría, 409 sin computadora, el operador y la cuenta de consulta |
| Playwright | `tests/unlock-panel.cjs` (nuevo) y `tests/screens-panel.cjs`: la confirmación, la descarga del archivo con su contenido, la sección y el historial, en escritorio y teléfono |

### E6-4.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **55 reglas** (contenido y orden, vigencia, `typ`, acceso, estado de la licencia, firma y registro, que `Operations` no guarde el archivo, la barra de acciones, el panel, los permisos, `preflight` y las restricciones de la tabla): **54 detectadas**. La que no se detecta es una defensa duplicada de `RevisionPublisher` que no se puede disparar (DECISIONS, sección 20, Fase 4, n.º 9). Los bloqueos compartidos son de concurrencia y no los detecta ninguna prueba.

### E6-4.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36**, con las Fases 3 y 4 juntas | **613 pruebas, 38 083 aserciones**, todas OK |
| Playwright completo (el panel cambió) | OK, con la confirmación, la descarga y la sección de los desbloqueos |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

---

## Etapa 6 · Fase 5 — API, OpenAPI y casos de prueba

Fecha: 2026-12-01. Estado: **cerrada**.

### E6-5.1 Qué hay y dónde quedó

| Pide la especificación | Dónde quedó |
| --- | --- |
| `server_time` en la respuesta del desafío (§8.1) | Fase 2: `ActivationService::challenge`, después de los otros tres campos; `ActivationsTest::testTheChallengeAnswersWithTheServerTimeAfterItsOtherFields` |
| OpenAPI: `server_time`, el patrón de `license_key` (§8.3), la regla del `409 REQUEST_CONFLICT` y los dos esquemas | Fase 2: `contracts/v1/openapi.yaml`; `ContractFilesTest` compara rutas, campos, errores y ejemplos con el código, y el patrón de `license_key` con `ActivationCode::normalize` |
| Todos los casos nuevos del §13 con `generate-fixtures.php --check`, y los cobros de ADEL POS Cloud con su resultado esperado | Fase 2: `contracts/v1/fixtures/` y `vectors.json` (licencias 1.1, funciones evaluadas, compatibilidad con `v1.0.0`, desbloqueos, reintento y 25 cobros). Los cobros los reproduce el servidor uno por uno (`CloudChargeTest`, Fase 3) |
| El verificador de referencia ejecuta todos los casos, los nuevos y los de la 1.0 | Fase 2: `ContractFilesTest::testGoReferenceVerifierRunsEveryFixtureCase` |

### E6-5.2 Lo que agrega esta fase

`HttpApiTest::testAReusedRequestIdBehavesOverHttpAsTheSharedFixtureDocuments`: los cuatro pasos del caso de reintento de `vectors.json` (`request_conflicts`), contra el servidor real por HTTP: activa (200); el mismo `request_id` con otro desafío bien firmado responde 409 `REQUEST_CONFLICT` con el `request_id` y `details` del caso; el reintento idéntico recibe los mismos bytes del primer paso; y el desafío del segundo paso sirve con un `request_id` nuevo.

### E6-5.3 Reglas comprobadas quitándolas una a la vez

| Regla | Resultado |
| --- | --- |
| Comparar antes de verificar la prueba (G-1), ahora por HTTP | Detectada |

### E6-5.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **614 pruebas, 38 106 aserciones**, todas OK |
| `generate-fixtures.php --check` y verificador Go | OK (dentro de la suite) |
| Playwright | No aplica: el panel no cambió |

---

## Etapa 6 · Fase 6 — Panel

Fecha: 2026-12-01. Estado: **cerrada**.

### E6-6.1 Qué cambió

| Pantalla | Cambio |
| --- | --- |
| Editor de planes | Casilla «Incluye ADEL POS Cloud» (Fase 3) y, si el plan la incluye, la vista previa de quitarla: cuántas licencias y qué clientes la tienen hoy por ese plan, con la casilla para confirmar |
| Catálogo de planes | Columna «ADEL POS Cloud» y el precio mensual del agregado, que edita el superadministrador |
| Detalle de la licencia | Sección «ADEL POS Cloud»: estado, hasta cuándo con su tolerancia, próximo corte, precio del agregado, aviso si el plan dejó de incluirla, las acciones que aplican (Activar agregado, Registrar pago del agregado, Quitar agregado) o por qué no aplican, y el historial. El resumen muestra el estado con un enlace |
| Activar o pagar el agregado | Página con la vista previa: cobro proporcional («N de M días») o completo, desde cuándo cubre, el corte y la vigencia nueva, y la confirmación con los campos de cobro |
| Quitar el agregado | Página con qué pasará, motivo obligatorio y «Entiendo…» |
| Lista de licencias | Filtro «Con ADEL POS Cloud» (por plan, agregado o sin ella) y la etiqueta junto al plan |
| Resumen | Agregados que vencen en 7 días; los cobros del agregado con el concepto «ADEL POS Cloud» |
| Alertas | «Avisar al cliente: ADEL POS Cloud deja de estar incluida», con lo que pasó y enlace a la sección |
| Detalle del cliente | Columna «ADEL POS Cloud» en sus licencias |
| Constancias | La línea «ADEL POS Cloud: incluida en el plan / agregado mensual, vigente hasta …», sin montos; sin la función, no aparece |
| Desbloqueos de hora | La acción y la sección de la Fase 4 |
| Conflicto al guardar | Los formularios nuevos usan el comportamiento de 1.4 (versión de la licencia y del catálogo) |

### E6-6.2 Pruebas

| Archivo | Qué comprueba |
| --- | --- |
| `tests/Integration/PanelQueriesTest.php` | El filtro «Con ADEL POS Cloud» (por plan, agregado, sin ella); los agregados que vencen en 7 días de calendario en la zona del cliente (uno a 9 días queda fuera aunque falten menos de 9 × 24 horas; una licencia revocada no se cobra); quién la perdería al quitarla de un plan |
| `tests/Integration/ProductionHttpTest.php` | Sobre la pila real: la sección sin la función (con «Activar agregado», sin «Quitar agregado»), una prueba sin la acción y con su motivo, el intento por otra vía (422 con el motivo), el precio del catálogo, la vista previa, el pago, la sección con el agregado (sin «Activar agregado»), quitarlo sin motivo (422) y con él, el historial y el filtro de la lista |
| `tests/Integration/CommercialDeliveryTest.php` | La constancia sin la línea de ADEL POS Cloud y, con el agregado, «Agregado mensual, vigente hasta…» sin montos |
| `tests/Unit/ViewTest.php` | El texto de la alerta «Avisar al cliente: ADEL POS Cloud deja de estar incluida» |
| Playwright (`tests/cloud-panel.cjs`, nuevo) | El precio del agregado; la sección; activar el agregado con su vista previa; la lista filtrada y la etiqueta; el cliente; quitar el agregado; la casilla del plan y la vista previa de quitarla. Capturas de escritorio y teléfono (390 px) de cada pantalla nueva |

### E6-6.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **12 reglas**: el filtro por origen y «sin ella»; los 7 días de calendario y que no se cobre una revocada; quién la perdería; el agregado nunca en una prueba; «Quitar» solo con agregado; «Activar» solo sin agregado; la explicación de por qué no aplica; la línea de la constancia solo con la función y con su origen y fecha; y el texto de la alerta. Dos no se detectaban al principio (los 7 días de calendario y «Activar» solo sin agregado): se reforzaron las pruebas y ahora se detectan las 12.

### E6-6.4 Capturas revisadas

`license-cloud-active-desktop.png` (la sección con el agregado: estado en azul, hasta cuándo, tolerancia, próximo corte, precio, las dos acciones y el historial con el pago) y `license-cloud-addon-desktop.png` (la vista previa de una perpetua: primer pago, mes completo, el día de los cortes y la confirmación con el monto sugerido). Las demás (`plans-cloud`, `license-cloud-section`, `license-cloud-remove`, `plan-cloud` y sus versiones de teléfono) se generaron sin desbordamiento.

### E6-6.5 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **616 pruebas, 38 164 aserciones**, todas OK |
| Playwright completo | OK; 64 capturas; datos sintéticos eliminados |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

---

## Etapa 6 · Fase 7 — Documentación y actualización del VPS

Fecha: 2026-12-01. Estado: **cerrada**.

### E6-7.1 Qué cambió

| Documento o herramienta | Cambio |
| --- | --- |
| `docs/INTEGRACION_ADEL_POS.md` | Reescrita para la V1.1: contenido 1.1 y compatibilidad (el verificador de `v1.0.0` acepta las licencias 1.1), evaluar una función (§4.1, con `ahora_efectivo`), «hora no confiable» y su fila de la tabla de operaciones, importar un `.unlock`, el `server_time` del desafío y por qué no es hora confiable, G-1, cupos por terminal (decisión 5 del propietario), el formato del código comercial y la consulta antes de que venza el `until` de `cloud`. Base: el verificador de la etiqueta `v1.1.0` |
| `docs/INTEGRACION_CLOUD.md` (nuevo) | Para el proyecto ADEL POS Cloud: llaves por entorno, reglas de §10.1, `EvaluateFeature` con cada motivo, qué hacer ante una revisión menor, otro destinatario o una transferencia, y la limitación del retiro anticipado |
| `DEPLOY_UBUNTU_24_04.md`, sección 14 | El procedimiento de `v1.0.0` a `v1.1.0` en el VPS (DECISIONS, sección 20, Fase 7, n.º 3 y 4) |
| `bin/verify-deployment.php` | Dos comprobaciones que no modifican nada: que la versión instalada firma `"1.1"` y que el desafío devuelve `server_time` (n.º 1 y 2) |
| `docs/PANEL.md` y `OPERATIONS.md` | ADEL POS Cloud y el desbloqueo de hora; la alerta nueva; las comprobaciones nuevas; el paquete; la rotación de llaves con la nube |
| README, ARCHITECTURE, SECURITY y TEST_PLAN | Filas nuevas de la etapa (el repaso completo es del cierre) |

### E6-7.2 Pruebas

| Archivo | Qué comprueba |
| --- | --- |
| `tests/Unit/DeployGuideTest.php` | 4 pruebas nuevas: la lista exacta de migraciones nuevas, las tablas nuevas con sus permisos, el orden completo del procedimiento y del paso atrás, y que `deploy/` no cambió desde `v1.0.0` (con git); y ya sin la excepción de la sección 14 en «un comando con contraseña por bloque» |
| `tests/Unit/IntegrationGuidesTest.php` (nuevo) | Las dos guías citan el SHA-256 del contrato vigente; cada §, cada ruta y cada nombre de Go que citan existen; sus cifras y motivos coinciden con `vectors.json` |
| `tests/Integration/DeploymentCheckTest.php` | El caso sano sin escribir nada; los tres casos de la versión firmada con revisiones reales, incluido el límite exacto; y las funciones puras con sus errores |
| `tests/Unit/ReleasePackageTest.php` | La guía de la nube en el paquete |

### E6-7.3 Reglas comprobadas quitándolas una a la vez

**65 reglas, todas detectadas** (por el agente): 17 del código de `verify-deployment` (cada caso de la versión firmada, el límite `<`, la marca de la migración 010, las dos comprobaciones, el formato y el valor del `server_time`), 22 de la sección 14 de la guía y 26 de las guías de integración. Una no se detectaba al principio (los motivos de la tabla de la guía de la nube): se hizo la prueba más estricta; y se quitaron dos condiciones redundantes que no se podían detectar.

### E6-7.4 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **628 pruebas, 38 486 aserciones**, todas OK |
| Playwright | No aplica: el panel no cambió |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos |

---

## Etapa 6 · Fase 8 — Cierre de la etapa

Fecha: 2026-12-01. Estado: **cerrada**. Versión **1.1.0**, etiqueta `v1.1.0` en el commit de esta fase. No se subió nada al remoto ni se entró al VPS.

### E6-8.1 Verificación completa

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** (la versión del VPS) | **628 pruebas, 38 486 aserciones**, todas OK, sin omitidas (4 min 4 s), en el árbol final. Antes, también en verde con los documentos actualizados y sin la corrección del formulario del plan |
| PHPUnit, **PHP 8.5.7** con su PHP-FPM (una sola vez, en el cierre) | **628 pruebas, 38 486 aserciones**, todas OK, sin omitidas (5 min 28 s) |
| Playwright completo (`php tests/run-panel-tests.php all`): panel, ciclo comercial, transferencias, sin internet, dispositivos de confianza, ADEL POS Cloud y desbloqueo de hora, en escritorio (1440 px) y en teléfono (390 px) | OK en 5 min 6 s; 61 capturas; datos sintéticos eliminados |
| Verificador Go 1.25.5 (`go run -C contracts/v1/verify . ../fixtures/vectors.json`) | OK. De la 1.0: 20 licencias, 17 casos negativos, 10 de revisión, 13 estados temporales, 4 pruebas de posesión y 3 `.licreq`. De la 1.1: 8 licencias con funciones, 6 que solo evalúa el cliente, 6 casos negativos de funciones, 34 evaluaciones de funciones, 17 casos para el verificador `v1.0.0`, 1 desbloqueo válido, 23 casos de desbloqueo y 1 de reintento |
| `contracts/v1/generate-fixtures.php --check` | Sin cambios: también los 40 casos de fechas, los 11 de bonificación y los 25 cobros de ADEL POS Cloud |
| Compatibilidad con el verificador de la etiqueta `v1.0.0` (`LegacyVerifierCompatibilityTest`, dentro de la suite) | Acepta las 14 licencias 1.1 y rechaza los 3 casos por el mismo motivo que el verificador 1.1. No hizo falta detener la etapa |
| Un `.unlock` generado por el servidor, en el verificador de referencia (`TimeUnlockTest`, dentro de la suite) | Lo acepta como desbloqueo y lo rechaza como licencia, y al revés |
| `npm run format:check` | Sin diferencias |
| `bin/check-secrets.php` | Sin hallazgos en 336 archivos |
| Paquete (`bin/build-release.php`) | 189 archivos, sin `vendor/`, con `RELEASE.json` y su `.sha256`; incluye las migraciones `010` a `012`, `contracts/v1/unlock.schema.json`, `docs/INTEGRACION_CLOUD.md` y el contrato V1.1 |
| Marcas `PENDIENTE` en el código | 0 (`StageClosureTest`) |
| Contrato | Sin cambios desde la Fase 0 e idéntico a `CONTRATO_LICENCIAS_ADEL_POS_v4.md`: SHA-256 `bb0e1cfed215ec58d7b63fa1535ff3c66ee62c1266caba00e67aa6370edf0341` (`StageClosureTest`) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

### E6-8.2 Documentación

`README.md`, `ARCHITECTURE.md` (sección 14 nueva, «Contrato V1.1, ADEL POS Cloud y desbloqueo de hora»; «Pendiente para después» pasa a la 15), `SCHEMA.md`, `SECURITY.md`, `OPERATIONS.md` y `TEST_PLAN.md` describen la versión 1.1.0 y el contrato V1.1. `docs/PANEL.md`, `docs/INTEGRACION_ADEL_POS.md`, `docs/INTEGRACION_CLOUD.md`, `DEPLOY_UBUNTU_24_04.md` (sección 14, de `v1.0.0` a `v1.1.0`) y `contracts/v1/` quedaron al día en sus fases.

### E6-8.3 Cifras por fase

| Fase | Commit | Qué | Pruebas (PHP 8.3) | Reglas quitadas | Playwright |
| --- | --- | --- | --- | --- | --- |
| Partida | `309dcff` | Cierre de la etapa 5, etiqueta `v1.0.0` | 506 | — | — |
| 0 | `5fd289d` | Adopción del contrato V1.1 y formato del código comercial | 511 | 4 | No aplica |
| 1 | `813b579` | Correcciones del primer despliegue y G-1 | 531 | 54 | OK |
| 2 | `e214339` | Contenido firmado 1.1 y verificador | 572 | 62 | OK |
| 3 | `d699a14` | Reglas comerciales de ADEL POS Cloud | 599 | 51 | OK |
| 4 | `78ca360` | Desbloqueo de hora | 613 | 55 (54 detectadas) | OK |
| 5 | `cdc1739` | API, OpenAPI y casos de prueba | 614 | 1 | No aplica |
| 6 | `7b10a48` | Panel | 616 | 12 | OK |
| 7 | `af5893a` | Documentación y actualización del VPS | 628 | 65 | No aplica |
| 8 | este commit | Cierre y versión 1.1.0 | 628 | — (documentos y el número de un bloque del formulario del plan) | OK |

En total se quitaron **304 reglas**, una a la vez, y **303 se detectan**. La que no se detecta es una defensa duplicada de `RevisionPublisher` que ninguna entrada puede disparar (DECISIONS, sección 20, Fase 4, n.º 9). Las que al principio no se detectaban se resolvieron reforzando la prueba o quitando la condición redundante: dos en la Fase 2, dos en la Fase 6 y tres en la Fase 7, descritas en su fase.

Las Fases 2 (verificador Go), 4 (desbloqueo) y 7 (guías y `verify-deployment`) las preparó un agente en una copia aislada del repositorio; las integré con su historia por fase y corrí la suite completa en el resultado.

### E6-8.4 Capturas revisadas

Del recorrido completo de Playwright, en `var/screenshots/` (git lo ignora), con los datos sintéticos de `tests/prepare-panel.php`. Revisadas en este cierre, una por una:

| Captura | Qué se revisó |
| --- | --- |
| `license-cloud-active-desktop.png` | La sección «ADEL POS Cloud» de una perpetua con el agregado: «Agregado mensual» en azul, hasta cuándo, con tolerancia, próximo corte, precio del catálogo, «Registrar pago del agregado» y «Quitar agregado», y el historial con el pago de $300.00 MXN |
| `license-cloud-addon-desktop.png` | Activar el agregado en una perpetua: primer pago, mes completo, el día de los cortes a la hora del pago y la columna de confirmación con el monto sugerido |
| `plan-cloud-desktop.png` | El plan con «Incluye ADEL POS Cloud» marcada y la vista previa de quitarla: cuántas licencias y clientes la perderían. **Aquí encontré un defecto:** el círculo numerado del bloque decía «ADEL POS Cloud» partido en tres líneas. Ahora es el bloque 04, «ADEL POS Cloud», y el de los cupos nuevos pasa a ser el 05 (DECISIONS, sección 20, Fase 8, n.º 5); la captura del recorrido final ya lo muestra corregido |
| `unlock-confirm-desktop.png` | El desbloqueo de hora: para qué computadora, qué hace y qué no, motivo, «Entiendo…» y la contraseña |
| `license-unlocks-desktop.png` | La sección «Desbloqueos de hora»: cada uno con su computadora, vigencia, motivo y quién lo generó, sin el archivo |

Las demás pantallas nuevas (`plans-cloud`, `license-cloud-section`, `license-cloud-remove` y sus versiones de teléfono) se revisaron en la Fase 6, y las del desbloqueo en la Fase 4; en el cierre se comprobó que el recorrido las generara todas, sin desbordamiento a 390 px.

### E6-8.5 Consultas al propietario

**Resolución en la etapa 7:** la última columna, agregada al cerrar la etapa 7 (AVANCE, E7-3.3). Las demás no cambian.

Decisiones que tomé con el criterio más conservador coherente con el contrato. **Ninguna cambia el contrato**, que no se modificó después de adoptarlo. Las dos primeras son detalles de su texto para la versión siguiente. Cada una tiene su alternativa:

| # | Decisión aplicada | Alternativa | Dónde | Resolución (etapa 7) |
| --- | --- | --- | --- | --- |
| 1 | **Contrato: §4 y §4.1 se contradicen** sobre una `source` desconocida (§4 la cuenta entre los problemas que desactivan la función; §4.1 dice que no la desactiva). El verificador, los casos de prueba y las guías siguen el §4.1, la regla específica: una `source` de texto con otro valor deja la función activa; una que no es texto la deja inactiva. **Conviene corregir el texto en la versión siguiente del contrato.** | Seguir el §4: cualquier `source` distinta de `plan` o `addon` desactiva la función | Fase 2, n.º 5 | Resuelta en el contrato (C1): vale la §4.1. Además, una `source` vacía deja la condición mal formada (C2; verificador y esquema, etapa 7, Fase 1) |
| 2 | **Contrato: §9.3 cita «§10.1 y §10.2»**, pero no existe §10.2. Se interpretó como §10, puntos 1 y 2 (encabezado, firma, `kid` y entorno). Conviene corregirlo | — | Fase 2, n.º 5 | Resuelta en el contrato (C3): «los puntos 1 y 2 de la §10» |
| 3 | **Formato del código comercial:** el normalizador quitaba con `trim()` también tabuladores, saltos de línea y nulos de los extremos; ahora solo espacios, como dice §8.3. No cambia nada observable (por la API esos caracteres se rechazan antes) y por eso no se detuvo la etapa | Dejarlo como estaba | Fase 0, n.º 2 | Aprobada como está (decisión 4 de la etapa 7) |
| 4 | **Un `license_key` vacío, de más de 256 caracteres o con caracteres de control** recibe `400 INVALID_REQUEST` (la validación general de cada campo, §8.7), no `404 LICENSE_NOT_FOUND`. Así era en la 1.0; la 1.1 dice «cualquier otro texto es un código mal formado» | Responder 404 a cualquier texto que no sea un código bien formado | Fase 0 | Resuelta en el contrato (C8): el servidor queda como está |
| 5 | **`configure.php`:** si MySQL no responde (error 2002) dice «No se pudo conectar con MySQL…», no «Revisa la contraseña»; y prueba la conexión sin elegir la base (la cuenta todavía no tiene permisos en la instalación) | Siempre el mensaje de la contraseña | Fase 1, n.º 3 | Aprobada como está |
| 6 | **Mensajes de la consola sin comillas invertidas**, y con `--user` (`migrate.php`, `signing-key.php`) dice que se rechazó la contraseña escrita, no `DB_PASSWORD` | El texto literal de la especificación | Fase 1, n.º 4 | Aprobada como está |
| 7 | **Conflicto al guardar (1.4) en todos los formularios con versión**, no solo los de la licencia; «Qué cambió» sale del historial o de la auditoría | Solo los de la licencia | Fase 1, n.º 5 | Aprobada como está |
| 8 | **Los módulos del catálogo de productos ya no se habilitan**, y un módulo habilitado por datos anteriores impide firmar hasta deshabilitarlo (la guía de actualización comprueba que no haya ninguno) | Descartarlos en silencio al firmar | Fase 2, n.º 2 | Aprobada como está (citada en la decisión 4) |
| 9 | **Desbloqueo en el verificador:** contenido exacto (campos de más: inválido); `schema_version` que no empieza con «1.» es incompatible y otro 1.x distinto de 1.1 es inválido; la hora local se acepta en `[issued_at − 10 min, expires_at)`; no exige que `expires_at` sea `issued_at` + 24 h (el servidor sí) | Ignorar campos desconocidos; aceptar cualquier 1.x; incluir `expires_at`; exigir las 24 h en el cliente | Fase 2, n.º 5 | Aprobada como está |
| 10 | **La fecha de pago del agregado** no puede ser anterior al último pago de la licencia, de cualquier concepto | Solo al último pago del agregado | Fase 3, n.º 6 | **Cambiada** (C5, decisión 2): la fecha del agregado solo la limitan la activación y los pagos del agregado (etapa 7, Fase 1). Al revés se conserva: los pagos del agregado limitan los de la licencia (C7) |
| 11 | **El agregado se puede activar sobre una suscripción que conserva la función por plan** después de que su plan dejó de incluirla | No venderlo hasta que pase el `until` que conserva | Fase 3, n.º 7 | **Cambiada** (C4, decisión 3): mientras la conserve por plan, el agregado no se activa ni se cobra (etapa 7, Fase 1) |
| 12 | **Subir una suscripción a un plan que no la incluye** (por cupos) la conserva hasta el vencimiento pagado anterior, como una bajada | Quitarla en ese momento | Fase 3, n.º 2 | Aprobada como está; con C4, mientras tanto el agregado no se vende |
| 13 | **La función por plan que el plan dejó de incluir** se deja de firmar en la primera decisión posterior a su tolerancia (renovación, cambio de plan…) | Firmarla para siempre con su `until` vencido | Fase 3, n.º 2 | Aprobada como está |
| 14 | **Quitar ADEL POS Cloud de un plan exige confirmarlo también en el servidor** | Solo en el panel | Fase 3, n.º 8 | Aprobada como está |
| 15 | **Una licencia personalizada** no la recibe por la propagación del catálogo (no «sigue al plan»), pero sí en su decisión siguiente, por ejemplo al renovar | Propagarla también a las personalizadas | Fase 3, n.º 9 | Aprobada como está (citada en la decisión 4) |
| 16 | **Desbloqueo de hora:** superadministrador y operador sin permiso adicional; el formulario lleva la computadora (no la versión de la licencia); un segundo envío del mismo formulario no firma otro; no se guarda el SHA-256 del archivo; el nombre usa la hora en la zona del cliente; `Content-Type: application/jose` | Permiso «descargar archivos sin internet»; `row_version`; guardar el SHA-256; UTC; `text/plain` | Fase 4, n.º 1 a 6 | Aprobada como está (citada en la decisión 4) |
| 17 | **Quitar el agregado no pide nueva autenticación** (motivo obligatorio y «Entiendo…») | Pedirla, como al revocar | Fase 6, n.º 3 | Aprobada como está (citada en la decisión 4) |
| 18 | **`verify-deployment` comprueba el `server_time` del desafío en el código instalado, no con una petición real** (la petición escribiría en `activation_challenges` y `rate_limit_buckets`, y el comando no modifica nada); una revisión 1.0 anterior a la actualización da OK | La petición real con esas dos tablas exceptuadas; advertir mientras quede una revisión 1.0 | Fase 7 | Aprobada como está (citada en la decisión 4) |
| 19 | **Paso atrás de la actualización:** restaurar el respaldo previo en una base nueva `adelpos_license_restaurada` con la cuenta de migración, quitarle todo a la de la aplicación y volver a dar sus permisos; solo si no se firmó nada después de la migración 010 (si no, consultar) | Una cuenta de restauración y otra configuración, como en el ensayo 12.3 | Fase 7 | Aprobada como está; en la guía de la 1.1.1 el paso atrás es el 14.11 |
| 20 | **Entorno de pruebas:** el servicio de MySQL estaba detenido y la MariaDB de XAMPP ocupaba el puerto; sin `sudo`, las pruebas corrieron con el mismo binario `mysqld` 8.0.46 como proceso del usuario, con sus datos en una carpeta temporal, el mismo socket y la misma cuenta | Arrancar el servicio de MySQL del sistema | AVANCE, inicio de la etapa | Aprobada; en la etapa 7, igual |

### E6-8.6 Pendiente para después

| Qué | Quién |
| --- | --- |
| Actualizar el VPS de `v1.0.0` a `v1.1.0` con `DEPLOY_UBUNTU_24_04.md`, sección 14, y correr `bin/verify-deployment.php` | El propietario |
| Configurar en el panel qué planes incluyen ADEL POS Cloud y el precio mensual del agregado (ninguno al empezar) | El propietario |
| Corregir en la versión siguiente del contrato el §4 frente al §4.1 y la cita de §10.2 del §9.3 (consultas 1 y 2) | El propietario |
| Integración en AD-EL POS con `docs/INTEGRACION_ADEL_POS.md` | Etapa de integración |
| Verificar las licencias en ADEL POS Cloud con `docs/INTEGRACION_CLOUD.md` | Proyecto ADEL POS Cloud |
| Desbloqueo de hora en línea, reembolsos y consulta directa de ADEL POS Cloud al servidor (contrato §15); llaves de producción y dominio definitivo; avisos por correo, pasarela de pagos, facturación e impuestos | Sin etapa asignada |

---

# Avance — Etapa 7: versión 1.1.1, lista para ADEL POS Cloud

Especificación: [docs/ETAPA_7_V1_1_1_LISTA_PARA_LA_NUBE_v2.md](docs/ETAPA_7_V1_1_1_LISTA_PARA_LA_NUBE_v2.md), que sustituye a la primera versión. Fuente de verdad: el contrato **V1.1 con su revisión editorial** (Anexo C), adoptado en la Fase 0 y sin cambios después. Las decisiones del propietario para la etapa están en `DECISIONS.md`, sección 21, y las técnicas en la sección 22.

El propietario pidió trabajar las fases 0 a 3 sin detenerse, salvo en los casos que lista la especificación (en particular, si la revisión del contrato encuentra una contradicción o una referencia rota). Lo que el contrato o la especificación no resuelven se decide con el criterio más conservador y coherente con el contrato y queda como **consulta al propietario** en el cierre, con su alternativa. Ni el formato firmado ni la API cambian: las licencias siguen firmando `schema_version: "1.1"`.

**Versiones de PHP (decisión 6):** en cada fase la suite completa corre solo en PHP 8.3.36; PHP 8.5 una sola vez, en el cierre. Playwright en las fases que cambian el panel y en el cierre.

**Entorno de pruebas.** El de la etapa 6: MySQL 8.0.46 oficial, PHP 8.3.36 con su PHP-FPM, Nginx, OpenSSL 3, `pdftotext`, Go 1.25.5 y Node. Ni el servicio de MySQL ni la MariaDB de XAMPP estaban arrancados, así que las pruebas usan el mismo binario `mysqld` 8.0.46 como proceso del usuario (puerto 3307, sin X Protocol), con el socket y la cuenta de pruebas de siempre y sus datos en una carpeta temporal fuera del repositorio. Se detiene al terminar la etapa.

## Etapa 7 · Fase 0 — Revisión y adopción del contrato

Fecha: 2026-12-02. Estado: **cerrada**.

### E7-0.1 Estado de partida

| Comprobación | Resultado |
| --- | --- |
| Commit | `e04420f` «Quitar borradores del contrato; el vigente es docs/CONTRATO_LICENCIAS_ADEL_POS.md», del propietario: la etiqueta `v1.1.0` (`05c3df2`) más un commit que solo borra `docs/CONTRATO_LICENCIAS_ADEL_POS_v2.md` y `_v3.md`. Árbol limpio, salvo los archivos nuevos sin versionar en `docs/`: las dos versiones de la especificación y los contratos `_v5` y `_v6` |
| PHPUnit, PHP 8.3.36 | **628 pruebas, 38 486 aserciones**, todas OK (5 min 8 s), las mismas del cierre de la etapa 6 |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

### E7-0.2 Revisión del contrato

**Primera revisión, del `_v5`: detenida sin adoptar.** Las referencias estaban bien, pero quedaban tres frases de la 1.0 que la 1.1 no había actualizado y una ambigüedad que abría el C5:

| # | Dónde | Hallazgo | Resolución en el `_v6` |
| --- | --- | --- | --- |
| 1 | Introducción | «Documento compartido entre dos proyectos:» y enumera tres | C6: «tres proyectos» |
| 2 | §14, decisión 9 | «Un cambio del catálogo nunca reduce las licencias existentes», frente a la §11.5: quitar `cloud` de un plan «es la única regla del catálogo que reduce algo» | C10: «nunca reduce los cupos…; ADEL POS Cloud sigue la decisión 17» |
| 3 | §14, decisión 7 | Actualizaciones de una perpetua «contados desde la activación», frente a la §5.4: en una prueba convertida, desde la fecha de pago | C9 |
| 4 | §5.3 | «Último pago registrado de la licencia»: con el vocabulario del C5 («pagos de la licencia» frente a «pagos del agregado») no quedaba claro si los pagos del agregado limitan la fecha de una renovación; el servidor sí los cuenta (§11.2) | C7: el servidor queda como está |

El propietario agregó **C8**: el `400 INVALID_REQUEST` de un `license_key` vacío, de más de 256 caracteres o con caracteres de control (la consulta 4 de la etapa 6) queda escrito en la §8.3.

**Segunda revisión, del `_v6`: limpia.**

| Comprobación | Resultado |
| --- | --- |
| Referencias `§…` | **145 citas a 34 números**: las 144 reales apuntan a 33 secciones que existen y al contenido correcto. La única «§10.2» es la que el Anexo C cita como texto corregido (C3) |
| Otras referencias | «sección 13» y «sección 14», los anexos A, B y C, «los puntos 1 y 2 de la §10» (§9.3), «las reglas 1 a 4 de esta sección» (§10.1), «ver «Cambios del catálogo»» (§11.5) y «la decisión 17» (§14, decisión 9): existen |
| Reglas entre sí | Sin contradicciones. Revisado en particular: §4 «ignora los campos adicionales» frente a la §4.1 «exactamente estos campos» (la regla específica de las condiciones; la licencia se sigue aceptando); la tabla de la §11.5 («Sí, si su plan no la incluye») y el C4 (se suman); el C8 frente a la §8.4 y la §8.7 (excepción explícita, de forma de la petición) |
| Reglas frente al servidor | Coinciden, salvo las que cambia la Fase 1: C4 y C5 (las consultas 11 y 10 de la etapa 6) y, en el esquema y el verificador, C1 y C2 (`source` solo `plan` o `addon` en el esquema; el verificador acepta una `source` vacía). C7 y C8 describen lo que ya hace el servidor (`Payments::paidAt` cuenta los pagos de cualquier concepto; `Protocol::input`) |
| Consulta registrada | «Caracteres» en los límites de la petición: el servidor mide bytes UTF-8 (DECISIONS, sección 22, Fase 0, n.º 4). Solo cambia algo con texto que no es ASCII; no es motivo para detenerse porque la decisión 1 fija el servidor «como está» |

### E7-0.3 Contrato adoptado

| Archivo | SHA-256 |
| --- | --- |
| `docs/CONTRATO_LICENCIAS_ADEL_POS_v6.md` (recibido) | `4c9ca4f6fea4e35c2c09549d6772a9c3e807aa8a778e47a921faeedad4459ef0` |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` (adoptado, con el nombre de siempre) | `4c9ca4f6fea4e35c2c09549d6772a9c3e807aa8a778e47a921faeedad4459ef0`: idéntico byte por byte (`cmp`) |
| `docs/CONTRATO_LICENCIAS_ADEL_POS.md` en la versión 1.1.0 (V1.1) | `bb0e1cfed215ec58d7b63fa1535ff3c66ee62c1266caba00e67aa6370edf0341` |
| `docs/CONTRATO_LICENCIAS_ADEL_POS_v5.md` (recibido, sustituido por el `_v6`) | `95c2a250bb8fccf0671ebed7a71a22558a6a0c019cf55d3f9575729bea08679a` |

- El `_v5` y el `_v6` se borraron de `docs/`, como pidió el propietario. La primera versión de la especificación queda sin versionar y sin tocar; se versiona la `_v2`.
- `StageClosureTest::testTheContractWasNotModified` comprueba el SHA-256 nuevo, y `DECISIONS.md`, sección 2, registra los tres de la V1.1 y la V1.0.
- `docs/INTEGRACION_ADEL_POS.md` y `docs/INTEGRACION_CLOUD.md` citan el SHA-256 nuevo (`IntegrationGuidesTest`); su texto se alinea en la Fase 2.

### E7-0.4 Reglas comprobadas quitándolas una a la vez

| Regla | Resultado |
| --- | --- |
| El contrato vigente es el `_v6` sin un byte de diferencia (un espacio de más al final) | Detectada: `StageClosureTest` e `IntegrationGuidesTest` |

### E7-0.5 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **628 pruebas, 38 486 aserciones**, todas OK (4 min 46 s). La fase no agrega pruebas: cambia el SHA-256 que comprueban dos de ellas |
| Playwright | No aplica: el panel no cambió |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos (335 archivos) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 7 · Fase 1 — Reglas del agregado y condiciones de las funciones

Fecha: 2026-12-02. Estado: **cerrada**. Sin migraciones nuevas: las dos reglas del agregado y la condición de las funciones no cambian el esquema de la base.

### E7-1.1 Qué cambió

| Punto | Pieza | Cambio |
| --- | --- | --- |
| 1.1 Fecha de pago del agregado (§11.5, C5) | `Payments::addonPaidAt` | Por omisión, ahora. Se rechaza si es futura, anterior a la **primera** activación de la licencia o anterior al último pago **del agregado**. Los pagos de la licencia ya no la limitan: un pago del agregado con fecha de ayer se registra aunque la licencia se haya renovado hoy. `CloudService` la usa en la vista previa y al pagar |
| 1.1 Al revés (§5.3, C7) | `Payments::paidAt` | Sin cambio de comportamiento: la fecha de una operación de la licencia sigue limitada por el último pago de cualquier concepto, también del agregado. Se separaron la lectura de la fecha (`instant`) y la comprobación del límite (`notBefore`), que comparten las dos |
| 1.2 Plan que dejó de incluir la nube (§11.5, C4) | `CloudState::keptByPlanUntil` y `keptByPlanReason` | Función pura: con `cloud` por plan y un plan que ya no la incluye, hasta cuándo la conserva; y el motivo, un solo texto con la fecha en la zona del cliente |
| 1.2 | `CloudService::planAddon` | Antes de ese `until` no se activa ni se cobra el agregado, con ninguna fecha de pago; después, tampoco con una fecha anterior a él. Motivo: «Incluida en el plan hasta el …; el agregado se puede activar después.» Desde el `until`, primer pago proporcional |
| 1.2 | `templates/license-section-cloud.php` | No muestra «Activar agregado» (ni las demás acciones del agregado) mientras tanto, y dice por qué con el mismo texto |
| 1.3 Condiciones (§4 y §4.1, C1 y C2) | `contracts/v1/license.schema.json` | `source` es cualquier texto no vacío (`"type": "string", "minLength": 1`). Que el servidor solo firme `plan` o `addon` sigue en `LicenseContent` |
| 1.3 | `contracts/v1/verify/features.go` | La condición está bien formada solo con exactamente `source` (texto **no vacío**), `until` y `grace_days`; lo único nuevo es la `source` vacía |
| 1.3 | `contracts/v1/generate-fixtures.php` y `fixtures/` | `source_vacia` en la licencia de condiciones mal formadas; cuatro licencias nuevas con el problema en la condición de `cloud`: `cloud-source-unknown` (activa), `cloud-source-empty`, `cloud-terms-extra-field` y `cloud-grace-out-of-range` (inactivas, licencia aceptada), con sus evaluaciones. Pasan de 6 a 10 las licencias que solo evalúa el cliente y de 34 a 39 las evaluaciones |
| Documentos del contrato | `contracts/v1/README.md`, `docs/INTEGRACION_ADEL_POS.md` | Las cifras nuevas y la `source` vacía (la guía cita el número de casos, que `IntegrationGuidesTest` comprueba). El resto de las guías se alinea en la Fase 2 |

### E7-1.2 Pruebas

| Archivo | Qué comprueba |
| --- | --- |
| `tests/Integration/CloudCommerceTest.php` (4 nuevas) | **C4:** bloqueado antes del `until` por plan (vista previa, pago y con una fecha futura escrita), con el panel sin «Activar agregado» y con el motivo; renovada por adelantado, la función por plan no se extiende; pasado el `until`, no con una fecha anterior a él; desde el `until` exacto, primer pago proporcional (31 de 31 días; el día siguiente, 30 de 31 por $290.32), y el pago queda como agregado hasta el corte siguiente; sin cambios en una licencia cuyo plan nunca la incluyó. **C5:** no antes de la activación aunque sea después del pago del alta; desde la activación exacta, sí; con la licencia renovada hoy, un pago del agregado de ayer se registra; no antes del último pago del agregado, y en el mismo instante sí. **Transferencia:** la activación que cuenta es la primera. **C7:** una renovación no puede quedar antes de un pago del agregado |
| `tests/Unit/CloudStateTest.php` (nueva) | Solo la función por plan cuyo plan ya no la incluye; el motivo con la fecha en la zona del cliente |
| `tests/Unit/ContractFilesTest.php` | Las cuatro licencias nuevas y si cumplen el esquema; `source_vacia` mal formada y `source_otro_texto` activa; las cuatro de `cloud` con su resultado y en la lista del verificador `v1.0.0`; las cifras nuevas del generador y del verificador Go |
| `tests/Unit/LicenseContentTest.php` | `source: "gift"` lo rechaza el servidor pero no el esquema; `source: ""`, los dos |
| `tests/Unit/LegacyVerifierCompatibilityTest.php` | Sin cambios: el verificador de la etiqueta `v1.0.0` acepta las 18 licencias 1.1, también las cuatro nuevas, y rechaza los 3 casos por el mismo motivo |
| Playwright, `tests/cloud-panel.cjs` | El paso 6 marca el plan premium «también para las existentes» («1 licencia de 1 cliente», «Cocina Regional»); el paso 8, nuevo, se la quita al plan y comprueba la sección (la insignia, el aviso, el motivo exacto y ninguna acción del agregado) y la página del agregado por su dirección directa (422 con el mismo motivo y sin el botón), en escritorio y en teléfono |

### E7-1.3 Reglas comprobadas quitándolas una a la vez

Se quitaron **20 reglas**, todas detectadas (cada una se aplicó sobre el código, se corrieron las pruebas que la cubren y se restauró el archivo):

| Regla | Detectada por |
| --- | --- |
| C4: no se vende mientras la conserva por plan, con ninguna fecha escrita | `CloudCommerceTest::testWhileTheLicenseKeepsItByPlan…` |
| C4: tampoco con una fecha de pago anterior a su `until` | La misma |
| C4: desde el `until` exacto sí (`<`, no `<=`) | La misma |
| C4: solo si su plan ya no la incluye | `CloudStateTest::testOnlyAFunctionByPlanWhosePlanNoLongerIncludesItIsKept` |
| C4: solo la función por plan, no un agregado | `CloudStateTest` y dos pruebas de cobro de `CloudCommerceTest` |
| C4: el motivo da el `until` en la zona del cliente | `CloudStateTest::testTheReasonGivesTheUntilInTheZoneOfTheCustomer` y `CloudCommerceTest` |
| Panel: sin las acciones del agregado mientras la conserva | `CloudCommerceTest::testWhileTheLicenseKeepsItByPlan…` (la sección dibujada con `View`) |
| Panel: dice por qué, con el mismo motivo | La misma |
| Panel: solo antes de su `until` | La misma |
| C5: el agregado usa su propia regla de fecha | `testTheAddonPaymentDateIsLimitedByTheActivationAndTheAddonPaymentsOnly` y la de la transferencia |
| C5: no antes de la activación | Las mismas dos |
| C5: la activación que cuenta es la primera, no la vigente | `testAfterATransferTheAddonDateIsStillLimitedByTheFirstActivation` |
| C5: no antes del último pago del agregado | `testTheAddonPaymentDateIsLimitedBy…` y la prueba del cobro en suscripción |
| C5: los pagos de la licencia no la limitan | `testTheAddonPaymentDateIsLimitedBy…` |
| C5: en el mismo instante que el límite, sí | Varias de `CloudCommerceTest` |
| C7: los pagos del agregado limitan los de la licencia | `testAddonPaymentsLimitTheDateOfThePaymentsOfTheLicense` |
| Verificador: una `source` vacía deja la condición mal formada | `ContractFilesTest::testGoReferenceVerifierRunsEveryFixtureCase` |
| Esquema: `source` no vacía | `ContractFilesTest` (las reglas del validador frente al esquema, y las licencias que solo evalúa el cliente) |
| Esquema: `source` es cualquier texto, no solo `plan` o `addon` | Las mismas dos |
| Servidor: solo firma `plan` o `addon` | `LicenseContentTest::testAnyRuleBrokenNamesItsFieldAndIsNotAccepted` |

### E7-1.4 Capturas revisadas

Del recorrido completo de Playwright, en `var/screenshots/` (git lo ignora), con datos sintéticos:

| Captura | Qué se revisó |
| --- | --- |
| `license-cloud-kept-desktop.png` | «Cocina Regional» después de quitar ADEL POS Cloud del plan premium: «Incluida en el plan», hasta cuándo y con tolerancia, el aviso naranja de siempre y, debajo, «Incluida en el plan hasta el 02/01/2027 · 14:34 America/Monterrey; el agregado se puede activar después.» Sin «Activar agregado» ni las demás acciones del agregado. El historial muestra «Catálogo de planes · Por plan» |
| `license-cloud-kept-mobile.png` | Lo mismo a 390 px, sin desbordamiento |
| `plan-cloud-desktop.png` | La vista previa de quitar la nube del plan: ahora «1 licencia de 1 cliente», con «Cocina Regional» en la lista y la casilla de confirmación |

### E7-1.5 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **635 pruebas, 38 561 aserciones**, todas OK (4 min 39 s). Siete pruebas nuevas: cuatro de `CloudCommerceTest`, dos de `CloudStateTest` y el caso `source: ""` de `LicenseContentTest` |
| Playwright completo (`php tests/run-panel-tests.php all`, PHP 8.3) | OK en 5 min 14 s; datos sintéticos eliminados. La primera corrida falló al final por un error de consola: el paso 8 abría con el navegador la página del agregado, que responde 422; ahora la pide sin navegar, como las demás respuestas 422 del recorrido |
| Verificador Go 1.25.5 | OK: 10 licencias que solo evalúa el cliente, 39 evaluaciones de funciones y 21 casos para el verificador `v1.0.0` |
| `generate-fixtures.php --check` | Sin cambios después de generar |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos (340 archivos) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 7 · Fase 2 — Documentación

Fecha: 2026-12-02. Estado: **cerrada**.

**La `v1.1.0` nunca se instaló en el VPS.** `licensing.sicrat.com` sigue en `v1.0.0` (decisión 5 del propietario). La guía lo lleva **directo de `v1.0.0` a `v1.1.1`**; las instrucciones de la etapa 6 para pasar a la `v1.1.0` (E6-7) quedan sustituidas y no hay que seguirlas antes.

### E7-2.1 Qué cambió

| Documento | Cambio |
| --- | --- |
| `DEPLOY_UBUNTU_24_04.md` | La instalación inicial (pasos 1.2 y 3.2) y la sección 14 usan la etiqueta `v1.1.1`. La sección 14 dice que el paso es directo desde `v1.0.0` y qué trae la versión. En orden: 14.1 subir la rama y la etiqueta; 14.2 versión actual y aviso de mantenimiento (503); 14.3 respaldo previo a mano, con su nombre anotado; 14.4 ningún módulo habilitado (debe dar 0); 14.5 `fetch --tags` y cambio de etiqueta; 14.6 Composer; 14.7 las tres migraciones nuevas (`010` a `012`, nada más), con `migrate.php` en un comando aparte porque pide contraseña, después `grants.php` y `preflight --require-signer`; 14.8 `deploy/` (sin cambios desde `v1.0.0`); 14.9 recarga de PHP-FPM, quitar el aviso, `verify-deployment.php` y arrancar la tarea diaria; **14.10, nuevo:** configurar en el panel los planes con ADEL POS Cloud y el precio del agregado; 14.11 el paso atrás. Cada paso con lo que se debe ver y qué hacer si falla |
| `docs/INTEGRACION_CLOUD.md` | La revisión editorial (Anexo C) y lo que la nube puede hacer con el contrato y la guía sin preguntar; el verificador de la `v1.1.1`; los límites exclusivos; **4.1** la condición bien formada (cada campo con ejemplos de los casos, un campo de más, la `source` desconocida que no apaga la función, solo espacios, qué sí rechaza la licencia); **4.2** los nueve pasos de la verificación sin Go; y las cuatro licencias nuevas en «Qué probar» |
| `docs/INTEGRACION_ADEL_POS.md` | La revisión editorial; la etiqueta `v1.1.1` y por qué cambiar el verificador copiado de la `v1.1.0`; la condición bien formada en la regla de «función activa» y los casos nuevos; la excepción C8 del código comercial (`400 INVALID_REQUEST`) |
| `OPERATIONS.md` | En «Cobrar el agregado»: la fecha de pago del agregado (y que, al revés, sí limita la de la licencia) y que el agregado no se vende mientras la licencia conserve la función por plan, con el motivo que muestra el panel |
| `docs/PANEL.md` | En la sección 3.8: cuándo no se ofrece «Activar agregado», el motivo nuevo y los límites de la fecha de pago |
| `tests/Unit/DeployGuideTest.php` | La etiqueta `v1.1.1`, el paso atrás como 14.11 y una prueba nueva: el paso directo desde `v1.0.0`, y los textos del paso 14.10 son los de las plantillas del panel |
| `tests/Unit/IntegrationGuidesTest.php` | Las dos guías citan el verificador de la `v1.1.1` y la revisión editorial |

### E7-2.2 Reglas comprobadas quitándolas una a la vez

Se quitaron **10 reglas**, todas detectadas. Una al principio no lo estaba: «solo el superadministrador» del paso 14.10, porque la palabra también aparece en su «Si falla»; la prueba ahora exige la frase del paso.

| Regla | Detectada por |
| --- | --- |
| De `v1.0.0` a `v1.1.1` en un solo paso | `DeployGuideTest::testTheUpdateGoesStraightFromVersion100AndConfiguresTheCloudInThePanel` |
| El VPS nunca tuvo la `v1.1.0` | La misma |
| Se cambia a la etiqueta `v1.1.1` | La misma y `testTheUpdateBacksUpChecksTheModulesAndCanGoBack` |
| 14.10: el precio del agregado con el texto del panel | `testTheUpdateGoesStraight…` |
| 14.10: los textos citados existen en las plantillas | La misma (se cambió la plantilla) |
| 14.10: como superadministrador | La misma, reforzada |
| El paso atrás va después de configurar la nube | Las dos de la sección 14 |
| Las guías citan el verificador de la `v1.1.1` | `IntegrationGuidesTest::testBothGuidesReferToTheContractInForce` |
| Las guías nombran la revisión editorial | La misma |
| La guía de AD-EL POS dice el número de casos de funciones | `IntegrationGuidesTest::testTheCasesTheGuidesNameExistWithTheirCounts` |

### E7-2.3 Resultado

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** | **636 pruebas, 38 587 aserciones**, todas OK (4 min 42 s). Una prueba nueva, de la guía de despliegue |
| Playwright | No aplica: el panel no cambió |
| `npm run format:check` y `bin/check-secrets.php` | Sin diferencias; sin hallazgos (340 archivos) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

---

## Etapa 7 · Fase 3 — Cierre de la etapa

Fecha: 2026-12-02. Estado: **cerrada**. Versión **1.1.1**, etiqueta `v1.1.1` en el commit de esta fase. No se subió nada al remoto ni se entró al VPS.

### E7-3.1 Verificación completa

| Comprobación | Resultado |
| --- | --- |
| PHPUnit, **PHP 8.3.36** (la versión del VPS) | **636 pruebas, 38 587 aserciones**, todas OK, sin omitidas (4 min 43 s) |
| PHPUnit, **PHP 8.5.7** con su PHP-FPM (una sola vez, en el cierre) | **636 pruebas, 38 587 aserciones**, todas OK, sin omitidas (4 min 51 s) |
| Playwright completo (`php tests/run-panel-tests.php all`, PHP 8.3): panel, ciclo comercial, transferencias, sin internet, dispositivos de confianza, desbloqueo de hora y ADEL POS Cloud, en escritorio (1440 px) y en teléfono (390 px) | OK en 4 min 50 s; 66 capturas; datos sintéticos eliminados; sin errores de consola |
| Verificador Go 1.25.5 (`go run -C contracts/v1/verify . ../fixtures/vectors.json`) | OK. De la 1.0: 20 licencias, 17 casos negativos, 10 de revisión, 13 estados temporales, 4 pruebas de posesión y 3 `.licreq`. De la 1.1: 8 licencias con funciones, **10** que solo evalúa el cliente, 6 casos negativos de funciones, **39** evaluaciones de funciones, **21** casos para el verificador `v1.0.0`, 1 desbloqueo válido, 23 casos de desbloqueo y 1 de reintento |
| `contracts/v1/generate-fixtures.php --check` | Sin cambios: también los 40 casos de fechas, los 11 de bonificación y los 25 cobros de ADEL POS Cloud |
| Compatibilidad con el verificador de la etiqueta `v1.0.0` (`LegacyVerifierCompatibilityTest`, dentro de la suite, sin omitir) | Acepta las **18** licencias 1.1, también las cuatro nuevas con el problema en la condición de `cloud`, y rechaza los 3 casos por el mismo motivo que el verificador 1.1 |
| `npm run format:check` | Sin diferencias |
| `bin/check-secrets.php` | Sin hallazgos en 340 archivos |
| Paquete (`bin/build-release.php`) | 189 archivos y `RELEASE.json`, sin `vendor/`, sin los archivos de prueba ni el verificador; con las migraciones `010` a `012`, los dos esquemas, las dos guías de integración y el contrato (SHA-256 `4c9ca4f6…ef0`, el adoptado) |
| Marcas `PENDIENTE` en el código | 0 (`StageClosureTest` y `git grep`) |
| Contrato | Sin cambios desde la Fase 0 e idéntico a `CONTRATO_LICENCIAS_ADEL_POS_v6.md`: SHA-256 `4c9ca4f6fea4e35c2c09549d6772a9c3e807aa8a778e47a921faeedad4459ef0` (`StageClosureTest`) |
| Bases y usuarios `adelpos_license_test_*` | 0 y 0 |

### E7-3.2 Cifras por fase

| Fase | Commit | Qué | Pruebas (PHP 8.3) | Reglas quitadas | Playwright |
| --- | --- | --- | --- | --- | --- |
| Partida | `e04420f` | `v1.1.0` más el commit que quitó los borradores | 628 | — | — |
| 0 | `fb8e037` | Revisión y adopción del contrato (`_v6`) | 628 | 1 | No aplica |
| 1 | `a3a4a54` | Reglas del agregado y condiciones de las funciones | 635 | 20 | OK |
| 2 | `3e28e5c` | Documentación y actualización del VPS de `v1.0.0` a `v1.1.1` | 636 | 10 | No aplica |
| 3 | este commit | Cierre y versión 1.1.1 | 636 | — (documentos) | OK |

En total se quitaron **31 reglas**, una a la vez, y **las 31 se detectan**. Una al principio no se detectaba (la del superadministrador en el paso 14.10 de la guía) y se resolvió reforzando la prueba (E7-2.2).

### E7-3.3 Documentación

`README.md`, `ARCHITECTURE.md` (sección 15 nueva, «Revisión editorial del contrato y versión 1.1.1»; «Pendiente para después» pasa a la 16), `SECURITY.md`, `OPERATIONS.md` y `TEST_PLAN.md` describen la versión 1.1.1 y el contrato V1.1 con su revisión editorial. `TEST_PLAN.md` lista ahora también las once pruebas de las etapas 6 y 7 que faltaban en sus tablas. `docs/PANEL.md`, `docs/INTEGRACION_ADEL_POS.md`, `docs/INTEGRACION_CLOUD.md`, `DEPLOY_UBUNTU_24_04.md` (sección 14, de `v1.0.0` a `v1.1.1` en un solo paso) y `contracts/v1/` quedaron al día en sus fases. La tabla de consultas de la etapa 6 (E6-8.5) tiene su resolución en una columna nueva: 3 resueltas en el contrato (n.º 1, 2 y 4: C1, C3 y C8), 2 cambiadas en el código por las decisiones 2 y 3 (n.º 10 y 11) y 15 aprobadas como estaban.

### E7-3.4 Capturas revisadas

Del recorrido completo de Playwright del cierre, en `var/screenshots/` (git lo ignora), con datos sintéticos. Se revisaron una por una las que cambian en esta etapa:

| Captura | Qué se revisó |
| --- | --- |
| `license-cloud-kept-desktop.png` | La licencia que conserva ADEL POS Cloud por plan después de quitarla del plan: «Incluida en el plan», el aviso naranja y el motivo «Incluida en el plan hasta el …; el agregado se puede activar después.», sin ninguna acción del agregado |
| `license-cloud-kept-mobile.png` | Lo mismo a 390 px, sin desbordamiento |
| `plan-cloud-desktop.png` | La vista previa de quitar la nube del plan premium, con «1 licencia de 1 cliente» y «Cocina Regional» |

Las demás pantallas no cambiaron en esta etapa; el recorrido las generó todas, sin desbordamiento a 390 px y sin errores de consola.

### E7-3.5 Consultas al propietario

Decisiones que tomé con el criterio más conservador y coherente con el contrato. **Ninguna cambia el contrato**, que no se modificó después de adoptarlo. Cada una tiene su alternativa:

| # | Decisión aplicada | Alternativa | Dónde |
| --- | --- | --- | --- |
| 1 | **«Caracteres» en los límites de la petición:** el servidor mide en bytes UTF-8 el `license_key` (más de 256: `400`, C8) y `app_version` (1 a 100, §2); los caracteres de control son U+0000–U+001F y U+007F, como en el verificador de referencia. Solo cambia algo con texto que no es ASCII, que nunca es un código ni una versión válidos. Así era desde la 1.0 y la decisión 1 (C8) fija el servidor «como está» | Contar caracteres y tratar también U+0080–U+009F como caracteres de control | DECISIONS 22, Fase 0, n.º 4 |
| 2 | **C4, hasta cuándo:** el agregado se activa desde el `until` de la función por plan, aunque la función siga en su tolerancia de 5 días | Esperar a que termine la tolerancia (`until` + 5 días) | Fase 1, n.º 1 |
| 3 | **C4, con la fecha escrita:** pasado el `until`, un pago del agregado con fecha anterior al `until` también se rechaza, con el mismo motivo | Comprobar solo el momento en que se registra el pago | Fase 1, n.º 2 |
| 4 | **C5, «la activación de la licencia» es la primera:** después de una transferencia, un pago del agregado puede tener una fecha anterior a ella | La activación vigente | Fase 1, n.º 5 |
| 5 | **C5, un pago del agregado puede quedar antes de una operación de la licencia ya registrada** (por ejemplo, una renovación tardía o un cambio de plan que movió el día de corte). Su cobro se calcula con los cortes vigentes de la licencia. Es lo que permite el caso de la decisión 2 (fecha de ayer con la licencia renovada hoy) | Tampoco anterior al último pago de la licencia que cambió el día de corte | Fase 1 |
| 6 | **Volver a activar el agregado después de quitarlo:** la fecha de pago solo la limitan la activación y el último pago del agregado, así que puede ser anterior al momento en que se quitó | Tampoco anterior al último retiro del agregado | Fase 1 |
| 7 | **Una `source` de solo espacios es texto no vacío:** la condición está bien formada | Recortar los espacios y tratarla como vacía | Fase 1, n.º 9 |
| 8 | **La sección del panel muestra el aviso naranja de siempre y, debajo, el motivo nuevo**, que dicen casi lo mismo | Mostrar solo el motivo nuevo | Fase 1, n.º 4 |
| 9 | **La primera versión de la especificación** (`docs/ETAPA_7_V1_1_1_LISTA_PARA_LA_NUBE.md`) queda sin versionar y sin tocar; se versionó la `_v2` | Borrarla, como el `_v5` y el `_v6` | Fase 0, n.º 2 |

### E7-3.6 Pendiente para después

| Qué | Quién |
| --- | --- |
| Actualizar el VPS **directo de `v1.0.0` a `v1.1.1`** con `DEPLOY_UBUNTU_24_04.md`, sección 14, y correr `bin/verify-deployment.php`. Primero subir la rama y la etiqueta (paso 14.1) | El propietario |
| Configurar en el panel qué planes incluyen ADEL POS Cloud y el precio mensual del agregado (paso 14.10; ninguno al empezar) | El propietario |
| Verificar las licencias en ADEL POS Cloud con `docs/INTEGRACION_CLOUD.md` y el verificador de la `v1.1.1` | Proyecto ADEL POS Cloud |
| Integración en AD-EL POS con `docs/INTEGRACION_ADEL_POS.md` (el verificador de la `v1.1.1`) | Etapa de integración |
| Desbloqueo de hora en línea, reembolsos y consulta directa de ADEL POS Cloud al servidor (contrato §15); llaves de producción y dominio definitivo; avisos por correo, pasarela de pagos, facturación e impuestos | Sin etapa asignada |

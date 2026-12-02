# Despliegue en licensing.sicrat.com (Ubuntu 24.04, junto a AIDEX)

Guía para instalar el servidor de licencias de AD-EL POS en el VPS de pruebas, **clonando el repositorio** en una etiqueta de versión. El VPS ya tiene **Nginx 1.24.0, PHP 8.3.6 y MySQL 8.0.46**, y en él vive el servidor de licencias de **AIDEX**: nada de esta guía toca sus archivos, su base, sus usuarios ni su pool.

`licensing.sicrat.com` es solo para pruebas: funciona en modo de producción (`APP_ENV=production`) y firma con el entorno **`test`** (contrato §3).

**Cómo leer esta guía.** Cada paso trae el comando exacto, **lo que debes ver** y **qué hacer si falla**. Los comandos se escriben en el VPS con tu usuario con `sudo`. Donde dice `TU_CORREO`, `PROPIETARIO/REPOSITORIO` o `adelpos-test-AAAAMM-1`, cambia el texto por el tuyo (`adelpos-test-AAAAMM-1` es un ejemplo: el identificador real de la llave lo da el paso 8). No ejecutes los pasos 2 a 8 sobre una instalación que ya tiene datos: para actualizar está el paso 14.

## Resumen de rutas y nombres

| Qué | Dónde o cómo se llama |
| --- | --- |
| Código (clon del repositorio, en una etiqueta) | `/srv/adelpos-license/app` (de `root`, solo lectura para los demás) |
| Configuración | `/srv/adelpos-license/shared/config.php` (`adelpos-license`, 0600) |
| Llaves de firma | `/srv/adelpos-license/shared/keys/test` (`adelpos-license`, 0700 y 0600) |
| Registro de PHP y temporales | `/srv/adelpos-license/shared/log` y `shared/tmp` (`adelpos-license`, 0700) |
| Aviso de mantenimiento | `/srv/adelpos-license/shared/maintenance.flag` (si existe, el sitio responde 503) |
| Respaldos y clave de recuperación | `/srv/adelpos-license/backup` (`root`, 0700) |
| Usuario del sistema | `adelpos-license` (sin inicio de sesión) |
| Base y cuentas de MySQL | `adelpos_license`; `adelpos_license_migrate` (migraciones y llaves) y `adelpos_license_app` (la aplicación) |
| Pool de PHP-FPM | `[adelpos-license]` en `/etc/php/8.3/fpm/pool.d/adelpos-license.conf`, socket `/run/php/adelpos-license.sock` |
| Sitio de Nginx | `/etc/nginx/sites-available/adelpos-license` |
| Tarea diaria | `adelpos-license-maintenance.service` y `.timer` |
| Llave de despliegue | `/root/.ssh/adelpos_license_deploy`, solo lectura en el remoto |

---

## 1. Requisitos previos

### 1.1 DNS, versiones y reloj

```sh
dig +short licensing.sicrat.com
ip -4 -brief address show scope global
nginx -v
php8.3 -v
mysql --version
systemctl is-active nginx php8.3-fpm mysql
timedatectl show -p NTPSynchronized
```

**Debes ver:** la IP del primer comando entre las del segundo; `nginx/1.24.0`; `PHP 8.3.6`; `8.0.46`; tres veces `active`; y `NTPSynchronized=yes`.

**Si falla:** si el DNS no apunta al VPS, corrígelo con tu proveedor de dominio y espera a que se propague (Certbot lo necesita en el paso 10). Sin `NTPSynchronized=yes`, activa la sincronización (`sudo timedatectl set-ntp true`): los códigos de verificación en dos pasos, los desafíos y los vencimientos dependen del reloj.

### 1.2 Remoto privado y llave de despliegue

Necesitas:

- el repositorio en un **remoto privado** (por ejemplo, GitHub) con la rama `main` y la etiqueta de la versión, **`v1.1.1`**, ya subidas;
- acceso a la configuración del repositorio para agregar una **llave de despliegue de solo lectura** (paso 3).

**Antes de clonar, sube la rama y la etiqueta.** `git push origin main` sube la rama, pero **no** sus etiquetas: la etiqueta se sube aparte. En **tu computadora** (no en el VPS), dentro de la carpeta del repositorio:

```sh
git push origin main
git push origin v1.1.1
git ls-remote --tags origin
```

**Debes ver:** en la lista del último comando, una línea que termina en `refs/tags/v1.1.1`. Si la etiqueta es anotada, aparece además otra que termina en `refs/tags/v1.1.1^{}`: es la misma etiqueta.

**Si falla:** `error: src refspec v1.1.1 does not match any` quiere decir que la etiqueta no existe en tu computadora (compruébalo con `git tag -l v1.1.1`). Si `git ls-remote` no muestra `refs/tags/v1.1.1`, la etiqueta no llegó al remoto: repite `git push origin v1.1.1`.

### 1.3 Extensiones de PHP y herramientas

```sh
for extension in sodium pdo_mysql mbstring gd xmlwriter dom iconv; do
    php8.3 -m | grep -qix "$extension" && echo "OK      $extension" || echo "FALTA   $extension"
done
php8.3 -r 'echo in_array("argon2id", password_algos(), true) ? "OK      argon2id\n" : "FALTA   argon2id\n";'
composer --version
git --version
certbot --version
```

**Debes ver:** `OK` en las ocho líneas, `Composer version 2.…`, `git version …` y `certbot …` (Certbot emite el certificado en el paso 10).

**Si falta algo:** instala solo lo que falte; el paquete de cada extensión es:

| Extensión | Paquete |
| --- | --- |
| `pdo_mysql` | `php8.3-mysql` |
| `mbstring` | `php8.3-mbstring` |
| `gd` | `php8.3-gd` |
| `xmlwriter`, `dom` | `php8.3-xml` |
| `sodium`, `iconv`, Argon2id | vienen con `php8.3-common` |
| Composer y Git | `composer`, `unzip`, `git` |
| Certbot | `certbot` (se instala aparte; ver abajo) |

```sh
sudo apt update
sudo apt install php8.3-mysql php8.3-mbstring php8.3-gd php8.3-xml php8.3-curl php8.3-zip unzip composer git
sudo systemctl reload php8.3-fpm
```

`reload` no corta las peticiones en curso, tampoco las de AIDEX. Vuelve a correr la comprobación.

**Si falta Certbot** (`certbot --version` dice `command not found`), instálalo:

```sh
sudo apt install certbot
certbot --version
```

Si `certbot --version` ya muestra una versión, **no lo instales otra vez**: AD-EL POS y AIDEX usan el mismo Certbot (sección 15).

---

## 2. Usuario del sistema y carpetas

```sh
sudo adduser --system --group --no-create-home --home /nonexistent --shell /usr/sbin/nologin adelpos-license
sudo install -d -o root -g root -m 0755 /srv/adelpos-license
sudo install -d -o root -g root -m 0755 /srv/adelpos-license/shared
sudo install -d -o adelpos-license -g adelpos-license -m 0700 /srv/adelpos-license/shared/keys
sudo install -d -o adelpos-license -g adelpos-license -m 0700 /srv/adelpos-license/shared/keys/test
sudo install -d -o adelpos-license -g adelpos-license -m 0700 /srv/adelpos-license/shared/log
sudo install -d -o adelpos-license -g adelpos-license -m 0700 /srv/adelpos-license/shared/tmp
sudo install -d -o root -g root -m 0700 /srv/adelpos-license/backup
sudo install -d -o root -g root -m 0700 /srv/adelpos-license/backup/archives
sudo ls -la /srv/adelpos-license /srv/adelpos-license/shared /srv/adelpos-license/shared/keys
```

**Debes ver:** `shared` y `backup` de `root`; `keys`, `log` y `tmp` de `adelpos-license` con `drwx------`; y dentro de `keys`, la carpeta `test`, también de `adelpos-license` con `drwx------`.

**Por qué así:** la configuración, las llaves, los registros y los respaldos quedan **fuera del clon**, que se puede volver a clonar o cambiar de versión sin tocarlos. `shared/` es de `root` y legible (0755) para que Nginx compruebe el aviso de mantenimiento; lo privado está dentro, en carpetas 0700. PHP-FPM (`adelpos-license`) no puede entrar a `backup/`. La carpeta de las llaves de firma, `keys/test`, se crea aquí con su dueño: así nunca la crea otro usuario (paso 5).

**Si falla:** si `adduser` dice que el usuario ya existe, comprueba con `id adelpos-license` que es un usuario de sistema sin shell; no lo reutilices si pertenece a otra cosa.

---

## 3. Clonar e instalar dependencias

### 3.1 Llave de despliegue de solo lectura

```sh
sudo install -d -o root -g root -m 0700 /root/.ssh
sudo ssh-keygen -t ed25519 -N '' -C 'adelpos-license despliegue (solo lectura)' -f /root/.ssh/adelpos_license_deploy
sudo cat /root/.ssh/adelpos_license_deploy.pub
```

Copia la línea `ssh-ed25519 …` y agrégala en el remoto como **llave de despliegue sin permiso de escritura** (en GitHub: el repositorio → Settings → Deploy keys → Add deploy key, sin marcar «Allow write access»).

```sh
sudo tee -a /root/.ssh/config >/dev/null <<'EOF'
Host github-adelpos-license
    HostName github.com
    User git
    IdentityFile /root/.ssh/adelpos_license_deploy
    IdentitiesOnly yes
EOF
sudo chmod 0600 /root/.ssh/config
sudo ssh -T github-adelpos-license
```

**Debes ver:** `Hi PROPIETARIO/REPOSITORIO! You've successfully authenticated, but GitHub does not provide shell access.` (la primera vez, acepta la huella de `github.com` con `yes`).

**Si falla:** `Permission denied (publickey)` quiere decir que la llave no está en el repositorio o que se pegó incompleta.

### 3.2 Clonar en la etiqueta

Antes, comprueba que la rama y la etiqueta `v1.1.1` ya están en el remoto (paso 1.2).

```sh
sudo git clone git@github-adelpos-license:PROPIETARIO/REPOSITORIO.git /srv/adelpos-license/app
sudo git -C /srv/adelpos-license/app tag -l v1.1.1
sudo git -C /srv/adelpos-license/app checkout --detach v1.1.1
sudo git -C /srv/adelpos-license/app describe --tags
```

**Debes ver:** `v1.1.1` después de `tag -l` y otra vez después de `describe --tags`. Se despliegan **etiquetas**, nunca la rama `main`.

**Si falla:** `tag -l` no imprime nada, o el cambio de etiqueta dice `fatal: git checkout: --detach does not take a path argument 'v1.1.1'` (o algo parecido). Las dos cosas quieren decir que **la etiqueta no está en el clon**: no se subió al remoto, o se subió después de clonar. Súbela desde tu computadora (paso 1.2) y tráela al clon:

```sh
sudo git -C /srv/adelpos-license/app fetch --tags
sudo git -C /srv/adelpos-license/app tag -l v1.1.1
```

Cuando `tag -l` muestre `v1.1.1`, repite `checkout --detach v1.1.1` y `describe --tags`.

### 3.3 Dependencias de producción

```sh
cd /srv/adelpos-license/app
sudo env COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --no-plugins
sudo env COMPOSER_ALLOW_SUPERUSER=1 composer check-platform-reqs --no-dev
sudo chmod -R go-w /srv/adelpos-license/app
```

**Debes ver:** `Generating optimized autoload files` y, en la comprobación, `success` en cada requisito.

**Por qué como `root`:** la tarea diaria corre como `root` y ejecuta este código, así que solo `root` puede modificarlo. `--no-scripts --no-plugins` impide que Composer ejecute nada de los paquetes. **No se instalan** las dependencias de desarrollo ni Node: las pruebas no corren en el VPS.

**Si falla:** `check-platform-reqs` dice qué extensión falta; vuelve al paso 1.3.

---

## 4. MySQL: base y cuentas propias

```sh
sudo mysql
```

```sql
SELECT VERSION();
CREATE DATABASE adelpos_license CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'adelpos_license_migrate'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
CREATE USER 'adelpos_license_app'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
GRANT ALL PRIVILEGES ON adelpos_license.* TO 'adelpos_license_migrate'@'localhost';
EXIT;
```

**Debes ver:** `8.0.46-…` y, después de cada `CREATE USER`, una tabla con la contraseña generada. **Guarda las dos contraseñas en tu gestor de contraseñas** en ese momento: MySQL no las vuelve a mostrar y no se escriben en el repositorio.

- La cuenta de **migración** solo se usa en la terminal (migraciones y llaves de firma); su contraseña nunca se guarda en el VPS.
- La cuenta de la **aplicación** recibe sus permisos exactos en el paso 6.
- La base y las cuentas de AIDEX no se tocan.

**Si falla:** si la base ya existe, **detente**: puede ser una instalación anterior con datos. Revisa con `SHOW DATABASES;` antes de seguir.

---

## 5. Configuración

> **Del paso 5 al 8: los comandos que piden contraseña se pegan uno por uno.** Pega solo ese comando, presiona Enter, escribe la contraseña y espera a que termine antes de pegar el siguiente. **Nunca lo pegues junto con otros:** si pegas varios, la terminal toma el comando siguiente como si fuera la contraseña. En estos pasos, cada comando que pide contraseña va solo en su bloque y empieza con la marca `# Pide contraseña`. `sudo` también puede pedir **tu** contraseña si pasó un rato desde el último `sudo`: corre `sudo -v` antes de pegar un bloque de varios comandos.

Entra a la carpeta del clon:

```sh
cd /srv/adelpos-license/app
```

Crea la configuración. Este comando **pide contraseña**: la de **`adelpos_license_app`** (la cuenta de la aplicación), **no** la de migración. La pide **dos veces**, sin mostrarla, y las dos deben coincidir. Antes de escribir el archivo, **prueba la conexión** con el DSN y esa cuenta, para comprobar que MySQL acepta la contraseña. La cuenta todavía no necesita permisos sobre la base: los recibe en el paso 6.

```sh
# Pide contraseña (la de adelpos_license_app, dos veces): pega este comando solo.
sudo php8.3 bin/configure.php --env=production --license-environment=test --url=https://licensing.sicrat.com \
    --dsn='mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=adelpos_license;charset=utf8mb4' \
    --user=adelpos_license_app --output=/srv/adelpos-license/shared/config.php \
    --signing-dir=/srv/adelpos-license/shared/keys/test
```

**Debes ver:** `Configuración y claves independientes creadas. Entorno de licencias: test.`

`configure.php` tiene también la opción `--skip-connection-test`. **No se usa en el VPS:** existe solo para las pruebas automatizadas, que no tienen esa cuenta en MySQL. Sin la prueba de conexión, una contraseña equivocada quedaría guardada.

Después, entrega el archivo a la aplicación y pon el aviso de mantenimiento (no piden contraseña):

```sh
sudo chown adelpos-license:adelpos-license /srv/adelpos-license/shared/config.php
sudo ls -l /srv/adelpos-license/shared/config.php
sudo touch /srv/adelpos-license/shared/maintenance.flag
```

**Debes ver:** el archivo con `-rw------- 1 adelpos-license adelpos-license`.

- `APP_ENV=production`, `LICENSE_ENVIRONMENT=test`, el dominio y la ruta de las llaves quedan en el archivo, con **cinco claves aleatorias** (`MFA_KEY`, `CREDENTIAL_KEY`, `AUDIT_KEY`, `SESSION_KEY` y `OPERATION_KEY`). **No las cambies nunca:** sin ellas no se leen los datos cifrados. El respaldo diario las incluye.
- El aviso de mantenimiento queda puesto hasta el paso 13.
- `ADMIN_NETWORKS` queda vacío: el panel acepta cualquier red, siempre con contraseña y verificación en dos pasos. Para limitarlo, escribe en ese valor las redes permitidas en formato CIDR, separadas por comas.

**Si falla:**

- «No se pudo entrar a MySQL con la cuenta de la aplicación. Revisa la contraseña.»: MySQL no aceptó esa contraseña para `adelpos_license_app`. Lo más común: se escribió la de migración, se copió incompleta, o se tomó como contraseña un comando pegado junto. **No se escribió nada:** repite el comando con la contraseña correcta. Si no la guardaste, crea otra en `sudo mysql` con `ALTER USER 'adelpos_license_app'@'localhost' IDENTIFIED BY RANDOM PASSWORD;`, guárdala en tu gestor de contraseñas y repite el comando.
- «Las dos contraseñas no coinciden. No se escribió la configuración.»: repite el comando.
- «No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.»: MySQL no respondió en el socket del DSN. Comprueba `systemctl is-active mysql` y que el socket sea `/var/run/mysqld/mysqld.sock`; tampoco se escribió nada.
- «La configuración ya existe» quiere decir que hay una instalación anterior: no la sobrescribas.

**Al terminar, comprueba la carpeta de llaves.** `configure.php` **no** crea `shared/keys/test`: solo guarda su ruta en `SIGNING_KEY_DIR`. La carpeta es la del paso 2. Si no existiera, la crearía `bin/signing-key.php --action=generate` (paso 8) con el usuario que lo ejecute. Con `sudo -u adelpos-license …`, como dice esta guía, queda bien. Con `sudo php8.3 …`, la carpeta y la llave quedarían de `root`, y la aplicación no podría leerlas.

```sh
sudo ls -ld /srv/adelpos-license/shared/keys/test
```

**Debes ver:** `drwx------ … adelpos-license adelpos-license … /srv/adelpos-license/shared/keys/test`.

**Si dice `No such file or directory`**, créala como en el paso 2:

```sh
sudo install -d -o adelpos-license -g adelpos-license -m 0700 /srv/adelpos-license/shared/keys/test
```

**Si es de `root`**, devuélvesela a `adelpos-license`, con la carpeta en 0700 y cada archivo de adentro en 0600:

```sh
sudo chown -R adelpos-license:adelpos-license /srv/adelpos-license/shared/keys/test
sudo chmod 0700 /srv/adelpos-license/shared/keys/test
sudo find /srv/adelpos-license/shared/keys/test -type f -exec chmod 0600 {} +
```

Después repite `sudo ls -ld /srv/adelpos-license/shared/keys/test` hasta ver `adelpos-license adelpos-license`.

---

## 6. Migraciones y permisos

Pega uno por uno los comandos marcados con `# Pide contraseña` (nota del paso 5).

```sh
cd /srv/adelpos-license/app
```

Aplica las migraciones. Este comando **pide contraseña**: aquí sí es la de **`adelpos_license_migrate`**.

```sh
# Pide contraseña (la de adelpos_license_migrate): pega este comando solo.
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/migrate.php --user=adelpos_license_migrate
```

**Debes ver:** una línea `Aplicada: …` por cada archivo de `database/migrations/`, desde `Aplicada: 001_esquema_inicial.sql` hasta la última de la versión, y al final `Esquema actualizado.`

Da a la cuenta de la aplicación sus permisos y comprueba la instalación (no piden contraseña):

```sh
php8.3 bin/grants.php --database=adelpos_license --user=adelpos_license_app | sudo mysql
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php php8.3 bin/preflight.php
```

**Debes ver:** `grants.php` no imprime nada (sus `GRANT` van directo a MySQL); y `preflight` termina con `PHP 8.3.6 · MySQL 8.0.46-… · configuración y extensiones verificadas.`

**Si falla:**

- «MySQL rechazó la contraseña que escribiste para la cuenta de --user. Vuelve a ejecutar el comando.» en la migración: la contraseña que escribiste no es la de `adelpos_license_migrate`. Aquí no se corrige `config.php`: repite el comando con la contraseña de migración.
- `preflight` dice «permisos de modificación excesivos»: la cuenta de la aplicación tiene más permisos de los que da `grants.php` (por ejemplo, alguien le dio `ALL`). Quítaselos con `REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'adelpos_license_app'@'localhost';` y repite `grants.php`.
- «Falta aplicar una migración o su archivo cambió»: el clon no está en la etiqueta o tiene cambios locales (`sudo git -C /srv/adelpos-license/app status`).

---

## 7. Primer administrador

Pega uno por uno los comandos marcados con `# Pide contraseña` (nota del paso 5).

```sh
cd /srv/adelpos-license/app
```

```sh
# Pide contraseña (la nueva del administrador, dos veces): pega este comando solo.
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/bootstrap-admin.php --login=TU_CORREO --name='Administración AD-EL POS'
```

Pide la contraseña nueva dos veces (12 caracteres o más) y solo funciona en una base sin administradores.

**Debes ver:** la confirmación de la cuenta creada.

La **verificación en dos pasos** se configura al entrar por primera vez al panel (paso 13): el panel muestra un código QR para tu aplicación de autenticación y después **ocho códigos de recuperación** de un solo uso. Guárdalos en tu gestor de contraseñas. Si algún día pierdes el teléfono y los códigos, `bin/recover-admin.php` restablece el acceso desde la terminal (OPERATIONS.md, sección 4).

---

## 8. Llave de firma de prueba

Pega uno por uno los comandos marcados con `# Pide contraseña` (nota del paso 5). Todos los de este paso se corren con `sudo -u adelpos-license`, nunca con `sudo php8.3 …` solo: así la llave queda de la aplicación.

```sh
cd /srv/adelpos-license/app
```

Genera la llave. Este comando **pide contraseña**: la de **`adelpos_license_migrate`**.

```sh
# Pide contraseña (la de adelpos_license_migrate): pega este comando solo.
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/signing-key.php --action=generate --user=adelpos_license_migrate
```

**Debes ver:** `Entorno de licencias: test`, un JSON con el identificador asignado (por ejemplo, `"kid":"adelpos-test-202611-1"`) y `"state":"staged"`, y `Llave preparada en el entorno test. …`

Comprueba otra vez la carpeta de llaves, ahora con la llave adentro:

```sh
sudo ls -ld /srv/adelpos-license/shared/keys/test
sudo ls -l /srv/adelpos-license/shared/keys/test
```

**Debes ver:** la carpeta con `drwx------ … adelpos-license adelpos-license` y un archivo `-rw------- 1 adelpos-license adelpos-license … ….json`. Si la carpeta o el archivo son de `root`, corrígelos como al final del paso 5 antes de seguir.

Mira la llave y exporta su parte pública (no piden contraseña):

```sh
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/signing-key.php --action=list
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/signing-key.php --action=export | sudo tee /srv/adelpos-license/shared/llaves-publicas-test.json
```

**Debes ver:** cada comando dice `Entorno de licencias: test`; `list` muestra la llave en `staged`; `export` imprime un JSON con `environment: "test"` y la llave pública (`public_key`), sin nada privado.

**Guarda la exportación para la integración de AD-EL POS:** es pública. Cópiala a tu computadora y agrégala al proyecto de AD-EL POS, donde sus versiones de **desarrollo** guardan las llaves de prueba en las que confían (`docs/INTEGRACION_ADEL_POS.md`, «Llaves públicas»):

```sh
scp TU_USUARIO@licensing.sicrat.com:/srv/adelpos-license/shared/llaves-publicas-test.json .
```

Con la pública ya guardada para AD-EL POS, actívala. **`adelpos-test-AAAAMM-1` es solo un ejemplo:** el identificador real sale de `--action=list`. Míralo justo antes de activar:

```sh
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/signing-key.php --action=list
```

Cada línea es una llave. Copia el valor del campo **`kid`** (el primero de la línea) de la llave con `"state":"staged"`, por ejemplo `adelpos-test-202611-1`, sin las comillas. Escríbelo en lugar de `adelpos-test-AAAAMM-1` en el comando siguiente. Este comando **pide contraseña**: otra vez la de **`adelpos_license_migrate`**.

```sh
# Pide contraseña (la de adelpos_license_migrate): pega este comando solo.
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/signing-key.php --action=activate --kid=adelpos-test-AAAAMM-1 \
    --reason='Pública exportada para la integración de AD-EL POS' --trust-confirmed --user=adelpos_license_migrate
```

**Debes ver:** `Llave firmante activada en el entorno test. …`

Comprueba que la aplicación puede firmar (no pide contraseña):

```sh
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/preflight.php --require-signer
```

**Debes ver:** `Llave firmante de licencias del entorno test verificada.`

**Si falla:**

- «La llave no existe en el entorno test»: se usó el identificador de ejemplo, o uno mal copiado. Corre otra vez `--action=list` y copia el `kid` exacto.
- `preflight --require-signer` dice «No se pudo completar el comando (RuntimeException)…»: casi siempre, la carpeta o la llave son de `root` y la aplicación no puede leerlas. Revísalas y corrígelas como al final del paso 5.
- Sin una llave activa, la API responde 503 `TEMPORARY_UNAVAILABLE` al activar; el panel sigue funcionando. Las versiones de producción de AD-EL POS **nunca** deben confiar en esta llave.

---

## 9. PHP-FPM: un pool propio

```sh
sudo install -o root -g root -m 0644 /srv/adelpos-license/app/deploy/php-fpm-pool.conf.example \
    /etc/php/8.3/fpm/pool.d/adelpos-license.conf
sudo php-fpm8.3 -t
sudo systemctl reload php8.3-fpm
ls -l /run/php/adelpos-license.sock
```

**Debes ver:** `test is successful` y el socket `srw-rw---- 1 adelpos-license www-data`.

El pool corre como `adelpos-license`, separado del de AIDEX; limpia el entorno y solo recibe `ADELPOS_LICENSE_CONFIG`; guarda su registro en `shared/log/php-error.log`; y deja la caché de código fija (`opcache.validate_timestamps = off`), por eso **cada actualización termina recargando PHP-FPM**.

**Si falla:** `php-fpm8.3 -t` revisa **todos** los pools, también el de AIDEX: si el error es de otro archivo, no recargues y revisa ese archivo; si es del nuevo, corrígelo y repite.

---

## 10. Nginx y certificado

### 10.1 Certificado con Certbot

Primero un sitio temporal que solo atiende la validación de Certbot por HTTP:

```sh
sudo install -d -o root -g root -m 0755 /var/www/letsencrypt
sudo tee /etc/nginx/sites-available/adelpos-license-certbot >/dev/null <<'EOF'
server {
    listen 80;
    server_name licensing.sicrat.com;
    server_tokens off;
    location ^~ /.well-known/acme-challenge/ {
        root /var/www/letsencrypt;
        default_type text/plain;
        try_files $uri =404;
    }
    location / {
        return 404;
    }
}
EOF
sudo ln -s /etc/nginx/sites-available/adelpos-license-certbot /etc/nginx/sites-enabled/adelpos-license-certbot
sudo nginx -t && sudo systemctl reload nginx
sudo certbot certonly --webroot -w /var/www/letsencrypt -d licensing.sicrat.com
sudo rm /etc/nginx/sites-enabled/adelpos-license-certbot /etc/nginx/sites-available/adelpos-license-certbot
```

**Debes ver:** `Successfully received certificate.` con los archivos en `/etc/letsencrypt/live/licensing.sicrat.com/`.

**Si falla:** Certbot necesita que el DNS apunte al VPS y el puerto 80 abierto. Si `nginx -t` falla, no recargues: el mensaje dice qué archivo y qué línea.

### 10.2 El sitio definitivo

El sitio (`deploy/nginx.conf.example`) sigue el patrón de AIDEX: raíz en `public/` del clon, `server_tokens off`, TLS 1.2 y 1.3, cabeceras de seguridad, el socket del pool propio, HTTP redirigido a HTTPS, y **límites de intentos** en la API (60 por minuto por IP, ráfagas de 20) y en el inicio de sesión (10 envíos por minuto, ráfagas de 5), con el JSON del contrato. Lo que declara fuera de los `server{}` lleva el prefijo `adelpos_` para no chocar con AIDEX: esos nombres valen para todos los sitios del VPS.

**Antes de instalarlo**, comprueba que ningún nombre `adelpos_` exista ya en Nginx:

```sh
sudo nginx -t
sudo nginx -T 2>/dev/null | grep -n 'adelpos_'
```

**Debes ver:** `test is successful` en el primero y **nada** en el segundo. `nginx -T` imprime toda la configuración que Nginx carga, archivo por archivo, y `grep` busca en ella el prefijo `adelpos_`.

**Si falla:** si `nginx -t` falla, `nginx -T` no imprime nada y la búsqueda no sirve: no sigas hasta corregir ese error. Si el segundo comando imprime líneas, algún archivo ya usa un nombre `adelpos_`: `sudo nginx -T 2>/dev/null | grep -n '# configuration file\|adelpos_'` dice cuál (ver abajo cómo leerlo). Si es un sitio de AD-EL POS de un intento anterior, quita su enlace de `/etc/nginx/sites-enabled/`. Si es de otra aplicación, no lo toques y no sigas.

Instálalo y revisa la configuración, **todavía sin recargar**:

```sh
sudo install -o root -g root -m 0644 /srv/adelpos-license/app/deploy/nginx.conf.example \
    /etc/nginx/sites-available/adelpos-license
sudo ln -s /etc/nginx/sites-available/adelpos-license /etc/nginx/sites-enabled/adelpos-license
sudo nginx -t
```

**Debes ver:** `syntax is ok` y `test is successful`.

Comprueba que los nombres `adelpos_` solo aparecen en el sitio de AD-EL POS:

```sh
sudo nginx -T 2>/dev/null | grep -n '# configuration file\|adelpos_'
```

**Cómo leerlo:** cada línea `# configuration file …:` marca dónde empieza un archivo; las líneas que siguen, hasta la próxima `# configuration file`, son de ese archivo. **Todas** las líneas con `adelpos_` deben quedar debajo de `# configuration file /etc/nginx/sites-enabled/adelpos-license:` y antes de la siguiente `# configuration file` (o del final). Algunas son comentarios del propio sitio; también cuentan, y también deben quedar ahí.

Si todo está bien, recarga:

```sh
sudo systemctl reload nginx
```

**Si falla:** `nginx -t` revisa **todos** los sitios. Si dice `limit_req_zone "adelpos_…" is already bound` o algo parecido, otro sitio usa el mismo nombre: no recargues. Si alguna línea `adelpos_` aparece bajo otro archivo, tampoco recargues: quita el enlace nuevo (`sudo rm /etc/nginx/sites-enabled/adelpos-license`) y revisa ese archivo. Si dice que no encuentra el certificado, vuelve al paso 10.1. **No toques los archivos de AIDEX.**

### 10.3 Renovación del certificado

La renovación usa el bloque HTTP (`listen 80`) del sitio definitivo: en `deploy/nginx.conf.example`, ese bloque sirve `/.well-known/acme-challenge/` desde `/var/www/letsencrypt` y redirige todo lo demás a HTTPS. Primero comprueba que de verdad lo atiende: crea un archivo de prueba, pídelo por HTTP y bórralo.

```sh
sudo install -d -o root -g root -m 0755 /var/www/letsencrypt/.well-known/acme-challenge
echo 'prueba de AD-EL POS' | sudo tee /var/www/letsencrypt/.well-known/acme-challenge/prueba-adelpos >/dev/null
curl -i http://licensing.sicrat.com/.well-known/acme-challenge/prueba-adelpos
sudo rm /var/www/letsencrypt/.well-known/acme-challenge/prueba-adelpos
```

**Debes ver:** `HTTP/1.1 200 OK`, `Content-Type: text/plain` y, al final, `prueba de AD-EL POS`. **No** debe responder `301 Moved Permanently`.

**Si falla:**

- `301` con `Location: https://…`: la petición cayó en la redirección, no en `/.well-known/acme-challenge/`. El sitio instalado no es el del ejemplo: compáralo con `sudo diff /srv/adelpos-license/app/deploy/nginx.conf.example /etc/nginx/sites-available/adelpos-license`.
- `404`: el archivo no está en `/var/www/letsencrypt/.well-known/acme-challenge/`, o el bloque usa otra carpeta.

Después, la renovación automática:

```sh
sudo install -d -m 0755 /etc/letsencrypt/renewal-hooks/deploy
printf '#!/bin/sh\nnginx -t && systemctl reload nginx\n' | sudo tee /etc/letsencrypt/renewal-hooks/deploy/adelpos-license-nginx >/dev/null
sudo chmod 0755 /etc/letsencrypt/renewal-hooks/deploy/adelpos-license-nginx
systemctl is-enabled certbot.timer
sudo certbot renew --dry-run --cert-name licensing.sicrat.com
```

**Debes ver:** `enabled` y `Congratulations, all simulated renewals succeeded`.

**Si falla:** si `systemctl is-enabled certbot.timer` dice que no existe, Certbot puede estar instalado con `snap`, que renueva con su propio temporizador: búscalo con `systemctl list-timers | grep certbot`. Si falla la simulación, repite la prueba del archivo de arriba.

---

## 11. Tarea diaria: limpieza, cambios programados, anclaje de auditoría y respaldo

```sh
cd /srv/adelpos-license/app
sudo php8.3 bin/backup.php --action=keygen --key-file=/srv/adelpos-license/backup/recovery.key
sudo install -o root -g root -m 0750 deploy/adelpos-license-maintenance.sh /usr/local/sbin/adelpos-license-maintenance
sudo install -o root -g root -m 0644 deploy/adelpos-license-maintenance.service /etc/systemd/system/
sudo install -o root -g root -m 0644 deploy/adelpos-license-maintenance.timer /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl start adelpos-license-maintenance.service
sudo systemctl status adelpos-license-maintenance.service --no-pager
sudo systemctl enable --now adelpos-license-maintenance.timer
systemctl list-timers adelpos-license-maintenance.timer
```

**Debes ver:** el servicio con `status=0/SUCCESS`; en `backup/archives`, un `.adelposbackup`, su `.receipt.json` y un `.anchor.json`; y el timer con su próxima ejecución (todos los días a las 03:15 UTC, con hasta 5 minutos al azar).

La tarea limpia sesiones y desafíos vencidos, aplica los cambios de plan programados cuyo momento llegó (firma su revisión), guarda el anclaje de la cadena de auditoría y crea el respaldo cifrado. No borra respaldos.

**Comprobar su última ejecución:**

```sh
systemctl list-timers adelpos-license-maintenance.timer
systemctl show adelpos-license-maintenance.service -p ExecMainExitTimestamp -p ExecMainStatus
sudo journalctl -u adelpos-license-maintenance.service --since '2 days ago' --no-pager
sudo ls -lt /srv/adelpos-license/backup/archives | head
```

`ExecMainStatus=0` es una ejecución correcta; `bin/verify-deployment.php` (paso 13) también lo revisa.

**Si falla:** `journalctl` muestra el mensaje. Los más comunes: la clave de recuperación no existe (repite `keygen`), o el servicio no encuentra `php8.3` (la tarea lo llama por ese nombre).

---

## 12. Respaldos

**Dónde quedan:** `/srv/adelpos-license/backup/archives/`, uno por día: `FECHA.adelposbackup` (base, configuración con sus cinco claves y llaves de firma, cifrados), `FECHA.receipt.json` y `FECHA.anchor.json`. La copia diaria puede perder hasta **24 horas**.

### 12.1 La clave de recuperación, aparte

```sh
sudo cat /srv/adelpos-license/backup/recovery.key
```

Guarda ese texto en tu **gestor de contraseñas**, en una entrada distinta de la de los respaldos. Sin esa clave, ningún respaldo se puede abrir; con ella y un respaldo, alguien tendría todo. Nunca la guardes junto a las copias.

### 12.2 Copiar los respaldos fuera del VPS

En el VPS, a una carpeta de tu usuario:

```sh
install -d -m 0700 ~/adelpos-license-respaldos
sudo rsync -a --ignore-existing /srv/adelpos-license/backup/archives/ ~/adelpos-license-respaldos/
sudo chown -R "$USER": ~/adelpos-license-respaldos
```

Y en tu computadora:

```sh
rsync -av --ignore-existing TU_USUARIO@licensing.sicrat.com:adelpos-license-respaldos/ ~/Respaldos/adelpos-license/
```

Los `.adelposbackup` están cifrados. Conserva los `.anchor.json` también fuera del VPS: comparan la auditoría de una restauración. La tarea no borra respaldos: revisa el espacio (`df -h /srv`) y define cuántos conservar (por ejemplo, 30 diarios y 12 mensuales) después de comprobar las copias externas.

### 12.3 Restauración de prueba

En una base **nueva y vacía**, sin tocar la de trabajo (cambia `FECHA` por la de un respaldo real):

```sh
sudo install -d -o root -g root -m 0700 /srv/adelpos-license/recovery
cd /srv/adelpos-license/app
sudo php8.3 bin/backup.php --action=extract --key-file=/srv/adelpos-license/backup/recovery.key \
    --archive=/srv/adelpos-license/backup/archives/FECHA.adelposbackup --directory=/srv/adelpos-license/recovery/ensayo1
sudo mysql
```

```sql
CREATE DATABASE adelpos_license_restore_check CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'adelpos_license_restore'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
GRANT ALL PRIVILEGES ON adelpos_license_restore_check.* TO 'adelpos_license_restore'@'localhost';
EXIT;
```

Dos de los comandos siguientes piden contraseña. Como en los pasos 5 a 8, pega uno por uno los marcados con `# Pide contraseña`.

```sh
cd /srv/adelpos-license/app
```

Configuración de la importación. **Pide contraseña:** la de `adelpos_license_restore` (la que mostró su `CREATE USER`).

```sh
# Pide contraseña (la de adelpos_license_restore): pega este comando solo.
sudo php8.3 bin/recovery-config.php --directory=/srv/adelpos-license/recovery/ensayo1 \
    --output=/srv/adelpos-license/recovery/import.php \
    --dsn='mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=adelpos_license_restore_check;charset=utf8mb4' \
    --user=adelpos_license_restore --signing-dir=/srv/adelpos-license/recovery/ensayo1/keys
```

Importación y permisos de la cuenta de la aplicación sobre la base de ensayo (no piden contraseña):

```sh
sudo php8.3 bin/restore-empty.php --directory=/srv/adelpos-license/recovery/ensayo1 \
    --target-config=/srv/adelpos-license/recovery/import.php
php8.3 bin/grants.php --database=adelpos_license_restore_check --user=adelpos_license_app | sudo mysql
```

Configuración final. **Pide contraseña:** la de `adelpos_license_app`.

```sh
# Pide contraseña (la de adelpos_license_app): pega este comando solo.
sudo php8.3 bin/recovery-config.php --directory=/srv/adelpos-license/recovery/ensayo1 \
    --output=/srv/adelpos-license/recovery/runtime.php \
    --dsn='mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=adelpos_license_restore_check;charset=utf8mb4' \
    --user=adelpos_license_app --signing-dir=/srv/adelpos-license/recovery/ensayo1/keys
```

Comprobación (no piden contraseña):

```sh
sudo env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/recovery/runtime.php php8.3 bin/preflight.php --require-signer
sudo env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/recovery/runtime.php php8.3 bin/recovery-check.php \
    --against=/srv/adelpos-license/backup/archives/FECHA.anchor.json
```

**Debes ver:** `preflight` correcto y `recovery-check` con las firmas, las evidencias y la auditoría verificadas contra el anclaje.

**Al terminar el ensayo**, primero quítale a `adelpos_license_app` los permisos sobre la base de ensayo. Se los dio `grants.php --database=adelpos_license_restore_check`, y MySQL **no** los quita al borrar la base: quedarían guardados, `verify-deployment.php` los marcaría como permisos de más, y una base que se creara después con ese nombre quedaría al alcance de la aplicación.

Mira los permisos de la cuenta:

```sh
sudo mysql -e "SHOW GRANTS FOR 'adelpos_license_app'@'localhost';"
```

**Debes ver:** `GRANT USAGE ON *.* …`, las líneas de la base de trabajo (`` `adelpos_license`.`…` ``) y las de la base de ensayo (`` `adelpos_license_restore_check`.`…` ``), una por tabla.

Hay que quitar **cada** línea que mencione `adelpos_license_restore_check`, y solo esas: un `REVOKE … FROM` con la misma lista de permisos y la misma tabla (y columnas) que su `GRANT … TO`. `grants.php` imprime esos mismos `GRANT`; `sed` cambia `GRANT` por `REVOKE` y `TO` por `FROM`. Primero revisa lo que genera, sin aplicarlo:

```sh
cd /srv/adelpos-license/app
php8.3 bin/grants.php --database=adelpos_license_restore_check --user=adelpos_license_app \
    | sed -e 's/^GRANT /REVOKE /' -e 's/ TO / FROM /'
```

**Debes ver:** solo líneas como `` REVOKE SELECT,INSERT ON `adelpos_license_restore_check`.`audit_events` FROM 'adelpos_license_app'@'localhost'; ``. Todas empiezan con `REVOKE`, todas dicen `adelpos_license_restore_check` y terminan en `FROM 'adelpos_license_app'@'localhost';`. Ninguna dice `` `adelpos_license`. `` (la base de trabajo).

Si es así, aplícalo y comprueba:

```sh
php8.3 bin/grants.php --database=adelpos_license_restore_check --user=adelpos_license_app \
    | sed -e 's/^GRANT /REVOKE /' -e 's/ TO / FROM /' | sudo mysql
sudo mysql -e "SHOW GRANTS FOR 'adelpos_license_app'@'localhost';" | grep -c adelpos_license_restore_check
```

**Debes ver:** `0`: ninguna línea de `SHOW GRANTS` menciona ya la base de ensayo. Las de `adelpos_license` siguen ahí y no se tocan.

**Si falla:** `There is no such grant defined for user 'adelpos_license_app' on host 'localhost' on table '…'` quiere decir que ese permiso ya no estaba (por ejemplo, el ensayo se detuvo antes de `grants.php`, o ya habías corrido el `REVOKE`). MySQL se detiene en ese error. Repite con `REVOKE IF EXISTS`, que avisa en lugar de detenerse, y vuelve a comprobar con `SHOW GRANTS`:

```sh
php8.3 bin/grants.php --database=adelpos_license_restore_check --user=adelpos_license_app \
    | sed -e 's/^GRANT /REVOKE IF EXISTS /' -e 's/ TO / FROM /' | sudo mysql
sudo mysql -e "SHOW GRANTS FOR 'adelpos_license_app'@'localhost';" | grep -c adelpos_license_restore_check
```

Solo cuando la comprobación dé `0`, borra la base, la cuenta del ensayo y los archivos (contienen secretos sin cifrar):

```sh
sudo mysql -e "DROP DATABASE adelpos_license_restore_check; DROP USER 'adelpos_license_restore'@'localhost';"
sudo rm -rf /srv/adelpos-license/recovery
```

`restore-empty` se niega a escribir en una base con tablas. Una recuperación real (no un ensayo) sigue OPERATIONS.md, sección 8, «Respaldos y restauración».

---

## 13. Verificación final y primer acceso

```sh
cd /srv/adelpos-license/app
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/preflight.php --require-signer
sudo rm /srv/adelpos-license/shared/maintenance.flag
sudo env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php php8.3 bin/verify-deployment.php
```

**Debes ver:** `preflight` correcto y, en `verify-deployment`, una línea **OK** por comprobación (PHP y extensiones, permisos, base y permisos de la cuenta, migraciones, llave de firma, versión de la licencia firmada, hora del servidor en el desafío, tarea diaria, certificado, redirección, cabeceras, archivos ocultos y API). Cada **Advertencia** o **Error** dice qué hacer. El comando no modifica nada y termina con código 1 si hay algún error. La última línea es el resumen, por ejemplo `Resumen: 22 OK, 0 advertencias y 0 errores. No se modificó nada.`

- Corre con `sudo`: sin él no puede leer la configuración ni revisar la carpeta de respaldos.
- Comprueba que el sitio firme en el entorno `test`; para otro entorno, `--license-environment=production`. Las demás opciones están en `--help`.
- La tarea diaria queda en **Advertencia** («todavía no ha corrido») hasta su primera ejecución; puedes adelantarla con `sudo systemctl start adelpos-license-maintenance.service`.
- El certificado da **Advertencia** si vence en menos de 14 días: la renovación automática no está funcionando (paso 10.3).

Después, en tu navegador:

1. Abre `https://licensing.sicrat.com`, entra con tu correo y tu contraseña, configura la verificación en dos pasos y guarda los ocho códigos de recuperación.
2. Registra un cliente de prueba, emite una licencia y actívala desde una versión de **desarrollo** de AD-EL POS que confíe en la llave del paso 8.
3. Comprueba en el resumen y en el detalle de la licencia la computadora activa y su revisión firmada.

---

## 14. Actualizar a una versión nueva

Una actualización cambia el clon a otra **etiqueta**, sin cambiar de ruta: el código sigue en `/srv/adelpos-license/app` y la configuración, las llaves y los respaldos en `/srv/adelpos-license/shared` y `/srv/adelpos-license/backup`. Esta sección es el paso concreto de **`v1.0.0` a `v1.1.1`**, **en un solo paso**: `licensing.sicrat.com` sigue en `v1.0.0` y nunca tuvo la `v1.1.0`, que no hace falta instalar antes. Para una versión posterior, el orden es el mismo; cambian la etiqueta, la lista de migraciones y los archivos de `deploy/` que haya que reinstalar.

**Qué trae la 1.1.1.** Todo lo de la 1.1.0, que el VPS no tiene todavía: el contrato V1.1, con las licencias nuevas firmadas con `schema_version: "1.1"`, ADEL POS Cloud (`cloud`) y sus condiciones (`feature_terms`); el desbloqueo de hora (`.unlock`); `server_time` en el desafío; la corrección G-1 (`409 REQUEST_CONFLICT`); y las correcciones del primer despliegue. Y lo de la 1.1.1: el contrato con su revisión editorial (Anexo C), dos reglas del agregado ADEL POS Cloud (su fecha de pago y que no se vende mientras la licencia la conserve por plan) y el esquema y el verificador de referencia con la condición bien formada. El formato firmado y la API no cambian respecto de la 1.1.0. Las licencias ya instaladas siguen valiendo, y una versión de AD-EL POS que solo conoce la 1.0 acepta las nuevas (contrato, Anexo B).

**Mientras dura**, el aviso de mantenimiento hace que el panel y la API respondan 503 (la API, con el JSON del contrato). Las licencias ya instaladas siguen funcionando sin internet: AD-EL POS trata `TEMPORARY_UNAVAILABLE` como una falla temporal.

Pega uno por uno los comandos marcados con `# Pide contraseña` (nota del paso 5). Corre `sudo -v` antes de pegar un bloque de varios comandos.

### 14.1 Subir la etiqueta

En **tu computadora** (no en el VPS), dentro de la carpeta del repositorio, como en el paso 1.2:

```sh
git push origin main
git push origin v1.1.1
git ls-remote --tags origin
```

**Debes ver:** una línea que termina en `refs/tags/v1.1.1` (y, si la etiqueta es anotada, otra en `refs/tags/v1.1.1^{}`).

**Si falla:** ver «Si falla» del paso 1.2.

### 14.2 Versión actual y aviso de mantenimiento

En el VPS:

```sh
sudo git -C /srv/adelpos-license/app describe --tags
sudo touch /srv/adelpos-license/shared/maintenance.flag
curl -s -o /dev/null -w '%{http_code}\n' https://licensing.sicrat.com/login
```

**Debes ver:** `v1.0.0` (anótala: es la versión a la que se vuelve si algo falla) y `503`.

**Si falla:** si `curl` no da `503`, el sitio no ve el aviso: no sigas y revisa que el archivo exista (`ls -l /srv/adelpos-license/shared/maintenance.flag`).

### 14.3 Respaldo previo

Detén la tarea diaria para que no corra a la mitad, y ejecútala a mano: hace un respaldo de la base, la configuración y las llaves **antes de cambiar nada**.

```sh
sudo systemctl stop adelpos-license-maintenance.timer
sudo systemctl start adelpos-license-maintenance.service
sudo systemctl status adelpos-license-maintenance.service --no-pager
sudo ls -lt /srv/adelpos-license/backup/archives | head -4
```

**Debes ver:** el servicio con `status=0/SUCCESS` y, arriba de la lista, tres archivos de hace un momento con el mismo nombre, por ejemplo `20261130T190000Z.adelposbackup`, `20261130T190000Z.receipt.json` y `20261130T190000Z.anchor.json`. **Anota ese nombre** (en esta sección, `FECHA`): es el respaldo de antes de actualizar, el que se restaura si hay que volver atrás. Cópialo fuera del VPS como en el paso 12.2.

**Si falla:** **no sigas sin este respaldo.** `sudo journalctl -u adelpos-license-maintenance.service --no-pager` dice por qué (paso 11, «Si falla»). Para dejarlo para otro día, quita el aviso y vuelve a arrancar la tarea: `sudo rm /srv/adelpos-license/shared/maintenance.flag` y `sudo systemctl start adelpos-license-maintenance.timer`.

### 14.4 Ninguna licencia con módulos

Desde la 1.1, el servidor solo firma la función `cloud`, siempre con su condición (contrato §4.1). Un módulo del catálogo habilitado en una licencia ya no se puede firmar: esa licencia no podría recibir ninguna revisión nueva (ni renovar, ni transferir, ni cerrar). AD-EL POS nunca ha usado módulos, así que no debe haber ninguno. Se comprueba **antes de migrar** y con el aviso puesto, para que nadie habilite uno en medio:

```sh
sudo mysql -e "SELECT COUNT(*) FROM adelpos_license.license_features WHERE enabled=1;"
```

**Debes ver:** una tabla con `0`.

**Si da más de 0: no actualices.** Quitar un módulo cambia los derechos firmados de una licencia y es una decisión tuya, no de esta guía. Mira cuáles son, quita el aviso, vuelve a arrancar la tarea diaria (como en «Si falla» del paso 14.3) y decide antes de intentarlo otra vez:

```sh
sudo mysql -e "SELECT BIN_TO_UUID(license_id) AS licencia, capability_key AS modulo FROM adelpos_license.license_features WHERE enabled=1;"
```

En la versión 1.0.0 se ven en el detalle de cada licencia, en «Módulos autorizados».

### 14.5 Traer la etiqueta y cambiar de versión

```sh
sudo git -C /srv/adelpos-license/app fetch --tags
sudo git -C /srv/adelpos-license/app tag -l v1.1.1
sudo git -C /srv/adelpos-license/app status --short
sudo git -C /srv/adelpos-license/app checkout --detach v1.1.1
sudo git -C /srv/adelpos-license/app describe --tags
```

**Debes ver:** `v1.1.1` después de `tag -l`; **nada** después de `status --short` (el clon no tiene cambios locales); y otra vez `v1.1.1` después de `describe --tags`.

**Si falla:**

- `tag -l` no imprime nada, o el cambio de etiqueta dice `fatal: git checkout: --detach does not take a path argument 'v1.1.1'`: **la etiqueta no está en el clon** (paso 3.2). Súbela desde tu computadora (paso 14.1) y repite `fetch --tags`.
- `status --short` imprime archivos: alguien cambió el código dentro del VPS. No sigas ni los descartes sin revisarlos (`sudo git -C /srv/adelpos-license/app diff`).

### 14.6 Dependencias

```sh
cd /srv/adelpos-license/app
sudo env COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --no-plugins
sudo env COMPOSER_ALLOW_SUPERUSER=1 composer check-platform-reqs --no-dev
sudo chmod -R go-w /srv/adelpos-license/app
```

**Debes ver:** lo mismo que en el paso 3.3.

### 14.7 Migraciones, permisos y llave

```sh
cd /srv/adelpos-license/app
```

Aplica las migraciones nuevas. Este comando **pide contraseña**: la de **`adelpos_license_migrate`**.

```sh
# Pide contraseña (la de adelpos_license_migrate): pega este comando solo.
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/migrate.php --user=adelpos_license_migrate
```

**Debes ver** exactamente estas tres migraciones nuevas, en este orden, y nada más:

```text
Aplicada: 010_funciones_de_la_licencia.sql
Aplicada: 011_adel_pos_cloud.sql
Aplicada: 012_desbloqueos_de_hora.sql
Esquema actualizado.
```

| Migración | Qué agrega |
| --- | --- |
| `010_funciones_de_la_licencia.sql` | El estado de ADEL POS Cloud en cada licencia: origen, hasta cuándo y tolerancia |
| `011_adel_pos_cloud.sql` | «Incluye ADEL POS Cloud» en cada plan (al empezar, ninguno), el precio del agregado (vacío), sus pagos, su historial (`license_cloud_events`) y el aviso al cliente |
| `012_desbloqueos_de_hora.sql` | El registro de los desbloqueos de hora generados en el panel (`license_unlocks`), sin el archivo |

Después, los permisos de la cuenta de la aplicación y la comprobación (no piden contraseña):

```sh
php8.3 bin/grants.php --database=adelpos_license --user=adelpos_license_app | sudo mysql
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/preflight.php --require-signer
```

`grants.php` vuelve a dar todos los permisos de la cuenta de la aplicación. Los de antes no cambian; se agregan los de las tablas nuevas: el historial de ADEL POS Cloud (`license_cloud_events`) y el registro de los desbloqueos de hora (`license_unlocks`), las dos con `SELECT` e `INSERT` (solo inserción, como el resto de la historia).

**Debes ver:** `grants.php` no imprime nada; y `preflight` dice `Llave firmante de licencias del entorno test verificada.` y `PHP 8.3.6 · MySQL 8.0.46-… · configuración y extensiones verificadas.` La llave de firma **no cambia**: AD-EL POS y ADEL POS Cloud siguen confiando en la misma exportación del paso 8.

**Si falla:**

- «MySQL rechazó la contraseña que escribiste para la cuenta de --user…»: la migración no empezó. Repite el comando con la contraseña de `adelpos_license_migrate`.
- «Migración incompleta o modificada», o cualquier otro error **después** de una línea `Aplicada`: la base quedó a medias. No intentes arreglarla a mano: ve a «Volver a la versión anterior» (paso 14.11).
- `preflight` dice «permisos de modificación excesivos»: paso 6, «Si falla».

### 14.8 Archivos de `deploy/`

Comprueba si la versión nueva cambió algún archivo de instalación (el sitio de Nginx, el pool de PHP-FPM o la tarea diaria):

```sh
sudo git -C /srv/adelpos-license/app diff --stat v1.0.0 v1.1.1 -- deploy/
```

**Debes ver: nada.** De `v1.0.0` a `v1.1.1` no cambió ningún archivo de `deploy/` (se comprobó al preparar la versión): **no hay nada que reinstalar**.

**Si imprime algún archivo**, reinstala solo ese, como en su paso, y comprueba antes de recargar:

| Archivo | Cómo se reinstala |
| --- | --- |
| `deploy/php-fpm-pool.conf.example` | Paso 9, con `sudo php-fpm8.3 -t` |
| `deploy/nginx.conf.example` | Paso 10.2, con `sudo nginx -t` y la revisión de los nombres `adelpos_` |
| `deploy/adelpos-license-maintenance.sh`, `deploy/adelpos-license-maintenance.service` y `deploy/adelpos-license-maintenance.timer` | Paso 11, con `sudo systemctl daemon-reload` |

### 14.9 Recargar PHP-FPM y verificar

El pool guarda el código en caché (`opcache.validate_timestamps = off`): **sin recargarlo, seguiría sirviendo la 1.0.0**.

```sh
cd /srv/adelpos-license/app
sudo php-fpm8.3 -t && sudo systemctl reload php8.3-fpm
sudo rm /srv/adelpos-license/shared/maintenance.flag
sudo env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php php8.3 bin/verify-deployment.php
sudo systemctl start adelpos-license-maintenance.timer
systemctl list-timers adelpos-license-maintenance.timer
```

**Debes ver:** `test is successful` y, en `verify-deployment`, una línea **OK** por comprobación, como en el paso 13, con dos nuevas:

- **Versión de la licencia firmada:** `El código instalado firma «1.1» (contrato §4)`. Justo después de actualizar, la última revisión firmada todavía es de la 1.0, de antes de la actualización: es correcto, sigue siendo válida y la próxima firma será `1.1`.
- **Hora del servidor en el desafío:** `El código instalado responde server_time (contrato §8.1).` Se comprueba sin pedir un desafío real, porque crearía una fila en la base.

El resumen termina con `0 errores. No se modificó nada.`; por ejemplo, `Resumen: 22 OK, 0 advertencias y 0 errores. No se modificó nada.` Al final, el timer con su próxima ejecución.

**Si falla:**

- «Versión de la licencia firmada» da **Advertencia** («la firmó un código distinto del instalado»): PHP-FPM siguió con la 1.0.0 después de la actualización. Recárgalo (`sudo systemctl reload php8.3-fpm`); la advertencia desaparece con la siguiente firma.
- Cualquier **Error**: dice qué hacer. Si no se resuelve, vuelve a poner el aviso (`sudo touch /srv/adelpos-license/shared/maintenance.flag`) y sigue el paso 14.11.

### 14.10 Configurar ADEL POS Cloud en el panel

Después de actualizar, **ningún plan incluye ADEL POS Cloud y el precio del agregado está vacío** (migración `011`): nada cambia en las licencias hasta que lo configures. Hazlo cuando lo decidas, con el sitio ya abierto, desde el panel y como **superadministrador** (`docs/PANEL.md`, sección 3.8).

1. **Planes que la incluyen.** En **Planes**, abre cada plan que deba incluir la nube y marca **«Incluye ADEL POS Cloud»** (bloque 04). En el bloque 05 elige a qué licencias aplica:
   - **«Solo a licencias nuevas»** (la opción preseleccionada): la reciben las licencias que se emitan o se activen con ese plan, y las existentes en su renovación siguiente;
   - **«También a las existentes que siguen este plan»**: la reciben ahora las suscripciones y pruebas no personalizadas de ese plan, vigentes o en tolerancia, con una revisión firmada para cada computadora activa.

   Pulsa **Guardar plan**. **Debes ver:** «Plan guardado. Licencias actualizadas: N. Revisiones firmadas: M.»: con «Solo a licencias nuevas», los dos en 0; con las existentes, cuántas licencias la recibieron y cuántas revisiones se firmaron (una por computadora activa). En el catálogo, la columna **ADEL POS Cloud** dice «Incluida» en ese plan. Una perpetua nunca la recibe por plan: solo como agregado (contrato §11.5).
2. **Precio del agregado.** En **Planes**, debajo del catálogo, en el bloque **«Agregado ADEL POS Cloud»**, escribe el precio mensual en MXN (uno solo, para todos los planes) y pulsa **Guardar precio**. **Debes ver:** «Precio del agregado guardado. Queda en la auditoría.» y el precio con dos decimales. Si lo dejas vacío, el monto del agregado se escribe a mano al cobrar.

**Si falla:**

- No aparecen la casilla ni el bloque del precio, o el panel responde que no tienes permiso: entra con una cuenta de **superadministrador**.
- «Otro administrador cambió… mientras lo editabas»: el panel muestra qué cambió; revisa y guarda otra vez.
- Más adelante, **quitar la nube de un plan** que ya la da pide confirmar cuántas licencias la tienen y deja una alerta por licencia para avisar al cliente. Esas licencias la conservan hasta su vencimiento, y mientras tanto el agregado no se les vende (`OPERATIONS.md`, «ADEL POS Cloud»).

### 14.11 Volver a la versión anterior

Primero, con el aviso de mantenimiento puesto, mira si la base ya tiene cambios de la versión nueva:

```sh
sudo touch /srv/adelpos-license/shared/maintenance.flag
sudo systemctl stop adelpos-license-maintenance.timer
sudo mysql -e "SELECT name, state FROM adelpos_license.schema_migrations WHERE name >= '010';"
```

**Si no imprime nada**, la base no cambió (el fallo fue antes de migrar: el respaldo, los módulos, la etiqueta, Composer o la contraseña de la migración). Regresa a la etiqueta anterior, recarga, quita el aviso y verifica:

```sh
cd /srv/adelpos-license/app
sudo git -C /srv/adelpos-license/app checkout --detach v1.0.0
sudo env COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --no-plugins
sudo chmod -R go-w /srv/adelpos-license/app
sudo systemctl reload php8.3-fpm
sudo rm /srv/adelpos-license/shared/maintenance.flag
sudo env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php php8.3 bin/verify-deployment.php
sudo systemctl start adelpos-license-maintenance.timer
```

**Si imprime alguna fila**, la versión nueva ya migró, aunque haya sido a medias, y **las migraciones no se deshacen**. Con la etiqueta anterior, esa base no sirve. Se restaura el **respaldo previo** (paso 14.3) en una **base nueva**, con la etiqueta anterior, como en el ensayo del paso 12.3; la base de la 1.1 se queda como está, para revisar qué pasó.

**Antes de restaurar, comprueba que la versión nueva no firmó nada:**

```sh
sudo mysql -e "SELECT COUNT(*) FROM adelpos_license.license_revisions WHERE issued_at >= (SELECT applied_at FROM adelpos_license.schema_migrations WHERE name = '010_funciones_de_la_licencia.sql');"
```

**Debes ver:** una tabla con `0`. Si da más, alguna instalación pudo recibir ya una revisión de la 1.1, y la base restaurada volvería a usar esos números de revisión, que AD-EL POS rechaza (contrato §10, «la revisión nunca retrocede»): **no restaures** y consulta antes.

Con `0`, sigue. Regresa el clon a la etiqueta anterior y extrae el respaldo previo (cambia `FECHA` por el nombre que anotaste en el paso 14.3):

```sh
cd /srv/adelpos-license/app
sudo git -C /srv/adelpos-license/app checkout --detach v1.0.0
sudo env COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --no-plugins
sudo chmod -R go-w /srv/adelpos-license/app
sudo install -d -o root -g root -m 0700 /srv/adelpos-license/recovery
sudo php8.3 bin/backup.php --action=extract --key-file=/srv/adelpos-license/backup/recovery.key \
    --archive=/srv/adelpos-license/backup/archives/FECHA.adelposbackup --directory=/srv/adelpos-license/recovery/anterior
sudo mysql
```

Crea la base nueva y dale a la cuenta de migración permiso sobre ella:

```sql
CREATE DATABASE adelpos_license_restaurada CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON adelpos_license_restaurada.* TO 'adelpos_license_migrate'@'localhost';
EXIT;
```

Configuración de la importación. **Pide contraseña:** la de `adelpos_license_migrate`.

```sh
# Pide contraseña (la de adelpos_license_migrate): pega este comando solo.
sudo php8.3 bin/recovery-config.php --directory=/srv/adelpos-license/recovery/anterior \
    --output=/srv/adelpos-license/recovery/import.php \
    --dsn='mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=adelpos_license_restaurada;charset=utf8mb4' \
    --user=adelpos_license_migrate --signing-dir=/srv/adelpos-license/recovery/anterior/keys
```

Importa el respaldo y deja a la cuenta de la aplicación con permisos **solo** sobre la base restaurada (no piden contraseña):

```sh
sudo php8.3 bin/restore-empty.php --directory=/srv/adelpos-license/recovery/anterior \
    --target-config=/srv/adelpos-license/recovery/import.php
sudo mysql -e "REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'adelpos_license_app'@'localhost';"
php8.3 bin/grants.php --database=adelpos_license_restaurada --user=adelpos_license_app | sudo mysql
```

Apunta la configuración a la base restaurada: en `DB_DSN`, cambia `dbname=adelpos_license;` por `dbname=adelpos_license_restaurada;`. Nada más cambia: las cinco claves y las llaves de firma son las mismas del respaldo.

```sh
sudoedit /srv/adelpos-license/shared/config.php
sudo grep DB_DSN /srv/adelpos-license/shared/config.php
sudo ls -l /srv/adelpos-license/shared/config.php
```

**Debes ver:** `dbname=adelpos_license_restaurada` y el archivo con `-rw------- 1 adelpos-license adelpos-license`.

Comprueba la restauración (no piden contraseña):

```sh
sudo -u adelpos-license env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php \
    php8.3 bin/preflight.php --require-signer
sudo env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php php8.3 bin/recovery-check.php \
    --against=/srv/adelpos-license/backup/archives/FECHA.anchor.json
```

**Debes ver:** `preflight` correcto y `recovery-check` con las firmas, las evidencias y la auditoría verificadas contra el anclaje. Si alguno falla, deja el aviso puesto y no sigas.

Si los dos están bien, recarga, quita el aviso y verifica:

```sh
cd /srv/adelpos-license/app
sudo systemctl reload php8.3-fpm
sudo rm /srv/adelpos-license/shared/maintenance.flag
sudo env ADELPOS_LICENSE_CONFIG=/srv/adelpos-license/shared/config.php php8.3 bin/verify-deployment.php
sudo systemctl start adelpos-license-maintenance.timer
sudo rm -rf /srv/adelpos-license/recovery
```

**Debes ver:** `verify-deployment` sin errores. La carpeta `recovery` se borra al final porque tiene secretos sin cifrar.

La base `adelpos_license` de la 1.1 queda sin uso y sin permisos de la aplicación. No la borres hasta saber qué falló. La próxima actualización se hace sobre `adelpos_license_restaurada`, con estos mismos pasos (en los comandos que nombran la base, `adelpos_license_restaurada` en lugar de `adelpos_license`).

---

## 15. Convivencia con AIDEX

| Recurso | AD-EL POS — Licencias | AIDEX |
| --- | --- | --- |
| Código, configuración, llaves y respaldos | `/srv/adelpos-license/` | Los suyos |
| Usuario del sistema | `adelpos-license` | El suyo |
| Base y cuentas de MySQL | `adelpos_license`, `adelpos_license_migrate`, `adelpos_license_app` | Las suyas |
| Pool de PHP-FPM y socket | `[adelpos-license]`, `/run/php/adelpos-license.sock` | Los suyos |
| Sitio de Nginx, nombres globales y certificado | `adelpos-license`, `adelpos_*`, `licensing.sicrat.com` | Los suyos |
| Tarea diaria y clave de recuperación | `adelpos-license-maintenance.*`, `backup/recovery.key` | Las suyas |

Comparten solo los servicios del sistema (Nginx, PHP-FPM, MySQL y Certbot). Por eso `nginx -t` y `php-fpm8.3 -t` revisan los dos sitios: **nunca recargues si alguno falla**.

**Después de instalar, comprueba que AIDEX sigue bien:**

```sh
sudo nginx -t
sudo php-fpm8.3 -t
ls /run/php/
systemctl list-timers
```

Y abre el panel de AIDEX en su dominio e inicia sesión, como siempre. **Debes ver:** las dos comprobaciones correctas, los dos sockets (`adelpos-license.sock` y el de AIDEX), los timers de los dos, y el panel de AIDEX funcionando.

---

## 16. Problemas comunes

| Síntoma | Causa probable | Qué hacer |
| --- | --- | --- |
| `502 Bad Gateway` | El pool no está corriendo o el socket no tiene los permisos | `sudo systemctl status php8.3-fpm`, `ls -l /run/php/adelpos-license.sock` (debe ser de `adelpos-license` con grupo `www-data`) y `sudo tail /srv/adelpos-license/shared/log/php-error.log` |
| `503` en todo el sitio | Quedó el aviso de mantenimiento | `ls /srv/adelpos-license/shared/maintenance.flag`; bórralo si el trabajo terminó |
| `503` con «Servicio no disponible» y un número de referencia | La aplicación no arrancó (configuración o base) | Busca ese número en `shared/log/php-error.log` y corre `preflight` |
| `preflight` dice «MySQL rechazó la contraseña de la cuenta configurada. Revisa `DB_PASSWORD` en la configuración.», o `PDOException` con acceso denegado | El valor de `DB_PASSWORD` en `shared/config.php` no es la contraseña de `adelpos_license_app` | `sudoedit /srv/adelpos-license/shared/config.php` y corrige solo ese valor (si no tienes la contraseña, créala como en el paso 5, «Si falla»). Comprueba que el archivo siga `-rw------- 1 adelpos-license adelpos-license` con `sudo ls -l`; si no, `sudo chown adelpos-license:adelpos-license` y `sudo chmod 0600` sobre ese archivo. Después `sudo systemctl reload php8.3-fpm` y repite `preflight` |
| «No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.» | MySQL está detenido, o el DSN de `shared/config.php` está mal | `sudo systemctl status mysql`; y `sudo grep DB_DSN /srv/adelpos-license/shared/config.php`, que debe decir `mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=adelpos_license;charset=utf8mb4` |
| `signing-key.php --action=activate` dice «La llave no existe en el entorno test» | Se usó el identificador de ejemplo (`adelpos-test-AAAAMM-1`) en lugar del real | Corre `--action=list` (paso 8) y usa el `kid` exacto de la llave en `staged` |
| La API responde `TEMPORARY_UNAVAILABLE` al activar | No hay llave de firma activa del entorno `test` | Paso 8 y `preflight --require-signer` |
| `403` «El panel no está disponible desde esta red» | `ADMIN_NETWORKS` no incluye tu red | Ajusta ese valor en `shared/config.php` y recarga PHP-FPM |
| `429` «Demasiados intentos…» | El límite de Nginx o de la aplicación | Espera un minuto; si es la aplicación, 15 minutos |
| `nginx -t` falla después de instalar | Un nombre global repetido o un certificado que falta | Lee el archivo y la línea del mensaje; no recargues hasta corregir |
| `preflight`: «Falta aplicar una migración» | El clon no está en la etiqueta o tiene cambios locales | `sudo git -C /srv/adelpos-license/app status` y `describe --tags`; corre `migrate.php` |
| `verify-deployment`: «Versión de la licencia firmada» con Advertencia | PHP-FPM sigue con la versión anterior: no se recargó después de actualizar | `sudo systemctl reload php8.3-fpm` (paso 14.9); la advertencia desaparece con la siguiente firma |
| `preflight`: «permisos de modificación excesivos» | La cuenta de la aplicación tiene permisos de más | Paso 6 |
| La tarea diaria falla | Falta la clave de recuperación, espacio o `php8.3` | `sudo journalctl -u adelpos-license-maintenance.service` |
| Certbot no renueva | El DNS cambió, el puerto 80 está cerrado o el bloque HTTP no está | `sudo certbot renew --dry-run` y `sudo nginx -t` |
| No llegan los códigos de verificación correctos | El reloj del VPS no está sincronizado | `timedatectl` (paso 1.1) |

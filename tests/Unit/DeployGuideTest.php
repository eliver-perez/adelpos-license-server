<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Infrastructure\RuntimeGrants;
use PHPUnit\Framework\TestCase;

/**
 * La guía de despliegue (DEPLOY_UBUNTU_24_04.md; etapa 5, Fase 6) coincide con el repositorio: cada herramienta
 * y archivo que nombra existe, despliega etiquetas desde un clon, y sus rutas son las de los ejemplos de deploy/.
 * Las correcciones del primer despliegue (etapa 6, Fase 1.5) tienen una comprobación cada una, y la actualización
 * de v1.0.0 a v1.1.1 en un solo paso (sección 14; etapa 6, Fase 7, y etapa 7, Fase 2) también.
 */
final class DeployGuideTest extends TestCase
{
	private static function root(): string
	{
		return dirname(__DIR__, 2);
	}

	private static function guide(): string
	{
		return (string) file_get_contents(self::root() . '/DEPLOY_UBUNTU_24_04.md');
	}

	/**
	 * Un paso («## 5.») o un subpaso («### 10.2») de la guía, hasta el título siguiente, sin las marcas de negrita
	 * para comparar el texto. Los títulos siempre van numerados: así no se confunden con un comentario de shell.
	 */
	private static function part(string $heading): string
	{
		$guide = self::guide();
		$start = strpos($guide, "\n" . $heading . ' ');
		self::assertNotFalse($start, $heading);
		$next = str_starts_with($heading, '### ') ? '/\n(?:## \d+\. |### \d+\.\d+ )/' : '/\n## \d+\. /';
		$found = preg_match($next, $guide, $match, PREG_OFFSET_CAPTURE, $start + 1);
		$end = $found === 1 ? $match[0][1] : strlen($guide);
		return str_replace('**', '', substr($guide, $start, $end - $start));
	}

	/**
	 * Los bloques de comandos (```sh) de un texto, sin el texto que los rodea.
	 *
	 * @return list<string>
	 */
	private static function blocks(string $text): array
	{
		preg_match_all('/^```sh\n(.*?)^```$/ms', $text, $matches);
		return $matches[1];
	}

	private static function commands(string $text): string
	{
		return implode("\n", self::blocks($text));
	}

	private static function assertBefore(string $first, string $second, string $text): void
	{
		$firstPosition = strpos($text, $first);
		$secondPosition = strpos($text, $second);
		self::assertNotFalse($firstPosition, $first);
		self::assertNotFalse($secondPosition, $second);
		self::assertLessThan($secondPosition, $firstPosition, $first . ' debe ir antes de ' . $second);
	}

	public function testEveryToolAndDeployFileTheGuideNamesExists(): void
	{
		// Rutas del repositorio, no de sistema (/bin/sh o …/renewal-hooks/deploy/…).
		preg_match_all('~(?<![\w/!])(?:bin|deploy)/[A-Za-z0-9._-]+~', self::guide(), $matches);
		$missing = [];
		foreach (array_unique($matches[0]) as $path) {
			if (!is_file(self::root() . '/' . $path)) {
				$missing[] = $path;
			}
		}
		self::assertSame([], $missing);
		self::assertGreaterThanOrEqual(12, count(array_unique($matches[0])));
	}

	public function testTheGuideDeploysTagsFromAReadOnlyCloneWithoutDevelopmentDependencies(): void
	{
		$guide = self::guide();
		for ($section = 1; $section <= 16; ++$section) {
			self::assertMatchesRegularExpression('/^## ' . $section . '\. /m', $guide, 'Sección ' . $section);
		}
		self::assertStringContainsString('git clone git@github-adelpos-license:', $guide);
		self::assertStringContainsString('checkout --detach v1.1.1', $guide);
		self::assertDoesNotMatchRegularExpression('/checkout\s+main|pull\s+origin\s+main/', $guide);
		// Cada instalación de dependencias (la primera, la de la actualización y las dos de volver a la versión
		// anterior) es sin las de desarrollo.
		preg_match_all('/composer install[^\n]*/', $guide, $installs);
		self::assertCount(4, $installs[0]);
		foreach ($installs[0] as $install) {
			self::assertStringContainsString('--no-dev', $install);
		}
		self::assertStringNotContainsString('npm ', $guide);
		// Ni el paquete por versión ni el enlace «current» del despliegue anterior.
		self::assertStringNotContainsString('/srv/adelpos-license/current', $guide);
		self::assertStringNotContainsString('releases/', $guide);
		// Ninguna contraseña escrita: MySQL las genera (las tres cuentas nuevas y, en el paso 5, una nueva para
		// la cuenta de la aplicación si se perdió la suya).
		self::assertDoesNotMatchRegularExpression("/IDENTIFIED BY '/", $guide);
		self::assertSame(4, substr_count($guide, 'IDENTIFIED BY RANDOM PASSWORD'));
	}

	public function testThePathsOfTheGuideAreThoseOfTheDeployExamples(): void
	{
		$guide = self::guide();
		$nginx = (string) file_get_contents(self::root() . '/deploy/nginx.conf.example');
		$pool = (string) file_get_contents(self::root() . '/deploy/php-fpm-pool.conf.example');
		$task = (string) file_get_contents(self::root() . '/deploy/adelpos-license-maintenance.sh');
		foreach (
			[
				'/srv/adelpos-license/app' => [$nginx, $task],
				'/srv/adelpos-license/shared/config.php' => [$pool, $task],
				'/srv/adelpos-license/shared/maintenance.flag' => [$nginx],
				'/run/php/adelpos-license.sock' => [$nginx, $pool],
				'/srv/adelpos-license/backup/recovery.key' => [$task],
				'/var/www/letsencrypt' => [$nginx],
				'/etc/letsencrypt/live/licensing.sicrat.com/' => [$nginx],
			]
			as $path => $files
		) {
			self::assertStringContainsString($path, $guide, $path);
			foreach ($files as $file) {
				self::assertStringContainsString($path, $file, $path);
			}
		}
		// La tarea diaria entra al clon y usa la versión de PHP del VPS.
		self::assertStringContainsString('cd /srv/adelpos-license/app', $task);
		self::assertSame(0, preg_match('/^php bin\//m', $task));
		self::assertSame(4, preg_match_all('/^php8\.3 bin\//m', $task));
	}

	public function testThePrerequisitesCheckCertbotAndPushTheBranchAndTheTag(): void
	{
		$tools = self::commands(self::part('### 1.3'));
		// Certbot se comprueba con las demás herramientas, y se dice cómo instalarlo si falta.
		self::assertStringContainsString("composer --version\ngit --version\ncertbot --version", $tools);
		self::assertStringContainsString("sudo apt install certbot\ncertbot --version", $tools);
		$remote = self::commands(self::part('### 1.2'));
		self::assertBefore('git push origin main', 'git push origin v1.1.1', $remote);
		self::assertBefore('git push origin v1.1.1', 'git ls-remote --tags origin', $remote);
		// La instalación inicial (pasos 1 a 13) es la de v1.1.1; v1.0.0 solo aparece en la actualización (14).
		self::assertStringNotContainsString('v1.0.0', (string) strstr(self::guide(), "\n## 14. ", true));
	}

	public function testTheCloneExplainsHowToBringAMissingTag(): void
	{
		$clone = self::part('### 3.2');
		self::assertStringContainsString('sudo git -C /srv/adelpos-license/app checkout --detach v1.1.1', $clone);
		self::assertStringContainsString('--detach does not take a path argument', $clone);
		// Si la etiqueta no está en el clon, se trae del remoto y se comprueba que llegó.
		self::assertStringContainsString(
			"sudo git -C /srv/adelpos-license/app fetch --tags\nsudo git -C /srv/adelpos-license/app tag -l v1.1.1",
			self::commands($clone),
		);
	}

	public function testTheConfigurationAsksTwiceForTheApplicationPasswordAndTestsTheConnection(): void
	{
		$configuration = self::part('## 5.');
		foreach (
			[
				'la de `adelpos_license_app` (la cuenta de la aplicación), no la de migración',
				'La pide dos veces',
				'las dos deben coincidir',
				'prueba la conexión con el DSN y esa cuenta',
				'«No se pudo entrar a MySQL con la cuenta de la aplicación. Revisa la contraseña.»',
				'`--skip-connection-test`. No se usa en el VPS: existe solo para las pruebas automatizadas',
			]
			as $text
		) {
			self::assertStringContainsString($text, $configuration, $text);
		}
		self::assertStringNotContainsString('--skip-connection-test', self::commands(self::guide()));
	}

	public function testEveryCommandThatAsksForAPasswordIsPastedAlone(): void
	{
		$configuration = self::part('## 5.');
		self::assertStringContainsString(
			'Del paso 5 al 8: los comandos que piden contraseña se pegan uno por uno.',
			$configuration,
		);
		self::assertStringContainsString('Nunca lo pegues junto con otros', $configuration);
		// Toda la guía, también la actualización (sección 14).
		$text = self::guide();
		$asking = 0;
		$prompts = '~bin/(configure|migrate|bootstrap-admin|recovery-config)\.php|bin/signing-key\.php [^\n]*--user=~';
		foreach (self::blocks($text) as $block) {
			// Un comando partido con «\» al final de la línea cuenta como uno solo.
			$joined = str_replace("\\\n", ' ', $block);
			$lines = array_filter(
				explode("\n", $joined),
				static fn(string $line): bool => trim($line) !== '' && !str_starts_with(trim($line), '#'),
			);
			$asks = preg_match($prompts, $joined) === 1;
			self::assertSame($asks, str_starts_with($block, '# Pide contraseña'), $block);
			if ($asks) {
				self::assertCount(1, $lines, $block);
				++$asking;
			}
		}
		// configure, migrate, bootstrap-admin, generate y activate (pasos 5 a 8), las dos del ensayo (12.3), y la
		// migración y la configuración de la restauración de la actualización (14.7 y 14.11).
		self::assertSame(9, $asking);
		self::assertSame(2, preg_match_all('/^# Pide contraseña/m', self::commands(self::part('## 14.'))));
	}

	public function testTheSigningKeyFolderIsCreatedForTheApplicationAndChecked(): void
	{
		self::assertStringContainsString(
			'sudo install -d -o adelpos-license -g adelpos-license -m 0700 /srv/adelpos-license/shared/keys/test',
			self::commands(self::part('## 2.')),
		);
		$configuration = self::commands(self::part('## 5.'));
		foreach (
			[
				'sudo ls -ld /srv/adelpos-license/shared/keys/test',
				'sudo chown -R adelpos-license:adelpos-license /srv/adelpos-license/shared/keys/test',
				'sudo chmod 0700 /srv/adelpos-license/shared/keys/test',
				'sudo find /srv/adelpos-license/shared/keys/test -type f -exec chmod 0600 {} +',
			]
			as $command
		) {
			self::assertStringContainsString($command, $configuration, $command);
		}
		// Se vuelve a revisar en el paso 8, ya con la llave generada.
		self::assertBefore(
			'--action=generate',
			'sudo ls -ld /srv/adelpos-license/shared/keys/test',
			self::commands(self::part('## 8.')),
		);
		// La guía dice que configure.php no crea la carpeta: solo guarda su ruta en SIGNING_KEY_DIR.
		self::assertStringNotContainsString('mkdir', (string) file_get_contents(self::root() . '/bin/configure.php'));
	}

	public function testTheRealKeyIdentifierIsListedJustBeforeActivating(): void
	{
		$key = self::part('## 8.');
		self::assertStringContainsString('`adelpos-test-AAAAMM-1` es solo un ejemplo', $key);
		self::assertGreaterThanOrEqual(2, substr_count(self::commands($key), '--action=list'));
		// El bloque que lista las llaves es el inmediatamente anterior al de la activación.
		$activate = strpos($key, '--action=activate');
		self::assertNotFalse($activate);
		$block = strrpos(substr($key, 0, $activate), '```sh');
		$list = strrpos(substr($key, 0, $block), '--action=list');
		self::assertNotFalse($list);
		$between = substr($key, $list, $block - $list);
		self::assertSame(1, substr_count($between, '```'), $between);
		self::assertStringContainsString('`kid`', $between);
	}

	public function testTheNginxNamesAreCheckedBeforeAndAfterInstallingTheSite(): void
	{
		$site = self::part('### 10.2');
		$commands = self::commands($site);
		$install = 'sudo install -o root -g root -m 0644 /srv/adelpos-license/app/deploy/nginx.conf.example';
		self::assertBefore("sudo nginx -T 2>/dev/null | grep -n 'adelpos_'", $install, $commands);
		self::assertBefore(
			$install,
			"sudo nginx -T 2>/dev/null | grep -n '# configuration file\\|adelpos_'",
			$commands,
		);
		self::assertBefore("grep -n '# configuration file\\|adelpos_'", 'sudo systemctl reload nginx', $commands);
		self::assertStringContainsString('`# configuration file /etc/nginx/sites-enabled/adelpos-license:`', $site);
	}

	public function testTheHttpBlockServesTheAcmeChallengeFromTheCertbotFolder(): void
	{
		$renewal = self::commands(self::part('### 10.3'));
		$file = '/var/www/letsencrypt/.well-known/acme-challenge/prueba-adelpos';
		self::assertBefore(
			'sudo tee ' . $file,
			'curl -i http://licensing.sicrat.com/.well-known/acme-challenge/prueba-adelpos',
			$renewal,
		);
		self::assertBefore('curl -i http://licensing.sicrat.com/', 'sudo rm ' . $file, $renewal);
		self::assertBefore('sudo rm ' . $file, 'certbot renew --dry-run', $renewal);
		// El bloque listen 80 del ejemplo atiende la validación desde esa carpeta.
		self::assertMatchesRegularExpression(
			'#listen 80;[^}]*location \^~ /\.well-known/acme-challenge/ \{\s*root /var/www/letsencrypt;#',
			(string) file_get_contents(self::root() . '/deploy/nginx.conf.example'),
		);
	}

	public function testTheRestoreRehearsalRevokesTheApplicationGrantsBeforeDroppingTheDatabase(): void
	{
		$restore = self::commands(self::part('### 12.3'));
		$show = "SHOW GRANTS FOR 'adelpos_license_app'@'localhost';";
		$revoke = "| sed -e 's/^GRANT /REVOKE /' -e 's/ TO / FROM /' | sudo mysql";
		$check = 'grep -c adelpos_license_restore_check';
		self::assertBefore($show, $revoke, $restore);
		self::assertBefore($revoke, $check, $restore);
		self::assertBefore($check, 'DROP DATABASE adelpos_license_restore_check', $restore);
		// La sustitución de la guía, como la hace sed (la primera coincidencia de cada expresión), convierte
		// cada GRANT de grants.php en el REVOKE con los mismos permisos, la misma tabla y las mismas columnas.
		foreach (RuntimeGrants::statements('adelpos_license_restore_check', 'adelpos_license_app') as $grant) {
			self::assertSame(1, preg_match('/\AGRANT (.+?) ON (\S+) TO /', $grant, $parts), $grant);
			self::assertSame(
				"REVOKE {$parts[1]} ON {$parts[2]} FROM 'adelpos_license_app'@'localhost';",
				preg_replace(['/^GRANT /', '/ TO /'], ['REVOKE ', ' FROM '], $grant, 1),
			);
		}
	}

	public function testTheUpdateAppliesExactlyTheNewMigrations(): void
	{
		$migrations = self::part('### 14.7');
		preg_match('/^```text\n(.*?)^```$/ms', $migrations, $output);
		self::assertSame(
			"Aplicada: 010_funciones_de_la_licencia.sql\nAplicada: 011_adel_pos_cloud.sql\n" .
				"Aplicada: 012_desbloqueos_de_hora.sql\nEsquema actualizado.\n",
			$output[1] ?? '',
		);
		// Cada migración posterior a v1.0.0 (la última de esa versión es la 009) está en la lista y en la tabla.
		foreach (glob(self::root() . '/database/migrations/*.sql') ?: [] as $file) {
			$name = basename($file);
			if (strcmp($name, '010') >= 0) {
				self::assertStringContainsString('Aplicada: ' . $name . "\n", $output[1], $name);
				self::assertStringContainsString('| `' . $name . '` |', $migrations, $name);
			}
		}
		self::assertStringContainsString('exactamente estas tres migraciones nuevas', $migrations);
	}

	public function testTheUpdateNamesTheNewTablesAndTheirPermissions(): void
	{
		$update = self::part('## 14.');
		self::assertStringContainsString(
			'php8.3 bin/grants.php --database=adelpos_license --user=adelpos_license_app | sudo mysql',
			self::commands(self::part('### 14.7')),
		);
		// Las tablas que crean las migraciones nuevas: la guía las nombra, y la cuenta de la aplicación solo puede
		// leerlas y agregarles filas, como dice la guía.
		$tables = [];
		foreach (glob(self::root() . '/database/migrations/*.sql') ?: [] as $file) {
			if (strcmp(basename($file), '010') >= 0) {
				preg_match_all('/^CREATE TABLE (\w+)/m', (string) file_get_contents($file), $created);
				array_push($tables, ...$created[1]);
			}
		}
		self::assertContains('license_cloud_events', $tables);
		foreach ($tables as $table) {
			self::assertStringContainsString('`' . $table . '`', $update, 'La sección 14 debe nombrar ' . $table);
			self::assertSame('SELECT,INSERT', RuntimeGrants::PRIVILEGES[$table] ?? null, $table);
		}
		self::assertStringContainsString('con `SELECT` e `INSERT`', $update);
	}

	public function testTheUpdateBacksUpChecksTheModulesAndCanGoBack(): void
	{
		$commands = self::commands(self::part('## 14.'));
		// El procedimiento, en orden: aviso, respaldo previo, módulos, etiqueta, dependencias, migraciones,
		// permisos, llave, deploy/, recarga, verificación y, al final, la vuelta a la versión anterior.
		$steps = [
			'sudo touch /srv/adelpos-license/shared/maintenance.flag',
			'sudo systemctl stop adelpos-license-maintenance.timer',
			'sudo systemctl start adelpos-license-maintenance.service',
			'sudo ls -lt /srv/adelpos-license/backup/archives',
			'SELECT COUNT(*) FROM adelpos_license.license_features WHERE enabled=1;',
			'sudo git -C /srv/adelpos-license/app fetch --tags',
			'sudo git -C /srv/adelpos-license/app checkout --detach v1.1.1',
			'composer install --no-dev',
			'php8.3 bin/migrate.php --user=adelpos_license_migrate',
			'php8.3 bin/grants.php --database=adelpos_license --user=adelpos_license_app',
			'php8.3 bin/preflight.php --require-signer',
			'sudo git -C /srv/adelpos-license/app diff --stat v1.0.0 v1.1.1 -- deploy/',
			'sudo systemctl reload php8.3-fpm',
			'sudo rm /srv/adelpos-license/shared/maintenance.flag',
			'php8.3 bin/verify-deployment.php',
			'sudo systemctl start adelpos-license-maintenance.timer',
			'sudo git -C /srv/adelpos-license/app checkout --detach v1.0.0',
		];
		for ($step = 1; $step < count($steps); ++$step) {
			self::assertBefore($steps[$step - 1], $steps[$step], $commands);
		}
		// El respaldo previo se anota para volver a él; los módulos deben dar 0, y si no, no se actualiza.
		$backup = self::part('### 14.3');
		self::assertStringContainsString('status=0/SUCCESS', $backup);
		self::assertStringContainsString('Anota ese nombre (en esta sección, `FECHA`)', $backup);
		self::assertStringContainsString('no sigas sin este respaldo', $backup);
		$modules = self::part('### 14.4');
		self::assertStringContainsString('Debes ver: una tabla con `0`.', $modules);
		self::assertStringContainsString('Si da más de 0: no actualices.', $modules);
		self::assertStringContainsString('--detach does not take a path argument', self::part('### 14.5'));
		// La verificación nombra las dos comprobaciones nuevas, con los títulos que imprime el comando.
		$verification = self::part('### 14.9');
		$check = (string) file_get_contents(self::root() . '/src/Infrastructure/DeploymentCheck.php');
		foreach (['Versión de la licencia firmada', 'Hora del servidor en el desafío'] as $title) {
			self::assertStringContainsString($title . ':', $verification, $title);
			self::assertStringContainsString("'" . $title . "'", $check, $title);
		}
		// Sin migrar, se vuelve a la etiqueta anterior. Con la base migrada, y solo si la versión nueva no firmó
		// nada, se restaura el respaldo previo en una base nueva, con la etiqueta anterior.
		$back = self::part('### 14.11');
		self::assertStringContainsString('las migraciones no se deshacen', $back);
		self::assertStringContainsString('CREATE DATABASE adelpos_license_restaurada', $back);
		$back = self::commands($back);
		$restore = [
			"SELECT name, state FROM adelpos_license.schema_migrations WHERE name >= '010';",
			'SELECT COUNT(*) FROM adelpos_license.license_revisions WHERE issued_at >=',
			'sudo git -C /srv/adelpos-license/app checkout --detach v1.0.0',
			'--archive=/srv/adelpos-license/backup/archives/FECHA.adelposbackup',
			'--user=adelpos_license_migrate --signing-dir=/srv/adelpos-license/recovery/anterior/keys',
			'php8.3 bin/restore-empty.php',
			"REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'adelpos_license_app'@'localhost';",
			'php8.3 bin/grants.php --database=adelpos_license_restaurada --user=adelpos_license_app',
			'sudoedit /srv/adelpos-license/shared/config.php',
			'--against=/srv/adelpos-license/backup/archives/FECHA.anchor.json',
			'sudo rm -rf /srv/adelpos-license/recovery',
		];
		// La segunda vuelta a v1.0.0 es la de la restauración: se compara desde la comprobación de lo firmado.
		$restoring = substr($back, (int) strpos($back, $restore[1]));
		self::assertBefore($restore[0], $restore[1], $back);
		for ($step = 2; $step < count($restore); ++$step) {
			self::assertBefore($restore[$step - 1], $restore[$step], $restoring);
		}
	}

	public function testTheUpdateGoesStraightFromVersion100AndConfiguresTheCloudInThePanel(): void
	{
		// El VPS sigue en v1.0.0 y nunca tuvo la v1.1.0 (etapa 7, decisión 5): se actualiza en un solo paso.
		$update = self::part('## 14.');
		self::assertStringContainsString('de `v1.0.0` a `v1.1.1`, en un solo paso', $update);
		self::assertStringContainsString('nunca tuvo la `v1.1.0`', $update);
		self::assertStringNotContainsString('checkout --detach v1.1.0', self::guide());
		// Después de actualizar: los planes con ADEL POS Cloud y el precio del agregado, en el panel, con los textos
		// que muestra el panel.
		$panel = self::part('### 14.10');
		$plans = (string) file_get_contents(self::root() . '/templates/plans.php');
		$planForm = (string) file_get_contents(self::root() . '/templates/plan-form.php');
		foreach (
			[
				'Incluye ADEL POS Cloud' => $planForm,
				'Solo a licencias nuevas' => $planForm,
				'También a las existentes que siguen este plan' => $planForm,
				'Plan guardado. Licencias actualizadas:' => $planForm,
				'Agregado ADEL POS Cloud' => $plans,
				'Precio del agregado guardado. Queda en la auditoría.' => $plans,
			]
			as $text => $template
		) {
			self::assertStringContainsString($text, $panel, $text);
			self::assertStringContainsString($text, $template, $text);
		}
		self::assertStringContainsString('desde el panel y como superadministrador', $panel);
		self::assertBefore('### 14.9 ', '### 14.10 ', self::guide());
		self::assertBefore('### 14.10 ', '### 14.11 Volver a la versión anterior', self::guide());
	}

	public function testTheDeployFilesDidNotChangeSinceVersion100(): void
	{
		if (self::git(['rev-parse', '--verify', '--quiet', 'refs/tags/v1.0.0'])[0] !== 0) {
			self::markTestSkipped('Requiere la etiqueta v1.0.0 en el repositorio de git.');
		}
		// La sección 14.8 dice que de v1.0.0 a v1.1.1 no cambió ningún archivo de deploy/: se comprueba con git,
		// contra los archivos de este árbol.
		[$status, $changed] = self::git(['diff', '--name-only', 'v1.0.0', '--', 'deploy/']);
		self::assertSame(0, $status, $changed);
		self::assertSame('', trim($changed), 'Cambió deploy/ desde v1.0.0: la sección 14.8 debe decir qué reinstalar.');
		$deploy = self::part('### 14.8');
		self::assertStringContainsString(
			'sudo git -C /srv/adelpos-license/app diff --stat v1.0.0 v1.1.1 -- deploy/',
			self::commands($deploy),
		);
		self::assertStringContainsString('no cambió ningún archivo de `deploy/`', $deploy);
		self::assertStringContainsString('no hay nada que reinstalar', $deploy);
	}

	/** @return array{0: int, 1: string} Código de salida y salida de git en este repositorio. */
	private static function git(array $arguments): array
	{
		$process = proc_open(
			['git', '-C', self::root(), ...$arguments],
			[0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
			$pipes,
		);
		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		return [proc_close($process), $output];
	}

	public function testTheCommonProblemsExplainTheMysqlAndKeyMistakes(): void
	{
		$problems = self::part('## 16.');
		foreach (
			[
				'MySQL rechazó la contraseña de la cuenta configurada\. Revisa `DB_PASSWORD` en la configuración\.' .
				'.*PDOException.*adelpos_license_app.*sudoedit /srv/adelpos-license/shared/config\.php.*0600' .
				'.*sudo systemctl reload php8\.3-fpm',
				'No se pudo conectar con MySQL\. Revisa que el servicio esté activo y el DSN\.' .
				'.*sudo systemctl status mysql.*DB_DSN',
				'La llave no existe en el entorno test.*adelpos-test-AAAAMM-1.*--action=list',
			]
			as $row
		) {
			// Cada problema es una fila de la tabla: síntoma, causa y qué hacer en la misma línea.
			self::assertMatchesRegularExpression('~^\|[^\n]*' . $row . '[^\n]*\|$~m', $problems, $row);
		}
	}
}

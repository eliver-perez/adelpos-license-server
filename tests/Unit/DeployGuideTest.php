<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use AdelPos\License\Infrastructure\RuntimeGrants;
use PHPUnit\Framework\TestCase;

/**
 * La guía de despliegue (DEPLOY_UBUNTU_24_04.md; etapa 5, Fase 6) coincide con el repositorio: cada herramienta
 * y archivo que nombra existe, despliega etiquetas desde un clon, y sus rutas son las de los ejemplos de deploy/.
 * Las correcciones del primer despliegue (etapa 6, Fase 1.5) tienen una comprobación cada una.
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
		self::assertStringContainsString('checkout --detach v1.1.0', $guide);
		self::assertDoesNotMatchRegularExpression('/checkout\s+main|pull\s+origin\s+main/', $guide);
		// Cada instalación de dependencias (la primera y las de cada actualización) es sin las de desarrollo.
		preg_match_all('/composer install[^\n]*/', $guide, $installs);
		self::assertCount(3, $installs[0]);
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
		self::assertBefore('git push origin main', 'git push origin v1.1.0', $remote);
		self::assertBefore('git push origin v1.1.0', 'git ls-remote --tags origin', $remote);
		// La instalación inicial (pasos 1 a 13) es la de v1.1.0; la sección 14 la reescribe la Fase 7.
		self::assertStringNotContainsString('v1.0.0', (string) strstr(self::guide(), "\n## 14. ", true));
	}

	public function testTheCloneExplainsHowToBringAMissingTag(): void
	{
		$clone = self::part('### 3.2');
		self::assertStringContainsString('sudo git -C /srv/adelpos-license/app checkout --detach v1.1.0', $clone);
		self::assertStringContainsString('--detach does not take a path argument', $clone);
		// Si la etiqueta no está en el clon, se trae del remoto y se comprueba que llegó.
		self::assertStringContainsString(
			"sudo git -C /srv/adelpos-license/app fetch --tags\nsudo git -C /srv/adelpos-license/app tag -l v1.1.0",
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
		// Toda la guía menos la sección 14, que se reescribe en la Fase 7.
		$guide = self::guide();
		$text = strstr($guide, "\n## 14. ", true) . strstr($guide, "\n## 15. ");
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
		// configure, migrate, bootstrap-admin, generate y activate (pasos 5 a 8), y las dos del ensayo (12.3).
		self::assertSame(7, $asking);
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

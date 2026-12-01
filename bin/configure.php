<?php
declare(strict_types=1);
require __DIR__ . '/console.php';

consoleRun(function (): void {
	$options = getopt('', [
		'env:',
		'license-environment:',
		'url:',
		'dsn:',
		'user:',
		'output:',
		'signing-dir:',
		'skip-connection-test',
	]);
	if (array_diff(['env', 'license-environment', 'url', 'dsn', 'user'], array_keys($options))) {
		throw new AdelPos\License\Domain\Problem(
			'Uso: php bin/configure.php --env=production --license-environment=test ' .
				'--url=https://licensing.sicrat.com ' .
				'--dsn="mysql:host=127.0.0.1;dbname=adelpos_license;charset=utf8mb4" --user=adelpos_license_app' .
				PHP_EOL .
				'--env es la seguridad de la aplicación (production o development). --license-environment es el ' .
				'entorno de firma de las licencias (test o production) y se indica siempre: licensing.sicrat.com ' .
				'usa test.' .
				PHP_EOL .
				'Pide dos veces la contraseña de la cuenta de la aplicación (--user) y prueba la conexión con MySQL ' .
				'antes de escribir el archivo. --skip-connection-test omite esa prueba: es solo para las pruebas ' .
				'automatizadas, nunca para una instalación.',
		);
	}
	if (!in_array($options['env'], ['production', 'development'], true)) {
		throw new AdelPos\License\Domain\Problem('--env debe ser production o development.');
	}
	if (!in_array($options['license-environment'], AdelPos\License\Config::LICENSE_ENVIRONMENTS, true)) {
		throw new AdelPos\License\Domain\Problem('--license-environment debe ser test o production.');
	}
	$path = $options['output'] ?? dirname(__DIR__) . '/config/local.php';
	AdelPos\License\Infrastructure\Backup::outsidePublic($path);
	if (file_exists($path) || is_link($path)) {
		throw new AdelPos\License\Domain\Problem('La configuración ya existe; no se reemplazaron sus claves.');
	}
	$values = [
		'APP_ENV' => $options['env'],
		'LICENSE_ENVIRONMENT' => $options['license-environment'],
		'APP_URL' => $options['url'],
		'DB_DSN' => $options['dsn'],
		'DB_USER' => $options['user'],
		'DB_PASSWORD' => applicationPassword($options['user']),
		'ADMIN_NETWORKS' => '',
	];
	foreach (['MFA_KEY', 'CREDENTIAL_KEY', 'AUDIT_KEY', 'SESSION_KEY', 'OPERATION_KEY'] as $key) {
		$values[$key] = base64_encode(random_bytes(32));
	}
	if (isset($options['signing-dir'])) {
		AdelPos\License\Infrastructure\Backup::outsidePublic($options['signing-dir']);
		$values['SIGNING_KEY_DIR'] = $options['signing-dir'];
	}
	(new AdelPos\License\Config($values, false))->validate();
	// Antes de escribir nada se comprueba que la cuenta de la aplicación entra a MySQL con esa contraseña.
	if (!isset($options['skip-connection-test'])) {
		testApplicationConnection($values['DB_DSN'], $values['DB_USER'], $values['DB_PASSWORD']);
	}
	$oldMask = umask(0077);
	try {
		$file = fopen($path, 'x');
		if (!$file) {
			throw new RuntimeException('Could not create configuration.');
		}
		$contents = "<?php\ndeclare(strict_types=1);\nreturn " . var_export($values, true) . ";\n";
		if (fwrite($file, $contents) !== strlen($contents)) {
			throw new RuntimeException('Incomplete configuration write.');
		}
		fclose($file);
	} finally {
		umask($oldMask);
	}
	fwrite(
		STDOUT,
		'Configuración y claves independientes creadas. Entorno de licencias: ' .
			$values['LICENSE_ENVIRONMENT'] .
			'. Protege y respalda el archivo: ' .
			$path .
			"\n",
	);
});

/**
 * Contraseña de la cuenta de la aplicación, escrita dos veces sin mostrarla. Si no coinciden, no se escribe
 * nada: una contraseña mal escrita dejaría el servidor sin poder entrar a MySQL.
 */
function applicationPassword(string $user): string
{
	$password = hiddenInput('Contraseña de la cuenta de la aplicación (' . $user . '): ');
	$repeated = hiddenInput('Escríbela otra vez: ');
	if ($password === '') {
		throw new AdelPos\License\Domain\Problem('La contraseña de la cuenta de la aplicación está vacía.');
	}
	if (!hash_equals($password, $repeated)) {
		throw new AdelPos\License\Domain\Problem('Las dos contraseñas no coinciden. No se escribió la configuración.');
	}
	return $password;
}

/**
 * Entra a MySQL con el DSN, la cuenta y la contraseña de la configuración. Si no puede, no se escribe nada y el
 * mensaje no muestra el DSN, la cuenta, la contraseña ni el mensaje original de MySQL.
 *
 * Se conecta sin elegir la base: en una instalación nueva la cuenta todavía no tiene permisos sobre ella (los
 * recibe después, con bin/grants.php), y MySQL respondería 1044 aunque la contraseña sea correcta.
 */
function testApplicationConnection(string $dsn, string $user, string $password): void
{
	try {
		new PDO(dsnWithoutDatabase($dsn), $user, $password, [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_TIMEOUT => 10,
		]);
	} catch (PDOException $error) {
		if (AdelPos\License\Infrastructure\Database::errorCode($error) === 2002) {
			throw new AdelPos\License\Domain\Problem(
				'No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.',
			);
		}
		throw new AdelPos\License\Domain\Problem(
			'No se pudo entrar a MySQL con la cuenta de la aplicación. Revisa la contraseña.',
		);
	}
}

/** El mismo DSN de MySQL sin el parámetro dbname. */
function dsnWithoutDatabase(string $dsn): string
{
	if (!str_starts_with($dsn, 'mysql:')) {
		return $dsn;
	}
	$parameters = [];
	foreach (explode(';', substr($dsn, strlen('mysql:'))) as $parameter) {
		if ($parameter !== '' && !str_starts_with(strtolower(trim($parameter)), 'dbname=')) {
			$parameters[] = $parameter;
		}
	}
	return 'mysql:' . implode(';', $parameters);
}

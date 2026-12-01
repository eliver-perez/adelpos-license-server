<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit();
}
require dirname(__DIR__) . '/vendor/autoload.php';
date_default_timezone_set('UTC');

function hiddenInput(string $label): string
{
	if (!function_exists('stream_isatty') || !stream_isatty(STDIN)) {
		throw new RuntimeException('Se requiere una terminal interactiva para introducir contraseñas sin mostrarlas.');
	}
	$terminalState = trim((string) shell_exec('stty -g'));
	if ($terminalState === '') {
		throw new RuntimeException('No se pudo proteger la entrada de la terminal.');
	}
	system('stty -echo');
	try {
		fwrite(STDOUT, $label);
		$value = rtrim((string) fgets(STDIN), "\r\n");
	} finally {
		system('stty ' . escapeshellarg($terminalState));
		fwrite(STDOUT, PHP_EOL);
	}
	return $value;
}

function consoleRun(callable $operation): void
{
	try {
		$operation();
	} catch (AdelPos\License\Domain\Problem $error) {
		fwrite(STDERR, $error->getMessage() . PHP_EOL);
		exit(1);
	} catch (Throwable $error) {
		// Nunca se imprimen el DSN, la cuenta, la contraseña, los parámetros ni el mensaje original.
		fwrite(STDERR, consoleFailure($error) . PHP_EOL);
		exit(1);
	}
}

/**
 * Mensaje de una falla inesperada de un comando. Dos fallas de MySQL tienen su propio mensaje, porque su causa
 * es conocida: la contraseña rechazada (1045) y la conexión imposible (2002). Las demás dicen solo su clase.
 */
function consoleFailure(Throwable $error): string
{
	for ($cause = $error; $cause !== null; $cause = $cause->getPrevious()) {
		if (!($cause instanceof PDOException)) {
			continue;
		}
		$code = AdelPos\License\Infrastructure\Database::errorCode($cause);
		if ($code === 1045 && getenv('DB_PASSWORD') !== false) {
			// La contraseña no salió de la configuración: se escribió para la cuenta de --user.
			return 'MySQL rechazó la contraseña que escribiste para la cuenta de --user. Vuelve a ejecutar el comando.';
		}
		if ($code === 1045) {
			return 'MySQL rechazó la contraseña de la cuenta configurada. Revisa DB_PASSWORD en la configuración.';
		}
		if ($code === 2002) {
			return 'No se pudo conectar con MySQL. Revisa que el servicio esté activo y el DSN.';
		}
	}
	return 'No se pudo completar el comando (' .
		get_class($error) .
		'). Revisa configuración, permisos y estado de las migraciones.';
}

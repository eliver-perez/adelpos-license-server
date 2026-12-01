<?php
declare(strict_types=1);
namespace AdelPos\License\Tests;

use AdelPos\License\{App, Config};
use AdelPos\License\Infrastructure\{Database, Migrator};

final class MySqlFixture
{
	public readonly string $database;
	public readonly string $username;
	public readonly array $values;
	public readonly Database $owner;
	public readonly App $app;
	private \PDO $server;

	public function __construct(?FrozenClock $clock = null)
	{
		$dsn = getenv('TEST_MYSQL_DSN');
		if (!$dsn || !str_starts_with($dsn, 'mysql:')) {
			throw new \RuntimeException('TEST_MYSQL_DSN must explicitly identify an isolated MySQL 8 test server.');
		}
		$this->server = new \PDO($dsn, getenv('TEST_MYSQL_USER') ?: 'root', getenv('TEST_MYSQL_PASSWORD') ?: '', [
			\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
		]);
		$suffix = bin2hex(random_bytes(5));
		$this->database = 'adelpos_license_test_' . $suffix;
		$this->username = 'adelpos_license_test_' . $suffix;
		$password = bin2hex(random_bytes(24));
		$this->server->exec(
			'CREATE DATABASE `' . $this->database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
		);
		$databaseDsn = preg_replace('/;?dbname=[^;]*/', '', $dsn) . ';dbname=' . $this->database;
		$this->owner = new Database(
			new \PDO($databaseDsn, getenv('TEST_MYSQL_USER') ?: 'root', getenv('TEST_MYSQL_PASSWORD') ?: ''),
		);
		(new Migrator($this->owner, dirname(__DIR__) . '/database/migrations'))->migrate();
		self::syntheticCatalog($this->owner);
		$this->server->exec(
			"CREATE USER '" . $this->username . "'@'localhost' IDENTIFIED BY " . $this->server->quote($password),
		);
		$command = [
			PHP_BINARY,
			dirname(__DIR__) . '/bin/grants.php',
			'--database=' . $this->database,
			'--user=' . $this->username,
		];
		$process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
		$grants = stream_get_contents($pipes[1]);
		$error = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		if (proc_close($process) !== 0) {
			throw new \RuntimeException('Grant generation failed: ' . $error);
		}
		foreach (explode(';', $grants) as $sql) {
			if (trim($sql) !== '') {
				$this->server->exec($sql);
			}
		}
		$values = [
			'APP_ENV' => 'testing',
			'LICENSE_ENVIRONMENT' => 'test',
			'APP_URL' => 'http://127.0.0.1:8088',
			'DB_DSN' => $databaseDsn,
			'DB_USER' => $this->username,
			'DB_PASSWORD' => $password,
			'SIGNING_KEY_DIR' => sys_get_temp_dir() . '/' . $this->database . '-keys',
		];
		foreach (['MFA_KEY', 'CREDENTIAL_KEY', 'AUDIT_KEY', 'SESSION_KEY', 'OPERATION_KEY'] as $name) {
			$values[$name] = base64_encode(random_bytes(32));
		}
		$this->values = $values;
		$config = new Config($values, false);
		$this->app = new App($config, Database::connect($config), $clock);
	}

	/**
	 * El contrato fija el producto «adel_pos», que el esquema inicial crea sin módulos. Las pruebas
	 * le agregan cinco módulos sintéticos y una dependencia (prueba_e requiere prueba_a).
	 */
	public const PRODUCT = 'adel_pos';
	public const MODULES = [
		'prueba_a' => 'Módulo de prueba A',
		'prueba_b' => 'Módulo de prueba B',
		'prueba_c' => 'Módulo de prueba C',
		'prueba_d' => 'Módulo de prueba D',
		'prueba_e' => 'Módulo de prueba E',
	];

	/**
	 * Valid commercial terms of the contract model for a license type; each test overrides what it exercises.
	 * The issue payment is 0 MXN: the initial catalog has no prices, so nothing is suggested.
	 */
	public static function terms(string $type = 'perpetual', string $plan = 'elemental'): array
	{
		return ['license_type' => $type, 'plan_id' => $plan, 'amount' => '0'] +
			[
				'perpetual' => ['updates_months' => '6'],
				'subscription' => ['billing_period' => 'monthly'],
				'trial' => ['trial_duration' => '15d'],
			][$type];
	}

	public static function syntheticCatalog(Database $db): void
	{
		foreach (self::MODULES as $key => $name) {
			$db->execute('INSERT INTO product_capabilities(product_id,capability_key,display_name) VALUES (?,?,?)', [
				self::PRODUCT,
				$key,
				$name,
			]);
		}
		$db->execute('INSERT INTO capability_dependencies(product_id,capability_key,required_key) VALUES (?,?,?)', [
			self::PRODUCT,
			'prueba_e',
			'prueba_a',
		]);
	}

	public function destroy(): void
	{
		// Only random databases/users created by this fixture can be removed.
		if (!preg_match('/\Aadelpos_license_test_[a-f0-9]{10}\z/', $this->database)) {
			throw new \LogicException('Unsafe fixture identifier.');
		}
		$this->server->exec('DROP DATABASE `' . $this->database . '`');
		$this->server->exec("DROP USER '" . $this->username . "'@'localhost'");
		// The fixture folder, plus the folders of other license environments: «<folder>-<environment>».
		foreach (
			[$this->values['SIGNING_KEY_DIR'], ...glob($this->values['SIGNING_KEY_DIR'] . '-*', GLOB_ONLYDIR) ?: []]
			as $directory
		) {
			foreach (glob($directory . '/*.json') ?: [] as $file) {
				unlink($file);
			}
			if (is_dir($directory)) {
				rmdir($directory);
			}
		}
	}

	/** The same database seen with another configuration, for example another license environment. */
	public function appWith(array $overrides, ?FrozenClock $clock = null): App
	{
		return new App(new Config(array_replace($this->values, $overrides), false), $this->owner, $clock);
	}

	/**
	 * Un cambio de derechos firmado, para las pruebas que lo necesitan: pone o quita ADEL POS Cloud a la licencia
	 * (por su plan en una suscripción o una prueba, como agregado en una perpetua) y firma una revisión para su
	 * activación vigente, con el bloqueo y la versión de cualquier operación comercial. Hasta la etapa 5 este papel
	 * lo cumplían los módulos del catálogo, que desde el contrato V1.1 ya no se firman.
	 *
	 * @return int revisiones firmadas
	 */
	public function toggleCloud(App $app, string $licenseId): int
	{
		return $app->db->transaction(function () use ($app, $licenseId): int {
			$bytes = \AdelPos\License\Domain\Uuid::bytes($licenseId);
			$app->db->one('SELECT product_id FROM products WHERE product_id=? FOR SHARE', [self::PRODUCT]);
			$license = $app->db->one('SELECT * FROM licenses WHERE license_id=? FOR UPDATE', [$bytes]);
			if ($license['period_starts_at'] === null) {
				throw new \LogicException('Only an activated license can have ADEL POS Cloud.');
			}
			if ($license['cloud_source'] !== null) {
				$app->db->execute(
					'UPDATE licenses
						SET cloud_source=NULL,cloud_until=NULL,cloud_grace_days=NULL,cloud_anchor_day=NULL,
							cloud_anchor_local_time=NULL,row_version=row_version+1
						WHERE license_id=?',
					[$bytes],
				);
			} elseif ($license['license_type'] === 'perpetual') {
				$app->db->execute(
					"UPDATE licenses
						SET cloud_source='addon',cloud_until=?,cloud_grace_days=5,cloud_anchor_day=?,
							cloud_anchor_local_time=?,row_version=row_version+1
						WHERE license_id=?",
					[
						$app->clock->now()->modify('+1 month')->format('Y-m-d H:i:s.u'),
						(int) $app->clock->now()->format('j'),
						$app->clock->now()->format('H:i:s.u'),
						$bytes,
					],
				);
			} else {
				$app->db->execute(
					"UPDATE licenses
						SET cloud_source='plan',cloud_until=expires_at,cloud_grace_days=grace_days,
							row_version=row_version+1
						WHERE license_id=?",
					[$bytes],
				);
			}
			return $app->publisher->commercialChange($bytes, false);
		});
	}

	public function signingKeys(?FrozenClock $clock = null): \AdelPos\License\Infrastructure\SigningKeys
	{
		return (new App(new Config($this->values, false), $this->owner, $clock))->signingKeys;
	}
}

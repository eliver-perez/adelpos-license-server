<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Integration;

use AdelPos\License\Application\{Actor, TimeUnlocks};
use AdelPos\License\Domain\{Problem, Protocol, Uuid};
use AdelPos\License\Tests\{ContractSchemas, NativeStackFixture, TransferScenario};
use PHPUnit\Framework\TestCase;

/**
 * Desbloqueo de hora (contrato V1.1, §3 y §9.3; etapa 6, Fase 4): solo para la activación vigente, por los roles
 * que aprueban solicitudes sin internet, con motivo y nueva autenticación; el contenido exacto firmado con la llave
 * activa y «typ» «adelpos-unlock+jws»; el registro y la auditoría sin el archivo; y la licencia sin ningún cambio.
 * El verificador de referencia en Go acepta el archivo que genera el servidor y no lo confunde con una licencia.
 */
final class TimeUnlockTest extends TestCase
{
	use TransferScenario;

	private const PASSWORD = 'Fixture-Password-Only-2026!';
	private const MFA = 'JBSWY3DPEHPK3PXP';

	/** Sin red y sin dependencias externas: solo la biblioteca estándar de Go. */
	private const GO_ENVIRONMENT = [
		'GOFLAGS' => '-mod=mod',
		'GOPROXY' => 'off',
		'GOSUMDB' => 'off',
		'GOTOOLCHAIN' => 'local',
	];

	private ?string $directory = null;

	protected function tearDown(): void
	{
		if ($this->directory !== null) {
			NativeStackFixture::remove($this->directory);
		}
		if (isset($this->fixture)) {
			$this->fixture->destroy();
		}
	}

	/** Código de autenticación en el instante del reloj. */
	private function code(): string
	{
		return \OTPHP\TOTP::createFromSecret(self::MFA, $this->clock)->at($this->clock->now()->getTimestamp());
	}

	private function enableMfa(string $adminId): void
	{
		$this->fixture->owner->execute('UPDATE admin_users SET mfa_secret_encrypted=? WHERE id=?', [
			$this->app->crypto->encrypt(self::MFA, 'mfa:' . $adminId),
			Uuid::bytes($adminId),
		]);
	}

	/** Una cuenta del panel con ese rol y la verificación en dos pasos configurada. */
	private function account(string $role): Actor
	{
		$this->enableMfa($this->actor->id);
		$created = $this->app->admins->create($this->actor, Uuid::create(), [
			'login' => $role . '@example.test',
			'name' => 'Cuenta ' . $role,
			'role' => $role,
			'new_password' => self::PASSWORD,
		]);
		$this->enableMfa($created['id']);
		return new Actor($created['id'], $role);
	}

	/**
	 * Genera un desbloqueo con un código nuevo: el reloj avanza un paso de 30 segundos. Sin activación indicada, la
	 * activación vigente de la licencia, como la que muestra la página de confirmación.
	 */
	private function generate(Actor $actor, string $licenseId, array $input = [], ?string $operation = null): array
	{
		$this->clock->instant = $this->clock->instant->modify('+30 seconds');
		$input += [
			'activation_id' => $this->app->read->license($licenseId)['active']['id_text'] ?? Uuid::create(),
			'reason' => 'La computadora tuvo la fecha adelantada',
		];
		return $this->app->unlocks->generate(
			$actor,
			$operation ?? Uuid::create(),
			$licenseId,
			$input,
			$input['password'] ?? self::PASSWORD,
			$input['code'] ?? $this->code(),
		);
	}

	/** El problema con el que se rechaza la generación, o null si se generó. */
	private function rejection(Actor $actor, string $licenseId, array $input = []): ?Problem
	{
		try {
			$this->generate($actor, $licenseId, $input);
			return null;
		} catch (Problem $problem) {
			return $problem;
		}
	}

	/** Una licencia activada en una computadora nueva. */
	private function activated(string $type = 'subscription'): array
	{
		$license = $this->issue($type);
		$computer = $this->computer();
		$response = $this->call('activate', $computer, $license['secret']);
		return [
			'license' => $license,
			'computer' => $computer,
			'activation' => self::content($response)['activation_id'],
			'jws' => json_decode($response->body, true, 512, JSON_THROW_ON_ERROR)['license_jws'],
		];
	}

	/** Todo lo que el desbloqueo no debe cambiar: la licencia, sus activaciones y sus revisiones. */
	private function untouched(string $licenseId): array
	{
		$bytes = Uuid::bytes($licenseId);
		return [
			$this->fixture->owner->one('SELECT * FROM licenses WHERE license_id=?', [$bytes]),
			$this->fixture->owner->all('SELECT * FROM activations WHERE license_id=? ORDER BY activation_id', [$bytes]),
			$this->fixture->owner->all('SELECT * FROM license_revisions WHERE license_id=? ORDER BY license_revision', [
				$bytes,
			]),
			$this->fixture->owner->all('SELECT * FROM license_changes WHERE license_id=? ORDER BY version', [$bytes]),
			$this->fixture->owner->all('SELECT * FROM license_payments WHERE license_id=? ORDER BY created_at', [
				$bytes,
			]),
		];
	}

	/** @return array{0: array, 1: array, 2: string} encabezado, contenido y contenido JSON tal como se firmó */
	private static function open(string $jws): array
	{
		self::assertMatchesRegularExpression('/\A[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]{86}\z/', $jws);
		[$header, $content] = explode('.', $jws);
		$json = sodium_base642bin($content, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
		return [
			json_decode(sodium_base642bin($header, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING), true),
			json_decode($json, true, 512, JSON_THROW_ON_ERROR),
			$json,
		];
	}

	public function testTheUnlockCarriesTheExactContentOfTheActiveComputerAndChangesNothingOfTheLicense(): void
	{
		$this->enableMfa($this->actor->id);
		$scenario = $this->activated();
		$licenseId = $scenario['license']['id'];
		// Una zona distinta de la del panel, para el nombre del archivo.
		$this->fixture->owner->execute("UPDATE customers SET time_zone='America/Tijuana'");
		$this->clock->instant = new \DateTimeImmutable('2026-11-30T18:00:00.654321Z');
		$before = $this->untouched($licenseId);
		$audit = (int) $this->fixture->owner->execute('SELECT MAX(sequence) FROM audit_events')->fetchColumn();
		$operation = Uuid::create();
		$result = $this->generate($this->actor, $licenseId, [], $operation);
		$issuedAt = '2026-11-30T18:00:30.654321Z';

		// Encabezado exacto, con la llave activa del entorno y el «typ» del desbloqueo.
		$jws = $result[TimeUnlocks::FILE];
		[$header, $content, $json] = self::open($jws);
		self::assertSame(
			'{"alg":"EdDSA","kid":"transfer-test-key","typ":"adelpos-unlock+jws"}',
			sodium_base642bin(explode('.', $jws)[0], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
		);
		self::assertSame('adelpos-unlock+jws', $header['typ']);
		// Contenido exacto de §9.3, en su orden, byte por byte.
		$expected = [
			'schema_version' => '1.1',
			'product_id' => 'adel_pos',
			'environment' => 'test',
			'unlock_id' => $result['unlock_id'],
			'license_id' => $licenseId,
			'activation_id' => $scenario['activation'],
			'server_id' => $scenario['computer']['id'],
			'installation_public_key' => $scenario['computer']['public'],
			'issued_at' => $issuedAt,
			'expires_at' => '2026-12-01T18:00:30.654321Z',
		];
		self::assertSame($expected, $content);
		self::assertSame(Protocol::json($expected), $json);
		self::assertMatchesRegularExpression(
			'/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/',
			$content['unlock_id'],
		);
		self::assertNull(ContractSchemas::unlockErrors($json));
		// 24 horas exactas, con los mismos microsegundos.
		$issued = new \DateTimeImmutable($content['issued_at']);
		$expires = new \DateTimeImmutable($content['expires_at']);
		self::assertSame(86400, $expires->getTimestamp() - $issued->getTimestamp());
		self::assertSame($issued->format('u'), $expires->format('u'));
		// La firma es de la llave activa, sobre «encabezado.contenido».
		$public = $this->fixture->owner
			->execute("SELECT public_key FROM signing_keys WHERE kid='transfer-test-key'")
			->fetchColumn();
		[$protectedSegment, $contentSegment, $signatureSegment] = explode('.', $jws);
		self::assertTrue(
			sodium_crypto_sign_verify_detached(
				sodium_base642bin($signatureSegment, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
				$protectedSegment . '.' . $contentSegment,
				$public,
			),
		);
		// El nombre del archivo: los primeros 8 de server_id y la hora de la firma en la zona del cliente.
		self::assertSame(
			'adelpos-desbloqueo-' . substr($scenario['computer']['id'], 0, 8) . '-20261130-1000.unlock',
			$result['filename'],
		);
		self::assertFalse($result['replayed']);

		// No cambia nada de la licencia: ni su versión, ni su contador de revisiones, ni sus fechas, ni sus
		// activaciones, revisiones, cambios o pagos.
		self::assertSame($before, $this->untouched($licenseId));

		// El registro: quién, cuándo, para qué activación, con qué llave, su vigencia y su motivo. Sin el archivo.
		self::assertSame(
			[
				'unlock_id' => $result['unlock_id'],
				'license_id' => $licenseId,
				'activation_id' => $scenario['activation'],
				'operation_id' => $operation,
				'kid' => 'transfer-test-key',
				'environment' => 'test',
				'issued_at' => '2026-11-30 18:00:30.654321',
				'expires_at' => '2026-12-01 18:00:30.654321',
				'reason' => 'La computadora tuvo la fecha adelantada',
				'admin_id' => $this->actor->id,
			],
			$this->fixture->owner->one(
				'SELECT BIN_TO_UUID(unlock_id) AS unlock_id,BIN_TO_UUID(license_id) AS license_id,
						BIN_TO_UUID(activation_id) AS activation_id,BIN_TO_UUID(operation_id) AS operation_id,kid,
						environment,issued_at,expires_at,reason,BIN_TO_UUID(admin_id) AS admin_id
					FROM license_unlocks',
			),
		);

		// La auditoría: quién, cuándo, para qué activación y por qué. Nunca el archivo ni su firma.
		$events = $this->fixture->owner->all(
			'SELECT operation,target_type,target_id,BIN_TO_UUID(actor_id) AS actor,payload_json
				FROM audit_events
				WHERE sequence>?
				ORDER BY sequence',
			[$audit],
		);
		self::assertSame(['session.reauthenticated', 'license.unlock_generated'], array_column($events, 'operation'));
		$event = $events[1];
		self::assertSame(
			['license', $licenseId, $this->actor->id],
			[$event['target_type'], $event['target_id'], $event['actor']],
		);
		$payload = json_decode($event['payload_json'], true);
		self::assertSame('2026-11-30 18:00:30.654321', $payload['occurred_at']);
		self::assertSame('La computadora tuvo la fecha adelantada', $payload['reason']);
		self::assertSame(
			[
				'unlock_id' => $result['unlock_id'],
				'activation_id' => $scenario['activation'],
				'server_id' => $scenario['computer']['id'],
				'kid' => 'transfer-test-key',
				'issued_at' => $issuedAt,
				'expires_at' => '2026-12-01T18:00:30.654321Z',
			],
			$payload['metadata'],
		);
		// Ni el archivo ni su firma quedan en la base: tampoco como resultado de la operación del panel.
		$database = (string) $this->fixture->owner
			->execute('SELECT GROUP_CONCAT(payload_json) FROM audit_events')
			->fetchColumn();
		$results = (string) $this->fixture->owner
			->execute('SELECT GROUP_CONCAT(result_json) FROM admin_operations')
			->fetchColumn();
		foreach ([$jws, $contentSegment, $signatureSegment] as $secret) {
			self::assertStringNotContainsString($secret, $database);
			self::assertStringNotContainsString($secret, $results);
		}
		self::assertStringContainsString($result['unlock_id'], $results);
	}

	public function testEveryGenerationIsANewUnlockAndTheSameFormNeverSignsTwice(): void
	{
		$this->enableMfa($this->actor->id);
		$licenseId = $this->activated()['license']['id'];
		$operation = Uuid::create();
		$first = $this->generate($this->actor, $licenseId, [], $operation);
		$second = $this->generate($this->actor, $licenseId);
		self::assertNotSame($first['unlock_id'], $second['unlock_id']);
		self::assertSame($first['unlock_id'], self::open($first[TimeUnlocks::FILE])[1]['unlock_id']);
		self::assertSame($second['unlock_id'], self::open($second[TimeUnlocks::FILE])[1]['unlock_id']);
		self::assertSame(2, $this->rows('license_unlocks'));
		// El mismo formulario otra vez (con otro código) no firma otro: el archivo no se guarda y no se entrega.
		$replay = $this->generate($this->actor, $licenseId, [], $operation);
		self::assertTrue($replay['replayed']);
		self::assertSame($first['unlock_id'], $replay['unlock_id']);
		self::assertArrayNotHasKey(TimeUnlocks::FILE, $replay);
		self::assertSame(2, $this->rows('license_unlocks'));
		// Los listados del detalle: el más reciente primero, con quién lo generó y su vigencia.
		$section = $this->app->read->license($licenseId, 1, 'unlocks')['unlocks'];
		self::assertSame([$second['unlock_id'], $first['unlock_id']], array_column($section, 'id_text'));
		self::assertSame('Admin', $section[0]['actor_name']);
		self::assertSame('La computadora tuvo la fecha adelantada', $section[0]['reason']);
	}

	public function testOnlyTheRolesThatApproveOfflineRequestsCanGenerateAnUnlock(): void
	{
		$operator = $this->account('operator');
		$viewer = $this->account('viewer');
		$licenseId = $this->activated()['license']['id'];
		self::assertNull($this->rejection($this->actor, $licenseId));
		self::assertNull($this->rejection($operator, $licenseId));
		self::assertSame(403, $this->rejection($viewer, $licenseId)?->status);
		// El rol se revisa antes que la identidad: a la cuenta de consulta no se le pide confirmar nada.
		self::assertSame(403, $this->rejection($viewer, $licenseId, ['password' => 'Otra-Contraseña-2026!'])?->status);
		// Una cuenta que dice ser operadora pero es de consulta en la base tampoco.
		self::assertSame(403, $this->rejection(new Actor($viewer->id, 'operator'), $licenseId)?->status);
		self::assertSame(2, $this->rows('license_unlocks'));
		self::assertSame(
			[$operator->id, $this->actor->id],
			array_column(
				$this->fixture->owner->all(
					'SELECT BIN_TO_UUID(admin_id) AS admin FROM license_unlocks ORDER BY issued_at DESC',
				),
				'admin',
			),
		);
	}

	public function testOnlyALicenseWithAnActiveComputerGetsAnUnlockWhateverItsTypeOrTemporalState(): void
	{
		$this->enableMfa($this->actor->id);
		// Sin activar: no hay computadora.
		$pending = $this->issue('subscription')['id'];
		self::assertSame(409, $this->rejection($this->actor, $pending)?->status);
		// Revocada.
		$revoked = $this->activated()['license']['id'];
		$this->app->licenses->change($this->actor, Uuid::create(), $revoked, 'revoke', [
			'version' => $this->app->read->license($revoked)['row_version'],
			'reason' => 'Revocación de prueba',
		]);
		$problem = $this->rejection($this->actor, $revoked);
		self::assertSame(
			[409, 'La licencia está revocada: no se puede generar un desbloqueo de hora.'],
			[$problem?->status, $problem?->getMessage()],
		);
		// Liberada por la propia computadora.
		$released = $this->activated();
		self::content($this->call('deactivate', $released['computer'], null, $released['activation']));
		$problem = $this->rejection($this->actor, $released['license']['id'], [
			'activation_id' => $released['activation'],
		]);
		self::assertSame(409, $problem?->status);
		self::assertStringContainsString('no tiene una computadora activa', $problem->getMessage());
		// Retirada de su computadora por el propietario («recuperar plaza»).
		$recovered = $this->activated();
		$this->clock->instant = $this->clock->instant->modify('+30 seconds');
		$this->app->offline->release($this->actor, Uuid::create(), $recovered['license']['id'], [
			'activation_id' => $recovered['activation'],
			'version' => $this->app->read->license($recovered['license']['id'])['row_version'],
			'reason' => 'Equipo averiado',
			'accept_offline_limit' => '1',
		]);
		$problem = $this->rejection($this->actor, $recovered['license']['id'], [
			'activation_id' => $recovered['activation'],
		]);
		self::assertSame(409, $problem?->status);
		// Transferida a otra computadora: la activación anterior ya no recibe desbloqueos, la nueva sí.
		$moved = $this->activated('perpetual');
		$target = $this->computer();
		$transfer = self::content($this->call('transfer', $target, $moved['license']['secret']));
		$problem = $this->rejection($this->actor, $moved['license']['id'], ['activation_id' => $moved['activation']]);
		self::assertSame(409, $problem?->status);
		self::assertStringContainsString('La computadora activa de la licencia cambió', $problem->getMessage());
		$unlock = $this->generate($this->actor, $moved['license']['id'], [
			'activation_id' => $transfer['activation_id'],
		]);
		self::assertSame(
			[$transfer['activation_id'], $target['id']],
			[
				self::open($unlock[TimeUnlocks::FILE])[1]['activation_id'],
				self::open($unlock[TimeUnlocks::FILE])[1]['server_id'],
			],
		);
		self::assertSame(1, $this->rows('license_unlocks'));
		// Cualquier tipo y estado temporal, incluso una prueba vencida hace meses.
		$trial = $this->activated('trial');
		$this->clock->instant = $this->clock->instant->modify('+6 months');
		$expired = $this->app->read->license($trial['license']['id']);
		self::assertLessThan($this->clock->sql(), $expired['expires_at']);
		self::assertNull($this->rejection($this->actor, $trial['license']['id']));
		self::assertSame(2, $this->rows('license_unlocks'));
	}

	public function testTheReasonAndTheNewAuthenticationAreRequired(): void
	{
		$this->enableMfa($this->actor->id);
		$licenseId = $this->activated()['license']['id'];
		$cases = [
			'sin motivo' => [['reason' => '   '], 422],
			'sin computadora' => [['activation_id' => ''], 422],
			'computadora mal escrita' => [['activation_id' => 'no-es-un-uuid'], 400],
			'contraseña equivocada' => [['password' => 'Otra-Contraseña-2026!'], 401],
			'sin código' => [['code' => ''], 401],
			'código equivocado' => [['code' => '000000'], 401],
		];
		foreach ($cases as $name => [$input, $status]) {
			self::assertSame($status, $this->rejection($this->actor, $licenseId, $input)?->status, $name);
		}
		self::assertSame(0, $this->rows('license_unlocks'));
		// Un código ya usado tampoco sirve: el reloj no avanza entre las dos confirmaciones.
		$this->clock->instant = $this->clock->instant->modify('+30 seconds');
		$code = $this->code();
		$input = ['activation_id' => $this->app->read->license($licenseId)['active']['id_text'], 'reason' => 'Hora'];
		$this->app->unlocks->generate($this->actor, Uuid::create(), $licenseId, $input, self::PASSWORD, $code);
		try {
			$this->app->unlocks->generate($this->actor, Uuid::create(), $licenseId, $input, self::PASSWORD, $code);
			self::fail('Se aceptó un código ya usado.');
		} catch (Problem $problem) {
			self::assertSame(401, $problem->status);
		}
		self::assertSame(1, $this->rows('license_unlocks'));
	}

	public function testTheRegisterIsInsertOnlyAndKeepsItsRules(): void
	{
		$this->enableMfa($this->actor->id);
		$scenario = $this->activated();
		$this->generate($this->actor, $scenario['license']['id']);
		$denied = function (string $sql): int {
			try {
				$this->fixture->app->db->execute($sql);
				return 0;
			} catch (\PDOException $error) {
				return (int) $error->errorInfo[1];
			}
		};
		// La cuenta de la aplicación solo lee e inserta: no cambia ni borra ningún desbloqueo.
		self::assertSame(0, $denied('SELECT COUNT(*) FROM license_unlocks'));
		self::assertSame(1142, $denied("UPDATE license_unlocks SET reason='otro' WHERE 1=0"));
		self::assertSame(1142, $denied('DELETE FROM license_unlocks WHERE 1=0'));
		// Restricciones de la tabla, con la cuenta dueña: la vigencia exacta, el motivo y el entorno.
		$row = $this->fixture->owner->one('SELECT * FROM license_unlocks');
		$insert = function (array $changes) use ($row): int {
			$values = array_replace($row, ['unlock_id' => Uuid::bytes(Uuid::create())], $changes);
			$owner = $this->fixture->owner;
			$owner->pdo->beginTransaction();
			try {
				$owner->execute(
					'INSERT INTO license_unlocks(' .
						implode(',', array_keys($values)) .
						') VALUES (' .
						implode(',', array_fill(0, count($values), '?')) .
						')',
					array_values($values),
				);
				return 0;
			} catch (\PDOException $error) {
				return (int) $error->errorInfo[1];
			} finally {
				$owner->pdo->rollBack();
			}
		};
		$operation = Uuid::bytes(Uuid::create());
		$this->fixture->owner->execute(
			"INSERT INTO admin_operations(operation_id,admin_id,action,input_digest,created_at)
				VALUES (?,?,'license.unlock_generated',?,NOW(6))",
			[$operation, Uuid::bytes($this->actor->id), str_repeat('0', 64)],
		);
		self::assertSame(0, $insert(['operation_id' => $operation]));
		// Un formulario del panel genera a lo sumo un desbloqueo.
		self::assertSame(1062, $insert([]));
		$check = 3819;
		self::assertSame($check, $insert(['operation_id' => $operation, 'expires_at' => $row['issued_at']]));
		self::assertSame(
			$check,
			$insert([
				'operation_id' => $operation,
				'expires_at' => (new \DateTimeImmutable($row['expires_at']))
					->modify('+1 microsecond')
					->format('Y-m-d H:i:s.u'),
			]),
		);
		self::assertSame($check, $insert(['operation_id' => $operation, 'reason' => '  ']));
		// La operación del panel y el administrador existen.
		self::assertSame(1452, $insert(['operation_id' => Uuid::bytes(Uuid::create())]));
		self::assertSame(1452, $insert(['operation_id' => $operation, 'admin_id' => Uuid::bytes(Uuid::create())]));
		// La llave es del entorno «test»: con otro entorno, la llave foránea lo rechaza.
		self::assertSame(1452, $insert(['operation_id' => $operation, 'environment' => 'production']));
		// Otra licencia con la misma activación tampoco.
		self::assertSame(
			1452,
			$insert(['operation_id' => $operation, 'license_id' => Uuid::bytes($this->issue()['id'])]),
		);
	}

	/**
	 * El contenido se valida antes de firmar (UnlockContent::assertValid): si no cumple el contrato, no se firma, no
	 * se registra ni se audita nada. Aquí, una computadora cuya identidad no es un UUID versión 4.
	 */
	public function testAnInvalidContentIsNeverSigned(): void
	{
		$this->enableMfa($this->actor->id);
		$scenario = $this->activated();
		$this->fixture->owner->execute('UPDATE activations SET server_id=? WHERE activation_id=?', [
			Uuid::bytes('22222222-2222-1222-8222-222222222222'),
			Uuid::bytes($scenario['activation']),
		]);
		try {
			$this->generate($this->actor, $scenario['license']['id']);
			self::fail('Se firmó un contenido que no cumple el contrato.');
		} catch (\UnexpectedValueException $error) {
			self::assertSame('El contenido del desbloqueo no cumple el contrato: server_id.', $error->getMessage());
		}
		self::assertSame(0, $this->rows('license_unlocks'));
		self::assertSame(0, $this->rows('audit_events', "operation='license.unlock_generated'"));
		self::assertSame(0, $this->rows('admin_operations', "action='license.unlock_generated'"));
	}

	/** La revisión previa al despliegue (bin/preflight.php) se detiene si la aplicación puede cambiar el registro. */
	public function testPreflightStopsIfTheApplicationCanChangeTheRegister(): void
	{
		$this->directory = sys_get_temp_dir() . '/adelpos-unlock-preflight-' . bin2hex(random_bytes(6));
		mkdir($this->directory, 0700);
		$file = $this->directory . '/config.php';
		$values = array_replace($this->fixture->values, [
			'APP_ENV' => 'production',
			'APP_URL' => 'https://licencias.example.test',
		]);
		file_put_contents($file, '<?php return ' . var_export($values, true) . ';');
		chmod($file, 0600);
		$environment = ['ADELPOS_LICENSE_CONFIG' => $file] + array_diff_key(getenv(), $values);
		[$status, $output] = self::command([PHP_BINARY, 'bin/preflight.php'], $environment);
		self::assertSame(0, $status, $output);
		$this->fixture->owner->execute(
			'GRANT UPDATE ON `' .
				$this->fixture->database .
				"`.`license_unlocks` TO '" .
				$this->fixture->username .
				"'@'localhost'",
		);
		[$status, $output] = self::command([PHP_BINARY, 'bin/preflight.php'], $environment);
		self::assertSame(1, $status, $output);
		self::assertStringContainsString(
			'La cuenta de aplicación tiene permisos de modificación excesivos sobre license_unlocks.',
			$output,
		);
	}

	public function testTheReferenceVerifierAcceptsTheServerUnlockAndNeverTakesItForALicense(): void
	{
		if (self::command(['go', 'version'])[0] !== 0) {
			self::markTestSkipped('Requiere Go para ejecutar el verificador de referencia.');
		}
		$this->enableMfa($this->actor->id);
		$scenario = $this->activated();
		$unlock = $this->generate($this->actor, $scenario['license']['id']);
		$this->directory = sys_get_temp_dir() . '/adelpos-unlock-verifier-' . bin2hex(random_bytes(6));
		mkdir($this->directory, 0700);

		[$status, $output] = $this->verify('accepted', $scenario, $unlock[TimeUnlocks::FILE]);
		self::assertSame(0, $status, $output);
		self::assertStringContainsString('1 desbloqueo válido, 4 casos de desbloqueo', $output);

		// Control: la prueba sí detecta un rechazo. Con un bit de la firma cambiado, el verificador falla y dice por
		// qué.
		[$status, $output] = $this->verify('control', $scenario, self::alterSignature($unlock[TimeUnlocks::FILE]));
		self::assertSame(1, $status, $output);
		self::assertStringContainsString('desbloqueo server-unlock: se rechazó (invalid_signature)', $output);
	}

	/**
	 * Escribe, con el formato que lee el verificador de referencia (contracts/v1/verify/main.go), un vectors.json
	 * con la llave activa del servidor, la computadora, su licencia y el desbloqueo que generó el servidor, y lo
	 * corre con Go sin red. Casos: el desbloqueo se acepta y reemplaza la última hora confiable por su
	 * «issued_at»; no sirve al llegar su «expires_at»; presentado como licencia, se rechaza por su encabezado; y la
	 * licencia presentada como desbloqueo, también.
	 *
	 * @return array{0: int, 1: string}
	 */
	private function verify(string $name, array $scenario, string $unlock): array
	{
		$key = $this->fixture->owner->one(
			"SELECT kid,environment,private_ref FROM signing_keys WHERE kid='transfer-test-key'",
		);
		$file = json_decode(
			(string) file_get_contents($this->fixture->values['SIGNING_KEY_DIR'] . '/' . $key['private_ref']),
			true,
		);
		$seed = substr(Protocol::decode($file['secret_key'], 64), 0, 32);
		$content = self::open($unlock)[1];
		$licenseContent = json_decode(
			sodium_base642bin(explode('.', $scenario['jws'])[1], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
			false,
			512,
			JSON_THROW_ON_ERROR,
		);
		$issuedAt = $content['issued_at'];
		$after = static fn(string $instant, string $change): string => (new \DateTimeImmutable($instant))
			->modify($change)
			->format('Y-m-d\TH:i:s.u\Z');
		$verifier = ['environment' => 'test', 'installation' => 'server-installation'];
		// La hora confiable que quedó adelantada (un mes) y la hora local ya corregida (una hora después de firmar).
		$ahead = $after($issuedAt, '+30 days');
		$case = fn(string $case, string $jws, string $expected, string $clock, string $trusted): array => [
			'name' => $case,
			'presented_as' => 'unlock',
			'jws' => $jws,
			'verifier' => $verifier,
			'latest_license' => 'server-license',
			'used_unlock_ids' => [],
			'local_clock' => $clock,
			'last_trusted_time' => $ahead,
			'expected' => $expected,
			'expected_last_trusted_time' => $trusted,
		];
		$set = [
			'fixture_version' => '1.1',
			'signing_keys' => [
				[
					'name' => $key['kid'],
					'kid' => $key['kid'],
					'environment' => $key['environment'],
					'seed_hex' => bin2hex($seed),
					'public_key' => $file['public_key'],
				],
			],
			'installations' => [
				[
					'name' => 'server-installation',
					'server_id' => $scenario['computer']['id'],
					'seed_hex' => bin2hex(substr($scenario['computer']['secret'], 0, 32)),
					'public_key' => $scenario['computer']['public'],
				],
			],
			'licenses' => [
				[
					'name' => 'server-license',
					'kid' => $key['kid'],
					'installation' => 'server-installation',
					'content' => $licenseContent,
					'jws' => $scenario['jws'],
					'sha256' => hash('sha256', $scenario['jws']),
				],
			],
			'negative_licenses' => [],
			'revision_cases' => [],
			'temporal_states' => [],
			'proofs' => [],
			'offline_requests' => [],
			'legacy_compatibility' => [
				'tag' => 'v1.0.0',
				'accepted_licenses' => ['server-license'],
				'rejected_licenses' => [],
			],
			'unlocks' => [
				[
					'name' => 'server-unlock',
					'kid' => $key['kid'],
					'installation' => 'server-installation',
					'license' => 'server-license',
					'content' => $content,
					'jws' => $unlock,
				],
			],
			'unlock_cases' => [
				// Aceptado: la última hora confiable pasa a ser su «issued_at», aunque sea menor.
				$case('server-unlock-accepted', $unlock, 'accepted', $after($issuedAt, '+1 hour'), $issuedAt),
				// Al llegar su «expires_at» ya no sirve.
				$case('server-unlock-expired', $unlock, 'unlock_expired', $content['expires_at'], $ahead),
				// El desbloqueo no pasa por licencia, ni la licencia por desbloqueo.
				[
					'name' => 'server-unlock-as-license',
					'presented_as' => 'license',
					'jws' => $unlock,
					'verifier' => $verifier,
					'expected' => 'invalid_header',
				],
				$case(
					'server-license-as-unlock',
					$scenario['jws'],
					'invalid_header',
					$after($issuedAt, '+1 hour'),
					$ahead,
				),
			],
		];
		$folder = $this->directory . '/' . $name;
		mkdir($folder . '/licenses', 0700, true);
		mkdir($folder . '/unlocks', 0700);
		file_put_contents($folder . '/licenses/server-license.lic', $scenario['jws']);
		file_put_contents($folder . '/unlocks/server-unlock.unlock', $unlock);
		file_put_contents(
			$folder . '/vectors.json',
			json_encode(
				$set,
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
			),
		);
		return self::command(
			['go', 'run', '-C', ContractSchemas::directory() . '/verify', '.', $folder . '/vectors.json'],
			self::GO_ENVIRONMENT,
		);
	}

	/** @return array{0: int, 1: string} Código de salida y salida completa de un comando. */
	private static function command(array $command, array $environment = []): array
	{
		$process = proc_open(
			$command,
			[0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
			$pipes,
			dirname(__DIR__, 2),
			$environment + getenv(),
		);
		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		return [proc_close($process), $output];
	}

	private static function alterSignature(string $jws): string
	{
		[$header, $content, $signature] = explode('.', $jws);
		$bytes = sodium_base642bin($signature, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
		$bytes[0] = chr(ord($bytes[0]) ^ 1);
		return $header . '.' . $content . '.' . sodium_bin2base64($bytes, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
	}
}

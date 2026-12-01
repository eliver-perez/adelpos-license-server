<?php
declare(strict_types=1);
namespace AdelPos\License\Application;

use AdelPos\License\Domain\{Input, Problem, Protocol, TimeZones, UnlockContent, Uuid};
use AdelPos\License\Infrastructure\{Audit, Clock, Database, SigningKeys};

/**
 * Desbloqueo de hora (contrato V1.1, §9.3; etapa 6, Fase 4). Sirve para recuperar una instalación de AD-EL POS en
 * estado «hora no confiable» cuya última hora confiable quedó adelantada. El propietario lo genera en el panel para
 * la activación vigente de una licencia, de cualquier tipo y estado temporal (incluso vencida), nunca para una
 * licencia revocada ni sin activar.
 *
 * - Pide un motivo y nueva autenticación, dentro del servicio, como las demás operaciones sensibles.
 * - Firma el contenido exacto de §9.3 con la llave activa del entorno y «typ» «adelpos-unlock+jws».
 * - No cambia la licencia ni firma una revisión: solo registra el desbloqueo (sin el archivo) y lo audita.
 * - El archivo firmado nunca se guarda, ni siquiera como resultado de la operación: si se pierde, se genera otro.
 */
final class TimeUnlocks
{
	/** Los mismos roles que aprueban una solicitud sin internet (OfflineService::decide). */
	public const ROLES = ['superadmin', 'operator'];

	/** Clave del resultado con el archivo firmado. Operations nunca la guarda. */
	public const FILE = 'unlock_file';

	public function __construct(
		private Database $db,
		private Clock $clock,
		private Audit $audit,
		private SigningKeys $keys,
		private Operations $operations,
		private AuthService $auth,
	) {}

	/**
	 * Genera el desbloqueo de la activación vigente de la licencia. $input trae el motivo («reason») y la activación
	 * que mostró la confirmación («activation_id»): si la computadora activa cambió mientras se confirmaba, no se
	 * firma nada. Devuelve la licencia («id»), el desbloqueo («unlock_id», «server_id», «issued_at»), el nombre con
	 * el que se descarga («filename»), el archivo firmado en FILE y «replayed». Si el formulario ya se había usado
	 * («replayed» verdadero), no trae el archivo: nunca se guarda.
	 */
	public function generate(
		Actor $actor,
		string $operationId,
		string $licenseId,
		array $input,
		string $password,
		string $code,
	): array {
		$actor->requireRole(self::ROLES);
		$licenseId = Uuid::text(Uuid::bytes($licenseId));
		$activationId = Uuid::text(Uuid::bytes(Input::text($input, 'activation_id', 36)));
		$reason = Input::text($input, 'reason', 500);
		$this->auth->reauthenticate($actor, $password, $code);
		return $this->operations->run(
			$actor,
			self::ROLES,
			$operationId,
			'license.unlock_generated',
			[$licenseId, $activationId, $reason],
			function () use ($actor, $operationId, $licenseId, $activationId, $reason): array {
				$bytes = Uuid::bytes($licenseId);
				$candidate =
					$this->db->one('SELECT product_id FROM licenses WHERE license_id=?', [$bytes]) ??
					throw new Problem('No se encontró la licencia.', 404);
				// Los mismos bloqueos, en el mismo orden, que las operaciones que cambian la licencia o su activación,
				// pero compartidos: el desbloqueo solo lee, y así nadie la revoca ni la transfiere mientras se firma.
				$this->db->one('SELECT product_id FROM products WHERE product_id=? FOR SHARE', [
					$candidate['product_id'],
				]);
				$license = $this->db->one(
					'SELECT license_id,customer_id,commercial_status FROM licenses WHERE license_id=? FOR SHARE',
					[$bytes],
				);
				if ($license['commercial_status'] !== 'issued') {
					throw new Problem('La licencia está revocada: no se puede generar un desbloqueo de hora.', 409);
				}
				$activation = $this->db->one(
					"SELECT activation_id,server_id,installation_public_key
						FROM activations
						WHERE license_id=? AND state='active' FOR SHARE",
					[$bytes],
				);
				if ($activation === null) {
					throw new Problem(
						'La licencia no tiene una computadora activa: el desbloqueo de hora solo se genera para la ' .
							'computadora donde está activada.',
						409,
					);
				}
				if (Uuid::text($activation['activation_id']) !== $activationId) {
					throw new Problem(
						'La computadora activa de la licencia cambió mientras confirmabas. Revisa a qué computadora va ' .
							'dirigido el desbloqueo y vuelve a confirmar.',
						409,
					);
				}
				$issuedAt = $this->clock->now();
				$content = UnlockContent::create(
					$this->keys->environment(),
					Uuid::create(),
					Uuid::text($license['license_id']),
					$activationId,
					Uuid::text($activation['server_id']),
					Protocol::encode($activation['installation_public_key']),
					$issuedAt,
				);
				UnlockContent::assertValid($content);
				$signed = $this->keys->sign($content, UnlockContent::JWS_TYPE);
				if ($signed['environment'] !== $content['environment']) {
					throw new \RuntimeException('Signing key environment does not match the unlock environment.');
				}
				$issued = self::sql($content['issued_at']);
				$expires = self::sql($content['expires_at']);
				$this->db->execute(
					'INSERT INTO license_unlocks(unlock_id,license_id,activation_id,operation_id,kid,environment,
							issued_at,expires_at,reason,admin_id)
						VALUES (?,?,?,?,?,?,?,?,?,?)',
					[
						Uuid::bytes($content['unlock_id']),
						$license['license_id'],
						$activation['activation_id'],
						Uuid::bytes($operationId),
						$signed['kid'],
						$signed['environment'],
						$issued,
						$expires,
						$reason,
						Uuid::bytes($actor->id),
					],
				);
				// Quién, cuándo, para qué activación y por qué. Nunca el archivo firmado.
				$this->audit->append(
					$actor->id,
					'license.unlock_generated',
					'license',
					$licenseId,
					[
						'unlock_id' => $content['unlock_id'],
						'activation_id' => $content['activation_id'],
						'server_id' => $content['server_id'],
						'kid' => $signed['kid'],
						'issued_at' => $content['issued_at'],
						'expires_at' => $content['expires_at'],
					],
					$reason,
				);
				// El nombre del archivo lleva la hora de la firma en la zona del cliente de la licencia.
				$zone = (string) $this->db
					->execute('SELECT time_zone FROM customers WHERE id=?', [$license['customer_id']])
					->fetchColumn();
				return [
					'id' => $licenseId,
					'unlock_id' => $content['unlock_id'],
					'server_id' => $content['server_id'],
					'issued_at' => $issued,
					'filename' => self::filename($content['server_id'], $issued, $zone),
					self::FILE => $signed['jws'],
				];
			},
		);
	}

	/**
	 * Nombre del archivo: «adelpos-desbloqueo-<primeros 8 de server_id>-<AAAAMMDD-HHMM>.unlock», con la fecha y la
	 * hora de la firma en la zona horaria del cliente de la licencia, como las demás fechas de una licencia en el
	 * panel. $issuedAt es el instante UTC guardado (DATETIME(6)).
	 */
	public static function filename(string $serverId, string $issuedAt, string $zone): string
	{
		$zone = TimeZones::valid($zone) ? $zone : TimeZones::DEFAULT;
		$local = (new \DateTimeImmutable($issuedAt, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($zone));
		return 'adelpos-desbloqueo-' . substr($serverId, 0, 8) . '-' . $local->format('Ymd-Hi') . '.unlock';
	}

	/** Instante del contenido firmado («…Z», seis decimales) como DATETIME(6) en UTC. */
	private static function sql(string $instant): string
	{
		return (new \DateTimeImmutable($instant))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
	}
}

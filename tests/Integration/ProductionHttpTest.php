<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Integration;

use AdelPos\License\Tests\{MySqlFixture, NativeStackFixture};
use PHPUnit\Framework\TestCase;

final class ProductionHttpTest extends TestCase
{
	private MySqlFixture $fixture;
	private NativeStackFixture $stack;

	protected function setUp(): void
	{
		if (!getenv('TEST_MYSQL_DSN')) {
			self::markTestSkipped('Requires isolated MySQL 8, Nginx and PHP-FPM.');
		}
		$this->fixture = new MySqlFixture();
		$this->stack = new NativeStackFixture($this->fixture);
	}

	protected function tearDown(): void
	{
		if (isset($this->stack)) {
			$this->stack->destroy();
		}
		if (isset($this->fixture)) {
			$this->fixture->destroy();
		}
	}

	public function testCommercialControllersEnforceBackendPermissionsAndPublicVerificationPrivacy(): void
	{
		$app = $this->stack->app;
		$password = 'Synthetic-Http-Only-2026!';
		$mfa = 'JBSWY3DPEHPK3PXP';
		$actor = new \AdelPos\License\Application\Actor(
			$app->auth->bootstrap('http-doc@example.test', 'Responsable', $password),
			'superadmin',
		);
		$app->db->execute('UPDATE admin_users SET mfa_secret_encrypted=? WHERE id=?', [
			$app->crypto->encrypt($mfa, 'mfa:' . $actor->id),
			\AdelPos\License\Domain\Uuid::bytes($actor->id),
		]);
		$customer = $app->catalog->saveCustomer($actor, \AdelPos\License\Domain\Uuid::create(), null, [
			'name' => 'Titular privado',
			'contact_name' => 'Contacto',
			'email' => '',
			'state' => 'active',
		]);
		$license = $app->licenses->issue($actor, \AdelPos\License\Domain\Uuid::create(), [
			'customer_id' => $customer['id'],
			'product_id' => 'adel_pos',
			...\AdelPos\License\Tests\MySqlFixture::terms(),
		]);
		$token = $app->sessions->create('authenticated', $actor->id);
		$headers = ['Content-Type: application/x-www-form-urlencoded', 'Cookie: __Host-license_admin=' . $token];
		$form = [
			'csrf' => $app->sessions->csrf($token),
			'operation_id' => \AdelPos\License\Domain\Uuid::create(),
			'document_type' => 'licensing',
		];
		$generated = $this->stack->request(
			'/admin/licenses/' . $license['id'] . '/documents',
			http_build_query($form),
			'POST',
			$headers,
		);
		self::assertSame(303, $generated['status']);
		$row = $app->db->one('SELECT BIN_TO_UUID(id) AS id_text,snapshot_encrypted FROM license_documents');
		$download = $this->stack->request('/admin/documents/' . $row['id_text'] . '/download', '', 'GET', $headers);
		self::assertSame(200, $download['status']);
		self::assertStringStartsWith('%PDF-', $download['body']);
		$snapshot = json_decode(
			$app->crypto->open($row['snapshot_encrypted'], 'document-snapshot:' . $row['id_text'], 'document'),
			true,
		);
		$verified = $this->stack->request('/verify/' . basename($snapshot['verification_url']), '', 'GET');
		self::assertSame(200, $verified['status']);
		self::assertStringContainsString(hash('sha256', $download['body']), $verified['body']);
		self::assertStringNotContainsString('set-cookie:', $verified['headers']);
		foreach ([$license['id'], $license['secret'], 'Titular privado', $token] as $secret) {
			self::assertStringNotContainsString($secret, $verified['body']);
		}
		$viewer = $app->admins->create($actor, \AdelPos\License\Domain\Uuid::create(), [
			'login' => 'no-permission@example.test',
			'name' => 'Consulta',
			'role' => 'viewer',
			'new_password' => $password,
		]);
		$app->db->execute('UPDATE admin_users SET mfa_secret_encrypted=? WHERE id=?', [
			$app->crypto->encrypt($mfa, 'mfa:' . $viewer['id']),
			\AdelPos\License\Domain\Uuid::bytes($viewer['id']),
		]);
		$viewerToken = $app->sessions->create('authenticated', $viewer['id']);
		$viewerHeaders = [
			'Content-Type: application/x-www-form-urlencoded',
			'Cookie: __Host-license_admin=' . $viewerToken,
		];
		self::assertSame(
			403,
			$this->stack->request('/admin/documents/' . $row['id_text'] . '/download', '', 'GET', $viewerHeaders)[
				'status'
			],
		);
		$form = [
			'csrf' => $app->sessions->csrf($viewerToken),
			'operation_id' => \AdelPos\License\Domain\Uuid::create(),
			'password' => $password,
			'code' => \OTPHP\TOTP::createFromSecret($mfa)->now(),
		];
		$denied = $this->stack->request(
			'/admin/licenses/' . $license['id'] . '/reveal',
			http_build_query($form),
			'POST',
			$viewerHeaders,
		);
		self::assertSame(403, $denied['status']);
		self::assertStringNotContainsString($license['secret'], $denied['body']);
		$form += ['reference' => 'Intrusión', 'reason' => '', 'administrative_version' => 1];
		self::assertSame(
			403,
			$this->stack->request(
				'/admin/licenses/' . $license['id'] . '/administrative',
				http_build_query($form),
				'POST',
				$viewerHeaders,
			)['status'],
		);
		$form['csrf'] = $app->sessions->csrf($token);
		$form['operation_id'] = \AdelPos\License\Domain\Uuid::create();
		self::assertStringContainsString(
			$license['secret'],
			$this->stack->request(
				'/admin/licenses/' . $license['id'] . '/reveal',
				http_build_query($form),
				'POST',
				$headers,
			)['body'],
		);
	}

	/**
	 * Un formulario rechazado vuelve a su pantalla en la misma respuesta (etapa 5; docs/PANEL.md, sección 7):
	 * con 422, el mensaje y lo escrito, sin contraseñas ni códigos; con un conflicto con el cambio de otro
	 * administrador (409), los datos actuales, lo escrito y qué cambió, para confirmar otra vez (etapa 6, 1.4);
	 * sin la pantalla de origen, la página de error de siempre.
	 */
	public function testRejectedFormsComeBackToTheirScreenWithWhatWasTyped(): void
	{
		$app = $this->stack->app;
		$actor = new \AdelPos\License\Application\Actor(
			$app->auth->bootstrap('http-form@example.test', 'Responsable', 'Synthetic-Http-Only-2026!'),
			'superadmin',
		);
		// Una sesión autenticada exige la verificación en dos pasos configurada.
		$app->db->execute('UPDATE admin_users SET mfa_secret_encrypted=? WHERE id=?', [
			$app->crypto->encrypt('JBSWY3DPEHPK3PXP', 'mfa:' . $actor->id),
			\AdelPos\License\Domain\Uuid::bytes($actor->id),
		]);
		$customer = $app->catalog->saveCustomer($actor, \AdelPos\License\Domain\Uuid::create(), null, [
			'name' => 'Cliente original',
			'contact_name' => 'Contacto',
			'email' => '',
			'state' => 'active',
		]);
		$token = $app->sessions->create('authenticated', $actor->id);
		$headers = ['Content-Type: application/x-www-form-urlencoded', 'Cookie: __Host-license_admin=' . $token];
		$form = [
			'csrf' => $app->sessions->csrf($token),
			'operation_id' => \AdelPos\License\Domain\Uuid::create(),
			'form_origin' => '/admin/customers/' . $customer['id'] . '/edit',
			'version' => '1',
			'name' => 'Nombre escrito <b>a mano</b>',
			'contact_name' => 'Contacto escrito',
			'email' => 'no-es-un-correo',
			'state' => 'active',
			'time_zone' => 'America/Tijuana',
			'password' => 'Nunca-Se-Devuelve-2026',
		];
		$post = fn(array $values): array => $this->stack->request(
			'/admin/customers/' . $customer['id'],
			http_build_query($values),
			'POST',
			$headers,
		);
		$rejected = $post($form);
		self::assertSame(422, $rejected['status']);
		self::assertStringContainsString('El correo electrónico no es válido.', $rejected['body']);
		self::assertStringContainsString('data-testid="form-error"', $rejected['body']);
		// Lo escrito vuelve, escapado, y la zona elegida sigue elegida.
		self::assertStringContainsString('value="Nombre escrito &lt;b&gt;a mano&lt;/b&gt;"', $rejected['body']);
		self::assertStringContainsString('value="no-es-un-correo"', $rejected['body']);
		self::assertMatchesRegularExpression('/value="America\/Tijuana"\s+selected/', $rejected['body']);
		self::assertStringNotContainsString('Nunca-Se-Devuelve-2026', $rejected['body']);
		self::assertSame('Cliente original', $app->read->customer($customer['id'])['display_name']);
		// Otro administrador guarda un cambio del cliente mientras el formulario (versión 1) sigue abierto.
		$app->catalog->saveCustomer($actor, \AdelPos\License\Domain\Uuid::create(), $customer['id'], [
			'version' => '1',
			'name' => 'Cambio del otro',
			'contact_name' => 'Contacto',
			'email' => '',
			'state' => 'active',
		]);
		// El conflicto (etapa 6, 1.4) vuelve con lo escrito, dice qué cambió y pide confirmar otra vez.
		$conflict = $post(['email' => 'escrito@example.test'] + $form);
		self::assertSame(409, $conflict['status']);
		self::assertStringContainsString(
			'Otro administrador cambió el cliente mientras lo editabas.',
			$conflict['body'],
		);
		self::assertStringContainsString('vuelve a confirmar', $conflict['body']);
		self::assertMatchesRegularExpression(
			'/data-testid="form-conflict"> <li> Cliente actualizado · \d{2}\/\d{2}\/\d{4} · \d{2}:\d{2} ' .
				'America\/Monterrey · Responsable <\/li> <\/ul>/u',
			(string) preg_replace('/\s+/u', ' ', $conflict['body']),
		);
		self::assertStringContainsString('value="Nombre escrito &lt;b&gt;a mano&lt;/b&gt;"', $conflict['body']);
		self::assertStringContainsString('value="escrito@example.test"', $conflict['body']);
		self::assertStringContainsString('name="version" value="2"', $conflict['body']);
		self::assertStringNotContainsString('Nunca-Se-Devuelve-2026', $conflict['body']);
		// Nada se guardó encima del cambio del otro.
		self::assertSame('Cambio del otro', $app->read->customer($customer['id'])['display_name']);
		// Confirmar otra vez, con la versión nueva que trae el formulario, guarda lo escrito.
		$confirmed = $post(
			[
				'version' => '2',
				'operation_id' => \AdelPos\License\Domain\Uuid::create(),
				'email' => 'escrito@example.test',
			] + $form,
		);
		self::assertContains($confirmed['status'], [302, 303], $confirmed['body']);
		self::assertSame('Nombre escrito <b>a mano</b>', $app->read->customer($customer['id'])['display_name']);
		// Lo mismo con una licencia: otro administrador edita su periodo inicial mientras otro lo tiene abierto.
		$license = $app->licenses->issue($actor, \AdelPos\License\Domain\Uuid::create(), [
			'customer_id' => $customer['id'],
			'product_id' => 'adel_pos',
			...\AdelPos\License\Tests\MySqlFixture::terms('perpetual'),
			'reason' => 'Conflicto',
		]);
		$app->commercial->editInitialTerms($actor, \AdelPos\License\Domain\Uuid::create(), $license['id'], [
			'version' => '1',
			'license_type' => 'perpetual',
			'updates_months' => '12',
			'plan_id' => 'elemental',
			'reason' => 'Cambio del otro administrador',
		]);
		$terms = $this->stack->request(
			'/admin/licenses/' . $license['id'] . '/terms',
			http_build_query([
				'csrf' => $form['csrf'],
				'operation_id' => \AdelPos\License\Domain\Uuid::create(),
				'form_origin' => '/admin/licenses/' . $license['id'] . '/terms',
				'version' => '1',
				'license_type' => 'perpetual',
				'updates_months' => '0',
				'plan_id' => 'premium',
				'reason' => 'Nota escrita por mí',
			]),
			'POST',
			$headers,
		);
		self::assertSame(409, $terms['status']);
		self::assertStringContainsString('Otro administrador cambió la licencia mientras la editabas.', $terms['body']);
		self::assertStringContainsString('Periodo inicial editado', $terms['body']);
		self::assertStringContainsString('Cambio del otro administrador', $terms['body']);
		self::assertStringContainsString('Nota escrita por mí', $terms['body']);
		self::assertStringContainsString('name="version" value="2"', $terms['body']);
		self::assertSame(12, (int) $app->read->license($license['id'])['updates_months']);
		// La identidad no se confirmó (401): vuelve a su pantalla con el mensaje, sin ninguna contraseña.
		$identity = $this->stack->request(
			'/admin/security',
			http_build_query([
				'csrf' => $form['csrf'],
				'operation_id' => \AdelPos\License\Domain\Uuid::create(),
				'form_origin' => '/admin/security',
				'password' => 'Contraseña-Incorrecta-2026',
				'code' => '000000',
				'new_password' => 'Contraseña-Nueva-Larga-2026',
				'confirmation' => 'Contraseña-Nueva-Larga-2026',
			]),
			'POST',
			$headers,
		);
		self::assertSame(401, $identity['status']);
		self::assertStringContainsString('data-testid="form-error"', $identity['body']);
		self::assertStringContainsString('Cambiar contraseña', $identity['body']);
		self::assertStringNotContainsString('Contraseña-Incorrecta-2026', $identity['body']);
		self::assertStringNotContainsString('Contraseña-Nueva-Larga-2026', $identity['body']);
		// Otro error (aquí, un cliente que no existe) muestra la página de error aunque haya pantalla de origen.
		$missing = $this->stack->request(
			'/admin/customers/' . \AdelPos\License\Domain\Uuid::create(),
			http_build_query(['email' => ''] + $form),
			'POST',
			$headers,
		);
		self::assertSame(404, $missing['status']);
		self::assertStringContainsString('No se encontró el cliente.', $missing['body']);
		self::assertStringNotContainsString('data-testid="form-error"', $missing['body']);
		// Sin pantalla de origen (o con una de fuera del panel), la página de error de siempre.
		foreach ([null, 'https://otro.example/admin', '/admin/../login'] as $origin) {
			$values = $form;
			unset($values['form_origin']);
			if ($origin !== null) {
				$values['form_origin'] = $origin;
			}
			$plain = $post($values);
			self::assertSame(422, $plain['status']);
			self::assertStringContainsString('No se pudo completar la operación', $plain['body']);
			self::assertStringNotContainsString('Nombre escrito', $plain['body']);
		}
	}

	/**
	 * Desbloqueo de hora desde el panel (contrato §9.3; etapa 6, Fase 4): el botón del detalle, la confirmación con la
	 * computadora abreviada y la vigencia de 24 horas, el motivo obligatorio, la descarga del archivo firmado con su
	 * nombre y sus cabeceras, la sección «Desbloqueos de hora» y una cuenta de consulta sin acceso.
	 */
	public function testTimeUnlockIsConfirmedDownloadedAndListedInThePanel(): void
	{
		$app = $this->stack->app;
		$password = 'Synthetic-Http-Only-2026!';
		$mfa = 'JBSWY3DPEHPK3PXP';
		$keys = $this->fixture->signingKeys();
		$keys->generate('http-unlock-key', 'license');
		$keys->activate('http-unlock-key', 'Prueba aislada del desbloqueo de hora');
		$actor = new \AdelPos\License\Application\Actor(
			$app->auth->bootstrap('http-unlock@example.test', 'Responsable', $password),
			'superadmin',
		);
		$app->db->execute('UPDATE admin_users SET mfa_secret_encrypted=? WHERE id=?', [
			$app->crypto->encrypt($mfa, 'mfa:' . $actor->id),
			\AdelPos\License\Domain\Uuid::bytes($actor->id),
		]);
		$customer = $app->catalog->saveCustomer($actor, \AdelPos\License\Domain\Uuid::create(), null, [
			'name' => 'Cocina con hora adelantada',
			'contact_name' => 'Contacto',
			'email' => '',
			'state' => 'active',
			'time_zone' => 'America/Tijuana',
		]);
		$license = $app->licenses->issue($actor, \AdelPos\License\Domain\Uuid::create(), [
			'customer_id' => $customer['id'],
			'product_id' => 'adel_pos',
			...\AdelPos\License\Tests\MySqlFixture::terms('subscription'),
		]);
		$installation = new \AdelPos\License\Tests\Installation($app);
		$activation = $installation->activate($license['secret'])['activation_id'];
		$licenseUrl = '/admin/licenses/' . $license['id'];
		$token = $app->sessions->create('authenticated', $actor->id);
		$headers = ['Content-Type: application/x-www-form-urlencoded', 'Cookie: __Host-license_admin=' . $token];

		// El botón está en la barra de acciones del detalle y lleva a su confirmación.
		$detail = $this->stack->request($licenseUrl, '', 'GET', $headers);
		self::assertSame(200, $detail['status']);
		self::assertStringContainsString('href="' . $licenseUrl . '/unlock"', $detail['body']);
		self::assertStringContainsString('Generar desbloqueo de hora', $detail['body']);
		// La confirmación dice a qué computadora va (abreviada, completa al pasar el cursor) y que vence en 24 horas.
		$confirm = $this->stack->request($licenseUrl . '/unlock', '', 'GET', $headers);
		self::assertSame(200, $confirm['status']);
		$shortServer = substr($installation->serverId, 0, 8) . '…';
		self::assertStringContainsString(
			'title="' . $installation->serverId . '">' . $shortServer . '</dd>',
			$confirm['body'],
		);
		self::assertStringContainsString('24 horas después de generarlo', $confirm['body']);
		self::assertStringContainsString('name="activation_id" value="' . $activation . '"', $confirm['body']);
		self::assertStringContainsString('Motivo del desbloqueo', $confirm['body']);
		self::assertStringContainsString('name="understood"', $confirm['body']);
		self::assertStringNotContainsString('JWS', $confirm['body']);
		$form = [
			'csrf' => $app->sessions->csrf($token),
			'operation_id' => \AdelPos\License\Domain\Uuid::create(),
			'form_origin' => $licenseUrl . '/unlock',
			'activation_id' => $activation,
			'reason' => '',
			'understood' => '1',
			'password' => $password,
			'code' => '000000',
		];
		$post = fn(array $values): array => $this->stack->request(
			$licenseUrl . '/unlock',
			http_build_query($values),
			'POST',
			$headers,
		);
		// Sin motivo no se genera nada: la confirmación vuelve con el mensaje.
		$rejected = $post($form);
		self::assertSame(422, $rejected['status']);
		self::assertStringContainsString('Escribe o elige el campo «Motivo»: es obligatorio.', $rejected['body']);
		self::assertStringContainsString('data-testid="confirm-form"', $rejected['body']);
		self::assertSame(0, (int) $app->db->execute('SELECT COUNT(*) FROM license_unlocks')->fetchColumn());

		// Con el motivo y la nueva autenticación, se descarga el archivo firmado.
		$download = $post(
			['reason' => 'El equipo tuvo la fecha en 2027', 'code' => \OTPHP\TOTP::createFromSecret($mfa)->now()] +
				$form,
		);
		self::assertSame(200, $download['status'], $download['body']);
		$row = $app->db->one(
			'SELECT BIN_TO_UUID(unlock_id) AS id_text,issued_at,expires_at,reason FROM license_unlocks WHERE license_id=?',
			[\AdelPos\License\Domain\Uuid::bytes($license['id'])],
		);
		self::assertSame('El equipo tuvo la fecha en 2027', $row['reason']);
		$tijuana = static fn(string $instant): \DateTimeImmutable => (new \DateTimeImmutable(
			$instant,
			new \DateTimeZone('UTC'),
		))->setTimezone(new \DateTimeZone('America/Tijuana'));
		$local = $tijuana($row['issued_at']);
		$filename =
			'adelpos-desbloqueo-' . substr($installation->serverId, 0, 8) . '-' . $local->format('Ymd-Hi') . '.unlock';
		self::assertMatchesRegularExpression('/\Aadelpos-desbloqueo-[0-9a-f]{8}-\d{8}-\d{4}\.unlock\z/', $filename);
		foreach (
			[
				'content-type: application/jose',
				'content-disposition: attachment; filename="' . $filename . '"',
				'cache-control: no-store',
				'content-length: ' . strlen($download['body']),
			]
			as $header
		) {
			self::assertStringContainsString($header, $download['headers']);
		}
		self::assertStringNotContainsString('set-cookie:', $download['headers']);
		// El mismo formulario otra vez (con un código nuevo) no firma otro ni entrega el anterior, que no se guarda.
		$replay = $post(
			[
				'reason' => 'El equipo tuvo la fecha en 2027',
				'code' => \OTPHP\TOTP::createFromSecret($mfa)->at(time() + 30),
			] + $form,
		);
		self::assertSame(303, $replay['status'], $replay['body']);
		self::assertStringContainsString(
			'location: ' . $licenseUrl . '?section=unlocks&notice=unlock-replayed',
			$replay['headers'],
		);
		self::assertSame(1, (int) $app->db->execute('SELECT COUNT(*) FROM license_unlocks')->fetchColumn());
		self::assertStringContainsString(
			'Ese formulario ya había generado su desbloqueo de hora',
			$this->stack->request($licenseUrl . '?section=unlocks&notice=unlock-replayed', '', 'GET', $headers)['body'],
		);
		// El contenido es el JWS compacto del desbloqueo, para la computadora de la licencia.
		[$protected, $content] = explode('.', $download['body']);
		self::assertSame(
			'{"alg":"EdDSA","kid":"http-unlock-key","typ":"adelpos-unlock+jws"}',
			sodium_base642bin($protected, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
		);
		$signed = json_decode(sodium_base642bin($content, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING), true);
		self::assertSame(
			[$row['id_text'], $license['id'], $activation, $installation->serverId, $installation->publicKey],
			[
				$signed['unlock_id'],
				$signed['license_id'],
				$signed['activation_id'],
				$signed['server_id'],
				$signed['installation_public_key'],
			],
		);

		// La sección «Desbloqueos de hora»: quién, cuándo, para qué computadora, el motivo, el identificador y la
		// vigencia, en la zona del cliente.
		$section = $this->stack->request($licenseUrl . '?section=unlocks', '', 'GET', $headers);
		self::assertSame(200, $section['status']);
		$text = (string) preg_replace('/\s+/u', ' ', strip_tags($section['body']));
		self::assertStringContainsString('Desbloqueos de hora', $text);
		self::assertStringContainsString($local->format('d/m/Y · H:i') . ' America/Tijuana Por Responsable', $text);
		self::assertStringContainsString($shortServer . ' El equipo tuvo la fecha en 2027 Vigente Hasta el ', $text);
		self::assertStringContainsString(
			$tijuana($row['expires_at'])->format('d/m/Y · H:i') . ' America/Tijuana ' . $row['id_text'],
			$text,
		);
		self::assertStringContainsString(
			'Desbloqueo de hora generado',
			$this->stack->request($licenseUrl . '?section=history', '', 'GET', $headers)['body'],
		);

		// Una licencia sin computadora activa no tiene confirmación.
		$pending = $app->licenses->issue($actor, \AdelPos\License\Domain\Uuid::create(), [
			'customer_id' => $customer['id'],
			'product_id' => 'adel_pos',
			...\AdelPos\License\Tests\MySqlFixture::terms('subscription'),
		]);
		$pendingUrl = '/admin/licenses/' . $pending['id'];
		self::assertStringNotContainsString(
			$pendingUrl . '/unlock',
			$this->stack->request($pendingUrl, '', 'GET', $headers)['body'],
		);
		self::assertSame(409, $this->stack->request($pendingUrl . '/unlock', '', 'GET', $headers)['status']);

		// Un operador (aprueba solicitudes sin internet) sí abre la confirmación.
		$operator = $app->admins->create($actor, \AdelPos\License\Domain\Uuid::create(), [
			'login' => 'operador-unlock@example.test',
			'name' => 'Operación',
			'role' => 'operator',
			'new_password' => $password,
		]);
		$app->db->execute('UPDATE admin_users SET mfa_secret_encrypted=? WHERE id=?', [
			$app->crypto->encrypt($mfa, 'mfa:' . $operator['id']),
			\AdelPos\License\Domain\Uuid::bytes($operator['id']),
		]);
		$operatorHeaders = [
			'Content-Type: application/x-www-form-urlencoded',
			'Cookie: __Host-license_admin=' . $app->sessions->create('authenticated', $operator['id']),
		];
		self::assertSame(200, $this->stack->request($licenseUrl . '/unlock', '', 'GET', $operatorHeaders)['status']);

		// Una cuenta de consulta no ve el botón ni puede confirmar ni generar.
		$viewer = $app->admins->create($actor, \AdelPos\License\Domain\Uuid::create(), [
			'login' => 'consulta-unlock@example.test',
			'name' => 'Consulta',
			'role' => 'viewer',
			'new_password' => $password,
		]);
		$app->db->execute('UPDATE admin_users SET mfa_secret_encrypted=? WHERE id=?', [
			$app->crypto->encrypt($mfa, 'mfa:' . $viewer['id']),
			\AdelPos\License\Domain\Uuid::bytes($viewer['id']),
		]);
		$viewerToken = $app->sessions->create('authenticated', $viewer['id']);
		$viewerHeaders = [
			'Content-Type: application/x-www-form-urlencoded',
			'Cookie: __Host-license_admin=' . $viewerToken,
		];
		self::assertStringNotContainsString(
			$licenseUrl . '/unlock',
			$this->stack->request($licenseUrl, '', 'GET', $viewerHeaders)['body'],
		);
		self::assertSame(403, $this->stack->request($licenseUrl . '/unlock', '', 'GET', $viewerHeaders)['status']);
		$denied = $this->stack->request(
			$licenseUrl . '/unlock',
			http_build_query(
				[
					'csrf' => $app->sessions->csrf($viewerToken),
					'operation_id' => \AdelPos\License\Domain\Uuid::create(),
					'reason' => 'Intento sin permiso',
				] + $form,
			),
			'POST',
			$viewerHeaders,
		);
		self::assertSame(403, $denied['status']);
		self::assertSame(1, (int) $app->db->execute('SELECT COUNT(*) FROM license_unlocks')->fetchColumn());
	}

	/**
	 * Las pantallas de ADEL POS Cloud (etapa 6, Fase 6): la sección del detalle muestra solo las acciones que
	 * aplican y explica por qué no; el precio del catálogo; activar el agregado con su vista previa; y quitarlo con su
	 * motivo.
	 */
	public function testTheAdelPosCloudScreensShowOnlyWhatAppliesAndRecordTheAddon(): void
	{
		$app = $this->stack->app;
		$actor = new \AdelPos\License\Application\Actor(
			$app->auth->bootstrap('http-cloud@example.test', 'Responsable', 'Synthetic-Http-Only-2026!'),
			'superadmin',
		);
		$app->db->execute('UPDATE admin_users SET mfa_secret_encrypted=? WHERE id=?', [
			$app->crypto->encrypt('JBSWY3DPEHPK3PXP', 'mfa:' . $actor->id),
			\AdelPos\License\Domain\Uuid::bytes($actor->id),
		]);
		$keys = $this->fixture->signingKeys();
		$keys->generate('http-cloud', 'license');
		$keys->activate('http-cloud', 'Isolated test setup');
		$customer = $app->catalog->saveCustomer($actor, \AdelPos\License\Domain\Uuid::create(), null, [
			'name' => 'Restaurante con nube',
			'contact_name' => 'Contacto',
			'email' => '',
			'state' => 'active',
		]);
		$issue = function (string $type) use ($app, $actor, $customer): string {
			$issued = $app->licenses->issue($actor, \AdelPos\License\Domain\Uuid::create(), [
				'customer_id' => $customer['id'],
				'product_id' => 'adel_pos',
				...MySqlFixture::terms($type),
			]);
			(new \AdelPos\License\Tests\Installation($app))->activate($issued['secret']);
			return $issued['id'];
		};
		$perpetual = $issue('perpetual');
		$trial = $issue('trial');
		$token = $app->sessions->create('authenticated', $actor->id);
		$headers = ['Content-Type: application/x-www-form-urlencoded', 'Cookie: __Host-license_admin=' . $token];
		$csrf = $app->sessions->csrf($token);
		$get = fn(string $path): array => $this->stack->request($path, '', 'GET', $headers);
		$post = fn(string $path, array $values): array => $this->stack->request(
			$path,
			http_build_query(['csrf' => $csrf, 'operation_id' => \AdelPos\License\Domain\Uuid::create()] + $values),
			'POST',
			$headers,
		);
		$text = fn(array $response): string => (string) preg_replace('/\s+/u', ' ', $response['body']);
		$version = fn(string $id): int => (int) $app->read->license($id, 1, 'summary')['row_version'];
		// Sin agregado: «No la tiene», con la acción para activarlo y sin la de quitarlo.
		$section = $text($get('/admin/licenses/' . $perpetual . '?section=cloud'));
		self::assertStringContainsString('No la tiene', $section);
		self::assertStringContainsString('Activar agregado', $section);
		self::assertStringNotContainsString('Quitar agregado', $section);
		self::assertStringContainsString('sin precio en el catálogo', $section);
		// En una prueba no se muestra, y se explica por qué; si se intenta por otra vía, también.
		$trialSection = $text($get('/admin/licenses/' . $trial . '?section=cloud'));
		self::assertStringContainsString('Una prueba la tiene solo si su plan la incluye', $trialSection);
		self::assertStringNotContainsString('Activar agregado', $trialSection);
		$refused = $get('/admin/licenses/' . $trial . '/cloud');
		self::assertSame(422, $refused['status']);
		self::assertStringContainsString('Una prueba nunca tiene el agregado', $text($refused));
		// El precio mensual del agregado, en el catálogo.
		$price = $post('/admin/plans/cloud-price', ['cloud_addon_price' => '300', 'version' => 1]);
		self::assertContains($price['status'], [302, 303], $price['body']);
		$plans = $text($get('/admin/plans?notice=cloud-price'));
		self::assertStringContainsString('Precio del agregado guardado', $plans);
		self::assertStringContainsString('value="300.00"', $plans);
		// La vista previa: en una perpetua, el mes completo.
		$preview = $text($get('/admin/licenses/' . $perpetual . '/cloud'));
		self::assertStringContainsString('Activar el agregado ADEL POS Cloud', $preview);
		self::assertMatchesRegularExpression('/data-testid="suggested">\$300\.00 MXN/', $preview);
		$paid = $post('/admin/licenses/' . $perpetual . '/cloud', [
			'version' => $version($perpetual),
			'amount' => '300',
		]);
		self::assertContains($paid['status'], [302, 303], $paid['body']);
		$section = $text($get('/admin/licenses/' . $perpetual . '?section=cloud&notice=cloud'));
		self::assertStringContainsString('Agregado mensual', $section);
		self::assertStringContainsString('Registrar pago del agregado', $section);
		self::assertStringNotContainsString('Activar agregado', $section);
		self::assertStringContainsString('Quitar agregado', $section);
		self::assertStringContainsString('Pago del agregado', $section);
		// Quitarlo pide el motivo; con él, se quita y queda en el historial.
		$missing = $post('/admin/licenses/' . $perpetual . '/cloud-remove', [
			'version' => $version($perpetual),
			'reason' => '',
			'form_origin' => '/admin/licenses/' . $perpetual . '/cloud-remove',
		]);
		self::assertSame(422, $missing['status']);
		self::assertStringContainsString('Escribe el motivo', $text($missing));
		$removed = $post('/admin/licenses/' . $perpetual . '/cloud-remove', [
			'version' => $version($perpetual),
			'reason' => 'El cliente ya no la usa',
		]);
		self::assertContains($removed['status'], [302, 303], $removed['body']);
		$section = $text($get('/admin/licenses/' . $perpetual . '?section=cloud'));
		self::assertStringContainsString('No la tiene', $section);
		self::assertStringContainsString('Agregado retirado', $section);
		self::assertStringContainsString('El cliente ya no la usa', $section);
		// La lista filtra por ADEL POS Cloud.
		self::assertStringContainsString('2 licencias', $text($get('/admin/licenses?cloud=none')));
		self::assertStringContainsString('No hay licencias para mostrar', $text($get('/admin/licenses?cloud=addon')));
	}

	public function testProductionCookiesBrandAssetsAndAccessControls(): void
	{
		$login = $this->stack->request('/login', '', 'GET');
		self::assertSame(200, $login['status']);
		foreach (
			[
				'__host-license_admin=',
				'; secure',
				'httponly',
				'samesite=lax',
				'path=/',
				'content-security-policy:',
				'strict-transport-security:',
				'cache-control: no-store',
			]
			as $value
		) {
			self::assertStringContainsString($value, $login['headers']);
		}
		self::assertStringNotContainsString('domain=', $login['headers']);
		self::assertStringNotContainsString('x-powered-by:', $login['headers']);
		self::assertStringNotContainsString('adelpos_admin_dev', $login['headers']);
		self::assertStringContainsString('AD-EL POS — Licencias', $login['body']);
		self::assertStringContainsString('/assets/brand/adel-pos-tema-oscuro.png', $login['body']);
		self::assertStringContainsString(
			'<link rel="icon" type="image/png" href="/assets/brand/icon.png">',
			$login['body'],
		);
		// Brand files are served byte for byte and stay exactly as the owner supplied them.
		foreach (
			[
				'brand/adel-pos-tema-claro.png' => 'fece00410137a618703c5921d2ce2aac5ef06227836b75505201e58125e05434',
				'brand/adel-pos-tema-oscuro.png' => '82e1a563a24ebe59fa3676fbb8cae430da4ddc263034583a0f40bbd985e29116',
				'brand/icon.png' => '241504ff0356a39044862474bf3b071d82418a20763f001ba5e2f6287804456c',
				'app.css' => null,
				'app.js' => null,
			]
			as $file => $sha256
		) {
			$asset = $this->stack->request('/assets/' . $file, '', 'GET');
			self::assertSame(200, $asset['status']);
			self::assertSame(file_get_contents(dirname(__DIR__, 2) . '/public/assets/' . $file), $asset['body']);
			if ($sha256 !== null) {
				self::assertSame($sha256, hash('sha256', $asset['body']));
				self::assertStringContainsString('content-type: image/png', $asset['headers']);
			}
		}
		$admin = $this->stack->request('/admin', '', 'GET');
		self::assertSame(303, $admin['status']);
		self::assertStringContainsString('location: /login', $admin['headers']);
		self::assertSame(
			403,
			$this->stack->request('/login', 'csrf=invalid', 'POST', [
				'Content-Type: application/x-www-form-urlencoded',
				'Origin: https://foreign.example.test',
			])['status'],
		);
		self::assertSame(404, $this->stack->request('/test.php', '', 'GET')['status']);
		// Un archivo oculto no existe para el mundo (etapa 5, Fase 5: antes respondía 403).
		self::assertSame(404, $this->stack->request('/.env', '', 'GET')['status']);
		$api = $this->stack->request('/v1/activations/challenge');
		self::assertSame(400, $api['status']);
		self::assertSame('INVALID_REQUEST', $api['json']['error']['code']);
		self::assertStringNotContainsString('access-control-allow-origin:', $api['headers']);
		self::assertStringNotContainsString('set-cookie:', $api['headers']);
	}

	public function testBootstrapFailureHidesSecretsAndKeepsSafeDiagnostic(): void
	{
		// Test-only bad URL: the production boot guard fails before connecting to SQL.
		$values = array_replace($this->stack->values, ['APP_URL' => 'https://private-secret@example.test']);
		$this->stack->privateFile('config.php', '<?php return ' . var_export($values, true) . ";\n");
		$response = $this->stack->request('/login', '', 'GET');
		self::assertSame(503, $response['status']);
		self::assertStringContainsString('AD-EL POS — Licencias · Servicio no disponible', $response['body']);
		foreach (
			['private-secret', 'RuntimeException', $this->stack->directory, $values['DB_PASSWORD'], $values['MFA_KEY']]
			as $value
		) {
			self::assertStringNotContainsString($value, $response['body']);
		}
		$api = $this->stack->request('/v1/activations/challenge');
		self::assertSame(503, $api['status']);
		// Formato de error del contrato, incluso cuando el servidor no pudo arrancar.
		self::assertSame(
			'{"error":{"code":"TEMPORARY_UNAVAILABLE","message":"El servicio no está disponible temporalmente.",' .
				'"request_id":null,"details":{}}}',
			$api['body'],
		);
		$log = file_get_contents($this->stack->directory . '/log/php-error.log');
		self::assertStringContainsString('adelpos-license [', $log);
		self::assertStringContainsString('RuntimeException at Config.php:', $log);
		foreach (['private-secret', $values['DB_PASSWORD'], $values['MFA_KEY']] as $value) {
			self::assertStringNotContainsString($value, $log);
		}
	}
}

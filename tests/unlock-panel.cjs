'use strict';
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

// Desbloqueo de hora en el panel (etapa 6, Fase 4; contrato §9.3). Con «Cocina Regional» (suscripción de
// prepare-panel.php, con su computadora activa): la confirmación con la computadora abreviada y la vigencia de 24
// horas, el motivo y la nueva autenticación, la descarga del archivo .unlock con su nombre y su contenido, y la
// sección «Desbloqueos de hora» del detalle, en escritorio y en teléfono. Devuelve la dirección de la
// confirmación, para comprobar que la cuenta de consulta no la abre.
module.exports = async function unlockPanel({ page, secret, freshCode, screenshot }) {
	const submit = async (button) => Promise.all([page.waitForNavigation({ waitUntil: 'load' }), button.click()]);
	// Los recorridos anteriores ya agotaron las confirmaciones de identidad de esta cuenta en los últimos 15 minutos.
	execFileSync(process.env.ADELPOS_PANEL_PHP || 'php', ['tests/panel-api.php', 'reauth-window'], {
		cwd: path.join(__dirname, '..'),
		encoding: 'utf8',
	});

	// 1. Desde la barra de acciones del detalle, a su confirmación.
	await page.goto('/admin/licenses');
	await page
		.locator('tbody tr')
		.filter({ hasText: 'Cocina Regional' })
		.getByRole('link', { name: 'Cocina Regional' })
		.click();
	await page.waitForURL(/\/admin\/licenses\/[a-f0-9-]{36}$/);
	const licenseURL = page.url();
	const server = await page.locator('.record-facts span.mono').getAttribute('title');
	assert.match(server, /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
	await submit(
		page.locator('[data-testid="license-actions"]').getByRole('link', { name: 'Generar desbloqueo de hora' }),
	);
	const confirmURL = page.url();
	assert.equal(confirmURL, licenseURL + '/unlock');
	const confirm = page.locator('[data-testid="confirm-form"]');
	assert.match(await confirm.innerText(), /Qué va a pasar[\s\S]*Vence 24 horas después de generarlo/);
	assert.match(
		await confirm.locator('[data-testid="unlock-target"]').innerText(),
		new RegExp('Para la computadora\\s*' + server.slice(0, 8) + '…[\\s\\S]*24 horas después de generarlo'),
	);

	// 2. Motivo, casilla y nueva autenticación: el archivo se descarga y la página no cambia.
	await confirm.locator('[name="reason"]').fill('El equipo tuvo la fecha adelantada un mes');
	await confirm.locator('[name="understood"]').check();
	await confirm.locator('[name="password"]').fill('Fixture-Password-Only-2026!');
	await confirm.locator('[name="code"]').fill(await freshCode(secret));
	await screenshot('unlock-confirm-filled-desktop');
	const [download] = await Promise.all([
		page.waitForEvent('download'),
		confirm.getByRole('button', { name: 'Generar y descargar el archivo' }).click(),
	]);
	assert.match(
		download.suggestedFilename(),
		new RegExp('^adelpos-desbloqueo-' + server.slice(0, 8) + '-\\d{8}-\\d{4}\\.unlock$'),
	);
	const compact = fs.readFileSync(await download.path(), 'utf8');
	assert.match(compact, /^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]{86}$/);
	const [header, content] = compact
		.split('.')
		.slice(0, 2)
		.map((part) => JSON.parse(Buffer.from(part, 'base64url').toString('utf8')));
	assert.equal(header.typ, 'adelpos-unlock+jws');
	assert.equal(content.server_id, server);
	assert.equal(Date.parse(content.expires_at) - Date.parse(content.issued_at), 86400000);

	// 3. La sección del detalle: quién y cuándo, la computadora, el motivo, la vigencia y el identificador.
	await page.goto(licenseURL + '?section=unlocks');
	assert.equal(await page.locator('.section-tabs a[aria-current="page"]').innerText(), 'Desbloqueos de hora');
	const rows = page.locator('[data-testid="unlock-list"] tbody tr');
	assert.equal(await rows.count(), 1);
	const row = await rows.first().innerText();
	assert.match(row, /Por Administración de pruebas/);
	assert.match(row, new RegExp(server.slice(0, 8) + '…'));
	assert.match(row, /El equipo tuvo la fecha adelantada un mes/);
	assert.match(row, /Vigente[\s\S]*Hasta el \d{2}\/\d{2}\/\d{4} · \d{2}:\d{2} America\/Monterrey/);
	assert.match(row, new RegExp(content.unlock_id));
	await screenshot('license-unlocks-desktop');
	// También queda en la auditoría de la licencia.
	await page.goto(licenseURL + '?section=history');
	assert.match(await page.locator('#license-audit').innerText(), /Desbloqueo de hora generado/);

	// 4. En un teléfono, la sección se ve como tarjetas y no desborda.
	await page.setViewportSize({ width: 390, height: 844 });
	await page.goto(licenseURL + '?section=unlocks');
	const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
	assert.equal(overflow <= 0, true, 'La sección de desbloqueos desborda ' + overflow + ' px');
	const cell = page.locator('[data-testid="unlock-list"] tbody tr').first().locator('td[data-label="Vigencia"]');
	assert.equal(await cell.evaluate((td) => getComputedStyle(td, '::before').content), '"Vigencia"');
	await screenshot('license-unlocks-mobile');
	await page.setViewportSize({ width: 1440, height: 1000 });
	return confirmURL;
};

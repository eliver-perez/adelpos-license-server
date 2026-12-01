'use strict';
const assert = require('node:assert/strict');

// ADEL POS Cloud en el panel (etapa 6, Fase 6): el precio del agregado en el catálogo, la sección de la licencia,
// activar el agregado con su vista previa, quitarlo con su motivo, el filtro de la lista, la columna del cliente y
// la casilla del plan con la vista previa de quitarla. Usa «Restaurante del Norte» (perpetua activada) de
// prepare-panel.php. Toma las capturas de escritorio y de teléfono (390 px) de cada pantalla nueva.
module.exports = async function cloudPanel({ page, screenshot }) {
	const submit = async (button) => Promise.all([page.waitForNavigation({ waitUntil: 'load' }), button.click()]);
	const fitsPhone = async (where) => {
		const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
		assert.equal(overflow <= 0, true, where + ' desborda ' + overflow + ' px');
	};

	// 1. El precio mensual del agregado, en el catálogo.
	await page.goto('/admin/plans');
	const price = page.locator('[data-testid="cloud-price"]');
	assert.match(await price.innerText(), /Agregado ADEL POS Cloud[\s\S]*nunca una prueba/);
	await price.locator('#cloud_addon_price').fill('300');
	await submit(price.getByRole('button', { name: 'Guardar precio' }));
	assert.match(await page.locator('[data-testid="cloud-price"]').innerText(), /Precio del agregado guardado/);
	assert.equal(await page.locator('#cloud_addon_price').inputValue(), '300.00');
	await screenshot('plans-cloud-desktop');

	// 2. La sección de la licencia: sin la función, con la acción para activar el agregado.
	await page.goto('/admin/licenses?q=' + encodeURIComponent('Restaurante del Norte'));
	await submit(page.getByRole('link', { name: 'Restaurante del Norte' }));
	const licenseURL = page.url().split('?')[0];
	await page.goto(licenseURL + '?section=cloud');
	const section = page.locator('[data-testid="cloud-section"]');
	assert.match(await section.innerText(), /No la tiene[\s\S]*\$300\.00 MXN/);
	assert.equal(await section.getByRole('link', { name: 'Quitar agregado' }).count(), 0);
	await screenshot('license-cloud-section-desktop');

	// 3. Activar el agregado: una perpetua paga el mes completo, con el ancla en el pago.
	await submit(section.getByRole('link', { name: 'Activar agregado' }));
	assert.match(await page.locator('#cloud-quote').innerText(), /Primer pago[\s\S]*\$300\.00 MXN/);
	assert.match(await page.locator('#cloud-quote').innerText(), /Los cortes del agregado serán el día/);
	await screenshot('license-cloud-addon-desktop');
	await submit(page.getByRole('button', { name: 'Activar el agregado' }));
	assert.match(await page.locator('[data-testid="cloud-section"]').innerText(), /Agregado mensual/);
	assert.match(
		await page.locator('[data-testid="cloud-history"]').innerText(),
		/Pago del agregado[\s\S]*\$300\.00 MXN/,
	);
	await screenshot('license-cloud-active-desktop');

	// 4. La lista lo filtra y el cliente lo muestra en sus licencias.
	await page.goto('/admin/licenses?cloud=addon');
	assert.deepEqual(
		await page
			.locator('[data-testid="license-list"] tbody tr')
			.evaluateAll((rows) => rows.map((row) => row.querySelector('td').innerText.trim())),
		['Restaurante del Norte'],
	);
	assert.equal(await page.locator('[data-testid="cloud-tag"]').count(), 1);
	await page.goto('/admin/customers?q=' + encodeURIComponent('Restaurante del Norte'));
	await submit(page.getByRole('link', { name: 'Restaurante del Norte' }));
	assert.match(await page.locator('[data-testid="customer-cloud"]').first().innerText(), /Agregado mensual/);

	// 5. Quitarlo: en este momento, sin reembolso y con su motivo.
	await page.goto(licenseURL + '?section=cloud');
	await submit(page.getByRole('link', { name: 'Quitar agregado' }));
	await screenshot('license-cloud-remove-desktop');
	await page.setViewportSize({ width: 390, height: 844 });
	await fitsPhone('quitar el agregado');
	await screenshot('license-cloud-remove-mobile');
	await page.setViewportSize({ width: 1440, height: 1000 });
	await page.locator('[name="reason"]').fill('Prueba del panel');
	await page.locator('[name="understood"]').check();
	await submit(page.getByRole('button', { name: 'Quitar el agregado' }));
	assert.match(await page.locator('[data-testid="cloud-section"]').innerText(), /No la tiene/);
	assert.match(
		await page.locator('[data-testid="cloud-history"]').innerText(),
		/Agregado retirado[\s\S]*Prueba del panel/,
	);

	// 6. «Incluye ADEL POS Cloud» en un plan, y la vista previa de quitarla.
	await page.goto('/admin/plans/premium');
	await page.locator('[data-testid="includes-cloud"]').check();
	await submit(page.getByRole('button', { name: 'Guardar plan' }));
	await page.goto('/admin/plans/premium');
	assert.equal(await page.locator('[data-testid="includes-cloud"]').isChecked(), true);
	assert.match(
		await page.locator('[data-testid="cloud-removal-preview"]').innerText(),
		/Si quitas ADEL POS Cloud:[\s\S]*0 licencias de 0 clientes/,
	);
	await screenshot('plan-cloud-desktop');

	// 7. Las mismas pantallas en un teléfono.
	await page.setViewportSize({ width: 390, height: 844 });
	for (const [route, name] of [
		['/admin/plans', 'plans-cloud-mobile'],
		[licenseURL + '?section=cloud', 'license-cloud-section-mobile'],
		[licenseURL + '/cloud', 'license-cloud-addon-mobile'],
		['/admin/plans/premium', 'plan-cloud-mobile'],
	]) {
		await page.goto(route);
		await fitsPhone(route);
		await screenshot(name);
	}
	await page.setViewportSize({ width: 1440, height: 1000 });
};

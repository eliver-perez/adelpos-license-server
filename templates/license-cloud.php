<?php
use AdelPos\License\Domain\{CalendarPeriod, Money};
use AdelPos\License\Http\View as V;

// Agregado mensual ADEL POS Cloud (contrato §11.5; etapa 6, Fase 6): activarlo o registrar su pago siguiente, con
// la vista previa del cobro (proporcional o completo), el corte y la vigencia nueva. Se calcula de inmediato con
// la fecha de pago actual.
$licenseId = $license['id_text'];
$licenseUrl = '/admin/licenses/' . $licenseId;
$formUrl = $licenseUrl . '/cloud';
$zone = $license['time_zone'];
$activation = $license['cloud_source'] !== 'addon';
$heading = $activation ? 'Activar el agregado ADEL POS Cloud' : 'Registrar pago del agregado ADEL POS Cloud';
$crumbs = [['Licencias', '/admin/licenses'], [$license['customer_name'], $licenseUrl], ['ADEL POS Cloud', null]];
$paidLocal = is_string($_GET['paid_at'] ?? null) ? $_GET['paid_at'] : '';
$suggestedText = '';
$priceNote = '';
if ($quote !== null) {
	$charge = $quote['charge'];
	$paidLocal = $quote['paid_at']->setTimezone(new \DateTimeZone($zone))->format('Y-m-d\TH:i');
	$suggested = $quote['suggested'];
	$suggestedText = $suggested === null ? '' : Money::toSql($suggested);
	$priceNote = 'El catálogo no tiene precio del agregado. Escribe el monto cobrado.';
	if ($addonPrice !== null) {
		$priceNote = 'Precio mensual del agregado en el catálogo: ' . V::money($addonPrice) . '.';
	}
	$untilText = V::date(CalendarPeriod::sql($charge['until']), $zone);
	$fromText = V::date(CalendarPeriod::sql($charge['covers_from']), $zone);
	$paidText = V::date(CalendarPeriod::sql($quote['paid_at']), $zone);
	$suggestedLabel = $suggestedText === '' ? 'Sin sugerencia' : V::money($suggestedText);
	$kindText = [
		'first' => 'Primer pago',
		'next' => 'Pago dentro de la tolerancia: un mes más desde el corte',
		'late' => 'Pago fuera de la tolerancia',
	][$charge['kind']];
	$prorationText = '';
	if ($charge['prorated']) {
		$prorationText =
			'Cobro proporcional: ' .
			$charge['days_remaining'] .
			' de ' .
			$charge['days_period'] .
			' días, desde la fecha de pago hasta el corte siguiente de la licencia.';
	}
	$anchorText = '';
	if ($license['license_type'] === 'perpetual' && $charge['kind'] !== 'next') {
		$anchorText = 'Los cortes del agregado serán el día ' . $charge['anchor_day'] . ' de cada mes, a la hora del pago.';
	}
}
$currentUntil = $license['cloud_source'] === 'addon' ? V::date($license['cloud_until'], $zone) : '';
?>
<div class="page-heading">
	<div>
		<a class="text-link" href="<?= V::escape($licenseUrl) ?>?section=cloud">← <?= V::escape($license['customer_name']) ?></a>
		<h1 class="mt-3"><?= V::escape($heading) ?></h1>
		<p><?= V::escape(V::licenseTerms($license)) ?> · <?= V::escape($license['plan_name']) ?> · Fechas en <?= V::escape($zone) ?></p>
	</div>
</div>
<?php if ($quoteError !== ''): ?>
	<div class="alert alert-danger" role="alert" data-testid="quote-error"><?= V::escape($quoteError) ?></div>
<?php endif; ?>
<div class="row g-4">
	<div class="col-xl-8">
		<form class="panel form-panel" method="get" action="<?= V::escape($formUrl) ?>" id="cloud-form">
			<h2>Datos del pago</h2>
			<label class="form-label" for="paid_at">Fecha de pago <span class="optional">vacía: este momento</span></label>
			<input class="form-control" type="datetime-local" id="paid_at" name="paid_at" value="<?= V::escape($paidLocal) ?>">
			<p class="small text-secondary mt-3 mb-0">
				El agregado se cobra por mes. En una suscripción, sus cortes son los de la licencia y nunca pasan de su
				vencimiento; en una perpetua, el día y la hora del primer pago. Hay 5 días de tolerancia para el pago
				siguiente.
			</p>
			<button class="btn btn-outline-primary mt-3">Calcular</button>
		</form>
		<?php if ($quote !== null): ?>
			<section class="panel form-panel mt-4 result-panel" id="cloud-quote" aria-labelledby="cloud-result">
				<h2 id="cloud-result">Resultado</h2>
				<ul class="change-list">
					<li>
						<span>ADEL POS Cloud hasta</span>
						<?php if ($currentUntil !== ''): ?>
							<del><?= V::escape($currentUntil) ?></del>
						<?php endif; ?>
						<strong data-testid="new-cloud-until"><?= V::escape($untilText) ?></strong>
					</li>
				</ul>
				<dl class="detail-grid">
					<div>
						<dt>Tipo de cobro</dt>
						<dd><?= V::escape($kindText) ?></dd>
					</div>
					<div>
						<dt>Cubre desde</dt>
						<dd><?= V::escape($fromText) ?></dd>
					</div>
					<div>
						<dt>Fecha de pago</dt>
						<dd><?= V::escape($paidText) ?></dd>
					</div>
					<div>
						<dt>Monto sugerido</dt>
						<dd data-testid="suggested"><?= V::escape($suggestedLabel) ?></dd>
					</div>
				</dl>
				<?php if ($prorationText !== ''): ?>
					<p class="note-box mb-2" data-testid="proration"><?= V::escape($prorationText) ?></p>
				<?php endif; ?>
				<?php if ($anchorText !== ''): ?>
					<p class="note-box mb-2"><?= V::escape($anchorText) ?></p>
				<?php endif; ?>
				<p class="small text-secondary mb-0">
					Al registrar el pago se firma una revisión nueva para la computadora activa. AD-EL POS la recibe en su
					siguiente consulta.
				</p>
			</section>
		<?php endif; ?>
	</div>
	<div class="col-xl-4">
		<?php if ($quote !== null): ?>
			<form class="panel form-panel stack-form sticky-summary" method="post" action="<?= V::escape($formUrl) ?>" data-amount-form>
				<?php V::fields($csrf); ?>
				<input type="hidden" name="version" value="<?= (int) $license['row_version'] ?>">
				<input type="hidden" name="paid_at" value="<?= V::escape(CalendarPeriod::utc($quote['paid_at'])) ?>">
				<h2>Confirmar</h2>
				<?php require __DIR__ . '/payment-fields.php'; ?>
				<button class="btn btn-primary"><?= V::escape($activation ? 'Activar el agregado' : 'Registrar el pago') ?></button>
			</form>
		<?php endif; ?>
	</div>
</div>

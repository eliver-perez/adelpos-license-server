<?php
use AdelPos\License\Http\View as V;

// Quitar el agregado ADEL POS Cloud (contrato §11.5; etapa 6, Fase 6): en este momento, con motivo obligatorio y
// sin reembolso. Firma una revisión sin la función.
$licenseId = $license['id_text'];
$licenseUrl = '/admin/licenses/' . $licenseId;
$formUrl = $licenseUrl . '/cloud-remove';
$zone = $license['time_zone'];
$crumbs = [['Licencias', '/admin/licenses'], [$license['customer_name'], $licenseUrl], ['Quitar ADEL POS Cloud', null]];
$untilText = $license['cloud_until'] === null ? '—' : V::date($license['cloud_until'], $zone);
$reasonValue = V::old('reason', '', $formUrl);
?>
<div class="page-heading">
	<div>
		<a class="text-link" href="<?= V::escape($licenseUrl) ?>?section=cloud">← <?= V::escape($license['customer_name']) ?></a>
		<h1 class="mt-3">Quitar el agregado ADEL POS Cloud</h1>
		<p><?= V::escape(V::licenseTerms($license)) ?> · <?= V::escape($license['plan_name']) ?></p>
	</div>
</div>
<div class="row g-4">
	<div class="col-xl-7">
		<section class="panel form-panel" aria-labelledby="remove-what">
			<h2 id="remove-what">Qué pasará</h2>
			<ul class="mb-0">
				<li>El agregado se quita en este momento y no se calcula ningún reembolso.</li>
				<li>Se firma una revisión nueva sin ADEL POS Cloud para la computadora activa.</li>
				<li>
					El servicio ADEL POS Cloud puede seguir recibiendo datos hasta el corte que ya tenía
					(<?= V::escape($untilText) ?>), o hasta que reciba la revisión nueva.
				</li>
				<li>Queda en la auditoría y en el historial de ADEL POS Cloud de la licencia, con su motivo.</li>
			</ul>
		</section>
	</div>
	<div class="col-xl-5">
		<form class="panel form-panel stack-form" method="post" action="<?= V::escape($formUrl) ?>">
			<?php V::fields($csrf); ?>
			<input type="hidden" name="version" value="<?= (int) $license['row_version'] ?>">
			<h2>Confirmar</h2>
			<label>
				Motivo
				<input class="form-control mt-2" name="reason" maxlength="500" value="<?= V::escape($reasonValue) ?>" required>
			</label>
			<label class="form-check">
				<input class="form-check-input" type="checkbox" name="understood" value="1" required>
				Entiendo que se quita ahora y sin reembolso.
			</label>
			<button class="btn btn-danger">Quitar el agregado</button>
		</form>
	</div>
</div>

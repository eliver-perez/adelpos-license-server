<?php
use AdelPos\License\Domain\LicenseTerms;
use AdelPos\License\Http\View as V;

// Catálogo de planes (contrato §11.1; docs/PANEL.md, sección 3.6): cupos y un precio por columna, en MXN.
$canEdit = $actor->role === 'superadmin';
$crumbs = [['Planes', null]];
$priceColumns = [
	'monthly' => 'Mensual',
	'quarterly' => 'Trimestral',
	'semiannual' => 'Semestral',
	'annual' => 'Anual',
	'perpetual' => 'Perpetua',
	'maintenance' => 'Mantenimiento',
];
// Agregado ADEL POS Cloud (contrato §11.5): un solo precio mensual, igual para todos los planes.
$addonPriceValue = V::old('cloud_addon_price', $addonPrice ?? '', '/admin/plans/cloud-price');
$priceSaved = ($_GET['notice'] ?? '') === 'cloud-price';
?>
<div class="page-heading">
	<div>
		<h1>Planes</h1>
		<p>
			Cupos y precios de cada plan, en MXN y sin IVA. Los precios son opcionales: si falta uno, el monto se escribe
			a mano al cobrar.
		</p>
	</div>
	<?php if ($canEdit): ?>
		<a href="/admin/plans/new" class="btn btn-primary">Nuevo plan</a>
	<?php endif; ?>
</div>
<section class="panel">
	<?php if ($plans === []): ?>
		<div class="empty-state">
			<h3>El catálogo está vacío</h3>
			<p>Crea un plan para poder emitir licencias.</p>
		</div>
	<?php else: ?>
		<div class="table-responsive">
			<table class="table table-stack" id="plan-catalog">
				<thead>
					<tr>
						<th>Plan</th>
						<th>Cupos</th>
						<?php foreach ($priceColumns as $label): ?>
							<th class="text-end"><?= V::escape($label) ?></th>
						<?php endforeach; ?>
						<th>ADEL POS Cloud</th>
						<th>Licencias</th>
						<th>Estado</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($plans as $plan): ?>
						<?php $archived = $plan['state'] === 'archived'; ?>
						<tr>
							<td data-label="Plan">
								<a class="row-title" href="/admin/plans/<?= V::escape($plan['plan_id']) ?>">
									<?= V::escape($plan['display_name']) ?>
								</a>
								<small class="cell-sub mono"><?= V::escape($plan['plan_id']) ?></small>
							</td>
							<td data-label="Cupos"><?= V::escape(V::limits($plan)) ?></td>
							<?php foreach ($priceColumns as $term => $label): ?>
								<td data-label="<?= V::escape($label) ?>" class="text-end">
									<?= V::escape(V::money($plan[LicenseTerms::PRICES[$term]])) ?>
								</td>
							<?php endforeach; ?>
							<td data-label="ADEL POS Cloud"><?= $plan['includes_cloud'] ? 'Incluida' : 'No' ?></td>
							<td data-label="Licencias"><?= (int) $plan['license_count'] ?></td>
							<td data-label="Estado">
								<?= V::badge($archived ? 'Archivado' : 'Se ofrece', $archived ? 'gray' : 'green') ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
<section class="panel mt-4" aria-labelledby="cloud-price-title" data-testid="cloud-price">
	<h2 id="cloud-price-title">Agregado ADEL POS Cloud</h2>
	<?php if ($priceSaved): ?>
		<div class="alert alert-success" role="status">Precio del agregado guardado. Queda en la auditoría.</div>
	<?php endif; ?>
	<p>
		Precio mensual en MXN, el mismo para todos los planes. Lo compran las suscripciones cuyo plan no incluye ADEL POS
		Cloud y las perpetuas; nunca una prueba. Vacío: el monto se escribe a mano al cobrar.
	</p>
	<?php if ($canEdit): ?>
		<form class="row g-3 align-items-end" method="post" action="/admin/plans/cloud-price">
			<?php V::fields($csrf); ?>
			<input type="hidden" name="version" value="<?= (int) $productVersion ?>">
			<div class="col-md-4">
				<label class="form-label" for="cloud_addon_price">Precio mensual del agregado</label>
				<input
					class="form-control"
					id="cloud_addon_price"
					name="cloud_addon_price"
					inputmode="decimal"
					maxlength="12"
					pattern="\d{1,8}(\.\d{1,2})?"
					placeholder="Sin precio"
					value="<?= V::escape($addonPriceValue) ?>"
				>
			</div>
			<div class="col-md-5">
				<label class="form-label" for="cloud_price_reason">Motivo <span class="optional">opcional</span></label>
				<input class="form-control" id="cloud_price_reason" name="reason" maxlength="500">
			</div>
			<div class="col-md-3">
				<button class="btn btn-primary w-100">Guardar precio</button>
			</div>
		</form>
	<?php else: ?>
		<p class="mb-0"><strong><?= V::escape(V::money($addonPrice)) ?></strong></p>
	<?php endif; ?>
</section>

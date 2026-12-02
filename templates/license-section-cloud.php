<?php
use AdelPos\License\Domain\CloudState;
use AdelPos\License\Http\View as V;

// Sección «ADEL POS Cloud» del detalle (contrato §11.5; etapa 6, Fase 6, y etapa 7, Fase 1): estado, hasta cuándo
// con su tolerancia, próximo corte, aviso si el plan dejó de incluirla, las acciones que aplican y el historial.
// Espera las variables de license-detail.php; la sección trae cloud_events, plan_includes_cloud y
// cloud_addon_price.
$cloudState = CloudState::of($license, $now);
$cloudSource = $license['cloud_source'];
$cloudUntil = $cloudSource === null ? '' : V::date($license['cloud_until'], $zone);
$cloudGraceEnd = CloudState::graceEnd($license);
$cloudGraceText = $cloudGraceEnd === null ? '' : V::date($cloudGraceEnd->format('Y-m-d H:i:s.u'), $zone);
$nextCut = $activated ? CloudState::nextCut($license, $now, $zone) : null;
$nextCutText = $nextCut === null ? '—' : V::date($nextCut->format('Y-m-d H:i:s.u'), $zone);
$type = $license['license_type'];
$planIncludes = (bool) $license['plan_includes_cloud'];
// Mientras la conserve por plan aunque su plan ya no la incluya, el agregado no se activa ni se cobra (contrato
// §11.5, C4).
$keptUntil = CloudState::keptByPlanUntil($license, $planIncludes);
$keptByPlan = $keptUntil !== null && $now < $keptUntil;
// Acciones que aplican (contrato §11.5): el agregado solo en una licencia activada y no revocada, nunca en una
// prueba ni en una suscripción cuyo plan la incluye o que la conserva por plan. Las que no aplican no se muestran.
$includedByPlan = $type === 'subscription' && $planIncludes;
$canSell = $canChange && $activated && $type !== 'trial' && !$includedByPlan && !$keptByPlan;
$canActivate = $canSell && $cloudSource !== 'addon';
$canPay = $canSell && $cloudSource === 'addon';
$canRemove = $canChange && $cloudSource === 'addon';
// El plan ya no la incluye y la licencia la conserva por plan: su renovación siguiente ya no la extiende.
$planStopped = $cloudSource === 'plan' && !$planIncludes;
$whyNot = '';
if (!$canSell && $cloudSource !== 'addon') {
	$whyNot = match (true) {
		$license['commercial_status'] !== 'issued' => 'La licencia está revocada: conserva lo que tenía al revocarse.',
		$type === 'trial' => 'Una prueba la tiene solo si su plan la incluye; nunca como agregado.',
		!$activated => 'El agregado se activa cuando la licencia ya está activada.',
		$includedByPlan => 'El plan de esta licencia ya la incluye.',
		$keptByPlan => CloudState::keptByPlanReason($keptUntil, $zone),
		default => '',
	};
}
$priceText = $license['cloud_addon_price'] === null ? 'sin precio en el catálogo' : V::money($license['cloud_addon_price']);
$causes = [
	'activation' => 'Activación',
	'renewal' => 'Renovación',
	'conversion' => 'Conversión',
	'plan_change' => 'Cambio de plan',
	'scheduled_change' => 'Cambio programado',
	'propagation' => 'Catálogo de planes',
	'addon_payment' => 'Pago del agregado',
	'addon_removal' => 'Agregado retirado',
];
$sources = ['plan' => 'Por plan', 'addon' => 'Agregado'];
// Cada evento del historial, ya en texto: qué lo causó, cómo quedó, quién, cuándo, el monto y el motivo.
$cloudHistory = [];
foreach ($license['cloud_events'] as $event) {
	$after = 'Sin la función';
	if ($event['after_source'] !== null) {
		$after = $sources[$event['after_source']] . ', hasta el ' . V::date($event['after_until'], $zone);
	}
	$meta = [$event['actor_name'] ?? 'Sistema', V::date($event['created_at'], $zone)];
	if ($event['amount'] !== null) {
		$meta[] = V::money($event['amount']);
	}
	if ($event['reason'] !== '') {
		$meta[] = $event['reason'];
	}
	$cloudHistory[] = [
		'title' => $causes[$event['cause']] ?? $event['cause'],
		'after' => $after,
		'meta' => implode(' · ', $meta),
	];
}
?>
<div class="row g-4">
	<div class="col-xl-6">
		<section class="panel form-panel h-100" aria-labelledby="cloud-title" data-testid="cloud-section">
			<h2 id="cloud-title">ADEL POS Cloud</h2>
			<p class="mb-3"><?= V::badge(CloudState::LABELS[$cloudState], CloudState::TONES[$cloudState]) ?></p>
			<dl class="detail-grid">
				<div>
					<dt>Hasta</dt>
					<dd data-testid="cloud-until"><?= V::escape($cloudUntil === '' ? '—' : $cloudUntil) ?></dd>
				</div>
				<div>
					<dt>Con tolerancia, hasta</dt>
					<dd><?= V::escape($cloudGraceText === '' ? '—' : $cloudGraceText) ?></dd>
				</div>
				<div>
					<dt>Próximo corte</dt>
					<dd data-testid="cloud-next-cut"><?= V::escape($nextCutText) ?></dd>
				</div>
				<div>
					<dt>Precio mensual del agregado</dt>
					<dd><?= V::escape($priceText) ?></dd>
				</div>
			</dl>
			<?php if ($planStopped): ?>
				<p class="alert alert-warning mt-3 mb-0" role="status" data-testid="cloud-plan-stopped">
					El plan de esta licencia ya no incluye ADEL POS Cloud. La conserva hasta el <?= V::escape($cloudUntil) ?>;
					su renovación siguiente ya no la extiende. Después, solo como agregado mensual.
				</p>
			<?php endif; ?>
			<?php if ($whyNot !== ''): ?>
				<p class="small text-secondary mt-3 mb-0" data-testid="cloud-why-not"><?= V::escape($whyNot) ?></p>
			<?php endif; ?>
			<?php if ($canActivate || $canPay || $canRemove): ?>
				<div class="d-flex flex-wrap gap-2 mt-3">
					<?php if ($canActivate): ?>
						<a class="btn btn-primary" href="<?= V::escape($licenseUrl) ?>/cloud">Activar agregado</a>
					<?php endif; ?>
					<?php if ($canPay): ?>
						<a class="btn btn-primary" href="<?= V::escape($licenseUrl) ?>/cloud">Registrar pago del agregado</a>
					<?php endif; ?>
					<?php if ($canRemove): ?>
						<a class="btn btn-outline-danger" href="<?= V::escape($licenseUrl) ?>/cloud-remove">Quitar agregado</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</section>
	</div>
	<div class="col-xl-6">
		<section class="panel form-panel h-100" aria-labelledby="cloud-history-title">
			<h2 id="cloud-history-title">Historial de ADEL POS Cloud</h2>
			<?php if ($cloudHistory === []): ?>
				<p class="text-secondary mb-0">Todavía no hay cambios.</p>
			<?php else: ?>
				<ol class="activity-list ms-0 mb-0" data-testid="cloud-history">
					<?php foreach ($cloudHistory as $entry): ?>
						<li>
							<strong><?= V::escape($entry['title']) ?></strong>
							<span><?= V::escape($entry['after']) ?></span>
							<small><?= V::escape($entry['meta']) ?></small>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</section>
	</div>
</div>

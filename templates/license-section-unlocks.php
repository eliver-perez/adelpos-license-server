<?php
use AdelPos\License\Http\View as V;

// Sección «Desbloqueos de hora» (contrato §9.3): cada desbloqueo generado para esta licencia, con quién y cuándo
// lo generó, para qué computadora, su motivo, su identificador y su vigencia, en la zona del cliente. El archivo
// firmado no se guarda: si se pierde, se genera otro.
$canUnlock = in_array('unlock', $actions, true);
$unlockUrl = $licenseUrl . '/unlock';
// Los instantes guardados están en UTC con formato fijo: compararlos como texto es comparar los instantes.
$nowSql = $now->format('Y-m-d H:i:s.u');
?>
<section class="panel" id="unlocks" aria-labelledby="unlocks-title">
	<div class="panel-heading">
		<div>
			<h2 id="unlocks-title">Desbloqueos de hora</h2>
			<p>
				Un desbloqueo hace que AD-EL POS vuelva a confiar en la hora del equipo cuando quedó adelantada. Solo
				sirve para la computadora activa, vence 24 horas después de generarse y no se guarda una copia: si el
				archivo se pierde, genera otro.
			</p>
		</div>
		<?php if ($canUnlock): ?>
			<a class="text-link" href="<?= V::escape($unlockUrl) ?>">Generar desbloqueo de hora →</a>
		<?php endif; ?>
	</div>
	<?php if (!$license['unlocks']): ?>
		<p class="empty-line">Esta licencia no tiene desbloqueos de hora.</p>
	<?php else: ?>
		<div class="table-responsive">
			<table class="table table-stack" data-testid="unlock-list">
				<thead>
					<tr>
						<th>Generado</th>
						<th>Computadora</th>
						<th>Motivo</th>
						<th>Vigencia</th>
						<th>Identificador</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($license['unlocks'] as $unlock): ?>
						<?php $unlockCurrent = $unlock['expires_at'] > $nowSql; ?>
						<tr>
							<td data-label="Generado">
								<?= V::escape(V::date($unlock['issued_at'], $zone)) ?>
								<small class="cell-sub">Por <?= V::escape($unlock['actor_name']) ?></small>
							</td>
							<td data-label="Computadora" class="mono" title="<?= V::escape($unlock['server_id_text']) ?>">
								<?= V::escape(V::shortId($unlock['server_id_text'])) ?>
							</td>
							<td data-label="Motivo"><?= V::escape($unlock['reason']) ?></td>
							<td data-label="Vigencia">
								<?= V::badge($unlockCurrent ? 'Vigente' : 'Vencido', $unlockCurrent ? 'green' : 'gray') ?>
								<small class="cell-sub">Hasta el <?= V::escape(V::date($unlock['expires_at'], $zone)) ?></small>
							</td>
							<td data-label="Identificador" class="mono"><?= V::escape($unlock['id_text']) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>

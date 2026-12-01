-- ADEL POS Cloud: catálogo, pagos del agregado, historial y aviso al cliente (etapa 6, Fase 3; contrato §11.5).
-- «plans.includes_cloud» dice si el plan incluye la función «cloud». Al empezar, ningún plan la incluye
-- (decisión 2 del propietario para la etapa 6): el propietario lo configura en el panel.
-- «products.cloud_addon_price» es el precio mensual único del agregado, en MXN, igual para todos los planes.
-- Al empezar queda vacío; vacío, el monto del agregado se escribe a mano.
-- Los pagos del agregado entran al registro de pagos de la licencia, de solo inserción, con su propio
-- concepto y plazo, «cloud_addon». No entran en la bonificación de un cambio de plan (§11.4): nunca son el
-- pago que cubre el periodo vigente de la licencia.
-- «license_cloud_events» es el historial de la función en cada licencia, de solo inserción: cada vez que se
-- activa, se paga, se renueva, se conserva sin extenderse, cambia de origen o se retira, con el estado de
-- antes y el de después, la operación que lo causó, quién (vacío si fue la tarea diaria) y su motivo.
-- La alerta «cloud_plan_removed» avisa, por licencia, que su plan dejó de incluir ADEL POS Cloud.
-- En una restricción CHECK un valor NULL cuenta como válido, por eso cada comparación de una
-- columna que admite NULL va precedida de IS NULL o IS NOT NULL.
-- Este archivo no debe contener punto y coma al final de una línea de comentario.
ALTER TABLE plans
	ADD COLUMN includes_cloud TINYINT(1) NOT NULL DEFAULT 0,
	ADD CONSTRAINT chk_plan_cloud CHECK (includes_cloud IN (0,1));
ALTER TABLE products
	ADD COLUMN cloud_addon_price DECIMAL(10,2) NULL,
	ADD CONSTRAINT chk_product_cloud_price CHECK (cloud_addon_price IS NULL OR cloud_addon_price>=0);
ALTER TABLE license_payments DROP CHECK chk_payment_concept;
ALTER TABLE license_payments DROP CHECK chk_payment_term;
ALTER TABLE license_payments
	ADD CONSTRAINT chk_payment_concept CHECK (
		concept IN ('issue','renewal','conversion','plan_change','maintenance','cloud_addon')
	),
	ADD CONSTRAINT chk_payment_term CHECK (
		(
			concept='maintenance'
			AND term='maintenance'
		)
		OR (
			concept='cloud_addon'
			AND term='cloud_addon'
		)
		OR (
			concept NOT IN ('maintenance','cloud_addon')
			AND term IN ('monthly','quarterly','semiannual','annual','perpetual','trial')
		)
	);
-- cause: la operación que cambió la función. «activation» (primera activación), «renewal», «conversion»,
-- «plan_change», «scheduled_change» (la tarea diaria o una operación posterior al instante), «propagation»
-- (el catálogo la agrega a un plan y se eligió aplicarlo a las existentes), «addon_payment» (activar el
-- agregado o registrar su pago) y «addon_removal» (retirarlo).
-- before_* es el estado anterior y after_* el nuevo; un estado vacío es «no la tiene».
CREATE TABLE license_cloud_events (
	event_id BINARY(16) PRIMARY KEY,
	license_id BINARY(16) NOT NULL,
	cause VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
	before_source VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NULL,
	before_until DATETIME(6) NULL,
	after_source VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NULL,
	after_until DATETIME(6) NULL,
	after_grace_days TINYINT UNSIGNED NULL,
	payment_id BINARY(16) NULL,
	admin_id BINARY(16) NULL,
	reason VARCHAR(500) NOT NULL DEFAULT '',
	created_at DATETIME(6) NOT NULL,
	INDEX ix_cloud_event_license (license_id,created_at),
	CONSTRAINT fk_cloud_event_license FOREIGN KEY (license_id) REFERENCES licenses(license_id),
	CONSTRAINT fk_cloud_event_payment FOREIGN KEY (payment_id,license_id)
		REFERENCES license_payments(payment_id,license_id),
	CONSTRAINT fk_cloud_event_admin FOREIGN KEY (admin_id) REFERENCES admin_users(id),
	CONSTRAINT chk_cloud_event_cause CHECK (
		cause IN (
			'activation',
			'renewal',
			'conversion',
			'plan_change',
			'scheduled_change',
			'propagation',
			'addon_payment',
			'addon_removal'
		)
	),
	CONSTRAINT chk_cloud_event_state CHECK (
		(before_source IS NULL OR before_source IN ('plan','addon'))
		AND (after_source IS NULL OR after_source IN ('plan','addon'))
		AND ((before_source IS NULL) = (before_until IS NULL))
		AND ((after_source IS NULL) = (after_until IS NULL))
		AND ((after_source IS NULL) = (after_grace_days IS NULL))
	),
	CONSTRAINT chk_cloud_event_payment CHECK (payment_id IS NULL OR cause='addon_payment'),
	CONSTRAINT chk_cloud_event_removal CHECK (
		cause<>'addon_removal'
		OR (
			before_source='addon'
			AND after_source IS NULL
			AND admin_id IS NOT NULL
			AND reason<>''
		)
	)
) ENGINE=InnoDB;
ALTER TABLE license_alerts DROP CHECK chk_alert_type;
ALTER TABLE license_alerts
	ADD CONSTRAINT chk_alert_type CHECK (
		alert_type IN ('transfer_blocked','frequent_transfers','cloud_plan_removed')
	);

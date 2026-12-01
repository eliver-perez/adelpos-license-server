-- Funciones de la licencia y sus condiciones (etapa 6, Fase 2; contrato V1.1, §4 y §4.1).
-- En V1.1 la única función definida es «cloud» (ADEL POS Cloud). Su estado vive en la licencia, porque
-- es de la licencia y no de la activación: una transferencia la conserva, igual que las fechas.
-- cloud_source es «plan» (la incluye el plan) o «addon» (agregado mensual pagado aparte).
-- cloud_until es el instante exclusivo hasta el que vale, y cloud_grace_days su tolerancia (0 a 30).
-- cloud_anchor_day y cloud_anchor_local_time son el ancla de los cortes del agregado de una perpetua
-- (el día y la hora local de su primer pago). En una suscripción los cortes son los de la licencia, así
-- que el agregado no guarda ancla. Sin función, las cinco columnas quedan vacías.
-- Una perpetua nunca la tiene por plan y una prueba nunca como agregado (contrato §11.5).
-- Cada firma lee estas columnas y firma «features» y «feature_terms» con las mismas claves.
-- En una restricción CHECK un valor NULL cuenta como válido, por eso cada comparación de una
-- columna que admite NULL va precedida de IS NULL o IS NOT NULL.
-- Este archivo no debe contener punto y coma al final de una línea de comentario.
ALTER TABLE licenses
	ADD COLUMN cloud_source VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NULL,
	ADD COLUMN cloud_until DATETIME(6) NULL,
	ADD COLUMN cloud_grace_days TINYINT UNSIGNED NULL,
	ADD COLUMN cloud_anchor_day TINYINT UNSIGNED NULL,
	ADD COLUMN cloud_anchor_local_time CHAR(15) CHARACTER SET ascii COLLATE ascii_bin NULL,
	ADD CONSTRAINT chk_license_cloud CHECK (
		(
			cloud_source IS NULL
			AND cloud_until IS NULL
			AND cloud_grace_days IS NULL
			AND cloud_anchor_day IS NULL
			AND cloud_anchor_local_time IS NULL
		)
		OR (
			cloud_source IS NOT NULL
			AND cloud_source IN ('plan','addon')
			AND cloud_until IS NOT NULL
			AND cloud_grace_days IS NOT NULL
			AND cloud_grace_days<=30
			AND (cloud_source<>'plan' OR license_type<>'perpetual')
			AND (cloud_source<>'addon' OR license_type<>'trial')
			AND (
				(
					cloud_anchor_day IS NULL
					AND cloud_anchor_local_time IS NULL
				)
				OR (
					cloud_source='addon'
					AND cloud_anchor_day IS NOT NULL
					AND cloud_anchor_day BETWEEN 1 AND 31
					AND cloud_anchor_local_time IS NOT NULL
				)
			)
		)
	);

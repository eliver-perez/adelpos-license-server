-- Desbloqueos de hora (etapa 6, Fase 4; contrato V1.1, §9.3).
-- Un desbloqueo es un archivo «.unlock» firmado con la llave activa del entorno, para una activación vigente.
-- Lo genera el panel con un motivo y nueva autenticación, y vence 24 horas después de firmarse.
-- Esta tabla es el registro de cada uno: quién lo generó, cuándo, para qué activación, con qué llave, su
-- vigencia y su motivo. No guarda el archivo firmado: si se pierde, se genera otro.
-- Es de solo inserción: la cuenta de la aplicación solo tiene SELECT e INSERT.
-- Un formulario del panel genera a lo sumo un desbloqueo («operation_id» único).
-- La activación es de esa misma licencia, y la llave y su entorno son los de una llave registrada.
-- La vigencia es exacta: «expires_at» es «issued_at» más 24 horas, en UTC.
-- Este archivo no debe contener punto y coma al final de una línea de comentario.
CREATE TABLE license_unlocks (
	unlock_id BINARY(16) PRIMARY KEY,
	license_id BINARY(16) NOT NULL,
	activation_id BINARY(16) NOT NULL,
	operation_id BINARY(16) NOT NULL,
	kid VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
	environment VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
	issued_at DATETIME(6) NOT NULL,
	expires_at DATETIME(6) NOT NULL,
	reason VARCHAR(500) NOT NULL,
	admin_id BINARY(16) NOT NULL,
	UNIQUE KEY uq_unlock_operation(operation_id),
	INDEX ix_unlock_license(license_id,issued_at),
	INDEX ix_unlock_activation(activation_id,license_id),
	CONSTRAINT fk_unlock_activation
		FOREIGN KEY (activation_id,license_id) REFERENCES activations(activation_id,license_id),
	CONSTRAINT fk_unlock_operation FOREIGN KEY (operation_id) REFERENCES admin_operations(operation_id),
	CONSTRAINT fk_unlock_key FOREIGN KEY (kid,environment) REFERENCES signing_keys(kid,environment),
	CONSTRAINT fk_unlock_admin FOREIGN KEY (admin_id) REFERENCES admin_users(id),
	CONSTRAINT chk_unlock_validity CHECK (expires_at=issued_at + INTERVAL 24 HOUR),
	CONSTRAINT chk_unlock_reason CHECK (TRIM(reason)<>'')
) ENGINE=InnoDB;

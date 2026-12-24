BEGIN;

UPDATE usuario
SET correo = 'sin-correo-' || id_usuario || '@usuarios.invalid'
WHERE correo IS NULL OR btrim(correo) = '';

ALTER TABLE usuario ALTER COLUMN correo SET NOT NULL;

CREATE TABLE IF NOT EXISTS codigo_verificacion (
    id_codigo         SERIAL PRIMARY KEY,
    id_usuario        INTEGER NOT NULL,
    codigo_hash       CHAR(64) NOT NULL,
    fecha_emision     TIMESTAMP NOT NULL,
    fecha_vencimiento TIMESTAMP NOT NULL,
    estado            VARCHAR(20) NOT NULL DEFAULT 'VIGENTE',
    intentos_fallidos SMALLINT NOT NULL DEFAULT 0
);

ALTER TABLE codigo_verificacion DROP CONSTRAINT IF EXISTS codigo_verificacion_estado_check;
ALTER TABLE codigo_verificacion
    ADD CONSTRAINT codigo_verificacion_estado_check
    CHECK (estado IN ('VIGENTE', 'USADO', 'CADUCADO', 'INVALIDADO'));

ALTER TABLE codigo_verificacion DROP CONSTRAINT IF EXISTS codigo_verificacion_usuario_fk;
ALTER TABLE codigo_verificacion
    ADD CONSTRAINT codigo_verificacion_usuario_fk
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE;

CREATE INDEX IF NOT EXISTS codigo_verificacion_usuario_estado_idx
    ON codigo_verificacion (id_usuario, estado);

CREATE UNIQUE INDEX IF NOT EXISTS codigo_verificacion_vigente_unico
    ON codigo_verificacion (id_usuario) WHERE estado = 'VIGENTE';

INSERT INTO migrations (migration, batch)
SELECT '2026_11_29_000001_recuperacion_contrasena',
       COALESCE((SELECT MAX(batch) FROM migrations), 0) + 1
WHERE NOT EXISTS (
    SELECT 1
    FROM migrations
    WHERE migration = '2026_11_29_000001_recuperacion_contrasena'
);

COMMIT;

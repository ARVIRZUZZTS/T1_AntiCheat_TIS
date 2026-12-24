-- 008_correcciones_finales.sql
--
-- Cambios de base de las correcciones de Valery (30/11 al 08/12), para
-- aplicar en el servidor sin terminal. Es lo mismo que hacen estas
-- migraciones (en Supabase ya estan aplicadas):
--   2026_11_30_100000_borrar_auxiliares_eliminados_sin_historial
--   2026_11_30_100001_permitir_letras_en_grupo_de_curso
--   2026_12_08_000001_confirmar_incidencias_registradas_por_docentes
--
-- Se puede correr mas de una vez sin problema. Correlo en phpPgAdmin,
-- pestana SQL, con "Paginar resultados" desmarcado, DESPUES de que la base
-- tenga las tablas de materias y grupos (migracion 2026_11_28_000002).

BEGIN;

-- 1. El grupo del curso acepta letras y numeros (1, 1A, JJ), hasta 4.
ALTER TABLE curso DROP CONSTRAINT IF EXISTS curso_numero_grupo_check;
ALTER TABLE curso ALTER COLUMN numero_grupo TYPE varchar(4) USING numero_grupo::text;
ALTER TABLE curso ADD CONSTRAINT curso_numero_grupo_check
    CHECK (numero_grupo IS NULL OR numero_grupo ~ '^[A-Z0-9]{1,4}$');

-- 2. Eliminar auxiliar ahora borra la cuenta: se borran los auxiliares que
--    quedaron como 'eliminada' sin historial (con historial se dejan).
DROP TABLE IF EXISTS auxiliares_a_borrar;
CREATE TEMP TABLE auxiliares_a_borrar ON COMMIT DROP AS
SELECT DISTINCT u.id_usuario
FROM usuario u
JOIN rol_usuario ru ON ru.id_usuario = u.id_usuario
JOIN rol r ON r.id_rol = ru.id_rol AND r.nombre_rol = 'auxiliar'
WHERE u.estado_cuenta = 'eliminada'
  AND NOT EXISTS (SELECT 1 FROM auxiliar_curso WHERE id_auxiliar = u.id_usuario)
  AND NOT EXISTS (SELECT 1 FROM auxiliar_examen WHERE id_auxiliar = u.id_usuario)
  AND NOT EXISTS (SELECT 1 FROM registro_asistencia WHERE id_registrador = u.id_usuario)
  AND NOT EXISTS (SELECT 1 FROM central_riesgo WHERE id_registrador = u.id_usuario)
  AND NOT EXISTS (SELECT 1 FROM estudiante_examen WHERE modificado_por = u.id_usuario);

DELETE FROM rol_usuario WHERE id_usuario IN (SELECT id_usuario FROM auxiliares_a_borrar);
DELETE FROM sessions WHERE user_id IN (SELECT id_usuario FROM auxiliares_a_borrar);
DELETE FROM usuario WHERE id_usuario IN (SELECT id_usuario FROM auxiliares_a_borrar);

-- 3. Lo que un docente registraba desde Ingreso quedaba como 'sospechoso':
--    se confirma (tramposo) y se borran los avisos "Posible tramposo" ligados.
DROP TABLE IF EXISTS incidencias_de_docentes;
CREATE TEMP TABLE incidencias_de_docentes ON COMMIT DROP AS
SELECT cr.id_registro
FROM central_riesgo cr
WHERE cr.tipo_infraccion = 'sospechoso'
  AND EXISTS (SELECT 1 FROM rol_usuario ru JOIN rol r ON r.id_rol = ru.id_rol
              WHERE ru.id_usuario = cr.id_registrador AND r.nombre_rol = 'docente');

DELETE FROM notificacion_docente
WHERE tipo = 'posible_tramposo'
  AND id_central_riesgo IN (SELECT id_registro FROM incidencias_de_docentes);

UPDATE central_riesgo SET tipo_infraccion = 'tramposo'
WHERE id_registro IN (SELECT id_registro FROM incidencias_de_docentes);

COMMIT;

-- 007_crear_administrador.sql
--
-- Crea la cuenta de administrador protegida en el servidor, que no tiene
-- terminal para correr `php artisan admin:crear`. Hace lo mismo que el
-- comando: usuario con rol administrador, habilitado, protegido (no se puede
-- deshabilitar ni eliminar desde el sistema) y sin correo propio.
--
-- Antes de correrlo:
--   1. En tu PC, genera el hash de la contrasena que quieras darle:
--        php -r "echo password_hash('TU_CONTRASENA', PASSWORD_BCRYPT), PHP_EOL;"
--   2. Reemplaza __HASH__ (abajo, una sola vez) por ese resultado; empieza
--      con $2y$. Si no lo reemplazas, el script no crea nada.
--   3. Si quieres otro nombre de usuario, reemplaza las tres apariciones de
--      'admin'.
--   4. Correlo en phpPgAdmin, pestana SQL, con "Paginar resultados" desmarcado.
--
-- Si ya existe un usuario con ese nombre, no crea otro. Para cambiarle la
-- contrasena despues: UPDATE usuario SET password = '<nuevo hash>'
--                     WHERE nombre_usuario = 'admin';

BEGIN;

INSERT INTO usuario (id_usuario, cod_sis, nombre_usuario, correo, nombre, apellido,
                     password, estado_cuenta, es_protegido, fecha_creacion)
SELECT n.id, 'admin', 'admin', 'sin-correo-' || n.id || '@usuarios.invalid', NULL, '',
       '__HASH__', 'habilitada', true, now()
FROM (SELECT COALESCE(MAX(id_usuario), 0) + 1 AS id FROM usuario) n
WHERE '__HASH__' LIKE '$2%'
  AND NOT EXISTS (SELECT 1 FROM usuario WHERE lower(btrim(nombre_usuario)) = 'admin');

INSERT INTO rol_usuario (id_usuario, id_rol)
SELECT u.id_usuario, r.id_rol
FROM usuario u
JOIN rol r ON r.nombre_rol = 'administrador'
WHERE lower(btrim(u.nombre_usuario)) = 'admin'
  AND NOT EXISTS (SELECT 1 FROM rol_usuario ru WHERE ru.id_usuario = u.id_usuario AND ru.id_rol = r.id_rol);

COMMIT;

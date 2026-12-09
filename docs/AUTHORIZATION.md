# Autenticación y autorización

CoopLibre separa deliberadamente la identidad web moderna del esquema histórico. La demo pública contiene **una sola cuenta ficticia**; una instalación migrada conserva los usuarios, grupos y acciones activos de la base de la cooperativa.

## Demo pública

- Usuario: `demo`
- Contraseña: `cooplibre-demo`
- Rol: Administración de demostración.
- Datos: exclusivamente sintéticos.

Esta cuenta se crea con el `DatabaseSeeder`. No se incluyen nombres de usuario, hashes ni contraseñas procedentes de instalaciones reales.

## Primer ingreso de un usuario migrado

1. El servidor busca el nombre en `USUARIOS` y exige `ESTADO = 1`.
2. La clave histórica se valida una única vez contra el hash MD5 heredado.
3. Si coincide, se crea la identidad web vinculada mediante `legacy_user_id` y la contraseña se almacena con el algoritmo moderno configurado por Laravel.
4. Se regenera la sesión y se registra `auth.login` en la auditoría sin guardar la contraseña ni su hash.
5. Los siguientes ingresos usan exclusivamente el hash moderno de la identidad web.

El esquema histórico se conserva como evidencia de migración; CoopLibre no vuelve a escribir su columna `CLAVE`. Este puente permite una transición gradual, pero el administrador debe impulsar el cambio de contraseñas después de la puesta en marcha.

## Permisos heredados

La autorización se comprueba en el servidor. No depende de ocultar botones:

- `USUARIOS_GRUPOS` determina los grupos activos del usuario.
- `GRUPOS_ACCIONES` enlaza esos grupos con acciones.
- `GRUPOS` y `ACCIONES` también deben estar activos.
- `config/cooplibre.php` contiene el mapeo explícito entre permisos web y nombres de acciones históricas.

El recorrido muestra la instantánea de grupos y acciones utilizada para decidir cada operación. Las instalaciones deben revisar el mapeo durante la migración, porque agregar una nueva ruta web nunca debe conceder permisos implícitos.

## Controles incluidos

- consultas parametrizadas;
- regeneración de sesión tras autenticar;
- protección CSRF;
- límite de cinco intentos de ingreso por minuto;
- mensajes de error que no revelan si existe el usuario;
- comprobación de permisos en middleware;
- auditoría sin secretos;
- pruebas de acceso permitido y denegado.


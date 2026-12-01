# Despliegue de Quiropracticly

## 1. Base de datos

1. Crea la base en phpMyAdmin (o desde el panel del hosting) con cotejamiento `utf8mb4_unicode_ci`.
2. Selecciónala e **importa `quiropracticly.sql`** (ya no trae `CREATE DATABASE` ni `USE`).
3. Si ya tenías la base de antes en WAMP, en vez de reimportar ejecuta una vez
   `documentaion/base_datos/03_migracion_pacientes.sql`.

> `documentaion/base_datos/01_estructura.sql` y `02_datos_iniciales.sql` son de un modelo
> anterior (tablas `Usuario`, `Paciente`…) que **la aplicación no usa**. No los importes.

## 2. Credenciales

Copia `config/database.example.php` como `config/database.php` y pon los datos de tu base
(en el hosting: los que da el panel; el nombre de base y usuario suelen llevar prefijo).
Ese archivo está en `.gitignore`. También puedes usar variables de entorno
`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.

## 3. Cuentas y registro

Abre `/register.php`:

- **La primera cuenta** que se crea queda como *Administrador*, sin código. Hazla tú
  inmediatamente después de subir el sitio, antes de compartir la URL.
- **Las siguientes** exigen el `codigo_registro` que pongas en `config/database.php`
  (o la variable de entorno `REGISTRO_CODIGO`) y quedan como *Recepcionista*.
  Con el código vacío el registro queda cerrado.

(Alternativa sin navegador: `php scripts/crear_usuario.php "Nombre" "Apellidos" correo@dominio.com`.)

## 4. Subir al servidor

Sube todo el contenido (incluye los `.htaccess`, son archivos ocultos). Requisitos: PHP 7.4+
con `pdo_mysql`, y MySQL 5.7+/8 o MariaDB 10.3+. Activa HTTPS en el hosting.

Comprueba que **estas URLs den 403/404**: `/config/database.php`, `/includes/db.php`,
`/quiropracticly.sql`, `/inicio.html`. Si dan contenido, tu servidor no usa Apache/.htaccess
(Nginx, por ejemplo): bloquea esas rutas en su configuración o saca `config/` e `includes/`
fuera de la carpeta pública.

## 5. Si algo falla

Los errores técnicos no se muestran en pantalla: están en el log de PHP del servidor
(en cPanel: "Errores"/`error_log`). Mensajes comunes: *No se pudo conectar con la base de datos*
(revisa `config/database.php`), *Tu sesión expiró* (vuelve a iniciar sesión).

# Despliegue de Quiropracticly

La aplicación usa un frontend estático en Vercel y una API PHP con MySQL en Clever Cloud. No hay login ni cuentas de aplicación. La base de datos conserva sus tablas, incluidas `usuarios`, `roles` y `permisos`.

## Clever Cloud: PHP y MySQL

1. Crea una aplicación PHP y un add-on MySQL en Clever Cloud, y vincula el add-on con la aplicación.
2. Importa `quiropracticly.sql` en esa base si aún no contiene el esquema. No reimportes sobre datos que quieras conservar.
3. Al vincular el add-on, Clever Cloud proporciona `MYSQL_ADDON_HOST`, `MYSQL_ADDON_PORT`, `MYSQL_ADDON_DB`, `MYSQL_ADDON_USER` y `MYSQL_ADDON_PASSWORD`. `includes/db.php` las usa automáticamente. No guardes esos valores en el repositorio ni en `config.js`.
4. En las variables de entorno de la app PHP configura:

   - `APP_ENV=production`
   - `CORS_ALLOWED_ORIGINS=https://TU-PROYECTO.vercel.app`

   Agrega dominios adicionales separados por comas, sin barra final. Para previews de Vercel usa los orígenes concretos que necesites autorizar.
5. Habilita HTTPS para la app PHP y comprueba que `pdo_mysql` esté disponible.
6. Publica el contenido PHP en Clever Cloud. El directorio `api/` debe quedar accesible bajo la URL de esa app.

Las variables opcionales `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` tienen precedencia sobre las variables `MYSQL_ADDON_*`. Para esta configuración usa las variables inyectadas por el add-on; no dupliques credenciales.

## Vercel: frontend estático

1. En [config.js](config.js), configura `apiBaseUrl` con la URL HTTPS de la aplicación Clever Cloud y `/` al final, por ejemplo `https://mi-backend.cleverapps.io/`. La URL es pública y no debe incluir secretos.
2. Importa el repositorio en Vercel como proyecto estático. Usa el directorio raíz como Root Directory, preset `Other` y sin comando de build; el archivo `index.html` está en la raíz. `.vercelignore` excluye el código PHP, el SQL y los archivos internos para que solo se publique la interfaz.
3. En Clever Cloud, autoriza con `CORS_ALLOWED_ORIGINS` el dominio asignado por Vercel, exactamente como aparece en el navegador.

El frontend se sirve desde `index.html`; el backend conserva las rutas `api/pacientes/`, `api/citas/`, `api/tratamientos/` y `api/casos/`.

## WAMP local

1. Conserva `config.js` con `apiBaseUrl` vacío si sirves tanto la página como PHP desde WAMP bajo el mismo origen.
2. Configura MySQL local en `config/database.php` (copia `config/database.example.php`) o define las variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`. El archivo local está ignorado por Git.
3. Abre `http://localhost/2026-III-Quiropracticly/`.

Si sirves el frontend local con un servidor estático en otro origen, establece temporalmente en el backend `CORS_ALLOWED_ORIGINS` con ese origen, por ejemplo `http://localhost:5500`.

## Comprobación manual

1. Abre la página raíz de Vercel y confirma que carga directamente sin login.
2. En herramientas de desarrollador, pestaña Network, confirma que las solicitudes `GET` a `api/*/listar.php` apuntan a Clever Cloud y devuelven JSON.
3. Crea, actualiza y elimina un registro de prueba en pacientes, citas, tratamientos y casos; confirma que las operaciones permanecen disponibles.
4. Comprueba en la pestaña Network que peticiones `OPTIONS` reciben `204` y que una página con un origen no autorizado recibe un rechazo CORS.
5. Repite en WAMP y confirma que las rutas API se resuelven en el mismo origen.

## Alcance y seguridad

La API no autentica ni autoriza usuarios. CORS limita qué páginas web pueden leer respuestas desde un navegador, pero no impide que alguien llame directamente a la API con otra herramienta. Las operaciones de escritura y borrado quedan expuestas a cualquier cliente que alcance el backend. Usa solo datos ficticios de demostración; no almacenes datos personales ni información médica real. Para un sistema real habría que restaurar autenticación, autorización y controles de abuso.

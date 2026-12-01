<?php
/*
 * Genera el INSERT de un usuario con la contraseña ya cifrada.
 * Solo funciona desde la línea de comandos (no desde el navegador).
 *
 *   php scripts/crear_usuario.php "Nombre" "Apellidos" correo@dominio.com
 *
 * Pega el SQL resultante en phpMyAdmin (pestaña SQL) de tu base de datos.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc < 4) {
    fwrite(STDERR, "Uso: php scripts/crear_usuario.php \"Nombre\" \"Apellidos\" correo@dominio.com\n");
    exit(1);
}

[, $nombre, $apellidos, $correo] = $argv;

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Correo no válido.\n");
    exit(1);
}

fwrite(STDOUT, "Contraseña (mínimo 10 caracteres): ");
$password = trim((string) fgets(STDIN));

if (strlen($password) < 10) {
    fwrite(STDERR, "La contraseña es demasiado corta.\n");
    exit(1);
}

$esc = static function (string $v): string {
    return "'" . str_replace(["\\", "'"], ["\\\\", "''"], $v) . "'";
};

$hash = password_hash($password, PASSWORD_DEFAULT);

echo "\n-- Copia y ejecuta en phpMyAdmin:\n";
echo "INSERT INTO usuarios (nombre, apellidos, correo, password_hash)\n";
echo "VALUES (" . $esc($nombre) . ", " . $esc($apellidos) . ", " . $esc($correo) . ", " . $esc($hash) . ");\n\n";
echo "INSERT INTO usuario_roles (id_usuario, id_rol)\n";
echo "SELECT u.id_usuario, r.id_rol FROM usuarios u, roles r\n";
echo "WHERE u.correo = " . $esc($correo) . " AND r.nombre = 'Administrador';\n";

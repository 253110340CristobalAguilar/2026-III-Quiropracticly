<?php
/*
 * Sesiones y autenticación.
 * Usa la tabla `usuarios` (password_hash con password_hash()/password_verify()).
 */

require_once __DIR__ . '/db.php';

const SESION_NOMBRE = 'QUIRO_SID';
const SESION_INACTIVIDAD_MAX = 7200; // 2 horas

function es_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function sesion_iniciar(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(SESION_NOMBRE);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => es_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $ahora = time();
    if (isset($_SESSION['ultimo_acceso'])
        && $ahora - (int) $_SESSION['ultimo_acceso'] > SESION_INACTIVIDAD_MAX) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['ultimo_acceso'] = $ahora;
}

/** Datos del usuario con sesión activa o null. */
function usuario_actual(): ?array
{
    sesion_iniciar();
    return (isset($_SESSION['usuario']) && is_array($_SESSION['usuario']))
        ? $_SESSION['usuario']
        : null;
}

/** Para páginas HTML: redirige al login si no hay sesión. */
function auth_requerir_pagina(): array
{
    $usuario = usuario_actual();
    if (!$usuario) {
        header('Location: login.php');
        exit;
    }
    return $usuario;
}

/** Valida credenciales. Devuelve true y abre sesión si son correctas. */
function auth_iniciar_sesion(string $correo, string $password): bool
{
    sesion_iniciar();

    $u = db_uno(
        'SELECT id_usuario, nombre, apellidos, password_hash, activo
           FROM usuarios WHERE correo = ? LIMIT 1',
        [$correo]
    );

    // Se verifica siempre un hash para que el tiempo de respuesta no
    // revele si el correo existe.
    $hash   = $u['password_hash'] ?? password_hash('relleno-tiempo', PASSWORD_DEFAULT);
    $valida = password_verify($password, $hash);

    if (!$u || !$valida || !(int) $u['activo']) {
        usleep(400000);
        return false;
    }

    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        db_actualizar(
            'usuarios',
            ['password_hash' => password_hash($password, PASSWORD_DEFAULT)],
            'id_usuario',
            $u['id_usuario']
        );
    }

    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $u['id_usuario'],
        'nombre' => trim($u['nombre'] . ' ' . $u['apellidos']),
    ];
    return true;
}

function auth_cerrar_sesion(): void
{
    sesion_iniciar();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---- Token CSRF para los formularios HTML (login / logout) ---- */

function csrf_token(): string
{
    sesion_iniciar();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido($token): bool
{
    sesion_iniciar();
    return !empty($_SESSION['csrf']) && is_string($token)
        && hash_equals($_SESSION['csrf'], $token);
}

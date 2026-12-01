<?php
/*
 * Registro de cuentas.
 *  - La PRIMERA cuenta de la base queda como Administrador (sin código).
 *  - Las siguientes exigen el "codigo_registro" de config/database.php
 *    y reciben el rol Recepcionista (el de menos privilegios).
 *  - Sin código configurado, el registro queda cerrado.
 */

require_once __DIR__ . '/includes/auth.php';

sesion_iniciar();

if (usuario_actual()) {
    header('Location: index.php');
    exit;
}

$error   = '';
$valores = ['nombre' => '', 'apellidos' => '', 'correo' => ''];

try {
    $esPrimero = ((int) db_valor('SELECT COUNT(*) FROM usuarios')) === 0;
} catch (Throwable $e) {
    error_log('[Quiropracticly] Registro: ' . $e->getMessage());
    $esPrimero = false;
    $error = 'No se pudo conectar con la base de datos.';
}

$codigoConfig    = (string) (db_config()['codigo_registro'] ?? '');
$registroAbierto = $esPrimero || $codigoConfig !== '';

if ($error === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $valores['nombre']    = trim((string) ($_POST['nombre'] ?? ''));
    $valores['apellidos'] = trim((string) ($_POST['apellidos'] ?? ''));
    $valores['correo']    = trim((string) ($_POST['correo'] ?? ''));
    $password  = (string) ($_POST['password'] ?? '');
    $confirmar = (string) ($_POST['confirmar'] ?? '');
    $codigo    = (string) ($_POST['codigo'] ?? '');

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $error = 'La sesión del formulario expiró. Inténtalo de nuevo.';
    } elseif (!$registroAbierto) {
        $error = 'El registro está cerrado. Pide a un administrador que te dé acceso.';
    } elseif ($valores['nombre'] === '' || $valores['apellidos'] === '') {
        $error = 'Escribe tu nombre y apellidos.';
    } elseif (!filter_var($valores['correo'], FILTER_VALIDATE_EMAIL) || strlen($valores['correo']) > 150) {
        $error = 'Escribe un correo válido.';
    } elseif (strlen($password) < 10) {
        $error = 'La contraseña debe tener al menos 10 caracteres.';
    } elseif ($password !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (!$esPrimero && !hash_equals($codigoConfig, $codigo)) {
        usleep(400000);
        $error = 'El código de registro no es correcto.';
    } else {
        try {
            db_transaccion(function () use ($valores, $password) {
                // Se vuelve a comprobar dentro de la transacción: dos personas
                // registrándose a la vez no pueden ser ambas "primer usuario".
                $primero = ((int) db_valor('SELECT COUNT(*) FROM usuarios FOR UPDATE')) === 0;

                $idRol = db_valor(
                    'SELECT id_rol FROM roles WHERE nombre = ?',
                    [$primero ? 'Administrador' : 'Recepcionista']
                );
                if (!$idRol) {
                    throw new RuntimeException('Faltan los roles. ¿Importaste quiropracticly.sql completo?');
                }

                $idUsuario = db_insertar('usuarios', [
                    'nombre'        => $valores['nombre'],
                    'apellidos'     => $valores['apellidos'],
                    'correo'        => $valores['correo'],
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                db_insertar('usuario_roles', ['id_usuario' => $idUsuario, 'id_rol' => $idRol]);
            });

            if (auth_iniciar_sesion($valores['correo'], $password)) {
                header('Location: index.php');
                exit;
            }
            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $error = 'Ese correo ya está registrado.';
            } else {
                error_log('[Quiropracticly] Registro: ' . $e->getMessage());
                $error = 'No se pudo crear la cuenta. Inténtalo más tarde.';
            }
        } catch (Throwable $e) {
            error_log('[Quiropracticly] Registro: ' . $e->getMessage());
            $error = 'No se pudo crear la cuenta. Inténtalo más tarde.';
        }
    }
}

function h(string $t): string
{
    return htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiropracticly | Crear cuenta</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="estilo.css">
</head>
<body class="login-page">
    <main class="login-card">
        <img class="login-logo" src="img/LOGO.png" alt="Logo de Quiropracticly">
        <h1>Crear cuenta</h1>
        <p class="login-sub">
            <?= $esPrimero
                ? 'Será la cuenta de administrador del sistema.'
                : 'Necesitas el código de registro de tu equipo.' ?>
        </p>

        <?php if ($error !== ''): ?>
            <p class="login-error" role="alert"><?= h($error) ?></p>
        <?php endif; ?>

        <?php if ($registroAbierto): ?>
        <form method="post" action="register.php" autocomplete="on">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <label>Nombre
                <input type="text" name="nombre" required maxlength="100" autocomplete="given-name" value="<?= h($valores['nombre']) ?>">
            </label>
            <label>Apellidos
                <input type="text" name="apellidos" required maxlength="150" autocomplete="family-name" value="<?= h($valores['apellidos']) ?>">
            </label>
            <label>Correo
                <input type="email" name="correo" required maxlength="150" autocomplete="username" value="<?= h($valores['correo']) ?>">
            </label>
            <label>Contraseña (mínimo 10 caracteres)
                <input type="password" name="password" required minlength="10" autocomplete="new-password">
            </label>
            <label>Confirmar contraseña
                <input type="password" name="confirmar" required minlength="10" autocomplete="new-password">
            </label>
            <?php if (!$esPrimero): ?>
            <label>Código de registro
                <input type="password" name="codigo" required autocomplete="off">
            </label>
            <?php endif; ?>
            <button type="submit" class="login-btn">Crear cuenta</button>
        </form>
        <?php elseif ($error === ''): ?>
            <p class="login-error" role="alert">El registro está cerrado. Pide a un administrador que te dé acceso.</p>
        <?php endif; ?>

        <p class="login-sub login-alt">¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
    </main>
</body>
</html>

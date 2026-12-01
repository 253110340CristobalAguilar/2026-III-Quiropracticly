<?php

require_once __DIR__ . '/includes/auth.php';

sesion_iniciar();

if (usuario_actual()) {
    header('Location: index.php');
    exit;
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $correo   = trim((string) ($_POST['correo'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $error = 'La sesión del formulario expiró. Inténtalo de nuevo.';
    } else {
        try {
            if (auth_iniciar_sesion($correo, $password)) {
                header('Location: index.php');
                exit;
            }
            $error = 'Correo o contraseña incorrectos.';
        } catch (Throwable $e) {
            error_log('[Quiropracticly] Login: ' . $e->getMessage());
            $error = 'No se pudo iniciar sesión. Inténtalo más tarde.';
        }
    }
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiropracticly | Iniciar sesión</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="estilo.css">
</head>
<body class="login-page">
    <main class="login-card">
        <img class="login-logo" src="img/LOGO.png" alt="Logo de Quiropracticly">
        <h1>Quiropracticly</h1>
        <p class="login-sub">Inicia sesión para continuar</p>

        <?php if ($error !== ''): ?>
            <p class="login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="login.php" autocomplete="on">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <label>Correo
                <input type="email" name="correo" required autofocus autocomplete="username"
                       value="<?= htmlspecialchars($_POST['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label>Contraseña
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button type="submit" class="login-btn">Entrar</button>
        </form>

        <p class="login-sub login-alt">¿No tienes cuenta? <a href="register.php">Crear cuenta</a></p>
    </main>
</body>
</html>

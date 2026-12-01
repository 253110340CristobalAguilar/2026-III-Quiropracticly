<?php

require_once __DIR__ . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_valido($_POST['csrf'] ?? null)) {
    auth_cerrar_sesion();
}

header('Location: login.php');
exit;

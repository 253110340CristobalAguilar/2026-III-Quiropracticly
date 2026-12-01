<?php

require_once __DIR__ . '/includes/auth.php';

try {
    $usuario = auth_requerir_pagina();
} catch (Throwable $e) {
    error_log('[Quiropracticly] ' . $e->getMessage());
    http_response_code(500);
    exit('Error interno del servidor.');
}

$html = file_get_contents(__DIR__ . '/inicio.html');

$html = str_replace(
    ['{{USUARIO}}', '{{CSRF}}'],
    [
        htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8'),
        htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'),
    ],
    $html
);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
echo $html;

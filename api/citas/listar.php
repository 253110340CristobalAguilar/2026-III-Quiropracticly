<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('GET');

$citas = db_todos("
    SELECT
        c.id_cita AS id,
        c.id_paciente AS pacienteId,
        DATE_FORMAT(c.fecha_hora, '%Y-%m-%d') AS fecha,
        TIME_FORMAT(c.fecha_hora, '%H:%i') AS hora,
        c.motivo AS tipo,
        c.estado
    FROM citas c
    ORDER BY c.fecha_hora ASC
");

api_ok(['citas' => $citas]);

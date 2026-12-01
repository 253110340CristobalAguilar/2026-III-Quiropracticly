<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('GET');

$tratamientos = db_todos("
    SELECT
        t.id_tratamiento AS id,
        t.id_paciente AS pacienteId,
        t.nombre,
        t.fecha_inicio AS fechaInicio,
        CASE
            WHEN t.sesiones_totales IS NULL
            THEN CAST(t.sesiones_completadas AS CHAR)
            ELSE CONCAT(t.sesiones_completadas, ' / ', t.sesiones_totales)
        END AS sesiones,
        t.estado
    FROM tratamientos t
    ORDER BY t.id_tratamiento DESC
");

api_ok(['tratamientos' => $tratamientos]);

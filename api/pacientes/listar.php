<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('GET');

$pacientes = db_todos("
    SELECT
        p.id_paciente AS id,
        p.folio,
        CONCAT_WS(' ', p.nombre, p.apellidos) AS nombre,
        TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad,
        p.fecha_nacimiento AS fechaNacimiento,
        COALESCE(p.fecha_inicio, DATE(p.fecha_creacion)) AS fechaInicio,
        p.telefono,
        p.estado,
        p.notas,
        p.correo,
        p.direccion,
        p.fotografia,
        COALESCE(
            NULLIF(p.diagnostico, ''),
            (
                SELECT cc.diagnostico
                FROM casos_clinicos cc
                WHERE cc.id_paciente = p.id_paciente
                  AND cc.diagnostico IS NOT NULL
                  AND cc.diagnostico <> ''
                ORDER BY cc.fecha_registro DESC, cc.id_caso DESC
                LIMIT 1
            )
        ) AS diagnostico
    FROM pacientes p
    ORDER BY p.id_paciente DESC
");

api_ok(['pacientes' => $pacientes]);

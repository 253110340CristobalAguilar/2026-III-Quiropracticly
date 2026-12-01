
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
        DATE(p.fecha_creacion) AS fechaInicio,
        p.`teléfono` AS telefono,
        p.estado,
        p.notas,
        p.correo,
        p.`dirección` AS direccion,
        p.`fotografía` AS fotografia,
        NULL AS diagnostico
    FROM pacientes p
    ORDER BY p.id_paciente DESC
");

api_ok(['pacientes' => $pacientes]);

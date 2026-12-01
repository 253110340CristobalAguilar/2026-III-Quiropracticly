<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

$d = api_entrada();

$hechas = entrada_entero($d, 'sesionesCompletadas', 'Las sesiones realizadas', false, 0) ?? 0;
$total  = entrada_entero($d, 'sesionesTotales', 'Las sesiones totales', false, 1);

if ($total !== null && $hechas > $total) {
    throw new ApiError('Revisa las sesiones realizadas y totales.');
}

$folio = db_generar_folio('tratamientos', 'TRA');

$id = db_insertar('tratamientos', [
    'folio'                => $folio,
    'id_paciente'          => entrada_entero($d, 'pacienteId', 'El paciente', true, 1),
    'nombre'               => entrada_texto($d, 'nombre', 'El tratamiento', true, 150),
    'fecha_inicio'         => entrada_fecha($d, 'fechaInicio', 'La fecha de inicio', true),
    'sesiones_completadas' => $hechas,
    'sesiones_totales'     => $total,
    'estado'               => entrada_opcion($d, 'estado', 'El estado', ['Activo', 'Completado', 'Suspendido'], 'Activo'),
]);

api_ok(['id' => $id, 'folio' => $folio], 201);

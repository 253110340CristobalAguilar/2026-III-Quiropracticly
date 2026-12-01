<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

const ESTADOS_CITA = ['Pendiente', 'Confirmada', 'Completada', 'Cancelada', 'No asistió'];

$d = api_entrada();

$pacienteId = entrada_entero($d, 'pacienteId', 'El paciente', true, 1);
$fecha      = entrada_fecha($d, 'fecha', 'La fecha', true);
$hora       = entrada_hora($d, 'hora', 'La hora', true);
$tipo       = entrada_texto($d, 'tipo', 'El tipo de cita', true, 255);
$estado     = entrada_opcion($d, 'estado', 'El estado', ESTADOS_CITA, 'Pendiente');

$id = db_insertar('citas', [
    'folio'            => db_generar_folio('citas', 'CIT'),
    'id_paciente'      => $pacienteId,
    'fecha_hora'       => $fecha . ' ' . $hora,
    'duracion_minutos' => 30,
    'motivo'           => $tipo,
    'estado'           => $estado,
]);

api_ok(['id' => $id, 'mensaje' => 'Cita registrada correctamente.'], 201);

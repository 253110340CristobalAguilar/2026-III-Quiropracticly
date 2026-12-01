<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

$d  = api_entrada();
$id = entrada_entero($d, 'id', 'El caso clínico', true, 1);

$filas = db_actualizar('casos_clinicos', [
    'id_paciente'       => entrada_entero($d, 'pacienteId', 'El paciente', true, 1),
    'nombre'            => entrada_texto($d, 'nombreCaso', 'El nombre del caso', true, 150),
    'motivo_consulta'   => entrada_texto($d, 'motivo', 'El motivo de consulta', true),
    'area'              => entrada_texto($d, 'area', 'El área', false, 100),
    'diagnostico'       => entrada_texto($d, 'diagnostico', 'El diagnóstico'),
    'antecedentes'      => entrada_texto($d, 'antecedentes', 'Los antecedentes'),
    'datos_adicionales' => entrada_texto($d, 'datosAdicionales', 'Los datos adicionales'),
    'fecha_registro'    => entrada_fecha($d, 'fechaCreacion', 'La fecha', true),
    'estado'            => entrada_opcion($d, 'estado', 'El estado', ['Abierto', 'En seguimiento', 'Cerrado']),
], 'id_caso', $id);

if ($filas === 0) {
    throw new ApiError('Caso clínico no encontrado.', 404);
}

api_ok(['mensaje' => 'Caso clínico actualizado.']);

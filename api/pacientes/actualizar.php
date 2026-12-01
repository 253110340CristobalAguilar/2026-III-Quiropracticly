<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

$d  = api_entrada();
$id = entrada_entero($d, 'id', 'El paciente', true, 1);

[$nombre, $apellidos] = separar_nombre(entrada_texto($d, 'nombre', 'El nombre', true, 250));
if (texto_largo($nombre) > 100 || texto_largo($apellidos) > 150) {
    throw new ApiError('El nombre o los apellidos son demasiado largos.');
}

$filas = db_actualizar('pacientes', [
    'nombre'           => $nombre,
    'apellidos'        => $apellidos,
    'fecha_nacimiento' => entrada_fecha($d, 'fechaNacimiento', 'La fecha de nacimiento'),
    'telefono'         => entrada_texto($d, 'telefono', 'El teléfono', false, 20),
    'notas'            => entrada_texto($d, 'notas', 'Las notas'),
    'diagnostico'      => entrada_texto($d, 'diagnostico', 'El diagnóstico'),
    'fecha_inicio'     => entrada_fecha($d, 'fechaInicio', 'La fecha de inicio'),
    'estado'           => entrada_opcion($d, 'estado', 'El estado', ['Activo', 'Inactivo'], 'Activo'),
], 'id_paciente', $id);

if ($filas === 0) {
    throw new ApiError('No se encontró el paciente.', 404);
}

api_ok(['mensaje' => 'Paciente actualizado correctamente.']);

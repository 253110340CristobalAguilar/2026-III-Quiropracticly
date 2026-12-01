<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

$d  = api_entrada();
$id = entrada_entero($d, 'id', 'La cita', true, 1);

if (db_eliminar('citas', 'id_cita', $id) === 0) {
    throw new ApiError('No se encontró la cita.', 404);
}

api_ok(['mensaje' => 'Cita eliminada correctamente.']);

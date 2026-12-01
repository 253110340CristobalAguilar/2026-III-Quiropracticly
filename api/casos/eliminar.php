<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

$d  = api_entrada();
$id = entrada_entero($d, 'id', 'El caso clínico', true, 1);

// tratamientos.id_caso es ON DELETE SET NULL: no bloquea el borrado.
if (db_eliminar('casos_clinicos', 'id_caso', $id) === 0) {
    throw new ApiError('Caso clínico no encontrado.', 404);
}

api_ok(['mensaje' => 'Caso clínico eliminado.']);

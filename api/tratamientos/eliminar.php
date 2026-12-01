<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

$d  = api_entrada();
$id = entrada_entero($d, 'id', 'El tratamiento', true, 1);

if (db_eliminar('tratamientos', 'id_tratamiento', $id) === 0) {
    throw new ApiError('Tratamiento no encontrado.', 404);
}

api_ok();

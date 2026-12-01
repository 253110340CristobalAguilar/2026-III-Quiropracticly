<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

$d      = api_entrada();
$id     = entrada_entero($d, 'id', 'El tratamiento', true, 1);
$estado = entrada_opcion($d, 'estado', 'El estado', ['Activo', 'Completado', 'Suspendido']);

if (db_actualizar('tratamientos', ['estado' => $estado], 'id_tratamiento', $id) === 0) {
    throw new ApiError('Tratamiento no encontrado.', 404);
}

api_ok();

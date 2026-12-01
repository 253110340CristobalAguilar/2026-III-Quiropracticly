<?php

require_once __DIR__ . '/../../includes/api.php';
api_iniciar('POST');

$d  = api_entrada();
$id = entrada_entero($d, 'id', 'El paciente', true, 1);

// Si tiene citas, casos o tratamientos, MySQL lo impide (FK RESTRICT) y
// api_manejar_excepcion responde 409 con un mensaje claro.
if (db_eliminar('pacientes', 'id_paciente', $id) === 0) {
    throw new ApiError('No se encontró el paciente.', 404);
}

api_ok(['mensaje' => 'Paciente eliminado correctamente.']);

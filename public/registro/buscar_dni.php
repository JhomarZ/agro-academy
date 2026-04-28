<?php
/**
 * public/registro/buscar_dni.php
 * Endpoint AJAX: busca un participante por DNI y retorna JSON.
 * GET ?dni=XXXXXXXX  → { nombre_completo, profesion, empresa, ... } | null
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(array('error' => 'Método no permitido'));
    exit;
}

$dni = trim(isset($_GET['dni']) ? $_GET['dni'] : '');

if ($dni === '' || !preg_match('/^[A-Za-z0-9]{6,20}$/', $dni)) {
    echo json_encode(null);
    exit;
}

$row = DB::fetchOne(
    "SELECT nombre_completo, profesion, empresa, fecha_nacimiento, direccion, email, telefono
       FROM participantes
      WHERE dni = :dni
      LIMIT 1",
    array(':dni' => strtoupper($dni))
);

if (!$row) {
    echo json_encode(null);
    exit;
}

echo json_encode(array(
    'nombre_completo'  => $row['nombre_completo'],
    'profesion'        => $row['profesion']        !== null ? $row['profesion']        : '',
    'empresa'          => $row['empresa']           !== null ? $row['empresa']           : '',
    'fecha_nacimiento' => $row['fecha_nacimiento']  !== null ? $row['fecha_nacimiento']  : '',
    'direccion'        => $row['direccion']          !== null ? $row['direccion']          : '',
    'email'            => $row['email']              !== null ? $row['email']              : '',
    'telefono'         => $row['telefono']           !== null ? $row['telefono']           : '',
));
exit;

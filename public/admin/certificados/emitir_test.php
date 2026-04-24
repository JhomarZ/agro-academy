<?php
/**
 * emitir_test.php — Diagnóstico de error 500 en emitir.php
 * Solo ejecuta las queries principales y vuelca resultados en JSON.
 * ELIMINAR tras resolver el problema en producción.
 */

ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../../error_emitir.log');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

$result = array(
    'php_version'  => PHP_VERSION,
    'step'         => '',
    'error'        => null,
    'edicion'      => null,
    'plantilla'    => null,
    'elegibles'    => null,
    'emisiones'    => null,
);

// Paso 1: cargar config y DB (sin auth para diagnóstico)
$result['step'] = 'loading_core';
require_once __DIR__ . '/../../../core/config.php';
require_once __DIR__ . '/../../../core/db.php';

// Paso 2: validar edicion_id
$result['step'] = 'validating_edicion_id';
$edicion_id = filter_var(
    isset($_GET['edicion_id']) ? $_GET['edicion_id'] : '',
    FILTER_VALIDATE_INT,
    array('options' => array('min_range' => 1))
);

if (!$edicion_id) {
    $result['error'] = 'edicion_id ausente o invalido. Pasa ?edicion_id=X en la URL.';
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$result['edicion_id_recibido'] = $edicion_id;

// Paso 3: query de edicion + curso
$result['step'] = 'query_edicion';
try {
    $edicion = DB::fetchOne(
        "SELECT e.id, e.nombre_edicion, e.fecha_inicio, e.fecha_fin, e.total_horas, e.instructor,
                cu.id AS curso_id, cu.nombre AS curso_nombre
           FROM ediciones e
           JOIN cursos cu ON cu.id = e.curso_id
          WHERE e.id = :id LIMIT 1",
        array(':id' => $edicion_id)
    );
    $result['edicion'] = $edicion ? $edicion : false;
} catch (Exception $e) {
    $result['error'] = 'query_edicion: ' . $e->getMessage();
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$edicion) {
    $result['error'] = 'Edicion no encontrada para id=' . $edicion_id;
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Paso 4: query plantilla de certificado
$result['step'] = 'query_plantilla';
try {
    $plantilla = DB::fetchOne(
        "SELECT id, titulo FROM certificados WHERE curso_id = :cid AND activo = 1 ORDER BY id DESC LIMIT 1",
        array(':cid' => $edicion['curso_id'])
    );
    $result['plantilla'] = $plantilla ? $plantilla : false;
} catch (Exception $e) {
    $result['error'] = 'query_plantilla: ' . $e->getMessage();
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Paso 5: query participantes elegibles
$result['step'] = 'query_elegibles';
try {
    $elegibles = DB::fetchAll(
        "SELECT m.id AS matricula_id, p.nombre_completo, p.dni
           FROM matriculas m
           JOIN participantes p ON p.id = m.participante_id
          WHERE m.edicion_id = :eid
            AND m.estado = 'aprobado'
            AND m.culmino = 1
            AND m.id NOT IN (
                SELECT cp.matricula_id FROM certificado_participante cp WHERE cp.anulado = 0
            )
          ORDER BY p.nombre_completo ASC",
        array(':eid' => $edicion_id)
    );
    $result['elegibles'] = $elegibles;
    $result['elegibles_count'] = count($elegibles);
} catch (Exception $e) {
    $result['error'] = 'query_elegibles: ' . $e->getMessage();
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Paso 6: query emisiones existentes
$result['step'] = 'query_emisiones';
try {
    $emisiones = DB::fetchAll(
        "SELECT cp.id, cp.codigo_unico, cp.fecha_emision, cp.anulado,
                p.nombre_completo, p.dni
           FROM certificado_participante cp
           JOIN matriculas m ON m.id = cp.matricula_id
           JOIN participantes p ON p.id = m.participante_id
          WHERE m.edicion_id = :eid
          ORDER BY cp.created_at DESC",
        array(':eid' => $edicion_id)
    );
    $result['emisiones'] = $emisiones;
    $result['emisiones_count'] = count($emisiones);
} catch (Exception $e) {
    $result['error'] = 'query_emisiones: ' . $e->getMessage();
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$result['step'] = 'done';
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

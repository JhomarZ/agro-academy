<?php
/**
 * core/helpers.php
 * Funciones utilitarias: UUID, sanitización, generación de imagen de certificado con GD.
 * Academy — Industria Agroecológica Peruana | AlfilTech
 */

require_once __DIR__ . '/config.php';

// ─── UUID v4 ──────────────────────────────────────────────────────────────────

/**
 * Genera un UUID v4 aleatorio criptográficamente seguro.
 * Ejemplo: 550e8400-e29b-41d4-a716-446655440000
 */
function generate_uuid()
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40); // versión 4
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80); // variante RFC 4122
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/**
 * Devuelve true si la cadena tiene formato válido de UUID v4.
 */
function is_valid_uuid($uuid)
{
    return (bool) preg_match(
        '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
        $uuid
    );
}

// ─── Sanitización ─────────────────────────────────────────────────────────────

/**
 * Limpia y recorta un string de entrada.
 * Usar para todos los campos de texto antes de procesar o mostrar.
 */
function sanitize_string($value)
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

/**
 * Valida y devuelve un email limpio, o null si es inválido.
 */
function sanitize_email($value)
{
    $clean = filter_var(trim($value), FILTER_SANITIZE_EMAIL);
    return filter_var($clean, FILTER_VALIDATE_EMAIL) ? $clean : null;
}

/**
 * Devuelve un entero válido o null si el valor no es numérico positivo.
 */
function sanitize_int($value)
{
    $int = filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    return $int !== false ? (int)$int : null;
}

// ─── Generación de imagen de certificado (GD Library) ────────────────────────

/**
 * Superpone los datos del participante sobre la imagen base del certificado
 * y devuelve el path del archivo generado en public/assets/img/certificados/.
 *
 * @param array $datos  Claves: nombre, dni, curso, fecha, codigo_unico, modelo_imagen
 * @return string  Ruta absoluta de la imagen generada.
 * @throws RuntimeException Si la imagen base no existe o GD falla.
 */
function generar_imagen_certificado($datos)
{
    $base_path = CERT_IMG_PATH . '/' . basename($datos['modelo_imagen']);

    if (!file_exists($base_path)) {
        throw new \RuntimeException("Imagen base no encontrada: {$base_path}");
    }

    // ── Cargar imagen base ────────────────────────────────────────────────────
    $info = getimagesize($base_path);
    $mime = isset($info['mime']) ? $info['mime'] : '';

    if ($mime === 'image/jpeg') {
        $imagen = imagecreatefromjpeg($base_path);
    } elseif ($mime === 'image/png') {
        $imagen = imagecreatefrompng($base_path);
    } else {
        throw new \RuntimeException("Formato de imagen no soportado: {$mime}");
    }

    if ($imagen === false) {
        throw new \RuntimeException("No se pudo cargar la imagen base.");
    }

    $ancho  = imagesx($imagen);
    $alto   = imagesy($imagen);

    // ── Colores ───────────────────────────────────────────────────────────────
    $color_nombre  = imagecolorallocate($imagen, 30, 30, 30);   // casi negro
    $color_detalle = imagecolorallocate($imagen, 80, 80, 80);   // gris medio
    $color_codigo  = imagecolorallocate($imagen, 120, 120, 120); // gris claro

    // ── Fuentes TrueType (opcionales; si no existen usa fuente GD interna) ───
    $font_dir   = PUBLIC_PATH . '/assets/fonts/';
    $font_bold  = $font_dir . 'OpenSans-Bold.ttf';
    $font_regular = $font_dir . 'OpenSans-Regular.ttf';
    $use_ttf    = function_exists('imagettftext') && file_exists($font_bold);

    // ── Superponer texto ──────────────────────────────────────────────────────
    if ($use_ttf) {
        // Nombre del participante — centrado, tamaño grande
        $size_nombre = (int)($ancho * 0.045);
        _ttf_centrado($imagen, $size_nombre, $font_bold,   $datos['nombre'],  $ancho, (int)($alto * 0.52), $color_nombre);
        _ttf_centrado($imagen, (int)($size_nombre * 0.55), $font_regular, $datos['curso'],  $ancho, (int)($alto * 0.62), $color_detalle);
        _ttf_centrado($imagen, (int)($size_nombre * 0.45), $font_regular, $datos['dni'],    $ancho, (int)($alto * 0.68), $color_detalle);
        _ttf_centrado($imagen, (int)($size_nombre * 0.45), $font_regular, $datos['fecha'],  $ancho, (int)($alto * 0.74), $color_detalle);
        _ttf_centrado($imagen, (int)($size_nombre * 0.35), $font_regular, 'Código: ' . $datos['codigo_unico'], $ancho, (int)($alto * 0.90), $color_codigo);
    } else {
        // Fallback: fuente GD interna (sin TrueType)
        $cx = (int)(($ancho - strlen($datos['nombre']) * imagefontwidth(5)) / 2);
        imagestring($imagen, 5, $cx,          (int)($alto * 0.52), $datos['nombre'], $color_nombre);
        imagestring($imagen, 4, 40,            (int)($alto * 0.62), $datos['curso'],  $color_detalle);
        imagestring($imagen, 3, 40,            (int)($alto * 0.68), 'DNI: ' . $datos['dni'], $color_detalle);
        imagestring($imagen, 3, 40,            (int)($alto * 0.74), $datos['fecha'],  $color_detalle);
        imagestring($imagen, 2, 40,            (int)($alto * 0.90), 'Cod: ' . $datos['codigo_unico'], $color_codigo);
    }

    // ── Guardar imagen generada ───────────────────────────────────────────────
    $output_path = CERT_IMG_PATH . '/generados/' . $datos['codigo_unico'] . '.jpg';

    if (!is_dir(dirname($output_path))) {
        mkdir(dirname($output_path), 0755, true);
    }

    $ok = imagejpeg($imagen, $output_path, 92);
    imagedestroy($imagen);

    if (!$ok) {
        throw new \RuntimeException("No se pudo guardar la imagen del certificado.");
    }

    return $output_path;
}

/**
 * Devuelve la URL pública de la imagen generada de un certificado.
 */
function url_imagen_certificado($codigo_unico)
{
    return BASE_URL . '/assets/img/certificados/generados/' . $codigo_unico . '.jpg';
}

// ─── Helper interno GD ───────────────────────────────────────────────────────

/**
 * Escribe texto TrueType centrado horizontalmente en una imagen GD.
 *
 * @param resource $imagen
 * @param int $color
 */
function _ttf_centrado(
    $imagen,
    $size,
    $font,
    $texto,
    $ancho_imagen,
    $y,
    $color
) {
    $bbox = imagettfbbox($size, 0, $font, $texto);
    $text_w = abs($bbox[4] - $bbox[0]);
    $x = (int)(($ancho_imagen - $text_w) / 2);
    imagettftext($imagen, $size, 0, $x, $y, $color, $font, $texto);
}

// ─── Fechas ───────────────────────────────────────────────────────────────────

/**
 * Formatea una fecha de BD (Y-m-d) al formato legible en español: "15 de abril de 2025".
 */
function fecha_larga($fecha)
{
    $meses = array(
        1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
    );
    $ts  = strtotime($fecha);
    $dia = date('j', $ts);
    $mes = $meses[(int)date('n', $ts)];
    $ano = date('Y', $ts);
    return "{$dia} de {$mes} de {$ano}";
}

// ─── Flash messages ───────────────────────────────────────────────────────────

/**
 * Guarda un mensaje flash en sesión para mostrarlo en la siguiente petición.
 * $tipo: 'success' | 'error' | 'warning' | 'info'
 */
function flash($mensaje, $tipo = 'success')
{
    $_SESSION['flash'] = array('msg' => $mensaje, 'tipo' => $tipo);
}

/**
 * Devuelve y limpia el mensaje flash guardado, o null si no hay ninguno.
 *
 * @return array|null
 */
function get_flash()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

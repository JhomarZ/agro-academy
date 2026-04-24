<?php
/**
 * core/helpers.php
 * Funciones utilitarias: UUID, sanitización, generación de imagen de certificado con GD.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/config.php';

// ─── UUID v4 ──────────────────────────────────────────────────────────────────

/**
 * Genera un UUID v4 aleatorio criptográficamente seguro.
 * Ejemplo: 550e8400-e29b-41d4-a716-446655440000
 */
function generate_uuid()
{
    $bytes = openssl_random_pseudo_bytes(16);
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
 * y devuelve el path del archivo generado en public/assets/img/generados/.
 *
 * @param array $datos  Claves: nombre, dni, curso, fecha, codigo_unico, modelo_imagen
 * @return string  Ruta absoluta de la imagen generada.
 * @throws RuntimeException Si la imagen base no existe o GD falla.
 */
function generar_imagen_certificado($datos)
{
    $base_path = CERT_IMG_PATH . '/' . basename($datos['modelo_imagen']);

    if (!file_exists($base_path)) {
        throw new RuntimeException("Imagen base no encontrada: {$base_path}");
    }

    // ── Cargar imagen base ────────────────────────────────────────────────────
    $info = getimagesize($base_path);
    $mime = isset($info['mime']) ? $info['mime'] : '';

    if ($mime === 'image/jpeg') {
        $imagen = imagecreatefromjpeg($base_path);
    } elseif ($mime === 'image/png') {
        $imagen = imagecreatefrompng($base_path);
    } else {
        throw new RuntimeException("Formato de imagen no soportado: {$mime}");
    }

    if ($imagen === false) {
        throw new RuntimeException("No se pudo cargar la imagen base.");
    }

    $ancho = imagesx($imagen);
    $alto  = imagesy($imagen);

    // ── Color del texto (negro) ───────────────────────────────────────────────
    $color_nombre = imagecolorallocate($imagen, 0, 0, 0);

    // ── Fuentes TrueType: Cinzel-Variable > GreatVibes > Cinzel > OpenSans-Bold
    $font_dir = PUBLIC_PATH . '/assets/fonts/';
    $font_candidates = array(
        $font_dir . 'Cinzel-VariableFont_wght.ttf',
        $font_dir . 'GreatVibes-Regular.ttf',
        $font_dir . 'Cinzel-Regular.ttf',
        $font_dir . 'OpenSans-Bold.ttf',
    );
    $font = false;
    foreach ($font_candidates as $fc) {
        if (file_exists($fc)) {
            $font = $fc;
            break;
        }
    }
    $use_ttf = function_exists('imagettftext') && $font !== false;

    // ── Coordenadas proporcionales (referencia: imagen 2000×1414 px) ─────────
    // x=984 es el punto central horizontal del nombre; y=613 es la línea base
    $cx          = (int)($ancho * 984 / 2000);
    $cy          = (int)($alto  * 640 / 1414);
    $size_nombre = 55;

    // ── Superponer nombre del participante centrado en (cx, cy) ──────────────
    if ($use_ttf) {
        $bbox   = imagettfbbox($size_nombre, 0, $font, $datos['nombre']);
        $text_w = abs($bbox[4] - $bbox[0]);
        $x      = $cx - (int)($text_w / 2);
        imagettftext($imagen, $size_nombre, 0, $x, $cy, $color_nombre, $font, $datos['nombre']);
    } else {
        // Fallback: fuente interna GD sin TrueType
        $font_gd = 5;
        $text_w  = strlen($datos['nombre']) * imagefontwidth($font_gd);
        $x       = $cx - (int)($text_w / 2);
        $y_gd    = $cy - (int)(imagefontheight($font_gd) / 2);
        imagestring($imagen, $font_gd, $x, $y_gd, $datos['nombre'], $color_nombre);
    }

    // ── Superponer nombre del curso debajo del nombre del participante ────────
    $cy_curso        = $cy + 85;
    $size_curso      = 26;
    $max_ancho_texto = (int)($ancho * 0.70);

    $cy_curso_final = $cy_curso;
    if ($use_ttf) {
        $lineas_curso    = _ttf_wrap($datos['curso'], $font, $size_curso, $max_ancho_texto);
        $line_height     = (int)($size_curso * 1.4);
        foreach ($lineas_curso as $linea) {
            $bbox_c   = imagettfbbox($size_curso, 0, $font, $linea);
            $text_w_c = abs($bbox_c[4] - $bbox_c[0]);
            $x_c      = (int)(($ancho - $text_w_c) / 2);
            imagettftext($imagen, $size_curso, 0, $x_c, $cy_curso, $color_nombre, $font, $linea);
            $cy_curso += $line_height;
        }
        $cy_curso_final = $cy_curso;
    } else {
        $font_gd  = 5;
        $text_w_c = strlen($datos['curso']) * imagefontwidth($font_gd);
        $x_c      = (int)(($ancho - $text_w_c) / 2);
        $y_gd_c   = $cy_curso - (int)(imagefontheight($font_gd) / 2);
        imagestring($imagen, $font_gd, $x_c, $y_gd_c, $datos['curso'], $color_nombre);
        $cy_curso_final = $y_gd_c + imagefontheight($font_gd);
    }

    // ── Superponer QR del certificado ─────────────────────────────────────────
    $qr_size = 150;
    $qr_path = PUBLIC_PATH . '/assets/img/qr/' . $datos['codigo_unico'] . '.png';
    if (file_exists($qr_path)) {
        $qr_img = imagecreatefrompng($qr_path);
        if ($qr_img !== false) {
            $qr_resized = imagecreatetruecolor($qr_size, $qr_size);
            imagecopyresampled(
                $qr_resized, $qr_img,
                0, 0, 0, 0,
                $qr_size, $qr_size,
                imagesx($qr_img), imagesy($qr_img)
            );
            $qr_x = $cx - 850;
            $qr_y = $cy_curso_final + 50;
            imagecopy($imagen, $qr_resized, $qr_x, $qr_y, 0, 0, $qr_size, $qr_size);
            imagedestroy($qr_resized);
            imagedestroy($qr_img);

            // ── Texto de verificación debajo del QR (3 líneas cortas) ────────────
            $size_url   = 9;
            $cy_url     = $qr_y + 150 + 15; // debajo del QR (150px alto) + 15px margen
            $cx_url     = $qr_x + 75;       // centro horizontal del QR
            $color_gris = imagecolorallocate($imagen, 80, 80, 80);
            $lh_url     = (int)($size_url * 1.4);

            $lineas_verify = array(
                'Escanea el QR o visita:',
                'academy.industriaagroecologica.pe',
                '/verify/?code=' .$datos['codigo_unico'] ,
            );

            if ($use_ttf) {
                foreach ($lineas_verify as $linea_url) {
                    $bbox_url = imagettfbbox($size_url, 0, $font, $linea_url);
                    $tw_url   = abs($bbox_url[4] - $bbox_url[0]);
                    $x_url    = $cx_url - (int)($tw_url / 2);
                    imagettftext($imagen, $size_url, 0, $x_url, $cy_url, $color_gris, $font, $linea_url);
                    $cy_url += $lh_url;
                }
            } else {
                $font_gd_url = 2;
                foreach ($lineas_verify as $linea_url) {
                    $tw_url = strlen($linea_url) * imagefontwidth($font_gd_url);
                    $x_url  = $cx_url - (int)($tw_url / 2);
                    imagestring($imagen, $font_gd_url, $x_url, $cy_url, $linea_url, $color_gris);
                    $cy_url += imagefontheight($font_gd_url) + 2;
                }
            }
        }
    }

    // ── Guardar imagen generada ───────────────────────────────────────────────
    $output_dir  = PUBLIC_PATH . '/assets/img/generados';
    $output_path = $output_dir . '/' . $datos['codigo_unico'] . '.jpg';

    if (!is_dir($output_dir)) {
        mkdir($output_dir, 0755, true);
    }

    $ok = imagejpeg($imagen, $output_path, 92);
    imagedestroy($imagen);

    if (!$ok) {
        throw new RuntimeException("No se pudo guardar la imagen del certificado.");
    }

    return 'assets/img/generados/' . $datos['codigo_unico'] . '.jpg';
}

/**
 * Devuelve la URL pública de la imagen generada de un certificado.
 */
function url_imagen_certificado($codigo_unico)
{
    return BASE_URL . '/assets/img/generados/' . $codigo_unico . '.jpg';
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

/**
 * Divide un texto en líneas que caben dentro del ancho máximo dado,
 * usando imagettfbbox() para medir cada fragmento con la fuente TTF.
 *
 * @param string $texto       Texto a dividir
 * @param string $font        Ruta al archivo TTF
 * @param int    $size        Tamaño de fuente en puntos
 * @param int    $max_ancho   Ancho máximo en píxeles
 * @return array              Array de strings, una por línea
 */
function _ttf_wrap($texto, $font, $size, $max_ancho)
{
    $palabras = explode(' ', $texto);
    $lineas   = array();
    $linea    = '';

    foreach ($palabras as $palabra) {
        $prueba = $linea === '' ? $palabra : $linea . ' ' . $palabra;
        $bbox   = imagettfbbox($size, 0, $font, $prueba);
        $w      = abs($bbox[4] - $bbox[0]);

        if ($w <= $max_ancho) {
            $linea = $prueba;
        } else {
            if ($linea !== '') {
                $lineas[] = $linea;
            }
            $linea = $palabra;
        }
    }

    if ($linea !== '') {
        $lineas[] = $linea;
    }

    return $lineas;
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

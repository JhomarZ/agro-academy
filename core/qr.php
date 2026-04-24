<?php
/**
 * core/qr.php
 * Generación de códigos QR para certificados usando PHP QR Code (sin Composer).
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/config.php';

// ─── Constantes de configuración QR ──────────────────────────────────────────

define('QR_DIR',        PUBLIC_PATH . '/assets/img/qr');   // ruta absoluta de salida
define('QR_DIR_URL',    BASE_URL    . '/assets/img/qr');   // URL pública
define('QR_LIB',        ROOT_PATH   . '/vendor/qrcode/qrlib.php');

define('QR_ECC',        'H');   // nivel de corrección de errores (L/M/Q/H)
define('QR_PIXEL_SIZE', 8);     // tamaño en píxeles de cada módulo
define('QR_MARGIN',     2);     // margen (en módulos) alrededor del QR

// ─── Función principal ────────────────────────────────────────────────────────

/**
 * Genera el QR PNG para un certificado y devuelve su ruta relativa pública.
 *
 * - Si el archivo ya existe lo devuelve directamente sin regenerar.
 * - El QR apunta a: BASE_URL/verify/?code={codigo_unico}
 * - Guarda el PNG en public/assets/img/qr/{codigo_unico}.png
 *
 * @param  string $codigo_unico  UUID v4 del certificado.
 * @return string                Ruta relativa desde la raíz web, p.ej. "assets/img/qr/abc123.png"
 * @throws RuntimeException      Si la librería QR no está instalada o falla la generación.
 */
function generar_qr($codigo_unico)
{
    _qr_verificar_libreria();
    _qr_verificar_directorio();

    $archivo_png  = QR_DIR . '/' . $codigo_unico . '.png';
    $ruta_relativa = 'assets/img/qr/' . $codigo_unico . '.png';

    // Devolver directamente si ya fue generado
    if (file_exists($archivo_png)) {
        return $ruta_relativa;
    }

    $url_certificado = BASE_URL . '/verify/?code=' . $codigo_unico;

    require_once QR_LIB;

    QRcode::png(
        $url_certificado,   // contenido del QR
        $archivo_png,       // archivo de salida
        QR_ECC,             // corrección de errores
        QR_PIXEL_SIZE,      // tamaño de cada módulo en px
        QR_MARGIN           // margen en módulos
    );

    if (!file_exists($archivo_png)) {
        throw new \RuntimeException("No se pudo generar el QR para el código: {$codigo_unico}");
    }

    return $ruta_relativa;
}

/**
 * Devuelve la URL pública completa del QR de un certificado.
 * No genera el QR — úsala solo si ya sabes que existe.
 */
function url_qr($codigo_unico)
{
    return QR_DIR_URL . '/' . $codigo_unico . '.png';
}

/**
 * Elimina el archivo QR de un certificado (al anular una emisión).
 */
function eliminar_qr($codigo_unico)
{
    $archivo_png = QR_DIR . '/' . $codigo_unico . '.png';
    if (file_exists($archivo_png)) {
        unlink($archivo_png);
    }
}

// ─── Helpers internos ─────────────────────────────────────────────────────────

function _qr_verificar_libreria()
{
    if (!file_exists(QR_LIB)) {
        throw new \RuntimeException(
            "PHP QR Code no encontrado en vendor/qrcode/qrlib.php. " .
            "Descárgalo de https://phpqrcode.sourceforge.net/ y cópialo en vendor/qrcode/."
        );
    }
}

function _qr_verificar_directorio()
{
    if (!is_dir(QR_DIR) && !mkdir(QR_DIR, 0755, true)) {
        throw new \RuntimeException("No se pudo crear el directorio para QR: " . QR_DIR);
    }
}

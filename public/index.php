<?php
/**
 * public/index.php
 * Redirige al sitio principal del cliente.
 * Academy — Industria Agroecológica Peruana | AlfilTech
 */

require_once __DIR__ . '/../core/config.php';

header('Location: ' . DOMAIN_PRINCIPAL, true, 301);
exit;

-- ============================================================
-- industr2__academy — Schema de base de datos
-- Sistema de Certificados Digitales
-- Industria Agroecológica Tocache SAC
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Tabla: admins
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id`            INT(11) NOT NULL AUTO_INCREMENT,
  `nombre`        VARCHAR(100) NOT NULL,
  `email`         VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `activo`        TINYINT(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` TIMESTAMP NULL DEFAULT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabla: cursos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cursos` (
  `id`           INT(11) NOT NULL AUTO_INCREMENT,
  `nombre`       VARCHAR(200) NOT NULL,
  `descripcion`  TEXT DEFAULT NULL,
  `fecha_inicio` DATE NOT NULL,
  `fecha_fin`    DATE NOT NULL,
  `total_horas`  INT(11) NOT NULL DEFAULT 0,
  `instructor`   VARCHAR(150) NOT NULL,
  `activo`       TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabla: participantes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `participantes` (
  `id`               INT(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo`  VARCHAR(200) NOT NULL,
  `dni`              VARCHAR(20) NOT NULL,
  `profesion`        VARCHAR(150) DEFAULT NULL,
  `empresa`          VARCHAR(150) DEFAULT NULL,
  `fecha_nacimiento` DATE DEFAULT NULL,
  `direccion`        VARCHAR(255) DEFAULT NULL,
  `email`            VARCHAR(100) DEFAULT NULL,
  `telefono`         VARCHAR(20) DEFAULT NULL,
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_participantes_dni` (`dni`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabla: certificados (plantilla/molde por curso)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `certificados` (
  `id`                  INT(11) NOT NULL AUTO_INCREMENT,
  `curso_id`            INT(11) NOT NULL,
  `titulo`              VARCHAR(255) NOT NULL,
  `descripcion_logro`   TEXT DEFAULT NULL,
  `modelo_imagen`       VARCHAR(255) NOT NULL COMMENT 'Ruta relativa a la imagen base del certificado',
  `firma_nombre`        VARCHAR(150) NOT NULL,
  `firma_cargo`         VARCHAR(150) NOT NULL,
  `firma_imagen_path`   VARCHAR(255) DEFAULT NULL,
  `activo`              TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cert_curso` (`curso_id`),
  CONSTRAINT `fk_certificados_curso` FOREIGN KEY (`curso_id`)
    REFERENCES `cursos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Para instalaciones existentes: ALTER TABLE `certificados` ADD UNIQUE KEY `uq_cert_curso` (`curso_id`);

-- ------------------------------------------------------------
-- Tabla: certificado_participante (emisión individual)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `certificado_participante` (
  `id`               INT(11) NOT NULL AUTO_INCREMENT,
  `certificado_id`   INT(11) NOT NULL,
  `participante_id`  INT(11) NOT NULL,
  `codigo_unico`     CHAR(36) NOT NULL COMMENT 'UUID v4 generado al emitir',
  `fecha_emision`    DATE NOT NULL,
  `anulado`          TINYINT(1) NOT NULL DEFAULT 0,
  `anulado_motivo`   VARCHAR(255) DEFAULT NULL,
  `anulado_at`       TIMESTAMP NULL DEFAULT NULL,
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_codigo_unico` (`codigo_unico`),
  UNIQUE KEY `uq_cert_participante` (`certificado_id`, `participante_id`),
  CONSTRAINT `fk_cp_certificado` FOREIGN KEY (`certificado_id`)
    REFERENCES `certificados` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cp_participante` FOREIGN KEY (`participante_id`)
    REFERENCES `participantes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabla: login_intentos (protección fuerza bruta)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_intentos` (
  `id`         INT(11) NOT NULL AUTO_INCREMENT,
  `ip`         VARCHAR(45) NOT NULL,
  `email`      VARCHAR(100) DEFAULT NULL,
  `intentos`   INT(11) NOT NULL DEFAULT 1,
  `bloqueado_hasta` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_login_ip_email` (`ip`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Admin inicial por defecto (password: Admin2025* — CAMBIAR)
-- ------------------------------------------------------------
INSERT INTO `admins` (`nombre`, `email`, `password_hash`) VALUES
('Administrador', 'admin@industriaagroecologica.pe', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

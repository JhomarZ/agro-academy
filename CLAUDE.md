# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Proyecto

**Academy — Industria Agroecológica Tocache SAC** — Sistema de certificados digitales verificables en línea para cursos presenciales. Desarrollado por AlfilTech.

- Producción: `academy.industriaagroecologica.pe`
- Sitio principal cliente: `industriaagroecologica.pe`
- Si una URL de certificado no existe → mostrar mensaje de error elegante en la misma página (NO redirigir)

## Stack

PHP 5.6+ compatible + MariaDB + HTML/CSS/JS vanilla. Sin frameworks externos. Sin Composer (salvo `vendor/qrcode` copiado manualmente).

- Local: XAMPP (Apache + PHP)
- Producción: cPanel PlanetaHosting (Apache + PHP 5.6 + MariaDB)
- BD en producción: host `localhost` (cPanel compartido), base `industr2__academy`, usuario `industr2_academy_usr`
- BD en desarrollo local: host `201.148.104.226` (IP directa) — `config.php` lo detecta automáticamente por hostname

## Compatibilidad PHP 5.6

El hosting de producción corre PHP 5.6. Todo el código debe mantenerse compatible:

- **No usar** `declare(strict_types=1)` — no soportado en PHP 5.6
- **No usar** el operador `??` (null coalescing) — usar `isset($x) ? $x : $default`
- **No usar** type hints de retorno (`: int`, `: string`, `: bool`, `: void`, `: array`, `?string`, `?int`, `?array`) — no soportados en PHP 5.6
- **No usar** type hints en parámetros de funciones (excepto `array` que sí es válido, pero se omite por consistencia) — `string $x`, `int $x`, `mixed $x` no soportados
- **No usar** `match()` — usar `if/elseif/else`
- **No usar** tipos union (`int|string`) en parámetros
- **No usar** typed properties de clase
- **No usar** `session_set_cookie_params(array $options)` con array asociativo — usar la forma posicional `session_set_cookie_params($lifetime, $path, $domain, $secure, $httponly)` (el parámetro `samesite` no existe en PHP 5.6)
- **No usar** `\Throwable` — no existe en PHP 5.6; usar `\Exception`
- Usar `array()` o `[]` para arrays (ambos OK en 5.4+)

### Estado de compatibilidad PHP 5.6 — archivos revisados

Archivos revisados y confirmados compatibles con PHP 5.6:

| Archivo | Estado |
|---|---|
| `core/config.php` | Compatible |
| `core/db.php` | Compatible |
| `core/auth.php` | Compatible — sin type hints, sin return types, session_set_cookie_params posicional |
| `core/helpers.php` | Compatible — sin type hints, sin return types, sin match(), sin mixed — usa `openssl_random_pseudo_bytes()` en lugar de `random_bytes()` (PHP 7.0+) |
| `core/qr.php` | Compatible — sin type hints, sin return types |
| `public/admin/certificados/emitir.php` | Compatible — sin ??, sin type hints, sin return types, sin random_bytes(), sin match() — usa isset() ternario en todos los accesos opcionales — botón "Imprimir" enlaza a preview.php |
| `public/admin/certificados/preview.php` | Compatible — sin type hints, sin return types, sin ??, sin match() — protegido con require_login() — query sin filtro anulado=0 (muestra todos los estados) |
| `public/admin/certificados/anular.php` | Compatible — sin type hints, sin return types — catch usa \Exception (no \Throwable) |
| `public/admin/certificados/index.php` | Compatible — sin type hints, sin return types, sin ??, sin match() — incluye POST handler para toggle activo |
| `public/admin/certificados/crear.php` | Compatible — sin type hints, sin return types, sin union types — usa openssl_random_pseudo_bytes() en lugar de random_bytes() — valida duplicado activo por curso |
| `public/admin/certificados/editar.php` | Compatible — sin type hints, sin return types, sin ??, sin match() — imágenes opcionales en edición |
| `public/admin/includes/sidebar.php` | Compatible — sin type hints, sin return types, sin ??, sin match() |
| `public/admin/includes/topbar.php` | Compatible — sin type hints, sin return types, sin ??, sin match() |
| `public/registro/index.php` | Compatible — sin type hints, sin return types, sin ??, sin match() — sesión propia `ACADEMY_REG`, CSRF propio `reg_csrf_*`, no usa auth.php — upsert participante + insert matrícula |
| `public/registro/buscar_dni.php` | Compatible — endpoint AJAX GET puro, retorna JSON con datos del participante por DNI o null |

## Estructura de carpetas

```
academy-agro/
├── core/
│   ├── config.php ✓
│   ├── db.php ✓
│   ├── auth.php ✓
│   ├── helpers.php ✓
│   └── qr.php ✓
├── vendor/
│   └── qrcode/                ← PHP QR Code sin composer
└── public/
    ├── index.php ✓             ← redirige a industriaagroecologica.pe
    ├── .htaccess ✓
    ├── verify/
    │   └── index.php ✓         ← verificación pública — dos columnas, sin redirección en errores
    ├── registro/
    │   ├── index.php ✓         ← autoregistro público — inscripción en edición sin login
    │   └── buscar_dni.php ✓    ← endpoint AJAX GET — busca participante por DNI, retorna JSON
    ├── assets/
    │   ├── css/app.css
    │   ├── js/app.js
    │   └── img/
    │       ├── logo.png
    │       ├── firma.png
    │       └── certificados/   ← imágenes base de certificados
    └── admin/
        ├── login.php ✓
        ├── logout.php ✓
        ├── dashboard.php ✓
        ├── includes/
        │   ├── sidebar.php ✓
        │   └── topbar.php ✓
        ├── cursos/
        │   ├── index.php ✓
        │   ├── crear.php ✓
        │   └── editar.php ✓
        ├── ediciones/
        │   ├── index.php ✓
        │   ├── crear.php ✓
        │   └── editar.php ✓
        ├── matriculas/
        │   ├── index.php ✓
        │   ├── crear.php ✓
        │   └── editar.php ✓
        ├── participantes/
        │   ├── index.php ✓
        │   ├── crear.php ✓
        │   └── editar.php ✓
        └── certificados/
            ├── index.php ✓
            ├── crear.php ✓
            ├── editar.php ✓
            ├── emitir.php ✓    ← botón "Imprimir" → preview.php
            ├── anular.php ✓
            └── preview.php ✓   ← vista previa protegida (admin) + impresión
```

## URLs de acceso

- Local: `http://localhost/academy-agro/public/admin/login.php`
- Producción: `https://academy.industriaagroecologica.pe/admin/login.php`

## Rutas require_once en admin/

- Archivos en `public/admin/` (nivel directo): `__DIR__ . '/../../core/'`
- Archivos en `public/admin/cursos|ediciones|matriculas|participantes|certificados/`: `__DIR__ . '/../../../core/'`

## Arquitectura core

| Archivo | Rol |
|---|---|
| `core/config.php` | Constantes globales (DB, rutas, dominio) — detección automática de entorno por hostname |
| `core/db.php` | Clase `DB` singleton — PDO con prepared statements |
| `core/auth.php` | Sesiones seguras, CSRF, protección de rutas admin |
| `core/helpers.php` | UUID v4, sanitización, generación de imagen con GD |
| `core/qr.php` | Wrapper de vendor/qrcode para generar QR de URL verify |

Cada página admin incluye `core/auth.php` al inicio para verificar sesión. El flujo de certificado público (`public/verify/index.php`) no requiere sesión — carga datos por `codigo_unico` UUID y muestra información en layout dos columnas. La generación de imagen de certificado ocurre solo en `preview.php` (admin).

## Detección de entorno automática (config.php)

`$_SERVER['SERVER_NAME']` determina el entorno automáticamente — no editar manualmente:

| Condición | ENV | DB_HOST | BASE_URL |
|---|---|---|---|
| `localhost` / `127.0.0.1` / `::1` | `development` | `201.148.104.226` | `http://localhost/academy-agro/public` |
| cualquier otro hostname | `production` | `localhost` | `https://academy.industriaagroecologica.pe` |

## Base de datos — tablas

- `admins` — usuarios del panel
- `cursos` — catálogo de cursos (`id`, `nombre`, `descripcion`, `instructor_default`, `activo`, `created_at`) — sin fechas ni horas
- `ediciones` — dictados de un curso (`id`, `curso_id` FK, `nombre_edicion`, `fecha_inicio`, `fecha_fin`, `total_horas`, `instructor`, `activo`, `created_at`) — un curso puede tener múltiples ediciones
- `participantes` — personas que toman cursos
- `matriculas` — vincula participante con edición (`id`, `edicion_id` FK, `participante_id` FK, `estado` enum(`en_curso`/`aprobado`/`desaprobado`/`abandono`), `nota`, `culmino`, `created_at`) — solo los `aprobado` con `culmino=1` pueden recibir certificado
- `certificados` — plantilla por curso (`modelo_imagen` = ruta imagen base JPG/PNG) — `UNIQUE KEY uq_cert_curso (curso_id)` — un solo template por curso; para instalaciones existentes: `ALTER TABLE certificados ADD UNIQUE KEY uq_cert_curso (curso_id)`
- `certificado_participante` — emisión individual (`codigo_unico` UUID v4), vinculado a `matricula_id` (no directamente a `participante_id`)
- `login_intentos` — rate limiting (máx 5 intentos, bloqueo 15 min)

## Flujo de negocio

1. Crear curso → crear certificado (plantilla) del curso
2. Crear edición del curso (dictado con fechas, horas, instructor)
3. Matricular participantes en la edición
4. Registrar nota y estado del participante en la matrícula
5. Emitir certificado **solo** a participantes con `estado=aprobado` y `culmino=1`

## Certificados

- Cliente tiene imágenes base JPG/PNG del certificado diseñado
- Al generar o verificar → superponer el nombre del participante sobre imagen base usando GD Library PHP
- `codigo_unico` es UUID v4 (aleatorio, no predecible)
- URL pública: `academy.industriaagroecologica.pe/verify/?code=UUID`
- QR generado en `public/assets/img/qr/{codigo_unico}.png` (constante `BASE_URL`, no `APP_URL`)
- En `public/admin/certificados/emitir.php`, la fila de cada emisión activa tiene: **Ver · Imprimir · Copiar link · Descargar QR · Anular**
  - "Ver": abre `VERIFY_URL/?code=UUID` (página pública) en nueva pestaña
  - "Imprimir": abre `ADMIN_URL/certificados/preview.php?code=UUID&edicion_id=X` (admin, protegido) en nueva pestaña — permite ver e imprimir el certificado
  - "Descargar QR": `<a href="BASE_URL/assets/img/qr/{uuid}.png" download="qr-{uuid}.png" class="btn-qr">` — azul, sin JS
- **Re-emisión tras anulación**: al emitir a un participante con certificado anulado, se hace `UPDATE` reactivando el registro existente (nuevo UUID, nueva fecha, `anulado=0`, campos de anulación a NULL) en lugar de INSERT — evita `duplicate entry` por `uq_cert_matricula`. El QR se regenera siempre con el nuevo UUID.

### Generación de imagen de certificado (GD)

- **Función**: `generar_imagen_certificado($datos)` en `core/helpers.php`
- **Imagen base**: `CERT_IMG_PATH/{modelo_imagen}` (JPG o PNG) — `CERT_IMG_PATH = PUBLIC_PATH . '/assets/img/certificados'` (verificado correcto en config.php y helpers.php)
- **Dimensiones de referencia**: 2000×1414 px
- **Textos superpuestos**: nombre del participante centrado en x=984, y=640 (proporcional), tamaño **55 pt** — nombre del curso centrado en mismo x, **80 px más abajo** (y=cy+80), tamaño **36 pt** — misma fuente TTF y color negro para ambos
- **QR superpuesto**: 150×150 px — posición `$qr_x = $cx - 850`, `$qr_y = $cy_curso_final + 50` (debajo del último texto del curso) — cargado desde `PUBLIC_PATH/assets/img/qr/{codigo_unico}.png`; si no existe, se omite sin error
- **Texto de verificación debajo del QR**: 3 líneas fijas — `"Escanea el QR o visita:"` / `"academy.industriaagroecologica.pe"` / `"/verify/?code=" . substr($codigo_unico, 0, 8) . "..."` — tamaño **13pt** — interlineado `$size_url * 1.4` — centrado horizontalmente en `$cx_url = $qr_x + 75` (centro del QR) — `$cy_url = $qr_y + 150 + 15` (debajo del QR + 15px margen) — color gris oscuro `(80, 80, 80)` — fallback GD interno si no hay TTF
- **Fuentes TTF** (orden de preferencia): `Cinzel-VariableFont_wght.ttf` → `GreatVibes-Regular.ttf` → `Cinzel-Regular.ttf` → `OpenSans-Bold.ttf` — en `public/assets/fonts/`. Sin fuente TTF usa fallback GD interno. Nota: el servidor de producción tiene `Cinzel-VariableFont_wght.ttf` (no `Cinzel-Regular.ttf`).
- **Color texto**: negro puro (0, 0, 0)
- **Imagen generada**: `public/assets/img/generados/{codigo_unico}.jpg` — carpeta separada de las imágenes base — usa `PUBLIC_PATH . '/assets/img/generados'` (verificado: NO usa `CERT_IMG_PATH . '/generados'`)
- **URL pública**: `BASE_URL/assets/img/generados/{codigo_unico}.jpg` — función `url_imagen_certificado()`
- **Generación lazy**: `public/admin/certificados/preview.php` genera la imagen al primer acceso si no existe, o si la imagen base (`CERT_IMG_PATH/{modelo_imagen}`) es más reciente que la imagen generada (`filemtime` comparado)
- **Página preview.php**: muestra la imagen generada directamente; fallback a vista HTML si no puede generarse; `@media print` oculta el admin bar mostrando solo la imagen
- **Página verify pública**: NO genera imagen — solo muestra datos en checklist; compartir LinkedIn disponible si válido

### Página pública de verificación (`public/verify/index.php`)

- **Diseño**: dos columnas — panel izquierdo verde oscuro con logo + branding; panel derecho blanco/crema con datos
- **Panel izquierdo**: sticky (desktop), full-width (mobile) — logo centrado sobre fondo #1a3d2b con patrón decorativo
- **Panel derecho**: badge de estado (verde "Certificado Válido" / rojo "Anulado" / neutral "sin código") + checklist con checkmarks + medalla SVG + código truncado + botón LinkedIn
- **Checklist**: Participante, Curso, Edición, Inicio, Fin, Horas, Instructor — iconos verdes si válido, grises si anulado
- **Sin redirección**: errores y estados inválidos se muestran en la misma página con mensaje elegante
- **Query sin `AND cp.anulado = 0`**: permite mostrar estado "anulado" con datos visibles

### Página preview de admin (`public/admin/certificados/preview.php`)

- **Acceso**: protegido por `require_login()` — solo administradores
- **URL**: `ADMIN_URL/certificados/preview.php?code=UUID&edicion_id=X`
- **Parámetros**: `code` = UUID del certificado; `edicion_id` = para el botón "Volver"
- **Volver**: enlaza a `emitir.php?edicion_id=X#emisiones`
- **Imprimir**: botón en admin bar + botón al pie de la imagen; `@media print` oculta admin bar
- **Muestra todos los estados**: query sin filtro `anulado=0` — admin puede previsualizar certs anulados también

## Seguridad — reglas que aplican siempre

- `password_hash()` bcrypt para contraseñas
- Regenerar ID de sesión en login/logout
- Token CSRF en **todos** los formularios POST
- Headers de seguridad HTTP en cada respuesta
- **Solo prepared statements** — cero concatenación de SQL
- Validar y sanitizar todos los inputs antes de usar
- `.htaccess` bloqueando acceso directo a `core/` y `vendor/`
- Rate limiting en login (máx 5 intentos, bloqueo 15 min)

## UI/UX

- Panel admin: profesional, limpio, moderno — paleta verde/tierra alineada al rubro agroecológico
- Página pública del certificado: elegante, que inspire confianza, apta para compartir en LinkedIn
- CSS propio de calidad, sin frameworks externos pesados — responsive en todos los módulos

## Estado

Todos los módulos completados. Sistema funcional end-to-end. Código migrado a PHP 5.6 compatible.

### Assets y seguridad — reglas verificadas

- **URLs de assets**: usar siempre `<?= BASE_URL ?>/assets/...` — nunca URLs absolutas con `http://localhost/...`
- **CSP en `.htaccess`**: permite `fonts.googleapis.com` en `style-src` y `fonts.gstatic.com` en `font-src` para Google Fonts

### Git — archivos de preparación

- `.gitignore` — excluye `core/config.php`, archivos de debug, `img/qr/`, `img/certificados/`, logs, zips — **`public/assets/img/generados/` NO está excluido**: agregar al `.gitignore` para evitar commitear imágenes generadas de certificados
- `core/config.example.php` — plantilla con `DB_PASS = 'TU_PASSWORD_AQUI'`; los desarrolladores copian esto a `core/config.php`
- `README.md` — descripción, requisitos, instrucciones de instalación y estructura
- `schema.sql` — **ADVERTENCIA: esquema desactualizado**. No refleja la estructura actual: le faltan las tablas `ediciones` y `matriculas`, y `certificado_participante` referencia `participante_id` en lugar de `matricula_id`. No usar para crear la BD desde cero; crear las tablas faltantes manualmente según la documentación de "Base de datos — tablas" en este archivo.

### Archivos de debug — no commitear

- `public/admin/certificados/emitir_test.php` — archivo de prueba; **no está en `.gitignore`**, eliminarlo o agregarlo antes de subir a producción
- `test_conexion.php` (raíz) y `debug_auth_.php` (raíz) — sí están en `.gitignore`

### Debug temporal — emitir.php

`public/admin/certificados/emitir.php` tiene al inicio (justo tras `<?php`) un bloque temporal de captura de errores para diagnóstico en producción:

```php
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../../error_emitir.log');
error_reporting(E_ALL);
```

El log se escribe en `error_emitir.log` en la raíz del proyecto. **Eliminar este bloque una vez resuelto el problema en producción.**

## Módulo de autoregistro público (`public/registro/`)

### Flujo

1. Admin copia el link de inscripción desde **Ediciones → Copiar link** (`BASE_URL/registro/?edicion_id=X`)
2. Participante abre la URL → ve banner con datos del curso/edición
3. Ingresa su DNI → onblur hace fetch AJAX a `buscar_dni.php` → autocompleta campos si el participante ya existe
4. Completa el formulario y envía
5. Sistema hace **upsert** del participante (INSERT si es nuevo, UPDATE si ya existe por DNI)
6. Verifica si ya tiene matrícula en esa edición:
   - Si ya matriculado → mensaje "Ya estás registrado"
   - Si no → INSERT en `matriculas` con `estado='en_curso'`
7. Muestra pantalla de éxito con nombre del curso y edición

### Archivos

- `public/registro/index.php` — página pública del formulario
- `public/registro/buscar_dni.php` — endpoint AJAX GET `?dni=X` → JSON o null

### Detalles técnicos

- **Sesión**: `ACADEMY_REG` (separada de la sesión admin `ACADEMY_SESS`) — solo para CSRF
- **CSRF**: funciones `reg_csrf_token()`, `reg_csrf_field()`, `reg_csrf_verify()` definidas en el propio archivo (no usa `auth.php`)
- **No requiere login** — página completamente pública
- **DNI**: mayúsculas automáticas (JS + strtoupper en PHP) — validación `/^[A-Za-z0-9]{6,20}$/`
- **Edición inactiva** (`activo=0`) → error elegante, no permite inscripción
- **Sin edicion_id válido** → pantalla de error "Enlace inválido"
- **CSP header**: incluye `fonts.googleapis.com` / `fonts.gstatic.com` (Google Fonts)
- `data-submit-once="true"` — previene doble envío via `public/assets/js/app.js`

### Botón "Copiar link" en ediciones/index.php

- Añadido en columna Acciones de cada edición
- Copia `BASE_URL/registro/?edicion_id={id}` al portapapeles via `navigator.clipboard` (con fallback `execCommand`)
- Feedback visual 2 segundos: botón cambia a verde con "¡Copiado!"
- Estilo púrpura (`btn-link`) para distinguirse de los demás botones de acción

### Pendiente

- Subir todo el proyecto actualizado al servidor de producción
- Probar flujo completo en producción
- Agregar imagen base real del certificado (`public/assets/img/certificados/`)
- **Fuentes TrueType en `public/assets/fonts/`**: el servidor ya tiene `Cinzel-VariableFont_wght.ttf` (primera opción). Opcionales adicionales: `GreatVibes-Regular.ttf`, `OpenSans-Bold.ttf`. Sin fuentes TTF usa fallback GD interno (texto pixelado).
- **Eliminar bloque debug temporal** de `emitir.php` tras resolver errores en producción

# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Proyecto

**Academy — Industria Agroecológica Peruana** — Sistema de certificados digitales verificables en línea para cursos presenciales. Desarrollado por AlfilTech.

- Producción: `academy.industriaagroecologica.pe`
- Sitio principal cliente: `industriaagroecologica.pe`
- Si una URL de certificado no existe → redirigir a `industriaagroecologica.pe`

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
- Usar `array()` o `[]` para arrays (ambos OK en 5.4+)

### Estado de compatibilidad PHP 5.6 — archivos core/

Todos los archivos `core/` han sido revisados y son compatibles con PHP 5.6:

| Archivo | Estado |
|---|---|
| `core/config.php` | Compatible |
| `core/db.php` | Compatible |
| `core/auth.php` | Compatible — sin type hints, sin return types, session_set_cookie_params posicional |
| `core/helpers.php` | Compatible — sin type hints, sin return types, sin match(), sin mixed |
| `core/qr.php` | Compatible — sin type hints, sin return types |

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
    │   └── index.php ✓         ← página pública del certificado /?code=UUID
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
            ├── emitir.php ✓
            └── anular.php ✓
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

Cada página admin incluye `core/auth.php` al inicio para verificar sesión. El flujo de certificado público (`public/verify/index.php`) no requiere sesión — carga datos por `codigo_unico` UUID y superpone texto sobre imagen base con GD Library.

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
- `certificados` — plantilla por curso (`modelo_imagen` = ruta imagen base JPG/PNG)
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
- Al generar o verificar → superponer datos del participante sobre imagen base usando GD Library PHP
- `codigo_unico` es UUID v4 (aleatorio, no predecible)
- URL pública: `academy.industriaagroecologica.pe/verify/?code=UUID`
- QR generado en `public/assets/img/qr/{codigo_unico}.png` (constante `BASE_URL`, no `APP_URL`)
- En `public/admin/certificados/emitir.php`, la fila de cada emisión activa tiene: **Ver · Copiar link · Descargar QR · Anular**
  - "Descargar QR": `<a href="BASE_URL/assets/img/qr/{uuid}.png" download="qr-{uuid}.png" class="btn-qr">` — azul, sin JS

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

- `.gitignore` — excluye `core/config.php`, archivos de debug, `img/qr/`, `img/certificados/`, logs, zips
- `core/config.example.php` — plantilla con `DB_PASS = 'TU_PASSWORD_AQUI'`; los desarrolladores copian esto a `core/config.php`
- `README.md` — descripción, requisitos, instrucciones de instalación y estructura

### Pendiente

- Subir todo el proyecto actualizado al servidor de producción
- Probar flujo completo en producción
- Agregar imagen base real del certificado (`public/assets/img/certificados/`)
- Subir fuentes TrueType a `public/assets/fonts/` para GD (OpenSans-Bold.ttf, OpenSans-Regular.ttf) — sin ellas usa fallback GD

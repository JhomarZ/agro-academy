# Academy — Industria Agroecológica Tocache SAC

Sistema de certificados digitales verificables en línea para cursos presenciales.  
Desarrollado por **AlfilTech**.

- Producción: [academy.industriaagroecologica.pe](https://academy.industriaagroecologica.pe)
- Sitio principal: [industriaagroecologica.pe](https://industriaagroecologica.pe)

---

## Requisitos

- PHP 5.6+ (con extensiones: PDO, PDO_MySQL, GD)
- MariaDB / MySQL
- Apache con `mod_rewrite` habilitado
- XAMPP (desarrollo local) o cPanel con PHP 5.6 (producción)

---

## Instalación

### 1. Clonar el repositorio

```bash
git clone <url-del-repo> academy-agro
```

Colocar la carpeta en `htdocs/` (XAMPP) o en la raíz del hosting.

### 2. Configurar la base de datos

Copiar el archivo de ejemplo y completar los valores:

```bash
cp core/config.example.php core/config.php
```

Editar `core/config.php` y reemplazar `TU_PASSWORD_AQUI` con la contraseña real de la base de datos.

La detección de entorno es automática:

| Hostname | Entorno | DB_HOST |
|---|---|---|
| `localhost` / `127.0.0.1` / `::1` | development | IP directa del servidor BD |
| cualquier otro | production | `localhost` (cPanel) |

### 3. Importar la base de datos

Importar el schema SQL en la base de datos `industr2__academy` (o la que corresponda).

### 4. Crear directorios generados

```bash
mkdir -p public/assets/img/qr
mkdir -p public/assets/img/certificados
```

Estos directorios están en `.gitignore` y deben existir con permisos de escritura para el servidor web.

### 5. Assets opcionales

- Subir imagen base del certificado a `public/assets/img/certificados/`
- Subir fuentes TrueType a `public/assets/fonts/` para mejor renderizado con GD:
  - `OpenSans-Bold.ttf`
  - `OpenSans-Regular.ttf`

---

## Acceso

- Local: `http://localhost/academy-agro/public/admin/login.php`
- Producción: `https://academy.industriaagroecologica.pe/admin/login.php`

---

## Estructura de carpetas

```
academy-agro/
├── core/
│   ├── config.php          ← configuración (NO incluido en Git)
│   ├── config.example.php  ← plantilla de configuración
│   ├── db.php              ← clase DB singleton (PDO)
│   ├── auth.php            ← sesiones, CSRF, protección de rutas
│   ├── helpers.php         ← UUID, sanitización, generación de imagen GD
│   └── qr.php              ← wrapper para generar QR
├── vendor/
│   └── qrcode/             ← PHP QR Code (copiado manualmente, sin Composer)
├── public/
│   ├── index.php           ← redirige a industriaagroecologica.pe
│   ├── .htaccess
│   ├── verify/
│   │   └── index.php       ← página pública del certificado /?code=UUID
│   ├── assets/
│   │   ├── css/app.css
│   │   ├── js/app.js
│   │   └── img/
│   │       ├── logo.png
│   │       ├── firma.png
│   │       ├── qr/         ← QR generados (NO incluidos en Git)
│   │       └── certificados/ ← imágenes base (NO incluidas en Git)
│   └── admin/              ← panel de administración
│       ├── login.php
│       ├── logout.php
│       ├── dashboard.php
│       ├── cursos/
│       ├── ediciones/
│       ├── matriculas/
│       ├── participantes/
│       └── certificados/
├── .gitignore
├── CLAUDE.md
└── README.md
```

---

## Flujo de negocio

1. Crear curso → crear plantilla de certificado para el curso
2. Crear edición del curso (dictado con fechas, horas, instructor)
3. Matricular participantes en la edición
4. Registrar nota y estado (`aprobado` + `culmino=1`)
5. Emitir certificado — genera imagen y UUID verificable en línea

---

## Stack

- **Backend**: PHP 5.6+ (sin frameworks, sin Composer)
- **Base de datos**: MariaDB con PDO y prepared statements
- **Frontend**: HTML/CSS/JS vanilla — sin frameworks externos
- **Imágenes**: GD Library para superposición de texto sobre certificado
- **QR**: PHP QR Code (vendor local)

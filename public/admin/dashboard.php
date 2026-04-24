<?php
/**
 * admin/dashboard.php
 * Panel principal — resumen estadístico y últimas emisiones.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

require_once __DIR__ . '/../../core/auth.php';
require_login();

// ─── Datos para las tarjetas ──────────────────────────────────────────────────

$_row = DB::fetchOne("SELECT COUNT(*) AS n FROM cursos WHERE activo = 1");
$total_cursos = (int)($_row ? $_row['n'] : 0);

$_row = DB::fetchOne("SELECT COUNT(*) AS n FROM participantes");
$total_participantes = (int)($_row ? $_row['n'] : 0);

$_row = DB::fetchOne("SELECT COUNT(*) AS n FROM certificado_participante WHERE anulado = 0");
$total_emitidos = (int)($_row ? $_row['n'] : 0);

$_row = DB::fetchOne("SELECT COUNT(*) AS n FROM certificado_participante WHERE anulado = 1");
$total_anulados = (int)($_row ? $_row['n'] : 0);

// ─── Últimos 5 certificados emitidos ─────────────────────────────────────────

$ultimos = DB::fetchAll(
    "SELECT cp.codigo_unico,
            cp.fecha_emision,
            cp.anulado,
            p.nombre_completo,
            c.nombre AS curso_nombre
       FROM certificado_participante cp
       JOIN matriculas      m  ON cp.matricula_id    = m.id
       JOIN participantes   p  ON m.participante_id  = p.id
       JOIN certificados    ce ON cp.certificado_id  = ce.id
       JOIN cursos          c  ON ce.curso_id        = c.id
      ORDER BY cp.created_at DESC
      LIMIT 5"
);

$admin_nombre = htmlspecialchars($_SESSION['admin_user'], ENT_QUOTES, 'UTF-8');
$active_nav   = 'dashboard';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Panel Academy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ── Reset & variables ──────────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --verde-oscuro:  #1a3d2b;
            --verde-medio:   #2d6a4f;
            --verde-claro:   #40916c;
            --verde-suave:   #d8f3dc;
            --verde-hover:   #1b4d35;
            --tierra:        #8b5e3c;
            --tierra-claro:  #c4956a;
            --crema:         #f8f4ef;
            --fondo:         #f3f4f6;
            --blanco:        #ffffff;
            --gris-texto:    #374151;
            --gris-medio:    #6b7280;
            --gris-borde:    #e5e7eb;
            --sidebar-w:     240px;
            --topbar-h:      64px;
            --radio:         12px;
            --radio-sm:      8px;
            --sombra:        0 1px 4px rgba(0,0,0,0.08);
            --sombra-md:     0 4px 16px rgba(0,0,0,0.10);
            --transition:    0.18s ease;
        }

        html, body {
            height: 100%;
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--fondo);
            color: var(--gris-texto);
            font-size: 14px;
        }

        a { color: inherit; text-decoration: none; }

        /* ── Layout principal ───────────────────────────────────────────────── */
        .layout { display: flex; min-height: 100vh; }

        /* ── Sidebar ────────────────────────────────────────────────────────── */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--verde-oscuro);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            z-index: 100;
            transition: transform var(--transition);
        }

        .sidebar-brand {
            height: var(--topbar-h);
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            flex-shrink: 0;
        }

        .sidebar-brand img {
            height: 50px;
            width: auto;
            object-fit: contain;
            /*filter: brightness(0) invert(1);*/
            opacity: 0.9;
        }

        .sidebar-brand-text strong {
            display: block;
            font-size: 0.85rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.2;
        }

        .sidebar-brand-text span {
            font-size: 0.68rem;
            color: rgba(255,255,255,0.5);
        }

        .sidebar-nav {
            flex: 1;
            padding: 1rem 0.75rem;
            overflow-y: auto;
        }

        .nav-label {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: rgba(255,255,255,0.35);
            text-transform: uppercase;
            padding: 0.75rem 0.5rem 0.35rem;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.6rem 0.75rem;
            border-radius: var(--radio-sm);
            color: rgba(255,255,255,0.7);
            font-size: 0.875rem;
            font-weight: 500;
            transition: background var(--transition), color var(--transition);
            cursor: pointer;
            margin-bottom: 2px;
        }

        .nav-item:hover  { background: rgba(255,255,255,0.08); color: #fff; }
        .nav-item.active { background: rgba(255,255,255,0.14); color: #fff; }

        .nav-item svg {
            width: 18px; height: 18px;
            flex-shrink: 0;
            opacity: 0.8;
        }

        .nav-item.active svg { opacity: 1; }

        .sidebar-footer {
            padding: 1rem 0.75rem;
            border-top: 1px solid rgba(255,255,255,0.08);
        }

        /* ── Topbar ─────────────────────────────────────────────────────────── */
        .topbar {
            position: fixed;
            top: 0;
            left: var(--sidebar-w);
            right: 0;
            height: var(--topbar-h);
            background: var(--blanco);
            border-bottom: 1px solid var(--gris-borde);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            z-index: 90;
            box-shadow: var(--sombra);
        }

        .topbar-left { display: flex; align-items: center; gap: 0.75rem; }

        .btn-menu {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--gris-medio);
            padding: 6px;
            border-radius: var(--radio-sm);
        }

        .btn-menu:hover { background: var(--fondo); }
        .btn-menu svg { width: 20px; height: 20px; }

        .topbar-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--verde-oscuro);
        }

        .topbar-right { display: flex; align-items: center; gap: 1rem; }

        .admin-chip {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--verde-suave);
            border-radius: 999px;
            padding: 0.3rem 0.85rem 0.3rem 0.4rem;
        }

        .admin-avatar {
            width: 28px; height: 28px;
            border-radius: 50%;
            background: var(--verde-medio);
            display: flex; align-items: center; justify-content: center;
            color: #fff;
            font-size: 0.7rem;
            font-weight: 700;
            flex-shrink: 0;
        }

        .admin-chip span { font-size: 0.8rem; font-weight: 600; color: var(--verde-oscuro); }

        .btn-logout {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.875rem;
            background: none;
            border: 1.5px solid var(--gris-borde);
            border-radius: var(--radio-sm);
            color: var(--gris-medio);
            font-size: 0.8rem;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            transition: background var(--transition), border-color var(--transition), color var(--transition);
        }

        .btn-logout:hover { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
        .btn-logout svg { width: 15px; height: 15px; }

        /* ── Contenido principal ────────────────────────────────────────────── */
        .main {
            margin-left: var(--sidebar-w);
            margin-top: var(--topbar-h);
            padding: 2rem 1.75rem;
            flex: 1;
            min-width: 0;
        }

        .page-header { margin-bottom: 1.75rem; }

        .page-header h1 {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--verde-oscuro);
            margin-bottom: 0.2rem;
        }

        .page-header p { font-size: 0.85rem; color: var(--gris-medio); }

        /* ── Tarjetas de resumen ────────────────────────────────────────────── */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .card {
            background: var(--blanco);
            border-radius: var(--radio);
            padding: 1.35rem 1.25rem;
            box-shadow: var(--sombra);
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            border: 1px solid var(--gris-borde);
            transition: box-shadow var(--transition), transform var(--transition);
        }

        .card:hover { box-shadow: var(--sombra-md); transform: translateY(-2px); }

        .card-icon {
            width: 46px; height: 46px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .card-icon svg { width: 22px; height: 22px; }

        .card-icon.verde  { background: var(--verde-suave); color: var(--verde-medio); }
        .card-icon.tierra { background: #fdf3e7; color: var(--tierra); }
        .card-icon.azul   { background: #eff6ff; color: #3b82f6; }
        .card-icon.rojo   { background: #fef2f2; color: #ef4444; }

        .card-body {}
        .card-value { font-size: 1.75rem; font-weight: 700; color: var(--verde-oscuro); line-height: 1; margin-bottom: 0.3rem; }
        .card-label { font-size: 0.78rem; color: var(--gris-medio); font-weight: 500; }

        /* ── Sección tabla ──────────────────────────────────────────────────── */
        .section {
            background: var(--blanco);
            border-radius: var(--radio);
            border: 1px solid var(--gris-borde);
            box-shadow: var(--sombra);
            overflow: hidden;
        }

        .section-header {
            padding: 1.1rem 1.35rem;
            border-bottom: 1px solid var(--gris-borde);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .section-header h2 { font-size: 0.95rem; font-weight: 600; color: var(--verde-oscuro); }
        .section-header p  { font-size: 0.78rem; color: var(--gris-medio); margin-top: 1px; }

        .btn-ver-todos {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--verde-medio);
            padding: 0.35rem 0.75rem;
            border: 1.5px solid var(--verde-suave);
            border-radius: var(--radio-sm);
            transition: background var(--transition);
        }

        .btn-ver-todos:hover { background: var(--verde-suave); }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.825rem;
        }

        thead th {
            padding: 0.7rem 1.25rem;
            text-align: left;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gris-medio);
            background: var(--fondo);
            border-bottom: 1px solid var(--gris-borde);
            white-space: nowrap;
        }

        tbody tr { border-bottom: 1px solid var(--gris-borde); transition: background var(--transition); }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: #fafafa; }

        tbody td { padding: 0.85rem 1.25rem; vertical-align: middle; }

        .td-nombre { font-weight: 600; color: var(--verde-oscuro); }
        .td-curso  { color: var(--gris-texto); max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .td-codigo { font-family: monospace; font-size: 0.75rem; color: var(--gris-medio); }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .badge-activo  { background: var(--verde-suave); color: var(--verde-medio); }
        .badge-anulado { background: #fef2f2; color: #ef4444; }

        .empty-row td {
            text-align: center;
            padding: 2.5rem;
            color: var(--gris-medio);
            font-size: 0.85rem;
        }

        /* ── Responsive ─────────────────────────────────────────────────────── */
        @media (max-width: 1100px) {
            .cards-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .topbar { left: 0; }
            .main { margin-left: 0; padding: 1.25rem 1rem; }
            .btn-menu { display: flex; }
            .admin-chip span { display: none; }
            .cards-grid { grid-template-columns: repeat(2, 1fr); gap: 0.875rem; }
            .overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 99; }
            .overlay.open { display: block; }
        }

        @media (max-width: 480px) {
            .cards-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="layout">

    <!-- ── Sidebar ──────────────────────────────────────────────────────────── -->
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <!-- ── Topbar ────────────────────────────────────────────────────────────── -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="btn-menu" onclick="toggleSidebar()" aria-label="Menú">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <span class="topbar-title">Dashboard</span>
        </div>
        <div class="topbar-right">
            <div class="admin-chip">
                <div class="admin-avatar"><?= mb_strtoupper(mb_substr($admin_nombre, 0, 1)) ?></div>
                <span><?= $admin_nombre ?></span>
            </div>
            <a href="<?= ADMIN_URL ?>/logout.php">
                <button class="btn-logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Salir
                </button>
            </a>
        </div>
    </header>

    <!-- ── Contenido ─────────────────────────────────────────────────────────── -->
    <main class="main">

        <div class="page-header">
            <h1>Bienvenido, <?= $admin_nombre ?></h1>
            <p>Resumen general del sistema de certificados — <?= date('d/m/Y') ?></p>
        </div>

        <!-- Tarjetas -->
        <div class="cards-grid">

            <div class="card">
                <div class="card-icon verde">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                </div>
                <div class="card-body">
                    <div class="card-value"><?= $total_cursos ?></div>
                    <div class="card-label">Cursos activos</div>
                </div>
            </div>

            <div class="card">
                <div class="card-icon tierra">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
                </div>
                <div class="card-body">
                    <div class="card-value"><?= $total_participantes ?></div>
                    <div class="card-label">Participantes registrados</div>
                </div>
            </div>

            <div class="card">
                <div class="card-icon azul">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                </div>
                <div class="card-body">
                    <div class="card-value"><?= $total_emitidos ?></div>
                    <div class="card-label">Certificados emitidos</div>
                </div>
            </div>

            <div class="card">
                <div class="card-icon rojo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                </div>
                <div class="card-body">
                    <div class="card-value"><?= $total_anulados ?></div>
                    <div class="card-label">Certificados anulados</div>
                </div>
            </div>

        </div>

        <!-- Tabla últimos certificados -->
        <div class="section">
            <div class="section-header">
                <div>
                    <h2>Últimas emisiones</h2>
                    <p>Los 5 certificados emitidos más recientemente</p>
                </div>
                <a href="<?= ADMIN_URL ?>/certificados/index.php" class="btn-ver-todos">Ver todos</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Participante</th>
                            <th>Curso</th>
                            <th>Fecha emisión</th>
                            <th>Código</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($ultimos)): ?>
                        <tr class="empty-row">
                            <td colspan="5">No hay certificados emitidos aún.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ultimos as $row): ?>
                        <tr>
                            <td class="td-nombre"><?= htmlspecialchars($row['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="td-curso"><?= htmlspecialchars($row['curso_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($row['fecha_emision'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="td-codigo"><?= htmlspecialchars(substr($row['codigo_unico'], 0, 8), ENT_QUOTES, 'UTF-8') ?>…</td>
                            <td>
                                <?php if ($row['anulado']): ?>
                                    <span class="badge badge-anulado">Anulado</span>
                                <?php else: ?>
                                    <span class="badge badge-activo">Activo</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
}
</script>

</body>
</html>

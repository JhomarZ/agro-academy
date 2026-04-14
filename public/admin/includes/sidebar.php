<?php
/**
 * admin/includes/sidebar.php
 * Sidebar reutilizable. Requiere $active_nav definida antes de incluir.
 * Valores: 'dashboard' | 'cursos' | 'participantes' | 'certificados'
 */
$active_nav = isset($active_nav) ? $active_nav : '';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo Academy">
        <div class="sidebar-brand-text">
            <strong>Academy</strong>
            <span>Panel Admin</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">Principal</div>
        <a href="<?= ADMIN_URL ?>/dashboard.php" class="nav-item <?= $active_nav === 'dashboard' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Dashboard
        </a>

        <div class="nav-label">Gestión</div>
        <a href="<?= ADMIN_URL ?>/cursos/index.php" class="nav-item <?= $active_nav === 'cursos' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            Cursos
        </a>
        <a href="<?= ADMIN_URL ?>/ediciones/index.php" class="nav-item <?= $active_nav === 'ediciones' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Ediciones
        </a>
        <a href="<?= ADMIN_URL ?>/participantes/index.php" class="nav-item <?= $active_nav === 'participantes' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
            Participantes
        </a>
        <a href="<?= ADMIN_URL ?>/matriculas/index.php" class="nav-item <?= $active_nav === 'matriculas' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
            Matrículas
        </a>
        <a href="<?= ADMIN_URL ?>/certificados/index.php" class="nav-item <?= $active_nav === 'certificados' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
            Certificados
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= ADMIN_URL ?>/logout.php" class="nav-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Cerrar sesión
        </a>
    </div>
</aside>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

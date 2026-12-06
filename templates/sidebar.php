<!-- BARRA SUPERIOR MÓVIL (Visible solo en pantallas pequeñas) -->
<div class="barra-movil-superior d-md-none">
    <a href="dashboard.php" class="text-decoration-none d-flex align-items-center">
        <img src="img/medi_logo.svg" alt="Logo MediPortal" style="height: 28px; width: auto;">
    </a>
    <button type="button" class="btn-menu-movil" id="btnMenuMovil" aria-label="Abrir menú lateral" aria-expanded="false">
        <i class="bi bi-list fs-4"></i>
    </button>
</div>

<!-- FONDO OSCURO MÓVIL -->
<div class="sidebar-backdrop d-md-none" id="sidebarBackdrop"></div>

<!-- BARRA LATERAL (SIDEBAR REUTILIZABLE, RETRAÍBLE Y RESPONSIVE) -->
<nav class="barra-lateral d-flex flex-column justify-content-between" id="barraLateral" aria-label="Menú principal">
    <div>
        <!-- Cabecera del Sidebar: Logo + Botón Retraer/Cerrar -->
        <div class="cabecera-sidebar">
            <a href="dashboard.php" class="logo-completo text-decoration-none" title="Ir al inicio">
                <img src="img/medi_logo.svg" alt="Logo MediPortal" style="width: 140px; height: auto;">
            </a>
            <button type="button" class="btn-toggle-sidebar d-none d-md-inline-flex" id="btnToggleSidebar" title="Contraer menú" aria-label="Contraer o expandir menú lateral">
                <i class="bi bi-chevron-left" id="iconoToggleSidebar"></i>
            </button>
            <button type="button" class="btn-toggle-sidebar d-inline-flex d-md-none" id="btnCerrarMovil" title="Cerrar menú" aria-label="Cerrar menú lateral">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- Sección Workspace -->
        <div class="bloque-menu">
            <ul class="nav flex-column lista-enlaces">
                <li class="nav-item">
                    <a href="dashboard.php" class="enlace-navegacion <?php echo ($seccion_activa === 'inicio') ? 'activo' : ''; ?>" title="Inicio">
                        <i class="bi bi-house-door"></i> <span class="texto-enlace">Inicio</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="pacientes.php" class="enlace-navegacion <?php echo ($seccion_activa === 'pacientes') ? 'activo' : ''; ?>" title="Pacientes">
                        <i class="bi bi-people"></i> <span class="texto-enlace">Pacientes</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="historiales.php" class="enlace-navegacion <?php echo ($seccion_activa === 'historiales') ? 'activo' : ''; ?>" title="Historiales clínicos">
                        <i class="bi bi-journal-medical"></i> <span class="texto-enlace">Historiales clínicos</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="vacunacion.php" class="enlace-navegacion <?php echo ($seccion_activa === 'vacunacion') ? 'activo' : ''; ?>" title="Registros de Vacunación">
                        <i class="bi bi-shield-plus"></i> <span class="texto-enlace">Registros de Vacunación</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="ayuda.php" class="enlace-navegacion <?php echo ($seccion_activa === 'ayuda') ? 'activo' : ''; ?>" title="¿Cómo usar el sistema?">
                        <i class="bi bi-file-earmark-text"></i> <span class="texto-enlace">¿Cómo usar el sistema?</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="configuracion.php" class="enlace-navegacion <?php echo ($seccion_activa === 'configuracion') ? 'activo' : ''; ?>" title="Configuración">
                        <i class="bi bi-gear"></i> <span class="texto-enlace">Configuración</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="procedures/cerrarSesion.php" class="enlace-navegacion" title="Cerrar Sesión">
                        <i class="bi bi-box-arrow-right"></i> <span class="texto-enlace">Cerrar Sesión</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
(function () {
    const body = document.body;
    const btnToggle = document.getElementById('btnToggleSidebar');
    const iconoToggle = document.getElementById('iconoToggleSidebar');
    const btnMenuMovil = document.getElementById('btnMenuMovil');
    const btnCerrarMovil = document.getElementById('btnCerrarMovil');
    const backdrop = document.getElementById('sidebarBackdrop');
    const STORAGE_KEY = 'mediportal_sidebar_colapsado';

    function aplicarEstadoEscritorio(colapsado) {
        body.classList.toggle('sidebar-colapsado', colapsado);
        if (iconoToggle) {
            iconoToggle.className = colapsado ? 'bi bi-chevron-right' : 'bi bi-chevron-left';
        }
        if (btnToggle) {
            btnToggle.title = colapsado ? 'Expandir menú' : 'Contraer menú';
        }
    }

    try {
        if (localStorage.getItem(STORAGE_KEY) === '1') {
            aplicarEstadoEscritorio(true);
        }
    } catch (e) {}

    if (btnToggle) {
        btnToggle.addEventListener('click', function () {
            const colapsado = !body.classList.contains('sidebar-colapsado');
            aplicarEstadoEscritorio(colapsado);
            try {
                localStorage.setItem(STORAGE_KEY, colapsado ? '1' : '0');
            } catch (e) {}
        });
    }

    function abrirMenuMovil() {
        body.classList.add('sidebar-movil-abierto');
        if (btnMenuMovil) btnMenuMovil.setAttribute('aria-expanded', 'true');
    }

    function cerrarMenuMovil() {
        body.classList.remove('sidebar-movil-abierto');
        if (btnMenuMovil) btnMenuMovil.setAttribute('aria-expanded', 'false');
    }

    if (btnMenuMovil) btnMenuMovil.addEventListener('click', abrirMenuMovil);
    if (btnCerrarMovil) btnCerrarMovil.addEventListener('click', cerrarMenuMovil);
    if (backdrop) backdrop.addEventListener('click', cerrarMenuMovil);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && body.classList.contains('sidebar-movil-abierto')) {
            cerrarMenuMovil();
        }
    });
})();
</script>
<?php
session_start();
include __DIR__ . '/templates/header.php';
$seccion_activa = 'pacientes';
include('procedures/bddConexion.php');
include('procedures/utilidades.php');

// 1. Obtener parámetros de ordenamiento / filtro de los combobox
$orden_fecha = $_GET['orden_fecha'] ?? 'DESC'; 
$orden_nombre = $_GET['orden_nombre'] ?? '';   
$busqueda = $_GET['busqueda'] ?? '';
$solo_vacunados = (($_GET['vacunados'] ?? '') === '1') && tabla_existe($mysqli, 'vacunas');

// 2. Construir la consulta SQL dinámica
$sql = "SELECT p.id, p.primer_nombre, p.segundo_nombre, p.primer_apellido, p.segundo_apellido,
               p.fecha_nacimiento, p.sexo, p.lugar_nacimiento, p.created_at,
               r.nombre AS nombre_representante, r.apellido AS apellido_representante,
               r.cedula AS cedula_representante, r.parentesco, r.telefono AS telefono_contacto, r.direccion
        FROM pacientes p
        LEFT JOIN representantes r ON r.id = p.representante_id
        WHERE p.activo = 1";

if ($solo_vacunados) {
    $sql .= " AND p.id IN (SELECT DISTINCT paciente_id FROM vacunas)";
}

if (!empty($busqueda)) {
    $busqueda_escape = $mysqli->real_escape_string($busqueda);
    $sql .= " AND (p.primer_nombre LIKE '%$busqueda_escape%'
                   OR p.segundo_nombre LIKE '%$busqueda_escape%'
                   OR p.primer_apellido LIKE '%$busqueda_escape%'
                   OR p.segundo_apellido LIKE '%$busqueda_escape%')";
}

if (!empty($orden_nombre)) {
    $orden_nombre_clean = ($orden_nombre === 'DESC') ? 'DESC' : 'ASC';
    $sql .= " ORDER BY p.primer_nombre $orden_nombre_clean, p.primer_apellido $orden_nombre_clean";
} else {
    $orden_fecha_clean = ($orden_fecha === 'ASC') ? 'ASC' : 'DESC';
    $sql .= " ORDER BY p.created_at $orden_fecha_clean";
}

$resultado_pacientes = $mysqli->query($sql);

$pacientes_filas = [];
$lista_pacientes_nombres = [];
if ($resultado_pacientes && $resultado_pacientes->num_rows > 0) {
    while ($fila_p = $resultado_pacientes->fetch_assoc()) {
        $pacientes_filas[] = $fila_p;
        $lista_pacientes_nombres[] = nombre_paciente($fila_p);
    }
}
?>

<!-- Corrección puntual para que la tabla no se rompa por clases heredadas -->
<style>
    tr.elemento-item {
        display: table-row;
    }
    tr.elemento-item td {
        vertical-align: middle !important;
    }
</style>

<body class="cuerpo-dashboard">

    <div class="contenedor-fluid-personalizado">
        <div class="fila-principal">
            
            <!-- BARRA LATERAL -->
            <?php include __DIR__ . '/templates/sidebar.php'; ?>

            <!-- CONTENIDO PRINCIPAL -->
            <main class="col-md-9 col-lg-10 ms-sm-auto area-contenido">
                
                <!-- CABECERA -->
                <header class="cabecera-principal flex-wrap gap-3">
                    <div>
                        <h2 class="titulo-pagina">Pacientes</h2>
                        <p class="subtitulo-pagina">Gestione la lista de pacientes registrados y consulte sus expedientes.</p>
                    </div>
                    <div class="acciones-cabecera">
                        <?php
                        $busqueda_sugerencias = array_map(static function ($nombre) {
                            return ['texto' => $nombre];
                        }, $lista_pacientes_nombres);
                        $busqueda_id = 'busquedaSuperiorPacientes';
                        $busqueda_form_id = 'formBusquedaSuperiorPacientes';
                        $busqueda_action = 'pacientes.php';
                        $busqueda_placeholder = 'Buscar paciente por nombre...';
                        $busqueda_valor = $busqueda;
                        include __DIR__ . '/templates/busqueda_superior.php';
                        ?>
                    </div>
                </header>

                <!-- SECCIÓN AÑADIR PACIENTE -->
                <div class="tarjeta-dashboard contenedor-seccion mb-4 h-auto" style="height: auto !important;">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                        <div>
                            <h5 class="titulo-seccion-principal mb-1">Registrar Nuevo Paciente</h5>
                            <p class="descripcion-seccion mb-0">Añada un paciente pediátrico al sistema para iniciar su expediente médico y esquema de vacunación.</p>
                        </div>
                        <a href="nuevo_paciente.php" class="boton-secundario text-decoration-none d-inline-flex align-items-center justify-content-center gap-2 py-2 px-4 whitespace-nowrap">
                            <i class="bi bi-person-plus-fill"></i> Añadir Paciente
                        </a>
                    </div>
                </div>

                <!-- TABLA DE PACIENTES -->
                  <div class="tarjeta-dashboard contenedor-seccion h-auto" style="height: auto !important;">
                    
                    <div class="encabezado-seccion flex-wrap gap-3 pb-3 mb-3 border-bottom border-light-subtle">
                        <div>
                            <h5 class="titulo-seccion-principal"><?php echo $solo_vacunados ? 'Pacientes vacunados' : 'Listado de Pacientes'; ?></h5>
                            <?php if ($solo_vacunados): ?>
                                <small class="descripcion-seccion">
                                    Mostrando pacientes con al menos una dosis registrada (<?php echo count($pacientes_filas); ?>).
                                    <a href="pacientes.php" class="enlace-accion ms-1">Ver todos</a>
                                </small>
                            <?php endif; ?>
                        </div>

                        <!-- Filtros cohesivos en vivo -->
                        <div class="d-flex flex-wrap align-items-center gap-2" id="barraFiltrosPacientes">
                            <div class="selector-paciente position-relative" data-filtro-paciente-combobox style="min-width: 210px;">
                                <input type="text"
                                       class="form-control form-control-sm selector-paciente-input"
                                       id="filtroPacienteListadoInput"
                                       placeholder="Filtrar paciente..."
                                       autocomplete="off"
                                       aria-label="Filtrar por paciente"
                                       style="border-color: #eaf4fe; background-color: #f9fcfe; color: #1e293b;">
                                <div class="selector-paciente-lista d-none" role="listbox"></div>
                                <script type="application/json" class="filtro-combobox-datos"><?php echo json_encode($lista_pacientes_nombres, JSON_UNESCAPED_UNICODE); ?></script>
                            </div>

                            <select id="filtroOrdenFecha" class="form-select form-select-sm" aria-label="Ordenar por fecha" style="width: auto; min-width: 175px; border-color: #eaf4fe; background-color: #f9fcfe; color: #1e293b;">
                                <option value="DESC" <?php echo ($orden_fecha === 'DESC') ? 'selected' : ''; ?>>Más recientes primero</option>
                                <option value="ASC" <?php echo ($orden_fecha === 'ASC') ? 'selected' : ''; ?>>Más antiguos primero</option>
                            </select>

                            <button type="button"
                                    id="btnLimpiarFiltrosPacientes"
                                    class="btn-limpiar-filtros <?php echo (!empty($busqueda) || !empty($orden_nombre) || $orden_fecha !== 'DESC') ? '' : 'd-none'; ?>"
                                    title="Limpiar filtros"
                                    aria-label="Limpiar filtros">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr style="border-bottom: 2px solid #eaf4fe; color: #64748b; font-size: 0.85rem;">
                                    <th scope="col" class="pb-3 fw-bold">PACIENTE</th>
                                    <th scope="col" class="pb-3 fw-bold">FECHA NACIMIENTO</th>
                                    <th scope="col" class="pb-3 fw-bold">FECHA REGISTRO</th>
                                    <th scope="col" class="pb-3 fw-bold">ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPacientes">
                                <?php if (!empty($pacientes_filas)): ?>
                                    <?php foreach ($pacientes_filas as $paciente): ?>
                                        <?php
                                        $antecedentes_json = json_antecedentes_paciente($mysqli, (int) $paciente['id']);
                                        $nombre_completo_fila = nombre_paciente($paciente);
                                        $fecha_ts = !empty($paciente['created_at']) ? strtotime($paciente['created_at']) : 0;
                                        ?>
                                        <tr class="elemento-item fila-paciente"
                                            data-nombre="<?php echo htmlspecialchars($nombre_completo_fila); ?>"
                                            data-fecha="<?php echo (int) $fecha_ts; ?>"
                                            style="border-bottom: 1px solid #f9fcfe;">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="icono-stat icono-azul me-3" style="width: 38px; height: 38px; font-size: 0.9rem;">
                                                        <i class="bi bi-person"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="nombre-item mb-0">
                                                            <?php echo htmlspecialchars($paciente['primer_nombre'] . ' ' . $paciente['segundo_nombre'] . ' ' . $paciente['primer_apellido'] . ' ' . $paciente['segundo_apellido']); ?>
                                                        </h6>
                                                    </div>
                                                </div>
                                            </td>

                                            <td class="text-nowrap">
                                                <span class="subtitulo-item">
                                                    <?php echo !empty($paciente['fecha_nacimiento']) ? date('d/m/Y', strtotime($paciente['fecha_nacimiento'])) : 'No registrada'; ?>
                                                </span>
                                            </td>

                                            <td class="text-nowrap">
                                                <span class="subtitulo-item">
                                                    <?php echo date('d/m/Y', strtotime($paciente['created_at'])); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div class="d-inline-flex align-items-center justify-content-start gap-2 flex-nowrap">
                                                    <a href="descargar_expediente.php?id=<?php echo (int) $paciente['id']; ?>" 
                                                       target="_blank"
                                                       class="boton-secundario text-decoration-none d-inline-flex align-items-center justify-content-center gap-1 py-1 px-2"
                                                       title="Descargar expediente médico en PDF"
                                                       style="font-size: 0.8rem; font-weight: 600; color: #dc2626 !important; background-color: #fff1f2; border-color: #fecaca;">
                                                        <i class="bi bi-file-earmark-pdf-fill"></i> 
                                                    </a>
                                                    <button type="button" 
                                                            class="boton-secundario text-decoration-none border-0 d-inline-flex align-items-center justify-content-center gap-1 py-1 px-3 btn-abrir-antecedentes"
                                                            data-id="<?php echo (int) $paciente['id']; ?>"
                                                            data-nombre="<?php echo htmlspecialchars(nombre_paciente($paciente), ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-antecedentes="<?php echo htmlspecialchars($antecedentes_json, ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-redirect="pacientes.php"
                                                            title="Gestionar antecedentes y datos de emergencia"
                                                            style="font-size: 0.8rem; font-weight: 600;">
                                                        <i class="bi bi-clipboard2-pulse"></i> 
                                                    </button>
                                                    <button type="button"
                                                            class="boton-secundario text-decoration-none border-0 d-inline-flex align-items-center justify-content-center py-1 px-2 btn-editar-paciente"
                                                            data-id="<?php echo (int) $paciente['id']; ?>"
                                                            data-origen="pacientes"
                                                            data-primer-nombre="<?php echo htmlspecialchars($paciente['primer_nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-segundo-nombre="<?php echo htmlspecialchars($paciente['segundo_nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-primer-apellido="<?php echo htmlspecialchars($paciente['primer_apellido'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-segundo-apellido="<?php echo htmlspecialchars($paciente['segundo_apellido'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-fecha-nacimiento="<?php echo htmlspecialchars($paciente['fecha_nacimiento'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-sexo="<?php echo htmlspecialchars(normalizar_sexo($paciente['sexo'] ?? '') ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-lugar-nacimiento="<?php echo htmlspecialchars($paciente['lugar_nacimiento'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-nombre-representante="<?php echo htmlspecialchars($paciente['nombre_representante'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-apellido-representante="<?php echo htmlspecialchars($paciente['apellido_representante'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-cedula-representante="<?php echo htmlspecialchars($paciente['cedula_representante'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-parentesco="<?php echo htmlspecialchars($paciente['parentesco'] ?? 'Madre', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-telefono-contacto="<?php echo htmlspecialchars($paciente['telefono_contacto'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-direccion="<?php echo htmlspecialchars($paciente['direccion'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            title="Editar datos del paciente"
                                                            aria-label="Editar datos del paciente"
                                                            style="font-size: 0.8rem; font-weight: 600;">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <a href="ver_paciente.php?id=<?php echo (int) $paciente['id']; ?>" 
                                                       class="boton-secundario text-decoration-none d-inline-flex align-items-center justify-content-center gap-1 py-1 px-3"
                                                       title="Ver expediente"
                                                       aria-label="Ver expediente"
                                                       style="font-size: 0.8rem; font-weight: 600;">
                                                        <i class="bi bi-folder2-open"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="filaSinResultadosPacientes" class="d-none">
                                        <td colspan="4" class="text-center py-4 text-muted small">
                                            <i class="bi bi-inbox fs-3 d-block mb-2 text-secondary"></i>
                                            No se encontraron pacientes con ese criterio.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted small">
                                            <i class="bi bi-inbox fs-3 d-block mb-2 text-secondary"></i>
                                            No se encontraron pacientes registrados.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div id="paginacionPacientes"></div>

                </div>

            </main>

        </div>
    </div>

    <!-- Modal de Gestión de Antecedentes -->
    <?php include __DIR__ . '/templates/modal_antecedentes.php'; ?>
    <?php include __DIR__ . '/templates/paginacion_tabla.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    (function () {
        function normalizar(texto) {
            return String(texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        const tbody = document.getElementById('tbodyPacientes');
        const inputFiltro = document.getElementById('filtroPacienteListadoInput');
        const inputBusquedaSup = document.getElementById('busquedaSuperiorPacientes');
        const formBusquedaSup = document.getElementById('formBusquedaSuperiorPacientes');
        const selectNombre = document.getElementById('filtroOrdenNombre');
        const selectFecha = document.getElementById('filtroOrdenFecha');
        const btnLimpiar = document.getElementById('btnLimpiarFiltrosPacientes');
        const subtitulo = document.getElementById('subtituloListadoPacientes');
        const filaSinResultados = document.getElementById('filaSinResultadosPacientes');
        const filas = Array.from(document.querySelectorAll('.fila-paciente'));
        const paginadorPacientes = crearPaginadorTabla({
            tbodySelector: '#tbodyPacientes',
            rowSelector: '.fila-paciente',
            emptyRowSelector: '#filaSinResultadosPacientes',
            containerId: 'paginacionPacientes',
            perPage: 5
        });

        function aplicarFiltrosYOrden() {
            const qFiltro = normalizar(inputFiltro ? inputFiltro.value : '');
            const qSup = normalizar(inputBusquedaSup ? inputBusquedaSup.value : '');
            const ordenNombre = selectNombre ? selectNombre.value : '';
            const ordenFecha = selectFecha ? selectFecha.value : 'DESC';

            const ordenadas = filas.slice().sort(function (a, b) {
                if (ordenNombre === 'ASC' || ordenNombre === 'DESC') {
                    const na = normalizar(a.dataset.nombre);
                    const nb = normalizar(b.dataset.nombre);
                    const cmp = na.localeCompare(nb, 'es');
                    return ordenNombre === 'DESC' ? -cmp : cmp;
                }
                const fa = Number(a.dataset.fecha || 0);
                const fb = Number(b.dataset.fecha || 0);
                return ordenFecha === 'ASC' ? (fa - fb) : (fb - fa);
            });

            if (tbody) {
                ordenadas.forEach(function (fila) {
                    tbody.appendChild(fila);
                });
                if (filaSinResultados) {
                    tbody.appendChild(filaSinResultados);
                }
            }

            ordenadas.forEach(function (fila) {
                const nombre = normalizar(fila.dataset.nombre);
                const okFiltro = qFiltro === '' || nombre.includes(qFiltro);
                const okSup = qSup === '' || nombre.includes(qSup);
                const mostrar = okFiltro && okSup;
                fila.dataset.filtroOculto = mostrar ? '0' : '1';
            });

            paginadorPacientes.actualizar(true);

            const hayCambios = qFiltro !== '' || qSup !== '' || ordenNombre !== '' || ordenFecha !== 'DESC';
            if (btnLimpiar) {
                btnLimpiar.classList.toggle('d-none', !hayCambios);
            }
        }

        // Combobox escribible con sugerencias para Filtrar paciente
        const combo = document.querySelector('[data-filtro-paciente-combobox]');
        if (combo && inputFiltro) {
            const lista = combo.querySelector('.selector-paciente-lista');
            const datosEl = combo.querySelector('.filtro-combobox-datos');
            let opciones = [];
            try {
                opciones = JSON.parse(datosEl ? datosEl.textContent : '[]') || [];
            } catch (e) {
                opciones = [];
            }

            let indiceActivo = -1;
            let coincidencias = [];

            function cerrar() {
                lista.classList.add('d-none');
                indiceActivo = -1;
            }

            function resaltar(idx) {
                const btns = lista.querySelectorAll('.selector-paciente-opcion');
                if (!btns.length) return;
                if (idx < 0) idx = btns.length - 1;
                if (idx >= btns.length) idx = 0;
                btns.forEach(function (b, i) { b.classList.toggle('activo', i === idx); });
                indiceActivo = idx;
                if (btns[indiceActivo]) btns[indiceActivo].scrollIntoView({ block: 'nearest' });
            }

            function renderizar(termino) {
                const filtro = normalizar(termino);
                coincidencias = filtro === ''
                    ? opciones.slice(0, 30)
                    : opciones.filter(function (o) { return normalizar(o).includes(filtro); }).slice(0, 30);

                lista.innerHTML = '';
                indiceActivo = -1;

                if (!coincidencias.length) {
                    const vacio = document.createElement('div');
                    vacio.className = 'selector-paciente-vacio';
                    vacio.textContent = 'Sin sugerencias.';
                    lista.appendChild(vacio);
                } else {
                    coincidencias.forEach(function (texto, idx) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'selector-paciente-opcion';
                        if (normalizar(texto) === normalizar(inputFiltro.value)) {
                            btn.classList.add('seleccionado');
                        }
                        btn.textContent = texto;
                        btn.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            inputFiltro.value = texto;
                            cerrar();
                            aplicarFiltrosYOrden();
                        });
                        btn.addEventListener('mouseenter', function () {
                            resaltar(idx);
                        });
                        lista.appendChild(btn);
                    });
                }

                lista.classList.remove('d-none');
            }

            inputFiltro.addEventListener('focus', function () {
                const exacto = opciones.some(function (o) { return normalizar(o) === normalizar(inputFiltro.value); });
                renderizar(exacto ? '' : inputFiltro.value);
            });

            inputFiltro.addEventListener('input', function () {
                renderizar(inputFiltro.value);
                aplicarFiltrosYOrden();
            });

            inputFiltro.addEventListener('keydown', function (e) {
                if (lista.classList.contains('d-none')) {
                    if (e.key === 'ArrowDown') renderizar(inputFiltro.value);
                    return;
                }
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    resaltar(indiceActivo + 1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    resaltar(indiceActivo - 1);
                } else if (e.key === 'Enter' && indiceActivo >= 0 && coincidencias[indiceActivo]) {
                    e.preventDefault();
                    inputFiltro.value = coincidencias[indiceActivo];
                    cerrar();
                    aplicarFiltrosYOrden();
                } else if (e.key === 'Escape') {
                    cerrar();
                }
            });

            inputFiltro.addEventListener('blur', function () {
                setTimeout(cerrar, 150);
            });
        }

        if (selectNombre) {
            selectNombre.addEventListener('change', aplicarFiltrosYOrden);
        }

        if (selectFecha) {
            selectFecha.addEventListener('change', function () {
                if (selectNombre) selectNombre.value = '';
                aplicarFiltrosYOrden();
            });
        }

        if (inputBusquedaSup) {
            inputBusquedaSup.addEventListener('input', aplicarFiltrosYOrden);
        }

        if (formBusquedaSup) {
            formBusquedaSup.addEventListener('submit', function (e) {
                e.preventDefault();
                aplicarFiltrosYOrden();
            });
        }

        if (btnLimpiar) {
            btnLimpiar.addEventListener('click', function () {
                if (inputFiltro) inputFiltro.value = '';
                if (inputBusquedaSup) inputBusquedaSup.value = '';
                if (selectNombre) selectNombre.value = '';
                if (selectFecha) selectFecha.value = 'DESC';

                if (window.location.search) {
                    window.location.href = 'pacientes.php';
                    return;
                }

                aplicarFiltrosYOrden();
            });
        }
    })();
    </script>
    <?php include __DIR__ . '/templates/modal_editar_paciente.php'; ?>
    <?php mostrar_alerta_swal(); ?>
</body>
</html>
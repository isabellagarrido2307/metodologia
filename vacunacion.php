<?php
session_start();

$seccion_activa = 'vacunacion';

include __DIR__ . '/templates/header.php';
include('procedures/bddConexion.php');
include('procedures/utilidades.php');

$busqueda = trim($_GET['busqueda'] ?? '');
$filtro_paciente = (int) ($_GET['paciente'] ?? 0);
$filtro_vacuna = trim($_GET['vacuna'] ?? '');
$filtro_dosis = trim($_GET['dosis'] ?? '');
$filtro_estado = trim($_GET['estado'] ?? '');
$estados_validos = ['por_revisar', 'proximas', 'vencidas', 'aplicada'];
$hay_filtros_activos = ($busqueda !== '' || $filtro_paciente > 0 || $filtro_vacuna !== '' || $filtro_dosis !== '' || in_array($filtro_estado, $estados_validos, true));

$tiene_vacunas = tabla_existe($mysqli, 'vacunas');

$vacunas = [];
$opciones_vacunas_filtro = [];
$opciones_dosis_filtro = [];
$total_dosis = 0;
$pacientes_vacunados = 0;
$proximas_dosis = 0;
$dosis_vencidas = 0;

if ($tiene_vacunas) {
    $sql = "SELECT v.*, v.paciente_id AS id_paciente,
                   p.primer_nombre, p.segundo_nombre, p.primer_apellido, p.segundo_apellido
            FROM vacunas v
            INNER JOIN pacientes p ON p.id = v.paciente_id";

    $condiciones = [];
    $tipos = '';
    $parametros = [];

    if ($busqueda !== '') {
        $like = '%' . $busqueda . '%';
        $condiciones[] = "(p.primer_nombre LIKE ? OR p.segundo_nombre LIKE ?
                          OR p.primer_apellido LIKE ? OR p.segundo_apellido LIKE ?
                          OR v.nombre_vacuna LIKE ?)";
        $tipos .= 'sssss';
        array_push($parametros, $like, $like, $like, $like, $like);
    }

    if ($filtro_paciente > 0) {
        $condiciones[] = "v.paciente_id = ?";
        $tipos .= 'i';
        $parametros[] = $filtro_paciente;
    }

    if ($filtro_vacuna !== '') {
        $condiciones[] = "v.nombre_vacuna = ?";
        $tipos .= 's';
        $parametros[] = $filtro_vacuna;
    }

    if ($filtro_dosis !== '') {
        $condiciones[] = "v.dosis = ?";
        $tipos .= 's';
        $parametros[] = $filtro_dosis;
    }

    if ($filtro_estado === 'por_revisar') {
        $condiciones[] = "v.proxima_dosis IS NOT NULL AND v.proxima_dosis <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    } elseif ($filtro_estado === 'proximas') {
        $condiciones[] = "v.proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    } elseif ($filtro_estado === 'vencidas') {
        $condiciones[] = "v.proxima_dosis IS NOT NULL AND v.proxima_dosis < CURDATE()";
    } elseif ($filtro_estado === 'aplicada') {
        $condiciones[] = "v.proxima_dosis IS NULL";
    }

    if (!empty($condiciones)) {
        $sql .= " WHERE " . implode(" AND ", $condiciones);
    }

    $sql .= in_array($filtro_estado, $estados_validos, true)
        ? " ORDER BY v.proxima_dosis ASC, v.id_vacuna DESC LIMIT 200"
        : " ORDER BY v.fecha_aplicacion DESC, v.id_vacuna DESC LIMIT 200";
    $stmt = $mysqli->prepare($sql);

    if ($stmt) {
        if ($tipos !== '') {
            $stmt->bind_param($tipos, ...$parametros);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();

        while ($fila = $resultado->fetch_assoc()) {
            $vacunas[] = $fila;
        }
        $stmt->close();
    }

    $res_vac_opts = $mysqli->query("SELECT DISTINCT nombre_vacuna FROM vacunas WHERE nombre_vacuna <> '' ORDER BY nombre_vacuna ASC");
    if ($res_vac_opts) {
        while ($row_opt = $res_vac_opts->fetch_assoc()) {
            $opciones_vacunas_filtro[] = $row_opt['nombre_vacuna'];
        }
    }

    $res_dosis_opts = $mysqli->query("SELECT DISTINCT dosis FROM vacunas WHERE dosis <> '' ORDER BY dosis ASC");
    if ($res_dosis_opts) {
        while ($row_opt = $res_dosis_opts->fetch_assoc()) {
            $opciones_dosis_filtro[] = $row_opt['dosis'];
        }
    }

    $totales = $mysqli->query("SELECT COUNT(*) AS total,
                                      COUNT(DISTINCT paciente_id) AS pacientes,
                                      SUM(proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS proximas,
                                      SUM(proxima_dosis < CURDATE()) AS vencidas
                               FROM vacunas")->fetch_assoc();
    $total_dosis = (int) ($totales['total'] ?? 0);
    $pacientes_vacunados = (int) ($totales['pacientes'] ?? 0);
    $proximas_dosis = (int) ($totales['proximas'] ?? 0);
    $dosis_vencidas = (int) ($totales['vencidas'] ?? 0);
}

$pacientes_selector = $mysqli->query("SELECT id, primer_nombre, segundo_nombre, primer_apellido, segundo_apellido
                                      FROM pacientes WHERE activo = 1
                                      ORDER BY primer_nombre ASC, primer_apellido ASC");

$esquema_vacunacion = obtener_esquema_vacunacion($mysqli);
?>

<body class="cuerpo-dashboard">

    <div class="contenedor-fluid-personalizado">
        <div class="fila-principal">

            <!-- BARRA LATERAL -->
            <?php include __DIR__ . '/templates/sidebar.php'; ?>

            <!-- CONTENIDO PRINCIPAL -->
            <main class="col-md-9 col-lg-10 ms-sm-auto area-contenido">

                <header class="cabecera-principal flex-wrap gap-3">
                    <div>
                        <h2 class="titulo-pagina">Registros de Vacunación</h2>
                        <p class="subtitulo-pagina">Dosis aplicadas y las próximas fechas de vacunación de sus pacientes.</p>
                    </div>
                    <div class="acciones-cabecera">
                        <?php
                        $busqueda_sugerencias = [];
                        $vistos_sug = [];
                        if ($pacientes_selector) {
                            $pacientes_selector->data_seek(0);
                            while ($p_sug = $pacientes_selector->fetch_assoc()) {
                                $nombre_sug = nombre_paciente($p_sug);
                                if ($nombre_sug !== '' && !isset($vistos_sug['p:' . $nombre_sug])) {
                                    $vistos_sug['p:' . $nombre_sug] = true;
                                    $busqueda_sugerencias[] = ['texto' => $nombre_sug, 'subtitulo' => 'Paciente'];
                                }
                            }
                        }
                        foreach ($opciones_vacunas_filtro as $v_sug) {
                            if (!isset($vistos_sug['v:' . $v_sug])) {
                                $vistos_sug['v:' . $v_sug] = true;
                                $busqueda_sugerencias[] = ['texto' => $v_sug, 'subtitulo' => 'Vacuna'];
                            }
                        }
                        $busqueda_id = 'busquedaSuperiorVacunas';
                        $busqueda_form_id = 'formBusquedaSuperiorVacunas';
                        $busqueda_action = 'vacunacion.php';
                        $busqueda_placeholder = 'Buscar paciente o vacuna...';
                        $busqueda_valor = $busqueda;
                        include __DIR__ . '/templates/busqueda_superior.php';
                        ?>
                        <button type="button" class="boton-revision py-2 px-3 border-0 d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalRegistrarVacuna" <?php echo $pacientes_selector && $pacientes_selector->num_rows > 0 ? '' : 'disabled'; ?>>
                            <i class="bi bi-shield-plus"></i> Registrar dosis
                        </button>
                    </div>
                </header>

                <!-- TARJETAS DE RESUMEN -->
                <div class="row g-3 rejilla-estadisticas">
                    <div class="col-xl-3 col-md-6">
                        <a href="vacunacion.php#tabla-dosis" class="tarjeta-dashboard tarjeta-stat-enlace">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-azul"><i class="bi bi-shield-check"></i></div>
                                <span class="etiqueta-stat">Dosis registradas</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $total_dosis; ?></h3>
                            <span class="detalle-stat">Aplicaciones guardadas en total.</span>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <a href="pacientes.php?vacunados=1" class="tarjeta-dashboard tarjeta-stat-enlace">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-azul"><i class="bi bi-people"></i></div>
                                <span class="etiqueta-stat">Pacientes vacunados</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $pacientes_vacunados; ?></h3>
                            <span class="detalle-stat">Pacientes con al menos una dosis.</span>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <a href="vacunacion.php?estado=proximas#tabla-dosis" class="tarjeta-dashboard tarjeta-stat-enlace">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-amarillo"><i class="bi bi-calendar-event"></i></div>
                                <span class="etiqueta-stat">Próximas dosis</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $proximas_dosis; ?></h3>
                            <span class="detalle-stat">Programadas para los próximos 30 días.</span>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <a href="vacunacion.php?estado=vencidas#tabla-dosis" class="tarjeta-dashboard tarjeta-stat-enlace">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-rojo"><i class="bi bi-exclamation-triangle"></i></div>
                                <span class="etiqueta-stat">Dosis vencidas</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $dosis_vencidas; ?></h3>
                            <span class="detalle-stat">Refuerzos con fecha ya pasada.</span>
                        </a>
                    </div>
                </div>

                <?php if (!$tiene_vacunas): ?>
                    <div class="tarjeta-dashboard contenedor-seccion h-auto mb-4">
                        <div class="text-center py-4">
                            <i class="bi bi-database-exclamation fs-2 text-secondary d-block mb-2"></i>
                            <h5 class="titulo-seccion-principal">Falta habilitar el esquema clínico</h5>
                            <p class="descripcion-seccion mb-0">Ejecute el archivo <code>database/esquema_clinico.sql</code> en la base de datos <strong>mediportal</strong> para guardar los registros de vacunación.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- TABLA DE REGISTROS -->
                <div class="tarjeta-dashboard contenedor-seccion h-auto mb-4" id="tabla-dosis" style="height: auto !important;">
                    <div class="encabezado-seccion flex-wrap gap-3 pb-3 mb-3 border-bottom border-light-subtle">
                        <div>
                            <?php
                            $titulos_estado = [
                                'por_revisar' => 'Vacunas por revisar',
                                'proximas' => 'Próximas dosis',
                                'vencidas' => 'Dosis vencidas',
                                'aplicada' => 'Dosis aplicadas',
                            ];
                            $titulo_tabla_vacunas = $titulos_estado[$filtro_estado] ?? 'Dosis registradas';
                            ?>
                            <h5 class="titulo-seccion-principal"><?php echo $titulo_tabla_vacunas; ?></h5>
                            <small class="descripcion-seccion" id="subtituloDosisRegistradas">
                                <?php
                                if ($filtro_estado === 'por_revisar') {
                                    echo 'Mostrando vacunas próximas o vencidas por revisar (' . count($vacunas) . ').';
                                } elseif ($filtro_estado === 'proximas') {
                                    echo 'Mostrando dosis programadas para los próximos 30 días (' . count($vacunas) . ').';
                                } elseif ($filtro_estado === 'vencidas') {
                                    echo 'Mostrando refuerzos con fecha ya pasada (' . count($vacunas) . ').';
                                } elseif ($filtro_estado === 'aplicada') {
                                    echo 'Mostrando dosis aplicadas sin refuerzo pendiente (' . count($vacunas) . ').';
                                } elseif ($hay_filtros_activos) {
                                    echo 'Mostrando resultados filtrados (' . count($vacunas) . ').';
                                }
                                ?>
                            </small>
                        </div>

                        <?php
                        $lista_pacientes_filtro = [];
                        if ($pacientes_selector) {
                            $pacientes_selector->data_seek(0);
                            while ($pac_opt = $pacientes_selector->fetch_assoc()) {
                                $lista_pacientes_filtro[] = nombre_paciente($pac_opt);
                            }
                        }
                        $nombre_paciente_inicial = '';
                        if ($filtro_paciente > 0 && $pacientes_selector) {
                            $pacientes_selector->data_seek(0);
                            while ($pac_opt = $pacientes_selector->fetch_assoc()) {
                                if ((int) $pac_opt['id'] === $filtro_paciente) {
                                    $nombre_paciente_inicial = nombre_paciente($pac_opt);
                                    break;
                                }
                            }
                        }
                        ?>

                        <div class="d-flex flex-wrap align-items-center gap-2" id="barraFiltrosVacunas">
                            <!-- Filtro Paciente (escribible con sugerencias) -->
                            <div class="selector-paciente position-relative" data-filtro-combobox="paciente" style="min-width: 210px;">
                                <input type="text"
                                       class="form-control form-control-sm selector-paciente-input"
                                       id="filtroPacienteInput"
                                       placeholder="Filtrar paciente..."
                                       value="<?php echo htmlspecialchars($nombre_paciente_inicial); ?>"
                                       autocomplete="off"
                                       aria-label="Filtrar por paciente"
                                       style="border-color: #eaf4fe; background-color: #f9fcfe; color: #1e293b;">
                                <div class="selector-paciente-lista d-none" role="listbox"></div>
                                <script type="application/json" class="filtro-combobox-datos"><?php echo json_encode($lista_pacientes_filtro, JSON_UNESCAPED_UNICODE); ?></script>
                            </div>

                            <!-- Filtro Vacuna (escribible con sugerencias) -->
                            <div class="selector-paciente position-relative" data-filtro-combobox="vacuna" style="min-width: 185px;">
                                <input type="text"
                                       class="form-control form-control-sm selector-paciente-input"
                                       id="filtroVacunaInput"
                                       placeholder="Filtrar vacuna..."
                                       value="<?php echo htmlspecialchars($filtro_vacuna); ?>"
                                       autocomplete="off"
                                       aria-label="Filtrar por vacuna"
                                       style="border-color: #eaf4fe; background-color: #f9fcfe; color: #1e293b;">
                                <div class="selector-paciente-lista d-none" role="listbox"></div>
                                <script type="application/json" class="filtro-combobox-datos"><?php echo json_encode($opciones_vacunas_filtro, JSON_UNESCAPED_UNICODE); ?></script>
                            </div>

                            <!-- Filtro Dosis -->
                            <select id="filtroDosisSelect" class="form-select form-select-sm" aria-label="Filtrar por dosis" style="width: auto; min-width: 150px; border-color: #eaf4fe; background-color: #f9fcfe; color: #1e293b;">
                                <option value="">Todas las dosis</option>
                                <?php foreach ($opciones_dosis_filtro as $dosis_opt): ?>
                                    <option value="<?php echo htmlspecialchars($dosis_opt); ?>" <?php echo $filtro_dosis === $dosis_opt ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dosis_opt); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <!-- Filtro Estado (con código de colores) -->
                            <?php
                            $estados_filtro_ui = [
                                '' => [
                                    'label' => 'Todos los estados',
                                    'dot' => '#94a3b8',
                                    'btn_class' => '',
                                    'btn_style' => 'border-color: #eaf4fe; background-color: #f9fcfe; color: #1e293b;',
                                ],
                                'aplicada' => [
                                    'label' => 'Aplicada',
                                    'dot' => '#198754',
                                    'btn_class' => 'bg-success-subtle text-success-emphasis border-success-subtle',
                                    'btn_style' => '',
                                ],
                                'vencidas' => [
                                    'label' => 'Refuerzo vencido',
                                    'dot' => '#dc3545',
                                    'btn_class' => 'bg-danger-subtle text-danger-emphasis border-danger-subtle',
                                    'btn_style' => '',
                                ],
                                'proximas' => [
                                    'label' => 'Próxima dosis',
                                    'dot' => '#f59e0b',
                                    'btn_class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                    'btn_style' => '',
                                ],
                            ];
                            $estado_actual_ui = $estados_filtro_ui[$filtro_estado] ?? $estados_filtro_ui[''];
                            $estado_inicial_valor = array_key_exists($filtro_estado, $estados_filtro_ui) ? $filtro_estado : '';
                            ?>
                            <div class="dropdown" id="filtroEstadoDropdown" data-estado-servidor="<?php echo htmlspecialchars($filtro_estado); ?>">
                                <input type="hidden" id="filtroEstadoInput" value="<?php echo htmlspecialchars($estado_inicial_valor); ?>">
                                <button type="button"
                                        id="filtroEstadoBtn"
                                        class="btn btn-sm dropdown-toggle d-inline-flex align-items-center gap-2 <?php echo $estado_actual_ui['btn_class']; ?>"
                                        data-bs-toggle="dropdown"
                                        aria-expanded="false"
                                        aria-label="Filtrar por estado"
                                        style="min-width: 170px; justify-content: space-between; <?php echo $estado_actual_ui['btn_style']; ?>">
                                    <span class="d-inline-flex align-items-center gap-2">
                                        <span id="filtroEstadoDot" class="rounded-circle flex-shrink-0" style="width: 8px; height: 8px; background-color: <?php echo $estado_actual_ui['dot']; ?>;"></span>
                                        <span id="filtroEstadoTexto"><?php echo htmlspecialchars($estado_actual_ui['label']); ?></span>
                                    </span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-light-subtle p-1" aria-labelledby="filtroEstadoBtn" style="min-width: 205px;">
                                    <li>
                                        <button type="button" class="dropdown-item rounded-2 d-flex align-items-center gap-2 py-2 small filtro-estado-opcion <?php echo $estado_inicial_valor === '' ? 'active' : ''; ?>" data-valor="">
                                            <span class="rounded-circle flex-shrink-0" style="width: 8px; height: 8px; background-color: #94a3b8;"></span>
                                            <span>Todos los estados</span>
                                        </button>
                                    </li>
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <button type="button" class="dropdown-item rounded-2 d-flex align-items-center justify-content-between gap-2 py-2 small filtro-estado-opcion <?php echo $estado_inicial_valor === 'aplicada' ? 'active' : ''; ?>" data-valor="aplicada">
                                            <span class="d-inline-flex align-items-center gap-2">
                                                <span class="rounded-circle flex-shrink-0" style="width: 8px; height: 8px; background-color: #198754;"></span>
                                                <span>Aplicada</span>
                                            </span>
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Aplicada</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item rounded-2 d-flex align-items-center justify-content-between gap-2 py-2 small filtro-estado-opcion <?php echo $estado_inicial_valor === 'vencidas' ? 'active' : ''; ?>" data-valor="vencidas">
                                            <span class="d-inline-flex align-items-center gap-2">
                                                <span class="rounded-circle flex-shrink-0" style="width: 8px; height: 8px; background-color: #dc3545;"></span>
                                                <span>Refuerzo vencido</span>
                                            </span>
                                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Vencido</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item rounded-2 d-flex align-items-center justify-content-between gap-2 py-2 small filtro-estado-opcion <?php echo $estado_inicial_valor === 'proximas' ? 'active' : ''; ?>" data-valor="proximas">
                                            <span class="d-inline-flex align-items-center gap-2">
                                                <span class="rounded-circle flex-shrink-0" style="width: 8px; height: 8px; background-color: #f59e0b;"></span>
                                                <span>Próxima dosis</span>
                                            </span>
                                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Próxima</span>
                                        </button>
                                    </li>
                                </ul>
                            </div>

                            <!-- Botón solo icono para limpiar filtros -->
                            <button type="button"
                                    id="btnLimpiarFiltros"
                                    class="btn-limpiar-filtros <?php echo $hay_filtros_activos ? '' : 'd-none'; ?>"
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
                                    <th scope="col" class="pb-3 fw-bold">VACUNA</th>
                                    <th scope="col" class="pb-3 fw-bold">DOSIS</th>
                                    <th scope="col" class="pb-3 fw-bold">APLICACIÓN</th>
                                    <th scope="col" class="pb-3 fw-bold">PRÓXIMA DOSIS</th>
                                    <th scope="col" class="pb-3 fw-bold">ESTADO</th>
                                    <th scope="col" class="pb-3 fw-bold">ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyVacunas">
                                <?php if (!empty($vacunas)): ?>
                                    <?php foreach ($vacunas as $vacuna): ?>
                                        <?php
                                        $estado = estado_dosis($vacuna);
                                        $nombre_paciente_fila = nombre_paciente($vacuna);
                                        $estado_clave_map = [
                                            'Aplicada' => 'aplicada',
                                            'Refuerzo vencido' => 'vencidas',
                                            'Próxima dosis' => 'proximas',
                                            'Programada' => 'programada',
                                        ];
                                        $estado_clave = $estado_clave_map[$estado['texto']] ?? '';
                                        ?>
                                        <tr class="elemento-item fila-vacuna"
                                            data-paciente="<?php echo htmlspecialchars($nombre_paciente_fila); ?>"
                                            data-vacuna="<?php echo htmlspecialchars($vacuna['nombre_vacuna']); ?>"
                                            data-dosis="<?php echo htmlspecialchars($vacuna['dosis']); ?>"
                                            data-estado="<?php echo htmlspecialchars($estado_clave); ?>"
                                            data-estado-texto="<?php echo htmlspecialchars($estado['texto']); ?>"
                                            style="border-bottom: 1px solid #f9fcfe; display: table-row;">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="icono-stat icono-azul me-3 flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.9rem;">
                                                        <?php echo htmlspecialchars(iniciales_paciente($vacuna)); ?>
                                                    </div>
                                                    <h6 class="nombre-item mb-0 text-nowrap"><?php echo htmlspecialchars($nombre_paciente_fila); ?></h6>
                                                </div>
                                            </td>
                                            <td><span class="subtitulo-item"><?php echo htmlspecialchars($vacuna['nombre_vacuna']); ?></span></td>
                                            <td class="text-nowrap"><span class="subtitulo-item"><?php echo htmlspecialchars($vacuna['dosis']); ?></span></td>
                                            <td class="text-nowrap"><span class="subtitulo-item"><?php echo htmlspecialchars(formatear_fecha($vacuna['fecha_aplicacion'])); ?></span></td>
                                            <td class="text-nowrap"><span class="subtitulo-item"><?php echo htmlspecialchars(formatear_fecha($vacuna['proxima_dosis'], 'd/m/Y', 'No programada')); ?></span></td>
                                            <td>
                                                <span class="badge rounded-pill <?php echo htmlspecialchars($estado['clase']); ?> px-3 py-2"><?php echo htmlspecialchars($estado['texto']); ?></span>
                                            </td>
                                            <td>
                                                <div class="d-inline-flex align-items-center justify-content-start gap-2 flex-nowrap">
                                                    <button type="button"
                                                            class="boton-secundario border-0 d-inline-flex align-items-center justify-content-center py-1 px-2 btn-editar-vacuna"
                                                            data-id-vacuna="<?php echo (int) $vacuna['id_vacuna']; ?>"
                                                            data-id-paciente="<?php echo (int) $vacuna['id_paciente']; ?>"
                                                            data-origen="vacunacion"
                                                            data-nombre-paciente="<?php echo htmlspecialchars($nombre_paciente_fila, ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-nombre-vacuna="<?php echo htmlspecialchars($vacuna['nombre_vacuna'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-dosis="<?php echo htmlspecialchars($vacuna['dosis'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-fecha-aplicacion="<?php echo htmlspecialchars($vacuna['fecha_aplicacion'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-proxima-dosis="<?php echo htmlspecialchars($vacuna['proxima_dosis'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-lote="<?php echo htmlspecialchars($vacuna['lote'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-observaciones="<?php echo htmlspecialchars($vacuna['observaciones'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                            title="Editar dosis"
                                                            aria-label="Editar dosis"
                                                            style="font-size: 0.8rem; font-weight: 600;">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <a href="ver_paciente.php?id=<?php echo (int) $vacuna['id_paciente']; ?>#vacunas"
                                                       class="boton-secundario text-decoration-none d-inline-flex align-items-center justify-content-center py-1 px-3"
                                                       title="Ver expediente"
                                                       aria-label="Ver expediente"
                                                       style="font-size: 0.8rem; font-weight: 600;">
                                                        <i class="bi bi-folder2-open"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="filaSinResultadosVacunas" class="d-none">
                                        <td colspan="7" class="text-center py-5 text-muted small">
                                            <i class="bi bi-shield-x fs-3 d-block mb-2 text-secondary"></i>
                                            No se encontraron registros con ese criterio.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted small">
                                            <i class="bi bi-shield-x fs-3 d-block mb-2 text-secondary"></i>
                                            <?php echo $hay_filtros_activos ? 'No se encontraron registros con ese criterio.' : 'Todavía no hay dosis registradas. Use el botón “Registrar dosis” para crear el primero.'; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div id="paginacionVacunas"></div>
                </div>

                <!-- ESQUEMA DE REFERENCIA -->
                <div class="tarjeta-dashboard contenedor-seccion h-auto" style="height: auto !important;">
                    <div class="encabezado-seccion flex-wrap gap-3 mb-3">
                        <div>
                            <h5 class="titulo-seccion-principal">Esquema de vacunación pediátrica</h5>
                            <small class="descripcion-seccion">Referencia rápida de las vacunas más comunes y su edad recomendada.</small>
                        </div>
                        <button type="button" class="boton-secundario border-0" data-bs-toggle="modal" data-bs-target="#modalNuevaVacunaEsquema">
                            <i class="bi bi-plus-circle"></i> Agregar vacuna
                        </button>
                    </div>

                    <div class="row g-3">
                        <?php foreach ($esquema_vacunacion as $item): ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="p-3 rounded-3 h-100" style="background-color: #f9fcfe; border: 1px solid #eaf4fe;">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <strong class="text-dark" style="font-size: 0.9rem;"><?php echo htmlspecialchars($item[0]); ?></strong>
                                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis"><?php echo htmlspecialchars($item[1]); ?></span>
                                    </div>
                                    <small class="text-muted" style="font-size: 0.78rem;"><?php echo htmlspecialchars($item[2]); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- MODAL REGISTRAR VACUNA -->
    <div class="modal fade" id="modalRegistrarVacuna" tabindex="-1" aria-labelledby="tituloRegistrarVacuna" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="procedures/guardarVacuna.php" method="POST">
                    <div class="modal-header border-light-subtle">
                        <div>
                            <h5 class="modal-title fw-bold" id="tituloRegistrarVacuna">Registrar dosis</h5>
                            <small class="text-muted">Guarde la aplicación de una vacuna a un paciente.</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="origen" value="vacunacion">

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="vacuna_paciente_texto" class="form-label fw-semibold text-secondary small">Paciente</label>
                                <?php
                                $selector_id = 'vacuna_paciente';
                                $selector_name = 'id_paciente';
                                include __DIR__ . '/templates/selector_paciente.php';
                                ?>
                            </div>
                            <div class="col-md-5">
                                <label for="vacuna_nombre" class="form-label fw-semibold text-secondary small">Vacuna</label>
                                <?php
                                $selector_vacuna_id = 'vacuna_nombre';
                                include __DIR__ . '/templates/selector_vacuna.php';
                                ?>
                            </div>

                            <div class="col-md-4">
                                <label for="vacuna_dosis" class="form-label fw-semibold text-secondary small">Dosis</label>
                                <select class="form-select" id="vacuna_dosis" name="dosis" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                                    <option value="">Seleccione...</option>
                                    <option value="1ra dosis">1ra dosis</option>
                                    <option value="2da dosis">2da dosis</option>
                                    <option value="3ra dosis">3ra dosis</option>
                                    <option value="4ta dosis">4ta dosis</option>
                                    <option value="Refuerzo">Refuerzo</option>
                                    <option value="Dosis única">Dosis única</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="vacuna_fecha" class="form-label fw-semibold text-secondary small">Fecha de aplicación</label>
                                <input type="date" class="form-control" id="vacuna_fecha" name="fecha_aplicacion" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>
                            <div class="col-md-4">
                                <label for="vacuna_proxima" class="form-label fw-semibold text-secondary small">Próxima dosis (opcional)</label>
                                <input type="date" class="form-control" id="vacuna_proxima" name="proxima_dosis" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>

                            <div class="col-md-4">
                                <label for="vacuna_lote" class="form-label fw-semibold text-secondary small">Lote (opcional)</label>
                                <input type="text" class="form-control" id="vacuna_lote" name="lote" placeholder="Ej. L-2026-04" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>
                            <div class="col-md-8">
                                <label for="vacuna_observaciones" class="form-label fw-semibold text-secondary small">Observaciones (opcional)</label>
                                <input type="text" class="form-control" id="vacuna_observaciones" name="observaciones" placeholder="Reacciones, recomendaciones..." style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-light-subtle">
                        <button type="button" class="btn btn-light border-0" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="boton-revision border-0 px-4">Guardar dosis</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL AGREGAR VACUNA AL ESQUEMA -->
    <div class="modal fade" id="modalNuevaVacunaEsquema" tabindex="-1" aria-labelledby="tituloNuevaVacunaEsquema" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="procedures/guardarEsquemaVacuna.php" method="POST">
                    <div class="modal-header border-light-subtle">
                        <div>
                            <h5 class="modal-title fw-bold" id="tituloNuevaVacunaEsquema">Agregar vacuna al esquema</h5>
                            <small class="text-muted">Incorpore una nueva vacuna al catálogo de referencia.</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="esquema_nombre_vacuna" class="form-label fw-semibold text-secondary small">Nombre de la vacuna</label>
                                <input type="text" class="form-control" id="esquema_nombre_vacuna" name="nombre" maxlength="100" placeholder="Ej. Meningococo" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>
                            <div class="col-12">
                                <label for="esquema_edad_vacuna" class="form-label fw-semibold text-secondary small">Edad recomendada</label>
                                <input type="text" class="form-control" id="esquema_edad_vacuna" name="edad_recomendada" maxlength="80" placeholder="Ej. 11 a 12 años" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>
                            <div class="col-12">
                                <label for="esquema_desc_vacuna" class="form-label fw-semibold text-secondary small">Descripción</label>
                                <input type="text" class="form-control" id="esquema_desc_vacuna" name="descripcion" maxlength="255" placeholder="Ej. Protección contra enfermedad meningocócica" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-light-subtle">
                        <button type="button" class="btn btn-light border-0" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="boton-revision border-0 px-4">Guardar vacuna</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php include __DIR__ . '/templates/paginacion_tabla.php'; ?>
    <script>
    (function () {
        function normalizar(texto) {
            return String(texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        const inputPaciente = document.getElementById('filtroPacienteInput');
        const inputVacuna = document.getElementById('filtroVacunaInput');
        const selectDosis = document.getElementById('filtroDosisSelect');
        const dropdownEstado = document.getElementById('filtroEstadoDropdown');
        const inputEstado = document.getElementById('filtroEstadoInput');
        const btnEstado = document.getElementById('filtroEstadoBtn');
        const dotEstado = document.getElementById('filtroEstadoDot');
        const textoEstado = document.getElementById('filtroEstadoTexto');
        const opcionesEstado = Array.from(document.querySelectorAll('.filtro-estado-opcion'));
        const estadoServidorInicial = dropdownEstado ? (dropdownEstado.dataset.estadoServidor || '') : '';
        const inputBusquedaSup = document.getElementById('busquedaSuperiorVacunas');
        const formBusquedaSup = document.getElementById('formBusquedaSuperiorVacunas');
        const btnLimpiar = document.getElementById('btnLimpiarFiltros');
        const subtitulo = document.getElementById('subtituloDosisRegistradas');
        const filaSinResultados = document.getElementById('filaSinResultadosVacunas');
        const filas = Array.from(document.querySelectorAll('.fila-vacuna'));
        const paginadorVacunas = crearPaginadorTabla({
            tbodySelector: '#tbodyVacunas',
            rowSelector: '.fila-vacuna',
            emptyRowSelector: '#filaSinResultadosVacunas',
            containerId: 'paginacionVacunas',
            perPage: 5
        });

        const estilosEstado = {
            '': {
                label: 'Todos los estados',
                dot: '#94a3b8',
                clases: [],
                style: 'border-color: #eaf4fe; background-color: #f9fcfe; color: #1e293b;'
            },
            'aplicada': {
                label: 'Aplicada',
                dot: '#198754',
                clases: ['bg-success-subtle', 'text-success-emphasis', 'border-success-subtle'],
                style: ''
            },
            'vencidas': {
                label: 'Refuerzo vencido',
                dot: '#dc3545',
                clases: ['bg-danger-subtle', 'text-danger-emphasis', 'border-danger-subtle'],
                style: ''
            },
            'proximas': {
                label: 'Próxima dosis',
                dot: '#f59e0b',
                clases: ['bg-warning-subtle', 'text-warning-emphasis', 'border-warning-subtle'],
                style: ''
            }
        };

        function actualizarAparienciaEstado(valor) {
            if (!btnEstado || !dotEstado || !textoEstado) return;
            const cfg = estilosEstado[valor] || estilosEstado[''];
            const todasClases = [
                'bg-success-subtle', 'text-success-emphasis', 'border-success-subtle',
                'bg-danger-subtle', 'text-danger-emphasis', 'border-danger-subtle',
                'bg-warning-subtle', 'text-warning-emphasis', 'border-warning-subtle'
            ];
            btnEstado.classList.remove(...todasClases);
            if (cfg.clases.length) {
                btnEstado.classList.add(...cfg.clases);
                btnEstado.style.borderColor = '';
                btnEstado.style.backgroundColor = '';
                btnEstado.style.color = '';
            } else {
                btnEstado.style.borderColor = '#eaf4fe';
                btnEstado.style.backgroundColor = '#f9fcfe';
                btnEstado.style.color = '#1e293b';
            }
            dotEstado.style.backgroundColor = cfg.dot;
            textoEstado.textContent = cfg.label;
            opcionesEstado.forEach(function (op) {
                op.classList.toggle('active', (op.dataset.valor || '') === valor);
            });
        }

        function aplicarFiltrosEnVivo() {
            const qPaciente = normalizar(inputPaciente ? inputPaciente.value : '');
            const qVacuna = normalizar(inputVacuna ? inputVacuna.value : '');
            const qDosis = normalizar(selectDosis ? selectDosis.value : '');
            const qEstado = inputEstado ? inputEstado.value : '';
            const qGeneral = normalizar(inputBusquedaSup ? inputBusquedaSup.value : '');

            let visibles = 0;

            filas.forEach(function (fila) {
                const pac = normalizar(fila.dataset.paciente);
                const vac = normalizar(fila.dataset.vacuna);
                const dos = normalizar(fila.dataset.dosis);
                const est = fila.dataset.estado || '';
                const estTexto = normalizar(fila.dataset.estadoTexto);

                const okPaciente = qPaciente === '' || pac.includes(qPaciente);
                const okVacuna = qVacuna === '' || vac.includes(qVacuna);
                const okDosis = qDosis === '' || dos === qDosis;
                const okEstado = qEstado === '' || est === qEstado;
                const okGeneral = qGeneral === '' || pac.includes(qGeneral) || vac.includes(qGeneral) || dos.includes(qGeneral) || estTexto.includes(qGeneral);

                const mostrar = okPaciente && okVacuna && okDosis && okEstado && okGeneral;
                fila.dataset.filtroOculto = mostrar ? '0' : '1';
                if (mostrar) visibles++;
            });

            paginadorVacunas.actualizar(true);

            const hayFiltros = qPaciente !== '' || qVacuna !== '' || qDosis !== '' || qEstado !== '' || qGeneral !== '';
            if (btnLimpiar) {
                btnLimpiar.classList.toggle('d-none', !hayFiltros);
            }
        }

        function inicializarComboboxFiltro(contenedor) {
            const input = contenedor.querySelector('.selector-paciente-input');
            const lista = contenedor.querySelector('.selector-paciente-lista');
            const datosEl = contenedor.querySelector('.filtro-combobox-datos');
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
                        if (normalizar(texto) === normalizar(input.value)) {
                            btn.classList.add('seleccionado');
                        }
                        btn.textContent = texto;
                        btn.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            input.value = texto;
                            cerrar();
                            aplicarFiltrosEnVivo();
                        });
                        btn.addEventListener('mouseenter', function () {
                            resaltar(idx);
                        });
                        lista.appendChild(btn);
                    });
                }

                lista.classList.remove('d-none');
            }

            input.addEventListener('focus', function () {
                const exacto = opciones.some(function (o) { return normalizar(o) === normalizar(input.value); });
                renderizar(exacto ? '' : input.value);
            });

            input.addEventListener('input', function () {
                renderizar(input.value);
                aplicarFiltrosEnVivo();
            });

            input.addEventListener('keydown', function (e) {
                if (lista.classList.contains('d-none')) {
                    if (e.key === 'ArrowDown') renderizar(input.value);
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
                    input.value = coincidencias[indiceActivo];
                    cerrar();
                    aplicarFiltrosEnVivo();
                } else if (e.key === 'Escape') {
                    cerrar();
                }
            });

            input.addEventListener('blur', function () {
                setTimeout(cerrar, 150);
            });
        }

        document.querySelectorAll('[data-filtro-combobox]').forEach(inicializarComboboxFiltro);

        if (selectDosis) {
            selectDosis.addEventListener('change', aplicarFiltrosEnVivo);
        }

        opcionesEstado.forEach(function (opcion) {
            opcion.addEventListener('click', function () {
                const nuevoEstado = opcion.dataset.valor || '';
                if (estadoServidorInicial !== '' && nuevoEstado !== estadoServidorInicial) {
                    const puedeFiltrarEnVivo = estadoServidorInicial === 'por_revisar' && (nuevoEstado === 'proximas' || nuevoEstado === 'vencidas');
                    if (!puedeFiltrarEnVivo) {
                        const params = new URLSearchParams(window.location.search);
                        if (nuevoEstado !== '') {
                            params.set('estado', nuevoEstado);
                        } else {
                            params.delete('estado');
                        }
                        const qs = params.toString();
                        window.location.href = 'vacunacion.php' + (qs ? '?' + qs : '') + '#tabla-dosis';
                        return;
                    }
                }
                if (inputEstado) inputEstado.value = nuevoEstado;
                actualizarAparienciaEstado(nuevoEstado);
                aplicarFiltrosEnVivo();
            });
        });

        if (inputBusquedaSup) {
            inputBusquedaSup.addEventListener('input', aplicarFiltrosEnVivo);
        }

        if (formBusquedaSup) {
            formBusquedaSup.addEventListener('submit', function (e) {
                e.preventDefault();
                aplicarFiltrosEnVivo();
            });
        }

        if (btnLimpiar) {
            btnLimpiar.addEventListener('click', function () {
                if (inputPaciente) inputPaciente.value = '';
                if (inputVacuna) inputVacuna.value = '';
                if (selectDosis) selectDosis.value = '';
                if (inputEstado) inputEstado.value = '';
                actualizarAparienciaEstado('');
                if (inputBusquedaSup) inputBusquedaSup.value = '';

                if (window.location.search) {
                    if (window.history && window.history.replaceState) {
                        window.history.replaceState({}, document.title, 'vacunacion.php');
                    }
                    // Si la carga inicial vino filtrada desde el servidor, recargamos solo si había params en URL que restringieron el SQL
                    window.location.href = 'vacunacion.php';
                    return;
                }

                aplicarFiltrosEnVivo();
            });
        }
    })();
    </script>
    <?php include __DIR__ . '/templates/modal_editar_vacuna.php'; ?>
    <?php mostrar_alerta_swal(); ?>
</body>

</html>

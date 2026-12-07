<?php
session_start();

$seccion_activa = 'inicio';

include __DIR__ . '/templates/header.php';
include('procedures/bddConexion.php');
include('procedures/utilidades.php');

// Total de pacientes activos
$resultado_total = $mysqli->query("SELECT COUNT(*) AS total FROM pacientes WHERE activo = 1");
$total_pacientes = (int) ($resultado_total->fetch_assoc()['total'] ?? 0);

// Pacientes más recientes
$resultado_recientes = $mysqli->query("SELECT id, primer_nombre, segundo_nombre, primer_apellido, segundo_apellido, created_at
                                       FROM pacientes ORDER BY created_at DESC LIMIT 5");

// Estadísticas clínicas
$tiene_consultas = tabla_existe($mysqli, 'consultas');
$tiene_vacunas = tabla_existe($mysqli, 'vacunas');
$total_consultas = 0;
$total_vacunas = 0;
$vacunas_por_revisar = 0;
$alertas_vacunas = [];
$eventos_calendario = [];

$id_pediatra_actual = (int) ($_SESSION['id_pediatra'] ?? 0);

if ($tiene_consultas) {
    $stmt_total_cons = $mysqli->prepare("SELECT COUNT(*) AS total FROM consultas WHERE id_pediatra = ?");
    if ($stmt_total_cons) {
        $stmt_total_cons->bind_param('i', $id_pediatra_actual);
        $stmt_total_cons->execute();
        $total_consultas = (int) ($stmt_total_cons->get_result()->fetch_assoc()['total'] ?? 0);
        $stmt_total_cons->close();
    }

    $stmt_cal_cons = $mysqli->prepare("SELECT c.id_consulta, c.paciente_id, c.fecha_hora, c.motivo_consulta, c.diagnostico,
                                              p.primer_nombre, p.segundo_nombre, p.primer_apellido, p.segundo_apellido
                                       FROM consultas c
                                       INNER JOIN pacientes p ON p.id = c.paciente_id
                                       WHERE c.id_pediatra = ?
                                       ORDER BY c.fecha_hora ASC");
    if ($stmt_cal_cons) {
        $stmt_cal_cons->bind_param('i', $id_pediatra_actual);
        $stmt_cal_cons->execute();
        $res_cal_cons = $stmt_cal_cons->get_result();
        while ($c_row = $res_cal_cons->fetch_assoc()) {
            $fecha_clave = date('Y-m-d', strtotime($c_row['fecha_hora']));
            $eventos_calendario[$fecha_clave]['consultas'][] = [
                'id_consulta' => (int) $c_row['id_consulta'],
                'paciente_id' => (int) $c_row['paciente_id'],
                'paciente' => nombre_paciente($c_row),
                'hora' => date('H:i', strtotime($c_row['fecha_hora'])),
                'motivo' => (string) ($c_row['motivo_consulta'] ?? ''),
                'diagnostico' => (string) ($c_row['diagnostico'] ?? ''),
            ];
        }
        $stmt_cal_cons->close();
    }
}

if ($tiene_vacunas) {
    $totales_vacunas = $mysqli->query("SELECT COUNT(*) AS total,
                                              SUM(proxima_dosis <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS por_revisar
                                       FROM vacunas")->fetch_assoc();
    $total_vacunas = (int) ($totales_vacunas['total'] ?? 0);
    $vacunas_por_revisar = (int) ($totales_vacunas['por_revisar'] ?? 0);

    $resultado_alertas = $mysqli->query("SELECT v.*, p.primer_nombre, p.segundo_nombre, p.primer_apellido, p.segundo_apellido
                                         FROM vacunas v
                                         INNER JOIN pacientes p ON p.id = v.paciente_id
                                         WHERE v.proxima_dosis IS NOT NULL
                                           AND v.proxima_dosis <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                                         ORDER BY v.proxima_dosis ASC
                                         LIMIT 6");

    if ($resultado_alertas) {
        while ($fila_alerta = $resultado_alertas->fetch_assoc()) {
            $alertas_vacunas[] = $fila_alerta;
        }
    }

    $res_cal_vac = $mysqli->query("SELECT v.id_vacuna, v.paciente_id, v.nombre_vacuna, v.dosis, v.fecha_aplicacion, v.proxima_dosis,
                                          p.primer_nombre, p.segundo_nombre, p.primer_apellido, p.segundo_apellido
                                   FROM vacunas v
                                   INNER JOIN pacientes p ON p.id = v.paciente_id
                                   ORDER BY v.fecha_aplicacion ASC");
    if ($res_cal_vac) {
        $hoy_cal = date('Y-m-d');
        while ($v_row = $res_cal_vac->fetch_assoc()) {
            $nombre_pac_v = nombre_paciente($v_row);
            if (!empty($v_row['fecha_aplicacion'])) {
                $fecha_ap = date('Y-m-d', strtotime($v_row['fecha_aplicacion']));
                $eventos_calendario[$fecha_ap]['vacunas'][] = [
                    'tipo' => 'aplicada',
                    'paciente_id' => (int) $v_row['paciente_id'],
                    'paciente' => $nombre_pac_v,
                    'vacuna' => (string) $v_row['nombre_vacuna'],
                    'dosis' => (string) $v_row['dosis'],
                    'estado_texto' => 'Aplicada',
                ];
            }
            if (!empty($v_row['proxima_dosis'])) {
                $fecha_px = date('Y-m-d', strtotime($v_row['proxima_dosis']));
                $es_vencida = $fecha_px < $hoy_cal;
                $eventos_calendario[$fecha_px]['vacunas'][] = [
                    'tipo' => $es_vencida ? 'vencida' : 'proxima',
                    'paciente_id' => (int) $v_row['paciente_id'],
                    'paciente' => $nombre_pac_v,
                    'vacuna' => (string) $v_row['nombre_vacuna'],
                    'dosis' => (string) $v_row['dosis'],
                    'estado_texto' => $es_vencida ? 'Refuerzo vencido' : 'Próxima dosis',
                ];
            }
        }
    }
}
?>

<body class="cuerpo-dashboard">

    <div class="contenedor-fluid-personalizado">
        <div class="fila-principal">

            <!-- BARRA LATERAL (SIDEBAR) -->
            <?php include __DIR__ . '/templates/sidebar.php'; ?>

            <!-- CONTENIDO PRINCIPAL -->
            <main class="col-md-9 col-lg-10 ms-sm-auto area-contenido">

                <!-- Cabecera Superior -->
                <header class="cabecera-principal flex-wrap gap-3">
                    <div>
                        <h2 class="titulo-pagina">Inicio</h2>
                        <p class="subtitulo-pagina">Busque pacientes, revise registros y agregue información desde un solo lugar.</p>
                    </div>
                    <div class="acciones-cabecera">
                        <!-- Barra de Búsqueda -->
                        <?php
                        $busqueda_sugerencias = [];
                        $res_busq_dash = $mysqli->query("SELECT id, primer_nombre, segundo_nombre, primer_apellido, segundo_apellido FROM pacientes WHERE activo = 1 ORDER BY primer_nombre ASC, primer_apellido ASC");
                        if ($res_busq_dash) {
                            while ($p_dash = $res_busq_dash->fetch_assoc()) {
                                $busqueda_sugerencias[] = [
                                    'texto' => nombre_paciente($p_dash),
                                    'url' => 'ver_paciente.php?id=' . (int) $p_dash['id'],
                                ];
                            }
                        }
                        $busqueda_id = 'busquedaSuperiorDashboard';
                        $busqueda_form_id = 'formBusquedaSuperiorDashboard';
                        $busqueda_action = 'pacientes.php';
                        $busqueda_placeholder = 'Ingrese nombre del paciente';
                        $busqueda_valor = '';
                        include __DIR__ . '/templates/busqueda_superior.php';
                        ?>

                        <!-- Botón desplegable de Notificaciones (Registros de Vacunación) -->
                        <div class="dropdown">
                            <button type="button"
                                    class="boton-notificacion"
                                    id="btnNotificacionesVacunas"
                                    data-bs-toggle="dropdown"
                                    data-bs-auto-close="outside"
                                    aria-expanded="false"
                                    title="Alertas de vacunación"
                                    aria-label="Notificaciones de vacunación">
                                <i class="bi bi-bell fs-5" style="color: #4a80bc;"></i>
                                <?php if (!empty($alertas_vacunas)): ?>
                                    <span class="indicador-alerta" title="<?php echo count($alertas_vacunas); ?> alertas pendientes"></span>
                                <?php endif; ?>
                            </button>

                            <div class="dropdown-menu dropdown-menu-end menu-notificaciones p-3 border-0 shadow-custom rounded-4" aria-labelledby="btnNotificacionesVacunas">
                                <div class="encabezado-seccion mb-2 gap-2">
                                    <h6 class="titulo-seccion-principal mb-0">Registros de Vacunación</h6>
                                    <div class="d-inline-flex align-items-center gap-2 flex-shrink-0">
                                        <?php if (!empty($alertas_vacunas)): ?>
                                            <button type="button"
                                                    class="btn-limpiar-notificaciones"
                                                    id="btnLimpiarNotificaciones"
                                                    title="Limpiar notificaciones"
                                                    aria-label="Limpiar notificaciones">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        <?php endif; ?>
                                        <a href="vacunacion.php" class="boton-revision text-decoration-none">Ver más</a>
                                    </div>
                                </div>
                                <small class="descripcion-seccion d-block mb-3">Pacientes con inmunizaciones programadas o vencidas.</small>

                                <div class="lista-vacunas lista-notificaciones-scroll" id="listaNotificacionesVacunas">
                                    <?php if (!empty($alertas_vacunas)): ?>
                                        <?php foreach ($alertas_vacunas as $alerta): ?>
                                            <?php $es_critica = strtotime($alerta['proxima_dosis']) < strtotime(date('Y-m-d')); ?>
                                            <div class="elemento-vacuna">
                                                <div class="info-vacuna">
                                                    <div>
                                                        <h6 class="nombre-vacuna"><?php echo htmlspecialchars(nombre_paciente($alerta)); ?></h6>
                                                        <small class="<?php echo $es_critica ? 'texto-alerta-critica' : 'texto-alerta-normal'; ?>">
                                                            <?php echo htmlspecialchars($alerta['nombre_vacuna']); ?> ·
                                                            <?php echo $es_critica ? 'Venció el ' : 'Próxima dosis: '; ?>
                                                            <?php echo htmlspecialchars(formatear_fecha($alerta['proxima_dosis'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                                <a href="ver_paciente.php?id=<?php echo (int) $alerta['paciente_id']; ?>#vacunas" class="boton-revision text-decoration-none <?php echo $es_critica ? 'boton-revision-critica' : ''; ?>">
                                                    Revisar
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="elemento-vacuna">
                                            <div class="info-vacuna">
                                                <div>
                                                    <h6 class="nombre-vacuna">Sin alertas pendientes</h6>
                                                    <small class="texto-alerta-normal">Al día</small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- TARJETAS DE ESTADÍSTICAS -->
                <div class="row g-3 rejilla-estadisticas">
                    <div class="col-xl-3 col-md-6">
                        <a href="pacientes.php" class="tarjeta-dashboard tarjeta-stat-enlace">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-azul">
                                    <i class="bi bi-people"></i>
                                </div>
                                <span class="etiqueta-stat">Pacientes activos</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $total_pacientes; ?></h3>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <a href="historiales.php" class="tarjeta-dashboard tarjeta-stat-enlace">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-azul">
                                    <i class="bi bi-journal-medical"></i>
                                </div>
                                <span class="etiqueta-stat">Consultas registradas</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $total_consultas; ?></h3>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <a href="vacunacion.php" class="tarjeta-dashboard tarjeta-stat-enlace">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-azul">
                                    <i class="bi bi-shield-check"></i>
                                </div>
                                <span class="etiqueta-stat">Dosis registradas</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $total_vacunas; ?></h3>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <a href="vacunacion.php?estado=por_revisar" class="tarjeta-dashboard tarjeta-stat-enlace">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat <?php echo $vacunas_por_revisar > 0 ? 'icono-amarillo' : 'icono-azul'; ?>">
                                    <i class="bi bi-calendar2-check"></i>
                                </div>
                                <span class="etiqueta-stat">Vacunas por revisar</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $vacunas_por_revisar; ?></h3>
                        </a>
                    </div>
                </div>

                <!-- PACIENTES RECIENTES -->
                <div class="tarjeta-dashboard contenedor-seccion h-auto" style="height: auto !important;">
                    <div class="encabezado-seccion">
                        <div>
                            <h5 class="titulo-seccion-principal">Pacientes recientes</h5>
                            <small class="descripcion-seccion">Acceso rápido a los pacientes que revisó más recientemente.</small>
                        </div>
                        <a href="pacientes.php" class="enlace-accion">Ver todos</a>
                    </div>

                    <div class="lista-elementos">
                        <?php if ($resultado_recientes && $resultado_recientes->num_rows > 0): ?>
                            <?php while ($paciente = $resultado_recientes->fetch_assoc()): ?>
                                <div class="elemento-item">
                                    <div class="info-item-izq">
                                        <div>
                                            <p class="nombre-item"><?php echo htmlspecialchars(nombre_paciente($paciente)); ?></p>
                                            <small class="subtitulo-item">Registrado el: <?php echo date('d/m/Y', strtotime($paciente['created_at'])); ?></small>
                                        </div>
                                    </div>
                                    <a href="ver_paciente.php?id=<?php echo (int) $paciente['id']; ?>" class="boton-secundario text-decoration-none">Ver más</a>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted small text-center py-3 mb-0">No hay pacientes registrados recientemente.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CALENDARIO CLÍNICO: CONSULTAS Y VACUNAS POR DÍA -->
                <div class="tarjeta-dashboard contenedor-seccion h-auto mt-4" id="calendarioClinicoCard" style="height: auto !important;">
                    <div class="encabezado-seccion flex-wrap gap-3 pb-3 mb-3 border-bottom border-light-subtle">
                        <div>
                            <h5 class="titulo-seccion-principal">Calendario clínico</h5>
                            <small class="descripcion-seccion">Visualice las consultas médicas y las vacunas aplicadas o programadas por día.</small>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="d-flex flex-wrap align-items-center gap-3 small text-muted">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="rounded-circle d-inline-block" style="width: 9px; height: 9px; background-color: #4a80bc;"></span>
                                    Consultas
                                </span>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="rounded-circle d-inline-block" style="width: 9px; height: 9px; background-color: #198754;"></span>
                                    Vacuna aplicada
                                </span>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="rounded-circle d-inline-block" style="width: 9px; height: 9px; background-color: #f59e0b;"></span>
                                    Próxima dosis
                                </span>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="rounded-circle d-inline-block" style="width: 9px; height: 9px; background-color: #dc3545;"></span>
                                    Vencida
                                </span>
                            </div>
                            <div class="d-inline-flex align-items-center gap-1">
                                <button type="button" class="boton-secundario border-0 px-2 py-1" id="calBtnPrev" title="Mes anterior" aria-label="Mes anterior">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <span class="fw-bold text-dark px-2 text-capitalize" id="calMesTitulo" style="min-width: 145px; text-align: center; font-size: 0.95rem;"></span>
                                <button type="button" class="boton-secundario border-0 px-2 py-1" id="calBtnNext" title="Mes siguiente" aria-label="Mes siguiente">
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                                <button type="button" class="boton-secundario border-0 px-3 py-1 ms-1" id="calBtnHoy">Hoy</button>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 align-items-stretch">
                        <!-- Cuadrícula mensual -->
                        <div class="col-lg-7">
                            <div class="calendario-rejilla-cabecera mb-2">
                                <div>Lun</div>
                                <div>Mar</div>
                                <div>Mié</div>
                                <div>Jue</div>
                                <div>Vie</div>
                                <div>Sáb</div>
                                <div>Dom</div>
                            </div>
                            <div class="calendario-rejilla-dias" id="calDiasGrid"></div>
                        </div>

                        <!-- Detalle del día seleccionado -->
                        <div class="col-lg-5">
                            <div class="p-3 rounded-4 h-100 d-flex flex-column" style="background-color: #f9fcfe; border: 1px solid #eaf4fe; min-height: 320px;">
                                <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom border-light-subtle">
                                    <div>
                                        <small class="text-muted text-uppercase fw-semibold d-block" style="font-size: 0.72rem; letter-spacing: 0.04em;">Actividad del día</small>
                                        <h6 class="fw-bold mb-0 text-capitalize" id="calDiaSeleccionadoTitulo"></h6>
                                    </div>
                                    <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2" id="calDiaTotalBadge">0 eventos</span>
                                </div>
                                <div id="calDetalleLista" class="d-flex flex-column gap-2 overflow-y-auto" style="max-height: 330px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <style>
                    .calendario-rejilla-cabecera,
                    .calendario-rejilla-dias {
                        display: grid;
                        grid-template-columns: repeat(7, minmax(0, 1fr));
                        gap: 6px;
                    }
                    .calendario-rejilla-cabecera > div {
                        text-align: center;
                        font-size: 0.78rem;
                        font-weight: 700;
                        color: #64748b;
                        padding: 4px 0;
                    }
                    .calendario-celda {
                        min-height: 68px;
                        border: 1px solid #eaf4fe;
                        background-color: #f9fcfe;
                        border-radius: 12px;
                        padding: 6px;
                        text-align: left;
                        display: flex;
                        flex-direction: column;
                        justify-content: space-between;
                        cursor: pointer;
                        transition: all 0.15s ease;
                    }
                    .calendario-celda:hover {
                        border-color: #93c5fd;
                        background-color: #eff6ff;
                    }
                    .calendario-celda.otra-mes {
                        opacity: 0.42;
                        background-color: #ffffff;
                    }
                    .calendario-celda.es-hoy {
                        border-color: #4a80bc;
                    }
                    .calendario-celda.seleccionada {
                        border: 2px solid #4a80bc;
                        background-color: #eaf4fe;
                    }
                    .calendario-num-dia {
                        font-size: 0.82rem;
                        font-weight: 700;
                        color: #1e293b;
                        line-height: 1;
                    }
                    .calendario-celda.es-hoy .calendario-num-dia {
                        color: #4a80bc;
                    }
                    .calendario-indicadores {
                        display: flex;
                        flex-wrap: wrap;
                        gap: 3px;
                        margin-top: 4px;
                    }
                    .calendario-pill {
                        display: inline-flex;
                        align-items: center;
                        gap: 3px;
                        font-size: 0.68rem;
                        font-weight: 700;
                        padding: 1px 5px;
                        border-radius: 999px;
                        line-height: 1.2;
                    }
                </style>

                <!-- ACCESOS RÁPIDOS (PANEL HORIZONTAL) -->
                <div class="tarjeta-dashboard contenedor-seccion h-auto mt-4" style="height: auto !important;">
                    <div class="encabezado-seccion mb-3">
                        <div>
                            <h5 class="titulo-seccion-principal">Accesos rápidos</h5>
                            <small class="descripcion-seccion">Las tareas más frecuentes del día a día.</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-xl-3 col-md-6">
                            <a href="nuevo_paciente.php" class="enlace-acceso-rapido h-100">
                                <div class="info-acceso">
                                    <div class="icono-acceso fondo-azul"><i class="bi bi-person-plus"></i></div>
                                    <div>
                                        <span class="titulo-acceso">Registrar paciente</span>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right flecha-acceso"></i>
                            </a>
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <a href="historiales.php" class="enlace-acceso-rapido h-100">
                                <div class="info-acceso">
                                    <div class="icono-acceso fondo-cian"><i class="bi bi-journal-medical"></i></div>
                                    <div>
                                        <span class="titulo-acceso">Nueva consulta</span>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right flecha-acceso"></i>
                            </a>
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <a href="vacunacion.php" class="enlace-acceso-rapido h-100">
                                <div class="info-acceso">
                                    <div class="icono-acceso fondo-amarillo"><i class="bi bi-shield-plus"></i></div>
                                    <div>
                                        <span class="titulo-acceso">Registrar vacuna</span>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right flecha-acceso"></i>
                            </a>
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <a href="configuracion.php" class="enlace-acceso-rapido h-100">
                                <div class="info-acceso">
                                    <div class="icono-acceso fondo-verde"><i class="bi bi-gear"></i></div>
                                    <div>
                                        <span class="titulo-acceso">Configuración</span>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right flecha-acceso"></i>
                            </a>
                        </div>
                    </div>
                </div>

            </main>

        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    (function () {
        const eventosPorFecha = <?php echo json_encode($eventos_calendario, JSON_UNESCAPED_UNICODE); ?> || {};
        const grid = document.getElementById('calDiasGrid');
        const mesTitulo = document.getElementById('calMesTitulo');
        const diaTitulo = document.getElementById('calDiaSeleccionadoTitulo');
        const diaTotalBadge = document.getElementById('calDiaTotalBadge');
        const detalleLista = document.getElementById('calDetalleLista');
        const btnPrev = document.getElementById('calBtnPrev');
        const btnNext = document.getElementById('calBtnNext');
        const btnHoy = document.getElementById('calBtnHoy');

        if (!grid) return;

        const hoy = new Date();
        const hoyStr = formatearISO(hoy);
        let mesActual = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
        let fechaSeleccionada = hoyStr;

        const nombresMeses = [
            'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
            'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
        ];
        const nombresDias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

        function formatearISO(fecha) {
            const y = fecha.getFullYear();
            const m = String(fecha.getMonth() + 1).padStart(2, '0');
            const d = String(fecha.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + d;
        }

        function escaparHTML(texto) {
            const div = document.createElement('div');
            div.textContent = texto || '';
            return div.innerHTML;
        }

        function renderizarDetalleDia(fechaISO) {
            const partes = fechaISO.split('-').map(Number);
            const fechaObj = new Date(partes[0], partes[1] - 1, partes[2]);
            diaTitulo.textContent = nombresDias[fechaObj.getDay()] + ', ' + partes[2] + ' de ' + nombresMeses[partes[1] - 1] + ' ' + partes[0];

            const datos = eventosPorFecha[fechaISO] || { consultas: [], vacunas: [] };
            const consultas = Array.isArray(datos.consultas) ? datos.consultas : [];
            const vacunas = Array.isArray(datos.vacunas) ? datos.vacunas : [];
            const total = consultas.length + vacunas.length;

            diaTotalBadge.textContent = total + (total === 1 ? ' evento' : ' eventos');
            detalleLista.innerHTML = '';

            if (total === 0) {
                detalleLista.innerHTML = '<div class="text-center text-muted small py-5 my-auto">'
                    + '<i class="bi bi-calendar-x fs-3 d-block mb-2 text-secondary"></i>'
                    + 'No hay consultas ni vacunas registradas para este día.'
                    + '</div>';
                return;
            }

            if (consultas.length > 0) {
                const secCons = document.createElement('div');
                secCons.innerHTML = '<small class="text-muted fw-bold text-uppercase d-block mb-1" style="font-size: 0.72rem;">Consultas (' + consultas.length + ')</small>';
                consultas.forEach(function (c) {
                    const item = document.createElement('div');
                    item.className = 'p-2 rounded-3 bg-white border border-light-subtle d-flex justify-content-between align-items-start gap-2 mb-2';
                    item.innerHTML = '<div>'
                        + '<div class="d-flex align-items-center gap-2 mb-1">'
                        + '<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis"><i class="bi bi-journal-medical me-1"></i>' + escaparHTML(c.hora) + '</span>'
                        + '<strong class="small text-dark">' + escaparHTML(c.paciente) + '</strong>'
                        + '</div>'
                        + '<small class="text-muted d-block">' + escaparHTML(c.motivo) + '</small>'
                        + '</div>'
                        + '<a href="ver_paciente.php?id=' + encodeURIComponent(c.paciente_id) + '#consultas" class="boton-secundario text-decoration-none py-1 px-2 flex-shrink-0" title="Ver consulta en expediente" aria-label="Ver consulta en expediente">'
                        + '<i class="bi bi-folder2-open"></i>'
                        + '</a>';
                    secCons.appendChild(item);
                });
                detalleLista.appendChild(secCons);
            }

            if (vacunas.length > 0) {
                const secVac = document.createElement('div');
                secVac.innerHTML = '<small class="text-muted fw-bold text-uppercase d-block mb-1" style="font-size: 0.72rem;">Vacunas (' + vacunas.length + ')</small>';
                vacunas.forEach(function (v) {
                    let badgeClase = 'bg-success-subtle text-success-emphasis';
                    if (v.tipo === 'vencida') {
                        badgeClase = 'bg-danger-subtle text-danger-emphasis';
                    } else if (v.tipo === 'proxima') {
                        badgeClase = 'bg-warning-subtle text-warning-emphasis';
                    }
                    const item = document.createElement('div');
                    item.className = 'p-2 rounded-3 bg-white border border-light-subtle d-flex justify-content-between align-items-start gap-2 mb-2';
                    item.innerHTML = '<div>'
                        + '<div class="d-flex flex-wrap align-items-center gap-2 mb-1">'
                        + '<span class="badge rounded-pill ' + badgeClase + '">' + escaparHTML(v.estado_texto) + '</span>'
                        + '<strong class="small text-dark">' + escaparHTML(v.paciente) + '</strong>'
                        + '</div>'
                        + '<small class="text-muted d-block">' + escaparHTML(v.vacuna) + ' · ' + escaparHTML(v.dosis) + '</small>'
                        + '</div>'
                        + '<a href="ver_paciente.php?id=' + encodeURIComponent(v.paciente_id) + '#vacunas" class="boton-secundario text-decoration-none py-1 px-2 flex-shrink-0" title="Ver vacuna en expediente" aria-label="Ver vacuna en expediente">'
                        + '<i class="bi bi-folder2-open"></i>'
                        + '</a>';
                    secVac.appendChild(item);
                });
                detalleLista.appendChild(secVac);
            }
        }

        function renderizarCalendario() {
            const anio = mesActual.getFullYear();
            const mes = mesActual.getMonth();
            mesTitulo.textContent = nombresMeses[mes] + ' ' + anio;

            const primerDia = new Date(anio, mes, 1);
            const offsetLunes = (primerDia.getDay() + 6) % 7;
            const inicio = new Date(anio, mes, 1 - offsetLunes);

            grid.innerHTML = '';

            for (let i = 0; i < 42; i++) {
                const fecha = new Date(inicio.getFullYear(), inicio.getMonth(), inicio.getDate() + i);
                const fechaISO = formatearISO(fecha);
                const esOtroMes = fecha.getMonth() !== mes;

                const celda = document.createElement('button');
                celda.type = 'button';
                celda.className = 'calendario-celda';
                if (esOtroMes) celda.classList.add('otra-mes');
                if (fechaISO === hoyStr) celda.classList.add('es-hoy');
                if (fechaISO === fechaSeleccionada) celda.classList.add('seleccionada');

                const num = document.createElement('span');
                num.className = 'calendario-num-dia';
                num.textContent = fecha.getDate();
                celda.appendChild(num);

                const datos = eventosPorFecha[fechaISO];
                if (datos) {
                    const indicadores = document.createElement('div');
                    indicadores.className = 'calendario-indicadores';

                    const nCons = Array.isArray(datos.consultas) ? datos.consultas.length : 0;
                    const vacs = Array.isArray(datos.vacunas) ? datos.vacunas : [];

                    if (nCons > 0) {
                        const pillC = document.createElement('span');
                        pillC.className = 'calendario-pill bg-primary-subtle text-primary-emphasis';
                        pillC.textContent = nCons + 'c';
                        pillC.title = nCons + (nCons === 1 ? ' consulta' : ' consultas');
                        indicadores.appendChild(pillC);
                    }

                    if (vacs.length > 0) {
                        const tieneVencida = vacs.some(function (v) { return v.tipo === 'vencida'; });
                        const tieneProxima = vacs.some(function (v) { return v.tipo === 'proxima'; });
                        const pillV = document.createElement('span');
                        pillV.className = 'calendario-pill ' + (tieneVencida ? 'bg-danger-subtle text-danger-emphasis' : (tieneProxima ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success-emphasis'));
                        pillV.textContent = vacs.length + 'v';
                        pillV.title = vacs.length + (vacs.length === 1 ? ' vacuna' : ' vacunas');
                        indicadores.appendChild(pillV);
                    }

                    celda.appendChild(indicadores);
                }

                celda.addEventListener('click', function () {
                    fechaSeleccionada = fechaISO;
                    if (esOtroMes) {
                        mesActual = new Date(fecha.getFullYear(), fecha.getMonth(), 1);
                    }
                    renderizarCalendario();
                    renderizarDetalleDia(fechaSeleccionada);
                });

                grid.appendChild(celda);
            }
        }

        btnPrev.addEventListener('click', function () {
            mesActual = new Date(mesActual.getFullYear(), mesActual.getMonth() - 1, 1);
            renderizarCalendario();
        });

        btnNext.addEventListener('click', function () {
            mesActual = new Date(mesActual.getFullYear(), mesActual.getMonth() + 1, 1);
            renderizarCalendario();
        });

        btnHoy.addEventListener('click', function () {
            mesActual = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
            fechaSeleccionada = hoyStr;
            renderizarCalendario();
            renderizarDetalleDia(fechaSeleccionada);
        });

        renderizarCalendario();
        renderizarDetalleDia(fechaSeleccionada);
    })();

    (function () {
        const btnLimpiarNotif = document.getElementById('btnLimpiarNotificaciones');
        const listaNotif = document.getElementById('listaNotificacionesVacunas');
        const indicadorAlerta = document.querySelector('#btnNotificacionesVacunas .indicador-alerta');
        const firmaAlertas = <?php echo json_encode(md5(json_encode(array_column($alertas_vacunas, 'id_vacuna')))); ?>;
        const claveStorage = 'mediportal_notif_limpias';

        function aplicarEstadoLimpio() {
            if (listaNotif) {
                listaNotif.innerHTML = '<div class="elemento-vacuna">'
                    + '<div class="info-vacuna">'
                    + '<div>'
                    + '<h6 class="nombre-vacuna">Sin alertas pendientes</h6>'
                    + '<small class="texto-alerta-normal">Al día</small>'
                    + '</div>'
                    + '</div>'
                    + '</div>';
            }
            if (indicadorAlerta) {
                indicadorAlerta.classList.add('d-none');
            }
            if (btnLimpiarNotif) {
                btnLimpiarNotif.classList.add('d-none');
            }
        }

        if (sessionStorage.getItem(claveStorage) === firmaAlertas && btnLimpiarNotif) {
            aplicarEstadoLimpio();
        }

        if (btnLimpiarNotif) {
            btnLimpiarNotif.addEventListener('click', function () {
                sessionStorage.setItem(claveStorage, firmaAlertas);
                aplicarEstadoLimpio();
            });
        }
    })();
    </script>
    <?php mostrar_alerta_swal(); ?>
</body>

</html>

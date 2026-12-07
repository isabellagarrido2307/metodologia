<?php
session_start();

$seccion_activa = 'historiales';

include __DIR__ . '/templates/header.php';
include('procedures/bddConexion.php');
include('procedures/utilidades.php');

$busqueda = trim($_GET['busqueda'] ?? '');
$tiene_consultas = tabla_existe($mysqli, 'consultas');

$consultas = [];
$total_consultas = 0;
$pacientes_atendidos = 0;
$consultas_mes = 0;

$id_pediatra_actual = (int) ($_SESSION['id_pediatra'] ?? 0);

if ($tiene_consultas) {
    $sql = "SELECT c.*,
                   c.paciente_id AS id_paciente,
                   c.fecha_hora AS fecha_consulta,
                   c.indicaciones_tratamiento AS tratamiento,
                   p.primer_nombre, p.segundo_nombre, p.primer_apellido, p.segundo_apellido,
                   ped.nombres AS ped_nombres, ped.apellidos AS ped_apellidos
            FROM consultas c
            INNER JOIN pacientes p ON p.id = c.paciente_id
            LEFT JOIN pediatras ped ON ped.id_pediatra = c.id_pediatra
            WHERE c.id_pediatra = ?";

    $tipos = 'i';
    $parametros = [$id_pediatra_actual];

    if ($busqueda !== '') {
        $like = '%' . $busqueda . '%';
        $sql .= " AND (p.primer_nombre LIKE ? OR p.segundo_nombre LIKE ?
                       OR p.primer_apellido LIKE ? OR p.segundo_apellido LIKE ?
                       OR c.motivo_consulta LIKE ? OR c.diagnostico LIKE ?)";
        $tipos .= 'ssssss';
        $parametros = array_merge($parametros, array_fill(0, 6, $like));
    }

    $sql .= " ORDER BY c.fecha_hora DESC LIMIT 200";
    $stmt = $mysqli->prepare($sql);

    if ($stmt) {
        $stmt->bind_param($tipos, ...$parametros);
        $stmt->execute();
        $resultado = $stmt->get_result();

        while ($fila = $resultado->fetch_assoc()) {
            $consultas[] = $fila;
        }
        $stmt->close();
    }

    $stmt_totales = $mysqli->prepare("SELECT COUNT(*) AS total,
                                             COUNT(DISTINCT paciente_id) AS pacientes,
                                             SUM(DATE_FORMAT(fecha_hora, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')) AS del_mes
                                      FROM consultas
                                      WHERE id_pediatra = ?");
    if ($stmt_totales) {
        $stmt_totales->bind_param('i', $id_pediatra_actual);
        $stmt_totales->execute();
        $totales = $stmt_totales->get_result()->fetch_assoc();
        $stmt_totales->close();

        $total_consultas = (int) ($totales['total'] ?? 0);
        $pacientes_atendidos = (int) ($totales['pacientes'] ?? 0);
        $consultas_mes = (int) ($totales['del_mes'] ?? 0);
    }
}

$pacientes_selector = $mysqli->query("SELECT id, primer_nombre, segundo_nombre, primer_apellido, segundo_apellido
                                      FROM pacientes WHERE activo = 1
                                      ORDER BY primer_nombre ASC, primer_apellido ASC");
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
                        <h2 class="titulo-pagina">Historiales clínicos</h2>
                        <p class="subtitulo-pagina">Consultas registradas y expediente de cada paciente.</p>
                    </div>
                    <div class="acciones-cabecera">
                        <?php
                        $busqueda_sugerencias = [];
                        $vistos_hist = [];
                        foreach ($consultas as $c_sug) {
                            $nom_pac = nombre_paciente($c_sug);
                            if ($nom_pac !== '' && !isset($vistos_hist['p:' . $nom_pac])) {
                                $vistos_hist['p:' . $nom_pac] = true;
                                $busqueda_sugerencias[] = ['texto' => $nom_pac, 'subtitulo' => 'Paciente'];
                            }
                            $mot = trim((string) ($c_sug['motivo_consulta'] ?? ''));
                            if ($mot !== '' && !isset($vistos_hist['m:' . $mot])) {
                                $vistos_hist['m:' . $mot] = true;
                                $busqueda_sugerencias[] = ['texto' => $mot, 'subtitulo' => 'Motivo'];
                            }
                            $diag = trim((string) ($c_sug['diagnostico'] ?? ''));
                            if ($diag !== '' && !isset($vistos_hist['d:' . $diag])) {
                                $vistos_hist['d:' . $diag] = true;
                                $busqueda_sugerencias[] = ['texto' => $diag, 'subtitulo' => 'Diagnóstico'];
                            }
                        }
                        $busqueda_id = 'busquedaSuperiorHistoriales';
                        $busqueda_form_id = 'formBusquedaSuperiorHistoriales';
                        $busqueda_action = 'historiales.php';
                        $busqueda_placeholder = 'Buscar por paciente o diagnóstico...';
                        $busqueda_valor = $busqueda;
                        include __DIR__ . '/templates/busqueda_superior.php';
                        ?>
                        <button type="button" class="boton-revision py-2 px-3 border-0 d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalNuevaConsulta" <?php echo $pacientes_selector && $pacientes_selector->num_rows > 0 ? '' : 'disabled'; ?>>
                            <i class="bi bi-clipboard2-plus"></i> Nueva consulta
                        </button>
                    </div>
                </header>

                <!-- TARJETAS DE RESUMEN -->
                <div class="row g-3 rejilla-estadisticas">
                    <div class="col-xl-4 col-md-6">
                        <div class="tarjeta-dashboard">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-azul"><i class="bi bi-journal-medical"></i></div>
                                <span class="etiqueta-stat">Consultas registradas</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $total_consultas; ?></h3>
                            <span class="detalle-stat">Total de atenciones en el sistema.</span>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-6">
                        <div class="tarjeta-dashboard">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-azul"><i class="bi bi-people"></i></div>
                                <span class="etiqueta-stat">Pacientes atendidos</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $pacientes_atendidos; ?></h3>
                            <span class="detalle-stat">Pacientes con al menos una consulta.</span>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-6">
                        <div class="tarjeta-dashboard">
                            <div class="encabezado-tarjeta-stat">
                                <div class="icono-stat icono-azul"><i class="bi bi-calendar2-check"></i></div>
                                <span class="etiqueta-stat">Consultas este mes</span>
                            </div>
                            <h3 class="valor-stat"><?php echo $consultas_mes; ?></h3>
                            <span class="detalle-stat">Atenciones del mes en curso.</span>
                        </div>
                    </div>
                </div>

                <?php if (!$tiene_consultas): ?>
                    <div class="tarjeta-dashboard contenedor-seccion h-auto">
                        <div class="text-center py-4">
                            <i class="bi bi-database-exclamation fs-2 text-secondary d-block mb-2"></i>
                            <h5 class="titulo-seccion-principal">Falta habilitar el esquema clínico</h5>
                            <p class="descripcion-seccion mb-0">Ejecute el archivo <code>database/esquema_clinico.sql</code> en la base de datos <strong>mediportal</strong> para guardar consultas y vacunas.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="tarjeta-dashboard contenedor-seccion h-auto" style="height: auto !important;">
                        <div class="encabezado-seccion flex-wrap gap-3 pb-3 mb-3 border-bottom border-light-subtle">
                            <div>
                                <h5 class="titulo-seccion-principal">Últimas consultas</h5>
                                <small class="descripcion-seccion" id="subtituloConsultas">
                                    <?php echo $busqueda !== '' ? 'Resultados para “' . htmlspecialchars($busqueda) . '”.' : ''; ?>
                                </small>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr style="border-bottom: 2px solid #eaf4fe; color: #64748b; font-size: 0.85rem;">
                                        <th scope="col" class="pb-3 fw-bold">PACIENTE</th>
                                        <th scope="col" class="pb-3 fw-bold">FECHA</th>
                                        <th scope="col" class="pb-3 fw-bold">MOTIVO</th>
                                        <th scope="col" class="pb-3 fw-bold">DIAGNÓSTICO</th>
                                        <th scope="col" class="pb-3 fw-bold">PEDIATRA</th>
                                        <th scope="col" class="pb-3 fw-bold">ACCIONES</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyConsultas">
                                    <?php if (!empty($consultas)): ?>
                                        <?php foreach ($consultas as $consulta): ?>
                                            <?php
                                            $pac_consulta = nombre_paciente($consulta);
                                            $motivo_consulta = (string) ($consulta['motivo_consulta'] ?? '');
                                            $diagnostico_consulta = (string) ($consulta['diagnostico'] ?? '');
                                            $nombre_doctor = nombre_pediatra($consulta);
                                            ?>
                                            <tr class="elemento-item fila-consulta"
                                                data-paciente="<?php echo htmlspecialchars($pac_consulta); ?>"
                                                data-motivo="<?php echo htmlspecialchars($motivo_consulta); ?>"
                                                data-diagnostico="<?php echo htmlspecialchars($diagnostico_consulta); ?>"
                                                data-pediatra="<?php echo htmlspecialchars($nombre_doctor); ?>"
                                                style="border-bottom: 1px solid #f9fcfe; display: table-row;">
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="icono-stat icono-azul me-3 flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.9rem;">
                                                            <?php echo htmlspecialchars(iniciales_paciente($consulta)); ?>
                                                        </div>
                                                        <h6 class="nombre-item mb-0 text-nowrap"><?php echo htmlspecialchars($pac_consulta); ?></h6>
                                                    </div>
                                                </td>
                                                <td class="text-nowrap">
                                                    <span class="subtitulo-item d-block mb-1"><?php echo htmlspecialchars(formatear_fecha($consulta['fecha_consulta'], 'd/m/Y')); ?></span>
                                                    <small class="text-muted d-block"><?php echo htmlspecialchars(formatear_fecha($consulta['fecha_consulta'], 'H:i')); ?></small>
                                                </td>
                                                <td><span class="subtitulo-item"><?php echo htmlspecialchars(resumen_texto($motivo_consulta, 45)); ?></span></td>
                                                <td><span class="subtitulo-item"><?php echo htmlspecialchars(resumen_texto($diagnostico_consulta, 45)); ?></span></td>
                                                <td>
                                                    <span class="subtitulo-item">
                                                        <?php
                                                        echo $nombre_doctor !== '' ? 'Dr(a). ' . htmlspecialchars($nombre_doctor) : 'No asignado';
                                                        ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-inline-flex align-items-center justify-content-start gap-2 flex-nowrap">
                                                        <button type="button"
                                                                class="boton-secundario border-0 d-inline-flex align-items-center justify-content-center py-1 px-2 btn-editar-consulta"
                                                                data-id-consulta="<?php echo (int) $consulta['id_consulta']; ?>"
                                                                data-id-paciente="<?php echo (int) $consulta['id_paciente']; ?>"
                                                                data-origen="historiales"
                                                                data-nombre-paciente="<?php echo htmlspecialchars($pac_consulta, ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-fecha-consulta="<?php echo htmlspecialchars(!empty($consulta['fecha_consulta']) ? date('Y-m-d\TH:i', strtotime($consulta['fecha_consulta'])) : '', ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-motivo-consulta="<?php echo htmlspecialchars($motivo_consulta, ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-peso="<?php echo htmlspecialchars($consulta['peso'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-talla="<?php echo htmlspecialchars($consulta['talla'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-circunferencia-cefalica="<?php echo htmlspecialchars($consulta['circunferencia_cefalica'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-examen-fisico="<?php echo htmlspecialchars($consulta['examen_fisico'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-diagnostico="<?php echo htmlspecialchars($diagnostico_consulta, ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-tratamiento="<?php echo htmlspecialchars($consulta['tratamiento'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                                title="Editar consulta"
                                                                aria-label="Editar consulta"
                                                                style="font-size: 0.8rem; font-weight: 600;">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </button>
                                                        <a href="ver_paciente.php?id=<?php echo (int) $consulta['id_paciente']; ?>#consultas"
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
                                        <tr id="filaSinResultadosConsultas" class="d-none">
                                            <td colspan="6" class="text-center py-5 text-muted small">
                                                <i class="bi bi-journal-x fs-3 d-block mb-2 text-secondary"></i>
                                                No se encontraron consultas con ese criterio.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-muted small">
                                                <i class="bi bi-journal-x fs-3 d-block mb-2 text-secondary"></i>
                                                <?php echo $busqueda !== '' ? 'No se encontraron consultas con ese criterio.' : 'Todavía no hay consultas registradas. Use el botón “Nueva consulta” para crear la primera.'; ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="paginacionConsultas"></div>
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <!-- MODAL NUEVA CONSULTA -->
    <div class="modal fade" id="modalNuevaConsulta" tabindex="-1" aria-labelledby="tituloNuevaConsulta" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form action="procedures/guardarConsulta.php" method="POST">
                    <div class="modal-header border-light-subtle">
                        <div>
                            <h5 class="modal-title fw-bold" id="tituloNuevaConsulta">Nueva consulta</h5>
                            <small class="text-muted">Registre la atención en el historial del paciente.</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="origen" value="historiales">

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="consulta_paciente_texto" class="form-label fw-semibold text-secondary small">Paciente</label>
                                <?php
                                $selector_id = 'consulta_paciente';
                                $selector_name = 'id_paciente';
                                include __DIR__ . '/templates/selector_paciente.php';
                                ?>
                            </div>
                            <div class="col-md-5">
                                <label for="consulta_fecha" class="form-label fw-semibold text-secondary small">Fecha y hora</label>
                                <input type="datetime-local" class="form-control" id="consulta_fecha" name="fecha_consulta" value="<?php echo date('Y-m-d\TH:i'); ?>" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>

                            <div class="col-12">
                                <label for="consulta_motivo" class="form-label fw-semibold text-secondary small">Motivo de consulta</label>
                                <input type="text" class="form-control" id="consulta_motivo" name="motivo_consulta" placeholder="Ej. Control pediátrico, fiebre, tos..." required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>

                            <div class="col-md-4">
                                <label for="consulta_peso" class="form-label fw-semibold text-secondary small">Peso (kg)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="consulta_peso" name="peso" placeholder="Ej. 14.5" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>
                            <div class="col-md-4">
                                <label for="consulta_talla" class="form-label fw-semibold text-secondary small">Talla (cm)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="consulta_talla" name="talla" placeholder="Ej. 98" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>
                            <div class="col-md-4">
                                <label for="consulta_cc" class="form-label fw-semibold text-secondary small">Circunferencia cefálica (cm)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="consulta_cc" name="circunferencia_cefalica" placeholder="Ej. 48" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                            </div>

                            <div class="col-12">
                                <label for="consulta_examen" class="form-label fw-semibold text-secondary small">Examen físico</label>
                                <textarea class="form-control" id="consulta_examen" name="examen_fisico" rows="2" placeholder="Hallazgos del examen físico..." style="border-color: #eaf4fe; background-color: #f9fcfe;"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="consulta_diagnostico" class="form-label fw-semibold text-secondary small">Diagnóstico</label>
                                <textarea class="form-control" id="consulta_diagnostico" name="diagnostico" rows="3" placeholder="Diagnóstico clínico..." style="border-color: #eaf4fe; background-color: #f9fcfe;"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="consulta_tratamiento" class="form-label fw-semibold text-secondary small">Indicaciones y tratamiento</label>
                                <textarea class="form-control" id="consulta_tratamiento" name="tratamiento" rows="3" placeholder="Medicamentos, pautas y recomendaciones..." style="border-color: #eaf4fe; background-color: #f9fcfe;"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-light-subtle">
                        <button type="button" class="btn btn-light border-0" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="boton-revision border-0 px-4">Guardar consulta</button>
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

        const inputBusqueda = document.getElementById('busquedaSuperiorHistoriales');
        const formBusqueda = document.getElementById('formBusquedaSuperiorHistoriales');
        const subtitulo = document.getElementById('subtituloConsultas');
        const filaSinResultados = document.getElementById('filaSinResultadosConsultas');
        const filas = Array.from(document.querySelectorAll('.fila-consulta'));
        const paginadorConsultas = crearPaginadorTabla({
            tbodySelector: '#tbodyConsultas',
            rowSelector: '.fila-consulta',
            emptyRowSelector: '#filaSinResultadosConsultas',
            containerId: 'paginacionConsultas',
            perPage: 5
        });

        function filtrarConsultasEnVivo() {
            const q = normalizar(inputBusqueda ? inputBusqueda.value : '');
            let visibles = 0;

            filas.forEach(function (fila) {
                const pac = normalizar(fila.dataset.paciente);
                const mot = normalizar(fila.dataset.motivo);
                const diag = normalizar(fila.dataset.diagnostico);
                const ped = normalizar(fila.dataset.pediatra);
                const mostrar = q === '' || pac.includes(q) || mot.includes(q) || diag.includes(q) || ped.includes(q);
                fila.dataset.filtroOculto = mostrar ? '0' : '1';
                if (mostrar) visibles++;
            });

            paginadorConsultas.actualizar(true);

            if (subtitulo) {
                subtitulo.textContent = q !== ''
                    ? 'Mostrando resultados filtrados (' + visibles + ').'
                    : 'Ordenadas de la más reciente a la más antigua.';
            }
        }

        if (inputBusqueda) {
            inputBusqueda.addEventListener('input', filtrarConsultasEnVivo);
        }

        if (formBusqueda) {
            formBusqueda.addEventListener('submit', function (e) {
                e.preventDefault();
                filtrarConsultasEnVivo();
            });
        }
    })();
    </script>
    <?php include __DIR__ . '/templates/modal_editar_consulta.php'; ?>
    <?php mostrar_alerta_swal(); ?>
</body>

</html>

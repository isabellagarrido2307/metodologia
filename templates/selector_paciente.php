<?php
/**
 * Selector de paciente con búsqueda en tiempo real y sugerencias dinámicas.
 *
 * Variables esperadas antes de incluir este template:
 * - $pacientes_selector (mysqli_result|null): resultado con filas de pacientes.
 * - $selector_id (string, opcional): ID base del componente.
 * - $selector_name (string, opcional): atributo name del campo oculto (default 'id_paciente').
 */
$selector_id = $selector_id ?? 'selector_paciente';
$selector_name = $selector_name ?? 'id_paciente';

$lista_pacientes_selector = [];
if (!empty($pacientes_selector) && $pacientes_selector instanceof mysqli_result) {
    $pacientes_selector->data_seek(0);
    while ($p_opt = $pacientes_selector->fetch_assoc()) {
        $lista_pacientes_selector[] = [
            'id' => (int) $p_opt['id'],
            'nombre' => nombre_paciente($p_opt),
        ];
    }
}
?>
<div class="selector-paciente position-relative" data-selector-paciente>
    <div class="input-group selector-paciente-grupo">
        <span class="input-group-text bg-transparent border-end-0 text-muted" style="border-color: #eaf4fe; background-color: #f9fcfe !important;">
            <i class="bi bi-search"></i>
        </span>
        <input type="text"
               class="form-control border-start-0 border-end-0 selector-paciente-input"
               id="<?php echo htmlspecialchars($selector_id); ?>_texto"
               placeholder="Escriba el nombre del paciente..."
               autocomplete="off"
               aria-autocomplete="list"
               aria-expanded="false"
               style="border-color: #eaf4fe; background-color: #f9fcfe;">
        <button type="button"
                class="btn border-start-0 selector-paciente-limpiar d-none"
                title="Limpiar selección"
                aria-label="Limpiar selección"
                style="border-color: #eaf4fe; background-color: #f9fcfe; color: #64748b;">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <input type="hidden"
           class="selector-paciente-id"
           id="<?php echo htmlspecialchars($selector_id); ?>"
           name="<?php echo htmlspecialchars($selector_name); ?>"
           value="">
    <div class="selector-paciente-lista d-none" role="listbox"></div>
    <script type="application/json" class="selector-paciente-datos"><?php echo json_encode($lista_pacientes_selector, JSON_UNESCAPED_UNICODE); ?></script>
</div>

<?php if (!defined('SELECTOR_PACIENTE_JS_CARGADO')): ?>
    <?php define('SELECTOR_PACIENTE_JS_CARGADO', true); ?>
    <script>
    (function () {
        function normalizarTexto(texto) {
            return String(texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        function escaparHtml(texto) {
            return String(texto || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function inicializarSelector(contenedor) {
            if (contenedor.dataset.inicializado === '1') return;
            contenedor.dataset.inicializado = '1';

            const inputTexto = contenedor.querySelector('.selector-paciente-input');
            const inputId = contenedor.querySelector('.selector-paciente-id');
            const btnLimpiar = contenedor.querySelector('.selector-paciente-limpiar');
            const lista = contenedor.querySelector('.selector-paciente-lista');
            const datosEl = contenedor.querySelector('.selector-paciente-datos');
            const formulario = contenedor.closest('form');

            let pacientes = [];
            try {
                pacientes = JSON.parse(datosEl ? datosEl.textContent : '[]') || [];
            } catch (e) {
                pacientes = [];
            }

            let indiceActivo = -1;
            let coincidenciasActuales = [];

            function actualizarBotonLimpiar() {
                if (!btnLimpiar) return;
                btnLimpiar.classList.toggle('d-none', inputTexto.value.trim() === '');
            }

            function cerrarLista() {
                lista.classList.add('d-none');
                inputTexto.setAttribute('aria-expanded', 'false');
                indiceActivo = -1;
            }

            function seleccionarPaciente(paciente) {
                inputId.value = String(paciente.id);
                inputTexto.value = paciente.nombre;
                inputTexto.setCustomValidity('');
                actualizarBotonLimpiar();
                cerrarLista();
            }

            function renderizarOpciones(termino) {
                const filtro = normalizarTexto(termino);
                coincidenciasActuales = filtro === ''
                    ? pacientes.slice(0, 30)
                    : pacientes.filter(function (p) {
                        return normalizarTexto(p.nombre).includes(filtro);
                    }).slice(0, 30);

                lista.innerHTML = '';
                indiceActivo = -1;

                if (coincidenciasActuales.length === 0) {
                    const vacio = document.createElement('div');
                    vacio.className = 'selector-paciente-vacio';
                    vacio.textContent = 'No se encontraron pacientes.';
                    lista.appendChild(vacio);
                } else {
                    coincidenciasActuales.forEach(function (paciente, idx) {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'selector-paciente-opcion';
                        item.setAttribute('role', 'option');
                        if (String(paciente.id) === inputId.value) {
                            item.classList.add('seleccionado');
                        }
                        item.textContent = paciente.nombre;
                        item.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            seleccionarPaciente(paciente);
                        });
                        item.addEventListener('mouseenter', function () {
                            actualizarResaltado(idx);
                        });
                        lista.appendChild(item);
                    });
                }

                lista.classList.remove('d-none');
                inputTexto.setAttribute('aria-expanded', 'true');
            }

            function actualizarResaltado(nuevoIndice) {
                const opciones = lista.querySelectorAll('.selector-paciente-opcion');
                if (opciones.length === 0) return;

                if (nuevoIndice < 0) nuevoIndice = opciones.length - 1;
                if (nuevoIndice >= opciones.length) nuevoIndice = 0;

                opciones.forEach(function (op, i) {
                    op.classList.toggle('activo', i === nuevoIndice);
                });
                indiceActivo = nuevoIndice;
                if (opciones[indiceActivo]) {
                    opciones[indiceActivo].scrollIntoView({ block: 'nearest' });
                }
            }

            inputTexto.addEventListener('focus', function () {
                renderizarOpciones(inputId.value !== '' ? '' : inputTexto.value);
            });

            inputTexto.addEventListener('input', function () {
                inputId.value = '';
                inputTexto.setCustomValidity('');
                actualizarBotonLimpiar();
                renderizarOpciones(inputTexto.value);
            });

            inputTexto.addEventListener('keydown', function (e) {
                if (lista.classList.contains('d-none')) {
                    if (e.key === 'ArrowDown') {
                        renderizarOpciones(inputTexto.value);
                    }
                    return;
                }

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    actualizarResaltado(indiceActivo + 1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    actualizarResaltado(indiceActivo - 1);
                } else if (e.key === 'Enter' && indiceActivo >= 0 && coincidenciasActuales[indiceActivo]) {
                    e.preventDefault();
                    seleccionarPaciente(coincidenciasActuales[indiceActivo]);
                } else if (e.key === 'Escape') {
                    cerrarLista();
                }
            });

            inputTexto.addEventListener('blur', function () {
                setTimeout(cerrarLista, 150);
            });

            if (btnLimpiar) {
                btnLimpiar.addEventListener('click', function () {
                    inputId.value = '';
                    inputTexto.value = '';
                    inputTexto.setCustomValidity('');
                    actualizarBotonLimpiar();
                    inputTexto.focus();
                    renderizarOpciones('');
                });
            }

            if (formulario) {
                formulario.addEventListener('submit', function (e) {
                    if (inputId.value === '') {
                        // Si el texto coincide exactamente con un paciente, seleccionarlo automáticamente
                        const filtro = normalizarTexto(inputTexto.value);
                        const exacto = pacientes.find(function (p) {
                            return normalizarTexto(p.nombre) === filtro;
                        });
                        if (exacto) {
                            seleccionarPaciente(exacto);
                            return;
                        }

                        e.preventDefault();
                        const nombreEscrito = inputTexto.value.trim();

                        // Aviso con opción de registrar un nuevo paciente.
                        if (typeof window.Swal !== 'undefined') {
                            const mensaje = nombreEscrito === ''
                                ? 'Seleccione un paciente de la lista o registre uno nuevo para continuar.'
                                : 'No se encontró ningún paciente que coincida con <strong>' + escaparHtml(nombreEscrito) + '</strong>.<br>¿Desea registrar un nuevo paciente?';

                            window.Swal.fire({
                                icon: 'question',
                                title: 'Paciente no encontrado',
                                html: mensaje,
                                showCancelButton: true,
                                reverseButtons: true,
                                focusCancel: true,
                                confirmButtonText: '<i class="bi bi-person-plus-fill me-1"></i> Registrar nuevo paciente',
                                cancelButtonText: 'Seguir buscando',
                                confirmButtonColor: '#4a80bc',
                                cancelButtonColor: '#64748b'
                            }).then(function (resultado) {
                                if (resultado.isConfirmed) {
                                    let url = 'nuevo_paciente.php';
                                    if (nombreEscrito !== '') {
                                        url += '?nombre=' + encodeURIComponent(nombreEscrito);
                                    }
                                    window.location.href = url;
                                } else {
                                    inputTexto.focus();
                                }
                            });
                            return;
                        }

                        inputTexto.setCustomValidity('Seleccione un paciente de la lista.');
                        inputTexto.reportValidity();
                    } else {
                        inputTexto.setCustomValidity('');
                    }
                });
            }

            const modal = contenedor.closest('.modal');
            if (modal) {
                modal.addEventListener('hidden.bs.modal', function () {
                    inputId.value = '';
                    inputTexto.value = '';
                    inputTexto.setCustomValidity('');
                    actualizarBotonLimpiar();
                    cerrarLista();
                });
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-selector-paciente]').forEach(inicializarSelector);
        });
    })();
    </script>
<?php endif; ?>

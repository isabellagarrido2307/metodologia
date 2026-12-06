<?php
/**
 * Selector de vacuna con búsqueda en tiempo real y sugerencias dinámicas.
 *
 * Variables esperadas antes de incluir este template:
 * - $esquema_vacunacion (array): lista de vacunas donde cada elemento tiene el nombre en índice 0.
 * - $selector_vacuna_id (string, opcional): ID del input (default 'vacuna_nombre').
 */
$selector_vacuna_id = $selector_vacuna_id ?? 'vacuna_nombre';

$lista_vacunas_selector = [];
if (!empty($esquema_vacunacion) && is_array($esquema_vacunacion)) {
    foreach ($esquema_vacunacion as $item) {
        if (!empty($item[0])) {
            $lista_vacunas_selector[] = (string) $item[0];
        }
    }
}
$lista_vacunas_selector[] = 'Otra';
?>
<div class="selector-paciente position-relative" data-selector-vacuna>
    <div class="input-group selector-paciente-grupo">
        <span class="input-group-text bg-transparent border-end-0 text-muted" style="border-color: #eaf4fe; background-color: #f9fcfe !important;">
            <i class="bi bi-search"></i>
        </span>
        <input type="text"
               class="form-control border-start-0 border-end-0 selector-paciente-input selector-vacuna-input"
               id="<?php echo htmlspecialchars($selector_vacuna_id); ?>"
               name="nombre_vacuna"
               placeholder="Escriba o seleccione vacuna..."
               autocomplete="off"
               aria-autocomplete="list"
               aria-expanded="false"
               required
               style="border-color: #eaf4fe; background-color: #f9fcfe;">
        <button type="button"
                class="btn border-start-0 selector-paciente-limpiar selector-vacuna-limpiar d-none"
                title="Limpiar selección"
                aria-label="Limpiar selección"
                style="border-color: #eaf4fe; background-color: #f9fcfe; color: #64748b;">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="selector-paciente-lista selector-vacuna-lista d-none" role="listbox"></div>
    <script type="application/json" class="selector-vacuna-datos"><?php echo json_encode($lista_vacunas_selector, JSON_UNESCAPED_UNICODE); ?></script>
</div>

<?php if (!defined('SELECTOR_VACUNA_JS_CARGADO')): ?>
    <?php define('SELECTOR_VACUNA_JS_CARGADO', true); ?>
    <script>
    (function () {
        function normalizarTexto(texto) {
            return String(texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        function inicializarSelectorVacuna(contenedor) {
            if (contenedor.dataset.inicializado === '1') return;
            contenedor.dataset.inicializado = '1';

            const input = contenedor.querySelector('.selector-vacuna-input');
            const btnLimpiar = contenedor.querySelector('.selector-vacuna-limpiar');
            const lista = contenedor.querySelector('.selector-vacuna-lista');
            const datosEl = contenedor.querySelector('.selector-vacuna-datos');

            let vacunas = [];
            try {
                vacunas = JSON.parse(datosEl ? datosEl.textContent : '[]') || [];
            } catch (e) {
                vacunas = [];
            }

            let indiceActivo = -1;
            let coincidenciasActuales = [];

            function actualizarBotonLimpiar() {
                if (!btnLimpiar) return;
                btnLimpiar.classList.toggle('d-none', input.value.trim() === '');
            }

            function cerrarLista() {
                lista.classList.add('d-none');
                input.setAttribute('aria-expanded', 'false');
                indiceActivo = -1;
            }

            function seleccionarVacuna(nombre) {
                input.value = nombre;
                actualizarBotonLimpiar();
                cerrarLista();
            }

            function renderizarOpciones(termino) {
                const filtro = normalizarTexto(termino);
                coincidenciasActuales = filtro === ''
                    ? vacunas
                    : vacunas.filter(function (v) {
                        return normalizarTexto(v).includes(filtro);
                    });

                lista.innerHTML = '';
                indiceActivo = -1;

                if (coincidenciasActuales.length === 0) {
                    const vacio = document.createElement('div');
                    vacio.className = 'selector-paciente-vacio';
                    vacio.textContent = 'Sin coincidencias en el esquema (se usará el texto escrito).';
                    lista.appendChild(vacio);
                } else {
                    coincidenciasActuales.forEach(function (nombre, idx) {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'selector-paciente-opcion';
                        item.setAttribute('role', 'option');
                        if (normalizarTexto(nombre) === normalizarTexto(input.value)) {
                            item.classList.add('seleccionado');
                        }
                        item.textContent = nombre;
                        item.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            seleccionarVacuna(nombre);
                        });
                        item.addEventListener('mouseenter', function () {
                            actualizarResaltado(idx);
                        });
                        lista.appendChild(item);
                    });
                }

                lista.classList.remove('d-none');
                input.setAttribute('aria-expanded', 'true');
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

            input.addEventListener('focus', function () {
                const coincideExacto = vacunas.some(function (v) {
                    return normalizarTexto(v) === normalizarTexto(input.value);
                });
                renderizarOpciones(coincideExacto ? '' : input.value);
            });

            input.addEventListener('input', function () {
                actualizarBotonLimpiar();
                renderizarOpciones(input.value);
            });

            input.addEventListener('keydown', function (e) {
                if (lista.classList.contains('d-none')) {
                    if (e.key === 'ArrowDown') {
                        renderizarOpciones(input.value);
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
                    seleccionarVacuna(coincidenciasActuales[indiceActivo]);
                } else if (e.key === 'Escape') {
                    cerrarLista();
                }
            });

            input.addEventListener('blur', function () {
                setTimeout(cerrarLista, 150);
            });

            if (btnLimpiar) {
                btnLimpiar.addEventListener('click', function () {
                    input.value = '';
                    actualizarBotonLimpiar();
                    input.focus();
                    renderizarOpciones('');
                });
            }

            const modal = contenedor.closest('.modal');
            if (modal) {
                modal.addEventListener('hidden.bs.modal', function () {
                    input.value = '';
                    actualizarBotonLimpiar();
                    cerrarLista();
                });
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-selector-vacuna]').forEach(inicializarSelectorVacuna);
        });
    })();
    </script>
<?php endif; ?>

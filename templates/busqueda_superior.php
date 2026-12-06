<?php
/**
 * Barra de búsqueda superior con sugerencias en vivo y limpieza automática al borrar.
 *
 * Variables esperadas:
 * - $busqueda_id (string)
 * - $busqueda_form_id (string)
 * - $busqueda_action (string)
 * - $busqueda_placeholder (string)
 * - $busqueda_valor (string)
 * - $busqueda_sugerencias (array): lista de ['texto' => string, 'subtitulo' => string (opcional), 'url' => string (opcional)]
 */
$busqueda_id = $busqueda_id ?? 'busquedaSuperior';
$busqueda_form_id = $busqueda_form_id ?? 'formBusquedaSuperior';
$busqueda_action = $busqueda_action ?? '#';
$busqueda_placeholder = $busqueda_placeholder ?? 'Buscar...';
$busqueda_valor = $busqueda_valor ?? '';
$busqueda_sugerencias = $busqueda_sugerencias ?? [];
?>
<form method="GET" action="<?php echo htmlspecialchars($busqueda_action); ?>" id="<?php echo htmlspecialchars($busqueda_form_id); ?>" class="position-relative" data-busqueda-superior>
    <div class="barra-busqueda">
        <span class="icono-busqueda"><i class="bi bi-search"></i></span>
        <input type="text"
               name="busqueda"
               id="<?php echo htmlspecialchars($busqueda_id); ?>"
               class="input-busqueda"
               placeholder="<?php echo htmlspecialchars($busqueda_placeholder); ?>"
               value="<?php echo htmlspecialchars($busqueda_valor); ?>"
               autocomplete="off">
        <button type="button"
                class="btn-limpiar-busqueda <?php echo $busqueda_valor !== '' ? '' : 'd-none'; ?>"
                title="Limpiar búsqueda"
                aria-label="Limpiar búsqueda">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="selector-paciente-lista selector-busqueda-lista d-none" role="listbox"></div>
    <script type="application/json" class="busqueda-superior-datos"><?php echo json_encode($busqueda_sugerencias, JSON_UNESCAPED_UNICODE); ?></script>
</form>

<?php if (!defined('BUSQUEDA_SUPERIOR_JS_CARGADO')): ?>
    <?php define('BUSQUEDA_SUPERIOR_JS_CARGADO', true); ?>
    <script>
    (function () {
        function normalizar(texto) {
            return String(texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        function inicializarBusquedaSuperior(form) {
            if (form.dataset.inicializado === '1') return;
            form.dataset.inicializado = '1';

            const input = form.querySelector('.input-busqueda');
            const btnLimpiar = form.querySelector('.btn-limpiar-busqueda');
            const lista = form.querySelector('.selector-busqueda-lista');
            const datosEl = form.querySelector('.busqueda-superior-datos');

            let sugerencias = [];
            try {
                sugerencias = JSON.parse(datosEl ? datosEl.textContent : '[]') || [];
            } catch (e) {
                sugerencias = [];
            }

            let indiceActivo = -1;
            let coincidencias = [];

            function actualizarLimpiar() {
                if (btnLimpiar) {
                    btnLimpiar.classList.toggle('d-none', input.value.trim() === '');
                }
            }

            function cerrar() {
                lista.classList.add('d-none');
                indiceActivo = -1;
            }

            function seleccionar(item) {
                if (item.url) {
                    window.location.href = item.url;
                    return;
                }
                input.value = item.texto;
                cerrar();
                actualizarLimpiar();
                input.dispatchEvent(new Event('input', { bubbles: true }));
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
                if (filtro === '') {
                    cerrar();
                    return;
                }

                coincidencias = sugerencias.filter(function (s) {
                    const txt = normalizar(s.texto);
                    const sub = normalizar(s.subtitulo || '');
                    return txt.includes(filtro) || (sub !== '' && sub.includes(filtro));
                }).slice(0, 12);

                lista.innerHTML = '';
                indiceActivo = -1;

                if (!coincidencias.length) {
                    const vacio = document.createElement('div');
                    vacio.className = 'selector-paciente-vacio';
                    vacio.textContent = 'Sin coincidencias.';
                    lista.appendChild(vacio);
                } else {
                    coincidencias.forEach(function (item, idx) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'selector-paciente-opcion';

                        const titulo = document.createElement('div');
                        titulo.textContent = item.texto;
                        btn.appendChild(titulo);

                        if (item.subtitulo) {
                            const sub = document.createElement('small');
                            sub.className = 'text-muted d-block';
                            sub.style.fontSize = '0.74rem';
                            sub.textContent = item.subtitulo;
                            btn.appendChild(sub);
                        }

                        btn.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            seleccionar(item);
                        });
                        btn.addEventListener('mouseenter', function () {
                            resaltar(idx);
                        });
                        lista.appendChild(btn);
                    });
                }

                lista.classList.remove('d-none');
            }

            input.addEventListener('input', function () {
                actualizarLimpiar();
                renderizar(input.value);
            });

            input.addEventListener('focus', function () {
                if (input.value.trim() !== '') {
                    renderizar(input.value);
                }
            });

            input.addEventListener('keydown', function (e) {
                if (lista.classList.contains('d-none')) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    resaltar(indiceActivo + 1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    resaltar(indiceActivo - 1);
                } else if (e.key === 'Enter' && indiceActivo >= 0 && coincidencias[indiceActivo]) {
                    e.preventDefault();
                    seleccionar(coincidencias[indiceActivo]);
                } else if (e.key === 'Escape') {
                    cerrar();
                }
            });

            input.addEventListener('blur', function () {
                setTimeout(cerrar, 150);
            });

            if (btnLimpiar) {
                btnLimpiar.addEventListener('click', function () {
                    input.value = '';
                    actualizarLimpiar();
                    cerrar();
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.focus();
                });
            }

            actualizarLimpiar();
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-busqueda-superior]').forEach(inicializarBusquedaSuperior);
        });
    })();
    </script>
<?php endif; ?>

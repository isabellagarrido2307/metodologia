<style>
    .paginacion-mediportal-wrap {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding-top: 1rem;
        margin-top: 0.75rem;
        border-top: 1px solid #eaf4fe;
    }
    .paginacion-mediportal-info {
        font-size: 0.82rem;
        color: #64748b;
        font-weight: 500;
    }
    .paginacion-mediportal {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .paginacion-mediportal-btn {
        min-width: 34px;
        height: 34px;
        padding: 0 0.6rem;
        border-radius: 10px;
        border: 1px solid #eaf4fe;
        background-color: #f9fcfe;
        color: #1e293b;
        font-size: 0.84rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .paginacion-mediportal-btn:hover:not(:disabled):not(.activo) {
        background-color: #eaf4fe;
        border-color: #9bc7f8;
        color: #1e293b;
    }
    .paginacion-mediportal-btn.activo {
        background-color: #4a80bc;
        border-color: #4a80bc;
        color: #ffffff;
    }
    .paginacion-mediportal-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
</style>
<script>
window.crearPaginadorTabla = function (config) {
    const tbody = document.querySelector(config.tbodySelector);
    const contenedor = document.getElementById(config.containerId);
    const emptyRow = config.emptyRowSelector ? document.querySelector(config.emptyRowSelector) : null;
    const perPage = config.perPage || 5;
    let paginaActual = 1;

    if (!tbody || !contenedor) {
        return { actualizar: function () {} };
    }

    function obtenerPaginasVisibles(actual, total) {
        if (total <= 7) {
            return Array.from({ length: total }, function (_, i) { return i + 1; });
        }
        const paginas = [1];
        if (actual > 3) paginas.push('...');
        const inicio = Math.max(2, actual - 1);
        const fin = Math.min(total - 1, actual + 1);
        for (let i = inicio; i <= fin; i++) paginas.push(i);
        if (actual < total - 2) paginas.push('...');
        paginas.push(total);
        return paginas;
    }

    function renderizarControles(totalRegistros, totalPaginas) {
        if (totalRegistros <= perPage) {
            contenedor.innerHTML = '';
            contenedor.classList.add('d-none');
            return;
        }

        const inicioIdx = (paginaActual - 1) * perPage + 1;
        const finIdx = Math.min(paginaActual * perPage, totalRegistros);

        contenedor.classList.remove('d-none');
        contenedor.innerHTML = '';

        const wrap = document.createElement('div');
        wrap.className = 'paginacion-mediportal-wrap';

        const info = document.createElement('span');
        info.className = 'paginacion-mediportal-info';
        info.textContent = 'Mostrando ' + inicioIdx + '-' + finIdx + ' de ' + totalRegistros + ' registros';
        wrap.appendChild(info);

        const nav = document.createElement('nav');
        nav.setAttribute('aria-label', 'Paginación de tabla');
        const ul = document.createElement('ul');
        ul.className = 'paginacion-mediportal';

        function crearBoton(contenido, paginaDestino, deshabilitado, activo, label) {
            const li = document.createElement('li');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'paginacion-mediportal-btn' + (activo ? ' activo' : '');
            btn.innerHTML = contenido;
            btn.disabled = !!deshabilitado;
            if (label) btn.setAttribute('aria-label', label);
            if (!deshabilitado && !activo && typeof paginaDestino === 'number') {
                btn.addEventListener('click', function () {
                    paginaActual = paginaDestino;
                    actualizar(false);
                });
            }
            li.appendChild(btn);
            return li;
        }

        ul.appendChild(crearBoton('<i class="bi bi-chevron-left"></i>', paginaActual - 1, paginaActual <= 1, false, 'Página anterior'));

        obtenerPaginasVisibles(paginaActual, totalPaginas).forEach(function (item) {
            if (item === '...') {
                const li = document.createElement('li');
                const span = document.createElement('span');
                span.className = 'px-1 text-muted small';
                span.textContent = '...';
                li.appendChild(span);
                ul.appendChild(li);
            } else {
                ul.appendChild(crearBoton(String(item), item, false, item === paginaActual, 'Página ' + item));
            }
        });

        ul.appendChild(crearBoton('<i class="bi bi-chevron-right"></i>', paginaActual + 1, paginaActual >= totalPaginas, false, 'Página siguiente'));

        nav.appendChild(ul);
        wrap.appendChild(nav);
        contenedor.appendChild(wrap);
    }

    function actualizar(resetear) {
        const todas = Array.from(tbody.querySelectorAll(config.rowSelector));
        const filtradas = todas.filter(function (fila) {
            return fila.dataset.filtroOculto !== '1';
        });

        const totalRegistros = filtradas.length;
        const totalPaginas = Math.max(1, Math.ceil(totalRegistros / perPage));

        if (resetear) {
            paginaActual = 1;
        }
        if (paginaActual > totalPaginas) {
            paginaActual = totalPaginas;
        }

        const inicio = (paginaActual - 1) * perPage;
        const fin = inicio + perPage;

        todas.forEach(function (fila) {
            fila.style.display = 'none';
        });

        filtradas.slice(inicio, fin).forEach(function (fila) {
            fila.style.display = 'table-row';
        });

        if (emptyRow) {
            emptyRow.classList.toggle('d-none', totalRegistros > 0);
        }

        renderizarControles(totalRegistros, totalPaginas);
    }

    actualizar(true);

    return {
        actualizar: actualizar
    };
};
</script>

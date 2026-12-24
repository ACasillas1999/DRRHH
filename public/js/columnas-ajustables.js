/**
 * Columnas ajustables (12-23)
 * Permite arrastrar el borde derecho de cada encabezado (<th>) para hacer una columna más ancha o más angosta,
 * como en Excel. El ancho se guarda en el navegador (localStorage) por página y por tabla.
 * Doble clic en el borde = restablecer los anchos originales de esa tabla.
 *
 * Se activa en: table.premium-table y en cualquier table[data-cols-ajustables].
 * Columnas fijas (th.sticky-col, como # EMP y Nombre en la matriz de incidencias): su `left` se recalcula
 * con los anchos reales para que no se encimen al ajustar.
 * Para tablas que se dibujan después de cargar la página: window.initColumnasAjustables(elementoContenedor).
 */
(function () {
    'use strict';

    const SELECTOR = 'table.premium-table, table[data-cols-ajustables]';
    const MIN_ANCHO = 50; // px mínimos por columna

    // Estilos del "agarre" (se inyectan una sola vez)
    const css = `
        .col-resizer { position: absolute; top: 0; right: -4px; width: 8px; height: 100%; cursor: col-resize; z-index: 5; user-select: none; }
        .col-resizer::after { content: ''; position: absolute; top: 20%; bottom: 20%; left: 3px; width: 2px; border-radius: 2px; background: transparent; transition: background .15s; }
        .col-resizer:hover::after, .col-resizer.activo::after { background: var(--primary, #2563eb); }
        table.cols-ajustadas { table-layout: fixed; }
        table.cols-ajustadas th { box-sizing: border-box; } /* el ancho incluye el padding: lo que arrastras es lo que crece */
        table.cols-ajustadas th, table.cols-ajustadas td { overflow: hidden; text-overflow: ellipsis; overflow-wrap: anywhere; min-width: 0 !important; }
        body.col-redimensionando, body.col-redimensionando * { cursor: col-resize !important; user-select: none !important; }
    `;
    const style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    function encabezados(table) {
        const fila = table.tHead ? table.tHead.rows[0] : null;
        return fila ? Array.from(fila.cells) : [];
    }

    // Clave de guardado: página + id de la tabla (o su posición si no tiene id)
    function claveDe(table) {
        const todas = Array.from(document.querySelectorAll(SELECTOR));
        return 'colsAjustables:' + location.pathname + ':' + (table.id || ('t' + todas.indexOf(table)));
    }

    // Fija el ancho actual de todas las columnas para que al mover una no se reacomoden las demás
    function congelar(table, ths) {
        if (table.classList.contains('cols-ajustadas')) return;
        const anchos = ths.map(th => th.getBoundingClientRect().width);
        ths.forEach((th, i) => { th.style.width = anchos[i] + 'px'; });
        table.style.width = anchos.reduce((a, b) => a + b, 0) + 'px';
        table.style.minWidth = '0';
        table.classList.add('cols-ajustadas');
        ajustarFijas(table, ths);
    }

    // Columnas fijas: cada una empieza donde terminan las fijas anteriores (una regla CSS por tabla, sirve para todas las filas)
    function ajustarFijas(table, ths) {
        const fijas = ths.map((th, i) => ({ th, i })).filter(x => x.th.classList.contains('sticky-col'));
        if (fijas.length < 2) return;
        if (!table.id) table.id = 'tablaAjustable' + Math.random().toString(36).slice(2, 8);
        let reglas = '', left = 0;
        fijas.forEach(({ th, i }) => {
            const n = i + 1;
            reglas += `#${table.id} > thead > tr > th:nth-child(${n}), #${table.id} > tbody > tr > td:nth-child(${n}) { left: ${left}px !important; }\n`;
            left += th.getBoundingClientRect().width;
        });
        let st = document.getElementById(table.id + '-fijas');
        if (!st) { st = document.createElement('style'); st.id = table.id + '-fijas'; document.head.appendChild(st); }
        st.textContent = reglas;
    }

    function quitarFijas(table) {
        const st = table.id ? document.getElementById(table.id + '-fijas') : null;
        if (st) st.remove();
    }

    function guardar(table, ths) {
        try {
            localStorage.setItem(claveDe(table), JSON.stringify(ths.map(th => Math.round(parseFloat(th.style.width) || 0))));
        } catch (e) { /* sin localStorage: solo dura mientras está abierta la página */ }
    }

    function restablecer(table, ths) {
        ths.forEach(th => { th.style.width = ''; });
        table.style.width = '';
        table.style.minWidth = '';
        table.classList.remove('cols-ajustadas');
        quitarFijas(table);
        try { localStorage.removeItem(claveDe(table)); } catch (e) { }
    }

    function aplicarGuardado(table, ths) {
        let guardados = null;
        try { guardados = JSON.parse(localStorage.getItem(claveDe(table)) || 'null'); } catch (e) { }
        // Solo si la tabla sigue teniendo las mismas columnas
        if (!Array.isArray(guardados) || guardados.length !== ths.length || guardados.some(w => !(w > 0))) return;
        ths.forEach((th, i) => { th.style.width = guardados[i] + 'px'; });
        table.style.width = guardados.reduce((a, b) => a + b, 0) + 'px';
        table.style.minWidth = '0';
        table.classList.add('cols-ajustadas');
        ajustarFijas(table, ths);
    }

    function prepararTabla(table) {
        if (table.dataset.colsListo === '1') return;
        const ths = encabezados(table);
        if (ths.length < 2) return;
        table.dataset.colsListo = '1';

        ths.forEach((th, i) => {
            if (i === ths.length - 1) return; // la última columna no lleva agarre
            if (getComputedStyle(th).position === 'static') th.style.position = 'relative';
            const agarre = document.createElement('span');
            agarre.className = 'col-resizer';
            agarre.title = 'Arrastra para ajustar el ancho · doble clic para restablecer';

            // Que el clic en el agarre no dispare el ordenamiento de la columna
            agarre.addEventListener('click', e => e.stopPropagation());
            agarre.addEventListener('dblclick', e => { e.stopPropagation(); restablecer(table, ths); });

            agarre.addEventListener('pointerdown', e => {
                if (e.button !== 0) return;
                e.preventDefault();
                e.stopPropagation();
                congelar(table, ths);
                const inicioX = e.clientX;
                const anchoInicial = parseFloat(th.style.width);
                const tablaInicial = parseFloat(table.style.width);
                agarre.classList.add('activo');
                document.body.classList.add('col-redimensionando');

                const mover = ev => {
                    const nuevo = Math.max(MIN_ANCHO, anchoInicial + (ev.clientX - inicioX));
                    th.style.width = nuevo + 'px';
                    table.style.width = (tablaInicial + nuevo - anchoInicial) + 'px';
                    if (th.classList.contains('sticky-col')) ajustarFijas(table, ths);
                };
                const soltar = () => {
                    document.removeEventListener('pointermove', mover);
                    document.removeEventListener('pointerup', soltar);
                    agarre.classList.remove('activo');
                    document.body.classList.remove('col-redimensionando');
                    guardar(table, ths);
                };
                document.addEventListener('pointermove', mover);
                document.addEventListener('pointerup', soltar);
            });

            th.appendChild(agarre);
        });

        aplicarGuardado(table, ths);
    }

    window.initColumnasAjustables = function (raiz) {
        (raiz || document).querySelectorAll(SELECTOR).forEach(prepararTabla);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => window.initColumnasAjustables());
    } else {
        window.initColumnasAjustables();
    }
})();

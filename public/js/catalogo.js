/**
 * Catálogo con filtrado en vivo: consume la API propia (GET /api/eventos.php)
 * con fetch() y dibuja las tarjetas sin recargar la página.
 *
 * Si JavaScript está desactivado, el formulario sigue funcionando de forma
 * normal (recarga la página con los filtros). Esto se llama "mejora progresiva".
 */
document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.getElementById('filtros');
    const resultados = document.getElementById('resultados');
    const contador   = document.getElementById('resultado');
    if (!formulario || !resultados) return;

    const rutaApi = formulario.dataset.api;
    const rutaDetalle = rutaApi.replace('api/eventos.php', 'evento.php');
    let espera;               // temporizador para no consultar en cada tecla
    let peticionActual;       // permite cancelar una búsqueda vieja si llega una nueva

    // Filtrar al escribir (con una pausa de 300 ms) y al cambiar cualquier filtro
    formulario.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(buscar, 300);
    });
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();            // ya no hace falta recargar la página
        buscar();
    });

    async function buscar() {
        // Los mismos parámetros que el formulario: ?q=...&categoria=...&tipo=...&desde=...
        const parametros = new URLSearchParams(new FormData(formulario));
        for (const [clave, valor] of [...parametros]) {
            if (valor === '') parametros.delete(clave);
        }

        peticionActual?.abort();
        peticionActual = new AbortController();
        resultados.setAttribute('aria-busy', 'true');

        try {
            const respuesta = await fetch(`${rutaApi}?${parametros}`, {
                headers: { Accept: 'application/json' },
                signal: peticionActual.signal,
            });
            const cuerpo = await respuesta.json();

            if (!respuesta.ok) {
                // La API siempre responde los errores como {"error": {"codigo", "mensaje"}}
                throw new Error(cuerpo.error?.mensaje ?? `Error ${respuesta.status}`);
            }

            dibujar(cuerpo.datos);
            contador.textContent = `${cuerpo.total} ${cuerpo.total === 1 ? 'evento encontrado' : 'eventos encontrados'}`;

            // La URL refleja los filtros: se puede recargar o compartir la búsqueda
            const consulta = parametros.toString();
            history.replaceState(null, '', consulta ? `?${consulta}` : location.pathname);
        } catch (error) {
            if (error.name === 'AbortError') return;      // la reemplazó una búsqueda más nueva
            resultados.replaceChildren(crear('div', 'alerta alerta--error',
                `No se pudieron cargar los eventos: ${error.message}`));
        } finally {
            resultados.removeAttribute('aria-busy');
        }
    }

    /* ---------- Construcción de las tarjetas ---------- */

    function dibujar(eventos) {
        if (eventos.length === 0) {
            const vacio = crear('section', 'tarjeta vacio');
            vacio.append(
                crear('p', '', 'No hay eventos que coincidan con tu búsqueda.'),
                crear('p', '', 'Prueba con otras palabras o quita algunos filtros.'),
            );
            resultados.replaceChildren(vacio);
            return;
        }
        const rejilla = crear('div', 'rejilla-eventos');
        rejilla.append(...eventos.map(tarjeta));
        resultados.replaceChildren(rejilla);
    }

    function tarjeta(ev) {
        const enlace = `${rutaDetalle}?id=${ev.id}`;
        const articulo = crear('article', 'evento-tarjeta');

        const portada = crear('a', `portada portada--cat-${((ev.categoria.id - 1) % 5) + 1}`);
        portada.href = enlace;
        portada.tabIndex = -1;
        portada.setAttribute('aria-hidden', 'true');
        if (ev.imagen) portada.style.backgroundImage = `url("${ev.imagen}")`;
        portada.append(crear('span', 'insignia insignia--clara', TIPOS[ev.tipo] ?? ev.tipo));

        const cuerpo = crear('div', 'evento-tarjeta__cuerpo');
        const titulo = crear('h3', 'evento-tarjeta__titulo');
        const enlaceTitulo = crear('a', '', ev.titulo);
        enlaceTitulo.href = enlace;
        titulo.append(enlaceTitulo);
        cuerpo.append(
            crear('p', 'evento-tarjeta__categoria', ev.categoria.nombre),
            titulo,
            crear('p', 'dato', `📅 ${fechaCorta(ev.fecha_inicio)} · ${hora(ev.fecha_inicio)}`),
            crear('p', 'dato', `📍 ${ev.lugar}`),
        );

        const pie = crear('div', 'evento-tarjeta__pie');
        pie.append(insigniaEstado(ev));
        const verDetalle = crear('a', '', 'Ver detalle →');
        verDetalle.href = enlace;
        pie.append(verDetalle);

        articulo.append(portada, cuerpo, pie);
        return articulo;
    }

    function insigniaEstado(ev) {
        if (ev.estado_inscripcion === 'abierto') return crear('span', 'insignia insignia--exito', `${ev.cupos_disponibles} cupos`);
        if (ev.estado_inscripcion === 'lleno')   return crear('span', 'insignia insignia--error', 'Lleno');
        return crear('span', 'insignia insignia--gris', 'Inscripción cerrada');
    }

    /**
     * Crea un elemento con su clase y su texto.
     * Se usa textContent (nunca innerHTML) para que ningún dato pueda inyectar HTML: protección contra XSS.
     */
    function crear(etiqueta, clase = '', texto = '') {
        const elemento = document.createElement(etiqueta);
        if (clase) elemento.className = clase;
        if (texto) elemento.textContent = texto;
        return elemento;
    }

    const TIPOS = { taller: 'Taller', clase: 'Clase', charla: 'Charla', evento: 'Evento' };

    // Fechas en el mismo formato que las genera PHP: "13 dic" y "2:00 p. m."
    const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    const fechaCorta = (iso) => { const f = new Date(iso); return `${f.getDate()} ${MESES[f.getMonth()]}`; };
    const hora = (iso) => {
        const f = new Date(iso);
        const h = f.getHours() % 12 || 12;
        return `${h}:${String(f.getMinutes()).padStart(2, '0')} ${f.getHours() < 12 ? 'a. m.' : 'p. m.'}`;
    };
});

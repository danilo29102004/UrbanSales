/**
 * Funciones comunes de la tienda. Antes cada página tenía su copia.
 * Va como script normal (no como módulo) para estar disponible en los <script> de las plantillas.
 */
window.Tienda = (() => {
    /**
     * Convierte un texto en HTML inofensivo. Obligatorio con cualquier dato que venga de un usuario
     * y se meta en innerHTML: si no, un vendedor podría poner <img onerror=…> en el nombre de una
     * zapatilla y ejecutar código en el navegador de los compradores (XSS).
     */
    const CAMBIOS = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
    const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => CAMBIOS[c]);

    const euros = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' });
    const precio = (importe) => euros.format(Number(importe));
    const talla = (valor) => String(Number(valor)).replace('.', ',');

    const FOTO = (id) => `https://images.unsplash.com/${id}?w=700&h=700&fit=crop`;
    const FOTOS_DE_MARCA = {
        nike: FOTO('photo-1460353581641-694ee11ff7f5'),
        adidas: FOTO('photo-1556821552-5d6deb0c1819'),
        puma: FOTO('photo-1460353581641-694ee11ff7f5'),
        vans: FOTO('photo-1576209262819-45e6c88955ba'),
        converse: FOTO('photo-1576209262819-45e6c88955ba'),
    };

    /** Foto de la zapatilla, o una de ejemplo de la marca si el vendedor no subió ninguna. */
    function imagen(zapatilla) {
        if (zapatilla.imagen) return zapatilla.imagen;
        const marca = String(zapatilla.marca ?? '').toLowerCase();
        const clave = Object.keys(FOTOS_DE_MARCA).find((m) => marca.includes(m));
        return clave ? FOTOS_DE_MARCA[clave] : FOTO('photo-1542291026-7eec264c27ff');
    }

    /**
     * Llama a nuestra API. Añade el token CSRF y, si algo va mal, lanza un Error con el mensaje para el usuario.
     * «datos» puede ser un objeto (se envía como JSON) o un FormData (con archivos).
     */
    async function api(url, { metodo = 'GET', datos } = {}) {
        const cabeceras = { Accept: 'application/json' };
        if (metodo !== 'GET') {
            cabeceras['X-CSRF-Token'] = document.querySelector('meta[name="csrf-token"]').content;
        }
        let cuerpo = datos;
        if (datos && !(datos instanceof FormData)) {
            cabeceras['Content-Type'] = 'application/json';
            cuerpo = JSON.stringify(datos);
        }

        let respuesta;
        try {
            respuesta = await fetch(url, { method: metodo, headers: cabeceras, body: cuerpo });
        } catch {
            throw new Error('No hay conexión. Inténtalo otra vez.');
        }
        const json = await respuesta.json().catch(() => ({}));
        if (!respuesta.ok) {
            const error = new Error(json.error || 'Algo ha fallado. Inténtalo otra vez.');
            error.estado = respuesta.status;
            error.campos = json.campos || {};
            throw error;
        }
        return json;
    }

    /** Mensaje breve abajo a la derecha, en vez de alert(). */
    let temporizador;
    function aviso(mensaje, esError = false) {
        const caja = document.getElementById('aviso');
        caja.textContent = mensaje;
        caja.className = esError ? 'aviso visible error' : 'aviso visible';
        clearTimeout(temporizador);
        temporizador = setTimeout(() => { caja.className = 'aviso'; }, 5000);
    }

    function contador(unidades) {
        document.getElementById('cartCount').textContent = unidades;
    }

    async function agregar(id) {
        try {
            const carrito = await api('/api/carrito/agregar', { metodo: 'POST', datos: { zapatilla_id: id, cantidad: 1 } });
            contador(carrito.cantidad_items);
            aviso('Añadida al carrito.');
            return true;
        } catch (error) {
            if (error.estado === 401) {
                window.location.href = '/auth/login';
                return false;
            }
            aviso(error.message, true);
            return false;
        }
    }

    function tarjeta(z) {
        return `
            <article class="product-card">
                <a href="/zapatillas/${Number(z.id)}" class="product-link">
                    <div class="product-image"><img src="${esc(imagen(z))}" alt="" loading="lazy"></div>
                    <div class="product-info">
                        <div class="product-category">${esc(z.marca)}</div>
                        <h3 class="product-name">${esc(z.modelo)}</h3>
                        <div class="product-size">Talla ${esc(talla(z.talla))} US</div>
                        <div class="product-price">${esc(precio(z.precio))}</div>
                    </div>
                </a>
                ${z.stock > 0
                    ? `<button type="button" class="product-buy" data-agregar="${Number(z.id)}" aria-label="Añadir al carrito: ${esc(z.modelo)}">Añadir</button>`
                    : '<span class="product-soldout">Agotada</span>'}
            </article>`;
    }

    // Un solo «escuchador» para todos los botones de añadir, también los que se pintan más tarde.
    document.addEventListener('click', (e) => {
        const boton = e.target.closest('[data-agregar]');
        if (!boton || boton.disabled) return;
        boton.disabled = true;
        agregar(Number(boton.dataset.agregar)).finally(() => { boton.disabled = false; });
    });

    return { esc, precio, talla, imagen, api, aviso, contador, agregar, tarjeta };
})();

/**
 * Zapatilla que se gira arrastrando. Son 24 fotos (una cada 15 grados) que se pintan en un <canvas>.
 * Sin JavaScript queda la primera foto. Con el teclado: flechas izquierda y derecha.
 */
window.Giro = (() => {
    const FOTOS = 24;
    const quieto = window.matchMedia('(prefers-reduced-motion: reduce)');
    const guardadas = new Map();

    const ruta = (modelo, i) => `/img/giro/${modelo}/${String(i).padStart(2, '0')}.webp`;

    /** Descarga las 24 fotos de un modelo una sola vez, de grueso a fino. */
    function cargar(modelo) {
        if (guardadas.has(modelo)) return guardadas.get(modelo);
        const fotos = Array.from({ length: FOTOS }, () => new Image());
        const orden = [0, 12, 6, 18, 3, 9, 15, 21, ...fotos.keys()].filter((n, i, todas) => todas.indexOf(n) === i);
        const listas = Promise.all(orden.map((n) => {
            fotos[n].src = ruta(modelo, n);
            return fotos[n].decode().then(() => { fotos[n].lista = true; }, () => {});
        }));
        const juego = { fotos, listas };
        guardadas.set(modelo, juego);
        return juego;
    }

    function montar(caja, modelo) {
        const lienzo = caja.querySelector('canvas');
        const pincel = lienzo.getContext('2d');
        let juego = null;
        let actual = modelo;
        let grados = 0;       // posición, en fotos (0 a 24, con decimales)
        let animacion = 0;

        const pintar = () => {
            const n = ((Math.round(grados) % FOTOS) + FOTOS) % FOTOS;
            const foto = juego.fotos[n];
            caja.setAttribute('aria-valuenow', String(n * 15));
            if (!foto.lista) return;
            if (lienzo.width !== foto.naturalWidth) { lienzo.width = foto.naturalWidth; lienzo.height = foto.naturalHeight; }
            pincel.clearRect(0, 0, lienzo.width, lienzo.height);
            pincel.drawImage(foto, 0, 0);
            caja.classList.add('listo');
        };

        const parar = () => { cancelAnimationFrame(animacion); animacion = 0; };

        /** Lleva la zapatilla de su posición a otra, frenando al llegar. */
        const ir = (destino, ms) => {
            parar();
            if (quieto.matches) { grados = destino; pintar(); return; }
            const desde = grados;
            const inicio = performance.now();
            const paso = (ahora) => {
                const t = Math.min(1, (ahora - inicio) / ms);
                grados = desde + (destino - desde) * (1 - (1 - t) ** 3);
                pintar();
                if (t < 1) animacion = requestAnimationFrame(paso);
            };
            animacion = requestAnimationFrame(paso);
        };

        const poner = (nuevo, vuelta = true) => {
            parar();
            actual = nuevo;
            juego = cargar(nuevo);
            const suyo = juego;
            const primera = caja.querySelector('img');
            if (primera && !primera.src.includes(`/${nuevo}/`)) { caja.classList.remove('listo'); primera.src = ruta(nuevo, 0); }
            grados = 0;
            suyo.fotos[0].decode().then(() => { suyo.fotos[0].lista = true; if (juego === suyo && !animacion) pintar(); }, () => {});
            suyo.listas.then(() => {
                if (juego !== suyo || !vuelta || quieto.matches || arrastrando) return;
                grados = -FOTOS; // una vuelta entera al cargar, para que se vea que gira
                ir(0, 1700);
            });
        };

        let arrastrando = false;
        let x0 = 0;
        let g0 = 0;
        let ultima = { x: 0, t: 0 };
        let velocidad = 0;
        caja.addEventListener('pointerdown', (e) => {
            if (e.button > 0) return;
            parar();
            arrastrando = true;
            x0 = e.clientX;
            g0 = grados;
            velocidad = 0;
            ultima = { x: e.clientX, t: e.timeStamp };
            caja.setPointerCapture(e.pointerId);
        });
        caja.addEventListener('pointermove', (e) => {
            if (!arrastrando) return;
            // Cruzar la caja de lado a lado da una vuelta entera.
            grados = g0 + ((e.clientX - x0) / caja.clientWidth) * FOTOS;
            if (e.timeStamp > ultima.t) velocidad = (e.clientX - ultima.x) / (e.timeStamp - ultima.t);
            ultima = { x: e.clientX, t: e.timeStamp };
            pintar();
        });
        const soltar = () => {
            if (!arrastrando) return;
            arrastrando = false;
            const impulso = Math.max(-8, Math.min(8, velocidad * 4));
            if (Math.abs(impulso) > .5) ir(Math.round(grados + impulso), 700);
        };
        caja.addEventListener('pointerup', soltar);
        caja.addEventListener('pointercancel', soltar);
        caja.addEventListener('keydown', (e) => {
            const cambio = { ArrowLeft: -1, ArrowRight: 1 }[e.key];
            if (!cambio) return;
            e.preventDefault();
            parar();
            grados = Math.round(grados) + cambio;
            pintar();
        });

        poner(actual);
        return { poner };
    }

    return { montar };
})();

/* =====================================================================
   Fuerzalia - Funcionar sin cobertura.

   En el gimnasio la red va y viene. Esto hace que apuntar una serie no
   se pierda nunca: si el envío falla por falta de conexión, la petición
   se guarda en IndexedDB y se reenvía sola en cuanto vuelva la red.

   Cómo encaja sin tocar workout.js: se sustituye window.Fuerzalia.apiFetch
   por una versión que envuelve a la original. Los módulos de página lo
   piden al vuelo en cada llamada, así que reciben ya la versión con cola
   sin enterarse de nada.

   Para que no se les rompa nada, cuando una petición se encola hay que
   devolverles una respuesta con la forma que esperan. workout.js usa
   solo response.sets, así que se le devuelve la MISMA tabla de series que
   ya tiene delante más la nueva, marcada como pendiente.

   Este archivo se carga en todas las páginas (también en /offline, donde
   solo pinta el estado y el botón de reintentar).
   ===================================================================== */

(function () {
    'use strict';

    const BD_NOMBRE = 'fuerzalia-offline';
    const BD_VERSION = 1;
    const BD_ALMACEN = 'cola';

    /** Etiqueta de Background Sync; tiene que coincidir con la de sw.js. */
    const SYNC_TAG = 'fuerzalia-cola';

    const baseUrl = (window.Fuerzalia && window.Fuerzalia.baseUrl) || '';

    /* =================================================================
       IndexedDB: la cola
       ================================================================= */

    let bd = null;

    /*
     * En el iPhone, al volver la app de segundo plano (pantalla bloqueada
     * entre series), la conexión a IndexedDB puede quedarse muerta: la
     * transacción no termina nunca, ni bien ni mal. Sin límite de tiempo,
     * la serie se quedaba «pillada»: ni se enviaba ni salía «sin enviar».
     * Por eso cada operación tiene 3 s; si no responde, se abre una
     * conexión nueva y se prueba otra vez, y si tampoco, la serie se
     * guarda en localStorage (RESPALDO), que no falla de esa manera.
     */
    const LIMITE_BD_MS = 3000;
    const RESPALDO = 'fuerzalia-cola-respaldo';

    function conLimite(promesa, ms) {
        return new Promise(function (resolve, reject) {
            const reloj = window.setTimeout(function () {
                reject(new Error('La base de datos local no responde.'));
            }, ms);

            promesa.then(function (valor) {
                window.clearTimeout(reloj);
                resolve(valor);
            }, function (error) {
                window.clearTimeout(reloj);
                reject(error);
            });
        });
    }

    /** Se descarta la conexión: la siguiente operación abre otra. */
    function olvidarBd() {
        const vieja = bd;
        bd = null;
        if (vieja) {
            try { vieja.close(); } catch (e) { /* ya estaba cerrada */ }
        }
    }

    function abrirBd() {
        if (bd) {
            return Promise.resolve(bd);
        }

        return conLimite(new Promise(function (resolve, reject) {
            if (!('indexedDB' in window)) {
                reject(new Error('Este navegador no tiene IndexedDB.'));
                return;
            }

            const peticion = window.indexedDB.open(BD_NOMBRE, BD_VERSION);

            peticion.onupgradeneeded = function () {
                if (!peticion.result.objectStoreNames.contains(BD_ALMACEN)) {
                    peticion.result.createObjectStore(BD_ALMACEN, { keyPath: 'id' });
                }
            };
            peticion.onsuccess = function () {
                bd = peticion.result;
                // El sistema puede cerrarla por su cuenta (Safari lo hace).
                bd.onclose = function () { bd = null; };
                bd.onversionchange = olvidarBd;
                resolve(bd);
            };
            peticion.onerror = function () {
                reject(peticion.error || new Error('No se pudo abrir la base de datos local.'));
            };
        }), LIMITE_BD_MS);
    }

    function unaVez(modo, operacion) {
        return abrirBd().then(function (db) {
            return conLimite(new Promise(function (resolve, reject) {
                const tx = db.transaction(BD_ALMACEN, modo);
                const peticion = operacion(tx.objectStore(BD_ALMACEN));

                tx.oncomplete = function () { resolve(peticion ? peticion.result : undefined); };
                tx.onerror = function () { reject(tx.error); };
                tx.onabort = function () { reject(tx.error); };
            }), LIMITE_BD_MS);
        });
    }

    /** Ejecuta una operación sobre el almacén; si falla, reintenta con conexión nueva. */
    function conAlmacen(modo, operacion) {
        return unaVez(modo, operacion).catch(function () {
            olvidarBd();
            return unaVez(modo, operacion);
        }).catch(function (error) {
            olvidarBd();
            throw error;
        });
    }

    function leerRespaldo() {
        try {
            const filas = JSON.parse(window.localStorage.getItem(RESPALDO) || '[]');
            return Array.isArray(filas) ? filas : [];
        } catch (e) {
            return [];
        }
    }

    function escribirRespaldo(filas) {
        if (filas.length === 0) {
            window.localStorage.removeItem(RESPALDO);
        } else {
            window.localStorage.setItem(RESPALDO, JSON.stringify(filas));
        }
    }

    function guardarEnCola(item) {
        return conAlmacen('readwrite', function (almacen) { return almacen.put(item); })
            .catch(function (error) {
                try {
                    const filas = leerRespaldo().filter(function (f) { return f.id !== item.id; });
                    filas.push(item);
                    escribirRespaldo(filas);
                } catch (e) {
                    throw error; // Ni IndexedDB ni localStorage: no hay cola posible.
                }
            });
    }

    function quitarDeCola(id) {
        try {
            const filas = leerRespaldo();
            if (filas.some(function (f) { return f.id === id; })) {
                escribirRespaldo(filas.filter(function (f) { return f.id !== id; }));
            }
        } catch (e) { /* sin localStorage no hay nada que quitar */ }

        return conAlmacen('readwrite', function (almacen) { return almacen.delete(id); })
            .catch(function () { /* la próxima vez que se envíe, el servidor la reconoce por su ref */ });
    }

    function leerCola() {
        const respaldo = leerRespaldo();

        return conAlmacen('readonly', function (almacen) { return almacen.getAll(); })
            .then(function (filas) { return filas || []; })
            .catch(function () { return []; })
            .then(function (filas) {
                const ids = {};
                filas.forEach(function (f) { ids[f.id] = true; });
                return filas.concat(respaldo.filter(function (f) { return !ids[f.id]; }));
            });
    }

    // Al volver de segundo plano, conexión nueva: la de antes puede estar muerta.
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            olvidarBd();
        }
    });

    /** Identificador local: sirve de clave y de marca en la interfaz. */
    function nuevoId() {
        return 'pend-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 8);
    }

    /* =================================================================
       Iconos (los mismos trazos que el helper icon() de PHP)
       ================================================================= */

    const TRAZOS = {
        'wifi-off': 'M3 3l18 18M9.7 6.1a15 15 0 0 1 11.8 3.4M2.5 9.5a15 15 0 0 1 3.4-2.4M6.9 14.4a10.5 10.5 0 0 1 2.2-1.2M15.5 13a10.5 10.5 0 0 1 3 0M9.5 17.3a6 6 0 0 1 4.6-.7M12 20h.01',
        'cloud-up': 'M7 18a4 4 0 0 1-.4-8A6 6 0 0 1 18 9.6 3.7 3.7 0 0 1 17.5 17M12 21v-8M9 15l3-3 3 3',
        'check': 'M5 12.5 10 17l9-10',
        'alert': 'M12 9v4M12 17h.01M10.3 4.3 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 4.3a2 2 0 0 0-3.4 0Z'
    };

    /** Crea un SVG de icono como nodo (nada de innerHTML con datos). */
    function icono(nombre) {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');

        svg.setAttribute('class', 'icon');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '24');
        svg.setAttribute('height', '24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.9');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');

        const path = document.createElementNS(ns, 'path');
        path.setAttribute('d', TRAZOS[nombre] || TRAZOS.alert);
        svg.appendChild(path);

        return svg;
    }

    /* =================================================================
       Estado y avisos en pantalla
       ================================================================= */

    let pendientes = 0;
    let rechazadas = 0;

    /** Barra fija con el aviso de «guardado sin conexión». */
    function barra() {
        let el = document.querySelector('.offline-bar');

        if (el) {
            return el;
        }

        el = document.createElement('div');
        el.className = 'offline-bar';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-live', 'polite');
        el.hidden = true;

        const marca = document.createElement('span');
        marca.className = 'offline-bar__icon';
        marca.appendChild(icono('cloud-up'));

        const texto = document.createElement('span');
        texto.className = 'offline-bar__text';

        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'offline-bar__action';
        boton.textContent = 'Enviar ahora';
        boton.addEventListener('click', function () {
            boton.disabled = true;
            vaciarCola(true).finally(function () { boton.disabled = false; });
        });

        el.appendChild(marca);
        el.appendChild(texto);
        el.appendChild(boton);
        document.body.appendChild(el);

        return el;
    }

    /**
     * Indicador de conexión de la barra superior.
     *
     * Se inyecta desde aquí para no tocar nav.php, que es de otro módulo.
     * Es discreto: solo aparece cuando hay algo que contar (sin red o con
     * cosas en cola).
     */
    function indicador() {
        let el = document.querySelector('.conn-indicator');

        if (el) {
            return el;
        }

        const acciones = document.querySelector('.topbar__actions');

        if (!acciones) {
            return null;
        }

        el = document.createElement('span');
        el.className = 'conn-indicator';
        el.hidden = true;

        const marca = document.createElement('span');
        marca.className = 'conn-indicator__icon';
        marca.appendChild(icono('wifi-off'));

        const contador = document.createElement('span');
        contador.className = 'conn-indicator__count';
        contador.hidden = true;

        el.appendChild(marca);
        el.appendChild(contador);

        // Delante del interruptor de tema, para que el orden de la barra
        // no cambie de sitio los botones que la gente ya conoce.
        acciones.insertBefore(el, acciones.firstChild);

        return el;
    }

    /** Repinta la barra y el indicador con el estado actual. */
    function pintarEstado() {
        const sinRed = !navigator.onLine;

        // --- Indicador de la barra superior --------------------------
        const ind = indicador();

        if (ind) {
            ind.hidden = !sinRed && pendientes === 0;
            ind.classList.toggle('conn-indicator--offline', sinRed);
            ind.classList.toggle('conn-indicator--pending', !sinRed && pendientes > 0);

            const contador = ind.querySelector('.conn-indicator__count');
            contador.hidden = pendientes === 0;
            contador.textContent = String(pendientes);

            ind.title = sinRed
                ? (pendientes > 0
                    ? 'Sin conexión · ' + pendientes + ' sin enviar'
                    : 'Sin conexión')
                : pendientes + ' sin enviar';
            ind.setAttribute('aria-label', ind.title);
        }

        // --- Barra de aviso ------------------------------------------
        if (!document.body) {
            return;
        }

        const b = barra();

        if (pendientes === 0) {
            b.hidden = true;
            b.classList.remove('offline-bar--error');
            return;
        }

        const cosas = pendientes === 1 ? '1 serie' : pendientes + ' series';

        b.hidden = false;
        b.classList.toggle('offline-bar--error', rechazadas > 0);
        b.querySelector('.offline-bar__text').textContent = rechazadas > 0
            ? (pendientes === 1 ? 'Falta 1 serie' : 'Faltan ' + cosas) + ' por enviar, están guardadas en este móvil. Inicia sesión otra vez y se enviarán.'
            : (sinRed
                ? 'Guardado sin conexión: se enviará al recuperar la red (' + cosas + ').'
                : 'Enviando ' + cosas + ' guardadas sin conexión…');

        b.querySelector('.offline-bar__action').hidden = sinRed && rechazadas === 0;

        // La página /offline tiene su propio hueco para el estado.
        const hueco = document.querySelector('[data-offline-status]');
        if (hueco) {
            hueco.hidden = false;
            hueco.querySelector('[data-offline-status-text]').textContent =
                'Tienes ' + cosas + ' esperando a que vuelva la conexión.';
        }
    }

    /** Aviso breve de que la cola se ha vaciado. */
    function avisar(mensaje, esError) {
        const b = barra();

        b.hidden = false;
        b.classList.toggle('offline-bar--error', !!esError);
        b.classList.add('offline-bar--done');
        b.querySelector('.offline-bar__text').textContent = mensaje;
        b.querySelector('.offline-bar__action').hidden = true;

        window.setTimeout(function () {
            b.classList.remove('offline-bar--done');
            pintarEstado();
        }, 5000);
    }

    /** Vuelve a contar la cola y repinta. */
    function refrescar() {
        return leerCola().then(function (filas) {
            pendientes = filas.length;
            rechazadas = filas.filter(function (f) { return f.rechazada; }).length;
            pintarEstado();
            marcarFilasPendientes();
            return filas;
        });
    }

    /* =================================================================
       Respuestas «pendientes» para quien llamó
       ================================================================= */

    /** "1.080,5 kg" -> 1080.5, igual que hace workout.js. */
    function aNumero(texto) {
        return parseFloat(String(texto).replace(/[^\d.,-]/g, '').replace(/\./g, '').replace(',', '.')) || 0;
    }

    /** Bloque de un ejercicio en la página de registro de entreno. */
    function bloqueDe(exerciseId) {
        return document.querySelector('.exercise-block[data-exercise-id="' + String(exerciseId).replace(/"/g, '') + '"]');
    }

    /**
     * Lee de la tabla que ya está pintada las series de un ejercicio.
     *
     * Es la única forma de devolverle a workout.js una lista completa sin
     * poder preguntarle al servidor: lo que se ve en pantalla ES el estado
     * conocido.
     */
    function seriesDelBloque(bloque) {
        if (!bloque) {
            return [];
        }

        const series = [];
        const asistido = bloque.hasAttribute('data-assisted');

        bloque.querySelectorAll('tbody tr').forEach(function (fila) {
            const celdas = fila.querySelectorAll('td');

            if (celdas.length < 6) {
                return;
            }

            const boton = celdas[5].querySelector('[data-delete-set-id]');
            const formulario = celdas[5].querySelector('form[action]');
            let id = boton ? boton.getAttribute('data-delete-set-id') : null;

            if (!id && formulario) {
                // Las filas que vino pintando PHP llevan un formulario
                // /gym/series/{id}/borrar en lugar del botón de JS.
                const m = formulario.getAttribute('action').match(/\/gym\/series\/([^/]+)\/borrar/);
                id = m ? m[1] : null;
            }

            series.push({
                id: id,
                set_number: parseInt(celdas[0].textContent, 10) || series.length + 1,
                weight_kg: asistido ? 0 : aNumero(celdas[1].textContent),
                assist_kg: asistido ? aNumero(celdas[1].textContent) : null,
                reps: parseInt(celdas[2].textContent, 10) || 0,
                rpe: celdas[3].textContent.trim() === '—' ? null : aNumero(celdas[3].textContent),
                estimated_1rm: celdas[4].textContent.trim() === '—' ? null : aNumero(celdas[4].textContent),
                is_warmup: fila.classList.contains('is-warmup') ? 1 : 0
            });
        });

        return series;
    }

    /** 1RM por Epley, la misma fórmula que StrengthCalculator en PHP. */
    function epley(peso, reps) {
        if (peso <= 0 || reps <= 0 || reps > 15) {
            return null;
        }
        return reps === 1 ? Math.round(peso * 100) / 100 : Math.round(peso * (1 + reps / 30) * 100) / 100;
    }

    /**
     * Construye la respuesta que se le devuelve a quien llamó.
     *
     * Devuelve null si no sabemos fingir esa respuesta: en ese caso la
     * petición se encola igual, pero al llamante se le dice la verdad con
     * un error, en vez de darle datos inventados que le rompan la pantalla.
     */
    function respuestaPendiente(path, cuerpo, id) {
        // POST /gym/entrenos/{id}/series -> añadir una serie
        if (/\/gym\/entrenos\/[^/]+\/series$/.test(path)) {
            const bloque = bloqueDe(cuerpo.exercise_id);

            if (!bloque) {
                return null;
            }

            const series = seriesDelBloque(bloque);
            const esCalentamiento = Number(cuerpo.is_warmup) === 1;
            // En una máquina asistida lo apuntado es ayuda, no peso.
            const kilos = parseFloat(cuerpo.weight_kg) || 0;
            const asistido = bloque.hasAttribute('data-assisted');
            const peso = asistido ? 0 : kilos;
            const reps = parseInt(cuerpo.reps, 10) || 0;

            series.push({
                id: id,
                set_number: series.length + 1,
                weight_kg: peso,
                assist_kg: asistido ? kilos : null,
                reps: reps,
                rpe: cuerpo.rpe === null || cuerpo.rpe === '' ? null : parseFloat(cuerpo.rpe),
                estimated_1rm: esCalentamiento ? null : epley(peso, reps),
                is_warmup: esCalentamiento ? 1 : 0,
                pendiente: true
            });

            return { ok: true, pendiente: true, set_id: id, sets: series };
        }

        // POST /gym/series/{id}/borrar -> quitar una serie
        const borrado = path.match(/\/gym\/series\/([^/]+)\/borrar$/);

        if (borrado) {
            const fila = document.querySelector('[data-delete-set-id="' + borrado[1].replace(/"/g, '') + '"]');
            const bloque = fila ? fila.closest('.exercise-block') : null;

            if (!bloque) {
                return null;
            }

            const series = seriesDelBloque(bloque)
                .filter(function (s) { return String(s.id) !== borrado[1]; })
                .map(function (s, i) { return Object.assign({}, s, { set_number: i + 1 }); });

            return { ok: true, pendiente: true, sets: series };
        }

        return null;
    }

    /**
     * Marca en la tabla las filas cuya serie sigue en la cola.
     *
     * workout.js repinta la tabla con renderSets() y ahí no hay forma de
     * añadir una clase, así que se hace después, en cuanto el navegador
     * termina de pintar.
     */
    function marcarFilasPendientes() {
        document.querySelectorAll('[data-delete-set-id^="pend-"]').forEach(function (boton) {
            const fila = boton.closest('tr');

            if (!fila || fila.classList.contains('is-pending')) {
                return;
            }

            fila.classList.add('is-pending');

            const etiqueta = document.createElement('span');
            etiqueta.className = 'tag tag--warning';
            etiqueta.textContent = 'sin enviar';
            fila.querySelector('td').appendChild(document.createTextNode(' '));
            fila.querySelector('td').appendChild(etiqueta);
        });
    }

    /**
     * Al abrir el entreno, las series que siguen en la cola se vuelven a
     * pintar: el servidor no las conoce y, sin esto, parecían perdidas.
     */
    function pintarPendientes(filas) {
        filas.forEach(function (item) {
            const m = String(item.path || '').match(/\/gym\/entrenos\/[^/]+\/series$/);

            if (!m || window.location.pathname !== baseUrl + item.path.replace(/\/series$/, '')
                || document.querySelector('[data-delete-set-id="' + item.id + '"]')) {
                return;
            }

            const bloque = bloqueDe(item.body && item.body.exercise_id);
            const respuesta = bloque ? respuestaPendiente(item.path, item.body, item.id) : null;

            if (respuesta) {
                bloque.dispatchEvent(new CustomEvent('fuerzalia:pintar-series', { bubbles: true, detail: respuesta.sets }));
            }
        });
        marcarFilasPendientes();
    }

    /* =================================================================
       Sesión: quién está dentro y con qué token
       ================================================================= */

    function usuarioDeLaPagina() {
        const el = document.querySelector('meta[name="user-id"]');
        return el ? el.getAttribute('content') || '' : '';
    }

    /** fetch con límite de tiempo: con mala cobertura puede no volver nunca. */
    function fetchConLimite(url, opciones, ms) {
        const corte = new AbortController();
        const reloj = window.setTimeout(function () { corte.abort(); }, ms);

        return fetch(url, Object.assign({ signal: corte.signal }, opciones))
            .finally(function () { window.clearTimeout(reloj); });
    }

    /** { user: id|null, csrf } de ahora mismo; falla si no hay red. */
    function sesionActual() {
        return fetchConLimite(baseUrl + '/api/sesion', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
            cache: 'no-store'
        }, 10000).then(function (respuesta) {
            if (!respuesta.ok) {
                throw new Error('El servidor respondió ' + respuesta.status + '.');
            }
            return respuesta.json();
        });
    }

    /**
     * ¿Se puede mandar esto con la cuenta que está dentro? Lo apuntado con
     * otra cuenta en este móvil no se mezcla. Lo guardado por versiones
     * antiguas no dice de quién es: solo pasa lo de entrenos, que el
     * servidor ya comprueba que sea del usuario.
     */
    function esDeEstaCuenta(item, sesion) {
        if (!sesion.user) {
            return false;
        }
        return item.usuario
            ? String(item.usuario) === String(sesion.user)
            : /^\/gym\/(entrenos|series)\//.test(String(item.path || ''));
    }

    /* =================================================================
       El envoltorio de apiFetch
       ================================================================= */

    function envolverApiFetch() {
        if (!window.Fuerzalia || typeof window.Fuerzalia.apiFetch !== 'function') {
            return;
        }

        const original = window.Fuerzalia.apiFetch;

        window.Fuerzalia.apiFetch = function (path, options) {
            const opts = Object.assign({}, options);
            const metodo = (opts.method || 'GET').toUpperCase();
            const id = nuevoId();
            const esSerie = metodo === 'POST' && /^\/gym\/entrenos\/[^/]+\/series$/.test(path);
            const deEntreno = esSerie || (metodo === 'POST' && /^\/gym\/series\/[^/]+\/borrar$/.test(path));
            let sinSesion = false;

            // Referencia de la serie: si llega dos veces, el servidor la
            // reconoce y no la apunta otra vez.
            if (esSerie) {
                opts.body = Object.assign({}, opts.body, { ref: id });
            }

            /** Un envío; los del entreno no esperan más de 7 segundos. */
            function intento(extra) {
                const o = Object.assign({}, opts, extra);

                if (!deEntreno) {
                    return original(path, o);
                }

                const corte = new AbortController();
                const reloj = window.setTimeout(function () { corte.abort(); }, 7000);

                return original(path, Object.assign(o, { signal: corte.signal }))
                    .finally(function () { window.clearTimeout(reloj); });
            }

            return intento().catch(function (error) {
                // El token de esta página ya no vale (se abrió otra sesión):
                // se pide el de ahora y se repite una vez.
                if (metodo !== 'POST' || !error || (error.status !== 419 && error.status !== 401)) {
                    throw error;
                }

                return sesionActual().catch(function () {
                    return null;
                }).then(function (sesion) {
                    if (sesion && sesion.user && String(sesion.user) === usuarioDeLaPagina()) {
                        return intento({ headers: Object.assign({}, opts.headers, { 'X-CSRF-Token': sesion.csrf }) });
                    }
                    sinSesion = true;
                    throw error;
                });
            }).catch(function (error) {
                // Se encolan los POST que fallaron por RED y, en un entreno,
                // también los que se quedan sin sesión: se mandarán al volver
                // a entrar. Los demás errores del servidor llegan tal cual.
                if (metodo !== 'POST' || !error || (error.network !== true && !(sinSesion && deEntreno))) {
                    throw error;
                }

                // Lo que pide una respuesta de la IA (foto o texto de una
                // comida, etiqueta, chat, coach, dietas) no se encola: el
                // usuario está esperando el resultado en esa pantalla, y
                // reenviarlo más tarde solo gastaría su cupo. Se le dice que
                // no hubo conexión para que lo vuelva a intentar.
                if (/\/(nutricion\/(foto|texto|alimentos\/etiqueta)|ia\/)/.test(path)) {
                    const sinRed = new Error('No se pudo enviar: parece que no hay conexión o la red va muy lenta. Vuelve a intentarlo en un momento.');
                    sinRed.network = true;
                    throw sinRed;
                }

                const cuerpo = opts.body || {};

                return guardarEnCola({
                    id: id,
                    path: path,
                    url: baseUrl + path,
                    body: cuerpo,
                    usuario: usuarioDeLaPagina(),
                    csrfToken: (window.Fuerzalia && window.Fuerzalia.csrfToken) || '',
                    rechazada: sinSesion,
                    creado: new Date().toISOString()
                }).then(function () {
                    pedirSync();
                    reintentarLuego();
                    return refrescar();
                }).then(function () {
                    const respuesta = respuestaPendiente(path, cuerpo, id);

                    // Se deja que el navegador pinte lo que devuelva
                    // workout.js y solo entonces se marca la fila nueva.
                    window.setTimeout(marcarFilasPendientes, 0);

                    if (respuesta) {
                        return respuesta;
                    }

                    // No sabemos qué forma tiene la respuesta de este
                    // endpoint: mejor decirlo que inventarla.
                    const aviso = new Error('Guardado sin conexión: se enviará al recuperar la red.');
                    aviso.pendiente = true;
                    throw aviso;
                }).catch(function (falloLocal) {
                    if (falloLocal && falloLocal.pendiente) {
                        throw falloLocal;
                    }

                    // Sin IndexedDB (modo privado en algunos navegadores)
                    // no hay cola posible: se devuelve el error de red.
                    throw error;
                });
            });
        };
    }

    /* =================================================================
       Reenvío
       ================================================================= */

    let vaciando = false;
    let reintento = null;

    /**
     * Con mala cobertura el navegador sigue diciendo que hay red y nunca
     * avisa de que «vuelve»: mientras quede algo, se prueba cada 20 s.
     */
    function reintentarLuego() {
        if (reintento !== null) {
            return;
        }
        reintento = window.setTimeout(function () {
            reintento = null;
            if (navigator.onLine) {
                vaciarCola(false);
            } else {
                reintentarLuego();
            }
        }, 20000);
    }

    /**
     * Reenvía la cola desde la página.
     *
     * Se hace aquí y no solo en el service worker porque Background Sync
     * no existe en Safari ni en Firefox. Cuando sí existe, los dos caminos
     * hacen lo mismo y el que llegue primero borra la entrada.
     *
     * @param {boolean} avisarSiVacia mostrar un aviso aunque no hubiera nada
     */
    function vaciarCola(avisarSiVacia) {
        if (vaciando) {
            return Promise.resolve();
        }

        vaciando = true;

        return leerCola().then(function (filas) {
            if (filas.length === 0) {
                if (avisarSiVacia) {
                    avisar('No hay nada pendiente de enviar.');
                }
                return { enviadas: 0, fallidas: 0 };
            }

            pintarEstado();

            // El token y la cuenta de ahora: los que se guardaron con cada
            // serie dejan de valer al volver a entrar.
            return sesionActual().then(function (sesion) {
                return mandarTodo(filas, sesion);
            }, function () {
                return { enviadas: 0, fallidas: 0, red: filas.length };
            });
        }).then(function (resultado) {
            return refrescar().then(function () {
                if (resultado.red > 0) {
                    reintentarLuego();
                }
                if (resultado.enviadas > 0) {
                    document.dispatchEvent(new CustomEvent('fuerzalia:cola-enviada'));
                    avisar(resultado.enviadas === 1
                        ? 'Se ha enviado la serie que estaba pendiente.'
                        : 'Se han enviado ' + resultado.enviadas + ' series pendientes.');
                } else if (resultado.fallidas > 0) {
                    pintarEstado();
                }
                return resultado;
            });
        }).catch(function () {
            return refrescar();
        }).finally(function () {
            vaciando = false;
        });
    }

    function mandarTodo(filas, sesion) {
        // En serie y en orden: las series de un entreno se numeran por el
        // orden de llegada, y mandarlas todas a la vez las barajaría.
        return filas.reduce(function (cadena, item) {
            return cadena.then(function (cuenta) {
                return enviarItem(item, sesion).then(function (resultado) {
                    cuenta[resultado] = (cuenta[resultado] || 0) + 1;
                    return cuenta;
                });
            });
        }, Promise.resolve({})).then(function (cuenta) {
            return { enviadas: cuenta.enviada || 0, fallidas: cuenta.rechazada || 0, red: cuenta.sinRed || 0 };
        });
    }

    /**
     * Manda una entrada de la cola.
     *
     * @returns {Promise<'enviada'|'rechazada'|'sinRed'>}
     */
    function enviarItem(item, sesion) {
        if (!esDeEstaCuenta(item, sesion)) {
            item.rechazada = true;
            item.error = 'Hay que entrar con la cuenta con la que se apuntó.';

            return guardarEnCola(item).then(function () { return 'rechazada'; });
        }

        return fetchConLimite(item.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': sesion.csrf || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(item.body || {}),
            credentials: 'same-origin'
        }, 20000).then(function (respuesta) {
            // Borrar una serie que ya no está (422) también es haber acabado.
            if (respuesta.ok || (respuesta.status === 422 && /\/borrar$/.test(item.path))) {
                return quitarDeCola(item.id).then(function () { return 'enviada'; });
            }

            if (respuesta.status >= 500) {
                // El servidor está mal; se conserva y se reintenta luego.
                return 'sinRed';
            }

            // 4xx: la sesión ha caducado (419), no hay sesión (401) o el
            // entreno ya está cerrado. Se CONSERVA y se marca, para que la
            // persona pueda entrar y reintentarlo sin haber perdido nada.
            item.rechazada = true;
            item.error = 'El servidor respondió ' + respuesta.status + '.';

            return guardarEnCola(item).then(function () { return 'rechazada'; });
        }).catch(function () {
            return 'sinRed';
        });
    }

    /** Pide un Background Sync donde exista; si no, no pasa nada. */
    function pedirSync() {
        if (!('serviceWorker' in navigator) || !window.ServiceWorkerRegistration
            || !('sync' in window.ServiceWorkerRegistration.prototype)) {
            return;
        }

        navigator.serviceWorker.ready.then(function (registro) {
            return registro.sync.register(SYNC_TAG);
        }).catch(function () {
            /* Sin permiso o sin soporte: ya lo reenviará la página. */
        });
    }

    /* =================================================================
       Enganches
       ================================================================= */

    /**
     * Borrar una serie que todavía está en la cola.
     *
     * Se escucha en fase de captura para llegar antes que workout.js:
     * pedirle al servidor que borre un id inventado no tendría sentido.
     */
    function interceptarBorradoPendiente() {
        document.addEventListener('click', function (evento) {
            const boton = evento.target.closest('[data-delete-set-id^="pend-"]');

            if (!boton) {
                return;
            }

            evento.preventDefault();
            evento.stopPropagation();

            const id = boton.getAttribute('data-delete-set-id');
            const fila = boton.closest('tr');

            quitarDeCola(id).then(function () {
                if (fila) {
                    fila.remove();
                }
                return refrescar();
            });
        }, true);
    }

    function escucharConexion() {
        window.addEventListener('online', function () {
            pintarEstado();
            vaciarCola(false);
        });

        window.addEventListener('offline', pintarEstado);

        // El service worker avisa cuando ha vaciado la cola él por su cuenta.
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', function (evento) {
                if (evento.data && evento.data.tipo === 'fuerzalia:cola-vaciada') {
                    refrescar().then(function () {
                        if (evento.data.enviadas > 0) {
                            document.dispatchEvent(new CustomEvent('fuerzalia:cola-enviada'));
                            avisar(evento.data.enviadas === 1
                                ? 'Se ha enviado la serie que estaba pendiente.'
                                : 'Se han enviado ' + evento.data.enviadas + ' series pendientes.');
                        }
                    });
                }
            });
        }
    }

    /** Botón «Reintentar» de la página /offline. */
    function botonReintentar() {
        const boton = document.querySelector('[data-offline-retry]');

        if (!boton) {
            return;
        }

        boton.addEventListener('click', function () {
            boton.disabled = true;
            boton.textContent = 'Reintentando…';

            // Con red, se vuelve al inicio; sin ella, recargar esta misma
            // página deja claro que sigue sin haberla.
            if (navigator.onLine) {
                vaciarCola(false).finally(function () {
                    window.location.href = baseUrl + '/';
                });
                return;
            }

            window.setTimeout(function () {
                window.location.reload();
            }, 400);
        });

        // El estado real de la conexión, en la propia página.
        const hueco = document.querySelector('[data-offline-status]');

        if (hueco && navigator.onLine) {
            hueco.hidden = false;
            hueco.querySelector('[data-offline-status-text]').textContent =
                'El navegador dice que ya hay conexión: prueba a reintentar.';
        }
    }

    // Se envuelve apiFetch INMEDIATAMENTE, sin esperar al DOM: los módulos
    // de página se cargan después y tienen que ver ya la versión con cola.
    envolverApiFetch();

    document.addEventListener('DOMContentLoaded', function () {
        interceptarBorradoPendiente();
        escucharConexion();
        botonReintentar();

        // Al cargar cualquier página se intenta poner al día la cola.
        refrescar().then(function (filas) {
            pintarPendientes(filas);
            if (filas.length > 0 && navigator.onLine) {
                vaciarCola(false);
            }
        });
    });

    // Por si algún módulo quiere consultarlo.
    if (window.Fuerzalia) {
        window.Fuerzalia.offline = {
            cola: leerCola,
            vaciar: vaciarCola,
            pendientes: function () { return pendientes; }
        };
    }
})();

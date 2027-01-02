/* =====================================================================
   Fuerzalia - Service worker.

   Hace tres cosas:

     1. Guarda en caché los estáticos (CSS, JS, iconos, manifest) y la
        página /offline, para que la aplicación arranque sin red.
     2. Decide qué se sirve de la caché y qué no. Regla de oro: el HTML
        NUNCA se cachea. Cada página lleva datos de un usuario concreto
        y una sesión; guardarla en el disco del navegador sería dejarla
        al alcance de cualquiera que abra ese perfil, y además mostraría
        datos viejos como si fueran los de ahora.
     3. Recibe los avisos push y abre la aplicación al tocarlos.

   ---------------------------------------------------------------------
   AL DESPLEGAR: sube VERSION.

   El nombre de la caché sale de VERSION. Al cambiarla, el service worker
   nuevo se instala, vuelve a bajar todos los estáticos y en activate
   borra las cachés de versiones anteriores. Si no la subes, no pasa
   nada grave: cada copia recuerda su ?v= y, cuando la página pide otro,
   se baja de la red (ver estaticoDesdeCache). Subirla sirve para que
   la página /offline y los estáticos precargados también se renueven.

   Basta con poner la fecha del despliegue y un número si hay más de uno
   el mismo día.
   ===================================================================== */

const VERSION = '2027-01-02.2';
const CACHE_ESTATICOS = 'fuerzalia-estaticos-' + VERSION;

/* La aplicación puede estar instalada en un subdirectorio. La raíz sale
   de dónde vive este archivo: si sw.js está en /fuerzalia/sw.js, BASE es
   '/fuerzalia/'. Así los mismos ficheros valen en cualquier instalación. */
const BASE = new URL('./', self.location).pathname;

/** Página de respaldo para las navegaciones que fallen por falta de red. */
const PAGINA_OFFLINE = BASE + 'offline';

/**
 * Lo que se guarda al instalar.
 *
 * Van SIN el ?v=… que añade el helper asset() de PHP: la caché se
 * consulta ignorando la query (ignoreSearch), así que una misma entrada
 * sirve para cualquier versión del parámetro. Quien rompe la caché de
 * verdad es VERSION.
 */
const PRECACHE = [
    PAGINA_OFFLINE,
    BASE + 'manifest.webmanifest',
    BASE + 'assets/css/main.css',
    BASE + 'assets/css/patio.css',
    BASE + 'assets/css/patio-acceso.css',
    BASE + 'assets/css/patio-avatar.css',
    BASE + 'assets/css/patio-lia.css',
    BASE + 'assets/css/patio-comida.css',
    BASE + 'assets/css/patio-compartir.css',
    BASE + 'assets/css/patio-cuerpo.css',
    BASE + 'assets/css/patio-entreno.css',
    BASE + 'assets/css/patio-error-buscar.css',
    BASE + 'assets/css/patio-gym.css',
    BASE + 'assets/css/patio-ia-perfil.css',
    BASE + 'assets/css/patio-inicio.css',
    BASE + 'assets/css/patio-social.css',
    BASE + 'assets/css/patio-tecnica.css',
    BASE + 'assets/fonts/figtree-latin.woff2',
    BASE + 'assets/fonts/bricolage-grotesque-latin.woff2',
    BASE + 'assets/js/theme.js',
    BASE + 'assets/js/app.js',
    BASE + 'assets/js/offline.js',
    BASE + 'assets/js/push.js',
    BASE + 'assets/js/workout.js',
    BASE + 'assets/js/filtro-ejercicios.js',
    BASE + 'assets/js/entreno-foco.js',
    BASE + 'assets/js/nutrition.js',
    BASE + 'assets/js/exercises.js',
    BASE + 'assets/js/photo.js',
    BASE + 'assets/js/charts.js',
    BASE + 'assets/js/ai-chat.js',
    BASE + 'assets/img/icon.svg',
    BASE + 'assets/img/icon-192.png',
    BASE + 'assets/img/icon-512.png',
    BASE + 'assets/img/icon-maskable-512.png',
    BASE + 'assets/img/apple-touch-icon.png'
];

/* =====================================================================
   Instalación y activación
   ===================================================================== */

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_ESTATICOS).then(function (cache) {
            // Uno a uno y sin cortar: si mañana se borra un icono del
            // repositorio, un addAll() entero fallaría y el service worker
            // no llegaría a instalarse nunca.
            return Promise.all(PRECACHE.map(function (ruta) {
                return cache.add(new Request(ruta, { cache: 'reload' })).catch(function () {
                    /* Ese archivo no está: se sigue con los demás. */
                });
            }));
        }).then(function () {
            // Sin esto el service worker nuevo se queda esperando a que se
            // cierren todas las pestañas, y un despliegue tardaría días en
            // llegar a quien deja la aplicación abierta en el móvil.
            return self.skipWaiting();
        })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (nombres) {
            return Promise.all(nombres.map(function (nombre) {
                // Se borran las cachés de versiones anteriores, pero solo
                // las nuestras: en un hosting compartido puede haber otra
                // aplicación en el mismo origen.
                if (nombre.indexOf('fuerzalia-') === 0 && nombre !== CACHE_ESTATICOS) {
                    return caches.delete(nombre);
                }
                return Promise.resolve(false);
            }));
        }).then(function () {
            return self.clients.claim();
        })
    );
});

/* =====================================================================
   Estrategia de red
   ===================================================================== */

/** ¿Es un estático nuestro (CSS, JS, imagen, manifest)? */
function esEstatico(url) {
    if (url.origin !== self.location.origin) {
        return false;
    }

    // Los vídeos van directos a la red: Safari los pide por trozos (Range)
    // y no reproduce una copia entera servida desde la caché.
    if (url.pathname.indexOf(BASE + 'assets/video/') === 0 && url.pathname.slice(-4) === '.mp4') {
        return false;
    }

    return url.pathname.indexOf(BASE + 'assets/') === 0
        || url.pathname === BASE + 'manifest.webmanifest';
}

/** Clave con la que se guarda un estático: la ruta sin el ?v=… */
function claveDeCache(url) {
    return new Request(url.origin + url.pathname, { credentials: 'same-origin' });
}

self.addEventListener('fetch', function (event) {
    const request = event.request;

    // Nada que no sea GET pasa por la caché: los POST cambian datos en el
    // servidor y no se pueden servir de una copia. La cola de reenvío la
    // lleva offline.js, no este archivo.
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // Los endpoints JSON tampoco: son datos del usuario y cambian solos.
    if (url.pathname.indexOf(BASE + 'api/') === 0) {
        return;
    }

    // --- Navegaciones (HTML): SOLO red -------------------------------
    // Si falla, se enseña /offline desde la caché. No se guarda ni se
    // sirve ninguna página real: llevan datos de la sesión.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(function () {
                return caches.match(PAGINA_OFFLINE, { ignoreSearch: true }).then(function (respuesta) {
                    return respuesta || new Response(
                        'Sin conexión.',
                        { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } }
                    );
                });
            })
        );
        return;
    }

    // --- Estáticos: caché primero, actualizando por detrás ------------
    if (esEstatico(url)) {
        event.respondWith(estaticoDesdeCache(request, url));
        return;
    }

    // Todo lo demás (subidas, imágenes de Open Food Facts...) va directo
    // a la red, sin tocar la caché.
});

/**
 * Cache-first con revalidación en segundo plano... salvo que la página
 * pida OTRA versión.
 *
 * Se responde al instante con lo que haya guardado y, en paralelo, se
 * pide la versión de red y se guarda para la próxima vez.
 *
 * Cada copia guardada recuerda el ?v=… con el que se pidió (cabecera
 * X-Fuerzalia-Version). Si la página pide un ?v= distinto —el archivo ha
 * cambiado en el servidor—, se va primero a la red: así, tras desplegar,
 * el HTML nuevo nunca se pinta con el CSS o el JS de antes aunque se
 * olvide subir VERSION. Sin red, se sirve lo guardado igualmente.
 */
const CABECERA_VERSION = 'X-Fuerzalia-Version';

function estaticoDesdeCache(request, url) {
    const clave = claveDeCache(url);
    const pedida = url.searchParams.get('v');

    return caches.open(CACHE_ESTATICOS).then(function (cache) {
        return cache.match(clave).then(function (guardado) {
            const desdeRed = fetch(request).then(function (respuesta) {
                if (respuesta && respuesta.ok && respuesta.type === 'basic') {
                    guardarConVersion(cache, clave, respuesta.clone(), pedida);
                }
                return respuesta;
            }).catch(function () {
                return null;
            });

            const mismaVersion = !pedida || (guardado && guardado.headers.get(CABECERA_VERSION) === pedida);

            if (guardado && mismaVersion) {
                // No se espera a la red: la actualización va por detrás.
                return guardado;
            }

            return desdeRed.then(function (respuesta) {
                return respuesta || guardado || new Response('', { status: 504 });
            });
        });
    });
}

/** Guarda la respuesta apuntando con qué ?v= se pidió. */
function guardarConVersion(cache, clave, respuesta, version) {
    if (!version) {
        return cache.put(clave, respuesta);
    }

    const cabeceras = new Headers(respuesta.headers);
    cabeceras.set(CABECERA_VERSION, version);

    return respuesta.blob().then(function (cuerpo) {
        return cache.put(clave, new Response(cuerpo, {
            status: respuesta.status,
            statusText: respuesta.statusText,
            headers: cabeceras
        }));
    });
}

/* =====================================================================
   Background Sync: reenviar la cola de series pendientes

   El navegador dispara 'sync' cuando recupera la conexión, incluso con
   la pestaña cerrada. Donde no exista (Safari, Firefox), offline.js hace
   lo mismo al volver la red o al cargar cualquier página: el reenvío no
   depende de esta parte.
   ===================================================================== */

const BD_NOMBRE = 'fuerzalia-offline';
const BD_VERSION = 1;
const BD_ALMACEN = 'cola';

function abrirBd() {
    return new Promise(function (resolve, reject) {
        const peticion = indexedDB.open(BD_NOMBRE, BD_VERSION);

        peticion.onupgradeneeded = function () {
            if (!peticion.result.objectStoreNames.contains(BD_ALMACEN)) {
                peticion.result.createObjectStore(BD_ALMACEN, { keyPath: 'id' });
            }
        };
        peticion.onsuccess = function () { resolve(peticion.result); };
        peticion.onerror = function () { reject(peticion.error); };
    });
}

function leerCola(db) {
    return new Promise(function (resolve, reject) {
        const peticion = db.transaction(BD_ALMACEN, 'readonly').objectStore(BD_ALMACEN).getAll();
        peticion.onsuccess = function () { resolve(peticion.result || []); };
        peticion.onerror = function () { reject(peticion.error); };
    });
}

function borrarDeCola(db, id) {
    return new Promise(function (resolve) {
        const tx = db.transaction(BD_ALMACEN, 'readwrite');
        tx.objectStore(BD_ALMACEN).delete(id);
        tx.oncomplete = function () { resolve(true); };
        tx.onerror = function () { resolve(false); };
    });
}

/**
 * Reenvía lo que haya en la cola.
 *
 * Se manda con el token de la sesión de ahora. Si el servidor contesta 4xx (419 con la sesión caducada, 401 sin
 * sesión) la entrada NO se borra: se queda esperando a que la persona
 * vuelva a entrar. Solo se descarta con una respuesta correcta.
 */
async function vaciarCola() {
    const db = await abrirBd();
    const pendientes = await leerCola(db);
    let enviadas = 0;
    let rechazadas = 0;

    if (pendientes.length === 0) {
        return 0;
    }

    // Token y cuenta de ahora (ver offline.js): los guardados con cada
    // entrada dejan de valer al volver a entrar.
    const estado = await fetch(BASE + 'api/sesion', { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } });
    if (!estado.ok) {
        throw new Error('Sin sesión legible.');
    }
    const sesion = await estado.json();

    for (const item of pendientes) {
        let respuesta;

        const suya = sesion.user && (item.usuario
            ? String(item.usuario) === String(sesion.user)
            : /^\/gym\/(entrenos|series)\//.test(String(item.path || '')));

        if (!suya) {
            rechazadas++;
            continue;
        }

        try {
            respuesta = await fetch(item.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': sesion.csrf || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(item.body || {}),
                credentials: 'same-origin'
            });
        } catch (error) {
            // Sigue sin haber red: se deja la cola tal cual y se le pide al
            // navegador que vuelva a intentarlo más tarde.
            throw error;
        }

        if (respuesta.ok || (respuesta.status === 422 && /\/borrar$/.test(item.path))) {
            await borrarDeCola(db, item.id);
            enviadas++;
        } else if (respuesta.status >= 500) {
            // Problema del servidor: se reintenta en otra ocasión.
            break;
        } else {
            // 4xx: la petición no va a mejorar sola (sesión caducada,
            // entreno ya cerrado). Se conserva para avisar en la interfaz.
            rechazadas++;
        }
    }

    const clientes = await self.clients.matchAll({ includeUncontrolled: true, type: 'window' });
    clientes.forEach(function (cliente) {
        cliente.postMessage({ tipo: 'fuerzalia:cola-vaciada', enviadas: enviadas, rechazadas: rechazadas });
    });

    return enviadas;
}

self.addEventListener('sync', function (event) {
    if (event.tag === 'fuerzalia-cola') {
        event.waitUntil(vaciarCola());
    }
});

// offline.js puede pedir un vaciado desde la página (por ejemplo al
// volver la conexión en un navegador sin Background Sync).
self.addEventListener('message', function (event) {
    if (event.data && event.data.tipo === 'fuerzalia:vaciar-cola') {
        event.waitUntil(vaciarCola().catch(function () { /* sin red todavía */ }));
    }
});

/* =====================================================================
   Avisos push
   ===================================================================== */

self.addEventListener('push', function (event) {
    let datos = {};

    try {
        datos = event.data ? event.data.json() : {};
    } catch (error) {
        datos = { title: 'Fuerzalia', body: event.data ? event.data.text() : '' };
    }

    const titulo = datos.title || 'Fuerzalia';
    const destino = new URL(datos.url || BASE, self.location.origin + BASE).href;

    event.waitUntil(
        self.registration.showNotification(titulo, {
            body: datos.body || '',
            icon: BASE + 'assets/img/icon-192.png',
            badge: BASE + 'assets/img/icon-192.png',
            lang: 'es',
            // El tag agrupa: un segundo recordatorio de entreno sustituye
            // al anterior en lugar de apilarse.
            tag: datos.tag || 'fuerzalia',
            renotify: false,
            data: { url: destino }
        })
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const destino = (event.notification.data && event.notification.data.url) || (self.location.origin + BASE);

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientes) {
            // Si ya hay una ventana de Fuerzalia abierta se reutiliza: en el
            // móvil abrir otra ventana más es molesto.
            for (const cliente of clientes) {
                if (cliente.url.indexOf(self.location.origin + BASE) === 0 && 'focus' in cliente) {
                    if ('navigate' in cliente && cliente.url !== destino) {
                        return cliente.navigate(destino).then(function (c) {
                            return c ? c.focus() : cliente.focus();
                        });
                    }
                    return cliente.focus();
                }
            }

            return self.clients.openWindow(destino);
        })
    );
});

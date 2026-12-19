/* =====================================================================
   Fuerzalia - Temporizador guiado de movilidad y estiramientos.

   Mejora progresiva: la página ya es útil sin JavaScript (la lista de
   posturas con su duración y su explicación). Con JavaScript, esa misma
   lista se convierte en un temporizador que lleva la sesión por ti:

     - cuenta atrás por postura, y por lado cuando la postura es de un
       lado y del otro,
     - aviso al cambiar: un pitido corto (Web Audio, sin archivos) y una
       vibración con navigator.vibrate donde exista,
     - siguiente, anterior y pausa,
     - al terminar la última postura, envía el formulario de «He
       terminado» para que la sesión quede registrada.

   Todos los datos salen de los atributos data-* que pone la vista: la
   CSP del proyecto no permite scripts en línea.
   ===================================================================== */

(function () {
    'use strict';

    /** Segundos de aviso antes de que se acabe una postura. */
    const AVISO_SEG = 3;

    /** Vibraciones: un toque al cambiar de lado, dos al cambiar de postura. */
    const VIBRA_LADO = [120];
    const VIBRA_POSTURA = [120, 90, 120];

    let pasos = [];       // cada lado es un paso: {nombre, desc, seg, lado, imagen, postura}
    let indice = 0;
    let restante = 0;
    let enMarcha = false;
    let ticker = null;
    let audioCtx = null;

    // -----------------------------------------------------------------
    // Utilidades
    // -----------------------------------------------------------------

    function $(selector, raiz) {
        return (raiz || document).querySelector(selector);
    }

    /** mm:ss */
    function reloj(segundos) {
        const s = Math.max(0, Math.round(segundos));
        const m = Math.floor(s / 60);

        return m + ':' + String(s % 60).padStart(2, '0');
    }

    /**
     * Pitido corto generado en el momento. No cargamos ningún archivo de
     * sonido: así no hay una petición más ni un recurso que pueda faltar.
     * Si el navegador no deja crear el contexto de audio, no pasa nada:
     * la vibración y la pantalla siguen avisando.
     */
    function pitido(agudo) {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;

            if (!Ctx) {
                return;
            }

            // «ambient»: suena mezclado con Spotify u otra música (Safari 17+).
            try {
                if (navigator.audioSession) {
                    navigator.audioSession.type = 'ambient';
                }
            } catch (error) { /* navegador sin audioSession */ }

            if (!audioCtx) {
                audioCtx = new Ctx();
            }

            if (audioCtx.state === 'suspended') {
                audioCtx.resume();
            }

            const osc = audioCtx.createOscillator();
            const vol = audioCtx.createGain();

            osc.type = 'sine';
            osc.frequency.value = agudo ? 880 : 560;
            vol.gain.setValueAtTime(0.0001, audioCtx.currentTime);
            vol.gain.exponentialRampToValueAtTime(0.25, audioCtx.currentTime + 0.01);
            vol.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 0.22);

            osc.connect(vol);
            vol.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.24);
            // Después se suspende para soltar el audio del móvil.
            clearTimeout(pitido.suelta);
            pitido.suelta = setTimeout(function () {
                if (audioCtx && audioCtx.state === 'running') {
                    audioCtx.suspend().catch(function () { /* nada */ });
                }
            }, 400);
        } catch (error) {
            // Sin sonido, pero el temporizador sigue funcionando.
        }
    }

    function vibrar(patron) {
        if (navigator.vibrate) {
            try {
                navigator.vibrate(patron);
            } catch (error) {
                // Algunos navegadores lo exponen pero lo tienen desactivado.
            }
        }
    }

    // -----------------------------------------------------------------
    // Construir los pasos a partir de la lista de posturas
    // -----------------------------------------------------------------

    function leerPasos() {
        const lista = [];

        document.querySelectorAll('[data-mobility-pose]').forEach(function (li, posicion) {
            const nombre = li.dataset.name || '';
            const desc = li.dataset.desc || '';
            const seg = parseInt(li.dataset.seconds, 10) || 30;
            const porLado = li.dataset.perSide === '1';
            const imagen = li.dataset.image || '';

            if (porLado) {
                lista.push({ nombre: nombre, desc: desc, seg: seg, lado: 'Lado derecho', imagen: imagen, postura: posicion });
                lista.push({ nombre: nombre, desc: desc, seg: seg, lado: 'Lado izquierdo', imagen: imagen, postura: posicion });
            } else {
                lista.push({ nombre: nombre, desc: desc, seg: seg, lado: '', imagen: imagen, postura: posicion });
            }
        });

        return lista;
    }

    // -----------------------------------------------------------------
    // Pintar
    // -----------------------------------------------------------------

    function pintar() {
        const paso = pasos[indice];

        if (!paso) {
            return;
        }

        const totalPosturas = document.querySelectorAll('[data-mobility-pose]').length;
        $('[data-mobility-step]').textContent = (paso.postura + 1) + ' de ' + totalPosturas;

        // Rediseño «Patio»: una rayita por postura; las hechas con el
        // acento y la de ahora a medias.
        const segs = $('[data-mobility-segs]');
        if (segs) {
            if (segs.children.length !== totalPosturas) {
                segs.innerHTML = '';
                for (let i = 0; i < totalPosturas; i++) {
                    segs.appendChild(document.createElement('span'));
                }
            }
            Array.prototype.forEach.call(segs.children, function (seg, i) {
                seg.className = i < paso.postura ? 'is-done' : (i === paso.postura ? 'is-now' : '');
            });
        }
        $('[data-mobility-name]').textContent = paso.nombre;
        $('[data-mobility-side]').textContent = paso.lado;
        $('[data-mobility-desc]').textContent = paso.desc;
        $('[data-mobility-time]').textContent = reloj(restante);

        const barra = $('[data-mobility-bar]');
        if (barra) {
            const hecho = paso.seg > 0 ? ((paso.seg - restante) / paso.seg) * 100 : 0;
            barra.style.width = Math.min(100, Math.max(0, hecho)) + '%';
        }

        const media = $('[data-mobility-media]');
        if (media) {
            media.innerHTML = '';

            if (paso.imagen) {
                const img = document.createElement('img');
                img.src = paso.imagen;
                img.alt = '';
                img.loading = 'lazy';
                media.appendChild(img);
            }
        }
    }

    // -----------------------------------------------------------------
    // Reloj
    // -----------------------------------------------------------------

    function tick() {
        if (!enMarcha) {
            return;
        }

        restante -= 1;

        if (restante === AVISO_SEG) {
            pitido(false);
        }

        if (restante <= 0) {
            avanzar(true);
            return;
        }

        pintar();
    }

    function arrancarReloj() {
        pararReloj();
        ticker = window.setInterval(tick, 1000);
    }

    function pararReloj() {
        if (ticker !== null) {
            window.clearInterval(ticker);
            ticker = null;
        }
    }

    function irA(nuevo, avisar) {
        if (nuevo < 0) {
            nuevo = 0;
        }

        if (nuevo >= pasos.length) {
            terminar();
            return;
        }

        const anterior = pasos[indice];
        indice = nuevo;
        restante = pasos[indice].seg;

        if (avisar) {
            const cambiaPostura = !anterior || anterior.postura !== pasos[indice].postura;
            pitido(true);
            vibrar(cambiaPostura ? VIBRA_POSTURA : VIBRA_LADO);
        }

        pintar();
    }

    function avanzar(avisar) {
        irA(indice + 1, avisar);
    }

    function retroceder() {
        irA(indice - 1, false);
    }

    // -----------------------------------------------------------------
    // Empezar, pausar, terminar
    // -----------------------------------------------------------------

    function empezar() {
        if (pasos.length === 0) {
            return;
        }

        indice = 0;
        restante = pasos[0].seg;
        enMarcha = true;

        $('[data-mobility-player]').hidden = false;

        // Mientras suena el temporizador sobran la lista y el botón de
        // empezar: la pantalla se queda solo con la postura de turno.
        [$('[data-mobility-list]'), $('[data-mobility-start]')].forEach(function (el) {
            if (el) {
                el.hidden = true;
            }
        });

        document.body.classList.add('is-mobility-running');
        pitido(true);
        pintar();
        arrancarReloj();
    }

    function alternarPausa() {
        enMarcha = !enMarcha;

        const boton = $('[data-mobility-pause]');
        const etiqueta = $('[data-mobility-pause-label]');

        if (boton) {
            boton.setAttribute('aria-pressed', enMarcha ? 'false' : 'true');
        }

        if (etiqueta) {
            etiqueta.textContent = enMarcha ? 'Pausar' : 'Seguir';
        }

        if (enMarcha) {
            arrancarReloj();
        } else {
            pararReloj();
        }
    }

    function salir() {
        enMarcha = false;
        pararReloj();

        $('[data-mobility-player]').hidden = true;

        [$('[data-mobility-list]'), $('[data-mobility-start]')].forEach(function (el) {
            if (el) {
                el.hidden = false;
            }
        });

        document.body.classList.remove('is-mobility-running');
    }

    /** Última postura terminada: se registra la sesión. */
    function terminar() {
        enMarcha = false;
        pararReloj();
        pitido(true);
        vibrar(VIBRA_POSTURA);

        const formulario = $('[data-mobility-finish]');

        if (!formulario) {
            salir();
            return;
        }

        // Segundos de verdad dedicados, para que el historial no mienta.
        const campo = $('[data-mobility-seconds]', formulario);
        if (campo) {
            campo.value = String(pasos.reduce(function (suma, paso) { return suma + paso.seg; }, 0));
        }

        salir();
        formulario.submit();
    }

    // -----------------------------------------------------------------
    // Arranque
    // -----------------------------------------------------------------

    document.addEventListener('DOMContentLoaded', function () {
        const reproductor = $('[data-mobility-player]');

        if (!reproductor) {
            return;
        }

        pasos = leerPasos();

        if (pasos.length === 0) {
            return;
        }

        const arranque = $('[data-mobility-start]');
        if (arranque) {
            arranque.hidden = false;
        }

        const play = $('[data-mobility-play]');
        if (play) {
            play.addEventListener('click', empezar);
        }

        const siguiente = $('[data-mobility-next]');
        if (siguiente) {
            siguiente.addEventListener('click', function () { avanzar(false); });
        }

        const anterior = $('[data-mobility-prev]');
        if (anterior) {
            anterior.addEventListener('click', retroceder);
        }

        const pausa = $('[data-mobility-pause]');
        if (pausa) {
            pausa.addEventListener('click', alternarPausa);
        }

        const stop = $('[data-mobility-stop]');
        if (stop) {
            stop.addEventListener('click', salir);
        }

        // Con la pantalla en segundo plano los navegadores frenan los
        // temporizadores: al volver, se pausa para no falsear la cuenta.
        document.addEventListener('visibilitychange', function () {
            if (document.hidden && enMarcha) {
                alternarPausa();
            }
        });
    });
}());

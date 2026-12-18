/* =====================================================================
   Fuerzalia - Registro de series por voz.

   Añade un botón de micrófono junto a cada formulario de «Añadir serie»
   del entreno (gym/workout-log.php), pero SOLO si el navegador tiene
   Web Speech API (SpeechRecognition). Sin ese soporte no se inserta
   nada: no hay forma de detectarlo por CSS, así que la comprobación es
   en JavaScript y el botón no existe en el HTML servido por PHP.

   Compatibilidad conocida (comprobado a mano):
     - Chrome / Edge (escritorio y Android): funciona con SpeechRecognition
       con prefijo webkit.
     - Safari en iOS 14.5+ y macOS: funciona con webkitSpeechRecognition,
       pero pide permiso de micrófono cada vez si la página no está en HTTPS.
     - Firefox: no implementa la Web Speech API de reconocimiento (solo la
       de síntesis), así que el botón no aparece.

   Lo que entiende, en español, con ejemplos:
     «ochenta y cinco por ocho»        -> peso 85, reps 8
     «85 por 8»                        -> peso 85, reps 8
     «60 kilos 12 repeticiones»        -> peso 60, reps 12
     «ochenta y dos coma cinco kilos»  -> peso 82.5
     «RPE 8» / «ere pe e ocho»         -> rpe 8

   El parser de números en castellano (parseSpanishNumber) y el de frases
   completas (parseWorkoutPhrase) no dependen del DOM ni de la API de voz:
   se pueden probar sueltos con Node. Ver los tests al final del archivo.
   ===================================================================== */

(function (root) {
    'use strict';

    // -------------------------------------------------------------
    // Diccionario de números en castellano (modelo puramente aditivo:
    // «doscientos treinta y cinco» = 200 + 30 + 5 = 235; funciona porque
    // en español cada palabra numérica ya vale por sí sola, no hay que
    // multiplicar nada salvo para «mil», que no hace falta en un gimnasio).
    // -------------------------------------------------------------
    var WORD_VALUES = {
        cero: 0, un: 1, uno: 1, una: 1, dos: 2, tres: 3, cuatro: 4, cinco: 5,
        seis: 6, siete: 7, ocho: 8, nueve: 9, diez: 10,
        once: 11, doce: 12, trece: 13, catorce: 14, quince: 15,
        dieciseis: 16, diecisiete: 17, dieciocho: 18, diecinueve: 19,
        veinte: 20, veintiuno: 21, veintiun: 21, veintidos: 22, veintitres: 23,
        veinticuatro: 24, veinticinco: 25, veintiseis: 26, veintisiete: 27,
        veintiocho: 28, veintinueve: 29,
        treinta: 30, cuarenta: 40, cincuenta: 50, sesenta: 60,
        setenta: 70, ochenta: 80, noventa: 90,
        cien: 100, ciento: 100, doscientos: 200, trescientos: 300,
        cuatrocientos: 400, quinientos: 500, seiscientos: 600,
        setecientos: 700, ochocientos: 800, novecientos: 900
    };

    /** Quita acentos y pasa a minúsculas, para no depender de cómo dicte el navegador. */
    function normalize(text) {
        return String(text || '')
            .toLowerCase()
            .normalize('NFD').replace(/[̀-ͯ]/g, '') // quita tildes
            // Protege el separador decimal ("82,5" o "82.5") ANTES de quitar
            // la puntuación suelta, que si no también se lo comería.
            .replace(/(\d)[.,](\d)/g, '$1__DEC__$2')
            .replace(/[¿?¡!,.;:]/g, ' ')
            .split('__DEC__').join('.')
            .replace(/\s+/g, ' ')
            .trim();
    }

    /**
     * Convierte un texto en castellano a número, si el texto ENTERO es un
     * número (en dígitos, en palabras, o mixto con coma/con decimal).
     * Devuelve null si no reconoce nada o si sobran palabras sin usar.
     *
     * Ejemplos: "85" -> 85 · "ochenta y cinco" -> 85 ·
     *           "ochenta y dos coma cinco" -> 82.5 · "siete" -> 7
     */
    function parseSpanishNumber(text) {
        var tokens = normalize(text).split(' ').filter(Boolean);
        if (tokens.length === 0) {
            return null;
        }

        var result = consumeNumber(tokens, 0);
        if (result === null || result.next !== tokens.length) {
            return null;
        }
        return result.value;
    }

    /** ¿Es un token una palabra numérica reconocida? */
    function isNumberWord(token) {
        return Object.prototype.hasOwnProperty.call(WORD_VALUES, token);
    }

    /**
     * Consume la mayor secuencia posible de números (dígitos o palabras,
     * con "y" de enlace y "coma"/"con" para decimales) empezando en `start`.
     * Devuelve {value, next} o null si en `start` no hay ningún número.
     */
    function consumeNumber(tokens, start) {
        var i = start;
        var total = 0;
        var consumedAny = false;

        // Un número en dígitos ("85", "82.5", "82,5") cuenta como un bloque entero.
        if (i < tokens.length && /^\d+([.,]\d+)?$/.test(tokens[i])) {
            total = parseFloat(tokens[i].replace(',', '.'));
            i++;
            consumedAny = true;
        } else {
            // Palabras numéricas encadenadas, saltando "y" cuando conecta dos.
            while (i < tokens.length) {
                var token = tokens[i];

                if (token === 'y' && consumedAny && i + 1 < tokens.length && isNumberWord(tokens[i + 1]) && WORD_VALUES[tokens[i + 1]] < 30) {
                    i++;
                    continue;
                }

                if (!isNumberWord(token)) {
                    break;
                }

                total += WORD_VALUES[token];
                consumedAny = true;
                i++;
            }
        }

        if (!consumedAny) {
            return null;
        }

        // Parte decimal: "coma" o "con" seguido de otro número.
        if (i < tokens.length && (tokens[i] === 'coma' || tokens[i] === 'con')) {
            var decimal = consumeNumber(tokens, i + 1);
            if (decimal !== null) {
                var digits = String(Math.trunc(decimal.value)).length;
                total += decimal.value / Math.pow(10, digits);
                i = decimal.next;
            }
        }

        return { value: total, next: i };
    }

    /** Palabras que se usan como separador entre peso y repeticiones. */
    var TIMES_WORDS = ['por', 'x', 'veces'];

    /** Palabras que anuncian el peso. */
    var WEIGHT_WORDS = ['kilo', 'kilos', 'kg', 'kilogramos'];

    /** Palabras que anuncian las repeticiones. */
    var REPS_WORDS = ['repeticion', 'repeticiones', 'rep', 'reps'];

    /** Formas en que puede sonar «RPE» al dictarlo letra a letra. */
    var RPE_WORDS = ['rpe', 'erpeese', 'erepee'];

    /**
     * Interpreta una frase dictada y extrae peso (kg), repeticiones y RPE.
     * Cualquiera de los tres puede faltar: devuelve null en ese campo.
     *
     * @return {{weight: number|null, reps: number|null, rpe: number|null}}
     */
    function parseWorkoutPhrase(text) {
        var tokens = normalize(text).split(' ').filter(Boolean);

        // Fase 1: convierte cada tramo numérico (dígitos o palabras) en un
        // único token { num: valor }. El resto queda como texto suelto.
        var merged = [];
        var i = 0;
        while (i < tokens.length) {
            var parsed = consumeNumber(tokens, i);
            if (parsed !== null && parsed.next > i) {
                merged.push({ num: parsed.value });
                i = parsed.next;
            } else {
                merged.push({ word: tokens[i] });
                i++;
            }
        }

        var result = { weight: null, reps: null, rpe: null };

        // Fase 2: patrón «peso POR reps» (o «x», o «veces»).
        for (i = 0; i < merged.length - 2; i++) {
            if (merged[i].num !== undefined && merged[i + 1].word && TIMES_WORDS.indexOf(merged[i + 1].word) !== -1 && merged[i + 2].num !== undefined) {
                result.weight = merged[i].num;
                result.reps = merged[i + 2].num;
                break;
            }
        }

        // Fase 3: palabras clave explícitas, que siempre tienen prioridad
        // (si se dictan, es porque se quiere ser preciso).
        for (i = 0; i < merged.length; i++) {
            var item = merged[i];
            if (!item.word) {
                continue;
            }

            if (WEIGHT_WORDS.indexOf(item.word) !== -1 && i > 0 && merged[i - 1].num !== undefined) {
                result.weight = merged[i - 1].num;
            } else if (REPS_WORDS.indexOf(item.word) !== -1 && i > 0 && merged[i - 1].num !== undefined) {
                result.reps = merged[i - 1].num;
            } else if (RPE_WORDS.indexOf(item.word) !== -1 && i + 1 < merged.length && merged[i + 1].num !== undefined) {
                result.rpe = merged[i + 1].num;
            }
        }

        return result;
    }

    var FuerzaliaVoz = {
        parseSpanishNumber: parseSpanishNumber,
        parseWorkoutPhrase: parseWorkoutPhrase
    };

    // Node (tests) y navegador a la vez, sin depender de un bundler.
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = FuerzaliaVoz;
    } else {
        root.FuerzaliaVoz = FuerzaliaVoz;
    }

    // ===================================================================
    // Interfaz: botón de micrófono junto a cada formulario de «Añadir serie»
    // ===================================================================
    if (typeof document === 'undefined') {
        return; // Cargado desde Node para los tests: no hay DOM.
    }

    var Recognition = root.SpeechRecognition || root.webkitSpeechRecognition;

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text != null) {
            node.textContent = text;
        }
        return node;
    }

    function setInputValue(input, value) {
        if (!input) {
            return;
        }
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    /** "82.5" en vez de "82.50", para meter en un value="" de un input. */
    function cleanNumber(value) {
        var rounded = Math.round(value * 100) / 100;
        return String(rounded);
    }

    /** Construye el chip con lo entendido y los botones de confirmar/descartar. */
    function buildChip(form, transcript, parsed) {
        var chip = el('div', 'voice-chip');
        chip.setAttribute('role', 'status');

        var summary = [];
        if (parsed.weight !== null) {
            summary.push(cleanNumber(parsed.weight) + ' kg');
        }
        if (parsed.reps !== null) {
            summary.push(parsed.reps + ' reps');
        }
        if (parsed.rpe !== null) {
            summary.push('RPE ' + cleanNumber(parsed.rpe));
        }

        var text = el('span', 'voice-chip__text');
        text.appendChild(el('strong', null, summary.length ? summary.join(' · ') : 'No se ha entendido nada útil'));
        text.appendChild(el('small', 'voice-chip__heard', '«' + transcript + '»'));
        chip.appendChild(text);

        var actions = el('div', 'voice-chip__actions');

        if (summary.length > 0) {
            var add = el('button', 'btn btn--primary btn--sm', 'Añadir');
            add.type = 'button';
            add.addEventListener('click', function () {
                if (parsed.weight !== null) {
                    setInputValue(form.querySelector('input[name="weight_kg"]'), cleanNumber(parsed.weight));
                }
                if (parsed.reps !== null) {
                    setInputValue(form.querySelector('input[name="reps"]'), String(Math.round(parsed.reps)));
                }
                if (parsed.rpe !== null) {
                    setInputValue(form.querySelector('input[name="rpe"]'), cleanNumber(parsed.rpe));
                }
                chip.remove();
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                }
            });
            actions.appendChild(add);
        }

        var discard = el('button', 'btn-link', 'Descartar');
        discard.type = 'button';
        discard.addEventListener('click', function () { chip.remove(); });
        actions.appendChild(discard);

        chip.appendChild(actions);
        return chip;
    }

    /** Añade el botón de micrófono y su lógica a un formulario de serie. */
    function attach(form) {
        var slot = form.querySelector('[data-voice-slot]');
        if (!slot) {
            return;
        }

        // El resultado se enseña junto al micrófono, esté donde esté (en el
        // entreno, entreno-foco.js lo lleva a la hoja «Más opciones»).
        function host() {
            return slot.parentNode || form;
        }

        var mic = el('button', 'btn btn--secondary btn--sm voice-mic');
        mic.type = 'button';
        mic.setAttribute('aria-label', 'Dictar peso y repeticiones por voz');
        // Mismo trazo que el resto de iconos de la aplicación (helpers.php
        // icon('mic')), construido a mano: este archivo no tiene acceso a
        // los helpers de PHP.
        mic.innerHTML = '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" '
            + 'stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" '
            + 'aria-hidden="true" focusable="false"><path d="M12 15a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3ZM19 11a7 7 0 0 1-14 0M12 18v4"/></svg>';
        slot.appendChild(mic);

        var recognition = null;
        var listening = false;

        mic.addEventListener('click', function () {
            if (listening) {
                return;
            }

            // Se crea una instancia nueva cada vez: es lo más fiable entre
            // navegadores (reutilizar una misma instancia tras un error o
            // un "end" da problemas en algunas versiones de Safari).
            recognition = new Recognition();
            recognition.lang = 'es-ES';
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            listening = true;
            mic.classList.add('is-listening');
            mic.setAttribute('aria-pressed', 'true');

            recognition.addEventListener('result', function (event) {
                var transcript = event.results[0][0].transcript;
                var parsed = parseWorkoutPhrase(transcript);

                var existing = host().querySelector('.voice-chip');
                if (existing) {
                    existing.remove();
                }
                host().appendChild(buildChip(form, transcript, parsed));
            });

            recognition.addEventListener('error', function () {
                var existing = host().querySelector('.voice-chip');
                if (existing) {
                    existing.remove();
                }
                var chip = el('div', 'voice-chip voice-chip--error');
                chip.appendChild(el('span', null, 'No se ha podido escuchar. Revisa el permiso del micrófono e inténtalo de nuevo.'));
                host().appendChild(chip);
                window.setTimeout(function () { chip.remove(); }, 5000);
            });

            recognition.addEventListener('end', function () {
                listening = false;
                mic.classList.remove('is-listening');
                mic.setAttribute('aria-pressed', 'false');
            });

            try {
                recognition.start();
            } catch (error) {
                listening = false;
                mic.classList.remove('is-listening');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!Recognition) {
            return; // Firefox y navegadores sin Web Speech API: no se añade el botón.
        }

        document.querySelectorAll('[data-set-form]').forEach(attach);
    });
})(typeof window !== 'undefined' ? window : globalThis);

/* =====================================================================
   Tests rápidos (Node): node public/assets/js/voz.js
   No usan ningún framework para no añadir una dependencia solo para esto.
   ===================================================================== */
if (typeof require !== 'undefined' && typeof module !== 'undefined' && require.main === module) {
    var voz = module.exports;
    var fails = 0;

    function assertEqual(actual, expected, label) {
        var ok = JSON.stringify(actual) === JSON.stringify(expected);
        if (!ok) {
            fails++;
            console.error('FALLO: ' + label + ' -> esperaba ' + JSON.stringify(expected) + ', obtuve ' + JSON.stringify(actual));
        } else {
            console.log('OK: ' + label);
        }
    }

    assertEqual(voz.parseSpanishNumber('ochenta y cinco'), 85, 'ochenta y cinco');
    assertEqual(voz.parseSpanishNumber('85'), 85, '85 (dígitos)');
    assertEqual(voz.parseSpanishNumber('doce'), 12, 'doce');
    assertEqual(voz.parseSpanishNumber('cero'), 0, 'cero');
    assertEqual(voz.parseSpanishNumber('ochenta y dos coma cinco'), 82.5, 'ochenta y dos coma cinco');
    assertEqual(voz.parseSpanishNumber('82,5'), 82.5, '82,5 (dígitos con coma)');
    assertEqual(voz.parseSpanishNumber('ciento veinte'), 120, 'ciento veinte');
    assertEqual(voz.parseSpanishNumber('siete con cinco'), 7.5, 'siete con cinco');

    assertEqual(voz.parseWorkoutPhrase('ochenta y cinco por ocho'), { weight: 85, reps: 8, rpe: null }, 'ochenta y cinco por ocho');
    assertEqual(voz.parseWorkoutPhrase('85 por 8'), { weight: 85, reps: 8, rpe: null }, '85 por 8');
    assertEqual(voz.parseWorkoutPhrase('60 kilos 12 repeticiones'), { weight: 60, reps: 12, rpe: null }, '60 kilos 12 repeticiones');
    assertEqual(voz.parseWorkoutPhrase('RPE 8'), { weight: null, reps: null, rpe: 8 }, 'RPE 8');
    assertEqual(
        voz.parseWorkoutPhrase('ochenta y cinco por ocho rpe siete'),
        { weight: 85, reps: 8, rpe: 7 },
        'ochenta y cinco por ocho rpe siete'
    );
    assertEqual(
        voz.parseWorkoutPhrase('ochenta y dos coma cinco kilos doce repeticiones'),
        { weight: 82.5, reps: 12, rpe: null },
        'ochenta y dos coma cinco kilos doce repeticiones'
    );

    if (fails > 0) {
        console.error(fails + ' test(s) fallidos');
        process.exit(1);
    } else {
        console.log('Todos los tests de voz.js pasan.');
    }
}

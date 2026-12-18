/* =====================================================================
   Fuerzalia · acceso, bienvenida y test de fuerza («Patio»)

   - Ver u ocultar la contraseña ([data-pass-toggle]).
   - Requisitos de la contraseña que se marcan al escribir ([data-pass-reqs]).
   - Volver a intentarlo en las páginas de error ([data-history-back]).
   - Pesos de partida de la bienvenida: «Empezarás con X kg» ([data-lift]).
   - Test de fuerza paso a paso ([data-strength-wizard]): un ejercicio
     por pantalla, con la fuerza estimada al vuelo. Sin JavaScript se ven
     todos los ejercicios a la vez y el formulario se envía igual.

   Las cuentas son las de StrengthTestService/StrengthCalculator:
   Epley (peso × (1 + reps / 30), con 1 repetición el propio peso, hasta
   15 repeticiones) y peso de arranque = 70 % al disco de 2,5 kg.
   ===================================================================== */
(function () {
    'use strict';

    document.documentElement.classList.add('ac-js');

    var MAX_REPS = 15;
    var START = 0.70;
    var STEP = 2.5;

    function num(value) {
        var n = parseFloat(String(value || '').replace(',', '.'));
        return isFinite(n) ? n : 0;
    }

    function epley(kg, reps) {
        if (kg <= 0 || reps <= 0 || reps > MAX_REPS) {
            return null;
        }
        return reps === 1 ? kg : kg * (1 + reps / 30);
    }

    function startLoad(oneRm) {
        return Math.round((oneRm * START) / STEP) * STEP;
    }

    function fmt(n) {
        return (Math.round(n * 10) / 10).toLocaleString('es-ES', { maximumFractionDigits: 1 });
    }

    /* Ver la contraseña */
    function passToggles() {
        document.querySelectorAll('[data-pass-toggle]').forEach(function (btn) {
            var input = document.getElementById(btn.getAttribute('data-pass-toggle'));
            if (!input) {
                return;
            }
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Ocultar la contraseña' : 'Mostrar la contraseña');
                input.focus();
            });
        });
    }

    /* Requisitos de la contraseña */
    function passReqs() {
        document.querySelectorAll('[data-pass-reqs]').forEach(function (list) {
            var input = document.getElementById(list.getAttribute('data-pass-reqs'));
            if (!input) {
                return;
            }
            var rules = {
                len: function (v) { return v.length >= 8; },
                mix: function (v) { return /[A-Za-z]/.test(v) && /[0-9]/.test(v); }
            };
            function paint() {
                list.querySelectorAll('[data-req]').forEach(function (li) {
                    var rule = rules[li.getAttribute('data-req')];
                    li.classList.toggle('is-ok', !!rule && rule(input.value));
                });
            }
            input.addEventListener('input', paint);
            paint();
        });
    }

    /* Páginas de error: volver atrás si se puede */
    function historyBack() {
        document.querySelectorAll('[data-history-back]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                if (window.history.length > 1 && document.referrer) {
                    event.preventDefault();
                    window.history.back();
                }
            });
        });
    }

    /* Bienvenida: pesos de partida */
    function lifts() {
        document.querySelectorAll('[data-lift]').forEach(function (card) {
            var kg = card.querySelector('[data-lift-kg]');
            var reps = card.querySelector('[data-lift-reps]');
            var tip = card.querySelector('[data-lift-tip]');
            if (!kg || !reps || !tip) {
                return;
            }
            function paint() {
                var r = Math.round(num(reps.value));
                var oneRm = epley(num(kg.value), r);
                tip.classList.toggle('is-warn', r > MAX_REPS);
                if (r > MAX_REPS) {
                    tip.textContent = 'Con más de ' + MAX_REPS + ' veces no podemos calcularlo: prueba con más peso.';
                } else if (oneRm === null) {
                    tip.textContent = '';
                } else {
                    tip.textContent = 'Empezarás con ' + fmt(startLoad(oneRm)) + ' kg y subiremos poco a poco.';
                }
            }
            kg.addEventListener('input', paint);
            reps.addEventListener('input', paint);
            paint();
        });
    }

    /* Test de fuerza paso a paso */
    function wizard() {
        var form = document.querySelector('[data-strength-wizard]');
        if (!form) {
            return;
        }
        var steps = Array.prototype.slice.call(form.querySelectorAll('[data-test-step]'));
        if (steps.length < 2) {
            return;
        }
        var bars = form.querySelectorAll('[data-test-bar] > span');
        var count = form.querySelector('[data-test-count]');
        var tally = form.querySelector('[data-test-tally]');
        var min = parseInt(form.getAttribute('data-min') || '3', 10);
        var current = 0;

        form.classList.add('is-wizard');

        function filled() {
            return steps.filter(function (step) {
                var kg = num(step.querySelector('[data-test-kg]').value);
                var r = Math.round(num(step.querySelector('[data-test-reps]').value));
                return epley(kg, r) !== null;
            }).length;
        }

        function estimate(step) {
            var box = step.querySelector('[data-test-estimate]');
            var kg = num(step.querySelector('[data-test-kg]').value);
            var r = Math.round(num(step.querySelector('[data-test-reps]').value));
            var oneRm = epley(kg, r);
            if (!box) {
                return;
            }
            box.classList.toggle('is-warn', r > MAX_REPS);
            if (r > MAX_REPS) {
                box.classList.add('is-on');
                box.innerHTML = '';
                box.appendChild(line('Con más de ' + MAX_REPS + ' repeticiones el cálculo no es fiable. Prueba con más peso.'));
            } else if (oneRm === null) {
                box.classList.remove('is-on');
                box.innerHTML = '';
            } else {
                box.classList.add('is-on');
                box.innerHTML = '';
                box.appendChild(line('Tu fuerza estimada: ', fmt(oneRm) + ' kg'));
                box.appendChild(line('Tu rutina empezará con ', fmt(startLoad(oneRm)) + ' kg', '.'));
            }
        }

        function line(text, strong, after) {
            var span = document.createElement('span');
            span.appendChild(document.createTextNode(text));
            if (strong) {
                var b = document.createElement('strong');
                b.textContent = strong;
                span.appendChild(b);
            }
            if (after) {
                span.appendChild(document.createTextNode(after));
            }
            return span;
        }

        function show(index, focus) {
            current = Math.max(0, Math.min(steps.length - 1, index));
            steps.forEach(function (step, i) {
                step.classList.toggle('is-current', i === current);
            });
            Array.prototype.forEach.call(bars, function (bar, i) {
                bar.classList.toggle('is-done', i <= current);
            });
            if (count) {
                count.textContent = 'Ejercicio ' + (current + 1) + ' de ' + steps.length;
            }
            var bar = form.querySelector('[data-test-bar]');
            if (bar) {
                bar.setAttribute('aria-valuenow', String(current + 1));
            }
            form.classList.toggle('is-last', current === steps.length - 1);
            paintTally();
            if (focus) {
                var name = steps[current].querySelector('.ac-test__name');
                if (name) {
                    name.setAttribute('tabindex', '-1');
                    name.focus({ preventScroll: true });
                }
                var top = form.getBoundingClientRect().top + window.scrollY - 16;
                window.scrollTo({ top: Math.max(0, top), behavior: 'auto' });
            }
        }

        function paintTally() {
            if (!tally) {
                return;
            }
            var n = filled();
            tally.textContent = n >= min
                ? 'Tienes ' + n + ' ejercicios apuntados.'
                : 'Llevas ' + n + ' de ' + min + ' ejercicios: hacen falta al menos ' + min + '.';
        }

        steps.forEach(function (step, i) {
            step.querySelectorAll('input').forEach(function (input) {
                input.addEventListener('input', function () {
                    estimate(step);
                    paintTally();
                });
            });
            estimate(step);
            var next = step.querySelector('[data-test-next]');
            var skip = step.querySelector('[data-test-skip]');
            if (next) {
                next.addEventListener('click', function () { show(i + 1, true); });
            }
            if (skip) {
                skip.addEventListener('click', function () {
                    step.querySelectorAll('input').forEach(function (input) { input.value = ''; });
                    estimate(step);
                    show(i + 1, true);
                });
            }
            var prev = step.querySelector('[data-test-prev]');
            if (prev) {
                prev.addEventListener('click', function () { show(i - 1, true); });
            }
        });

        // Intro en el último campo de un paso: pasa al siguiente en vez de enviar.
        form.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && event.target.matches('[data-test-reps]') && current < steps.length - 1) {
                event.preventDefault();
                show(current + 1, true);
            }
        });

        show(0, false);
    }

    document.addEventListener('DOMContentLoaded', function () {
        passToggles();
        passReqs();
        historyBack();
        lifts();
        wizard();
    });
}());

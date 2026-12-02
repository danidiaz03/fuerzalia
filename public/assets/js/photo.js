/* =====================================================================
   Fuerzalia - Foto de una comida, comida por texto y foto de una etiqueta.

   Mejora progresiva sobre formularios que funcionan solos:
   1. Vista previa y REDUCCIÓN de la foto en el navegador (lado mayor a
      1280 px, JPEG al 82 %). Una foto de móvil pesa 3-5 MB; así viaja en
      unos 200-400 KB, cabe en cualquier límite de subida y la API la
      analiza igual de bien.
   2. Envío por fetch como JSON con la imagen en base64 (más el resto de
      campos del formulario) y salto a la página que devuelve el servidor.
      Lo usan tanto la foto de una comida (/nutricion/foto) como la de
      una etiqueta nutricional (/nutricion/alimentos/etiqueta): el
      formulario se marca con data-photo-form y pone su propio texto de
      espera en data-submit-text.
   3. El formulario de comida descrita en texto (data-text-form) también
      se envía por fetch, con el botón en estado «Analizando…».
   4. En la tabla de revisión, recálculo de los totales al editar.

   Si el navegador no puede decodificar la imagen (un HEIC en un navegador
   viejo, por ejemplo), se deja pasar el envío normal del formulario.
   ===================================================================== */

(function () {
    'use strict';

    const MAX_SIDE = 1280;
    const JPEG_QUALITY = 0.82;

    function hasApi() {
        return !!(window.Fuerzalia && window.Fuerzalia.apiFetch);
    }

    function toPath(url) {
        const base = (window.Fuerzalia && window.Fuerzalia.baseUrl) || '';
        return base && url.indexOf(base) === 0 ? url.slice(base.length) : url;
    }

    function num(value, decimals) {
        return Number(value).toLocaleString('es-ES', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    // -----------------------------------------------------------------
    // Paso 1: elegir, previsualizar y reducir la foto
    // -----------------------------------------------------------------

    /**
     * Carga un archivo en un <img>. Los navegadores actuales aplican la
     * orientación EXIF al dibujarlo en el canvas, así que la foto no sale
     * girada.
     */
    function loadImage(file) {
        return new Promise(function (resolve, reject) {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
            img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('No se pudo leer la imagen.')); };
            img.src = url;
        });
    }

    /** Devuelve un data URL JPEG con el lado mayor limitado a MAX_SIDE. */
    function shrink(img) {
        const ratio = Math.min(1, MAX_SIDE / Math.max(img.naturalWidth, img.naturalHeight));
        const width = Math.max(1, Math.round(img.naturalWidth * ratio));
        const height = Math.max(1, Math.round(img.naturalHeight * ratio));

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const ctx = canvas.getContext('2d');
        // Fondo blanco: un PNG con transparencia se convierte a JPEG sin quedar negro.
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(img, 0, 0, width, height);

        return canvas.toDataURL('image/jpeg', JPEG_QUALITY);
    }

    function setupPhotoForm(form) {
        const input = form.querySelector('[data-photo-input]');
        const preview = form.querySelector('[data-photo-preview]');
        const idle = form.querySelector('[data-dropzone-idle]');
        const change = form.querySelector('[data-dropzone-change]');
        const dropzone = form.querySelector('[data-dropzone]');
        const errorBox = form.querySelector('[data-photo-error]');
        const submit = form.querySelector('[data-photo-submit]');

        if (!input || !preview) {
            return;
        }

        let dataUrl = null;

        function showError(message) {
            if (!errorBox) {
                window.alert(message);
                return;
            }
            errorBox.textContent = message;
            errorBox.hidden = false;
        }

        function clearError() {
            if (errorBox) {
                errorBox.hidden = true;
                errorBox.textContent = '';
            }
        }

        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            dataUrl = null;
            clearError();

            if (!file) {
                return;
            }

            if (dropzone) {
                dropzone.classList.add('is-loading');
            }

            loadImage(file).then(function (img) {
                dataUrl = shrink(img);
                preview.src = dataUrl;
                preview.hidden = false;
                if (idle) { idle.hidden = true; }
                if (change) { change.hidden = false; }
                if (dropzone) { dropzone.classList.add('has-photo'); }
            }).catch(function () {
                // Sin vista previa el formulario normal sigue funcionando.
                preview.hidden = true;
                if (idle) { idle.hidden = false; }
            }).finally(function () {
                if (dropzone) {
                    dropzone.classList.remove('is-loading');
                }
            });
        });

        // Arrastrar y soltar en escritorio.
        if (dropzone) {
            ['dragenter', 'dragover'].forEach(function (name) {
                dropzone.addEventListener(name, function (event) {
                    event.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(function (name) {
                dropzone.addEventListener(name, function (event) {
                    event.preventDefault();
                    dropzone.classList.remove('is-dragover');
                });
            });
            dropzone.addEventListener('drop', function (event) {
                const files = event.dataTransfer && event.dataTransfer.files;
                if (files && files.length) {
                    input.files = files;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }

        form.addEventListener('submit', function (event) {
            if (!hasApi() || !dataUrl) {
                // Sin imagen reducida: envío multipart normal (o el servidor
                // dirá que falta la foto).
                if (!input.files || !input.files.length) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    showError('Haz o elige una foto primero.');
                }
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();
            clearError();

            // La imagen reducida más el resto de campos del formulario
            // (comida, pistas, fecha…); el archivo original y el token
            // no viajan: el token va en la cabecera.
            const body = { image: dataUrl };
            new FormData(form).forEach(function (value, key) {
                if (key !== '_token' && key !== input.name && typeof value === 'string') {
                    body[key] = value;
                }
            });

            if (submit) {
                submit.disabled = true;
                submit.dataset.originalHtml = submit.innerHTML;
                submit.textContent = form.dataset.submitText || 'Analizando la foto…';
            }
            form.classList.add('is-busy');

            window.Fuerzalia.apiFetch(toPath(form.getAttribute('action')), {
                method: 'POST',
                body: body
            }).then(function (response) {
                window.location.href = response.redirect;
            }).catch(function (error) {
                showError(error.message);
                form.classList.remove('is-busy');
                if (submit) {
                    submit.disabled = false;
                    submit.innerHTML = submit.dataset.originalHtml || 'Analizar';
                }
            });
        });
    }

    // -----------------------------------------------------------------
    // Alternativa: describir la comida con palabras
    // -----------------------------------------------------------------

    function setupTextForm(form) {
        const textarea = form.querySelector('[data-text-input]');
        const errorBox = form.querySelector('[data-text-error]');
        const submit = form.querySelector('[data-text-submit]');

        if (!textarea) {
            return;
        }

        function showError(message) {
            if (!errorBox) {
                window.alert(message);
                return;
            }
            errorBox.textContent = message;
            errorBox.hidden = false;
        }

        form.addEventListener('submit', function (event) {
            if (errorBox) {
                errorBox.hidden = true;
                errorBox.textContent = '';
            }

            const text = textarea.value.trim();

            if (text.length < 3) {
                event.preventDefault();
                event.stopImmediatePropagation();
                showError('Describe qué has comido con un poco más de detalle.');
                textarea.focus();
                return;
            }

            if (!hasApi()) {
                // Envío normal: app.js pondrá el botón en «Analizando…».
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            const body = {};
            new FormData(form).forEach(function (value, key) {
                if (key !== '_token' && typeof value === 'string') {
                    body[key] = value;
                }
            });
            body.text = text;

            if (submit) {
                submit.disabled = true;
                submit.dataset.originalHtml = submit.innerHTML;
                submit.textContent = form.dataset.submitText || 'Analizando…';
            }
            form.classList.add('is-busy');
            textarea.readOnly = true;

            window.Fuerzalia.apiFetch(toPath(form.getAttribute('action')), {
                method: 'POST',
                body: body
            }).then(function (response) {
                window.location.href = response.redirect;
            }).catch(function (error) {
                showError(error.message);
                form.classList.remove('is-busy');
                textarea.readOnly = false;
                if (submit) {
                    submit.disabled = false;
                    submit.innerHTML = submit.dataset.originalHtml || 'Analizar el texto';
                }
            });
        });
    }

    // -----------------------------------------------------------------
    // Paso 2: totales en vivo al editar la tabla
    // -----------------------------------------------------------------

    function setupEstimateTable(table) {
        // Los totales están al pie de la tabla y en el resumen grande de
        // arriba (fuera de la tabla, dentro del mismo formulario).
        const scope = table.closest('form') || table;
        const totals = {};
        scope.querySelectorAll('[data-total]').forEach(function (cell) {
            const key = cell.getAttribute('data-total');
            (totals[key] = totals[key] || []).push(cell);
        });
        const put = function (key, text, strong) {
            (totals[key] || []).forEach(function (cell) {
                if (strong && cell.tagName === 'TD') {
                    cell.innerHTML = '<strong>' + text + '</strong>';
                } else {
                    cell.textContent = text;
                }
            });
        };

        function refresh() {
            const sum = { grams: 0, kcal: 0, protein_g: 0, carbs_g: 0, fat_g: 0 };

            table.querySelectorAll('[data-estimate-row]').forEach(function (row) {
                const include = row.querySelector('[data-row-include]');
                const active = !include || include.checked;
                row.classList.toggle('is-excluded', !active);

                if (!active) {
                    return;
                }

                const grams = row.querySelector('input[name$="[grams]"]');
                sum.grams += parseFloat(grams && grams.value) || 0;

                row.querySelectorAll('[data-row-macro]').forEach(function (field) {
                    const key = field.getAttribute('data-row-macro');
                    sum[key] += parseFloat(field.value) || 0;
                });
            });

            put('grams', num(sum.grams, 0));
            put('kcal', num(sum.kcal, 0), true);
            put('protein_g', num(sum.protein_g, 1));
            put('carbs_g', num(sum.carbs_g, 1));
            put('fat_g', num(sum.fat_g, 1));
        }

        table.addEventListener('input', refresh);
        table.addEventListener('change', refresh);
        refresh();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-photo-form]').forEach(setupPhotoForm);
        document.querySelectorAll('[data-text-form]').forEach(setupTextForm);
        document.querySelectorAll('[data-estimate-table]').forEach(setupEstimateTable);
    });
})();

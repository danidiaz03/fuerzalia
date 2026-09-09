/* =====================================================================
   Fuerzalia - Foto de una comida.

   Mejora progresiva sobre un formulario multipart que funciona solo:
   1. Vista previa y REDUCCIÓN de la foto en el navegador (lado mayor a
      1280 px, JPEG al 82 %). Una foto de móvil pesa 3-5 MB; así viaja en
      unos 200-400 KB, cabe en cualquier límite de subida y la API la
      analiza igual de bien.
   2. Envío por fetch como JSON con la imagen en base64 y salto a la
      página de resultados que devuelve el servidor.
   3. En la tabla de revisión, recálculo de los totales al editar.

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

            const data = new FormData(form);

            if (submit) {
                submit.disabled = true;
                submit.dataset.originalHtml = submit.innerHTML;
                submit.textContent = 'Analizando la foto…';
            }
            form.classList.add('is-busy');

            window.Fuerzalia.apiFetch(toPath(form.getAttribute('action')), {
                method: 'POST',
                body: {
                    image: dataUrl,
                    hint: data.get('hint') || '',
                    meal_type: data.get('meal_type') || 'lunch',
                    entry_date: data.get('entry_date') || ''
                }
            }).then(function (response) {
                window.location.href = response.redirect;
            }).catch(function (error) {
                showError(error.message);
                form.classList.remove('is-busy');
                if (submit) {
                    submit.disabled = false;
                    submit.innerHTML = submit.dataset.originalHtml || 'Analizar la foto';
                }
            });
        });
    }

    // -----------------------------------------------------------------
    // Paso 2: totales en vivo al editar la tabla
    // -----------------------------------------------------------------

    function setupEstimateTable(table) {
        const totals = {};
        table.querySelectorAll('[data-total]').forEach(function (cell) {
            totals[cell.getAttribute('data-total')] = cell;
        });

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

            if (totals.grams) { totals.grams.textContent = num(sum.grams, 0); }
            if (totals.kcal) { totals.kcal.innerHTML = '<strong>' + num(sum.kcal, 0) + '</strong>'; }
            if (totals.protein_g) { totals.protein_g.textContent = num(sum.protein_g, 1); }
            if (totals.carbs_g) { totals.carbs_g.textContent = num(sum.carbs_g, 1); }
            if (totals.fat_g) { totals.fat_g.textContent = num(sum.fat_g, 1); }
        }

        table.addEventListener('input', refresh);
        table.addEventListener('change', refresh);
        refresh();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-photo-form]').forEach(setupPhotoForm);
        document.querySelectorAll('[data-estimate-table]').forEach(setupEstimateTable);
    });
})();

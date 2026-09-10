<?php
/**
 * Fuerzalia - Lectura y validación de una imagen enviada por el usuario.
 *
 * Lo comparten la foto de una comida (NutritionController) y la foto de
 * una etiqueta nutricional (FoodController). Admite las dos formas en que
 * puede llegar la imagen:
 *   - por fetch, como data URL en un cuerpo JSON (ya reducida en el navegador)
 *   - por un formulario multipart normal, sin JavaScript
 *
 * En ambos casos el tipo se deduce del CONTENIDO con getimagesizefromstring(),
 * no del nombre ni de lo que diga el navegador, y el tamaño se limita a
 * AIService::IMAGE_MAX_BYTES. La imagen nunca se guarda: se devuelve en
 * base64 para mandarla a la API y se descarta.
 */

declare(strict_types=1);

trait ReadsImageInput
{
    /** Motivo por el que se rechazó la última imagen. */
    private string $imageError = 'No se ha recibido ninguna imagen válida.';

    /**
     * Imagen enviada por fetch como data URL: data:image/jpeg;base64,....
     *
     * @return array{base64:string, mime:string}|null
     */
    private function imageFromDataUrl(string $dataUrl): ?array
    {
        if (preg_match('#^data:(image/[a-z0-9.+-]+);base64,(.+)$#is', trim($dataUrl), $m) !== 1) {
            $this->imageError = 'La imagen no llegó en un formato reconocible.';

            return null;
        }

        return $this->validatedImage(base64_decode($m[2], true));
    }

    /**
     * Imagen subida con un formulario multipart normal (sin JavaScript).
     *
     * @return array{base64:string, mime:string}|null
     */
    private function imageFromUpload(string $field): ?array
    {
        $file = $_FILES[$field] ?? null;

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $this->imageError = 'Haz o elige una foto primero.';

            return null;
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            $this->imageError = in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'La foto pesa demasiado para este servidor. Prueba con una más pequeña o activa JavaScript, que la reduce antes de subirla.'
                : 'No se pudo subir la foto. Inténtalo de nuevo.';

            return null;
        }

        if (!is_uploaded_file((string) $file['tmp_name'])) {
            $this->imageError = 'La subida no es válida.';

            return null;
        }

        return $this->validatedImage(file_get_contents((string) $file['tmp_name']));
    }

    /**
     * Comprueba que los bytes son una imagen admitida y no demasiado grande.
     * El tipo se deduce del contenido, no del nombre ni de lo que diga el
     * navegador: así no se cuela nada que no sea una imagen.
     *
     * @return array{base64:string, mime:string}|null
     */
    private function validatedImage(string|false $bytes): ?array
    {
        if ($bytes === false || $bytes === '') {
            $this->imageError = 'La imagen llegó vacía.';

            return null;
        }

        if (strlen($bytes) > AIService::IMAGE_MAX_BYTES) {
            $this->imageError = 'La imagen pesa más de 3 MB. Reduce su tamaño antes de subirla.';

            return null;
        }

        $info = @getimagesizefromstring($bytes);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';

        if (!in_array($mime, AIService::IMAGE_TYPES, true)) {
            $this->imageError = 'Formato no admitido. Usa JPG, PNG o WebP.';

            return null;
        }

        return ['base64' => base64_encode($bytes), 'mime' => $mime];
    }
}

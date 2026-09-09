<?php
/**
 * Fuerzalia - Validación y saneado de entrada.
 *
 * Uso típico:
 *   $v = new Validator($_POST);
 *   $v->required('email', 'El email es obligatorio')->email('email');
 *   $v->required('password')->minLength('password', 8);
 *   if ($v->fails()) { ... $v->errors() ... }
 */

declare(strict_types=1);

final class Validator
{
    /** @var array<string, mixed> */
    private array $data;

    /** @var array<string, string> campo => primer mensaje de error */
    private array $errors = [];

    /** @param array<string, mixed> $data */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    // -----------------------------------------------------------------
    // Lectura de valores
    // -----------------------------------------------------------------

    /** Valor bruto de un campo (recortado si es texto). */
    public function value(string $field, mixed $default = null): mixed
    {
        $value = $this->data[$field] ?? $default;

        return is_string($value) ? trim($value) : $value;
    }

    /** Valor como texto limpio, sin saltos de línea raros ni caracteres de control. */
    public function string(string $field, string $default = ''): string
    {
        $value = $this->value($field, $default);

        if (!is_scalar($value)) {
            return $default;
        }

        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $value);

        return trim((string) $clean);
    }

    /** Valor como entero, o null si está vacío. */
    public function int(string $field): ?int
    {
        $value = $this->value($field);

        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_INT) === false ? null : (int) $value;
    }

    /** Valor como decimal, aceptando coma o punto como separador. */
    public function float(string $field): ?float
    {
        $value = $this->value($field);

        if ($value === null || $value === '') {
            return null;
        }

        $normalized = str_replace(',', '.', (string) $value);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    /** Valor de una casilla de verificación. */
    public function bool(string $field): bool
    {
        $value = $this->value($field);

        return in_array($value, ['1', 1, true, 'on', 'true', 'yes'], true);
    }

    /** Fecha en formato Y-m-d, o null si no es válida. */
    public function date(string $field): ?string
    {
        $value = (string) $this->value($field, '');

        if ($value === '') {
            return null;
        }

        $dt = DateTime::createFromFormat('Y-m-d', $value);

        return ($dt && $dt->format('Y-m-d') === $value) ? $value : null;
    }

    // -----------------------------------------------------------------
    // Reglas
    // -----------------------------------------------------------------

    public function required(string $field, string $message = 'Este campo es obligatorio.'): self
    {
        $value = $this->value($field);

        if ($value === null || $value === '' || (is_array($value) && $value === [])) {
            $this->addError($field, $message);
        }

        return $this;
    }

    public function email(string $field, string $message = 'El email no tiene un formato válido.'): self
    {
        $value = (string) $this->value($field, '');

        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, $message);
        }

        return $this;
    }

    public function minLength(string $field, int $min, ?string $message = null): self
    {
        $value = (string) $this->value($field, '');

        if ($value !== '' && mb_strlen($value) < $min) {
            $this->addError($field, $message ?? "Debe tener al menos {$min} caracteres.");
        }

        return $this;
    }

    public function maxLength(string $field, int $max, ?string $message = null): self
    {
        $value = (string) $this->value($field, '');

        if (mb_strlen($value) > $max) {
            $this->addError($field, $message ?? "No puede superar los {$max} caracteres.");
        }

        return $this;
    }

    public function matches(string $field, string $otherField, string $message = 'Los valores no coinciden.'): self
    {
        if ((string) $this->value($field, '') !== (string) $this->value($otherField, '')) {
            $this->addError($field, $message);
        }

        return $this;
    }

    /** El valor debe estar dentro de una lista cerrada (protege los ENUM). */
    public function in(string $field, array $allowed, string $message = 'Valor no permitido.'): self
    {
        $value = $this->value($field);

        if ($value !== null && $value !== '' && !in_array((string) $value, $allowed, true)) {
            $this->addError($field, $message);
        }

        return $this;
    }

    public function numericBetween(string $field, float $min, float $max, ?string $message = null): self
    {
        $value = $this->float($field);

        if ($value === null) {
            $raw = $this->value($field);
            if ($raw !== null && $raw !== '') {
                $this->addError($field, 'Debe ser un número.');
            }

            return $this;
        }

        if ($value < $min || $value > $max) {
            $this->addError(
                $field,
                $message ?? sprintf('Debe estar entre %s y %s.', rtrim(rtrim(number_format($min, 2, ',', ''), '0'), ','), rtrim(rtrim(number_format($max, 2, ',', ''), '0'), ','))
            );
        }

        return $this;
    }

    public function validDate(string $field, string $message = 'La fecha no es válida.'): self
    {
        $raw = (string) $this->value($field, '');

        if ($raw !== '' && $this->date($field) === null) {
            $this->addError($field, $message);
        }

        return $this;
    }

    /**
     * Regla libre: si la condición es falsa, se añade el error.
     */
    public function check(string $field, bool $condition, string $message): self
    {
        if (!$condition) {
            $this->addError($field, $message);
        }

        return $this;
    }

    /**
     * Comprueba que una contraseña es razonablemente fuerte.
     */
    public function password(string $field, int $min = 8): self
    {
        $value = (string) $this->value($field, '');

        if ($value === '') {
            return $this;
        }

        // Un byte nulo hace que password_hash() lance ValueError en PHP 8.
        // No hay ninguna razón legítima para tenerlo en una contraseña.
        if (str_contains($value, "\0")) {
            $this->addError($field, 'La contraseña contiene caracteres no permitidos.');

            return $this;
        }

        if (mb_strlen($value) < $min) {
            $this->addError($field, "La contraseña debe tener al menos {$min} caracteres.");

            return $this;
        }

        if (preg_match('/[A-Za-z]/', $value) !== 1 || preg_match('/[0-9]/', $value) !== 1) {
            $this->addError($field, 'La contraseña debe combinar letras y números.');
        }

        return $this;
    }

    // -----------------------------------------------------------------
    // Resultado
    // -----------------------------------------------------------------

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** Primer mensaje de error, útil para respuestas JSON. */
    public function firstError(): ?string
    {
        return $this->errors === [] ? null : reset($this->errors);
    }

    /** Solo se conserva el primer error de cada campo. */
    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }
}

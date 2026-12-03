<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validator — validasi input server-side.
 *
 * Penggunaan:
 *   $v = new Validator($_POST);
 *   $v->required('nama', 'Nama wajib diisi')
 *     ->maxLength('nama', 100)
 *     ->email('email');
 *   if ($v->fails()) { ... $v->errors() ... }
 */
class Validator
{
    private array $data;
    /** @var array<string, string[]> */
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    // ── Aturan validasi ──────────────────────────────────────────────────

    public function required(string $field, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = trim((string)($this->data[$field] ?? ''));
        if ($value === '') {
            $this->addError($field, "{$label} wajib diisi.");
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->addError($field, "{$label} minimal {$min} karakter.");
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if (mb_strlen($value) > $max) {
            $this->addError($field, "{$label} maksimal {$max} karakter.");
        }
        return $this;
    }

    public function email(string $field, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "{$label} harus berupa alamat email yang valid.");
        }
        return $this;
    }

    public function numeric(string $field, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value !== '' && !is_numeric($value)) {
            $this->addError($field, "{$label} harus berupa angka.");
        }
        return $this;
    }

    public function integer(string $field, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
            $this->addError($field, "{$label} harus berupa bilangan bulat.");
        }
        return $this;
    }

    public function min(string $field, float $min, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value !== '' && is_numeric($value) && (float)$value < $min) {
            $this->addError($field, "{$label} minimal {$min}.");
        }
        return $this;
    }

    public function max(string $field, float $max, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value !== '' && is_numeric($value) && (float)$value > $max) {
            $this->addError($field, "{$label} maksimal {$max}.");
        }
        return $this;
    }

    public function date(string $field, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $value);
            if (!$d || $d->format('Y-m-d') !== $value) {
                $this->addError($field, "{$label} harus berupa tanggal yang valid (YYYY-MM-DD).");
            }
        }
        return $this;
    }

    public function inList(string $field, array $allowed, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->addError($field, "{$label} tidak valid.");
        }
        return $this;
    }

    public function unique(string $field, string $table, string $column, ?int $excludeId = null, string $label = ''): static
    {
        $label = $label ?: $field;
        $value = (string)($this->data[$field] ?? '');
        if ($value === '') return $this;

        $db  = Database::getInstance();
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
        $params = [$value];
        if ($excludeId !== null) {
            $sql     .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if ((int)$stmt->fetchColumn() > 0) {
            $this->addError($field, "{$label} sudah digunakan.");
        }
        return $this;
    }

    // ── Hasil ────────────────────────────────────────────────────────────

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    /** @return array<string, string[]> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** Ambil error pertama untuk satu field (berguna di view) */
    public function firstError(string $field): string
    {
        return $this->errors[$field][0] ?? '';
    }

    /** Semua error dalam satu array rata */
    public function allErrors(): array
    {
        $flat = [];
        foreach ($this->errors as $msgs) {
            foreach ($msgs as $m) {
                $flat[] = $m;
            }
        }
        return $flat;
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    /** Ambil nilai input (untuk repopulate form) */
    public function old(string $field, mixed $default = ''): mixed
    {
        return $this->data[$field] ?? $default;
    }
}

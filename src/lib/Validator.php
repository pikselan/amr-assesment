<?php
declare(strict_types=1);

namespace App\Lib;

use DateTimeImmutable;
use DateTimeZone;
use App\Exceptions\ValidationException;

final class Validator
{
    /** @var array<string,mixed> */
    private array $data;
    /** @var array<string,string> */
    private array $rules;
    /** @var array<string,string> */
    private array $messages;
    /** @var array<string,string> */
    private array $attributes;
    /** @var array<string,string> */
    private array $errors = [];

    /**
     * @param array<string,mixed> $data
     * @param array<string,string|array<int,string>> $rules
     */
    private function __construct(array $data, array $rules, array $messages = [], array $attributes = [])
    {
        $this->data = $data;
        $this->rules = [];
        foreach ($rules as $field => $fieldRules) {
            $this->rules[$field] = is_array($fieldRules) ? implode('|', $fieldRules) : (string) $fieldRules;
        }
        $this->messages = $messages;
        $this->attributes = $attributes;
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,string|array<int,string>> $rules
     */
    public static function make(array $data, array $rules, array $messages = [], array $attributes = []): self
    {
        return new self($data, $rules, $messages, $attributes);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<string,string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string,mixed>
     */
    public function validated(): array
    {
        $validated = [];
        foreach (array_keys($this->rules) as $field) {
            if (array_key_exists($field, $this->data)) {
                $validated[$field] = $this->data[$field];
            }
        }
        return $validated;
    }

    /**
     * @return array<string,mixed>
     */
    public function validate(): array
    {
        foreach (array_keys($this->rules) as $field) {
            if (!array_key_exists($field, $this->data)) {
                continue;
            }
            $this->validateField($field, $this->rules[$field], $this->data[$field]);
        }
        if ($this->errors !== []) {
            throw new ValidationException($this->errors);
        }
        return $this->validated();
    }

    private function validateField(string $field, string $rules, mixed $value): void
    {
        if ($rules === '') {
            return;
        }
        foreach (explode('|', $rules) as $rule) {
            [$name, $parameter] = $this->splitRule($rule);
            if ($name === 'nullable' && $value === null) {
                return;
            }
            if (!$this->passes($name, $parameter, $field, $value)) {
                $this->errors[$field] = $this->messageFor($name, $field, $parameter);
                return;
            }
        }
    }

    /**
     * @return array{0:string,1:?string}
     */
    private function splitRule(string $rule): array
    {
        $position = strpos($rule, ':');
        if ($position === false) {
            return [$rule, null];
        }
        return [substr($rule, 0, $position), substr($rule, $position + 1)];
    }

    private function passes(string $name, ?string $parameter, string $field, mixed $value): bool
    {
        if ($name === 'required') {
            return !$this->isEmpty($value);
        }
        if ($name === 'nullable') {
            return $value === null;
        }
        if ($name === 'string') {
            return is_string($value);
        }
        if ($name === 'integer') {
            return filter_var($value, FILTER_VALIDATE_INT) !== false;
        }
        if ($name === 'numeric') {
            return is_numeric($value);
        }
        if ($name === 'boolean') {
            return in_array(strtolower((string) $value), ['0', '1', 'true', 'false', 'yes', 'no'], true);
        }
        if ($name === 'email') {
            return filter_var((string) $value, FILTER_VALIDATE_EMAIL) !== false;
        }
        if ($name === 'min') {
            $limit = (int) $parameter;
            if (is_array($value)) {
                return count($value) >= $limit;
            }
            if (is_numeric($value)) {
                return (float) $value >= $limit;
            }
            return strlen((string) $value) >= $limit;
        }
        if ($name === 'max') {
            $limit = (int) $parameter;
            if (is_array($value)) {
                return count($value) <= $limit;
            }
            if (is_numeric($value)) {
                return (float) $value <= $limit;
            }
            return strlen((string) $value) <= $limit;
        }
        if ($name === 'between') {
            $limits = array_map('trim', explode(',', (string) $parameter));
            if (count($limits) !== 2 || !is_numeric($value)) {
                return false;
            }
            return (float) $value >= (float) $limits[0] && (float) $value <= (float) $limits[1];
        }
        if ($name === 'in') {
            $allowed = array_map('trim', explode(',', (string) $parameter));
            return in_array((string) $value, $allowed, true);
        }
        if ($name === 'date') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value)) {
                return false;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);
            return $date !== false && $date->format('Y-m-d') === $value;
        }
        if ($name === 'datetime') {
            $normalized = str_replace('T', ' ', (string) $value);
            if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(?::\d{2})?$/', $normalized)) {
                return false;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $normalized);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                return false;
            }
            return $date->format('Y-m-d H:i:s') === str_pad($normalized, 19, '0', STR_PAD_RIGHT);
        }
        if ($name === 'same') {
            $other = $this->data[$parameter] ?? null;
            return $value === $other;
        }
        if ($name === 'different') {
            $other = $this->data[$parameter] ?? null;
            return $value !== $other;
        }
        if ($name === 'array') {
            return is_array($value);
        }
        if ($name === 'size') {
            if (is_array($value)) {
                return count($value) === (int) $parameter;
            }
            return strlen((string) $value) === (int) $parameter;
        }
        if ($name === 'regex') {
            return preg_match($parameter, (string) $value) === 1;
        }
        return true;
    }

    private function isEmpty(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }
        if (is_string($value)) {
            return trim($value) === '';
        }
        if (is_array($value)) {
            return $value === [];
        }
        return false;
    }

    private function messageFor(string $name, string $field, ?string $parameter): string
    {
        $key = $field . '.' . $name;
        if (isset($this->messages[$key])) {
            return $this->messages[$key];
        }
        if (isset($this->messages[$name])) {
            return $this->messages[$name];
        }
        $label = $this->attributes[$field] ?? $field;
        $messages = [
            'required' => '{label} wajib diisi.',
            'nullable' => '{label} harus kosong atau null.',
            'string' => '{label} harus berupa teks.',
            'integer' => '{label} harus berupa bilangan bulat.',
            'numeric' => '{label} harus berupa angka.',
            'boolean' => '{label} harus benar/salah.',
            'email' => '{label} tidak dalam format email yang valid.',
            'min' => '{label} minimal ' . $parameter . '.',
            'max' => '{label} maksimal ' . $parameter . '.',
            'between' => '{label} harus di antara ' . $parameter . '.',
            'in' => '{label} tidak valid.',
            'date' => '{label} harus format YYYY-MM-DD.',
            'datetime' => '{label} harus format YYYY-MM-DD HH:MM.',
            'same' => '{label} harus sama dengan {other}.',
            'different' => '{label} harus berbeda dengan {other}.',
            'array' => '{label} harus berupa array.',
            'size' => '{label} jumlahnya salah.',
            'regex' => '{label} tidak valid.',
        ];
        $message = $messages[$name] ?? '{label} tidak valid.';
        $message = str_replace('{label}', $label, $message);
        if ($name === 'same' || $name === 'different') {
            $message = str_replace('{other}', $parameter ?? '', $message);
        }
        return $message;
    }
}

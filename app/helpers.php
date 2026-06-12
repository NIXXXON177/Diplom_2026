<?php

if (! function_exists('present')) {
    /**
     * Безопасный вывод значения в интерфейсе вместо null, пустой строки или литерала "null".
     */
    function present(mixed $value, string $empty = '—'): string
    {
        if ($value === null) {
            return $empty;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || strcasecmp($trimmed, 'null') === 0) {
                return $empty;
            }

            return $trimmed;
        }

        if (is_bool($value)) {
            return $value ? 'Да' : 'Нет';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d.m.Y H:i');
        }

        if (is_numeric($value)) {
            return (string) $value;
        }

        return (string) $value;
    }
}

if (! function_exists('present_date')) {
    function present_date(?\DateTimeInterface $value, string $format = 'd.m.Y', string $empty = '—'): string
    {
        return $value ? $value->format($format) : $empty;
    }
}

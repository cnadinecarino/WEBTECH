<?php
namespace App\Libraries;

final class Fields
{
    public static function text($value, string $label, int $max, bool $required = true): string
    {
        if (!is_scalar($value) && $value !== null) throw new \InvalidArgumentException($label . ' is invalid.');
        $text = trim((string) $value);
        if (($required && $text === '') || mb_strlen($text) > $max) {
            throw new \InvalidArgumentException($label . ($text === '' ? ' is required.' : ' is too long.'));
        }
        return $text;
    }

    public static function integer($value, string $label, int $min = 0, int $max = 1000000): int
    {
        if (!is_scalar($value) || !preg_match('/^\d+$/D', (string) $value) || (float) $value < $min || (float) $value > $max) {
            throw new \InvalidArgumentException($label . ' must be a whole number between ' . $min . ' and ' . $max . '.');
        }
        return (int) $value;
    }

    public static function cents($value): int
    {
        if (!is_scalar($value) || !preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D', (string) $value)) {
            throw new \InvalidArgumentException('Enter a valid price with no more than two decimal places.');
        }
        [$whole, $fraction] = array_pad(explode('.', (string) $value, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}

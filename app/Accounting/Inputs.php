<?php
declare(strict_types=1);

use App\Accounting\InputError;

function bookDate(): string { return date('Y-m-d'); }

function field(array $input, string $key, int $max = 180, bool $required = true): string
{
    $raw = $input[$key] ?? '';
    if (!is_scalar($raw)) throw new InputError('Format isian tidak valid.');
    $value = trim((string) $raw);
    if (($required && $value === '') || mb_strlen($value) > $max) {
        throw new InputError('Lengkapi isian wajib dan periksa panjang teks.');
    }
    return $value;
}

function whole(mixed $value, int $min = 1, int $max = 999999999999): int
{
    if (!is_scalar($value) || !preg_match('/^\d{1,12}$/D', (string) $value) || $value < $min || $value > $max) {
        throw new InputError('Masukkan angka bulat dalam rentang yang valid.');
    }
    return (int) $value;
}

function taxRate(mixed $value): int
{
    if (!is_scalar($value) || !preg_match('/^(\d{1,3})(?:[.,](\d{1,2}))?$/D', (string) $value, $parts)) {
        throw new InputError('Persentase pajak maksimal dua angka desimal.');
    }
    $rate = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    if ($rate > 10000) throw new InputError('Persentase pajak harus antara 0 dan 100.');
    return $rate;
}

function day(mixed $value): string
{
    if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        throw new InputError('Tanggal tidak valid.');
    }
    return $value;
}

function billingMonth(mixed $value): string
{
    if (!is_string($value)) throw new InputError('Periode tidak valid.');
    day($value . '-01');
    return $value;
}

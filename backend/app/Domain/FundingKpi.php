<?php

namespace App\Domain;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class FundingKpi
{
    public const PRODUCTS = ['tabungan' => 'Tabungan', 'deposito' => 'Deposito'];
    public const NEW_FUNDS = 'Dana masuk dari luar bank';
    public const TOP_UP = 'Tambahan dana saat perpanjangan deposito';
    public const INTERNAL = 'Pemindahan dana internal';
    public const ROLLOVER = 'Perpanjangan deposito tanpa tambahan dana';

    public static function activity(int $team, int $author): string
    {
        $existing = DB::table('kpi_metrics as m')->join('kpi_periods as p', 'p.id', '=', 'm.period_id')
            ->join('activity_types as t', 't.id', '=', 'm.activity_type_id')
            ->where('p.team_id', $team)->where('m.method', 'funding')->whereNull('t.archived_at')->value('m.activity_type_id');
        if ($existing) {
            return $existing;
        }

        $id = Access::id();
        $label = 'Dana Masuk Funding (KPI)';
        for ($suffix = 2; DB::table('activity_types')->where(['team_id' => $team, 'label' => $label])->exists(); $suffix++) {
            $label = 'Dana Masuk Funding (KPI) '.$suffix;
        }

        DB::table('activity_types')->insert(['id' => $id, 'team_id' => $team, 'label' => $label]);
        DB::table('forms')->insert([
            'id' => Access::id(), 'type_id' => $id, 'version' => 1, 'state' => 'published',
            'fields' => json_encode(self::fields(), JSON_THROW_ON_ERROR), 'author_id' => $author, 'published_at' => now(),
        ]);

        return $id;
    }

    private static function fields(): array
    {
        return [
            ['key' => 'mulai', 'label' => 'Waktu mulai kegiatan', 'type' => 'time', 'required' => true],
            ['key' => 'selesai', 'label' => 'Waktu selesai kegiatan', 'type' => 'time', 'required' => true],
            ['key' => 'produk', 'label' => 'Produk', 'type' => 'choice', 'required' => true, 'options' => array_values(self::PRODUCTS)],
            ['key' => 'sumber_dana', 'label' => 'Sumber dana', 'type' => 'choice', 'required' => true,
                'options' => [self::NEW_FUNDS, self::TOP_UP, self::INTERNAL, self::ROLLOVER]],
            ['key' => 'nominal_dana', 'label' => 'Nominal dana masuk atau tambahan (Rp)', 'type' => 'number', 'required' => false],
            ['key' => 'catatan', 'label' => 'Catatan', 'type' => 'text', 'required' => false],
            ['key' => 'bukti', 'label' => 'Foto kegiatan', 'type' => 'evidence', 'required' => false],
        ];
    }

    public static function protectForm(string $type, array $fields): void
    {
        if (!self::isFunding($type)) {
            return;
        }

        $byKey = array_column($fields, null, 'key');
        foreach (array_slice(self::fields(), 2, 3) as $required) {
            $field = $byKey[$required['key']] ?? null;
            if (!$field || $field['type'] !== $required['type'] || !empty($field['when'])
                || (isset($required['options']) && (empty($field['required'])
                    || array_diff($required['options'], $field['options']) || array_diff($field['options'], $required['options'])))) {
                throw ValidationException::withMessages(['fields' => 'Pertahankan kolom Produk, Sumber dana, dan Nominal dana pada formulir KPI Funding.']);
            }
        }
    }

    public static function validateReport(string $type, array $payload): void
    {
        if (!self::isFunding($type)) {
            return;
        }

        $source = $payload['sumber_dana'] ?? null;
        $eligible = in_array($source, [self::NEW_FUNDS, self::TOP_UP], true);
        Validator::make($payload, [
            'produk' => ['required', Rule::in(array_values(self::PRODUCTS))],
            'sumber_dana' => ['required', Rule::in([self::NEW_FUNDS, self::TOP_UP, self::INTERNAL, self::ROLLOVER])],
            'nominal_dana' => [$eligible ? 'required' : 'nullable', 'integer', $eligible ? 'min:1' : 'min:0', 'max:999999999999999'],
        ])->validate();

        if (in_array($source, [self::TOP_UP, self::ROLLOVER], true) && $payload['produk'] !== self::PRODUCTS['deposito']) {
            throw ValidationException::withMessages(['produk' => 'Perpanjangan hanya tersedia untuk Deposito.']);
        }
    }

    public static function amount(array $payload, string $product): int
    {
        if (($payload['produk'] ?? null) !== $product
            || !in_array($payload['sumber_dana'] ?? null, [self::NEW_FUNDS, self::TOP_UP], true)) {
            return 0;
        }

        return (int) ($payload['nominal_dana'] ?? 0);
    }

    private static function isFunding(string $type): bool
    {
        return DB::table('kpi_metrics')->where(['activity_type_id' => $type, 'method' => 'funding'])->exists();
    }
}

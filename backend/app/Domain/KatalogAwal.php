<?php

namespace App\Domain;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class KatalogAwal
{
    private const VERSION = 1;

    private const COLUMNS = [
        'teams' => ['id', 'name'],
        'activity_types' => ['id', 'team_id', 'label', 'archived_at'],
        'forms' => ['id', 'type_id', 'version', 'state', 'fields', 'published_at'],
        'kpi_periods' => ['id', 'team_id', 'month', 'enabled', 'managed'],
        'kpi_metrics' => ['id', 'period_id', 'activity_type_id', 'label', 'unit', 'method', 'number_key', 'choice_key',
            'choice_value', 'enabled', 'metric_key', 'retired', 'component_keys', 'summary_order'],
        'atk_items' => ['id', 'code', 'name', 'unit', 'category', 'active', 'reference_price'],
    ];

    public static function path(): string
    {
        return database_path('seeders/data/konfigurasi-bpr.json');
    }

    public function snapshot(): array
    {
        return DB::transaction(function (): array {
            $data = ['version' => self::VERSION];
            foreach (self::COLUMNS as $table => $columns) {
                $data[$table] = DB::table($table)->orderBy('id')->get($columns)->map(fn ($row) => (array) $row)->all();
            }
            $this->validate($data);
            return $data;
        });
    }

    public function restore(array $data): void
    {
        $this->validate($data);

        DB::transaction(function () use ($data): void {
            $teams = [];
            $types = [];
            $periods = [];

            foreach ($data['teams'] as $row) {
                $key = ['name' => $row['name']];
                $teams[$row['id']] = DB::table('teams')->where($key)->value('id')
                    ?? DB::table('teams')->insertGetId($key);
            }

            foreach ($data['activity_types'] as $row) {
                $team = $teams[$row['team_id']] ?? throw new RuntimeException('Tim untuk jenis kegiatan tidak ditemukan.');
                $key = ['team_id' => $team, 'label' => $row['label']];
                $existing = DB::table('activity_types')->where($key)->value('id');
                $types[$row['id']] = $existing ?? Access::id();
                if ($existing === null) {
                    DB::table('activity_types')->insert($key + [
                        'id' => $types[$row['id']], 'archived_at' => $row['archived_at'],
                    ]);
                }
            }

            foreach ($data['forms'] as $row) {
                $type = $types[$row['type_id']] ?? throw new RuntimeException('Jenis kegiatan untuk formulir tidak ditemukan.');
                $key = ['type_id' => $type, 'version' => $row['version']];
                if (!DB::table('forms')->where($key)->exists()) {
                    DB::table('forms')->insert($key + [
                        'id' => Access::id(), 'state' => $row['state'], 'fields' => $row['fields'],
                        'published_at' => $row['published_at'],
                    ]);
                }
            }

            foreach ($data['kpi_periods'] as $row) {
                $team = $teams[$row['team_id']] ?? throw new RuntimeException('Tim untuk periode KPI tidak ditemukan.');
                $key = ['team_id' => $team, 'month' => $row['month']];
                $id = DB::table('kpi_periods')->where($key)->value('id')
                    ?? DB::table('kpi_periods')->insertGetId($key + ['enabled' => $row['enabled'], 'managed' => $row['managed']]);

                $periods[$row['id']] = [
                    'id' => $id,
                    'seed' => !DB::table('kpi_metrics')->where('period_id', $id)->exists(),
                ];
            }

            foreach ($data['kpi_metrics'] as $row) {
                $period = $periods[$row['period_id']] ?? throw new RuntimeException('Periode untuk indikator KPI tidak ditemukan.');
                if (!$period['seed']) {
                    continue;
                }
                $row['period_id'] = $period['id'];
                if ($row['activity_type_id'] !== null) {
                    $row['activity_type_id'] = $types[$row['activity_type_id']]
                        ?? throw new RuntimeException('Jenis kegiatan untuk indikator KPI tidak ditemukan.');
                }
                unset($row['id']);
                DB::table('kpi_metrics')->insert($row);
            }

            foreach ($data['atk_items'] as $row) {
                if (!DB::table('atk_items')->where('code', $row['code'])->exists()) {
                    unset($row['id']);
                    DB::table('atk_items')->insert($row + ['stock' => 0, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }, 3);
    }

    private function validate(array $data): void
    {
        if (($data['version'] ?? null) !== self::VERSION) {
            throw new RuntimeException('Versi file konfigurasi BPR tidak dikenali.');
        }

        foreach (self::COLUMNS as $table => $columns) {
            if (!isset($data[$table]) || !is_array($data[$table]) || !array_is_list($data[$table])) {
                throw new RuntimeException("Daftar {$table} tidak valid.");
            }
            foreach ($data[$table] as $row) {
                if (!is_array($row) || count($row) !== count($columns) || array_diff($columns, array_keys($row))) {
                    throw new RuntimeException("Kolom konfigurasi {$table} tidak sesuai.");
                }
            }
        }

        if (!$data['forms'] && !$data['kpi_metrics'] && !$data['atk_items']) {
            throw new RuntimeException('Database sumber belum mempunyai formulir, indikator KPI, atau katalog ATK.');
        }
    }
}

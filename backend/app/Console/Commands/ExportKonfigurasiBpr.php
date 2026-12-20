<?php

namespace App\Console\Commands;

use App\Domain\KatalogAwal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

final class ExportKonfigurasiBpr extends Command
{
    protected $signature = 'monitoring:export-konfigurasi';
    protected $description = 'Ekspor pengaturan formulir, indikator KPI, dan katalog ATK untuk instalasi baru';

    public function handle(KatalogAwal $catalogue): int
    {
        $data = $catalogue->snapshot();
        $path = KatalogAwal::path();
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n");

        $this->table(['Bagian', 'Jumlah'], [
            ['Jenis kegiatan', count($data['activity_types'])],
            ['Versi formulir', count($data['forms'])],
            ['Periode KPI', count($data['kpi_periods'])],
            ['Indikator KPI', count($data['kpi_metrics'])],
            ['Barang ATK', count($data['atk_items'])],
        ]);
        $this->info("Konfigurasi disimpan di {$path}");

        return self::SUCCESS;
    }
}

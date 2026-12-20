<?php

namespace Database\Seeders;

use App\Domain\KatalogAwal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use RuntimeException;

final class KonfigurasiAwalBprSeeder extends Seeder
{
    public function run(KatalogAwal $catalogue): void
    {
        $path = KatalogAwal::path();
        if (!File::isFile($path)) {
            throw new RuntimeException('Salin database/seeders/data/konfigurasi-bpr.json dari database sumber.');
        }

        $data = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Isi konfigurasi BPR harus berupa objek JSON.');
        }

        $catalogue->restore($data);
    }
}

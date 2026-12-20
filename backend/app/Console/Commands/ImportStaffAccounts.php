<?php

namespace App\Console\Commands;

use App\Domain\{Access, Catalog};
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Throwable;

final class ImportStaffAccounts extends Command
{
    protected $signature = 'monitoring:impor-akun
        {file=tools/akun-bpr-kotabaru.csv : File CSV relatif terhadap folder backend atau jalur absolut}
        {--admin= : Username admin aktif yang menjalankan impor}
        {--apply : Simpan perubahan sesuai pratinjau}
        {--sesuaikan-username : Ubah username pendek dari daftar impor lama menjadi email lengkap}';

    protected $description = 'Pratinjau atau buat akun petugas dan pengelola dari CSV';

    private const COLUMNS = ['nama', 'username', 'email', 'peran', 'tim'];
    private const ROLES = ['admin', 'manajemen', 'kepala', 'petugas'];

    public function handle(Catalog $catalog): int
    {
        try {
            $rows = $this->readAccounts((string) $this->argument('file'));
            $plan = $this->plan($rows, (bool) $this->option('sesuaikan-username'));
            $this->table(['Nama', 'Username', 'Peran', 'Tim', 'Status'], $plan['display']);
            if ($plan['create_operasional']) {
                $this->info('Tim Operasional akan dibuat saat impor dijalankan.');
            }
            if ($plan['roles_to_create']) {
                $this->info('Peran yang akan didaftarkan saat impor disimpan: '.implode(', ', $plan['roles_to_create']).'.');
            }

            if (!$plan['ready'] && !$plan['renames']) {
                $this->info('Tidak ada perubahan yang siap disimpan.');
                return self::SUCCESS;
            }

            if (!$this->option('apply')) {
                $this->info(count($plan['ready']).' akun siap diimpor. '.count($plan['renames']).' username siap disesuaikan.');
                $this->info('Jalankan dengan --apply dan --admin untuk menyimpan.');
                return self::SUCCESS;
            }

            $username = trim((string) $this->option('admin'));
            $actor = $username !== '' ? User::where('username', $username)->first() : null;
            if (!$actor || Gate::forUser($actor)->denies('manage-catalog')) {
                throw new InvalidArgumentException('Isi --admin dengan username admin yang aktif.');
            }

            $result = $this->apply($catalog, $actor, $rows, (bool) $this->option('sesuaikan-username'));
            $this->info($result['created'].' akun dibuat. '.$result['renamed'].' username disesuaikan.');
            if ($result['path'] !== null) {
                $this->info('CSV sandi awal tersimpan di '.$result['path']);
            }
            return self::SUCCESS;
        } catch (ValidationException $e) {
            $this->error(implode(' ', array_merge(...array_values($e->errors()))));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
        } catch (Throwable $e) {
            $this->error('Impor gagal ('.class_basename($e).'). Periksa koneksi database, migrasi, dan izin direktori storage.');
        }

        return self::FAILURE;
    }

    private function readAccounts(string $file): array
    {
        $path = preg_match('~^(?:[A-Za-z]:[\\\\/]|[\\\\/])~', $file) ? $file : base_path($file);
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('File CSV tidak bisa dibuka.');
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '');
            if (is_array($header)) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            }
            if ($header !== self::COLUMNS) {
                throw new InvalidArgumentException('Kolom CSV harus nama,username,email,peran,tim.');
            }

            $rows = [];
            $names = [];
            $emails = [];
            while (($fields = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if ($fields === [null]) {
                    continue;
                }
                if (count($fields) !== count(self::COLUMNS)) {
                    throw new InvalidArgumentException('Periksa jumlah kolom pada baris data '.(count($rows) + 1).'.');
                }
                $row = array_combine(self::COLUMNS, array_map(fn ($value) => trim((string) $value), $fields));
                $row['username'] = mb_strtolower($row['username']);
                $row['email'] = mb_strtolower($row['email']);
                $row['peran'] = mb_strtolower($row['peran']);

                validator($row, [
                    'nama' => ['required', 'string', 'max:100', 'regex:/^\p{L}/u'],
                    'username' => ['required', 'email', 'max:80', 'same:email'],
                    'email' => ['required', 'email', 'max:120', 'regex:/^[a-z0-9]/D'],
                    'peran' => ['nullable', 'in:'.implode(',', self::ROLES)],
                    'tim' => ['nullable', 'max:80', 'regex:/^\p{L}/u'],
                ])->validate();

                if (isset($names[$row['username']]) || isset($emails[$row['email']])) {
                    throw new InvalidArgumentException('Username atau email berulang di CSV untuk '.$row['nama'].'.');
                }
                $names[$row['username']] = true;
                $emails[$row['email']] = true;
                $rows[] = $row;
            }
            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function plan(array $rows, bool $align): array
    {
        $teams = DB::table('teams')->get(['id', 'name'])->groupBy(fn ($team) => mb_strtolower(trim($team->name)));
        $roles = Role::query()->where('guard_name', 'web')->pluck('name')->all();
        $ready = [];
        $renames = [];
        $display = [];
        $createOperasional = false;

        foreach ($rows as $row) {
            $role = $row['peran'];
            $team = mb_strtolower($row['tim']);
            if ($role === '') {
                $display[] = [$row['nama'], $row['username'], '—', '—', 'Menunggu peran'];
                continue;
            }
            $needsTeam = in_array($role, ['petugas', 'kepala'], true);
            if (($team !== '') !== $needsTeam) {
                throw new InvalidArgumentException('Periksa peran dan tim untuk '.$row['nama'].'.');
            }

            $existing = User::whereRaw('LOWER(email) = ?', [$row['email']])->first(['id', 'username']);
            $oldPrefix = strstr($row['email'], '@', true);
            $rename = $existing && $align && mb_strtolower($existing->username) === $oldPrefix;
            if ($existing && !$rename) {
                $display[] = [$row['nama'], $existing->username, $role, $row['tim'] ?: 'Lintas Tim', 'Email sudah terdaftar'];
                continue;
            }
            if (User::whereRaw('LOWER(username) = ?', [$row['username']])->exists()) {
                throw new InvalidArgumentException('Username '.$row['username'].' telah dipakai email lain. Periksa akun tersebut sebelum mengimpor.');
            }
            if ($rename) {
                $renames[] = ['id' => $existing->id, 'email' => $row['email'], 'username' => $row['username'],
                    'old_username' => $existing->username];
                $display[] = [$row['nama'], $row['username'], $role, $row['tim'] ?: 'Lintas Tim', 'Sesuaikan username dari '.$existing->username];
                continue;
            }

            $matches = $teams->get($team, collect());
            if ($needsTeam && ($matches->count() > 1 || ($matches->isEmpty() && $team !== 'operasional'))) {
                throw new InvalidArgumentException('Tim '.$row['tim'].' tidak ditemukan atau ambigu.');
            }

            $createOperasional = $createOperasional || ($team === 'operasional' && $matches->isEmpty());
            $ready[] = $row + ['team_id' => $matches->first()?->id];
            $display[] = [$row['nama'], $row['username'], $role, $row['tim'] ?: 'Lintas Tim', 'Siap dibuat'];
        }

        $readyRoles = array_unique(array_column($ready, 'peran'));

        return [
            'ready' => $ready,
            'renames' => $renames,
            'display' => $display,
            'create_operasional' => $createOperasional,
            'roles_to_create' => array_values(array_diff($readyRoles, $roles)),
        ];
    }

    private function apply(Catalog $catalog, User $actor, array $rows, bool $align): array
    {
        $path = null;
        try {
            return DB::transaction(function () use ($catalog, $actor, $rows, $align, &$path) {
                $plan = $this->plan($rows, $align);
                foreach ($plan['roles_to_create'] as $name) {
                    $role = Role::findOrCreate($name, 'web');
                    if ($role->name !== $name) {
                        throw new InvalidArgumentException('Nama peran '.$role->name.' di database perlu cocok persis dengan '.$name.'.');
                    }
                }
                foreach ($plan['renames'] as $rename) {
                    $user = User::lockForUpdate()->findOrFail($rename['id']);
                    if ($user->username !== $rename['old_username'] || mb_strtolower($user->email) !== $rename['email']) {
                        throw new InvalidArgumentException('Akun berubah saat impor. Jalankan pratinjau kembali.');
                    }
                    $user->username = $rename['username'];
                    $user->save();
                    Access::audit($actor, 'Sesuaikan username akun ke email', $user->id);
                }

                $result = ['created' => count($plan['ready']), 'renamed' => count($plan['renames']), 'path' => null];
                if (!$plan['ready']) {
                    return $result;
                }

                $dir = storage_path('app/private');
                if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
                    throw new RuntimeException('Gagal membuat direktori sandi.');
                }
                $destination = $dir.DIRECTORY_SEPARATOR.'sandi-awal-bpr-'.Access::id().'.csv';
                $mask = umask(0077);
                try {
                    $file = @fopen($destination, 'xb');
                } finally {
                    umask($mask);
                }
                if ($file === false) {
                    throw new RuntimeException('Gagal membuat file sandi.');
                }
                $path = $destination;

                try {
                    $this->write($file, [...self::COLUMNS, 'sandi_awal']);
                    $newTeam = null;
                    if ($plan['create_operasional']) {
                        $newTeam = DB::table('teams')->insertGetId(['name' => 'Operasional']);
                        Access::audit($actor, 'Tambah tim', $newTeam);
                    }

                    foreach ($plan['ready'] as $row) {
                        $team = $row['team_id'] ?? ($row['tim'] !== '' ? $newTeam : null);
                        $password = 'B'.strtr(base64_encode(random_bytes(12)), '+/', '-_').'!';
                        $catalog->account($actor, [
                            'name' => $row['nama'], 'username' => $row['username'], 'email' => $row['email'],
                            'role' => $row['peran'], 'teams' => $team === null ? [] : [(int) $team],
                            'password' => $password, 'active' => true,
                        ]);
                        $this->write($file, [$row['nama'], $row['username'], $row['email'], $row['peran'], $row['tim'], $password]);
                    }
                    if (!fflush($file)) {
                        throw new RuntimeException('Gagal menyimpan file sandi.');
                    }
                } finally {
                    fclose($file);
                }

                return array_replace($result, ['path' => $path]);
            });
        } catch (Throwable $e) {
            if ($path !== null && is_file($path) && !@unlink($path)) {
                $this->warn('Berkas sandi dari percobaan gagal masih ada di '.$path.'. Hapus berkas tersebut.');
            }
            throw $e;
        }
    }

    private function write($file, array $row): void
    {
        if (fputcsv($file, $row, ',', '"', '') === false) {
            throw new RuntimeException('Gagal menulis file sandi.');
        }
    }
}

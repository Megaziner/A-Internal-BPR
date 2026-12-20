<?php

namespace Database\Seeders;

use App\Domain\Access;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Role;

final class AkunPegawaiBprSeeder extends Seeder
{
    private const PASSWORD = '1234567890';

    private const ACCOUNTS = [
        ['RISA YULINDA', 'risayuli@kotabaru.co.id', 'manajemen', null],
        ['TINA MOLELEA', 'tinamo@kotabaru.co.id', 'manajemen', null],
        ['MUHAMMAD RIZALI', 'muhrizali@kotabaru.co.id', 'manajemen', null],
        ['ONY WAHYUDI', 'ony@kotabaru.co.id', 'kepala', 'Operasional'],
        ['Hendri Yunus Wijaya', 'hendriyunus@bprkotabaru.co.id', 'admin', null],
        ['MUHAMMAD IRFAN ANSYARI', 'muhirfan@kotabaru.co.id', 'petugas', 'Operasional'],
        ['NIA ASTRINA', 'nia@kotabaru.co.id', 'kepala', 'PDM'],
        ['AULYA ARIANTI', 'aulya@kotabaru.co.id', 'petugas', 'Operasional'],
        ['SUKA RAHMADANI', 'suka@kotabaru.co.id', 'petugas', 'PKB'],
        ['RAHMINI', 'rahmini@kotabaru.co.id', 'manajemen', null],
        ['DELI SURAHMI', 'deli@kotabaru.co.id', 'petugas', 'PDM'],
        ['SUPRIYADI', 'supriyadi@kotabaru.co.id', 'kepala', 'PKB'],
        ['GUSTI MONISDA', 'gusti@kotabaru.co.id', 'kepala', 'Kredit'],
        ['LATIFAH AKHFA', 'latifah@kotabaru.co.id', 'petugas', 'Kredit'],
        ['SITI NUR HAFSAH', 'sitinur@kotabaru.co.id', 'petugas', 'PDM'],
        ['SAENONG EPANSA', 'saenong@kotabaru.co.id', 'petugas', 'Kredit'],
    ];

    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Seeder sandi bersama ini hanya untuk lingkungan lokal atau testing.');
        }

        $created = DB::transaction(function (): int {
            $teams = DB::table('teams')->get(['id', 'name'])
                ->groupBy(fn ($team) => mb_strtolower(trim($team->name)));
            $teamIds = [];
            $roles = [];
            $created = 0;
            $date = Access::today();

            foreach (self::ACCOUNTS as [$name, $email, $role, $team]) {
                if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    continue;
                }
                if (User::whereRaw('LOWER(username) = ?', [$email])->exists()) {
                    throw new RuntimeException("Username {$email} sudah dipakai oleh akun dengan email lain.");
                }

                if ($team !== null && !isset($teamIds[$team])) {
                    $matches = $teams->get(mb_strtolower($team), collect());
                    if ($matches->count() > 1) {
                        throw new RuntimeException("Tim {$team} ambigu. Periksa daftar tim sebelum menjalankan seeder.");
                    }
                    $teamIds[$team] = $matches->first()?->id
                        ?? DB::table('teams')->insertGetId(['name' => $team]);
                }

                $roles[$role] ??= Role::findOrCreate($role, 'web');
                if ($roles[$role]->name !== $role) {
                    throw new RuntimeException("Nama peran di database perlu cocok persis dengan {$role}.");
                }

                $user = User::create([
                    'name' => $name,
                    'username' => $email,
                    'email' => $email,
                    'password' => self::PASSWORD,
                    'active' => true,
                ]);
                $user->assignRole($roles[$role]);

                if ($team !== null) {
                    DB::table('assignments')->insert([
                        'user_id' => $user->id,
                        'team_id' => $teamIds[$team],
                        'assignment_role' => $role,
                        'starts_on' => $date,
                    ]);
                }
                $created++;
            }

            return $created;
        });

        $skipped = count(self::ACCOUNTS) - $created;
        $this->command?->info("{$created} akun dibuat. {$skipped} email sudah terdaftar dan dilewati.");
    }
}

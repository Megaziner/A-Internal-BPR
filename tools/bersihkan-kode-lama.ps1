[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$migration = Join-Path $project 'backend/database/migrations/2026_01_06_000000_remove_retired_monitoring_features.php'
$artisan = Join-Path $project 'backend/artisan'

if (!(Test-Path -LiteralPath $artisan -PathType Leaf) -or !(Test-Path -LiteralPath $migration -PathType Leaf)) {
    throw 'Ekstrak patch v0.6.0 ke akar proyek Monitoring BPR sebelum menjalankan skrip ini.'
}

$retired = @(
    'backend/app/Domain/Performance.php'
    'backend/app/Jobs/ExportPerformance.php'
    'backend/resources/views/panel/admin/indikator.blade.php'
    'backend/resources/views/panel/dashboard-performance.blade.php'
    'backend/resources/views/panel/settings.blade.php'
    'backend/resources/views/panel/team.blade.php'
    'backend/resources/views/panel/field.blade.php'
)

foreach ($relativePath in $retired) {
    $path = Join-Path $project $relativePath
    if (Test-Path -LiteralPath $path -PathType Leaf) {
        Remove-Item -LiteralPath $path
        Write-Host "Dihapus: $relativePath"
    }
}
Write-Host 'Pembersihan berkas selesai.'

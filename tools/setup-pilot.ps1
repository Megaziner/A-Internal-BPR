$ErrorActionPreference = 'Stop'
$projectDir = Split-Path -Parent $PSScriptRoot
Push-Location (Join-Path $projectDir 'backend')
function Run([string]$program, [string[]]$arguments) {
    & $program @arguments
    if ($LASTEXITCODE -ne 0) { throw "$program gagal dengan kode $LASTEXITCODE." }
}
try {
    if (!(Test-Path '.env')) {
        Copy-Item '.env.example' '.env'
        throw 'File backend/.env sudah dibuat. Isi DB_USERNAME dan DB_PASSWORD untuk database monitoring_bpr, lalu jalankan skrip ini kembali.'
    }
    if (!(Select-String -Path '.env' -Pattern '^APP_ENV=local\s*$' -Quiet)) { throw 'Skrip pilot memerlukan APP_ENV=local.' }
    Run 'php' @('-r','exit(PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 5 ? 0 : 1);')
    Run 'composer' @('install','--no-interaction')
    if (!(Select-String -Path '.env' -Pattern '^APP_KEY=base64:.+' -Quiet)) { Run 'php' @('artisan','key:generate') }
    Run 'php' @('artisan','config:clear')
    Run 'composer' @('prepare-db')
    Run 'php' @('artisan','migrate','--seed')
    if (Test-Path 'package-lock.json') { Run 'npm.cmd' @('ci') } else { Run 'npm.cmd' @('install') }
    Run 'npm.cmd' @('run','build')
    Run 'php' @('artisan','route:list','--path=api/v1')
    Write-Host 'Panel siap dijalankan. Lihat README.md untuk alamat, akun pilot, dan worker ekspor.'
} finally { Pop-Location }

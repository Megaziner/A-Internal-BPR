$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$app = Join-Path $project 'android'
if (!(Test-Path -LiteralPath (Join-Path $app 'pubspec.yaml') -PathType Leaf) -or
    !(Test-Path -LiteralPath (Join-Path $app 'android/app/build.gradle.kts') -PathType Leaf)) {
    throw 'Jalankan skrip dari proyek Monitoring BPR yang berisi aplikasi Android.'
}

$backup = Join-Path $project '.bpr-backups/ios-v0.13.0'
$items = @(
    @{ Source = (Join-Path $app 'ios'); Backup = (Join-Path $backup 'ios') },
    @{ Source = (Join-Path $project 'docs/IOS.md'); Backup = (Join-Path $backup 'IOS.md') }
)
$pending = @($items | Where-Object { Test-Path -LiteralPath $_.Source })
foreach ($item in $pending) {
    if (Test-Path -LiteralPath $item.Backup) {
        throw "Cadangan sudah tersedia di $($item.Backup). Pindahkan cadangan tersebut sebelum menjalankan skrip kembali."
    }
}

if ($pending.Count -gt 0) {
    New-Item -Path $backup -ItemType Directory -Force | Out-Null
    foreach ($item in $pending) {
        Move-Item -LiteralPath $item.Source -Destination $item.Backup
    }
    Write-Output "Berkas build iPhone dipindahkan ke $backup"
} else {
    Write-Output 'Target build iPhone sudah nonaktif.'
}

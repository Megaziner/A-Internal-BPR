param(
    [Parameter(Mandatory=$true)][uri]$ApiUrl,
    [ValidateSet('pilot','produksi')][string]$Flavor='pilot',
    [switch]$Release
)
$ErrorActionPreference = 'Stop'
if ($ApiUrl.Scheme -ne 'https' -or $ApiUrl.AbsolutePath.TrimEnd('/') -notmatch '/api/v1$' -or $ApiUrl.Query -or $ApiUrl.Fragment) {
    throw 'Gunakan URL HTTPS lengkap dengan akhiran /api/v1.'
}
if ($Flavor -eq 'produksi' -and !$Release) { throw 'Gunakan -Release untuk flavor produksi.' }
Push-Location (Join-Path (Split-Path -Parent $PSScriptRoot) 'android')
function Run([string]$program, [string[]]$arguments) {
    & $program @arguments
    if ($LASTEXITCODE -ne 0) { throw "$program gagal dengan kode $LASTEXITCODE." }
}
try {
    Run 'dart' @('tool/prepare_host.dart')
    Run 'flutter' @('pub','get')
    Run 'dart' @('run','build_runner','build','--delete-conflicting-outputs')
    Run 'flutter' @('test')
    $mode = if ($Release) { '--release' } else { '--debug' }
    $endpoint = $ApiUrl.AbsoluteUri.TrimEnd('/')
    Run 'flutter' @('build','apk',$mode,'--flavor',$Flavor,"--dart-define=API_BASE_URL=$endpoint")
    Get-ChildItem build/app/outputs/flutter-apk/*.apk | Select-Object FullName,Length
} finally { Pop-Location }

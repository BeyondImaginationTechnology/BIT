param(
    [int]$Port = 8080
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$php = (Get-Command php -ErrorAction Stop).Source
$extensionDir = Join-Path (Split-Path -Parent $php) 'ext'
$pdoSqlite = Join-Path $extensionDir 'php_pdo_sqlite.dll'
if (-not (Test-Path -LiteralPath $pdoSqlite)) {
    throw 'The PHP installation does not include the PDO SQLite extension.'
}

# Keep the development database isolated from any production configuration.
$env:BEYOND_DB_DRIVER = 'sqlite'
$env:BEYOND_SQLITE_PATH = Join-Path $repoRoot 'backend/db/beyond-os-local.sqlite'
$webRoot = Join-Path $repoRoot 'frontend/web'
Write-Host "Starting local BIT site at http://127.0.0.1:$Port"
& $php -d "extension_dir=$extensionDir" -d extension=pdo_sqlite -S "127.0.0.1:$Port" -t $webRoot

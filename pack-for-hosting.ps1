$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

# Flush SQLite WAL into main beubihar.db so staged copy contains all seeded data
if (Get-Command python -ErrorAction SilentlyContinue) {
    python -c "import sqlite3; c=sqlite3.connect('beubihar.db'); c.execute('PRAGMA wal_checkpoint(TRUNCATE);'); c.close()"
}

$stageDir = Join-Path $PSScriptRoot "deploy-bundle"
$zipPath  = Join-Path $PSScriptRoot "beubihar-hosting-ready.zip"

if (Test-Path $stageDir) { Remove-Item $stageDir -Recurse -Force }
if (Test-Path $zipPath)  { Remove-Item $zipPath -Force }

New-Item -ItemType Directory -Path $stageDir | Out-Null

$includeDirs = @("admin", "api", "assets", "common", "uploads", ".well-known")
foreach ($d in $includeDirs) {
    if (Test-Path $d) {
        Copy-Item -Path $d -Destination (Join-Path $stageDir $d) -Recurse -Force
    }
}

$excludeFiles = @(
    "beubihar.db.corrupt",
    "beubihar.db.malformed.bak",
    "beubihar.db-wal",
    "beubihar.db-shm",
    "pack-for-hosting.ps1",
    "server.js",
    "package.json",
    "package-lock.json",
    "tsconfig.json",
    "vite.config.ts"
)

Get-ChildItem -File -Force | Where-Object {
    $excludeFiles -notcontains $_.Name -and $_.Extension -notin @(".zip", ".bak", ".corrupt", ".log")
} | ForEach-Object {
    Copy-Item -Path $_.FullName -Destination (Join-Path $stageDir $_.Name) -Force
}

# Remove local-only lock/db overrides from shared staging bundle
@("common\.installed.lock", "common\db.local.php", "db.local.php") | ForEach-Object {
    $p = Join-Path $stageDir $_
    if (Test-Path $p) { Remove-Item $p -Force }
}

# Remove any SQLite WAL/SHM temp files in staging before zipping
Get-ChildItem $stageDir -Filter "beubihar.db-*" -ErrorAction SilentlyContinue | Remove-Item -Force

Add-Type -AssemblyName System.IO.Compression.FileSystem
[System.IO.Compression.ZipFile]::CreateFromDirectory($stageDir, $zipPath)
$sizeMB = [math]::Round((Get-Item $zipPath).Length / 1MB, 2)
Write-Host "Created clean hosting bundle: $zipPath ($sizeMB MB)" -ForegroundColor Green
Write-Host "Clean staging folder ready at: $stageDir" -ForegroundColor Cyan

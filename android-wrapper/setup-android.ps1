param(
    [Parameter(Mandatory=$true)]
    [string]$LiveUrl,
    [string]$AppId = "in.org.beubihar.app",
    [string]$AppName = "BEU Bihar"
)

$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

Write-Host "=== Configuring Capacitor Android Wrapper ===" -ForegroundColor Cyan

# Update capacitor.config.json with live HTTPS URL
$cfg = Get-Content "capacitor.config.json" -Raw | ConvertFrom-Json
$cfg.appId = $AppId
$cfg.appName = $AppName
$cfg.server.url = $LiveUrl.TrimEnd('/') + "/index.php"
$cfg | ConvertTo-Json -Depth 5 | Set-Content "capacitor.config.json" -Encoding UTF8

if (-not (Test-Path "package.json")) {
    npm init -y | Out-Null
}

Write-Host "Installing Capacitor CLI & Android platform..." -ForegroundColor Yellow
npm install @capacitor/core @capacitor/cli @capacitor/android @capacitor/splash-screen @capacitor/status-bar

if (-not (Test-Path "android")) {
    npx cap add android
}

# Copy app icon into Android mipmap if available
$iconSrc = Join-Path $PSScriptRoot "..\assets\icon-512.png"
if (Test-Path $iconSrc) {
    Write-Host "App icon found at $iconSrc (use Android Studio Image Asset Studio for adaptive icons)." -ForegroundColor Green
}

npx cap sync android

# Enforce hardware FLAG_SECURE (block OS screenshots & screen recording) in MainActivity
$mainAct = Get-ChildItem -Path "android\app\src\main\java" -Filter "MainActivity.*" -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
$secureTemplate = Join-Path $PSScriptRoot "MainActivity_Secure.java"
if ($mainAct -and (Test-Path $secureTemplate)) {
    Copy-Item $secureTemplate $mainAct.FullName -Force
    Write-Host "Applied FLAG_SECURE screenshot & screen-record protection to $($mainAct.FullName)" -ForegroundColor Green
}

Write-Host ""
Write-Host "=== DONE! Next steps ===" -ForegroundColor Green
Write-Host "1. Open Android Studio: npx cap open android"
Write-Host "2. Set compileSdk / targetSdk to 36 in android/variables.gradle"
Write-Host "3. Build -> Generate Signed Bundle / APK -> Android App Bundle (.aab)"
Write-Host "4. Upload the .aab to Google Play Console!"

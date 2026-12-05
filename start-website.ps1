# ============================================================
# start-website.ps1 — 1-Click Direct Website Launcher
# ============================================================
# Project : Student Assignment Submission System
# College : Government Degree College Totakan
# ============================================================

$Host.UI.RawUI.WindowTitle = "Student Assignment System - GDC Totakan"

Write-Host ""
Write-Host "============================================================" -ForegroundColor Cyan
Write-Host "   Student Assignment Submission System — GDC Totakan" -ForegroundColor Cyan
Write-Host "============================================================" -ForegroundColor Cyan
Write-Host ""

# ── 1. Locate Project Directory ──────────────────────────────
$ScriptRoot = $PSScriptRoot
if (-not $ScriptRoot) {
    $ScriptRoot = (Get-Location).Path
}

$AppDir = $null
if (Test-Path (Join-Path $ScriptRoot "student-assignment-system\index.php")) {
    $AppDir = Join-Path $ScriptRoot "student-assignment-system"
} elseif (Test-Path (Join-Path $ScriptRoot "index.php")) {
    $AppDir = $ScriptRoot
} else {
    Write-Host "[ERROR] Could not find project files or index.php!" -ForegroundColor Red
    Write-Host ""
    Start-Sleep -Seconds 3
    exit 1
}

# ── 2. Locate PHP Runtime ────────────────────────────────────
$phpExe = $null
$phpCmd = Get-Command php -ErrorAction SilentlyContinue
if ($phpCmd) {
    $phpExe = $phpCmd.Source
} else {
    $candidatePaths = @("C:\xampp\php\php.exe", "D:\xampp\php\php.exe", "E:\xampp\php\php.exe")
    foreach ($cand in $candidatePaths) {
        if (Test-Path $cand) {
            $phpExe = $cand
            break
        }
    }
}

if (-not $phpExe) {
    Write-Host "[ERROR] PHP was not found on your system!" -ForegroundColor Red
    Write-Host "This website requires PHP 8+." -ForegroundColor Yellow
    Write-Host "Please ensure XAMPP is installed at C:\xampp or PHP is added to PATH." -ForegroundColor Yellow
    Write-Host ""
    Start-Sleep -Seconds 4
    exit 1
}

# ── 3. Check Fixed Port 8000 & Avoid Duplicate Servers ─────────
$Port = 8000
$siteUrl = "http://127.0.0.1:$Port/"

$portInUse = $false
try {
    $tcp = New-Object System.Net.Sockets.TcpClient
    $iar = $tcp.BeginConnect("127.0.0.1", $Port, $null, $null)
    $connected = $iar.AsyncWaitHandle.WaitOne(600, $false)
    if ($connected -and $tcp.Connected) {
        $tcp.EndConnect($iar)
        $portInUse = $true
    }
    $tcp.Close()
} catch {
    $portInUse = $false
}

if ($portInUse) {
    # Check if the existing server is already serving our website
    $isOurServer = $false
    try {
        $resp = Invoke-WebRequest -Uri $siteUrl -UseBasicParsing -TimeoutSec 2
        if ($resp.Content -match "Student Assignment|GDC Totakan") {
            $isOurServer = $true
        }
    } catch { }

    if ($isOurServer) {
        Write-Host "[OK] Website server is already running at $siteUrl" -ForegroundColor Green
        Write-Host "[OK] Opening homepage directly in your default browser..." -ForegroundColor Green
        Start-Process $siteUrl
        Write-Host "Your website is active." -ForegroundColor White
        Start-Sleep -Seconds 2
        exit 0
    } else {
        Write-Host "[ERROR] Port $Port is already occupied by another application!" -ForegroundColor Red
        Write-Host "Please close the application using port $Port and try again." -ForegroundColor Yellow
        Write-Host ""
        Start-Sleep -Seconds 4
        exit 1
    }
}

# ── 4. Direct Homepage Startup ────────────────────────────────
Write-Host "[OK] Starting PHP Development Server on Port $Port..." -ForegroundColor Green
Write-Host "[OK] Opening homepage: $siteUrl" -ForegroundColor Green
Write-Host "Keep this window open while using the website. Press Ctrl+C to stop." -ForegroundColor White
Write-Host ""

Start-Process $siteUrl
Set-Location -Path $AppDir
& $phpExe -S "127.0.0.1:$Port" -t "$AppDir"

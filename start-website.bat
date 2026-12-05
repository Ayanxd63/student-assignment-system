@echo off
setlocal enabledelayedexpansion
title Student Assignment System - GDC Totakan

:: Try PowerShell launcher
where powershell.exe >nul 2>&1
if %errorlevel% equ 0 (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0start-website.ps1"
    exit /b %errorlevel%
)

:: Fallback batch mode
set "SCRIPT_DIR=%~dp0"
if exist "%SCRIPT_DIR%student-assignment-system\index.php" (
    set "APP_DIR=%SCRIPT_DIR%student-assignment-system"
) else if exist "%SCRIPT_DIR%index.php" (
    set "APP_DIR=%SCRIPT_DIR%"
) else (
    echo [ERROR] Could not find the project files or index.php!
    pause
    exit /b 1
)

set "PHP_CMD="
where php >nul 2>&1
if !errorlevel! equ 0 (
    set "PHP_CMD=php"
) else if exist "C:\xampp\php\php.exe" (
    set "PHP_CMD=C:\xampp\php\php.exe"
)

if "!PHP_CMD!"=="" (
    echo [ERROR] PHP was not found! Please install XAMPP at C:\xampp.
    pause
    exit /b 1
)

start http://127.0.0.1:8000/
cd /d "!APP_DIR!"
"!PHP_CMD!" -S 127.0.0.1:8000 -t "!APP_DIR!"

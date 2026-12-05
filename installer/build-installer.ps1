<#
.SYNOPSIS
  Builds the self-contained Windows Installer (PiySchool-Community-Setup-v1.0.0.exe)
  using Inno Setup, C# WinForms Launcher (PiySchool.exe), and bundled portable PHP 8.2.
#>
param(
    [string]$PhpSourceDir = 'D:\laragon\bin\php\php-8.2',
    [string]$IsccPath = '',
    [string]$WorkDir = ''
)

$ErrorActionPreference = 'Stop'
$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path

if (-not $WorkDir) {
    $WorkDir = Join-Path $env:TEMP 'piyschool_installer_build'
}
$StageDir = Join-Path $WorkDir 'staging'
$OutDir = Join-Path $WorkDir 'dist'

if (-not $IsccPath) {
    $candidates = @(
        'C:\Program Files (x86)\Inno Setup 6\ISCC.exe',
        'C:\Program Files\Inno Setup 6\ISCC.exe',
        "$env:LOCALAPPDATA\Programs\Inno Setup 6\ISCC.exe"
    )
    foreach ($c in $candidates) {
        if (Test-Path $c) { $IsccPath = $c; break }
    }
}
if (-not $IsccPath -or -not (Test-Path $IsccPath)) {
    throw "ISCC.exe (Inno Setup) not found. Pass -IsccPath or install Inno Setup 6/7."
}

$CscExe = 'C:\Windows\Microsoft.NET\Framework64\v4.0.30319\csc.exe'
if (-not (Test-Path $CscExe)) {
    throw ".NET Framework C# compiler not found at $CscExe"
}

if (Test-Path $StageDir) { Remove-Item -Recurse -Force $StageDir }
New-Item -ItemType Directory -Path (Join-Path $StageDir 'runtime\php\ext') -Force | Out-Null
New-Item -ItemType Directory -Path (Join-Path $StageDir 'app') -Force | Out-Null
New-Item -ItemType Directory -Path $OutDir -Force | Out-Null

Write-Output '=== 1. Compiling native Windows GUI Launcher (PiySchool.exe) ==='
$AssetsDir = Join-Path $RepoRoot 'installer\assets'
$IconFile = Join-Path $AssetsDir 'piyschool.ico'
if (-not (Test-Path $IconFile)) {
    & (Join-Path $RepoRoot 'installer\generate-assets.ps1')
}
$LauncherOut = Join-Path $StageDir 'PiySchool.exe'
$LauncherSrc = Join-Path $RepoRoot 'installer\PiySchoolLauncher.cs'

& $CscExe /nologo /target:winexe /optimize+ "/win32icon:$IconFile" "/out:$LauncherOut" `
    /reference:System.Windows.Forms.dll /reference:System.Drawing.dll $LauncherSrc
if ($LASTEXITCODE -ne 0) { throw "csc.exe failed with exit code $LASTEXITCODE" }
Write-Output ("Built PiySchool.exe (" + [math]::Round((Get-Item $LauncherOut).Length / 1KB, 1) + " KB)")

Write-Output '=== 2. Staging lean portable PHP 8.2 runtime ==='
$phpCoreFiles = @(
    'php.exe', 'php8.dll',
    'icudt71.dll', 'icuin71.dll', 'icuio71.dll', 'icuuc71.dll',
    'libcrypto-3-x64.dll', 'libssl-3-x64.dll', 'libsqlite3.dll',
    'libsodium.dll', 'libssh2.dll', 'nghttp2.dll',
    'glib-2.dll', 'gmodule-2.dll', 'license.txt'
)
foreach ($f in $phpCoreFiles) {
    $src = Join-Path $PhpSourceDir $f
    if (Test-Path $src) {
        Copy-Item $src (Join-Path $StageDir "runtime\php\$f") -Force
    }
}

$phpExtFiles = @(
    'php_curl.dll', 'php_exif.dll', 'php_fileinfo.dll', 'php_gd.dll',
    'php_intl.dll', 'php_mbstring.dll', 'php_mysqli.dll', 'php_opcache.dll',
    'php_openssl.dll', 'php_pdo_mysql.dll', 'php_pdo_sqlite.dll',
    'php_sodium.dll', 'php_sqlite3.dll', 'php_zip.dll'
)
foreach ($f in $phpExtFiles) {
    $src = Join-Path $PhpSourceDir "ext\$f"
    if (Test-Path $src) {
        Copy-Item $src (Join-Path $StageDir "runtime\php\ext\$f") -Force
    }
}
Copy-Item (Join-Path $RepoRoot 'installer\php-portable.ini') (Join-Path $StageDir 'runtime\php\php.ini') -Force

Write-Output '=== 3. Staging PiySchool Community app + vendor + SQLite DB ==='
$tarTmp = Join-Path $WorkDir 'app_src.tar'
git -C $RepoRoot archive --format=tar -o $tarTmp HEAD
tar -xf $tarTmp -C (Join-Path $StageDir 'app')
Remove-Item -Force $tarTmp

# Exclude installer build sources from installed app directory
$stagedInstallerDir = Join-Path $StageDir 'app\installer'
if (Test-Path $stagedInstallerDir) { Remove-Item -Recurse -Force $stagedInstallerDir }

# Copy router script, .env, and freshly seeded SQLite DB
Copy-Item (Join-Path $RepoRoot 'installer\server.php') (Join-Path $StageDir 'app\server.php') -Force
Copy-Item (Join-Path $RepoRoot '.env.example') (Join-Path $StageDir 'app\.env') -Force
Copy-Item (Join-Path $RepoRoot 'database\database.sqlite') (Join-Path $StageDir 'app\database\database.sqlite') -Force

# Fast multi-threaded copy of vendor/
$null = robocopy (Join-Path $RepoRoot 'vendor') (Join-Path $StageDir 'app\vendor') /E /MT:8 /NFL /NDL /NJH /NJS /NC /NS /XD .git
if ($LASTEXITCODE -ge 8) { throw "robocopy vendor failed with exit code $LASTEXITCODE" }

Write-Output '=== 4. Smoke-testing staged portable PHP + Laravel artisan ==='
$StagedPhp = Join-Path $StageDir 'runtime\php\php.exe'
$StagedIni = Join-Path $StageDir 'runtime\php\php.ini'
$StagedArtisan = Join-Path $StageDir 'app\artisan'
& $StagedPhp -c $StagedIni -v
if ($LASTEXITCODE -ne 0) { throw "Staged PHP failed to execute" }
& $StagedPhp -c $StagedIni $StagedArtisan --version
if ($LASTEXITCODE -ne 0) { throw "Staged Laravel artisan failed to boot" }

Write-Output '=== 5. Compiling Inno Setup Installer EXE ==='
$IssFile = Join-Path $RepoRoot 'installer\piyschool-community.iss'
& $IsccPath "/DStageDir=$StageDir" "/DOutputDirPath=$OutDir" "/DAssetsDir=$AssetsDir" $IssFile
if ($LASTEXITCODE -ne 0) { throw "ISCC.exe failed with exit code $LASTEXITCODE" }

$ExeFile = Join-Path $OutDir 'PiySchool-Community-Setup-v1.0.0.exe'
$Hash = (Get-FileHash -Path $ExeFile -Algorithm SHA256).Hash.ToLowerInvariant()
$SizeMb = [math]::Round((Get-Item $ExeFile).Length / 1MB, 2)
Write-Output "INSTALLER_EXE=$ExeFile"
Write-Output "INSTALLER_MB=$SizeMb"
Write-Output "INSTALLER_SHA256=$Hash"


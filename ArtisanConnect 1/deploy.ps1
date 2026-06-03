# =============================================================
#  deploy.ps1 — Script de déploiement ArtisanConnect
#  Usage : .\deploy.ps1
#  Ce script copie tous les fichiers du frontend vers
#  artisanConnectBackend/public/ (le serveur de production).
# =============================================================

$ErrorActionPreference = "Stop"
$frontendRoot = $PSScriptRoot
$publicDir    = Join-Path $PSScriptRoot "artisanConnectBackend\public"

# Couleurs dans la console
function Write-OK   { param($msg) Write-Host "  [OK]  $msg" -ForegroundColor Green }
function Write-SKIP { param($msg) Write-Host "  [--]  $msg" -ForegroundColor DarkGray }
function Write-WARN { param($msg) Write-Host "  [!!]  $msg" -ForegroundColor Yellow }
function Write-HEAD { param($msg) Write-Host "`n$msg" -ForegroundColor Cyan }

$copiedCount = 0
$skippedCount = 0

# ------------------------------------------------------------------
# 1. FICHIERS HTML (racine du frontend → racine de public/)
# ------------------------------------------------------------------
Write-HEAD "--- HTML ---"
$htmlFiles = @(
    "index.html",
    "search.html",
    "auth.html",
    "booking.html",
    "profile-artisan.html",
    "dashboard-client.html",
    "dashboard-artisan.html",
    "dashboard-edit-profile.html",
    "admin-kyc.html",
    "reset-password.html"
)

foreach ($file in $htmlFiles) {
    $src  = Join-Path $frontendRoot $file
    $dest = Join-Path $publicDir    $file

    if (-not (Test-Path $src)) {
        Write-WARN "$file introuvable côté frontend — ignoré"
        continue
    }

    $srcItem  = Get-Item $src
    $destItem = if (Test-Path $dest) { Get-Item $dest } else { $null }

    # Copier seulement si le fichier source est plus récent
    if ($null -eq $destItem -or $srcItem.LastWriteTime -gt $destItem.LastWriteTime) {
        Copy-Item $src -Destination $dest -Force
        Write-OK "$file  ($($srcItem.LastWriteTime.ToString('dd/MM HH:mm')))"
        $copiedCount++
    } else {
        Write-SKIP "$file  (déjà à jour)"
        $skippedCount++
    }
}

# ------------------------------------------------------------------
# 2. FICHIERS JS (js/ → public/js/)
# ------------------------------------------------------------------
Write-HEAD "--- JS ---"
$jsFiles = @(
    "auth-v2.js",
    "auth-modal-shared.js",
    "chat-manager.js",
    "push-manager.js",
    "favorites-manager.js",
    "artisans-data.js",
    "theme-manager.js",
    "tailwind-config.js",
    "booking-manager.js",
    "admin-manager.js",
    "kyc-artisan-workflow.js",
    "footer.js"
)

foreach ($file in $jsFiles) {
    $src  = Join-Path $frontendRoot "js\$file"
    $dest = Join-Path $publicDir    "js\$file"

    if (-not (Test-Path $src)) {
        Write-WARN "$file introuvable côté frontend — ignoré"
        continue
    }

    $srcItem  = Get-Item $src
    $destItem = if (Test-Path $dest) { Get-Item $dest } else { $null }

    if ($null -eq $destItem -or $srcItem.LastWriteTime -gt $destItem.LastWriteTime) {
        if (-not (Test-Path (Split-Path $dest))) { New-Item -ItemType Directory -Path (Split-Path $dest) -Force | Out-Null }
        Copy-Item $src -Destination $dest -Force
        Write-OK "$file"
        $copiedCount++
    } else {
        Write-SKIP "$file  (déjà à jour)"
        $skippedCount++
    }
}

# ------------------------------------------------------------------
# 3. SERVICE WORKER
# ------------------------------------------------------------------
Write-HEAD "--- Service Worker ---"
$swSrc  = Join-Path $frontendRoot "sw.js"
$swDest = Join-Path $publicDir    "sw.js"
if (Test-Path $swSrc) {
    $srcItem  = Get-Item $swSrc
    $destItem = if (Test-Path $swDest) { Get-Item $swDest } else { $null }
    if ($null -eq $destItem -or $srcItem.LastWriteTime -gt $destItem.LastWriteTime) {
        Copy-Item $swSrc -Destination $swDest -Force
        Write-OK "sw.js"
        $copiedCount++
    } else {
        Write-SKIP "sw.js  (déjà à jour)"
        $skippedCount++
    }
}

# ------------------------------------------------------------------
# 4. IMAGES (images/ → public/images/)
# ------------------------------------------------------------------
Write-HEAD "--- Images ---"
$imgSrcDir  = Join-Path $frontendRoot "images"
$imgDestDir = Join-Path $publicDir    "images"

if (Test-Path $imgSrcDir) {
    if (-not (Test-Path $imgDestDir)) { New-Item -ItemType Directory -Path $imgDestDir -Force | Out-Null }
    $images = Get-ChildItem $imgSrcDir -File
    foreach ($img in $images) {
        $dest     = Join-Path $imgDestDir $img.Name
        $destItem = if (Test-Path $dest) { Get-Item $dest } else { $null }
        if ($null -eq $destItem -or $img.LastWriteTime -gt $destItem.LastWriteTime) {
            Copy-Item $img.FullName -Destination $dest -Force
            Write-OK $img.Name
            $copiedCount++
        } else {
            Write-SKIP $img.Name
            $skippedCount++
        }
    }
} else {
    Write-WARN "Dossier images/ absent côté frontend"
}

# ------------------------------------------------------------------
# 5. CSS (css/ → public/css/)
# ------------------------------------------------------------------
Write-HEAD "--- CSS ---"
$cssSrcDir  = Join-Path $frontendRoot "css"
$cssDestDir = Join-Path $publicDir    "css"

if (Test-Path $cssSrcDir) {
    if (-not (Test-Path $cssDestDir)) { New-Item -ItemType Directory -Path $cssDestDir -Force | Out-Null }
    $cssFiles = Get-ChildItem $cssSrcDir -File
    foreach ($css in $cssFiles) {
        $dest     = Join-Path $cssDestDir $css.Name
        $destItem = if (Test-Path $dest) { Get-Item $dest } else { $null }
        if ($null -eq $destItem -or $css.LastWriteTime -gt $destItem.LastWriteTime) {
            Copy-Item $css.FullName -Destination $dest -Force
            Write-OK $css.Name
            $copiedCount++
        } else {
            Write-SKIP $css.Name
            $skippedCount++
        }
    }
}

# ------------------------------------------------------------------
# RAPPORT FINAL
# ------------------------------------------------------------------
Write-Host "`n=============================================" -ForegroundColor Cyan
Write-Host "  Deploiement termine !" -ForegroundColor Green
Write-Host "  Fichiers copies  : $copiedCount" -ForegroundColor Green
Write-Host "  Fichiers ignores : $skippedCount (deja a jour)" -ForegroundColor DarkGray
Write-Host "  Destination      : $publicDir" -ForegroundColor Cyan
Write-Host "=============================================" -ForegroundColor Cyan

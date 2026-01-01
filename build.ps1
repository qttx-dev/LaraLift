# build.ps1 - LaraLift Builder (Windows)
# Nutzung: Rechtsklick -> "Mit PowerShell ausführen"

Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "   🚠 LaraLift BUILDER (Windows)" -ForegroundColor Cyan
Write-Host "==========================================" -ForegroundColor Cyan
Write-Host ""

# 1. Frontend Build (Falls Node.js genutzt wird)
if (Test-Path "package.json") {
    Write-Host "[1/4] 📦 Baue Frontend Assets (Vite/Mix)..." -ForegroundColor Yellow
    npm install
    npm run build
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Fehler beim Frontend Build. Abbruch."
        exit
    }
} else {
    Write-Host "[1/4] ⏩ Kein package.json gefunden, überspringe Frontend Build." -ForegroundColor Gray
}

# 2. Composer für Produktion vorbereiten
Write-Host "[2/4] 🎵 Installiere PHP Abhängigkeiten (Production Mode)..." -ForegroundColor Yellow
# --no-dev: Keine Test-Tools installieren (spart Platz)
# --optimize-autoloader: Macht die App schneller
cmd /c "composer install --no-dev --optimize-autoloader"

# 3. Alte Zip entfernen
if (Test-Path "deploy.zip") { 
    Remove-Item "deploy.zip" 
}

# 4. Zip erstellen
Write-Host "[3/4] 🗜️  Erstelle deploy.zip (Das kann einen Moment dauern)..." -ForegroundColor Yellow

# Dateien und Ordner, die NICHT hochgeladen werden sollen
$exclude = @(
    ".git", 
    ".github", 
    ".idea", 
    ".vscode", 
    "node_modules", 
    "tests", 
    "storage/*.key", 
    ".env", 
    "deploy.zip", 
    "build.ps1",
    "DEPLOY_ANLEITUNG.md"
)

# Erstelle die Zip
Get-ChildItem -Path . -Exclude $exclude | Compress-Archive -DestinationPath "deploy.zip" -Force

Write-Host ""
Write-Host "✅ FERTIG!" -ForegroundColor Green
Write-Host "Die Datei 'deploy.zip' wurde erstellt."
Write-Host "Lade diese Datei nun auf deinen Server hoch."
Write-Host ""
Read-Host "Drücke Enter zum Beenden..."

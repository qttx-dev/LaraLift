#!/bin/bash

# build.sh - LaraLift Builder (Linux/Mac)
# Nutzung: chmod +x build.sh && ./build.sh

echo "=========================================="
echo "   🚠 LaraLift BUILDER (Linux/Mac)"
echo "=========================================="

# 1. Frontend Build
if [ -f "package.json" ]; then
    echo "[1/4] 📦 Baue Frontend Assets..."
    npm install && npm run build
fi

# 2. Composer Optimierung
echo "[2/4] 🎵 Installiere PHP Abhängigkeiten (Production)..."
composer install --no-dev --optimize-autoloader

# 3. Alte Zip entfernen
if [ -f "deploy.zip" ]; then
    rm deploy.zip
fi

# 4. Zip erstellen
echo "[3/4] 🗜️ Erstelle deploy.zip..."
# Wir nutzen zip -r und exkludieren Dateien mit -x
zip -r deploy.zip . -x "*.git*" ".github*" ".idea*" ".vscode*" "node_modules*" "tests*" "storage/*.key" ".env" "deploy.zip" "build.ps1" "build.sh" "README.md" "DEPLOY_ANLEITUNG.md"

echo ""
echo "✅ FERTIG! Die Datei 'deploy.zip' wurde erstellt."

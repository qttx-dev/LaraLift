# 🚠 LaraLift

**Elevate your Laravel app to any host.**

LaraLift ist das "Schweizer Taschenmesser" für Laravel-Deployments auf Shared Hosting. Keine SSH-Zugriff? Kein Problem. LaraLift packt deine App, lädt sie hoch und gibt dir eine schicke GUI, um sie auf dem Server zu verwalten.

---

## ✨ Was ist LaraLift?

LaraLift ist ein **No-SSH Deployment Tool**. Es besteht aus zwei Teilen:
1.  🏗️ **LaraLift Builder:** Ein Script für deinen PC (Windows/Mac/Linux), das deine App baut und verpackt.
2.  🖥️ **LaraLift Manager:** Eine Web-Oberfläche, die du auf deinen Server lädst, um die App zu entpacken, Migrationen zu starten und den Cache zu leeren.

---

## 📋 Voraussetzungen

*   Ein fertiges Laravel Projekt.
*   Webspace mit **PHP 8.1+**.
*   **FTP-Zugang**.
*   Eine **MySQL Datenbank**.

---

## 🛠️ Einrichtung (Einmalig)

### 1. Dateien integrieren
Kopiere diese drei Dateien in dein Laravel-Projekt:
*   `build.ps1` -> In den Hauptordner.
*   `build.sh` -> In den Hauptordner.
*   `public/deploy-gui.php` -> In deinen `public` Ordner.

### 2. Sichern 🔒
Öffne `public/deploy-gui.php` und ändere das Passwort:
```php
$secret_password = 'Geheim123!'; // <--- UNBEDINGT ÄNDERN!
```

---

## 🚀 Erste Installation

### 1. Lift Off! (Bauen)
Erstelle das Deployment-Paket auf deinem PC:
*   **Windows:** Rechtsklick auf `build.ps1` -> *"Mit PowerShell ausführen"*.
*   **Mac/Linux:** Terminal: `./build.sh`.

Du erhältst eine Datei: **`deploy.zip`**.

### 2. Transfer (Hochladen)
Lade per FTP hoch:
1.  **`deploy.zip`** -> In das Verzeichnis *über* dem `public` Ordner (Root des Webspaces).
2.  **`public/deploy-gui.php`** -> In den `public` Ordner.
3.  Erstelle deine **`.env`** Datei auf dem Server.

### 3. Landung (Installieren)
1.  Öffne: `https://deine-seite.de/deploy-gui.php`
2.  Login mit deinem Passwort.
3.  Klicke **"Unzip & Install"** 📦.
4.  Klicke **"Migration"** 🗄️.
5.  Klicke **"Clear Cache"** 🧹.

Deine App ist online! 🚠

---

## 🔄 Updates (Wartung)

Neues Feature fertig?
1.  Lokal **bauen** (Script ausführen).
2.  Neue `deploy.zip` **hochladen**.
3.  In der GUI **"Unzip"**, **"Migration"** (falls nötig) und **"Clear Cache"** klicken.

---

## ⚖️ Lizenz
MIT License - Free to use.

# 🚠 LaraLift

**Dein Laravel-Projekt auf jedem Shared Hosting – ohne SSH.**

LaraLift ist das fehlende Bindeglied für Entwickler, die moderne Laravel-Anwendungen auf klassischem Shared Hosting (All-Inkl, Strato, Ionos, etc.) betreiben müssen, wo kein SSH-Zugriff möglich ist. Es automatisiert das Packen, Entpacken, Migrieren und Cachen.

---

## 📋 Voraussetzungen

1.  **Ein Laravel-Projekt** auf deinem Computer.
2.  **Webspace** mit PHP 8.1 oder neuer.
3.  **FTP-Zugang** zum Webspace.
4.  Eine **MySQL Datenbank** beim Hoster.

---

## 🛠️ Installation & Einrichtung

Du integrierst LaraLift einmalig in dein lokales Entwicklungs-Projekt. Es besteht nur aus drei Dateien.

### 1. Dateien hinzufügen
Kopiere die LaraLift-Dateien in dein lokales Laravel-Hauptverzeichnis:
*   `build.ps1` (für Windows Nutzer) ➔ ins Hauptverzeichnis (neben `artisan`).
*   `build.sh` (für Mac/Linux Nutzer) ➔ ins Hauptverzeichnis.
*   `public/deploy-gui.php` ➔ in deinen lokalen `public` Ordner.

### 2. Sicherheit konfigurieren 🔒
Öffne die Datei `public/deploy-gui.php` in deinem Code-Editor und ändere das Standard-Passwort:
```php
$secret_password = 'Geheim123!'; // <--- Ändere dies zu einem sicheren Passwort!
```

---

## 🚀 Deployment (Workflow)

Wann immer du deine Seite aktualisieren möchtest, folge diesen drei Schritten:

### Schritt 1: Bauen (Lokal)
Erstelle das Installations-Paket auf deinem Computer. Das Skript installiert Abhängigkeiten (ohne Entwickler-Tools), baut Frontend-Assets (falls vorhanden) und erstellt ein Zip-Archiv.

*   **Windows:** Rechtsklick auf `build.ps1` ➔ *"Mit PowerShell ausführen"*.
*   **Mac/Linux:** Terminal öffnen ➔ `./build.sh` ausführen.

🎉 Ergebnis: Du erhältst eine Datei **`deploy.zip`** in deinem Projektordner.

### Schritt 2: Hochladen (FTP)
Verbinde dich mit deinem FTP-Programm (z.B. FileZilla) mit deinem Server.

Struktur auf dem Server (Beispiel):
```text
/       <-- Root-Verzeichnis deines Webspaces (Hier liegen oft ordner wie 'logs', 'mail')
├── deploy.zip        <-- HIER kommt die ZIP-Datei hin (Ebene ÜBER dem public-Ordner)
└── public/           <-- Dies ist dein Document-Root (öffentlich erreichbar)
    └── deploy-gui.php  <-- Diese Datei muss hier liegen (kommt aus dem Zip, aber beim ersten Mal manuell hochladen)
```

1.  Lade **`deploy.zip`** in das **Root-Verzeichnis** deines Webspaces (eine Ebene über dem öffentlichen Ordner).
2.  Lade beim **allerersten Mal** auch die `deploy-gui.php` manuell in den öffentlichen Ordner (`public`, `httpdocs` oder `public_html`).
3.  **Wichtig:** Erstelle eine `.env` Datei im Root-Verzeichnis des Servers und trage dort deine Datenbank-Zugangsdaten ein (APP_KEY nicht vergessen!).

### Schritt 3: Starten (Browser)
1.  Rufe die GUI im Browser auf: `https://deine-domain.de/deploy-gui.php`
2.  Logge dich mit deinem Passwort ein.
3.  Klicke nacheinander:
    *   📦 **Unzip & Install** (Entpackt die neue Version und überschreibt alte Dateien)
    *   🗄️ **Migration** (Aktualisiert die Datenbank)
    *   🧹 **Clear Cache** (Löscht alte Konfigurationen)

Deine Seite ist nun aktuell! 🚠

---

## ⚠️ Wichtiger Hinweis zu Shared Hosting

### Der "Public" Ordner
Laravel erwartet, dass der Webserver direkt in den `public` Ordner schaut.
*   **Best Case:** Du kannst bei deinem Hoster das "Domain-Ziel" oder "Document Root" auf den Ordner `/public` einstellen. Das ist die sauberste Lösung.
*   **Workaround:** Falls dein Hoster dich zwingt, einen Ordner wie `public_html` oder `httpdocs` zu nutzen und du das nicht ändern kannst:
    1.  Benenne deinen lokalen `public` Ordner in `public_html` (oder `httpdocs`) um.
    2.  Passe ggf. deine Laravel-Konfiguration an (meistens nicht nötig, da `index.php` relative Pfade nutzt).
    3.  Das `build`-Skript packt dann den Ordner `public_html` statt `public` ins Zip, und LaraLift entpackt ihn korrekt an die richtige Stelle.

---

## ⚖️ Lizenz / License

Dieses Projekt steht unter der MIT Lizenz. Siehe `LICENSE` Datei für Details.
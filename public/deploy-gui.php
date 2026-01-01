<?php
// public/deploy-gui.php
// PLATZIERE DIESE DATEI IN DEINEN 'public' ODER 'httpdocs' ORDNER AUF DEM SERVER.

// --- KONFIGURATION ---
$secret_password = 'Geheim123!'; // <--- WICHTIG: BITTE ÄNDERN!
$zip_filename = 'deploy.zip';    // Name der hochgeladenen Datei
// ---------------------

// Sicherheit & Setup
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(300); // Erhöhe Timeout auf 5 Minuten für große Zips
session_start();

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// Login Prüfung
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($_POST['password'] === $secret_password) {
        $_SESSION['logged_in'] = true;
    } else {
        $error = "Falsches Passwort.";
    }
}

if (!isset($_SESSION['logged_in'])) {
    render_login_page(isset($error) ? $error : null);
    exit;
}

// --- CORE LOGIK ---
$output = "";
$action = $_GET['action'] ?? null;
$base_path = realpath(__DIR__ . '/..'); // Geht davon aus, dass wir in /public sind und das Root darüber liegt

function run_artisan($command) {
    global $base_path;
    
    // Check ob Laravel existiert
    if (!file_exists($base_path . '/artisan')) {
        return "FEHLER: 'artisan' nicht im Ordner '$base_path' gefunden.\nHast du das Projekt schon entpackt?";
    }
    
    // Laravel Framework laden (nur einmal)
    if (!defined('LARAVEL_START')) {
        define('LARAVEL_START', microtime(true));
        require $base_path . '/vendor/autoload.php';
        $app = require_once $base_path . '/bootstrap/app.php';
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
    }

    try {
        // Output Buffer fangen
        $stream = fopen("php://temp", "w+");
        
        // Artisan Befehl ausführen
        $exitCode = Illuminate\Support\Facades\Artisan::call($command, [], new Symfony\Component\Console\Output\StreamOutput($stream));
        
        rewind($stream);
        $result = stream_get_contents($stream);
        fclose($stream);
        
        return $result ?: "Befehl ausgeführt (Keine Rückgabe).";
    } catch (Exception $e) {
        return "KRITISCHER FEHLER: " . $e->getMessage() . "\n" . $e->getTraceAsString();
    }
}

if ($action) {
    switch ($action) {
        case 'unzip':
            $locations = [
                $base_path . '/' . $zip_filename, // Im Root (empfohlen)
                __DIR__ . '/' . $zip_filename     // Im Public (fallback)
            ];
            
            $foundZip = false;
            foreach($locations as $loc) {
                if(file_exists($loc)) {
                    $foundZip = $loc;
                    break;
                }
            }

            if ($foundZip) {
                $zip = new ZipArchive;
                if ($zip->open($foundZip) === TRUE) {
                    $zip->extractTo($base_path);
                    $zip->close();
                    $output = "✅ ERFOLG: '$zip_filename' wurde nach '$base_path' entpackt.";
                    
                    // Optional: Alte Zip löschen um Platz zu sparen
                    // unlink($foundZip); 
                    // $output .= "\n🗑️ Zip-Datei wurde gelöscht.";
                } else {
                    $output = "❌ FEHLER: Konnte Zip-Datei nicht öffnen.";
                }
            } else {
                $output = "❌ FEHLER: Datei '$zip_filename' nicht gefunden.\nGesucht in:\n" . implode("\n", $locations);
            }
            break;

        case 'migrate':
            $output = "Führe Migrationen aus...\n";
            $output .= run_artisan('migrate --force');
            break;
        
        case 'optimize':
            $output = "Lösche Caches...\n";
            $output .= run_artisan('optimize:clear');
            $output .= "\n\nErstelle neue Caches...\n";
            $output .= run_artisan('optimize'); // Cacht config, routes etc.
            $output .= "\n" . run_artisan('view:cache');
            break;
            
        case 'storage':
            // Auf Shared Hosting funktionieren Symlinks nicht immer via PHP.
            // Wir versuchen es trotzdem via Artisan, sonst manuell.
            $output = run_artisan('storage:link');
            if (strpos($output, 'error') !== false || !file_exists(__DIR__.'/storage')) {
                 $output .= "\n\n⚠️ Artisan Link fehlgeschlagen. Versuche PHP 'symlink'...";
                 try {
                    if(!file_exists(__DIR__.'/storage')) {
                        symlink($base_path . '/storage/app/public', __DIR__ . '/storage');
                        $output .= "\n✅ PHP Symlink erfolgreich erstellt!";
                    } else {
                        $output .= "\nℹ️ Link existiert bereits.";
                    }
                 } catch (Exception $e) {
                     $output .= "\n❌ Auch PHP Symlink fehlgeschlagen: " . $e->getMessage();
                 }
            }
            break;

        case 'down':
            // Wartungsmodus mit Secret, damit wir selbst noch drauf zugreifen können
            $output = run_artisan('down --secret="admin-access"'); 
            $output .= "\n\nℹ️ Zugriff via: https://deine-domain.com/?admin-access";
            break;

        case 'up':
            $output = run_artisan('up');
            break;
            
        case 'status':
             $output = "PHP Version: " . phpversion() . "\n";
             $output .= "Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "\n";
             $output .= "Root Pfad: " . $base_path . "\n";
             $output .= "\n--- Laravel Info ---\n";
             $output .= run_artisan('about');
             break;
    }
}

// --- GUI HELPER ---
function render_login_page($error = null) {
    ?>
    <!DOCTYPE html>
    <html lang="de">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Deploy Login</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gray-900 flex items-center justify-center h-screen font-mono">
        <div class="bg-gray-800 p-8 rounded border border-gray-700 shadow-2xl text-white w-96 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-blue-500 to-purple-500"></div>
            <h2 class="text-xl mb-6 font-bold text-center uppercase tracking-widest text-blue-400">
                <i class="fa-solid fa-cable-car mr-2"></i>LaraLift
            </h2>
            <?php if ($error) echo "<div class='bg-red-900 text-red-200 p-3 mb-4 text-sm rounded border border-red-700'>$error</div>"; ?>
            <form method="post">
                <label class="block text-xs text-gray-500 mb-1">PASSWORT</label>
                <input type="password" name="password" class="w-full p-2 mb-4 rounded bg-gray-900 border border-gray-600 focus:outline-none focus:border-blue-500 text-white transition">
                <button type="submit" class="w-full bg-blue-700 hover:bg-blue-600 p-2 rounded font-bold transition">LOGIN</button>
            </form>
        </div>
    </body>
    </html>
    <?php
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaraLift Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Custom Scrollbar für Console */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #111; }
        ::-webkit-scrollbar-thumb { background: #333; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #444; }
    </style>
</head>
<body class="bg-gray-950 text-gray-300 font-sans h-screen flex flex-col overflow-hidden">

    <!-- Header -->
    <header class="bg-gray-900 border-b border-gray-800 p-4 flex justify-between items-center shadow-md z-10">
        <div class="flex items-center gap-3">
            <div class="bg-blue-600 text-white w-8 h-8 flex items-center justify-center rounded font-bold shadow-lg shadow-blue-500/50">
                <i class="fa-solid fa-cable-car"></i>
            </div>
            <h1 class="font-bold text-lg tracking-wide text-gray-100">LaraLift <span class="text-xs text-blue-500 uppercase tracking-widest ml-1">Manager</span></h1>
        </div>
        <div class="flex items-center gap-4 text-sm">
            <span class="text-gray-500 hidden md:inline"><i class="fa-solid fa-server mr-1"></i> <?php echo $_SERVER['SERVER_NAME']; ?></span>
            <a href="?logout=1" class="text-red-400 hover:text-red-300 transition"><i class="fa-solid fa-power-off"></i> Logout</a>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-64 bg-gray-900 border-r border-gray-800 flex flex-col overflow-y-auto">
            <div class="p-4 space-y-6">
                
                <!-- Deployment Section -->
                <div>
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3 pl-2">1. Deployment</h3>
                    <a href="?action=unzip" class="group flex items-center p-3 rounded-lg bg-blue-900/30 text-blue-300 border border-blue-900/50 hover:bg-blue-800/50 hover:text-white transition-all shadow-lg hover:shadow-blue-900/20 mb-2">
                        <div class="w-8 h-8 rounded bg-blue-800 flex items-center justify-center mr-3 group-hover:bg-blue-600 transition">
                            <i class="fa-solid fa-file-zipper"></i>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-bold">Unzip & Install</span>
                            <span class="text-[10px] text-blue-400/70">Entpackt deploy.zip</span>
                        </div>
                    </a>
                </div>

                <!-- Database Section -->
                <div>
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3 pl-2">2. Datenbank</h3>
                    <a href="?action=migrate" class="flex items-center p-2 rounded hover:bg-gray-800 text-gray-400 hover:text-white transition mb-1">
                        <i class="fa-solid fa-database w-6 text-center text-yellow-500 mr-2"></i> Migration
                    </a>
                </div>

                <!-- System Section -->
                <div>
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3 pl-2">3. Wartung</h3>
                    <a href="?action=optimize" class="flex items-center p-2 rounded hover:bg-gray-800 text-gray-400 hover:text-white transition mb-1">
                        <i class="fa-solid fa-broom w-6 text-center text-purple-400 mr-2"></i> Clear Cache
                    </a>
                    <a href="?action=storage" class="flex items-center p-2 rounded hover:bg-gray-800 text-gray-400 hover:text-white transition mb-1">
                        <i class="fa-solid fa-link w-6 text-center text-green-400 mr-2"></i> Fix Storage Link
                    </a>
                    <a href="?action=status" class="flex items-center p-2 rounded hover:bg-gray-800 text-gray-400 hover:text-white transition mb-1">
                        <i class="fa-solid fa-info-circle w-6 text-center text-blue-400 mr-2"></i> Status Info
                    </a>
                </div>

                 <!-- Switch Section -->
                 <div class="pt-4 border-t border-gray-800">
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3 pl-2">Modus</h3>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="?action=up" class="bg-green-900/30 border border-green-900 text-green-400 hover:bg-green-800/50 p-2 rounded text-center text-xs transition">
                            <i class="fa-solid fa-play mr-1"></i> LIVE
                        </a>
                        <a href="?action=down" class="bg-red-900/30 border border-red-900 text-red-400 hover:bg-red-800/50 p-2 rounded text-center text-xs transition">
                            <i class="fa-solid fa-pause mr-1"></i> WARTUNG
                        </a>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col min-w-0 bg-black">
            <!-- Console Header -->
            <div class="bg-gray-800/50 p-2 px-4 border-b border-gray-800 flex justify-between items-center text-xs text-gray-500">
                <span><i class="fa-solid fa-terminal mr-2"></i>Konsole</span>
                <?php if($action): ?>
                    <span class="text-blue-400">Befehl: <?php echo htmlspecialchars(strtoupper($action)); ?></span>
                <?php endif; ?>
            </div>

            <!-- Console Output -->
            <div class="flex-1 p-6 font-mono text-sm overflow-auto whitespace-pre-wrap leading-relaxed selection:bg-gray-700 selection:text-white" style="color: #4ade80; text-shadow: 0 0 5px rgba(74, 222, 128, 0.2);">
<?php 
if ($output) {
    echo htmlspecialchars($output);
} else {
    echo "<span class='text-gray-600'>// Bereit.\n// Wähle eine Aktion aus der linken Leiste.</span>";
}
?>
            </div>
        </main>
    </div>
</body>
</html>

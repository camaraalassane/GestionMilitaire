<?php

declare(strict_types=1);

// Sécurité : autoriser uniquement en local ou réseau privé (10.x, 192.168.x, 127.0.0.1)
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
$isAllowed = str_starts_with($clientIp, '10.') 
          || str_starts_with($clientIp, '192.168.') 
          || str_starts_with($clientIp, '127.') 
          || $clientIp === '::1';

if (!$isAllowed) {
    http_response_code(403);
    echo "Accès refusé pour l'IP : " . htmlspecialchars($clientIp);
    exit;
}

header('Content-Type: text/html; charset=utf-8');

$output = [];
$output[] = "<h2>=== RÉINITIALISATION OPCACHE & CACHES GESTION MILITAIRE ===</h2>";

// 1. Réinitialiser OPcache PHP-FPM
if (function_exists('opcache_reset')) {
    $res = opcache_reset();
    $output[] = "✅ OPcache PHP-FPM réinitialisé : " . ($res ? "SUCCÈS" : "ÉCHEC");
} else {
    $output[] = "ℹ️ Extension OPcache non activée.";
}

// 2. Supprimer les fichiers de cache Laravel dans bootstrap/cache
$cacheDir = __DIR__ . '/../bootstrap/cache';
$filesToDelete = ['routes-v7.php', 'config.php', 'services.php', 'packages.php', 'events.php'];
foreach ($filesToDelete as $file) {
    $path = $cacheDir . '/' . $file;
    if (file_exists($path)) {
        if (@unlink($path)) {
            $output[] = "🗑️ Cache supprimé : {$file}";
        } else {
            $output[] = "⚠️ Impossible de supprimer : {$file}";
        }
    }
}

// 3. Charger Laravel pour tester la route avancements
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

// 4. Vérifier si la route avancements existe
$router = $app->make('router');
$hasAvancement = false;
foreach ($router->getRoutes() as $r) {
    if (str_contains($r->uri(), 'avancements')) {
        $hasAvancement = true;
        $output[] = "🎯 Route trouvée : [{$r->methods()[0]}] /{$r->uri()} -> " . $r->getActionName();
    }
}

if (!$hasAvancement) {
    $output[] = "❌ ATTENTION : La route /avancements N'EST PAS présente dans le routeur !";
} else {
    $output[] = "✅ La route /avancements est bien chargée et active !";
}

// 5. Afficher les 25 dernières lignes de storage/logs/laravel.log
$logFile = __DIR__ . '/../storage/logs/laravel.log';
$logLines = [];
if (file_exists($logFile)) {
    $content = file($logFile);
    $logLines = array_slice($content, -25);
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nettoyage Caches & Diagnostic</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #0f172a; color: #f8fafc; }
        .card { background: #1e293b; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .log { background: #020617; padding: 10px; border-radius: 6px; overflow-x: auto; color: #e2e8f0; font-size: 12px; }
        a { color: #38bdf8; font-weight: bold; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <?php foreach ($output as $line): ?>
            <div><?= $line ?></div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3>🔗 Liens d'accès direct :</h3>
        <p>👉 <a href="/avancements">Ouvrir le Tableau d'Avancement (/avancements)</a></p>
        <p>👉 <a href="/militaires">Ouvrir la Liste des Militaires (/militaires)</a></p>
    </div>

    <div class="card">
        <h3>📄 25 dernières lignes de <code>storage/logs/laravel.log</code> :</h3>
        <div class="log">
            <?php if (empty($logLines)): ?>
                <div>Aucun log récent trouvé.</div>
            <?php else: ?>
                <?php foreach ($logLines as $l): ?>
                    <div><?= htmlspecialchars($l) ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

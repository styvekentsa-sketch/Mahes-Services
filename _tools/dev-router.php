<?php
/**
 * Routeur du serveur de développement LOCAL (php -S). Jamais utilisé en ligne :
 * le dossier _tools/ est bloqué par le .htaccess.
 *
 * Il charge .env.local (identifiants MySQL locaux, pas d'e-mails, pas de GPS)
 * AVANT le .env de production : bootstrap.php ne remplace jamais une variable
 * déjà définie, donc le site local ne touche jamais la base ni les services en ligne.
 */
$root = dirname(__DIR__);
$local = $root . DIRECTORY_SEPARATOR . '.env.local';
if (is_readable($local)) {
    foreach (file($local, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        putenv("$k=$v");
        $_ENV[$k] = $v;
    }
}

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

// Adresses courtes de l'espace équipe, comme dans le .htaccess.
if (preg_match('#^/(login|dashboard|staff)/?$#i', $path)) {
    header('Location: /admin/', true, 302);
    return true;
}

// Mêmes interdictions que le .htaccess (dossiers internes, fichiers cachés).
if (preg_match('#^/(classes|config|includes|database|docs|_tools|data)(/|$)#', $path)
    || preg_match('#(^|/)\.(?!well-known/)#', $path)
    || preg_match('#\.(sql|md|log|bak|ini|sh|py|example|lock)$#i', $path)) {
    http_response_code(403);
    exit('403 Forbidden (local)');
}

// Page introuvable -> 404.html, comme ErrorDocument en ligne.
$file = $root . str_replace('/', DIRECTORY_SEPARATOR, $path);
if (!file_exists($file)) {
    http_response_code(404);
    readfile($root . DIRECTORY_SEPARATOR . '404.html');
    return true;
}

return false; // fichier existant : le serveur intégré le sert normalement

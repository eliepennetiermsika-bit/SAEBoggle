<?php
// db.php - connexion à la base de données selon l'environnement

if (!function_exists('charger_env')) {
    function charger_env(string $chemin): array
    {
        if (!is_readable($chemin)) {
            die("Fichier de configuration introuvable : $chemin");
        }
    
        $config = [];
        foreach (file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || str_starts_with($ligne, '#')) {
                continue; // on saute les commentaires et les lignes vides
            }
            [$cle, $valeur] = explode('=', $ligne, 2);
            $config[trim($cle)] = trim($valeur);
        }
    
        return $config;
    }
}

if (is_readable(__DIR__ . '/.env.local')) {
    $config = charger_env(__DIR__ . '/.env.local');
} else {
    $config = [
        'DB_DRIVER'  => getenv('DB_DRIVER') ?: 'pgsql',
        'DB_HOST'    => getenv('DB_HOST'),
        'DB_PORT'    => getenv('DB_PORT'),
        'DB_NAME'    => getenv('DB_NAME'),
        'DB_USER'    => getenv('DB_USER'),
        'DB_PASS'    => getenv('DB_PASS'),
        'DB_SSLMODE' => getenv('DB_SSLMODE') ?: 'require',
        'SMTP_USER' => getenv('SMTP_USER'),
        'SMTP_PASS' => getenv('SMTP_PASS'),
    ];
}

try {
    $dsn = "pgsql:host={$config['DB_HOST']};port={$config['DB_PORT']};dbname={$config['DB_NAME']};sslmode={$config['DB_SSLMODE']}";
    $pdo = new PDO($dsn, $config['DB_USER'], $config['DB_PASS']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Erreur de connexion à la base de données :'.$e);
    die('Erreur de connexion à la base de donnée');
}
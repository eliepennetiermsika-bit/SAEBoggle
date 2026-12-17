<?php
function cle_de_comptage(string $valeur): string {
    $sel = getenv('SEL_APPLICATIF');

    if ($sel === false || $sel === '') {
        $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        if ($https) {
            throw new RuntimeException("La variable d'environnement SEL_APPLICATIF n'est pas définie sur le serveur.");
        }
        $sel = 'sel-de-developpement';
    }

    return hash_hmac('sha256', $valeur, $sel);
}

function est_verrouille(PDO $pdo, string $username): bool
{
    $maintenant = time();

    $pdo->prepare("DELETE FROM public.tentatives WHERE horodatage < :limite")
        ->execute([':limite' => $maintenant - 3600]);

    $parUsername = $pdo->prepare("SELECT COUNT(*) FROM public.tentatives WHERE hashuser = :cle AND horodatage > :depuis");
    $parUsername->execute([':cle' => cle_de_comptage($username), ':depuis' => $maintenant - 900]);

    $parIp = $pdo->prepare("SELECT COUNT(*) FROM public.tentatives WHERE haship = :cle AND horodatage > :depuis");
    $parIp->execute([':cle' => cle_de_comptage($_SERVER['REMOTE_ADDR'] ?? ''), ':depuis' => $maintenant - 900]);

    return (int) $parUsername->fetchColumn() >= 5 || (int) $parIp->fetchColumn() >= 20;
}

// Note un échec de connexion. À appeler pour un compte inconnu ET pour un mauvais mot de passe.
function enregistrer_echec(PDO $pdo, string $username): void
{
    $pdo->prepare("INSERT INTO public.php_tentatives (email_hache, ip_hachee, horodatage) VALUES (:e, :i, :h)")
        ->execute([
            ':e' => cle_de_comptage($username),
            ':i' => cle_de_comptage($_SERVER['REMOTE_ADDR'] ?? ''),
            ':h' => time(),
        ]);
}
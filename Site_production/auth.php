<?php 
require __DIR__.'/db.php';

$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

session_set_cookie_params([
  'lifetime' => 0,
  'path' => '/',
  'secure' => $https,
  'httponly' => true,
  'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start();

if (isset($_SESSION['derniere_activite']) && time() - $_SESSION['derniere_activite'] > 1800) {
    session_unset();
    session_destroy();
    header('Location:index.php');
    exit;
}
$_SESSION['derniere_activite'] = time();

function exiger_connexion():void {
    if (empty($_SESSION['user'])) {
        header('Location: index.php');
        exit;
    }
}

function exiger_role(string ...$roles): void {
    exiger_connexion();
    if(!in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        exit("Accès refusé");
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifier_csrf(): void
{
    $attendu = $_SESSION['csrf'] ?? '';
    $recu    = $_POST['csrf'] ?? '';

    // Deux pièges : un jeton absent des deux côtés ('' === '') ne doit jamais passer,
    // et csrf[]=x enverrait un tableau, que hash_equals() refuse en plantant.
    if ($attendu === '' || !is_string($recu) || !hash_equals($attendu, $recu)) {
        http_response_code(403);
        exit('Requête refusée.');
    }
}
?>

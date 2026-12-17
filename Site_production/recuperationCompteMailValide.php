<?php
    require __DIR__.'/db.php';

    $errorMessage = '';
    $token = $_POST['token'] ?? $_GET['token'] ?? '';

    if ($token === '') {
        header("Location:connexion.php");
        exit();
    }

    $tokenhash = hash('sha256', $token);

    $requete = $pdo->prepare("SELECT u.id, u.username FROM public.reinitialisationmdp r JOIN public.utilisateur u ON u.id = r.iduser WHERE r.token = ? AND r.used_at IS NULL AND r.expires_at > now()");
    $requete->execute([$tokenhash]);
    $userAccount = $requete->fetch();

    if (!$userAccount) {
        header("Location:connexion.php");
        error_log('reset: refus regex, type=' . gettype($token) . ' len=' . (is_string($token) ? strlen($token) : 'n/a'));
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'] ?? '';

        if ($password !== ($_POST['confpassword'] ?? '')) {
            $errorMessage = "Le mot de passe entrer est différent de sa confirmation";
        } elseif (strlen($password) < 15) {
            $errorMessage = 'Le mot de passe doit avoir au moins 15 caractere';
        } else {
            $pdo->beginTransaction();
            try {
                $requete = $pdo->prepare("UPDATE public.utilisateur SET password = ? WHERE id = ?");
                $requete->execute([password_hash($password, PASSWORD_DEFAULT), $userAccount['id']]);
                $requete = $pdo->prepare('UPDATE public.reinitialisationmdp SET used_at = now() WHERE token = ? AND iduser = ? AND used_at IS NULL');
                $requete->execute([$tokenhash, $userAccount['id']]);
                $pdo->commit();
            } catch(Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            header('Location:connexion.php');
            error_log('reset: aucun jeton valide en base pour hash=' . substr($tokenhash, 0, 8));
            exit();
        }
    }elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header("Location:connexion.php");
        error_log('reset: consommation échouée');
        exit();
    }
;    
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boggle : Online - Account Recuperation</title>
    <link rel="stylesheet" href="recup.css">
</head>
<body>
    <h1 class="logo">Boggle : Online</h1>
    <main class="card">
        <h2>Réinitialisation du mot de passe</h2><br>
        <p>Votre nom d'utilisateur est : <?= htmlspecialchars($userAccount['username'] ?? 'something went wrong while searching your username') ?></p><br>
        <form action="#" method="post">
            <input type="hidden" name="token" value = "<?= htmlspecialchars($token) ?>">
            <label for="newPassword">Nouveau mot de passe</label><br>
            <input type="password" id="newPassword" name="password" placeholder="Veuillez entrer un mot de passe de 15 caractere minimum" minlength="15"><br>
            <label for="confirmationNewPassword">Confirmation du nouveau mot de passe</label><br>
            <input type="password" name="confpassword" id="confirmationNewPassword"><br>
            <input type="submit" placeholder="Change your password"><br>
        </form>
        <br>
        <?= htmlspecialchars($errorMessage) ?>
    </main>
</body>
</html>
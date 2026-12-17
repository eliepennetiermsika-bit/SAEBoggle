<?php
    require __DIR__.'/db.php';
    require __DIR__.'/auth.php';
    require __DIR__.'/verouillage.php';
    require __DIR__.'/protection.php';

    $username = '';
    $hashFactice = getenv('HASH_FACTICE');
    $error_message = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifier_csrf();
        $username = $_POST['username'] ?? '';
        if ($username !== '') {
            if (est_verrouille($pdo, $username)) {
                $error_message = "Trop de tentative, réaissayer plus tard";
            } else {
                $requete = $pdo->prepare('SELECT * FROM public.utilisateur WHERE username = ?');
                $requete->execute([$username]);
                $compte = $requete->fetch();

                $ok = password_verify($_POST['password'] ?? '', $compte ? $compte['password'] : $hashFactice);
                if ($compte && $ok) {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id'=>$compte['id'],
                        'username' => $compte['username'],
                        'profilePicture' => $compte['profilepicture'],
                        'mail' => $compte['mail'],
                    ];
                    header('Location:mainPage.php');
                    exit();
                } else {
                    $hashFactice = getenv('HASH_FACTICE') ?? '';
                    if (!$hashFactice || $hashFactice === '') {
                        error_log('Fake Hash not defined, security problem');
                    }
                    $error_message = "Nom d'utilisateur ou mot de passe incorrect.";
                    password_verify($_POST['mot_de_passe'] ?? '', $hashFactice);
                    enregistrer_echec($pdo, $_POST['username']);
                }
            }
            
        }
    }
    
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Boggle : Online - Connexion</title>
        <link rel="stylesheet" href="style.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@700;800&family=JetBrains+Mono&family=Kanit:wght@400;500&display=swap" rel="stylesheet">
    </head>
    <body>
        <h1 class="logo">Boggle : Online</h1>
        <div class="plateau" aria-hidden="false"></div>
        <main class = "carte">
            <h2 class= carte__titre>Connexion</h2><br>
            <form action="#" method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="username">Nom d'utilisateur</label><br>
                <input type="text" name="username" id="username" placeholder="username - no email" value="<?= htmlspecialchars($username ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <br>
                <label for="password">Mot de Passe</label><br>
                <input type="password" id="password" name="password" placeholder="account's password">
                <button class="bouton" type="submit">Connexion</button>
            </form>
            <p><?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?></p>
            <a href="accountCreation.php">Créer un compte ici</a><br>
            <a href="recuperationCompteMail.php">Tu as oublié ton nom d"utilisateur ou ton mot de passe ? Click ici</a>

        </main>
    </body>
</html>
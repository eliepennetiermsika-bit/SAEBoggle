<?php
    require __DIR__.'/db.php';
    require __DIR__.'/protection.php';

    $errorMessage = '';
    $newUsername = '';
    $newRecupMail = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifier_csrf();
        $action = $_POST["action"];
        switch($action) {
            case "home":
                header("Location:connexion.php");
                exit();
            
            case "createAccount":
                $newUsername = $_POST["newUsername"];
                $newRecupMail = $_POST["newRecupMail"] ?? null;
                $confirmationMail = $_POST["confirmationNewMail"] ?? null;
                $newPassword = $_POST["newPassword"];
                $confirmationPassword = $_POST["confirmationNewPassword"];
                $pp = __DIR__.'/defaultPP.png';

                $requete = $pdo->prepare("Select count(*) from public.utilisateur where username = ?");
                $requete->execute([$newUsername]);
                $comptes = $requete->fetchColumn();

                if ($comptes != 0) {
                    $errorMessage = "Le nom d'utilisateur est déjà utilisé";
                    break;
                }

                if ($newRecupMail === $confirmationMail && $newPassword === $confirmationPassword) {
                    $requete = $pdo->prepare("Insert into public.utilisateur (username, profilepicture, mail, password) values (?,?,?,?)");
                    $requete->execute([$newUsername, $pp,  $newRecupMail, password_hash($newPassword, PASSWORD_DEFAULT)]);
                    header('Location:connexion.php');
                    exit();
                } else {
                    $errorMessage = "Error : the mail or the password entered are different than their confirmation";
                }
                break;
            default:
                die("Error while creating account, please exit");
                exit();
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Boggle : Online - Account Creation</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
         <link rel="stylesheet" href="account.css">
    </head>
    <body>
        <h1 class="logo">Boggle : Online</h1>
        <form class="accueil" action="#" method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="home">
            <button type="submit" value="Home" aria-label="Retour à l'accueil"></button>
        </form>
        <main class="carte">
            <h2 class="carte__titre">Nouvel utilisateur</h2>
            <form  action="#" method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="createAccount">
                <label for="validUsername">Entre un nom d'utilisateur valide</label><br>
                <input type="text" id="newUsername" name="newUsername" required value='<?= htmlspecialchars($newUsername, ENT_QUOTES, 'UTF-8') ?>'><br>
                <label for="optionalMail">(Optionel) Mail de récupération</label><br>
                <input type="text" id="newRecupMail" name="newRecupMail" value="<?= htmlspecialchars($newRecupMail != null ? $newRecupMail : '', ENT_QUOTES, 'UTF-8') ?>"><br>
                <label for="confirmationMail">Confirmation du Mail de récupération</label><br>
                <input type="text" id="confirmationNewMail" name="confirmationNewMail"><br>
                <label for="newPassword">Entrez un mot de passe d'au minimum 15 caractere</label><br>
                <input type="password" id="newPassword" name="newPassword" required><br>
                <label for="confirmationPassword">Confirmer le mot de passe</label><br>
                <input type="password" id="confirmationNewPassword" name="confirmationNewPassword" placeholder="veuillez ré-entrer le mot de passe" required><br>
                <input type="submit" class="bouton"><br>
            </form>
            <br><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </main>
        
    </body>
</html>
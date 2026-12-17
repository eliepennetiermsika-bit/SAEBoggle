<?php
    require __DIR__.'/db.php';
    require __DIR__.'/mailHandler.php';

    $errorMessage = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'];
        switch($action) {
            case "home":
                header("Location:index.php");
                exit();
            
            case "mailSending":
                $mailEntered = $_POST['mail'] ?? '';

                $requete = $pdo->prepare('SELECT Count(*) FROM public.utilisateur WHERE mail = ?');
                $requete->execute([$mailEntered]);
                $nbComptes = $requete->fetchColumn();

                if ($nbComptes == 1 && $mailEntered != '') {
                    sendingEmail($pdo, $mailEntered);
                } else {
                    //DEBUG Message
                    //$errorMessage = "The mail's not in use";
                }
                $errorMessage = "if the mail have been linked to an account, a mail to reset password have been sent";
                break;
            
            default:
                die("Error while sending recuperation mail, please exit");
        }
    }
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
    <form action='#' method='post' class="home-form">
        <input type="hidden" name="action" value="home">
        <button type="submit" class="home-button"></button>
    </form>
    <main class="card">
        <h2>Récupération de compte</h2>
        <p>Veuillez entrer votre mail, si un compte est associé à ce mail, un email contenant le lien de réinitialisation vous sera envoyé</p>
        <form action="#" method="post">
            <input type="hidden" name="action" value="mailSending">
            <label for="recuperationMail">Mail</label><br>
            <input type="text" id="recupMail" name="mail" required><br>
            <input type="submit" value="Sending the mail"><br>
        </form>
        <br>
        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
    </main>
    
</body>
</html>
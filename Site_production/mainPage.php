<?php
    require __DIR__.'/db.php';
    require __DIR__.'/auth.php'; 
    require __DIR__.'/protection.php';
    exiger_connexion();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifier_csrf();
    }

    $user = $_SESSION['user'];
    $username = $user['username'];
    $pp = $user['profilePicture'];
    $mail = $user['mail'];
    $id = $user['id'];

    $categorie = $_GET['filterAnswer'] ?? '';

    switch($categorie) {     
        case "bestScore":
            $requete = $pdo->prepare("SELECT u.id, u.username, u.isprivate, MAX(p.score) as valeur FROM public.utilisateur u JOIN public.participate p ON u.id = p.iduser GROUP BY u.id, u.username, u.isprivate ORDER BY MAX(p.score) DESC");
            break;
        
        case "maxTotalScore" :
            $requete = $pdo->prepare("SELECT u.id, u.username, u.isprivate, SUM(p.score) as valeur FROM public.utilisateur u JOIN public.participate p ON u.id = p.iduser GROUP BY u.id, u.username, u.isprivate ORDER BY SUM(p.score) DESC");
            break;

        case "mostWordFound":
            $requete = $pdo->prepare("SELECT u.id, u.username, u.isprivate, MAX(p.wordfound) as valeur FROM public.utilisateur u JOIN public.participate p ON u.id = p.iduser GROUP BY u.id, u.username, u.isprivate ORDER BY MAX(p.wordfound) DESC");
            break;

        case "totalGamePlayed":
            $requete = $pdo->prepare("SELECT u.id, u.username, u.isprivate, count(p.iduser) as valeur FROM public.utilisateur u JOIN public.participate p ON u.id = p.iduser GROUP BY u.id, u.username, u.isprivate ORDER BY count(p.iduser) DESC");
            break;

        case "totalWordFound":
            $requete = $pdo->prepare("SELECT u.id, u.username, u.isprivate, SUM(p.wordfound) as valeur FROM public.utilisateur u JOIN public.participate p ON u.id = p.iduser GROUP BY u.id, u.username, u.isprivate ORDER BY SUM(p.wordfound) DESC");
            break;
        
        case "mostVictory":
            $requete = $pdo->prepare("SELECT u.id, u.username, u.isprivate, count(p.iduser) as valeur FROM public.utilisateur u JOIN public.participate p ON u.id = p.iduser WHERE p.isVictory GROUP BY u.id, u.username, u.isprivate ORDER BY count(p.iduser) DESC");
            break;

        default:
            $requete = $pdo->prepare("SELECT u.id, u.username, u.isprivate, SUM(p.score) as valeur FROM public.utilisateur u JOIN public.participate p ON u.id = p.iduser GROUP BY u.id, u.username, u.isprivate ORDER BY SUM(p.score) DESC");
    }       
    $requete->execute();
    $leaderboardValue = $requete->fetchAll();
    $i = 1;
    $accountPlace = '';
    $accountValue = '';


?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Boggle : Online - Home</title>
        <link rel="stylesheet" href="mainPage.css">
    </head>
    <body>
        <h1>Boggle : Online</h1>
        <div class="headerMenu">
            <a href="chat.php">Chats</a>
            <a href="gameCC.php">Jouer</a>
            <a href="account.php"><img src="<?= htmlspecialchars($pp) ?>" alt="Profil"></a>
        </div>
        <div class="historicMenu">
            <h2>Historique des dernieres parties</h2><br>
            Jouer à : *date*<br>
            - Joueur 1 : *username*<br>
            Score : *player's score*<br>
            - Joueur 2 : ---<br>

            <a href="historique.php">Historique</a>
        </div>
        <div class="dictionnaryMenu">
            Un mot que tu ne connaissais pas ?<br>
            Une curiosité sur la définition d'un autre ?<br>
            N'attendez plus, allez voir le<br>
            <a href="dictionnary.php">Dictionnaire</a>
        </div>
        <div class="stats">
            <h2>Stats</h2>
            Meilleur Score (BS): <br>
            Score Total (TS): <br>
            Plus grand nombre de mots trouvés (MWF): <br>
            Nombre total de partie jouée (MGP): <br>
            Nombre total de mots trouvés (TWF): <br>
            Nombre total de victoire (en JcJ) (TGW): <br>
        </div>
        <div class="demandeChat">
            <h2>Demandes de Chat</h2>
            <form action="#" method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="nomUtilisateur">
                    Username
                </label>
                <input type="submit" name="answer" value="accept">
                <input type="submit" name="answer" value="refuse">
            </form>
        </div>
        <div class="leaderboard">
            <b>Pos - Username - Score</b>
            <table class="leaderboardMain">
                <tbody>
                    <?php foreach($leaderboardValue as $c):
                        if ($c['id'] == $id) {
                            $accountValue = $c['valeur'];
                            $accountPlace = $i;
                        } elseif ($c['isprivate']) {
                            continue;
                        }
                        ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($i) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($c['username']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($c['valeur']) ?>
                        </td>
                    </tr>
                    <?php 
                        $i++;
                        endforeach; 
                    ?>
                </tbody>
            </table>
            <div class="ownPosition">
                <table>
                        <tr>
                            <?php if ($accountPlace !== '' && $accountValue !== ''): ?>
                                <td>
                                    <?= htmlspecialchars($accountPlace) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($username) ?>
                                </td>
                                <td> <?= htmlspecialchars($accountValue) ?></td>
                            <?php else: ?>
                                <td>
                                    Aucune Partie jouée
                                </td>
                            <?php endif ?>
                        </tr>
                </table>
                
            </div>
            <div class="leaderboardCategorie">
                <?php 
                    /*
                    BS = Best Score
                    TS = Total Score
                    MWF = Most Word Found
                    MGP = Most Game Played
                    TWF = Total Word Found
                    TGW = Total Game Won
                    */
                ?>
                <b>Filtre</b>
                <form action="#" method="get">
                    <input type="hidden" name="filterAnswer" value="bestScore">
                    <input type="submit" value="BS"> 
                </form>
                <form action="#" method="get">
                    <input type="hidden" name="filterAnswer" value="maxTotalScore">
                    <input type="submit"  value="TS">
                </form>
                <form action="#" method="get">
                    <input type="hidden" name="filterAnswer" value="mostWordFound">
                    <input type="submit"  value="MWF">
                </form>
                <form action="#" method="get">
                    <input type="hidden" name="filterAnswer" value="totalGamePlayed">
                    <input type="submit"  value="MGP">
                </form>
                <form action="#" method="get">
                    <input type="hidden" name="filterAnswer" value="totalWordFound">
                    <input type="submit"  value="TWF">
                </form>
                <form action="#" method="get">
                    <input type="hidden" name="filterAnswer" value="mostVictory">
                    <input type="submit"  value="TGW">
                </form>
            </div>
        </div>
        <form action="logout.php">
            <input type="submit" value="Deconnexion">
        </form>
    </body>
</html>
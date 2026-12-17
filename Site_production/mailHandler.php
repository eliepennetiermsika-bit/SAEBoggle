<?php
    require __DIR__.'/db.php';

    function createPasswordResetLink(PDO $pdo, string $email): string {
        $requete = $pdo->prepare('SELECT id from public.utilisateur where mail = ?');
        $requete->execute([$email]);
        $user = $requete->fetchColumn();
        $link = '';

        if ($user) {
            $requete = $pdo->prepare("DELETE FROM public.reinitialisationmdp WHERE iduser = ? AND used_at IS NULL");
            $requete->execute([$user]);

            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            $requete = $pdo->prepare("INSERT INTO public.reinitialisationmdp (iduser, token, expires_at) values (?,?, now() + interval '30 minutes')");
            $requete -> execute([$user, $tokenHash]);

            $link = "https://saeboggle.onrender.com/recuperationCompteMailValide.php?token=".$token;

        }
        return $link;
    }

    function sendingEmail(PDO $pdo, string $mailEntered):
    void
    {
        $cle = getenv('RELAI_API_KEY');
        if (!$cle || $cle === '') {
            error_log('Relais : variable RELAI_API_KEY absente');
            exit();
        }

        $resetLink = createPasswordResetLink($pdo, $mailEntered);

        if ($resetLink === '') {
            error_log('Link creation : email non valide (inexistant)');
            exit();
        }

        $corps = json_encode([
        'type' => 'password_reset',
        'to'   => $mailEntered,
        'link' => $resetLink,
        ], JSON_UNESCAPED_SLASHES);

        $ch = curl_init('https://tfressin.fr/elearning/api/v1/send');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $corps,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $cle,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10, // délai maximal en secondes
        ]);

        $reponse = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($reponse || $code != 202) {
            error_log('Relai : code '.$code);
        }
        return;
    }


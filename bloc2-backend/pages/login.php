<?php
session_start();
require_once __DIR__ . '/../classes/AgentCaisse.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ident = trim($_POST['identifiant'] ?? '');
    $clair = $_POST['cle_secrete'] ?? '';

    $agent = AgentCaisse::connexionPossible($ident, $clair);
    if ($agent !== null) {
        $_SESSION['agent_id']   = $agent->id;
        $_SESSION['agent_role'] = $agent->role;
        $_SESSION['agent_nom']  = $agent->identifiant;
        header('Location: tableau-de-bord.php');
        exit;
    }
    $erreur = "Identifiant ou clé secrète incorrects.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion — Espace agent Wakdo</title>
    <link rel="stylesheet" href="../style-interne.css">
</head>
<body class="page-connexion">
    <main class="bloc-login">
        <h1>Espace agent Wakdo</h1>
        <p class="sous-titre">Connexion réservée au personnel de borne</p>

        <?php if ($erreur !== ''): ?>
            <p class="message-erreur"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <label>
                Identifiant
                <input type="text" name="identifiant" required>
            </label>
            <label>
                Clé secrète
                <input type="password" name="cle_secrete" required>
            </label>
            <button type="submit">Entrer</button>
        </form>
    </main>
</body>
</html>

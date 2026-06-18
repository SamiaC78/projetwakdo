<?php
session_start();
if (empty($_SESSION['agent_id']) || !in_array($_SESSION['agent_role'], ['admin', 'accueil'], true)) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../classes/Recu.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['recu_id'])) {
    $r = new Recu();
    $r->id = (int) $_POST['recu_id'];
    $r->fairePasserA('livree');
    header('Location: accueil.php');
    exit;
}

$recus = Recu::fileAccueil();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Accueil — Wakdo</title>
    <link rel="stylesheet" href="../style-interne.css">
</head>
<body>
    <header class="barre-interne">
        <h1>Reçus prêts à remettre</h1>
        <nav>
            <span>Agent : <?= htmlspecialchars($_SESSION['agent_nom']) ?></span>
            <a href="logout.php">Se déconnecter</a>
        </nav>
    </header>

    <main class="bloc-interne">
        <?php if (empty($recus)): ?>
            <p class="message-info">Pas de reçu à remettre pour l'instant.</p>
        <?php endif; ?>

        <?php foreach ($recus as $r): ?>
            <article class="carte-recu progression-prete">
                <header>
                    <strong>Reçu n° <?= (int) $r['id'] ?></strong>
                    <span><?= htmlspecialchars($r['mode_retrait']) ?></span>
                </header>
                <p>Total : <?= number_format((float) $r['total'], 2, ',', ' ') ?> €</p>
                <form method="post">
                    <input type="hidden" name="recu_id" value="<?= (int) $r['id'] ?>">
                    <button>Remettre au client</button>
                </form>
            </article>
        <?php endforeach; ?>
    </main>
</body>
</html>

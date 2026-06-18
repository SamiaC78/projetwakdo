<?php
session_start();
if (empty($_SESSION['agent_id']) || !in_array($_SESSION['agent_role'], ['admin', 'preparation'], true)) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../classes/Recu.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['recu_id'])) {
    $r = new Recu();
    $r->id = (int) $_POST['recu_id'];
    $vers = $_POST['vers'] ?? '';
    $r->fairePasserA($vers);
    header('Location: preparation.php');
    exit;
}

$recus = Recu::filePreparation();
// var_dump($recus); exit; // utile quand je debug la file d'attente
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Préparation — Wakdo</title>
    <link rel="stylesheet" href="../style-interne.css">
</head>
<body>
    <header class="barre-interne">
        <h1>File de préparation</h1>
        <nav>
            <span>Agent : <?= htmlspecialchars($_SESSION['agent_nom']) ?></span>
            <a href="logout.php">Se déconnecter</a>
        </nav>
    </header>

    <main class="bloc-interne">
        <p class="rappel">Les reçus apparaissent ici dès qu'un client valide sa borne. Les plus anciens d'abord.</p>

        <?php if (empty($recus)): ?>
            <p class="message-info">Aucun reçu en attente pour le moment.</p>
        <?php endif; ?>

        <?php foreach ($recus as $r): ?>
            <article class="carte-recu progression-<?= htmlspecialchars($r['progression']) ?>">
                <header>
                    <strong>Reçu n° <?= (int) $r['id'] ?></strong>
                    <span><?= htmlspecialchars($r['mode_retrait']) ?></span>
                    <span><?= htmlspecialchars($r['horodatage']) ?></span>
                </header>
                <p>Total : <?= number_format((float) $r['total'], 2, ',', ' ') ?> €</p>
                <p>Statut : <?= htmlspecialchars($r['progression']) ?></p>
                <form method="post">
                    <input type="hidden" name="recu_id" value="<?= (int) $r['id'] ?>">
                    <?php if ($r['progression'] === 'en_attente'): ?>
                        <button name="vers" value="en_preparation">Démarrer la préparation</button>
                    <?php elseif ($r['progression'] === 'en_preparation'): ?>
                        <button name="vers" value="prete">Marquer comme prête</button>
                    <?php endif; ?>
                </form>
            </article>
        <?php endforeach; ?>
    </main>
</body>
</html>

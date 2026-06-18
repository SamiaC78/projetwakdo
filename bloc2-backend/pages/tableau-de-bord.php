<?php
session_start();
if (empty($_SESSION['agent_id']) || $_SESSION['agent_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../classes/Catalogue.php';

$messages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'ajouter') {
        $c = new Catalogue();
        $c->designation = trim($_POST['designation'] ?? '');
        $c->section     = $_POST['section'] ?? 'plat';
        $c->montantTtc  = (float) ($_POST['montant_ttc'] ?? 0);
        $c->visuel      = trim($_POST['visuel'] ?? '');
        $c->enVente     = isset($_POST['en_vente']);
        $c->inscrire();
        $messages[] = "Article « {$c->designation} » ajouté au catalogue.";
    } elseif ($action === 'retirer' && !empty($_POST['id'])) {
        $c = new Catalogue();
        $c->id = (int) $_POST['id'];
        $c->detruire();
        $messages[] = "Article retiré du catalogue.";
    }
}

$articles = Catalogue::chargerToutes();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord — Wakdo</title>
    <link rel="stylesheet" href="../style-interne.css">
</head>
<body>
    <header class="barre-interne">
        <h1>Tableau de bord</h1>
        <nav>
            <span>Agent : <?= htmlspecialchars($_SESSION['agent_nom']) ?> (admin)</span>
            <a href="logout.php">Se déconnecter</a>
        </nav>
    </header>

    <main class="bloc-interne">
        <?php foreach ($messages as $m): ?>
            <p class="message-ok"><?= htmlspecialchars($m) ?></p>
        <?php endforeach; ?>

        <section class="cadre">
            <h2>Ajouter un article au catalogue</h2>
            <form method="post">
                <input type="hidden" name="action" value="ajouter">
                <label>Désignation <input type="text" name="designation" required></label>
                <label>Section
                    <select name="section">
                        <option value="plat">Plat</option>
                        <option value="accompagnement">Accompagnement</option>
                        <option value="boisson">Boisson</option>
                        <option value="sauce">Sauce</option>
                        <option value="dessert">Dessert</option>
                    </select>
                </label>
                <label>Montant TTC (€) <input type="number" step="0.01" name="montant_ttc" required></label>
                <label>Visuel (fichier image) <input type="text" name="visuel" placeholder="exemple.png"></label>
                <label><input type="checkbox" name="en_vente" checked> En vente</label>
                <button type="submit">Inscrire au catalogue</button>
            </form>
        </section>

        <section class="cadre">
            <h2>Catalogue actuel (<?= count($articles) ?> articles)</h2>
            <table class="tableau-articles">
                <thead>
                    <tr><th>Désignation</th><th>Section</th><th>Montant</th><th>En vente</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($articles as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['designation']) ?></td>
                        <td><?= htmlspecialchars($a['section']) ?></td>
                        <td><?= number_format((float) $a['montant_ttc'], 2, ',', ' ') ?> €</td>
                        <td><?= $a['en_vente'] ? 'oui' : 'non' ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Retirer cet article ?');">
                                <input type="hidden" name="action" value="retirer">
                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <button type="submit" class="lien-retirer">Retirer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>

<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../classes/Recu.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erreur' => 'Seul POST est accepté ici.']);
    exit;
}

$donnees = json_decode(file_get_contents('php://input'), true);
if (!is_array($donnees)) {
    http_response_code(400);
    echo json_encode(['erreur' => 'Corps JSON invalide.']);
    exit;
}

$lignes      = $donnees['lignes'] ?? [];
$modeRetrait = $donnees['mode_retrait'] ?? 'sur_place';
$numBorne    = (int) ($donnees['num_borne'] ?? 0);

if (!is_array($lignes) || count($lignes) === 0) {
    http_response_code(400);
    echo json_encode(['erreur' => 'Aucune ligne dans le reçu.']);
    exit;
}

$total = 0.0;
foreach ($lignes as $l) {
    $total += ((float) ($l['montant'] ?? 0)) * ((int) ($l['quantite'] ?? 1));
}

$recu = new Recu();
$recu->numBorne    = $numBorne;
$recu->modeRetrait = $modeRetrait;
$recu->total       = round($total, 2);
$recu->progression = 'en_attente';
$recuId = $recu->inscrire();

foreach ($lignes as $l) {
    Recu::ajouterDetail(
        $recuId,
        (string) ($l['descriptif'] ?? ''),
        (float)  ($l['montant'] ?? 0),
        (int)    ($l['quantite'] ?? 1)
    );
}

// temps d'attente approximatif - valeur fictive le temps que je branche un vrai calcul
$attente = random_int(3, 12);

echo json_encode([
    'recu_id'        => $recuId,
    'numero_affiche' => str_pad((string) $recuId, 3, '0', STR_PAD_LEFT),
    'total'          => round($total, 2),
    'attente_min'    => $attente,
]);

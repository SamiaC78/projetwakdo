<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../classes/Catalogue.php';

$section = $_GET['section'] ?? null;

if ($section !== null) {
    $articles = Catalogue::parSection($section);
} else {
    $articles = Catalogue::chargerToutes();
}

$reponse = array_map(function ($a) {
    return [
        'id'          => (int) $a['id'],
        'designation' => $a['designation'],
        'section'     => $a['section'],
        'montant_ttc' => (float) $a['montant_ttc'],
        'visuel'      => $a['visuel'],
        'en_vente'    => (bool) $a['en_vente'],
    ];
}, $articles);

echo json_encode($reponse, JSON_UNESCAPED_UNICODE);

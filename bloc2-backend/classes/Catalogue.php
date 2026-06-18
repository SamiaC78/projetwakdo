<?php
require_once __DIR__ . '/Entree.php';

// TODO : prevoir une methode parIdent() comme dans AgentCaisse pour faire un get rapide.

class Catalogue extends Entree
{
    protected static string $tableSql = 'catalogue';  // attention au nom, j'ai galere avec ca

    public string $designation = '';
    public string $section = '';
    public float $montantTtc = 0.0;
    public ?string $visuel = null;
    public bool $enVente = true;

    public function inscrire(): int
    {
        return $this->poser([
            'designation' => $this->designation,
            'section'     => $this->section,
            'montant_ttc' => $this->montantTtc,
            'visuel'      => $this->visuel,
            'en_vente'    => $this->enVente ? 'true' : 'false',
        ]);
    }

    public static function parSection(string $s): array
    {
        $req = BasePostgres::lien()->prepare(
            'SELECT * FROM catalogue WHERE section = :s AND en_vente = TRUE ORDER BY designation'
        );
        $req->execute([':s' => $s]);
        return $req->fetchAll();
    }
}

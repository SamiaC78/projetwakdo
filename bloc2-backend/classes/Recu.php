<?php
require_once __DIR__ . '/Entree.php';

class Recu extends Entree
{
    protected static string $tableSql = 'recu';

    public int $numBorne = 0;
    public string $modeRetrait = 'sur_place';
    public float $total = 0.0;
    public string $progression = 'en_attente';

    public function inscrire(): int
    {
        return $this->poser([
            'num_borne'    => $this->numBorne,
            'mode_retrait' => $this->modeRetrait,
            'total'        => $this->total,
            'progression'  => $this->progression,
        ]);
    }

    public static function filePreparation(): array
    {
        $req = BasePostgres::lien()->prepare(
            "SELECT * FROM recu WHERE progression IN ('en_attente','en_preparation') ORDER BY horodatage ASC"
        );
        $req->execute();
        return $req->fetchAll();
    }

    public static function fileAccueil(): array
    {
        $req = BasePostgres::lien()->prepare("SELECT * FROM recu WHERE progression = 'prete' ORDER BY horodatage ASC");
        $req->execute();
        return $req->fetchAll();
    }

    public function fairePasserA(string $vers): void
    {
        if (!in_array($vers, ['en_preparation', 'prete', 'livree'], true)) return;
        $sql = $vers === 'livree'
            ? 'UPDATE recu SET progression = :p, livre_le = CURRENT_TIMESTAMP WHERE id = :i'
            : 'UPDATE recu SET progression = :p WHERE id = :i';
        BasePostgres::lien()->prepare($sql)->execute([':p' => $vers, ':i' => $this->id]);
        $this->progression = $vers;
    }

    public static function ajouterDetail(int $recuId, string $descriptif, float $montant, int $qte = 1): void
    {
        BasePostgres::lien()->prepare(
            'INSERT INTO recu_ligne (recu_id, descriptif, montant, quantite) VALUES (:r, :d, :m, :q)'
        )->execute([
            ':r' => $recuId,
            ':d' => $descriptif,
            ':m' => $montant,
            ':q' => $qte,
        ]);
    }
}

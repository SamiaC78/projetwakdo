<?php
require_once __DIR__ . '/Entree.php';

class AgentCaisse extends Entree
{
    protected static string $tableSql = 'agent_caisse';

    public string $identifiant = '';
    public string $cleSecrete = '';
    public string $role = 'preparation';

    public static function parIdentifiant(string $ident): ?self
    {
        $req = BasePostgres::lien()->prepare('SELECT * FROM agent_caisse WHERE identifiant = :i LIMIT 1');
        $req->execute([':i' => $ident]);
        $ligne = $req->fetch();
        if (!$ligne) return null;

        $a = new self();
        $a->id = (int) $ligne['id'];
        $a->identifiant = $ligne['identifiant'];
        $a->cleSecrete = $ligne['cle_secrete'];
        $a->role = $ligne['role'];
        return $a;
    }

    public static function connexionPossible(string $ident, string $clair): ?self
    {
        $agent = self::parIdentifiant($ident);
        if ($agent === null) return null;
        if (!password_verify($clair, $agent->cleSecrete)) return null;
        return $agent;
    }

    public function inscrire(): int
    {
        return $this->poser([
            'identifiant' => $this->identifiant,
            'cle_secrete' => $this->cleSecrete,
            'role'        => $this->role,
        ]);
    }
}

<?php
// Entree : classe mere abstraite. Toutes les entites en heritent.
// Samia — bloc 2.

abstract class Entree
{
    protected static string $tableSql = '';
    public ?int $id = null;

    public static function chargerToutes(): array
    {
        $req = BasePostgres::lien()->prepare('SELECT * FROM ' . static::$tableSql);
        $req->execute();
        return $req->fetchAll();
    }

    public static function trouverUne(int $id): ?array
    {
        $req = BasePostgres::lien()->prepare('SELECT * FROM ' . static::$tableSql . ' WHERE id = :i');
        $req->execute([':i' => $id]);
        $r = $req->fetch();
        return $r ?: null;
    }

    protected function poser(array $champs): int
    {
        if ($this->id === null) {
            $cols = array_keys($champs);
            $ph   = array_map(fn($c) => ':' . $c, $cols);
            $sql  = sprintf(
                'INSERT INTO %s (%s) VALUES (%s) RETURNING id',
                static::$tableSql,
                implode(', ', $cols),
                implode(', ', $ph)
            );
            $req = BasePostgres::lien()->prepare($sql);
            $req->execute($champs);
            $this->id = (int) $req->fetch()['id'];
        } else {
            $set = array_map(fn($c) => "$c = :$c", array_keys($champs));
            $sql = sprintf('UPDATE %s SET %s WHERE id = :id', static::$tableSql, implode(', ', $set));
            $req = BasePostgres::lien()->prepare($sql);
            $champs['id'] = $this->id;
            $req->execute($champs);
        }
        return $this->id;
    }

    public function detruire(): void
    {
        if ($this->id === null) return;
        BasePostgres::lien()
            ->prepare('DELETE FROM ' . static::$tableSql . ' WHERE id = :i')
            ->execute([':i' => $this->id]);
    }
}

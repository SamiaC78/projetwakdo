<?php
// Acces a la base PostgreSQL via PDO — singleton
// Samia — bloc 2

class BasePostgres
{
    private static ?PDO $cnx = null;

    public static function lien(): PDO
    {
        if (self::$cnx === null) {
            $h = getenv('DB_HOST') ?: '127.0.0.1';
            $p = getenv('DB_PORT') ?: '5432';
            $d = getenv('DB_NAME') ?: 'wakdo_multi';
            $u = getenv('DB_USER') ?: 'wakdo';
            $w = getenv('DB_PASS') ?: 'wakdo';

            self::$cnx = new PDO(
                "pgsql:host=$h;port=$p;dbname=$d",
                $u, $w,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }
        return self::$cnx;
    }
}

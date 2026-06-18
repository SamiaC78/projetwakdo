# Bloc 2 - back-office

PHP objet (sans framework) + PostgreSQL. C'est moi qui ai tout écrit à partir d'un dossier vide.

## Lancement rapide

Si tu as Docker, le plus simple c'est de tout lancer depuis `bloc5-devops/` :
```
cd ../bloc5-devops && docker compose up -d --build
```
Le schéma SQL est joué automatiquement au premier démarrage de Postgres.

Sans Docker :
```
psql -U wakdo -d wakdo -f schema.sql
copy .env.example .env
php -S localhost:8001
```
Puis : http://localhost:8001/pages/login.php

## Comptes

Mdp : `wakdo123` pour les 3.

- admin → CRUD catalogue
- preparation → écran de file de préparation
- accueil → écran pour remettre les commandes

## Les classes

Tout est dans `classes/`. La structure :

```
Entree (abstraite)         <- $tableSql, chargerToutes(), poser(), detruire()
  ├── Catalogue            <- produit du menu
  ├── Recu                 <- commande + lignes
  └── AgentCaisse          <- authentification
BasePostgres               <- singleton PDO, lit DB_HOST etc. dans l'env
```

Le pattern c'est : chaque classe fille fixe son `$tableSql`, et Entree gère le CRUD générique. `Catalogue::parSection()` et `Recu::filePreparation()` sont des helpers métier en plus.

## Les pages

- `pages/login.php` : formulaire de connexion, vérifie l'identifiant + bcrypt
- `pages/tableau-de-bord.php` : tableau de bord admin, CRUD sur le catalogue
- `pages/preparation.php` : liste des reçus à préparer triés par heure, boutons pour faire évoluer le statut (en_attente → en_preparation → prete)
- `pages/accueil.php` : liste des reçus prêts à remettre au client

## L'API

`api/catalogue.php` (GET) renvoie le catalogue en JSON. Filtrable par section : `?section=burger`.

`api/commande.php` (POST) reçoit le détail d'un panier au format JSON et crée un reçu. Format attendu :

```json
{
  "num_borne": 42,
  "mode_retrait": "sur_place",
  "lignes": [
    {"descriptif": "Big Tasty menu", "montant": 9.10, "quantite": 1}
  ]
}
```

Renvoie le numéro du reçu, le total et un temps d'attente estimé (aléatoire entre 3 et 12 min).

## Sécurité

Toutes les requêtes SQL passent par PDO en prepare/execute. Les sorties HTML sont passées dans `htmlspecialchars`. Les mots de passe sont stockés en bcrypt (`password_hash` côté création, `password_verify` à la connexion). Les rôles sont vérifiés en début de chaque page protégée via `$_SESSION['agent_role']`.

À faire encore : ajouter un token CSRF sur les forms POST. Pour l'instant ils sont protégés par la session uniquement.

## Schéma SQL

Voir `schema.sql`. 5 tables : `agent_caisse`, `catalogue`, `formule_menu`, `recu`, `recu_ligne`. Les contraintes CHECK sont posées sur `agent_caisse.role`, `recu.mode_retrait` et `recu.progression`.

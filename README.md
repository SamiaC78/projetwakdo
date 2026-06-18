# Wakdo - projet examen (Samia)

Mon rendu pour la certification RNCP 37805 option DevOps. Le titre se valide avec le tronc commun (blocs 1 et 2) plus le bloc 5.

## Ce qu'il y a dedans

La borne client (bloc 1) qui tourne en HTML/CSS/JS pur, avec les données du menu en JSON et un appel AJAX pour envoyer la commande. Le client choisit sur place ou à emporter, compose un menu (burger + accompagnement + boisson + sauce), et reçoit un ticket avec un numéro.

Le back-office (bloc 2) c'est du PHP objet sur Postgres. J'ai fait une classe mère `Entree` dont héritent `Catalogue`, `Recu` et `AgentCaisse`. Trois rôles : admin (CRUD catalogue), preparation (file des commandes à préparer), accueil (file des commandes à remettre).

Le bloc 5 c'est tout l'environnement Docker (3 conteneurs : proxy nginx, back PHP-FPM, Postgres) + le pipeline GitHub Actions avec déploiement SSH et rollback.

## Pour lancer

Le plus simple c'est Docker, tout démarre d'un coup :

```
cd bloc5-devops
copy .env.example .env
docker compose up -d --build
```

Et après :

- borne : http://localhost:8080/
- back-office : http://localhost:8080/interne/
- API : http://localhost:8080/api/catalogue.php

J'ai mis 8080 et pas 80 parce que sur ma machine WAMP tournait déjà, ça posait conflit.

Si Docker te bloque, chaque bloc tourne aussi en PHP natif :

```
cd bloc1-frontend && php -S localhost:8000
cd bloc2-backend  && php -S localhost:8001
```

(pour le bloc 2 il faut importer `schema.sql` à la main dans une base Postgres `wakdo` avant)

## Comptes de démo (back-office)

Identifiants : `admin`, `preparation`, `accueil`. Le mot de passe est `wakdo123` pour les trois.

## Notes perso

J'ai bossé en parallèle sur les 3 blocs, ce qui fait que parfois je suis revenue corriger des trucs anciens. Le bloc 2 a eu un bug d'héritage sur la classe `Catalogue` que j'ai mis du temps à voir (la propriété s'appelait `$table` au lieu de `$tableSql`). Maintenant c'est OK.

Pour le déploiement public je n'ai pas pris de VPS, je présenterai en local devant le jury et je montrerai le pipeline GitHub qui passe.

— Samia

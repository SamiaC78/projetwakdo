# Bloc 5 - DevOps

L'objectif : tout l'écosystème Wakdo (borne + back-office) qui démarre d'une seule commande, avec un pipeline CI/CD derrière. Tout passe par Docker.

## Architecture

3 services dans un seul `docker-compose.yml`, tous sur un réseau Docker dédié `reseau_aubergine` :

```
                      hôte
                       │
                  :8080 / :8443
                       ▼
         ┌────────────────────────────┐
         │   proxy (nginx 1.27)       │   borne statique + reverse proxy
         └─────────────┬──────────────┘
                       │
                     php-fpm
                       ▼
                  ┌─────────┐
                  │  back   │
                  │ bloc 2  │
                  └────┬────┘
                       │
                       ▼
              ┌────────────────┐
              │ bdd (Postgres) │
              │   volume       │
              └────────────────┘
```

## Lancer en local

```
copy .env.example .env
docker compose up -d --build
```

Au premier `up`, Postgres crée la base et joue `bloc2-backend/schema.sql` (insère comptes + 5 articles de démo).

URLs :

| service              | url                                       |
|----------------------|-------------------------------------------|
| borne                | http://localhost:8080/                    |
| back-office          | http://localhost:8080/interne/            |
| API catalogue        | http://localhost:8080/api/catalogue.php   |
| HTTPS (auto-signé)   | https://localhost:8443/                   |

J'utilise 8080/8443 et pas 80/443 parce que sur ma machine WAMP tournait déjà. En prod on remet 80/443 via le compose prod (voir plus bas).

## Commandes utiles

```
docker compose ps
docker compose logs -f back
docker compose exec bdd psql -U wakdo -d wakdo
docker compose down       # arrêt
docker compose down -v    # arrêt + reset base
```

## Côté sécurité

- 2 conteneurs applicatifs en utilisateur non-root (`aubergine`, `wakdo` UID 1500) ; Postgres tourne en `postgres`
- Pas de secret en clair : tout passe par `.env`, jamais versionné. Un `.env.example` est fourni
- Headers nginx : `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Strict-Transport-Security` côté HTTPS
- Cert auto-signé généré au build du proxy, valable un an. Pour la prod c'est Let's Encrypt via certbot

## CI/CD

Le pipeline `.github/workflows/ci.yml` :

- **lint** : `php -l` sur le bloc 2 à chaque push/PR
- **build** : `docker compose build` des images proxy + back
- **deploy** : sur tag `v*`, SSH sur le VPS, `git fetch`, `docker compose build && up -d`, healthcheck `curl localhost`
- **rollback** : déclenchement manuel, restaure le SHA précédent sauvegardé dans `.previous_sha`

Secrets GitHub à créer dans Settings > Secrets > Actions :

```
DEPLOY_HOST       IP ou domaine du VPS
DEPLOY_USER       utilisateur SSH (ex: deploy)
DEPLOY_PORT       port SSH (22 par défaut)
DEPLOY_SSH_KEY    clé privée OpenSSH (sans passphrase)
```

Côté VPS : `git clone` du dépôt dans `/opt/wakdo`, Docker installé.

## HTTPS prod

Le fichier `docker-compose.prod.yml` est une surcouche qui :
- remet les ports 80/443 standards
- ajoute un conteneur `certbot` qui renouvelle automatiquement les certificats Let's Encrypt toutes les 12 h

Première obtention du cert :

```
export DOMAINE=wakdo.fr CERTBOT_MAIL=samia@wakdo.fr
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build

docker compose run --rm certbot certonly \
  --webroot -w /var/www/certbot -d $DOMAINE \
  --email $CERTBOT_MAIL --agree-tos --no-eff-email

docker compose restart proxy
```

## Init Postgres auto

J'ai bind-mount `../bloc2-backend/schema.sql` dans `/docker-entrypoint-initdb.d/01-schema-back.sql` du conteneur bdd. Les scripts dans ce dossier sont joués par Postgres au premier démarrage uniquement, donc si je veux refaire l'init je dois `docker compose down -v` avant.

## Arborescence

```
bloc5-devops/
├── docker/
│   ├── Dockerfile.proxy        nginx + cert auto-signé
│   ├── Dockerfile.back         php-fpm 8.3 + pdo_pgsql
│   └── nginx.conf              vhost HTTP (8080) + HTTPS (8443)
├── .github/workflows/ci.yml
├── docker-compose.yml          stack locale
├── docker-compose.prod.yml     surcouche prod (certbot + 80/443)
└── .env.example
```

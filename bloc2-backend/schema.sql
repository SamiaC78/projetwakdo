-- Base Wakdo - back-office (Samia) — PostgreSQL

CREATE TABLE IF NOT EXISTS agent_caisse (
    id          SERIAL PRIMARY KEY,
    identifiant VARCHAR(60) NOT NULL UNIQUE,
    cle_secrete VARCHAR(255) NOT NULL,
    role        VARCHAR(20) NOT NULL CHECK (role IN ('admin','preparation','accueil')),
    cree_le     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS catalogue (
    id          SERIAL PRIMARY KEY,
    designation VARCHAR(120) NOT NULL,
    section     VARCHAR(40) NOT NULL,
    montant_ttc NUMERIC(5,2) NOT NULL,
    visuel      VARCHAR(255),
    en_vente    BOOLEAN DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS formule_menu (
    id                  SERIAL PRIMARY KEY,
    intitule            VARCHAR(120) NOT NULL,
    burger_id           INT NOT NULL REFERENCES catalogue(id),
    accompagnement_id   INT NOT NULL REFERENCES catalogue(id),
    boisson_id          INT NOT NULL REFERENCES catalogue(id),
    sauce_id            INT REFERENCES catalogue(id),
    prix                NUMERIC(5,2) NOT NULL
);

CREATE TABLE IF NOT EXISTS recu (
    id              SERIAL PRIMARY KEY,
    num_borne       INT NOT NULL,
    mode_retrait    VARCHAR(20) NOT NULL CHECK (mode_retrait IN ('sur_place','emporter')),
    total           NUMERIC(6,2) NOT NULL,
    progression     VARCHAR(20) NOT NULL DEFAULT 'en_attente'
                    CHECK (progression IN ('en_attente','en_preparation','prete','livree')),
    horodatage      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    livre_le        TIMESTAMP
);

CREATE TABLE IF NOT EXISTS recu_ligne (
    id              SERIAL PRIMARY KEY,
    recu_id         INT NOT NULL REFERENCES recu(id) ON DELETE CASCADE,
    descriptif      VARCHAR(255) NOT NULL,
    montant         NUMERIC(5,2) NOT NULL,
    quantite        INT DEFAULT 1
);

-- comptes de demo (mot de passe en clair : wakdo123)
-- hash genere avec password_hash('wakdo123', PASSWORD_BCRYPT, ['cost' => 10])
INSERT INTO agent_caisse (identifiant, cle_secrete, role) VALUES
    ('admin',       '$2y$10$JWTCmNrh2dSOt5i.zeOTKOveWXhOwwv05.GGUjUYrwbDTsTed8D1i', 'admin'),
    ('preparation', '$2y$10$JWTCmNrh2dSOt5i.zeOTKOveWXhOwwv05.GGUjUYrwbDTsTed8D1i', 'preparation'),
    ('accueil',     '$2y$10$JWTCmNrh2dSOt5i.zeOTKOveWXhOwwv05.GGUjUYrwbDTsTed8D1i', 'accueil');

INSERT INTO catalogue (designation, section, montant_ttc, visuel) VALUES
    ('Le 280',          'burger',          6.80, 'assets/burgers/280.png'),
    ('Big Tasty',       'burger',          8.60, 'assets/burgers/BIG_TASTY_1_VIANDE.png'),
    ('Moyenne Frite',   'accompagnement',  2.75, 'assets/frites/MOYENNE_FRITE.png'),
    ('Coca Cola',       'boisson',         1.90, 'assets/boissons/coca-cola.png'),
    ('Classic Barbecue','sauce',           0.70, 'assets/sauces/classic-barbecue.png');

// Borne Wakdo - script Samia
// (j'ai prefere tout regrouper dans un seul fichier pour pouvoir suivre les etats)

const CONFIG = {
    cheminCategories: 'data/categories.json',
    cheminProduits:   'data/produits.json',
    apiCommande:      '/api/commande.php'
};

// const PRIX_GRANDE_TAILLE = 0.5; // <- a extraire un jour

// etat global - centralise pour faciliter la lecture
const memoire = {
    categories: [],
    produits: {},
    panier: [],
    modeService: '',
    categorieEnCours: 'menus',
    enComposition: {
        menu: null,
        accompagnement: null,
        boisson: null,
        sauce: null
    }
};

document.addEventListener('DOMContentLoaded', () => {
    initialisation();
    document.getElementById('boutonPanier').addEventListener('click', ouvrirPanier);

    // bascule police dyslexique (accessibilite RGAA)
    const btnDys = document.getElementById('boutonDys');
    if (btnDys) {
        btnDys.addEventListener('click', () => {
            const actif = document.body.classList.toggle('mode-dys');
            btnDys.setAttribute('aria-pressed', actif ? 'true' : 'false');
        });
    }

    // fermeture des modales par la touche Echap (navigation clavier)
    document.addEventListener('keydown', (ev) => {
        if (ev.key !== 'Escape') return;
        ['modalPanierFond', 'modalMenuFond', 'modalSaisieFond'].forEach(id => {
            const el = document.getElementById(id);
            if (el && el.style.display !== 'none') el.style.display = 'none';
        });
    });
});

async function initialisation() {
    try {
        const reponseCats = await fetch(CONFIG.cheminCategories);
        memoire.categories = await reponseCats.json();
        // console.log('cats chargees', memoire.categories);
        dessinerRondelles();

        const reponseProds = await fetch(CONFIG.cheminProduits);
        memoire.produits = await reponseProds.json();
        dessinerCartes('menus');
    } catch (e) {
        console.warn('initialisation impossible', e);
    }
}

// === rondelles (categories en sidebar) ===

function dessinerRondelles() {
    const liste = document.getElementById('listeRondelles');
    liste.innerHTML = '';

    memoire.categories.forEach((cat) => {
        const li = document.createElement('li');
        li.className = (cat.title === 'menus') ? 'rondelle rondelle-on' : 'rondelle';
        li.setAttribute('tabindex', '0');
        li.setAttribute('role', 'button');
        li.setAttribute('aria-label', 'Voir la catégorie ' + majuscule(cat.title));
        li.innerHTML = `
            <span class="rondelle-photo">
                <img src="data/images${cat.image}" alt="Catégorie ${majuscule(cat.title)}" onerror="this.style.display='none'">
            </span>
            <span class="rondelle-nom">${majuscule(cat.title)}</span>
        `;
        li.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); activerCategorie(cat.title, li); }
        });
        li.addEventListener('click', () => activerCategorie(cat.title, li));
        liste.appendChild(li);
    });
}

function activerCategorie(nomCat, liClique) {
    memoire.categorieEnCours = nomCat;
    document.querySelectorAll('.rondelle').forEach(r => r.classList.remove('rondelle-on'));
    liClique.classList.add('rondelle-on');
    dessinerCartes(nomCat);
}

// === cartes produits ===

function dessinerCartes(categorie) {
    const grille = document.getElementById('grilleCartes');
    document.getElementById('titreZone').textContent = 'Nos ' + categorie;

    grille.innerHTML = '';
    const liste = memoire.produits[categorie];

    if (!liste || liste.length === 0) {
        grille.innerHTML = '<p class="rien-trouve">Rien dans cette catégorie.</p>';
        document.getElementById('miniZone').textContent = '';
        return;
    }

    document.getElementById('miniZone').textContent = liste.length + ' choix';

    liste.forEach(p => grille.appendChild(creerCarte(p, categorie)));
}

function creerCarte(produit, categorie) {
    const article = document.createElement('article');
    article.className = 'carte';
    const estMenu = (categorie === 'menus');
    const libelle = estMenu ? 'Composer' : 'Ajouter';

    article.innerHTML = `
        <div class="carte-visuel">
            <img src="data/images${produit.image}" alt="${produit.nom}" onerror="this.src='data/images/placeholder.png'">
        </div>
        <div class="carte-pied">
            <p class="carte-nom">${produit.nom}</p>
            <div class="carte-bas">
                <span class="carte-prix">${produit.prix.toFixed(2)} €</span>
                <button class="carte-cta">${libelle}</button>
            </div>
        </div>
    `;

    article.querySelector('button').addEventListener('click', () => {
        if (estMenu) ouvrirMenu(produit.id);
        else ajoutPanier(produit.id, categorie);
    });

    return article;
}

// === panier ===

function ajoutPanier(id, categorie) {
    const p = chercher(id, categorie);
    if (!p) return;

    const deja = memoire.panier.find(l => l.id === id && l.categorie === categorie && !l.detail);
    if (deja) {
        deja.quantite++;
    } else {
        memoire.panier.push({
            id: id,
            nom: p.nom,
            prix: p.prix,
            categorie: categorie,
            quantite: 1,
            detail: ''
        });
    }
    misAJourPanier();
    eclair(p.nom + ' ajouté');
}

function misAJourPanier() {
    const nb = memoire.panier.reduce((s, l) => s + l.quantite, 0);
    document.getElementById('pastille').textContent = nb;

    // si la modale est ouverte on rafraichit
    if (document.getElementById('modalPanierFond').style.display === 'flex') {
        rendrePanier();
    }
}

function rendrePanier() {
    const corps = document.getElementById('modalArticles');
    const pied = document.getElementById('modalPanierPied');
    corps.innerHTML = '';

    if (memoire.panier.length === 0) {
        corps.innerHTML = '<p class="msg-rien">Votre panier est vide.</p>';
        pied.style.display = 'none';
        return;
    }

    memoire.panier.forEach((l, i) => {
        const ligne = document.createElement('div');
        ligne.className = 'modal-article';
        const qte = l.quantite > 1 ? ` ×${l.quantite}` : '';
        const det = l.detail ? `<small class="modal-article-detail">${l.detail}</small>` : '';
        ligne.innerHTML = `
            <div class="modal-article-info">
                <p>${l.nom}${qte}</p>
                ${det}
            </div>
            <span class="modal-article-prix">${(l.prix * l.quantite).toFixed(2)} €</span>
            <button class="modal-article-x" data-i="${i}">×</button>
        `;
        ligne.querySelector('.modal-article-x').addEventListener('click', () => retirerLigne(i));
        corps.appendChild(ligne);
    });

    let total = 0;
    memoire.panier.forEach(l => total += l.prix * l.quantite);
    document.getElementById('affTotal').textContent = formaterMontant(total);
    pied.style.display = 'block';
}

function retirerLigne(idx) {
    memoire.panier.splice(idx, 1);
    misAJourPanier();
    rendrePanier();
}

function ouvrirPanier() {
    document.getElementById('modalPanierFond').style.display = 'flex';
    rendrePanier();
}

function fermerPanier() {
    document.getElementById('modalPanierFond').style.display = 'none';
}

// === modal composition d un menu ===

function ouvrirMenu(idMenu) {
    const m = chercher(idMenu, 'menus');
    if (!m) return;

    memoire.enComposition = {
        menu: m,
        accompagnement: null,
        boisson: null,
        sauce: null
    };

    document.getElementById('titreMenu').textContent = m.nom;

    // accompagnement = frites + salades
    const accomps = [...(memoire.produits.frites || []), ...(memoire.produits.salades || [])];
    rendrePuces('puceAcc', accomps, 'accompagnement', true);
    rendrePuces('puceBoi', memoire.produits.boissons || [], 'boisson', true);
    rendrePuces('puceSau', memoire.produits.sauces   || [], 'sauce',   false);

    document.getElementById('modalMenuFond').style.display = 'flex';
}

function rendrePuces(idCible, liste, typeChoix, avecTailles) {
    const zone = document.getElementById(idCible);
    zone.innerHTML = '';

    liste.forEach(produit => {
        if (avecTailles) {
            zone.appendChild(fairePuce(produit, typeChoix, 'petite', 0));
            zone.appendChild(fairePuce(produit, typeChoix, 'grande', 0.5));
        } else {
            zone.appendChild(fairePuce(produit, typeChoix, '', 0));
        }
    });
}

function fairePuce(produit, type, taille, supp) {
    const bouton = document.createElement('button');
    bouton.className = 'puce';
    bouton.dataset.type = type;

    const nomFinal = taille === 'grande' ? 'Grande ' + produit.nom : produit.nom;
    const prixFinal = (produit.prix + supp).toFixed(2);
    bouton.innerHTML = `<span class="puce-mot">${nomFinal}</span><span class="puce-prix">${prixFinal} €</span>`;

    bouton.addEventListener('click', () => {
        document.querySelectorAll(`.puce[data-type="${type}"]`).forEach(p => p.classList.remove('puce-on'));
        bouton.classList.add('puce-on');
        memoire.enComposition[type] = { produit: produit, taille: taille, supp: supp };
    });

    return bouton;
}

function fermerMenu() {
    document.getElementById('modalMenuFond').style.display = 'none';
    memoire.enComposition.menu = null;
}

function finirMenu() {
    const c = memoire.enComposition;
    if (!c.accompagnement || !c.boisson || !c.sauce) {
        alert('Il manque encore un choix (accompagnement, boisson ou sauce).');
        return;
    }

    const total = c.menu.prix
        + c.accompagnement.produit.prix + c.accompagnement.supp
        + c.boisson.produit.prix + c.boisson.supp
        + c.sauce.produit.prix;

    const nomA = c.accompagnement.taille === 'grande' ? 'Grande ' + c.accompagnement.produit.nom : c.accompagnement.produit.nom;
    const nomB = c.boisson.taille === 'grande' ? 'Grande ' + c.boisson.produit.nom : c.boisson.produit.nom;

    memoire.panier.push({
        id: c.menu.id,
        nom: c.menu.nom,
        prix: total,
        categorie: 'menus',
        quantite: 1,
        detail: `${nomA} · ${nomB} · ${c.sauce.produit.nom}`
    });

    fermerMenu();
    misAJourPanier();
    ouvrirPanier();
}

// === validation + envoi ===

function lancerValidation() {
    if (memoire.panier.length === 0) return;
    fermerPanier();

    const bilan = document.getElementById('saisieBilan');
    bilan.innerHTML = '';
    let total = 0;
    memoire.panier.forEach(l => {
        bilan.innerHTML += `<p class="bilan-li"><strong>${l.nom}</strong> ×${l.quantite} <span>${(l.prix*l.quantite).toFixed(2)} €</span></p>`;
        total += l.prix * l.quantite;
    });
    bilan.innerHTML += `<p class="bilan-tot">Total : ${formaterMontant(total)}</p>`;

    document.getElementById('modalSaisieFond').style.display = 'flex';
}

function retourPanier() {
    document.getElementById('modalSaisieFond').style.display = 'none';
    ouvrirPanier();
}

function envoiCommande() {
    const c = document.getElementById('saisieNum');
    const num = parseInt(c.value, 10);
    if (!num || num < 1 || num > 999) {
        document.getElementById('saisieErr').style.display = 'block';
        return;
    }
    document.getElementById('saisieErr').style.display = 'none';

    let total = 0;
    memoire.panier.forEach(l => total += l.prix * l.quantite);

    const corps = {
        numero_client: num,
        type: memoire.modeService,
        total: total,
        articles: memoire.panier.map(l => ({
            produit_id: l.id,
            nom: l.nom,
            quantite: l.quantite,
            prix_unitaire: l.prix
        }))
    };

    fetch(CONFIG.apiCommande, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(corps)
    }).finally(() => rendreTicket(num, total));
}

function rendreTicket(num, total) {
    document.getElementById('modalSaisieFond').style.display = 'none';
    document.getElementById('ticketGrand').textContent = num;
    document.getElementById('ticketGenre').textContent = memoire.modeService === 'sur_place' ? '🍽 Sur place' : '🥡 À emporter';

    const ul = document.getElementById('ticketListe');
    ul.innerHTML = '';
    memoire.panier.forEach(l => {
        const li = document.createElement('li');
        li.textContent = `${l.nom} × ${l.quantite}`;
        ul.appendChild(li);
    });

    document.getElementById('ticketBilan').textContent = 'Total : ' + formaterMontant(total);
    document.getElementById('ticketTemps').textContent = Math.floor(Math.random() * 15) + 5;
    document.getElementById('modalTicketFond').style.display = 'flex';
}

function repartir() {
    memoire.panier = [];
    memoire.modeService = '';
    misAJourPanier();
    document.getElementById('modalTicketFond').style.display = 'none';
    document.getElementById('saisieNum').value = '';
    document.getElementById('prelude').style.display = 'flex';
    document.getElementById('surface').style.display = 'none';
}

function initialiser(mode) {
    memoire.modeService = mode;
    document.getElementById('prelude').style.display = 'none';
    document.getElementById('surface').style.display = 'grid';
}

// === helpers ===

function chercher(id, categorie) {
    const liste = memoire.produits[categorie] || [];
    return liste.find(p => p.id === id) || null;
}

function majuscule(t) {
    return t ? t.charAt(0).toUpperCase() + t.slice(1) : '';
}

function formaterMontant(m) {
    return m.toFixed(2).replace('.', ',') + ' €';
}

function eclair(message) {
    const e = document.createElement('div');
    e.className = 'eclair-toast';
    e.textContent = '* ' + message;
    document.body.appendChild(e);
    setTimeout(() => e.remove(), 1500);
}

// fonctions rendues accessibles au HTML (attributs onclick)
window.initialiser = initialiser;
window.fermerPanier = fermerPanier;
window.lancerValidation = lancerValidation;
window.retourPanier = retourPanier;
window.envoiCommande = envoiCommande;
window.fermerMenu = fermerMenu;
window.finirMenu = finirMenu;
window.repartir = repartir;

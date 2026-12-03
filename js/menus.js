// Jeu de données initial (sera ensuite alimenté par l'API / base de données SQL)
const menusData = [
  {
    id: 1,
    titre: "Menu Féerie de Noël",
    description: "Un repas festif traditionnel élaboré avec des produits du Sud-Ouest pour vos réveillons.",
    theme: "Noël",
    regime: "Classique",
    personnesMin: 6,
    prixParPersonne: 45,
    stock: 12,
    conditions: "Commande obligatoire au moins 7 jours avant la date de prestation. Conservation au frais entre 0°C et 4°C.",
    plats: {
      entree: "Foie gras de canard mi-cuit maison et chutney de figues",
      plat: "Chapon fermier rôti aux marrons et gratin dauphinois",
      dessert: "Bûche glacée chocolat noir et éclats de noisettes"
    },
    allergenes: ["Gluten", "Lait", "Fruits à coque", "Sulfites"]
  },
  {
    id: 2,
    titre: "Menu Printemps de Pâques",
    description: "Célébrez Pâques en famille autour d'un menu printanier raffiné et généreux.",
    theme: "Pâques",
    regime: "Classique",
    personnesMin: 4,
    prixParPersonne: 38,
    stock: 8,
    conditions: "Commande au moins 5 jours à l'avance. Plats livrés prêts à réchauffer.",
    plats: {
      entree: "Asperges blanches du Blayais et sauce mousseline",
      plat: "Gigot d'agneau de Pauillac confit au romarin et pommes grenailles",
      dessert: "Nid de Pâques praliné et chocolat au lait"
    },
    allergenes: ["Œufs", "Lait", "Gluten", "Fruits à coque"]
  },
  {
    id: 3,
    titre: "Menu Jardin Bordelais (Végétarien)",
    description: "Une déclinaison gourmande et colorée mettant à l'honneur les légumes de saison de Gironde.",
    theme: "Classique",
    regime: "Végétarien",
    personnesMin: 4,
    prixParPersonne: 29,
    stock: 15,
    conditions: "Commande au moins 48h à l'avance. À conserver au réfrigérateur avant réchauffage.",
    plats: {
      entree: "Velouté de butternut rôti, éclats de châtaignes et crème fraîche",
      plat: "Risotto crémeux aux cèpes de Bordeaux et copeaux de parmesan",
      dessert: "Tarte fine aux pommes caramélisées et vanille Bourbon"
    },
    allergenes: ["Lait", "Gluten", "Fruits à coque"]
  },
  {
    id: 4,
    titre: "Menu Réception 100% Végétal",
    description: "Un menu 100% vegan créatif et savoureux pour vos événements privés ou professionnels.",
    theme: "Événement",
    regime: "Vegan",
    personnesMin: 8,
    prixParPersonne: 32,
    stock: 10,
    conditions: "Commande au moins 72h à l'avance. Emballages biodégradables inclus.",
    plats: {
      entree: "Tartare d'avocat, mangue fraîche et graines de sésame grillées",
      plat: "Wellington de lentilles corail, champignons et jus corsé aux herbes",
      dessert: "Mousse au chocolat noir 70% et framboises fraîches"
    },
    allergenes: ["Sésame", "Gluten"]
  }
];

const conteneurMenus = document.getElementById("liste-menus");
const messageAucunResultat = document.getElementById("aucun-resultat");
const compteurMenus = document.getElementById("compteur-menus");

const filtreTheme = document.getElementById("filtre-theme");
const filtreRegime = document.getElementById("filtre-regime");
const filtrePrixMin = document.getElementById("filtre-prix-min");
const filtrePrixMax = document.getElementById("filtre-prix-max");
const filtrePersonnes = document.getElementById("filtre-personnes");
const btnReset = document.getElementById("btn-reset");

function afficherMenus(liste) {
  conteneurMenus.innerHTML = "";
  compteurMenus.textContent = `${liste.length} menu(s) affiché(s)`;

  if (liste.length === 0) {
    messageAucunResultat.classList.remove("d-none");
    return;
  }
  messageAucunResultat.classList.add("d-none");

  liste.forEach((menu) => {
    const col = document.createElement("div");
    col.className = "col-md-6 col-lg-4";

    col.innerHTML = `
      <article class="card h-100 border-0 shadow-sm">
        <div class="card-body d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="badge bg-bordeaux">${menu.theme}</span>
            <span class="badge bg-secondary">${menu.regime}</span>
          </div>
          <h2 class="h5 fw-bold text-bordeaux mt-2">${menu.titre}</h2>
          <p class="card-text text-muted small flex-grow-1">${menu.description}</p>
          <ul class="list-unstyled small border-top pt-3 mb-3">
            <li><strong>Prix :</strong> ${menu.prixParPersonne} € / personne</li>
            <li><strong>Minimum :</strong> ${menu.personnesMin} personnes (soit ${menu.prixParPersonne * menu.personnesMin} € min.)</li>
            <li><strong>Disponibilité :</strong> ${menu.stock} menu(s) en stock</li>
          </ul>
          <button type="button" class="btn btn-bordeaux w-100 fw-semibold" onclick="ouvrirDetailMenu(${menu.id})">
            Voir le détail
          </button>
        </div>
      </article>
    `;
    conteneurMenus.appendChild(col);
  });
}

function filtrerMenus() {
  const themeChoisi = filtreTheme.value;
  const regimeChoisi = filtreRegime.value;
  const prixMin = parseFloat(filtrePrixMin.value);
  const prixMax = parseFloat(filtrePrixMax.value);
  const persMax = parseInt(filtrePersonnes.value, 10);

  const resultats = menusData.filter((menu) => {
    if (themeChoisi && menu.theme !== themeChoisi) return false;
    if (regimeChoisi && menu.regime !== regimeChoisi) return false;
    if (!isNaN(prixMin) && menu.prixParPersonne < prixMin) return false;
    if (!isNaN(prixMax) && menu.prixParPersonne > prixMax) return false;
    if (!isNaN(persMax) && menu.personnesMin > persMax) return false;
    return true;
  });

  afficherMenus(resultats);
}

function ouvrirDetailMenu(idMenu) {
  const menu = menusData.find((m) => m.id === idMenu);
  if (!menu) return;

  document.getElementById("modalTitreMenu").textContent = `${menu.titre} (${menu.prixParPersonne} € / pers.)`;

  const badgesAllergenes = menu.allergenes.length > 0
    ? menu.allergenes.map((a) => `<span class="badge bg-danger me-1">${a}</span>`).join("")
    : `<span class="text-muted">Aucun allergène majeur déclaré</span>`;

  document.getElementById("modalContenuMenu").innerHTML = `
    <p class="mb-3">${menu.description}</p>
    <div class="alert alert-warning border-warning" role="alert">
      <strong>⚠️ Conditions importantes :</strong> ${menu.conditions}
    </div>
    <h3 class="h6 fw-bold text-bordeaux mt-3">Composition du menu :</h3>
    <ul class="list-group mb-3">
      <li class="list-group-item"><strong>Entrée :</strong> ${menu.plats.entree}</li>
      <li class="list-group-item"><strong>Plat :</strong> ${menu.plats.plat}</li>
      <li class="list-group-item"><strong>Dessert :</strong> ${menu.plats.dessert}</li>
    </ul>
    <p class="mb-2"><strong>Allergènes présents :</strong> ${badgesAllergenes}</p>
    <p class="small text-muted mb-0">
      <strong>Minimum de commande :</strong> ${menu.personnesMin} personnes. 
      Une réduction automatique de <strong>10 %</strong> s'applique à partir de <strong>${menu.personnesMin + 5} personnes</strong>.
    </p>
  `;

  document.getElementById("btn-commander-modal").href = `commande.html?menu=${menu.id}`;

  const modal = new bootstrap.Modal(document.getElementById("modalDetailMenu"));
  modal.show();
}

[filtreTheme, filtreRegime, filtrePrixMin, filtrePrixMax, filtrePersonnes].forEach((champ) => {
  champ.addEventListener("input", filtrerMenus);
});

btnReset.addEventListener("click", () => {
  document.getElementById("form-filtres").reset();
  afficherMenus(menusData);
});

afficherMenus(menusData);


// =========================================================================
// 1. SÉLECTION DES ÉLÉMENTS DU DOM
// =========================================================================
const conteneurMenus = document.getElementById("liste-menus");
const messageAucunResultat = document.getElementById("aucun-resultat");
const compteurMenus = document.getElementById("compteur-menus");

const filtreTheme = document.getElementById("filtre-theme");
const filtreRegime = document.getElementById("filtre-regime");
const filtrePrixMin = document.getElementById("filtre-prix-min");
const filtrePrixMax = document.getElementById("filtre-prix-max");
const filtrePersonnes = document.getElementById("filtre-personnes");
const btnReset = document.getElementById("btn-reset");

// =========================================================================
// 2. SÉCURITÉ XSS : ÉCHAPPEMENT DES CHAÎNES HTML
// =========================================================================
function escapeHtml(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

// =========================================================================
// 3. AFFICHAGE DYNAMIQUE DES CARTES DE MENUS AVEC PHOTO DE PLAT
// =========================================================================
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
    const totalMin = (menu.prixParPersonne * menu.personnesMin).toFixed(2);

    col.innerHTML = `
      <article class="card h-100 border-0 shadow-sm overflow-hidden">
        <img src="${escapeHtml(menu.image)}" 
             alt="Présentation du ${escapeHtml(menu.titre)}" 
             class="card-img-top" 
             style="height: 210px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="badge bg-bordeaux">${escapeHtml(menu.theme)}</span>
            <span class="badge bg-secondary">${escapeHtml(menu.regime)}</span>
          </div>
          <h2 class="h5 fw-bold text-bordeaux mt-2">${escapeHtml(menu.titre)}</h2>
          <p class="card-text text-muted small flex-grow-1">${escapeHtml(menu.description)}</p>
          <ul class="list-unstyled small border-top pt-3 mb-3">
            <li><strong>Prix :</strong> ${menu.prixParPersonne.toFixed(2)} € / personne</li>
            <li><strong>Minimum :</strong> ${menu.personnesMin} personnes (soit ${totalMin} € min.)</li>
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

// =========================================================================
// 4. FILTRAGE MULTI-CRITÈRES SANS RECHARGEMENT DE PAGE
// =========================================================================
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

// =========================================================================
// 5. MODALE DE DÉTAIL DU MENU AVEC PHOTO, CONDITIONS, PLATS & ALLERGÈNES
// =========================================================================
function ouvrirDetailMenu(idMenu) {
  const menu = menusData.find((m) => m.id === idMenu);
  if (!menu) return;

  document.getElementById("modalTitreMenu").textContent = `${menu.titre} (${menu.prixParPersonne.toFixed(2)} € / pers.)`;

  const badgesAllergenes = menu.allergenes.length > 0
    ? menu.allergenes.map((a) => `<span class="badge bg-danger me-1">${escapeHtml(a)}</span>`).join("")
    : `<span class="text-muted">Aucun allergène majeur déclaré</span>`;

  document.getElementById("modalContenuMenu").innerHTML = `
    <img src="${escapeHtml(menu.image)}" 
         alt="Photo du ${escapeHtml(menu.titre)}" 
         class="img-fluid rounded-3 mb-3 w-100" 
         style="max-height: 240px; object-fit: cover;">
    <p class="mb-3">${escapeHtml(menu.description)}</p>
    <div class="alert alert-warning border-warning" role="alert">
      <strong>⚠️ Conditions importantes :</strong> ${escapeHtml(menu.conditions)}
    </div>
    <h3 class="h6 fw-bold text-bordeaux mt-3">Composition du menu :</h3>
    <ul class="list-group mb-3">
      <li class="list-group-item"><strong>Entrée :</strong> ${escapeHtml(menu.plats.entree)}</li>
      <li class="list-group-item"><strong>Plat :</strong> ${escapeHtml(menu.plats.plat)}</li>
      <li class="list-group-item"><strong>Dessert :</strong> ${escapeHtml(menu.plats.dessert)}</li>
    </ul>
    <p class="mb-2"><strong>Allergènes présents :</strong> ${badgesAllergenes}</p>
    <p class="small text-muted mb-0">
      <strong>Minimum de commande :</strong> ${menu.personnesMin} personnes. 
      Une réduction automatique de <strong>10 %</strong> s'applique à partir de <strong>${menu.personnesMin + 5} personnes</strong>.
    </p>
  `;

  document.getElementById("btn-commander-modal").href = `commande.php?menu=${menu.id}`;

  const modal = new bootstrap.Modal(document.getElementById("modalDetailMenu"));
  modal.show();
}

// =========================================================================
// 6. ÉCOUTEURS D'ÉVÉNEMENTS & INITIALISATION
// =========================================================================
[filtreTheme, filtreRegime, filtrePrixMin, filtrePrixMax, filtrePersonnes].forEach((champ) => {
  champ.addEventListener("input", filtrerMenus);
});

btnReset.addEventListener("click", () => {
  document.getElementById("form-filtres").reset();
  afficherMenus(menusData);
});

afficherMenus(menusData);
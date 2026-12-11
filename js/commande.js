// =========================================================================
// 1. SÉLECTION DES ÉLÉMENTS DU FORMULAIRE
// =========================================================================
let catalogueMenus = [];

const selectMenu = document.getElementById("select-menu");
const inputPersonnes = document.getElementById("nb-personnes");
const inputVille = document.getElementById("ville-livraison");
const inputDistance = document.getElementById("distance-km");

// =========================================================================
// 2. MISE À JOUR DES CONTRAINTES LORS DU CHANGEMENT DE MENU
// =========================================================================
function mettreAJourContraintesMenu() {
  const menuActuel = catalogueMenus.find((m) => m.id === parseInt(selectMenu.value, 10));
  if (!menuActuel) return;

  inputPersonnes.min = menuActuel.personnesMin;
  inputPersonnes.value = menuActuel.personnesMin;

  document.getElementById("info-conditions-menu").textContent = `ℹ️ ${menuActuel.conditions}`;
  document.getElementById("aide-personnes").textContent =
    `Minimum requis : ${menuActuel.personnesMin} personnes. Remise de 10 % appliquée dès ${menuActuel.personnesMin + 5} personnes !`;

  calculerTarifTotal();
}

// =========================================================================
// 3. CALCUL EN TEMPS RÉEL DU TARIF, DE LA REMISE 10 % ET DE LA LIVRAISON
// =========================================================================
function calculerTarifTotal() {
  const menuActuel = catalogueMenus.find((m) => m.id === parseInt(selectMenu.value, 10));
  if (!menuActuel) return;

  const qte = parseInt(inputPersonnes.value, 10) || 0;
  const sousTotal = qte * menuActuel.prixParPersonne;

  // Remise de 10 % dès +5 convives au-dessus du minimum
  let montantRemise = 0;
  const ligneRemise = document.getElementById("ligne-remise");
  if (qte >= menuActuel.personnesMin + 5) {
    montantRemise = sousTotal * 0.10;
    ligneRemise.classList.remove("d-none");
  } else {
    ligneRemise.classList.add("d-none");
  }

  // Livraison gratuite sur Bordeaux, sinon 5 € + 0,59 €/km
  const villeNettoyee = inputVille.value.trim().toLowerCase();
  let fraisLivraison = 0;

  if (villeNettoyee !== "bordeaux" && villeNettoyee !== "") {
    inputDistance.disabled = false;
    const km = Math.max(0, parseFloat(inputDistance.value) || 0);
    fraisLivraison = 5 + (km * 0.59);
  } else {
    inputDistance.value = 0;
    inputDistance.disabled = true;
    fraisLivraison = 0;
  }

  const totalFinal = (sousTotal - montantRemise) + fraisLivraison;

  document.getElementById("recap-qte").textContent = qte;
  document.getElementById("recap-pu").textContent = menuActuel.prixParPersonne.toFixed(2);
  document.getElementById("recap-sous-total").textContent = `${sousTotal.toFixed(2)} €`;
  document.getElementById("recap-remise").textContent = `- ${montantRemise.toFixed(2)} €`;
  document.getElementById("recap-livraison").textContent = fraisLivraison === 0 ? "Gratuite (0,00 €)" : `${fraisLivraison.toFixed(2)} €`;
  document.getElementById("recap-total").textContent = `${totalFinal.toFixed(2)} €`;
}

// =========================================================================
// 4. CHARGEMENT INITIAL DU CATALOGUE EN AJAX (FETCH VERS API JSON)
// =========================================================================
async function initialiserCommandeAjax() {
  try {
    const reponse = await fetch("api/menus.php?en_stock=1");
    if (!reponse.ok) throw new Error("Erreur réseau");
    catalogueMenus = await reponse.json();
    mettreAJourContraintesMenu();
  } catch (err) {
    console.error("Erreur lors du chargement des menus :", err);
  }
}

// =========================================================================
// 5. ÉCOUTEURS D'ÉVÉNEMENTS & LANCEMENT
// =========================================================================
selectMenu.addEventListener("change", mettreAJourContraintesMenu);
inputPersonnes.addEventListener("input", calculerTarifTotal);
inputVille.addEventListener("input", calculerTarifTotal);
inputDistance.addEventListener("input", calculerTarifTotal);

initialiserCommandeAjax();
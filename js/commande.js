// 1. Sélection des éléments du formulaire
const selectMenu = document.getElementById("select-menu");
const inputPersonnes = document.getElementById("nb-personnes");
const inputVille = document.getElementById("ville-livraison");
const inputDistance = document.getElementById("distance-km");

// 2. Mettre à jour le minimum de personnes quand on change de menu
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

// 3. Calculer en temps réel le tarif, la remise de 10 % et la livraison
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
  document.getElementById("recap-pu").textContent = menuActuel.prixParPersonne;
  document.getElementById("recap-sous-total").textContent = `${sousTotal.toFixed(2)} €`;
  document.getElementById("recap-remise").textContent = `- ${montantRemise.toFixed(2)} €`;
  document.getElementById("recap-livraison").textContent = fraisLivraison === 0 ? "Gratuite (0,00 €)" : `${fraisLivraison.toFixed(2)} €`;
  document.getElementById("recap-total").textContent = `${totalFinal.toFixed(2)} €`;
}

// 4. Écouteurs d'événements et lancement initial
selectMenu.addEventListener("change", mettreAJourContraintesMenu);
inputPersonnes.addEventListener("input", calculerTarifTotal);
inputVille.addEventListener("input", calculerTarifTotal);
inputDistance.addEventListener("input", calculerTarifTotal);

mettreAJourContraintesMenu();
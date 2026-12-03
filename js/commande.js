// Liste des menus (identique à menus.js avant connexion à la BDD SQL)
const catalogueMenus = [
  { id: 1, titre: "Menu Féerie de Noël", personnesMin: 6, prixParPersonne: 45, conditions: "Commande 7 jours avant minimum." },
  { id: 2, titre: "Menu Printemps de Pâques", personnesMin: 4, prixParPersonne: 38, conditions: "Commande 5 jours avant minimum." },
  { id: 3, titre: "Menu Jardin Bordelais (Végétarien)", personnesMin: 4, prixParPersonne: 29, conditions: "Commande 48h avant minimum." },
  { id: 4, titre: "Menu Réception 100% Végétal", personnesMin: 8, prixParPersonne: 32, conditions: "Commande 72h avant minimum." }
];

const selectMenu = document.getElementById("select-menu");
const inputPersonnes = document.getElementById("nb-personnes");
const inputVille = document.getElementById("ville-livraison");
const inputDistance = document.getElementById("distance-km");

// 1. Remplir la liste déroulante des menus et présélectionner celui passé dans l'URL (?menu=2)
function initialiserMenus() {
  catalogueMenus.forEach((m) => {
    const option = document.createElement("option");
    option.value = m.id;
    option.textContent = `${m.titre} — ${m.prixParPersonne} €/pers. (Min. ${m.personnesMin} pers.)`;
    selectMenu.appendChild(option);
  });

  const params = new URLSearchParams(window.location.search);
  const menuIdUrl = parseInt(params.get("menu"), 10);
  if (menuIdUrl && catalogueMenus.some((m) => m.id === menuIdUrl)) {
    selectMenu.value = menuIdUrl;
  }

  mettreAJourContraintesMenu();
}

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

// 3. Calculer en temps réel le prix, la remise de 10 % et la livraison hors Bordeaux
function calculerTarifTotal() {
  const menuActuel = catalogueMenus.find((m) => m.id === parseInt(selectMenu.value, 10));
  if (!menuActuel) return;

  const qte = parseInt(inputPersonnes.value, 10) || 0;
  const sousTotal = qte * menuActuel.prixParPersonne;

  // Règle ECF : -10 % si quantité >= minimum + 5 personnes
  let montantRemise = 0;
  const ligneRemise = document.getElementById("ligne-remise");
  if (qte >= menuActuel.personnesMin + 5) {
    montantRemise = sousTotal * 0.10;
    ligneRemise.classList.remove("d-none");
  } else {
    ligneRemise.classList.add("d-none");
  }

  // Règle ECF : Gratuit si Bordeaux, sinon 5 € + 0,59 €/km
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

  // Mise à jour de l'affichage
  document.getElementById("recap-qte").textContent = qte;
  document.getElementById("recap-pu").textContent = menuActuel.prixParPersonne;
  document.getElementById("recap-sous-total").textContent = `${sousTotal.toFixed(2)} €`;
  document.getElementById("recap-remise").textContent = `- ${montantRemise.toFixed(2)} €`;
  document.getElementById("recap-livraison").textContent = fraisLivraison === 0 ? "Gratuite (0,00 €)" : `${fraisLivraison.toFixed(2)} €`;
  document.getElementById("recap-total").textContent = `${totalFinal.toFixed(2)} €`;
}

// Écouteurs d'événements
selectMenu.addEventListener("change", mettreAJourContraintesMenu);
inputPersonnes.addEventListener("input", calculerTarifTotal);
inputVille.addEventListener("input", calculerTarifTotal);
inputDistance.addEventListener("input", calculerTarifTotal);

// Validation à la soumission
document.getElementById("form-commande").addEventListener("submit", (e) => {
  e.preventDefault();
  const alerte = document.getElementById("alerte-commande");
  const menuActuel = catalogueMenus.find((m) => m.id === parseInt(selectMenu.value, 10));
  const qte = parseInt(inputPersonnes.value, 10) || 0;

  if (!e.target.checkValidity() || qte < menuActuel.personnesMin) {
    alerte.className = "alert alert-danger";
    alerte.textContent = `Veuillez vérifier vos informations (minimum ${menuActuel.personnesMin} personnes requises pour ce menu).`;
    alerte.classList.remove("d-none");
    return;
  }

  alerte.className = "alert alert-success";
  alerte.textContent = "Votre commande a bien été enregistrée ! Un récapitulatif vient de vous être envoyé par e-mail.";
  alerte.classList.remove("d-none");
});

// Lancement au chargement
initialiserMenus();
// Données simulées (seront ensuite reliées aux bases SQL et MongoDB)
let commandesData = [
  { id: 101, client: "Camille Dupont", menu: "Menu Féerie de Noël", personnes: 8, total: 360.00, statut: "En attente", avisDepose: false },
  { id: 102, client: "Camille Dupont", menu: "Menu Printemps de Pâques", personnes: 6, total: 228.00, statut: "Terminée", avisDepose: false },
  { id: 103, client: "Thomas Laurent", menu: "Menu Jardin Bordelais", personnes: 10, total: 261.00, statut: "Acceptée", avisDepose: false },
  { id: 104, client: "Sophie Martin", menu: "Menu Réception 100% Végétal", personnes: 12, total: 384.00, statut: "En livraison", avisDepose: false }
];

let avisEnAttente = [
  { id: 1, client: "Camille D.", note: 5, commentaire: "Service impeccable et plats délicieux !", statut: "en_attente" },
  { id: 2, client: "Marc B.", note: 4, commentaire: "Très bon menu végétarien, livraison ponctuelle.", statut: "en_attente" }
];

let comptesEmployes = [
  { id: 1, email: "claire.traiteur@vite-et-gourmand.fr", actif: true },
  { id: 2, email: "lucas.cuisine@vite-et-gourmand.fr", actif: true }
];

// ================= 1. ESPACE CLIENT =================
const conteneurClient = document.getElementById("liste-commandes-client");
if (conteneurClient) {
  function afficherCommandesClient() {
    conteneurClient.innerHTML = "";
    const mesCommandes = commandesData.filter(c => c.client === "Camille Dupont");

    mesCommandes.forEach(cmd => {
      const peutModifier = cmd.statut === "En attente";
      const estTerminee = cmd.statut === "Terminée";

      const div = document.createElement("div");
      div.className = "col-md-6";
      div.innerHTML = `
        <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="fw-bold">Commande #${cmd.id}</span>
              <span class="badge ${estTerminee ? 'bg-success' : 'bg-warning text-dark'}">${cmd.statut}</span>
            </div>
            <p class="mb-1"><strong>Menu :</strong> ${cmd.menu}</p>
            <p class="mb-1 small text-muted"><strong>Convives :</strong> ${cmd.personnes} pers. — <strong>Total :</strong> ${cmd.total.toFixed(2)} €</p>
          </div>
          <div class="mt-3 pt-2 border-top d-flex gap-2">
            ${peutModifier ? `<button class="btn btn-outline-danger btn-sm" onclick="annulerCommandeClient(${cmd.id})">Annuler la commande</button>` : ""}
            ${estTerminee && !cmd.avisDepose ? `<button class="btn btn-bordeaux btn-sm" onclick="ouvrirModalAvis(${cmd.id})">Laisser un avis</button>` : ""}
            ${cmd.avisDepose ? `<span class="text-success small fw-semibold">✅ Avis envoyé (en attente de validation)</span>` : ""}
          </div>
        </div>
      `;
      conteneurClient.appendChild(div);
    });
  }

  window.annulerCommandeClient = function(id) {
    commandesData = commandesData.filter(c => c.id !== id);
    afficherCommandesClient();
  };

  window.ouvrirModalAvis = function(id) {
    document.getElementById("avis-commande-id").value = id;
    new bootstrap.Modal(document.getElementById("modalAvisClient")).show();
  };

  document.getElementById("form-avis-client").addEventListener("submit", (e) => {
    e.preventDefault();
    const id = parseInt(document.getElementById("avis-commande-id").value, 10);
    const cmd = commandesData.find(c => c.id === id);
    if (cmd) cmd.avisDepose = true;
    bootstrap.Modal.getInstance(document.getElementById("modalAvisClient")).hide();
    afficherCommandesClient();
  });

  afficherCommandesClient();
}

// ================= 2. ESPACE EMPLOYÉ =================
const tableauEmploye = document.getElementById("tableau-commandes-employe");
if (tableauEmploye) {
  const statutsPossibles = [
    "En attente",
    "Acceptée",
    "En préparation",
    "En cours de livraison",
    "Livré",
    "En attente du retour de matériel",
    "Terminée"
  ];

  function afficherTableauEmploye() {
    tableauEmploye.innerHTML = "";
    commandesData.forEach(cmd => {
      const options = statutsPossibles.map(s => `<option value="${s}" ${cmd.statut === s ? "selected" : ""}>${s}</option>`).join("");
      const tr = document.createElement("tr");
      tr.innerHTML = `
        <td><strong>#${cmd.id}</strong></td>
        <td>${cmd.client}</td>
        <td>${cmd.menu} (${cmd.personnes} pers.)</td>
        <td>${cmd.total.toFixed(2)} €</td>
        <td><span class="badge bg-secondary">${cmd.statut}</span></td>
        <td>
          <select class="form-select form-select-sm" onchange="changerStatutCommande(${cmd.id}, this.value)">
            ${options}
          </select>
        </td>
      `;
      tableauEmploye.appendChild(tr);
    });
  }

  window.changerStatutCommande = function(id, nouveauStatut) {
    const cmd = commandesData.find(c => c.id === id);
    if (!cmd) return;
    cmd.statut = nouveauStatut;
    afficherTableauEmploye();

    const alerte = document.getElementById("alerte-employe");
    if (nouveauStatut === "En attente du retour de matériel") {
      alerte.className = "alert alert-warning";
      alerte.textContent = `📧 Mail automatique envoyé à ${cmd.client} : restitution du matériel exigée sous 10 jours ouvrés (pénalité de 600 € en cas de retard).`;
      alerte.classList.remove("d-none");
    } else if (nouveauStatut === "Terminée") {
      alerte.className = "alert alert-success";
      alerte.textContent = `📧 Mail envoyé à ${cmd.client} l'invitant à déposer un avis sur son espace client.`;
      alerte.classList.remove("d-none");
    }
  };

  function afficherAvisEmploye() {
    const conteneur = document.getElementById("liste-avis-employe");
    conteneur.innerHTML = "";
    avisEnAttente.forEach(avis => {
      const col = document.createElement("div");
      col.className = "col-md-6";
      col.innerHTML = `
        <div class="border rounded p-3">
          <div class="d-flex justify-content-between mb-2">
            <strong>${avis.client}</strong>
            <span class="badge bg-bordeaux">${avis.note} / 5 ★</span>
          </div>
          <p class="small fst-italic mb-3">« ${avis.commentaire} »</p>
          <div class="d-flex gap-2">
            <button class="btn btn-success btn-sm" onclick="modererAvis(${avis.id}, true)">Valider (publier)</button>
            <button class="btn btn-outline-danger btn-sm" onclick="modererAvis(${avis.id}, false)">Refuser</button>
          </div>
        </div>
      `;
      conteneur.appendChild(col);
    });
  }

  window.modererAvis = function(id, valide) {
    avisEnAttente = avisEnAttente.filter(a => a.id !== id);
    afficherAvisEmploye();
  };

  afficherTableauEmploye();
  afficherAvisEmploye();
}

// ================= 3. ESPACE ADMINISTRATEUR =================
const filtreCaMenu = document.getElementById("filtre-ca-menu");
if (filtreCaMenu) {
  function majStatistiquesAdmin() {
    const choix = filtreCaMenu.value;
    const listeFiltree = choix === "tous" ? commandesData : commandesData.filter(c => c.menu === choix);

    const totalCa = listeFiltree.reduce((somme, c) => somme + c.total, 0);
    document.getElementById("stat-nb-commandes").textContent = listeFiltree.length;
    document.getElementById("stat-ca-total").textContent = `${totalCa.toFixed(2)} €`;

    // Graphique comparatif par menu
    const menusUniques = [...new Set(commandesData.map(c => c.menu))];
    const graphique = document.getElementById("graphique-menus");
    graphique.innerHTML = "";

    menusUniques.forEach(nomMenu => {
      const nb = commandesData.filter(c => c.menu === nomMenu).length;
      const pourcentage = Math.round((nb / commandesData.length) * 100);
      graphique.innerHTML += `
        <div class="mb-3">
          <div class="d-flex justify-content-between small fw-semibold mb-1">
            <span>${nomMenu}</span>
            <span>${nb} commande(s) (${pourcentage}%)</span>
          </div>
          <div class="progress" style="height: 20px;">
            <div class="progress-bar bg-bordeaux" role="progressbar" style="width: ${pourcentage}%">${pourcentage}%</div>
          </div>
        </div>
      `;
    });
  }

  function afficherEmployesAdmin() {
    const liste = document.getElementById("liste-employes");
    liste.innerHTML = "";
    comptesEmployes.forEach(emp => {
      liste.innerHTML += `
        <li class="list-group-item d-flex justify-content-between align-items-center">
          <span>${emp.email} ${emp.actif ? '<span class="badge bg-success ms-2">Actif</span>' : '<span class="badge bg-danger ms-2">Désactivé</span>'}</span>
          <button class="btn btn-sm ${emp.actif ? 'btn-outline-danger' : 'btn-outline-success'}" onclick="toggleEmploye(${emp.id})">
            ${emp.actif ? 'Désactiver le compte' : 'Réactiver'}
          </button>
        </li>
      `;
    });
  }

  window.toggleEmploye = function(id) {
    const emp = comptesEmployes.find(e => e.id === id);
    if (emp) emp.actif = !emp.actif;
    afficherEmployesAdmin();
  };

  document.getElementById("form-ajout-employe").addEventListener("submit", (e) => {
    e.preventDefault();
    const email = document.getElementById("nouvel-employe-email").value;
    comptesEmployes.push({ id: Date.now(), email, actif: true });
    e.target.reset();
    afficherEmployesAdmin();
  });

  filtreCaMenu.addEventListener("change", majStatistiquesAdmin);
  majStatistiquesAdmin();
  afficherEmployesAdmin();
}
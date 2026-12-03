// Vérification en temps réel de la robustesse du mot de passe (Exigence ECF)
const inputPassword = document.getElementById("password");
const inputConfirm = document.getElementById("password-confirm");

function verifierRobustesseMotDePasse(mdp) {
  const cLongueur = mdp.length >= 10;
  const cMaj = /[A-Z]/.test(mdp);
  const cMin = /[a-z]/.test(mdp);
  const cChiffre = /[0-9]/.test(mdp);
  const cSpecial = /[^A-Za-z0-9]/.test(mdp);

  // Mise à jour visuelle des 5 critères
  majIndicateur("regle-longueur", cLongueur, "Au moins 10 caractères");
  majIndicateur("regle-maj", cMaj, "Au moins 1 majuscule");
  majIndicateur("regle-min", cMin, "Au moins 1 minuscule");
  majIndicateur("regle-chiffre", cChiffre, "Au moins 1 chiffre");
  majIndicateur("regle-special", cSpecial, "Au moins 1 caractère spécial (!@#$%^&*...)");

  return cLongueur && cMaj && cMin && cChiffre && cSpecial;
}

function majIndicateur(idElement, valide, texte) {
  const el = document.getElementById(idElement);
  if (!el) return;
  el.textContent = (valide ? "✅ " : "❌ ") + texte;
  el.className = valide ? "text-success fw-semibold" : "text-danger";
}

if (inputPassword) {
  inputPassword.addEventListener("input", () => {
    verifierRobustesseMotDePasse(inputPassword.value);
  });
}

// Soumission du formulaire d'inscription
const formInscription = document.getElementById("form-inscription");
if (formInscription) {
  formInscription.addEventListener("submit", (e) => {
    e.preventDefault();
    const alerte = document.getElementById("alerte-inscription");
    const erreurConfirm = document.getElementById("erreur-confirm");

    const mdpValide = verifierRobustesseMotDePasse(inputPassword.value);
    const mdpIdentiques = inputPassword.value === inputConfirm.value;

    erreurConfirm.classList.toggle("d-none", mdpIdentiques);

    if (!formInscription.checkValidity() || !mdpValide || !mdpIdentiques) {
      alerte.className = "alert alert-danger mt-4";
      alerte.textContent = "Veuillez remplir tous les champs obligatoires et respecter les règles de sécurité du mot de passe.";
      alerte.classList.remove("d-none");
      return;
    }

    // Simulation réussie avant branchement BDD
    alerte.className = "alert alert-success mt-4";
    alerte.textContent = "Inscription réussie ! Un e-mail de bienvenue vient de vous être envoyé.";
    alerte.classList.remove("d-none");
    formInscription.reset();
  });
}

// Soumission du formulaire de mot de passe oublié
const formReset = document.getElementById("form-reset-mdp");
if (formReset) {
  formReset.addEventListener("submit", (e) => {
    e.preventDefault();
    document.getElementById("alerte-reset").classList.remove("d-none");
  });
}
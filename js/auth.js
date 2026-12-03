// Vérification en temps réel de la robustesse du mot de passe
const inputPassword = document.getElementById("password");

function verifierRobustesseMotDePasse(mdp) {
  const cLongueur = mdp.length >= 10;
  const cMaj = /[A-Z]/.test(mdp);
  const cMin = /[a-z]/.test(mdp);
  const cChiffre = /[0-9]/.test(mdp);
  const cSpecial = /[^A-Za-z0-9]/.test(mdp);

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

// Soumission du formulaire de mot de passe oublié (dans connexion.php)
const formReset = document.getElementById("form-reset-mdp");
if (formReset) {
  formReset.addEventListener("submit", (e) => {
    e.preventDefault();
    document.getElementById("alerte-reset").classList.remove("d-none");
  });
}
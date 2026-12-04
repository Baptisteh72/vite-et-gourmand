use("vite_et_gourmand_nosql");

db.statistiques_ventes.drop();

db.statistiques_ventes.insertMany([
  {
    numero_commande: 101,
    menu_id: 1,
    menu_titre: "Menu Féerie de Noël",
    theme: "Noël",
    date_prestation: "2026-12-24",
    nombre_personne: 8,
    chiffre_affaires: 360.00,
    ville: "Bordeaux"
  },
  {
    numero_commande: 102,
    menu_id: 2,
    menu_titre: "Menu Printemps de Pâques",
    theme: "Pâques",
    date_prestation: "2026-04-05",
    nombre_personne: 6,
    chiffre_affaires: 228.00,
    ville: "Bordeaux"
  },
  {
    numero_commande: 103,
    menu_id: 3,
    menu_titre: "Menu Jardin Bordelais",
    theme: "Classique",
    date_prestation: "2026-05-12",
    nombre_personne: 10,
    chiffre_affaires: 270.72,
    ville: "Mérignac"
  },
  {
    numero_commande: 104,
    menu_id: 4,
    menu_titre: "Menu Réception 100% Végétal",
    theme: "Événement",
    date_prestation: "2026-06-20",
    nombre_personne: 12,
    chiffre_affaires: 384.00,
    ville: "Bordeaux"
  }
]);
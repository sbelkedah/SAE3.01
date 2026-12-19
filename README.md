# À Table — SAE 3.01, Sprint 1 (v2 : refonte desktop + identité graphique)

Inscription, connexion sécurisée, déconnexion et affichage du prénom (PHP 8 natif, PDO, MySQL).

## Sprint 2 : catalogue, filtres, notes et commentaires
- `index.php` et `recherche.php` : cartes de plats lues dans `PLAT` (`models/plat.php`). Filtres « Moins de 5 € » (prix ≤ 5,00 €), « Nutri-score A » et tranche de prix min/max, combinables (ET).
- Filtres dynamiques : `assets/js/filtres.js` appelle `recherche.php?fragment=1` (Fetch) ; PHP valide les critères et exécute une requête préparée. Sans JavaScript, le formulaire fonctionne par envoi classique.
- Notes : moyenne calculée à la volée (`AVG(note)` sur la table `AVIS`, toutes les notes enregistrées). Commentaires : uniquement `est_valide = 1`, sous chaque carte (déroulant « Commentaires (N) »).
- Images : `assets/plats/` — les noms de fichiers correspondent exactement à `PLAT.image_url`.
- **Filtres végétarien / allergènes : non développés** — la base ne contient aucune donnée de régime ni d'allergène (décision de l'équipe nécessaire).
- `sql/seed_avis_test.sql` : avis de test OPTIONNELS (la table `AVIS` est vide dans l'export) pour vérifier notes et commentaires.

## Installation (XAMPP / MAMP / WAMP / hébergement)
1. Copier le dossier `sae301/` dans `htdocs` (ou `www`).
2. Base de données : la base de référence est celle de `sql/export_base_reelle.sql` (tables en latin1, 20 plats).
   Si elle existe déjà sur ton serveur, ne rien importer. Sinon : créer une base vide, la sélectionner dans phpMyAdmin, puis importer `sql/export_base_reelle.sql`.
3. Sélectionner la base, puis importer `sql/seed_test.sql` (utilisateur de test). `sql/database.sql` ne sert qu'à créer une base vide en utf8mb4 : ne pas l'utiliser sur la base réelle.
4. Ouvrir `config/config.php` et renseigner `DB_NAME` (nom exact de la base, actuellement `belkedah_sae301`), `DB_USER`, `DB_PASS`, et `DB_HOST` / `DB_PORT` si besoin.
5. Lancer : `http://localhost/sae301/` (ou `/sae301/connexion.php`).

**Compte de test** : `test@univ-eiffel.fr` / `Test1234!`

## Version 3 : compatibilité avec la base réelle
- `DB_NAME` aligné sur l'export fourni ; fuseau Europe/Paris pour `date_inscription`.
- Tables en latin1 : les caractères hors latin1 (cyrillique, emojis, « Ł »…) sont refusés par un message sous le champ nom/prénom, au lieu d'une erreur SQL.
- `seed_test.sql` ne force plus de nom de base ; structure de la base inchangée.

## Version 2 : ce qui change
- Interface ordinateur dédiée (≥ 1024 px : en-tête avec navigation, panneau de marque + formulaire), tablette (≥ 768 px) et mobile retravaillé.
- Identité graphique : variables CSS (couleurs, espacements, typo, formes, tailles) et composants `.bouton`, `.champ`, `.carte`, `.badge`, `.nav` dans `assets/css/style.css`.
- Polices Mochiy Pop P One et Montserrat auto-hébergées (`assets/fonts/`), icônes centralisées (`includes/icones.php`), logo allégé (`logo.png`).
- Aucune modification de la logique PHP (sessions, PDO, validation, CSRF, SQL) : seules les vues (`includes/composants.php`, pages) et le CSS ont changé.

## Structure
- `config/` : constantes et instance PDO unique ; `includes/` : session, auth, validation, composants (en-tête, champs, navigation) ;
- `models/utilisateur.php` : requêtes SQL préparées ; pages à la racine ; `assets/` : CSS, JS, logo ; `sql/` : scripts.

## Écarts avec les maquettes (à connaître)
- Champs d'inscription conformes au cahier des charges (nom, prénom, téléphone, confirmation) ; le champ « Rattachement » est absent (pas de colonne dans le MPD).
- « Bonjour [Prénom] » (en-tête, sous le titre) et « Se déconnecter » (page Profil) n'existent pas dans Figma : placés avec les styles des maquettes.
- Rouge des erreurs, décor (assiette, pastille « Click & Collect ») et version desktop : conçus pour la v2, absents des maquettes (mobile uniquement). Icônes recréées (style Figma), non téléchargées.
- Recherche et Commande : affichées dans la navigation mais inactives (sprints suivants).
- Badge « Étudiant - IUT » de l'écran Bon retour : omis (pas de donnée en base).
- Le MPD définit `PLAT.prix` en VARCHAR(50) alors que `CONTENIR.prix_unitaire` est DECIMAL : conservé tel quel, à valider.
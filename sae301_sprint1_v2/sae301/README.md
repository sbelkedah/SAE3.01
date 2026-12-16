# À Table — SAE 3.01, Sprint 1 (v2 : refonte desktop + identité graphique)

Inscription, connexion sécurisée, déconnexion et affichage du prénom (PHP 8 natif, PDO, MySQL).

## Installation (XAMPP / MAMP / WAMP)
1. Copier le dossier `sae301/` dans `htdocs` (ou `www`).
2. Dans phpMyAdmin, onglet **SQL** (ou Importer), exécuter **dans cet ordre** :
   1. `sql/database.sql` : crée la base `click_collect_cn3` et ses tables ;
   2. `sql/seed_test.sql` : insère l'utilisateur de test.
3. Ouvrir `config/config.php` et adapter les constantes marquées `À REMPLACER` (hôte, port, utilisateur, mot de passe).
4. Lancer : `http://localhost/sae301/` (ou `/sae301/connexion.php`).

**Compte de test** : `test@univ-eiffel.fr` / `Test1234!`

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

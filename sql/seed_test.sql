-- Utilisateur de test (Sprint 1)
--   E-mail       : test@univ-eiffel.fr
--   Mot de passe : Test1234!   (en clair, uniquement pour les tests)
-- Sélectionner d'abord la base dans phpMyAdmin (colonne de gauche), puis importer ce fichier.

INSERT INTO UTILISATEUR (nom, prenom, email, telephone, date_inscription, mot_de_passe)
VALUES ('Dupont', 'Camille', 'test@univ-eiffel.fr', '0612345678', CURDATE(),
        '$2y$10$HkJa6gseTqXhlIGmB9zrguKowNX6mB03/pTgC74miukaliU9ddHLS');

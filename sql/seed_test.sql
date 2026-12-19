-- Utilisateur de test (Sprint 1)
--   E-mail       : test@univ-eiffel.fr
--   Mot de passe : Test1234!   (en clair, uniquement pour les tests)
-- Sélectionner d'abord la base dans phpMyAdmin (colonne de gauche), puis importer ce fichier.

INSERT INTO UTILISATEUR (nom, prenom, email, telephone, date_inscription, mot_de_passe)
VALUES ('Dupont', 'Camille', 'test@univ-eiffel.fr', '0612345678', CURDATE(),
        '$2y$10$HkJa6gseTqXhlIGmB9zrguKowNX6mB03/pTgC74miukaliU9ddHLS');
        
INSERT INTO AVIS (id_utilisateur, id_plat, note, commentaire, date_avis, est_valide) VALUES
(1, 1, 5, '[TEST] Excellentes lasagnes, très généreuses.', '2026-12-17', 1),
(1, 1, 4, '[TEST] Très bon, un peu salé.', '2026-12-18', 1),
(1, 1, 1, '[TEST] Avis en attente de validation : ne doit PAS apparaître.', '2026-12-18', 0),
(1, 2, 3, '[TEST] Correcte, portion moyenne.', '2026-12-16', 1),
(1, 3, 4, NULL, '2026-12-18', 1);
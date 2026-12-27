-- OPTIONNEL — DONNÉE (aucune modification de structure) nécessaire aux commandes du Sprint 5.
-- COMMANDE.id_borne est obligatoire (clé étrangère) et la table BORNE est vide : sans ligne, aucune commande ne peut être enregistrée.
-- À ADAPTER : emplacement et statut réels de la borne. Sélectionner la base dans phpMyAdmin, puis importer.
INSERT INTO BORNE (emplacement, statut_borne) VALUES ('Borne principale', 'active');

-- Simulation de la cuisine (la prise en charge n'a pas d'interface dans ce sprint) :
--   UPDATE COMMANDE SET statut = 'En préparation' WHERE id_commande = 1;
--   UPDATE COMMANDE SET statut = 'Prête'          WHERE id_commande = 1;

-- À Table (SAE 3.01) — création d'une base VIDE (utile seulement si la base n'existe pas encore).
-- ATTENTION : la base réelle du projet est celle de export_base_reelle.sql (tables en latin1, 20 plats).
-- Ne pas exécuter ce script sur la base réelle.
-- Structure reprise du MPD (SAE 3.01.pdf). Seule la table UTILISATEUR est utilisée au Sprint 1 ;
-- les autres tables sont créées telles que décrites dans le MPD pour les sprints suivants.

CREATE DATABASE IF NOT EXISTS click_collect_cn3
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE click_collect_cn3;

-- 1. Table UTILISATEUR
CREATE TABLE UTILISATEUR (
   id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
   nom VARCHAR(100) NOT NULL,
   prenom VARCHAR(100) NOT NULL,
   email VARCHAR(55) NOT NULL UNIQUE,
   telephone VARCHAR(20) NULL,
   date_inscription DATE NOT NULL,
   mot_de_passe VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- 2. Table BORNE
CREATE TABLE BORNE (
   id_borne INT AUTO_INCREMENT PRIMARY KEY,
   emplacement VARCHAR(100) NOT NULL,
   statut_borne VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

-- 3. Table PLAT
CREATE TABLE PLAT (
   id_plat INT AUTO_INCREMENT PRIMARY KEY,
   nom_plat VARCHAR(150) NOT NULL,
   description VARCHAR(500) NOT NULL,
   prix VARCHAR(50) NOT NULL,
   categorie VARCHAR(50) NOT NULL,
   nutriscore CHAR(1) NULL,
   image_url VARCHAR(255) NULL,
   disponible BOOLEAN NOT NULL
) ENGINE=InnoDB;

-- 4. Table COMMANDE
CREATE TABLE COMMANDE (
   id_commande INT AUTO_INCREMENT PRIMARY KEY,
   id_utilisateur INT NOT NULL,
   id_borne INT NOT NULL,
   date_commande DATE NOT NULL,
   creneau_retrait TIME NOT NULL,
   statut VARCHAR(30) NOT NULL,
   montant_total DECIMAL(10, 2) NOT NULL,
   mode_paiement VARCHAR(50) NOT NULL,
   statut_paiement VARCHAR(20) NOT NULL,
   code_pin CHAR(4) NULL,
   qr_code VARCHAR(255) NULL,
   CONSTRAINT fk_commande_utilisateur
     FOREIGN KEY (id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur)
     ON DELETE RESTRICT ON UPDATE CASCADE,
   CONSTRAINT fk_commande_borne
     FOREIGN KEY (id_borne) REFERENCES BORNE(id_borne)
     ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. Table d'association CONTENIR (COMMANDE <-> PLAT)
CREATE TABLE CONTENIR (
   id_commande INT NOT NULL,
   id_plat INT NOT NULL,
   quantite INT NOT NULL,
   prix_unitaire DECIMAL(10, 2) NOT NULL,
   PRIMARY KEY (id_commande, id_plat),
   CONSTRAINT fk_contenir_commande
      FOREIGN KEY (id_commande) REFERENCES COMMANDE(id_commande)
      ON DELETE CASCADE ON UPDATE CASCADE,
   CONSTRAINT fk_contenir_plat
      FOREIGN KEY (id_plat) REFERENCES PLAT(id_plat)
      ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Table AVIS
CREATE TABLE AVIS (
   id_avis INT AUTO_INCREMENT PRIMARY KEY,
   id_utilisateur INT NOT NULL,
   id_plat INT NOT NULL,
   note INT NOT NULL,
   commentaire VARCHAR(500) NULL,
   date_avis DATE NOT NULL,
   est_valide BOOLEAN NOT NULL,
   CONSTRAINT fk_avis_utilisateur
      FOREIGN KEY (id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur)
      ON DELETE CASCADE ON UPDATE CASCADE,
   CONSTRAINT fk_avis_plat
      FOREIGN KEY (id_plat) REFERENCES PLAT(id_plat)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

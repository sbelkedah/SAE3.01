-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : jeu. 17 déc. 2026 à 11:52
-- Version du serveur : 11.4.14-MariaDB
-- Version de PHP : 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `belkedah_sae301`
--

-- --------------------------------------------------------

--
-- Structure de la table `AVIS`
--

CREATE TABLE `AVIS` (
  `id_avis` int(11) NOT NULL,
  `id_utilisateur` int(11) NOT NULL,
  `id_plat` int(11) NOT NULL,
  `note` int(11) NOT NULL,
  `commentaire` varchar(500) DEFAULT NULL,
  `date_avis` date NOT NULL,
  `est_valide` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Structure de la table `BORNE`
--

CREATE TABLE `BORNE` (
  `id_borne` int(11) NOT NULL,
  `emplacement` varchar(100) NOT NULL,
  `statut_borne` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Structure de la table `COMMANDE`
--

CREATE TABLE `COMMANDE` (
  `id_commande` int(11) NOT NULL,
  `id_utilisateur` int(11) NOT NULL,
  `id_borne` int(11) NOT NULL,
  `date_commande` date NOT NULL,
  `creneau_retrait` time NOT NULL,
  `statut` varchar(30) NOT NULL,
  `montant_total` decimal(10,2) NOT NULL,
  `mode_paiement` varchar(50) NOT NULL,
  `statut_paiement` varchar(20) NOT NULL,
  `code_pin` char(4) DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Structure de la table `CONTENIR`
--

CREATE TABLE `CONTENIR` (
  `id_commande` int(11) NOT NULL,
  `id_plat` int(11) NOT NULL,
  `quantite` int(11) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Structure de la table `PLAT`
--

CREATE TABLE `PLAT` (
  `id_plat` int(11) NOT NULL,
  `nom_plat` varchar(150) NOT NULL,
  `description` varchar(500) NOT NULL,
  `prix` varchar(50) NOT NULL,
  `categorie` varchar(50) NOT NULL,
  `nutriscore` char(1) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `disponible` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `PLAT`
--

INSERT INTO `PLAT` (`id_plat`, `nom_plat`, `description`, `prix`, `categorie`, `nutriscore`, `image_url`, `disponible`) VALUES
(1, 'Lasagnes Maison', 'Couches de pâtes, sauce tomate bœuf mijotée, béchamel légère et fromage gratiné', '5.50', 'Plat chaud', 'B', 'assets/plats/img-lasagnes-maison.jpg', 1),
(2, 'Salade César', 'Laitue romaine, poulet grillé, croûtons dorés, copeaux de parmesan et sauce césar légère', '4.50', 'Salade', 'A', 'assets/plats/img-salade-cesar.jpg', 1),
(3, 'Pizza Margherita', 'Pâte fine dorée, sauce tomate assaisonnée, mozzarella fondante et feuilles de basilic', '5.00', 'Plat chaud', 'B', 'assets/plats/img-pizza-margherita.png', 1),
(4, 'Naan Burger Poulet Tandoori', 'Pain naan moelleux garni de poulet mariné tandoori, cheddar fondant, oignons rouges et sauce menthe-yaourt', '5.50', 'Sandwich', 'B', 'assets/plats/img-naan-burger-poulet-tandoori.jpeg', 1),
(5, 'Burrito Bowl Crispy Spicy', 'Riz épicé, aiguillettes de poulet croustillantes, haricots noirs, maïs grillé, avocat et sauce cheddar-jalapeño', '6.00', 'Bowl', 'B', 'assets/plats/img-burrito-bowl-crispy-spicy.jpeg', 1),
(6, 'Pâtes Carbonara', 'Pâtes al dente, sauce crémeuse aux œufs et parmesan, lardons fumés dorés et poivre noir moulu', '5.50', 'Plat chaud', 'C', 'assets/plats/img-pates-carbonara.webp', 1),
(7, 'Pizza à l\'ananas', 'Pâte fine dorée, sauce tomate assaisonnée, mozzarella fondante, jambon blanc et morceaux d\'ananas', '5.00', 'Plat chaud', 'C', 'assets/plats/img-pizza-ananas.jpg', 1),
(8, 'Sushi', 'Assortiment de riz vinaigré façonné et tranches fraîches de saumon et thon cru', '6.00', 'Plat froid', 'B', 'assets/plats/img-sushi.jpg', 1),
(9, 'Raclette', 'Pommes de terre vapeur fondantes, fromage à raclette fondu et assortiment de charcuterie fine', '6.00', 'Plat chaud', 'D', 'assets/plats/img-raclette.jpg', 1),
(10, 'Cucurbitacées glacés', 'Ensemble de cucurbitacées', '3.50', 'Dessert', 'C', 'assets/plats/img-cucurbitacees-glaces.webp', 1),
(11, 'Burger', 'Pain brioché artisanal, steak haché de bœuf français, cheddar affiné, salade croquante, tomates et sauce maison.', '5.50', 'Plat chaud', 'D', 'assets/plats/img-burgers.webp', 1),
(12, 'Riz crousty', 'Riz parfumé garni d\'aiguillettes de poulet croustillantes, oignons frits et sauce onctueuse sucrée-salée.', '5.00', 'Plat chaud', 'C', 'assets/plats/img-crousty.webp', 1),
(13, 'Poulet tandoori', 'Émincé de poulet mariné aux épices tandoori et yaourt, servi avec son riz basmati parfumé.', '5.50', 'Plat chaud', 'B', 'assets/plats/img-tandoori.webp', 1),
(14, 'Mousse au chocolat du chef', 'Mousse onctueuse et aérienne au chocolat noir intense 70%, préparée selon la recette du chef.', '3.00', 'Dessert', 'D', 'assets/plats/img-mousse-chocolat.webp', 1),
(15, 'Steak frites maison de mamie', 'Tendre steak de bœuf grillé à la demande accompagné de généreuses frites fraîches maison dorées.', '6.00', 'Plat chaud', 'C', 'assets/plats/img-steak-frites.webp', 1),
(16, 'Khinkali', 'Raviolis géorgiens traditionnels farcis à la viande hachée épicée, herbes fraîches et bouillon parfumé.', '5.50', 'Plat chaud', 'C', 'assets/plats/img-khinkali.webp', 1),
(17, 'Khatchapouri', 'Pain géorgien moelleux garni de fromage fondant, beurre et surmonté d\'un jaune d\'œuf coulant.', '5.00', 'Plat chaud', 'D', 'assets/plats/img-khatchapouri.webp', 1),
(18, 'Barbacoa', 'Viande de bœuf ou d\'agneau braisée lentement aux épices mexicaines, tendre et parfumée, servie avec oignons et coriandre.', '6.00', 'Plat chaud', 'C', 'assets/plats/img-barbacoa.webp', 1),
(19, 'Bouzelouf', 'Tête d\'agneau rôtie ou mijotée aux épices traditionnelles (cumin, ail), fondante et savoureuse.', '6.00', 'Plat chaud', 'D', 'assets/plats/img-bouzelouf.webp', 1),
(20, 'Pique macho', 'Plat traditionnel bolivien composé de morceaux de bœuf sautés, saucisses, frites croustillantes, oignons, poivrons et œuf dur.', '6.00', 'Plat chaud', 'D', 'assets/plats/img-pique-macho.webp', 1);

-- --------------------------------------------------------

--
-- Structure de la table `UTILISATEUR`
--

CREATE TABLE `UTILISATEUR` (
  `id_utilisateur` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(55) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `date_inscription` date NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `UTILISATEUR`
--

INSERT INTO `UTILISATEUR` (`id_utilisateur`, `nom`, `prenom`, `email`, `telephone`, `date_inscription`, `mot_de_passe`) VALUES
(1, 'Belkedah', 'Sami', 'sami.belkedah@edu.univ-eiffel.fr', '+33768665248', '2026-12-17', '$2y$12$oYINN9/bjWI4/wk.vnNa7O0cCI7GtvieYaWpcF0BAhHrDpQ64KJ5G');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `AVIS`
--
ALTER TABLE `AVIS`
  ADD PRIMARY KEY (`id_avis`),
  ADD KEY `fk_avis_utilisateur` (`id_utilisateur`),
  ADD KEY `fk_avis_plat` (`id_plat`);

--
-- Index pour la table `BORNE`
--
ALTER TABLE `BORNE`
  ADD PRIMARY KEY (`id_borne`);

--
-- Index pour la table `COMMANDE`
--
ALTER TABLE `COMMANDE`
  ADD PRIMARY KEY (`id_commande`),
  ADD KEY `fk_commande_utilisateur` (`id_utilisateur`),
  ADD KEY `fk_commande_borne` (`id_borne`);

--
-- Index pour la table `CONTENIR`
--
ALTER TABLE `CONTENIR`
  ADD PRIMARY KEY (`id_commande`,`id_plat`),
  ADD KEY `fk_contenir_plat` (`id_plat`);

--
-- Index pour la table `PLAT`
--
ALTER TABLE `PLAT`
  ADD PRIMARY KEY (`id_plat`);

--
-- Index pour la table `UTILISATEUR`
--
ALTER TABLE `UTILISATEUR`
  ADD PRIMARY KEY (`id_utilisateur`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `AVIS`
--
ALTER TABLE `AVIS`
  MODIFY `id_avis` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `BORNE`
--
ALTER TABLE `BORNE`
  MODIFY `id_borne` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `COMMANDE`
--
ALTER TABLE `COMMANDE`
  MODIFY `id_commande` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `PLAT`
--
ALTER TABLE `PLAT`
  MODIFY `id_plat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `UTILISATEUR`
--
ALTER TABLE `UTILISATEUR`
  MODIFY `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `AVIS`
--
ALTER TABLE `AVIS`
  ADD CONSTRAINT `fk_avis_plat` FOREIGN KEY (`id_plat`) REFERENCES `PLAT` (`id_plat`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_avis_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `UTILISATEUR` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `COMMANDE`
--
ALTER TABLE `COMMANDE`
  ADD CONSTRAINT `fk_commande_borne` FOREIGN KEY (`id_borne`) REFERENCES `BORNE` (`id_borne`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_commande_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `UTILISATEUR` (`id_utilisateur`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `CONTENIR`
--
ALTER TABLE `CONTENIR`
  ADD CONSTRAINT `fk_contenir_commande` FOREIGN KEY (`id_commande`) REFERENCES `COMMANDE` (`id_commande`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_contenir_plat` FOREIGN KEY (`id_plat`) REFERENCES `PLAT` (`id_plat`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

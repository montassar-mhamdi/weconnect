-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 21 nov. 2025 à 13:04
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `weconnect`
--

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_type` enum('citoyen','association','admin') NOT NULL DEFAULT 'citoyen',
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `status` enum('active','banned','pending') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `user_type`, `first_name`, `last_name`, `email`, `phone`, `password`, `profile_picture`, `status`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'Admin', 'User', 'admin@weconnect.com', '29949998', '$2y$10$Wvjdy4E1fmIYMF/T0zw8R.gzwac0MejubeUpgrxt4xB5AJ..akN66', 'uploads/profile_pictures/691c90312c165.png', 'active', '2025-11-17 23:13:23', '2025-11-18 15:26:41'),
(3, 'association', 'Green', 'Planet', 'greenplanet@example.com', '0987654321', '$2y$10$Wvjdy4E1fmIYMF/T0zw8R.gzwac0MejubeUpgrxt4xB5AJ..akN66', NULL, 'active', '2025-11-17 23:13:23', '2025-11-17 23:15:01'),
(6, 'citoyen', 'dida', 'dida', 'ahmed@gmail.com', '26985471', '$2y$10$icx.9vXRZ8d5VcW2.tMdZeylCDSb6iMP3JZKsoEPf3zFFIcvhNZ/K', 'uploads/profile_pictures/691bb21bcdd7d.png', 'active', '2025-11-17 23:39:07', '2025-11-17 23:39:30'),
(7, 'citoyen', 'Montassar', 'Mhamdi', 'joujoumimou870@gmail.com', '29949998', '$2y$10$HVG9v3PIipl2ma.9O2stTu7otkSfJeqRJvvng/wb6p/9tQbg8TIFK', 'uploads/profile_pictures/691c7e482cad3.png', 'active', '2025-11-18 11:25:40', '2025-11-18 14:10:16'),
(8, 'citoyen', 'hamza', 'binous', 'ief@gmail.com', '+21625968745', '$2y$10$DybwxAH51vMESJ7fpkbPYu8mTeVwrffI1slyo20t10Y0xxFh2v0Ta', 'uploads/profile_pictures/691c7890301e0.png', 'active', '2025-11-18 13:45:52', '2025-11-18 13:45:52'),
(10, 'association', 'UNICEF', 'Association', 'ff@ff.ff', '29949998', '$2y$10$SD6vC1ksFqLJd3CnGFQm5eOz9uWQprMkvnfSERb.n68Tp2p4eBAbm', 'uploads/profile_pictures/691c7991b45e1.png', 'active', '2025-11-18 13:50:09', '2025-11-18 15:45:33'),
(12, 'citoyen', 'iheb', 'snnf', 'ksbdfjksd@gmail.com', '545488874', '$2y$10$gfXT0Z2PNNT902aweO7j7O.ehrXWftQ3c.4F/Bjr7IBP0vCzz55tm', NULL, 'active', '2025-11-19 07:18:59', '2025-11-19 07:18:59'),
(13, 'citoyen', 'loujain', 'chouchen', 'chouchen@gmail.com', '54674655', '$2y$10$PnYwd37fqFM9QU.qXtFeCOnMAx59KaDu3i647GQ03sUsiMTlCPh6i', NULL, 'banned', '2025-11-19 08:34:14', '2025-11-19 09:38:50'),
(14, 'citoyen', 'ghofrane', 'bel haj mhemed', 'ghofrane2082@gmail.com', '23187333', '$2y$10$k2Mvj9D.ZTdgpTXYHrTILetX6o3RB9xw1ZurJOCxSddC1NlveukBi', NULL, 'active', '2025-11-19 08:36:28', '2025-11-19 08:36:28'),
(15, 'citoyen', 'hamza', 'binous', 'hamza@gmail.com', '50556805', '$2y$10$1JGWr.6zXlWVNJnOXpzvn.4qVRmJmFKEN.XwES6WHVfDPo7QLclQG', NULL, 'active', '2025-11-19 08:49:35', '2025-11-19 08:50:34'),
(16, 'citoyen', 'ghada', 'ben khalifa', 'ghadi@gmail.com', '22222222', '$2y$10$GFdho5vnUoG3fyh1123WJ.s30FnowK05VYRgmKvJYdLvpZphjB.0e', 'uploads/profile_pictures/691d8ed31b0f6.png', 'active', '2025-11-19 09:33:07', '2025-11-19 09:33:07'),
(17, 'association', 'esprit', 'Association', 'esprit@gmail.com', '45678985', '$2y$10$1MhmoQxKJ84gddqrb.0mM.0zikQQqK9GtD1Kpgtz6Pjk82DEYr9XS', NULL, 'active', '2025-11-19 09:40:18', '2025-11-19 09:40:18');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hostiteľ: 127.0.0.1
-- Čas generovania: St 10.Jún 2026, 23:56
-- Verzia serveru: 10.4.32-MariaDB
-- Verzia PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Databáza: `reality`
--

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `agents`
--

CREATE TABLE `agents` (
  `ID_user` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(45) NOT NULL,
  `password` varchar(255) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Sťahujem dáta pre tabuľku `agents`
--

INSERT INTO `agents` (`ID_user`, `name`, `email`, `password`, `note`, `created_at`) VALUES
(1, 'Pišta Hufnágeľ', 'admin@reality.sk', '$2y$10$CIxPw/piynJgCf1cg7pr6ecqT/7zY.jn31VrF.nz7WqzRyAlYpBpy', 'Admin ucet.', '2026-06-08 18:43:18'),
(4, 'Peter Stašák', 'peter.stasak@reality.sk', '$2y$10$3leuhe1GO32sIFy9sCTHcuBCfDCwhqI2iNw0ebeJ5niJacYLjnqBC', 'Dobrá muzika', '2026-06-09 16:18:56'),
(5, 'Majkl Klaksón', 'majkl.klakson@reality.sk', '$2y$10$RYo/U7ZAnTQkr7D44T/we.woZqIQlrTlKKqCbmz5YE8Vy8oHokOri', 'he heeeeee', '2026-06-09 16:56:51'),
(6, 'Ladislav Meliško', 'ladislav.melisko@reality.sk', '$2y$10$CnCaWIPfroEEBuViEKgQ0.n/ql264WGLEG04OwKM9THipli1CU/Pi', 'Cibuľu doma nemá!', '2026-06-10 21:27:24');

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `categories`
--

CREATE TABLE `categories` (
  `ID_category` int(11) NOT NULL,
  `name` varchar(35) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Sťahujem dáta pre tabuľku `categories`
--

INSERT INTO `categories` (`ID_category`, `name`) VALUES
(16, 'Chata'),
(12, 'Polyfunkčný objekt'),
(10, 'Pozemok'),
(11, 'Rekreačný dom'),
(1, 'Rodinný dom');

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `contacts`
--

CREATE TABLE `contacts` (
  `ID_contact` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `email` varchar(70) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Sťahujem dáta pre tabuľku `contacts`
--

INSERT INTO `contacts` (`ID_contact`, `name`, `email`, `subject`, `message`, `created_at`) VALUES
(1, 'ahoj', 'debilko@gmail.com', 'pes', 'agoj, ako sa dnes maš', '2026-06-08 18:11:02'),
(2, 'Péter Podmostník', 'peter.podmostnik@tvojamama.sk', 'chcel by som kupit prosim', 'už sa mi nechce nepište mi', '2026-06-10 21:43:59');

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `estates`
--

CREATE TABLE `estates` (
  `ID_estate` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `text` text NOT NULL,
  `status` enum('published','draft') NOT NULL,
  `price` decimal(10,0) NOT NULL,
  `land_area` int(11) NOT NULL,
  `bedrooms` int(11) NOT NULL,
  `bathrooms` int(11) NOT NULL,
  `ID_location` int(11) NOT NULL,
  `ID_category` int(11) NOT NULL,
  `ID_agent` int(11) NOT NULL,
  `offer_type` enum('FOR SALE','FOR RENT') NOT NULL DEFAULT 'FOR SALE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Sťahujem dáta pre tabuľku `estates`
--

INSERT INTO `estates` (`ID_estate`, `title`, `text`, `status`, `price`, `land_area`, `bedrooms`, `bathrooms`, `ID_location`, `ID_category`, `ID_agent`, `offer_type`) VALUES
(1, 'Rodinný dom Velčice', 'Predávame presvietený rodinný dom s výhľadom nikam.', 'published', 350000, 443, 3, 1, 1, 1, 1, 'FOR SALE'),
(12, 'hjk', 'ghjkl', 'draft', 555, 555, 555, 555, 1, 1, 1, 'FOR RENT'),
(13, 'pes', 'ahoj', 'draft', 555, 555, 555, 555, 1, 1, 1, 'FOR RENT'),
(14, 'ahoj', 'nazdar', 'draft', 8989, 989, 8989, 989, 1, 1, 1, 'FOR RENT'),
(16, 'Poschodový slnečný rodinný dom', 'Predávame vo výlučnom práve tento rodinný dom postavený z pálenej tehly. Rok výstavby nehnuteľnosti je 1998, kolaudačné rozhodnutie bolo vydané v roku 2000.', 'published', 289000, 798, 5, 1, 4, 1, 1, 'FOR SALE'),
(17, 'Dom', 'nebudem sa vyjadrovať', 'published', 680000, 855, 5, 2, 5, 1, 4, 'FOR SALE'),
(18, 'Nehnuteľnosť', 'ja neviem už čo by so m povedal teraz takto', 'published', 3685000, 556, 687, 987, 1, 1, 4, 'FOR SALE'),
(19, 'RD s pekným výhľadom a pozemkom', 'Popis nehnuteľnosti\r\n\r\nMaroš Vereš ... Zobraziť telefón\r\ne-mail: ... Zobraziť email\r\n\r\nV2 real estate ponúka na predaj Rodinný dom s výhľadom na mesto v tichej lokalite\r\n \r\nLokalita - Nitra\r\nČasť -  Zobor\r\nÚžitková plocha  - 260 m2\r\nPozemok - 863m2\r\n\r\n•	Dom sa nachádza vo vyhľadávanej časti Nitry a je možné ho rozdeliť aj na dve bytové jednotky.\r\n        Slnečný rožný pozemok vstup z dvoch strán.\r\n•	Dispozícia domu: \r\n        prízemie - Vstupná chodba, kuchyňa s jedálňou, špajza, obývačka s východom na terasu, pracovňa, toaleta, \r\n        poschodie - chodba, štyri samostatné izby, priestranná kúpeľňa s toaletou\r\n        suterén - miestnosť s práčovňou, toaleta, dve samostatné väčšie miestnosti z jednej je východ do záhrady\r\n•	garáž, parkovanie vo dvore, všetky inžinierske siete voda, plyn, kanalizácia, el.\r\n•	dom je postavený z tehly, má plastové okná ktoré boli vymenené cca v roku 2015, plynový kotol, kolaudácia bola v r.1991\r\n•	MHD 1min, obchod 5min, školy, škôlky, v blízkosti les a cyklotrasy', 'published', 279000, 863, 6, 2, 4, 1, 6, 'FOR SALE');

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `locations`
--

CREATE TABLE `locations` (
  `ID_location` int(11) NOT NULL,
  `name` varchar(45) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Sťahujem dáta pre tabuľku `locations`
--

INSERT INTO `locations` (`ID_location`, `name`) VALUES
(1, 'Okres Nitra'),
(2, 'Okres Senec'),
(4, 'Mesto Nitra'),
(5, 'Okres Komárno'),
(6, 'Mesto Bratislava'),
(7, 'Okres Trnava'),
(8, 'Imeľ');

-- --------------------------------------------------------

--
-- Štruktúra tabuľky pre tabuľku `photos`
--

CREATE TABLE `photos` (
  `ID_photo` int(11) NOT NULL,
  `path` varchar(255) NOT NULL,
  `ID_estate` int(11) NOT NULL,
  `is_main` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Sťahujem dáta pre tabuľku `photos`
--

INSERT INTO `photos` (`ID_photo`, `path`, `ID_estate`, `is_main`) VALUES
(40, 'uploads/estate_1780995969_6a27d78146467.jpg', 12, 0),
(41, 'uploads/estate_1780995969_6a27d78146d17.jpg', 12, 0),
(43, 'uploads/estate_1780996075_6a27d7ebce4de.jpg', 12, 0),
(44, 'uploads/estate_1780996075_6a27d7ebcedb5.jpg', 12, 0),
(45, 'uploads/estate_1780996075_6a27d7ebcfbf6.jpg', 12, 0),
(46, 'uploads/estate_1781002516_6a27f1147e1fd.jpg', 13, 0),
(47, 'uploads/estate_1781002516_6a27f1147e9f0.jpg', 13, 0),
(48, 'uploads/estate_1781002516_6a27f1147f918.png', 13, 0),
(49, 'uploads/estate_1781002565_6a27f145bc225.jpg', 14, 0),
(50, 'uploads/estate_1781002565_6a27f145bca18.jpg', 14, 0),
(51, 'uploads/estate_1781002565_6a27f145bd942.png', 14, 0),
(58, 'uploads/estate_1781012012_6a28162c52fda.webp', 16, 1),
(59, 'uploads/estate_1781024024_6a28451852d11.webp', 17, 1),
(60, 'uploads/estate_1781102048_6a2975e07da44.jpg', 18, 1),
(61, 'uploads/estate_1781102407_6a297747f0f69.jpg', 14, 1),
(62, 'uploads/estate_1781102431_6a29775fb6879.jpg', 1, 1),
(63, 'uploads/estate_1781102459_6a29777bba2a2.webp', 12, 1),
(64, 'uploads/estate_1781102737_6a29789138c32.webp', 13, 1),
(65, 'uploads/estate_1781127263_6a29d85f1f3e2.webp', 19, 0),
(66, 'uploads/estate_1781127263_6a29d85f1fbd9.webp', 19, 1),
(67, 'uploads/estate_1781127263_6a29d85f20c42.webp', 19, 0),
(68, 'uploads/estate_1781127263_6a29d85f214f6.webp', 19, 0),
(69, 'uploads/estate_1781127263_6a29d85f21afb.webp', 19, 0),
(70, 'uploads/estate_1781127263_6a29d85f222e1.webp', 19, 0),
(71, 'uploads/estate_1781127263_6a29d85f22ae9.webp', 19, 0),
(72, 'uploads/estate_1781127263_6a29d85f237f4.webp', 19, 0),
(73, 'uploads/estate_1781127263_6a29d85f23fad.webp', 19, 0),
(74, 'uploads/estate_1781127263_6a29d85f24834.webp', 19, 0),
(75, 'uploads/estate_1781127263_6a29d85f2508f.webp', 19, 0),
(76, 'uploads/estate_1781127263_6a29d85f2583d.webp', 19, 0),
(77, 'uploads/estate_1781127263_6a29d85f25fd5.webp', 19, 0),
(78, 'uploads/estate_1781127263_6a29d85f267a7.webp', 19, 0),
(79, 'uploads/estate_1781127263_6a29d85f26f4f.webp', 19, 0),
(80, 'uploads/estate_1781127263_6a29d85f276da.webp', 19, 0);

--
-- Kľúče pre exportované tabuľky
--

--
-- Indexy pre tabuľku `agents`
--
ALTER TABLE `agents`
  ADD PRIMARY KEY (`ID_user`),
  ADD UNIQUE KEY `email_UNIQUE` (`email`);

--
-- Indexy pre tabuľku `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`ID_category`),
  ADD UNIQUE KEY `name_UNIQUE` (`name`);

--
-- Indexy pre tabuľku `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`ID_contact`),
  ADD UNIQUE KEY `ID_contact_UNIQUE` (`ID_contact`);

--
-- Indexy pre tabuľku `estates`
--
ALTER TABLE `estates`
  ADD PRIMARY KEY (`ID_estate`),
  ADD KEY `fk_estates_locations1_idx` (`ID_location`),
  ADD KEY `fk_estates_categories1_idx` (`ID_category`),
  ADD KEY `fk_estates_users1_idx` (`ID_agent`);

--
-- Indexy pre tabuľku `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`ID_location`);

--
-- Indexy pre tabuľku `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`ID_photo`),
  ADD KEY `fk_photos_estates_idx` (`ID_estate`);

--
-- AUTO_INCREMENT pre exportované tabuľky
--

--
-- AUTO_INCREMENT pre tabuľku `agents`
--
ALTER TABLE `agents`
  MODIFY `ID_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pre tabuľku `categories`
--
ALTER TABLE `categories`
  MODIFY `ID_category` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT pre tabuľku `contacts`
--
ALTER TABLE `contacts`
  MODIFY `ID_contact` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pre tabuľku `estates`
--
ALTER TABLE `estates`
  MODIFY `ID_estate` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pre tabuľku `locations`
--
ALTER TABLE `locations`
  MODIFY `ID_location` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pre tabuľku `photos`
--
ALTER TABLE `photos`
  MODIFY `ID_photo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- Obmedzenie pre exportované tabuľky
--

--
-- Obmedzenie pre tabuľku `estates`
--
ALTER TABLE `estates`
  ADD CONSTRAINT `fk_estates_categories1` FOREIGN KEY (`ID_category`) REFERENCES `categories` (`ID_category`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_estates_locations1` FOREIGN KEY (`ID_location`) REFERENCES `locations` (`ID_location`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_estates_users1` FOREIGN KEY (`ID_agent`) REFERENCES `agents` (`ID_user`) ON UPDATE CASCADE;

--
-- Obmedzenie pre tabuľku `photos`
--
ALTER TABLE `photos`
  ADD CONSTRAINT `fk_photos_estates` FOREIGN KEY (`ID_estate`) REFERENCES `estates` (`ID_estate`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

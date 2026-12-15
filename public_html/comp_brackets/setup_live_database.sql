-- =====================================================
-- CATCH INVITATIONAL TOURNAMENT DATABASE SETUP
-- Live Database: catchjj-tn-35303030e735
-- =====================================================

-- Set character set and collation for proper Chinese character support
SET NAMES utf8mb4;
SET character_set_client = utf8mb4;
SET character_set_connection = utf8mb4;
SET character_set_results = utf8mb4;
SET collation_connection = utf8mb4_unicode_ci;

-- =====================================================
-- DROP EXISTING TABLES (if they exist)
-- =====================================================
DROP TABLE IF EXISTS `match_results`;
DROP TABLE IF EXISTS `tournament_matches`;
DROP TABLE IF EXISTS `tournament_divisions`;
DROP TABLE IF EXISTS `tournament_settings`;

-- =====================================================
-- CREATE TOURNAMENT DIVISIONS TABLE
-- =====================================================
CREATE TABLE `tournament_divisions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `division_key` varchar(100) NOT NULL,
  `name` varchar(200) NOT NULL,
  `age_group` varchar(50) NOT NULL,
  `weight_class` varchar(100) NOT NULL,
  `gender` varchar(20) NOT NULL,
  `belt_level` varchar(50) DEFAULT NULL,
  `competitor_count` int(11) DEFAULT 0,
  `bracket_type` enum('elimination','round_robin','best_of_3') NOT NULL DEFAULT 'elimination',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `division_key` (`division_key`),
  KEY `age_group` (`age_group`),
  KEY `weight_class` (`weight_class`),
  KEY `gender` (`gender`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CREATE TOURNAMENT MATCHES TABLE
-- =====================================================
CREATE TABLE `tournament_matches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `match_number` int(11) NOT NULL,
  `division_id` int(11) NOT NULL,
  `division_name` varchar(200) NOT NULL,
  `round_type` varchar(100) NOT NULL,
  `competitor1` varchar(200) NOT NULL,
  `competitor2` varchar(200) NOT NULL,
  `winner` varchar(200) DEFAULT NULL,
  `status` enum('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
  `start_time` time NOT NULL,
  `duration_minutes` int(11) NOT NULL DEFAULT 5,
  `match_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `match_number` (`match_number`),
  KEY `division_id` (`division_id`),
  KEY `status` (`status`),
  KEY `start_time` (`start_time`),
  CONSTRAINT `tournament_matches_ibfk_1` FOREIGN KEY (`division_id`) REFERENCES `tournament_divisions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CREATE MATCH RESULTS TABLE
-- =====================================================
CREATE TABLE `match_results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `match_id` int(11) NOT NULL,
  `final_winner` varchar(200) DEFAULT NULL,
  `round1_winner` varchar(200) DEFAULT NULL,
  `round2_winner` varchar(200) DEFAULT NULL,
  `round3_winner` varchar(200) DEFAULT NULL,
  `round1_duration` int(11) DEFAULT NULL,
  `round2_duration` int(11) DEFAULT NULL,
  `round3_duration` int(11) DEFAULT NULL,
  `total_duration` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `match_id` (`match_id`),
  CONSTRAINT `match_results_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `tournament_matches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CREATE TOURNAMENT SETTINGS TABLE
-- =====================================================
CREATE TABLE `tournament_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INSERT TOURNAMENT DIVISIONS
-- =====================================================
INSERT INTO `tournament_divisions` (`division_key`, `name`, `age_group`, `weight_class`, `gender`, `belt_level`, `competitor_count`, `bracket_type`) VALUES
-- Kid 2 Divisions
('kid2-light-feather-male', 'KID 2 - LIGHT FEATHER - Male', 'Kid 2', 'LIGHT FEATHER (~22.7kg)', 'Male', 'White', 2, 'best_of_3'),
('kid2-light-feather-female', 'KID 2 - LIGHT FEATHER - Female', 'Kid 2', 'LIGHT FEATHER (~22.7kg)', 'Female', 'White', 2, 'best_of_3'),
('kid2-feather-male', 'KID 2 - FEATHER - Male', 'Kid 2', 'FEATHER (~27.2kg)', 'Male', 'White', 5, 'elimination'),
('kid2-feather-female', 'KID 2 - FEATHER - Female', 'Kid 2', 'FEATHER (~27.2kg)', 'Female', 'White', 3, 'round_robin'),

-- Kid 3 Divisions
('kid3-rooster-female', 'KID 3 - ROOSTER - Female', 'Kid 3', 'ROOSTER (~22.7kg)', 'Female', 'White', 2, 'best_of_3'),
('kid3-light-feather-female', 'KID 3 - LIGHT FEATHER - Female', 'Kid 3', 'LIGHT FEATHER (~27.2kg)', 'Female', 'White', 3, 'round_robin'),
('kid3-feather-male', 'KID 3 - FEATHER - Male', 'Kid 3', 'FEATHER (~31.8kg)', 'Male', 'White', 7, 'elimination'),
('kid3-feather-grey-male', 'KID 3 - FEATHER - Grey - Male', 'Kid 3', 'FEATHER (~31.8kg)', 'Male', 'Grey', 3, 'round_robin'),
('kid3-light-female', 'KID 3 - LIGHT - Female', 'Kid 3', 'LIGHT (~36.3kg)', 'Female', 'White', 2, 'best_of_3'),

-- Kid 4 Divisions
('kid4-rooster-grey-female', 'KID 4 - ROOSTER - Grey - Female', 'Kid 4', 'ROOSTER (~27.2kg)', 'Female', 'Grey', 3, 'round_robin'),
('kid4-light-feather-female', 'KID 4 - LIGHT FEATHER - White - Female', 'Kid 4', 'LIGHT FEATHER (~31.8kg)', 'Female', 'White', 2, 'best_of_3'),
('kid4-light-feather-grey-male', 'KID 4 - LIGHT FEATHER - Grey - Male', 'Kid 4', 'LIGHT FEATHER (~31.8kg)', 'Male', 'Grey', 2, 'best_of_3'),
('kid4-feather-female', 'KID 4 - FEATHER - White - Female', 'Kid 4', 'FEATHER (~36.3kg)', 'Female', 'White', 2, 'best_of_3'),
('kid4-light-grey-male', 'KID 4 - LIGHT - Grey - Male', 'Kid 4', 'LIGHT (~40.8kg)', 'Male', 'Grey', 3, 'round_robin'),
('kid4-light-grey-female', 'KID 4 - LIGHT - Grey - Female', 'Kid 4', 'LIGHT (~40.8kg)', 'Female', 'Grey', 2, 'best_of_3'),

-- Kid 5 Divisions
('kid5-light-feather-female', 'KID 5 - LIGHT FEATHER - White - Female', 'Kid 5', 'LIGHT FEATHER (~37.6kg)', 'Female', 'White', 2, 'best_of_3'),
('kid5-feather-grey-male', 'KID 5 - FEATHER - Grey - Male', 'Kid 5', 'FEATHER (~44.0kg)', 'Male', 'Grey', 5, 'elimination'),
('kid5-feather-grey-female', 'KID 5 - FEATHER - Grey - Female', 'Kid 5', 'FEATHER (~44.0kg)', 'Female', 'Grey', 2, 'best_of_3'),
('kid5-middle-female', 'KID 5 - MIDDLE - White - Female', 'Kid 5', 'MIDDLE (~56.7kg)', 'Female', 'White', 2, 'best_of_3'),
('kid5-middle-grey-male', 'KID 5 - MIDDLE - Grey - Male', 'Kid 5', 'MIDDLE (~56.7kg)', 'Male', 'Grey', 4, 'elimination'),

-- Kid 6 & Juvenile Divisions
('kid6-feather-grey-female', 'KID 6 - FEATHER - Grey - Female', 'Kid 6', 'FEATHER (~57.2kg)', 'Female', 'Grey', 2, 'best_of_3'),
('juvenile-feather-female', 'JUVENILE - FEATHER - White - Female', 'Juvenile', 'FEATHER (~59.0kg)', 'Female', 'White', 2, 'best_of_3'),

-- Adult & Master Divisions
('adult-rooster-male', 'ADULT - ROOSTER - White - Male', 'Adult', 'ROOSTER (~57.6kg)', 'Male', 'White', 2, 'best_of_3'),
('adult-light-feather-male', 'ADULT - LIGHT FEATHER - White - Male', 'Adult', 'LIGHT FEATHER (~64.0kg)', 'Male', 'White', 2, 'best_of_3'),
('adult-feather-male', 'ADULT - FEATHER - White - Male', 'Adult', 'FEATHER (~70.0kg)', 'Male', 'White', 5, 'elimination'),
('adult-middle-male', 'ADULT - MIDDLE - White - Male', 'Adult', 'MIDDLE (~82.1kg)', 'Male', 'White', 3, 'round_robin'),
('master30-middle-male', 'MASTER 30 - MIDDLE - White - Male', 'Master 30', 'MIDDLE (~82.1kg)', 'Male', 'White', 2, 'best_of_3'),
('master36-light-male', 'MASTER 36 - LIGHT - Blue - Male', 'Master 36', 'LIGHT (~76.0kg)', 'Male', 'Blue', 2, 'best_of_3');

-- =====================================================
-- INSERT TOURNAMENT MATCHES
-- =====================================================
INSERT INTO `tournament_matches` (`match_number`, `start_time`, `division_id`, `division_name`, `round_type`, `competitor1`, `competitor2`, `duration_minutes`) VALUES
-- Match 1-10
(1, '11:00:00', 1, 'KID 2 - LIGHT FEATHER - Male', 'Best of 3 Series', 'Game Lin', 'Ian Yang', 2),
(2, '11:02:00', 2, 'KID 2 - LIGHT FEATHER - Female', 'Best of 3 Series', 'Emma Huang', 'YuShi Tsai', 2),
(3, '11:04:00', 3, 'KID 2 - FEATHER - Male', 'Play-in Match', 'Felix Wu', 'Louie Lee', 2),
(4, '11:06:00', 4, 'KID 2 - FEATHER - Female', 'Round Robin', 'Jia Chen', 'Sol Cristina Li', 2),
(5, '11:08:00', 5, 'KID 3 - ROOSTER - Female', 'Best of 3 Series', 'Melody Lin', 'Jin Yang', 3),
(6, '11:11:00', 6, 'KID 3 - LIGHT FEATHER - Female', 'Round Robin', 'Zosia Kuo', 'Julia Lai', 3),
(7, '11:14:00', 1, 'KID 2 - LIGHT FEATHER - Male', 'Best of 3 Series', 'Game Lin', 'Ian Yang', 2),
(8, '11:16:00', 7, 'KID 3 - FEATHER - Male', 'Quarter-Final', 'Isaac CHO', '宇松 Eason 吳 Wu', 3),
(9, '11:19:00', 2, 'KID 2 - LIGHT FEATHER - Female', 'Best of 3 Series', 'Emma Huang', 'YuShi Tsai', 2),
(10, '11:21:00', 8, 'KID 3 - FEATHER - Grey - Male', 'Round Robin', 'SAKUTARO MIZUGUCHI', 'Uriel Velasco Wu', 3),

-- Match 11-20
(11, '11:24:00', 3, 'KID 2 - FEATHER - Male', 'Semi-Final', 'Ray Chen', '(Winner of Match 3)', 2),
(12, '11:26:00', 5, 'KID 3 - ROOSTER - Female', 'Best of 3 Series', 'Melody Lin', 'Jin Yang', 3),
(13, '11:29:00', 4, 'KID 2 - FEATHER - Female', 'Round Robin', 'Sol Cristina Li', 'Nina Liu', 2),
(14, '11:31:00', 7, 'KID 3 - FEATHER - Male', 'Quarter-Final', 'Tao Lin', 'Bryan Zhuāng', 3),
(15, '11:34:00', 9, 'KID 3 - LIGHT - Female', 'Best of 3 Series', 'Rania Bosch', 'Rose Kelley', 3),
(16, '11:37:00', 6, 'KID 3 - LIGHT FEATHER - Female', 'Round Robin', 'Julia Lai', 'Emma Liu', 3),
(17, '11:40:00', 3, 'KID 2 - FEATHER - Male', 'Semi-Final', 'Yi Chen', 'Ricky 黃', 2),
(18, '11:42:00', 8, 'KID 3 - FEATHER - Grey - Male', 'Round Robin', 'Uriel Velasco Wu', 'Ling Kai Wang', 3),
(19, '11:45:00', 10, 'KID 4 - ROOSTER - Grey - Female', 'Round Robin', 'Maja Maja', 'Keeva Pittman', 4),
(20, '11:49:00', 7, 'KID 3 - FEATHER - Male', 'Quarter-Final', 'Eero Burgos', 'Howard Wang', 3),

-- Match 21-30
(21, '11:52:00', 11, 'KID 4 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Astrid Huang', 'Jojo Tsai', 4),
(22, '11:56:00', 4, 'KID 2 - FEATHER - Female', 'Round Robin', 'Jia Chen', 'Nina Liu', 2),
(23, '11:58:00', 9, 'KID 3 - LIGHT - Female', 'Best of 3 Series', 'Rania Bosch', 'Rose Kelley', 3),
(24, '12:01:00', 12, 'KID 4 - LIGHT FEATHER - Grey - Male', 'Best of 3 Series', 'Skyler Bunt', 'Nolan Lavoy', 4),
(25, '12:05:00', 6, 'KID 3 - LIGHT FEATHER - Female', 'Round Robin', 'Zosia Kuo', 'Emma Liu', 3),
(26, '12:08:00', 1, 'KID 2 - LIGHT FEATHER - Male', 'Best of 3 Series', 'Game Lin', 'Ian Yang', 2),
(27, '12:10:00', 8, 'KID 3 - FEATHER - Grey - Male', 'Round Robin', 'SAKUTARO MIZUGUCHI', 'Ling Kai Wang', 3),
(28, '12:13:00', 7, 'KID 3 - FEATHER - Male', 'Semi-Final', 'Victor Liu', '(Winner of Match 20)', 3),
(29, '12:16:00', 13, 'KID 4 - FEATHER - White - Female', 'Best of 3 Series', 'Ariel Liu', 'Beverly Ma', 4),
(30, '12:20:00', 2, 'KID 2 - LIGHT FEATHER - Female', 'Best of 3 Series', 'Emma Huang', 'YuShi Tsai', 2),

-- Match 31-40
(31, '12:22:00', 10, 'KID 4 - ROOSTER - Grey - Female', 'Round Robin', 'Keeva Pittman', 'Linda Yu', 4),
(32, '12:26:00', 7, 'KID 3 - FEATHER - Male', 'Semi-Final', '(Winner of Match 8)', '(Winner of Match 14)', 3),
(33, '12:29:00', 11, 'KID 4 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Astrid Huang', 'Jojo Tsai', 4),
(34, '12:33:00', 5, 'KID 3 - ROOSTER - Female', 'Best of 3 Series', 'Melody Lin', 'Jin Yang', 3),
(35, '12:36:00', 14, 'KID 4 - LIGHT - Grey - Male', 'Round Robin', 'Even Buckley', 'Jacob Narimatsu Lennon', 4),
(36, '12:40:00', 3, 'KID 2 - FEATHER - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 2),
(37, '12:42:00', 12, 'KID 4 - LIGHT FEATHER - Grey - Male', 'Best of 3 Series', 'Skyler Bunt', 'Nolan Lavoy', 4),
(38, '12:46:00', 15, 'KID 4 - LIGHT - Grey - Female', 'Best of 3 Series', 'Tess Ku', 'Melody Wen', 4),
(39, '12:50:00', 9, 'KID 3 - LIGHT - Female', 'Best of 3 Series', 'Rania Bosch', 'Rose Kelley', 3),
(40, '12:53:00', 16, 'KID 5 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Bella Lai', 'Jocelyn Shen', 4),

-- Match 41-50
(41, '12:57:00', 13, 'KID 4 - FEATHER - White - Female', 'Best of 3 Series', 'Ariel Liu', 'Beverly Ma', 4),
(42, '13:01:00', 10, 'KID 4 - ROOSTER - Grey - Female', 'Round Robin', 'Maja Maja', 'Linda Yu', 4),
(43, '13:05:00', 17, 'KID 5 - FEATHER - Grey - Male', 'Play-in Match', 'Mae Kelley', 'Wolfgang Karloff Semande', 4),
(44, '13:09:00', 7, 'KID 3 - FEATHER - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 3),
(45, '13:12:00', 14, 'KID 4 - LIGHT - Grey - Male', 'Round Robin', 'Jacob Narimatsu Lennon', '靖希Lion 羅', 4),
(46, '13:16:00', 3, 'KID 2 - FEATHER - Male', 'Final', '(Winner of Match 11)', '(Winner of Match 17)', 2),
(47, '13:18:00', 18, 'KID 5 - FEATHER - Grey - Female', 'Best of 3 Series', 'Elise Hsu', 'Eris Autumn Semande', 4),
(48, '13:22:00', 11, 'KID 4 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Astrid Huang', 'Jojo Tsai', 4),
(49, '13:26:00', 19, 'KID 5 - MIDDLE - White - Female', 'Best of 3 Series', 'Eirian Burgos', 'Marín Kelley', 4),
(50, '13:30:00', 12, 'KID 4 - LIGHT FEATHER - Grey - Male', 'Best of 3 Series', 'Skyler Bunt', 'Nolan Lavoy', 4),

-- Match 51-60
(51, '13:34:00', 20, 'KID 5 - MIDDLE - Grey - Male', 'Semi-Final', 'Elijah Bunt', 'Oscar Wen', 4),
(52, '13:38:00', 15, 'KID 4 - LIGHT - Grey - Female', 'Best of 3 Series', 'Tess Ku', 'Melody Wen', 4),
(53, '13:42:00', 17, 'KID 5 - FEATHER - Grey - Male', 'Semi-Final', 'Yu -Chen Li', '(Winner of Match 43)', 4),
(54, '13:46:00', 14, 'KID 4 - LIGHT - Grey - Male', 'Round Robin', 'Even Buckley', '靖希Lion 羅', 4),
(55, '13:50:00', 16, 'KID 5 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Bella Lai', 'Jocelyn Shen', 4),
(56, '13:54:00', 21, 'KID 6 - FEATHER - Grey - Female', 'Best of 3 Series', 'Maia Walker-Chen', 'Roxie Weng', 5),
(57, '13:59:00', 7, 'KID 3 - FEATHER - Male', 'Final', '(Winner of Match 28)', '(Winner of Match 32)', 3),
(58, '14:02:00', 20, 'KID 5 - MIDDLE - Grey - Male', 'Semi-Final', 'Adrian Lavoy', 'Charlie Walker-Chen', 4),
(59, '14:06:00', 13, 'KID 4 - FEATHER - White - Female', 'Best of 3 Series', 'Ariel Liu', 'Beverly Ma', 4),
(60, '14:10:00', 22, 'JUVENILE - FEATHER - White - Female', 'Best of 3 Series', '佳玟 郭', '思妤 陳', 5),

-- Match 61-70
(61, '14:15:00', 17, 'KID 5 - FEATHER - Grey - Male', 'Semi-Final', 'Neptune Kipper', 'Alistair Lawrence', 4),
(62, '14:19:00', 18, 'KID 5 - FEATHER - Grey - Female', 'Best of 3 Series', 'Elise Hsu', 'Eris Autumn Semande', 4),
(63, '14:23:00', 23, 'ADULT - ROOSTER - White - Male', 'Best of 3 Series', '建正 張簡', '博堯 詹', 5),
(64, '14:28:00', 19, 'KID 5 - MIDDLE - White - Female', 'Best of 3 Series', 'Eirian Burgos', 'Marín Kelley', 4),
(65, '14:33:00', 24, 'ADULT - LIGHT FEATHER - White - Male', 'Best of 3 Series', '彥碩 陳', '黃丞佑 黃', 5),
(66, '14:37:00', 15, 'KID 4 - LIGHT - Grey - Female', 'Best of 3 Series', 'Tess Ku', 'Melody Wen', 4),
(67, '14:41:00', 25, 'ADULT - FEATHER - White - Male', 'Play-in Match', '宗琦 陳', '鼎絨 黃', 5),
(68, '14:46:00', 16, 'KID 5 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Bella Lai', 'Jocelyn Shen', 4),
(69, '14:50:00', 20, 'KID 5 - MIDDLE - Grey - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 4),
(70, '14:54:00', 26, 'ADULT - MIDDLE - White - Male', 'Round Robin', 'Ian Chan', 'Yu-Chen Liu', 5),

-- Match 71-80
(71, '14:59:00', 21, 'KID 6 - FEATHER - Grey - Female', 'Best of 3 Series', 'Maia Walker-Chen', 'Roxie Weng', 5),
(72, '15:04:00', 27, 'MASTER 30 - MIDDLE - White - Male', 'Best of 3 Series', '廣義 Brody', '冠廷 劉', 5),
(73, '15:09:00', 17, 'KID 5 - FEATHER - Grey - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 4),
(74, '15:13:00', 22, 'JUVENILE - FEATHER - White - Female', 'Best of 3 Series', '佳玟 郭', '思妤 陳', 5),
(75, '15:18:00', 28, 'MASTER 36 - LIGHT - Blue - Male', 'Best of 3 Series', 'Philip Ma', '啟修 洪', 5),
(76, '15:23:00', 18, 'KID 5 - FEATHER - Grey - Female', 'Best of 3 Series', 'Elise Hsu', 'Eris Autumn Semande', 4),
(77, '15:27:00', 25, 'ADULT - FEATHER - White - Male', 'Semi-Final', 'Monk Ho', '(Winner of Match 67)', 5),
(78, '15:32:00', 23, 'ADULT - ROOSTER - White - Male', 'Best of 3 Series', '建正 張簡', '博堯 詹', 5),
(79, '15:37:00', 19, 'KID 5 - MIDDLE - White - Female', 'Best of 3 Series', 'Eirian Burgos', 'Marín Kelley', 4),
(80, '15:42:00', 24, 'ADULT - LIGHT FEATHER - White - Male', 'Best of 3 Series', '彥碩 陳', '黃丞佑 黃', 5),

-- Match 81-95
(81, '15:46:00', 25, 'ADULT - FEATHER - White - Male', 'Semi-Final', 'Loren Li', 'Brian Liu', 5),
(82, '15:51:00', 20, 'KID 5 - MIDDLE - Grey - Male', 'Final', '(Winner of Match 51)', '(Winner of Match 58)', 4),
(83, '15:55:00', 26, 'ADULT - MIDDLE - White - Male', 'Round Robin', 'Yu-Chen Liu', '陳 登宜', 5),
(84, '16:00:00', 27, 'MASTER 30 - MIDDLE - White - Male', 'Best of 3 Series', '廣義 Brody', '冠廷 劉', 5),
(85, '16:05:00', 21, 'KID 6 - FEATHER - Grey - Female', 'Best of 3 Series', 'Maia Walker-Chen', 'Roxie Weng', 5),
(86, '16:10:00', 17, 'KID 5 - FEATHER - Grey - Male', 'Final', '(Winner of Match 53)', '(Winner of Match 61)', 4),
(87, '16:14:00', 28, 'MASTER 36 - LIGHT - Blue - Male', 'Best of 3 Series', 'Philip Ma', '啟修 洪', 5),
(88, '16:19:00', 22, 'JUVENILE - FEATHER - White - Female', 'Best of 3 Series', '佳玟 郭', '思妤 陳', 5),
(89, '16:24:00', 26, 'ADULT - MIDDLE - White - Male', 'Round Robin', 'Ian Chan', '陳 登宜', 5),
(90, '16:29:00', 23, 'ADULT - ROOSTER - White - Male', 'Best of 3 Series', '建正 張簡', '博堯 詹', 5),
(91, '16:34:00', 25, 'ADULT - FEATHER - White - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 5),
(92, '16:39:00', 24, 'ADULT - LIGHT FEATHER - White - Male', 'Best of 3 Series', '彥碩 陳', '黃丞佑 黃', 5),
(93, '16:44:00', 27, 'MASTER 30 - MIDDLE - White - Male', 'Best of 3 Series', '廣義 Brody', '冠廷 劉', 5),
(94, '16:49:00', 28, 'MASTER 36 - LIGHT - Blue - Male', 'Best of 3 Series', 'Philip Ma', '啟修 洪', 5),
(95, '16:54:00', 25, 'ADULT - FEATHER - White - Male', 'Final', '(Winner of Match 77)', '(Winner of Match 81)', 5);

-- =====================================================
-- INSERT TOURNAMENT SETTINGS
-- =====================================================
INSERT INTO `tournament_settings` (`setting_key`, `setting_value`, `description`) VALUES
('tournament_name', 'Catch Invitational 2024', 'Official tournament name'),
('tournament_date', '2024-01-20', 'Tournament date'),
('tournament_location', 'Catch Jiu Jitsu Academy', 'Tournament venue'),
('timezone', 'Asia/Taipei', 'Tournament timezone'),
('auto_advance', 'true', 'Automatically advance winners to next rounds'),
('best_of_3_required', 'true', 'Require Best of 3 series to be completed'),
('round_robin_points', '{"win": 3, "draw": 1, "loss": 0}', 'Point system for round robin matches'),
('match_duration_default', '5', 'Default match duration in minutes'),
('bracket_display_style', 'tree', 'Bracket display style (tree, list, grid)'),
('live_updates', 'true', 'Enable live match updates');

-- =====================================================
-- CREATE INDEXES FOR PERFORMANCE
-- =====================================================
CREATE INDEX `idx_matches_division_status` ON `tournament_matches` (`division_id`, `status`);
CREATE INDEX `idx_matches_start_time` ON `tournament_matches` (`start_time`);
CREATE INDEX `idx_matches_round_type` ON `tournament_matches` (`round_type`);
CREATE INDEX `idx_divisions_age_weight` ON `tournament_divisions` (`age_group`, `weight_class`, `gender`);

-- =====================================================
-- VERIFICATION QUERIES
-- =====================================================
-- Check table counts
SELECT 'tournament_divisions' as table_name, COUNT(*) as record_count FROM tournament_divisions
UNION ALL
SELECT 'tournament_matches' as table_name, COUNT(*) as record_count FROM tournament_matches
UNION ALL
SELECT 'tournament_settings' as table_name, COUNT(*) as record_count FROM tournament_settings;

-- Check sample data
SELECT 'Sample Divisions' as info, division_key, name, bracket_type FROM tournament_divisions LIMIT 5;
SELECT 'Sample Matches' as info, match_number, division_name, competitor1, competitor2, status FROM tournament_matches LIMIT 5;
SELECT 'Sample Settings' as info, setting_key, setting_value FROM tournament_settings LIMIT 5;

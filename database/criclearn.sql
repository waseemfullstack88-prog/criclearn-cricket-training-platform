-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: criclearn
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','$2y$10$QJLCS7NhsUlqOyaxgxy12.0HFIki55ucu0zHWQ1whLL4fdgfLC0Hy');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `content_modules`
--

DROP TABLE IF EXISTS `content_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `content_modules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `module_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `content_text` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `content_modules`
--

LOCK TABLES `content_modules` WRITE;
/*!40000 ALTER TABLE `content_modules` DISABLE KEYS */;
INSERT INTO `content_modules` VALUES (1,'rules','Introduction to the main rules of cricket.','Cricket is played between two teams of eleven players. One team bats while the other bowls and fields. The batting team tries to score runs, while the fielding team tries to take wickets and limit scoring.','2026-07-20 13:33:32'),(2,'rules','Overview of pitch and boundary measurements.','The cricket pitch is 22 yards long. Boundary sizes vary by venue, but official matches use marked boundaries suitable for the level of play.','2026-07-20 13:33:32'),(3,'rules','How runs are scored during a cricket match.','Runs can be scored by running between wickets, hitting boundaries, or receiving extras such as wides, no-balls, byes, and leg byes.','2026-07-20 13:33:32'),(4,'rules','Common ways a batter can be dismissed.','A batter can be out bowled, caught, run out, stumped, lbw, hit wicket, or through several less common methods defined by the laws of cricket.','2026-07-20 13:33:32'),(5,'rules','Difference between Test, ODI, and T20 cricket.','Test cricket is played over multiple days, ODI cricket uses 50 overs per side, and T20 cricket uses 20 overs per side. Each format requires different tactics and tempo.','2026-07-20 13:33:32');
/*!40000 ALTER TABLE `content_modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `players`
--

DROP TABLE IF EXISTS `players`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `players` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_name` varchar(100) NOT NULL,
  `country` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `signature_shot_youtube_url` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `players`
--

LOCK TABLES `players` WRITE;
/*!40000 ALTER TABLE `players` DISABLE KEYS */;
INSERT INTO `players` (`id`, `player_name`, `country`, `description`, `signature_shot_youtube_url`, `created_at`) VALUES (1,'Babar Azam','Pakistan','Top-order batter known for timing, cover drives, and consistency across formats.','https://www.youtube.com/embed/Kwu1yIC-ssg','2026-07-20 13:33:32'),(2,'Virat Kohli','India','Modern batting great known for chasing totals, fitness, and wristy stroke play.','https://www.youtube.com/embed/p6E9R9qv1No','2026-07-20 13:33:32'),(3,'Ben Stokes','England','All-rounder known for aggressive batting, match-winning spells, and high-pressure performances.','https://www.youtube.com/embed/O6k3M0QdL54','2026-07-20 13:33:32'),(4,'Steve Smith','Australia','Unorthodox batting master class renowned for precision footwork, eccentric leaves, and run-scoring consistency.','https://www.youtube.com/embed/PjRk9c5XwD8','2026-07-21 14:41:00'),(5,'Shaheen Afridi','Pakistan','Left-arm fast bowler famous for steep bounce, rapid pace, and lethal inswinging yorkers.','https://www.youtube.com/embed/z4y5P7241m0','2026-07-21 14:41:00');
/*!40000 ALTER TABLE `players` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `player_techniques`
--

DROP TABLE IF EXISTS `player_techniques`;
CREATE TABLE `player_techniques` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) NOT NULL,
  `technique_name` varchar(255) NOT NULL,
  `explanation` text NOT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `player_id` (`player_id`),
  CONSTRAINT `fk_player_techniques_player` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `player_techniques`
--

LOCK TABLES `player_techniques` WRITE;
INSERT INTO `player_techniques` (`id`, `player_id`, `technique_name`, `explanation`, `video_url`, `display_order`) VALUES
(1,1,'Cover Drive','Famous for his world-class cover drive, impeccable head positioning, and smooth wrist timing across all formats.','https://www.youtube.com/embed/Kwu1yIC-ssg',1),
(2,2,'Wristy Flick','Renowned for masterful run-chases, aggressive wristy flick shots, and peak athletic fitness on the field.','https://www.youtube.com/embed/p6E9R9qv1No',1),
(3,3,'Power Hitting','All-rounder known for aggressive batting, match-winning spells, and high-pressure performances.','https://www.youtube.com/embed/O6k3M0QdL54',1),
(4,4,'Shuffle & Flick','Shuffling across the stumps before delivery to flick balls from outside off-stump cleanly through the leg-side.','https://www.youtube.com/embed/PjRk9c5XwD8',1),
(5,4,'Unorthodox Off-Side Cut','Masterful cut shot played by stepping back and using strong wrists to pierce gaps in the off-side field.','https://www.youtube.com/embed/PjRk9c5XwD8',2),
(6,5,'Inswinging Yorker','Bowled at high pace targeting the batsman\'s toes, swinging late into the right-hander.','https://www.youtube.com/embed/z4y5P7241m0',1),
(7,5,'Bouncer / Short Ball Spell','Steep rising delivery aimed at the helmet line to push the batsman on the back foot.','https://www.youtube.com/embed/z4y5P7241m0',2);
UNLOCK TABLES;

--
-- Table structure for table `quiz_questions`
--

DROP TABLE IF EXISTS `quiz_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `module_type` enum('rules','batting','bowling','fielding') NOT NULL,
  `question_text` text NOT NULL,
  `option_a` varchar(255) NOT NULL,
  `option_b` varchar(255) NOT NULL,
  `option_c` varchar(255) NOT NULL,
  `option_d` varchar(255) NOT NULL,
  `correct_option` char(1) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_questions`
--

LOCK TABLES `quiz_questions` WRITE;
/*!40000 ALTER TABLE `quiz_questions` DISABLE KEYS */;
INSERT INTO `quiz_questions` VALUES (1,'rules','How many players are usually in a cricket team on the field?','9','10','11','12','C'),(2,'rules','How long is a standard cricket pitch?','18 yards','20 yards','22 yards','24 yards','C'),(3,'rules','Which dismissal occurs when the ball hits the stumps after being bowled?','Caught','Bowled','Run out','Stumped','B'),(4,'rules','What is awarded when the bowler delivers the ball too wide for the batter to reach?','Bye','Leg bye','Wide','Four','C'),(5,'rules','What does LBW stand for?','Leg Before Wicket','Long Ball Wide','Left Bat Warning','Last Batter Wins','A'),(6,'batting','Which batting shot is commonly played through the covers?','Cover drive','Hook','Sweep','Glance','A'),(7,'batting','What should a batter watch closely as the bowler releases the ball?','The scoreboard','The ball','The umpire hat','The boundary rope','B'),(8,'batting','Which grip is commonly recommended for basic batting control?','Both hands apart on the blade','Hands together on the handle','One hand only','Holding the bat upside down','B'),(9,'batting','Which shot is usually played to a short ball around chest height?','Forward defense','Pull shot','Straight drive','Sweep','B'),(10,'batting','What is the main aim of defensive batting?','To hit every ball for six','To protect the wicket','To bowl faster','To change field positions','B'),(11,'bowling','What is line in bowling?','The speed of the ball','The direction of the ball toward the batter','The color of the seam','The number of overs','B'),(12,'bowling','What is length in bowling?','Where the ball pitches','How tall the bowler is','How long the bat is','The size of the boundary','A'),(13,'bowling','Which bowler usually relies most on pace?','Fast bowler','Off-spinner','Leg-spinner','Part-time spinner','A'),(14,'bowling','What is a yorker?','A very short ball','A full ball aimed near the batter feet','A high full toss','A ball outside the boundary','B'),(15,'bowling','What does a spin bowler try to make the ball do after pitching?','Stop completely','Turn sideways','Bounce twice before the crease','Become a wide automatically','B'),(16,'fielding','What is the main goal of fielding?','Score runs','Prevent runs and take catches','Choose the batting order','Repair the pitch','B'),(17,'fielding','Which fielding skill helps prevent quick singles?','Slow walking','Clean pickup and throw','Changing gloves','Ignoring the ball','B'),(18,'fielding','What should fielders do before the ball is hit?','Stay alert and ready','Turn away','Sit down','Leave the ground','A'),(19,'fielding','Which catch is taken close to the wicketkeeper or slips?','Close catch','Boundary catch','Crowd catch','Practice catch only','A'),(20,'fielding','Why is backing up important in fielding?','To stop overthrows','To bat twice','To replace the umpire','To delay the game','A');
/*!40000 ALTER TABLE `quiz_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_results`
--

DROP TABLE IF EXISTS `quiz_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `module_type` varchar(50) NOT NULL,
  `score` int(11) NOT NULL,
  `total_questions` int(11) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `quiz_results_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_results`
--

LOCK TABLES `quiz_results` WRITE;
/*!40000 ALTER TABLE `quiz_results` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_results` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `created_at`) VALUES (5,'Demo Student','student@example.com','$2y$10$7AYbB1eUyASXSx3bU.jxmeMWo8lLfowtsA0.h4goKKWfOwa2ZzP6S','2026-07-20 14:01:22');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `videos`
--

DROP TABLE IF EXISTS `videos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `videos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `module_type` enum('batting','bowling','fielding') NOT NULL,
  `title` varchar(200) NOT NULL,
  `youtube_url` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `videos`
--

LOCK TABLES `videos` WRITE;
/*!40000 ALTER TABLE `videos` DISABLE KEYS */;
INSERT INTO `videos` (`id`, `module_type`, `title`, `youtube_url`, `description`, `created_at`) VALUES (1,'batting','Batting Basics for Beginners','https://www.youtube.com/embed/vSL-gPMPVXI','Beginner batting stance, grip, and balance tutorial.','2026-07-20 13:33:32'),(2,'batting','Front Foot Drive Tutorial','https://www.youtube.com/embed/8f6Dbz9tQHk','Practice tips for playing a controlled front foot drive.','2026-07-20 13:33:32'),(3,'batting','Back Foot Shots Explained','https://www.youtube.com/embed/HkDqWgG2j8M','Overview of cuts, pulls, and back foot movement.','2026-07-20 13:33:32'),(4,'bowling','Fast Bowling Basics','https://www.youtube.com/embed/F5mKf5p9sZc','Run-up, action, release, and follow-through for fast bowlers.','2026-07-20 13:33:32'),(5,'bowling','Spin Bowling Fundamentals','https://www.youtube.com/embed/N3Aea0YCKvA','Basic off-spin and leg-spin bowling concepts.','2026-07-20 13:33:32'),(6,'bowling','Bowling Line and Length','https://www.youtube.com/embed/w0tKpHn3W5U','How bowlers control line and length to build pressure.','2026-07-20 13:33:32'),(7,'fielding','Cricket Fielding Drills','https://www.youtube.com/embed/UjWjR9H3QmM','Simple fielding drills for catching, throwing, and movement.','2026-07-20 13:33:32'),(8,'fielding','Catching Technique','https://www.youtube.com/embed/Y8R3uQ9xq2Q','Safe catching positions and hand placement.','2026-07-20 13:33:32'),(9,'fielding','Ground Fielding Skills','https://www.youtube.com/embed/sNnZrWkV5Zo','Stopping, picking up, and returning the ball quickly.','2026-07-20 13:33:32');
/*!40000 ALTER TABLE `videos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pitch_anatomy`
--

DROP TABLE IF EXISTS `pitch_anatomy`;
CREATE TABLE `pitch_anatomy` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `pitch_anatomy`
--

LOCK TABLES `pitch_anatomy` WRITE;
INSERT INTO `pitch_anatomy` (`id`, `title`, `description`, `image_path`) VALUES
(1,'The 22-Yard Pitch','The central strip measures 22 yards (20.12 meters) between wickets and 10 feet (3.05 meters) wide. Pitch surface conditions (green, dry, dusty) dictate bounce and spin.','/criclearn/assets/img/pitch_preview.png'),
(2,'Wickets & Stumps','Two sets of wooden wickets stand 22 yards apart. Each wicket is 9 inches wide and consists of 3 stumps (28 inches tall) topped with 2 wooden bails.','/criclearn/assets/img/rule_pitch.png'),
(3,'Popping & Return Creases','The popping crease is drawn 4 feet in front of the bowling crease. The bowler\'s front foot must land on or behind this line to avoid a No-Ball.','/criclearn/assets/img/rule_teams.png'),
(4,'Boundaries & Circles','The 30-yard inner circle regulates field placement restrictions in limited overs. Outfield boundaries range from 65 to 90 yards from the pitch center.','/criclearn/assets/img/rule_scoring.png'),
(5,'Pitch Width','10 ft (3.05 m) total width of prepared turf pitch area.','/criclearn/assets/img/fielding_preview.png'),
(6,'The Bowling Crease','Drawn in line with the stumps, measuring 8 feet 8 inches (2.64 meters) long. It defines the limits of the bowler\'s release alignment.','/criclearn/assets/img/pitch_preview.png'),
(7,'Return Creases','Drawn at right angles to the popping crease, extending 8 feet behind it. Bowlers must stay within these side lines to avoid a No-Ball.','/criclearn/assets/img/pitch_preview.png'),
(8,'The Sight Screen','Large boards positioned behind boundaries, painted white (for red balls) or black (for white balls) to help batters spot the ball clearly.','/criclearn/assets/img/pitch_preview.png');
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `attempt_count` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `password_reset_logs`
--
DROP TABLE IF EXISTS `password_reset_logs`;
CREATE TABLE `password_reset_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `event_type` varchar(50) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_password_reset_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `certificates`
--

DROP TABLE IF EXISTS `certificates`;
CREATE TABLE certificates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  module_type ENUM('rules','batting','bowling','fielding') NOT NULL,
  issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_cert (user_id, module_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `video_progress`
--

DROP TABLE IF EXISTS `video_progress`;
CREATE TABLE video_progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  video_id INT NOT NULL,
  watched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
  UNIQUE KEY unique_watch (user_id, video_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `fielding_positions`
--

DROP TABLE IF EXISTS `fielding_positions`;
CREATE TABLE fielding_positions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  position_name VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  x_coord INT NOT NULL,
  y_coord INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `fielding_positions`
--

LOCK TABLES `fielding_positions` WRITE;
INSERT INTO `fielding_positions` (`id`, `position_name`, `description`, `x_coord`, `y_coord`) VALUES
(1, 'Slip', 'Positioned behind the batsman on the off-side to catch edges off the bat or gloves.', 215, 155),
(2, 'Gully', 'Placed between slip and point to intercept thick outside edges or square cuts.', 180, 175),
(3, 'Point', 'Located square on the off-side to stop cuts, square drives, and quick singles.', 135, 210),
(4, 'Cover', 'Positioned on the off-side ahead of point to field cover drives and limit run scoring.', 145, 275),
(5, 'Mid-off', 'Placed on the off-side fairly close to the bowler to stop straight off-drives.', 210, 340),
(6, 'Mid-on', 'Positioned on the leg-side near the bowler to intercept straight leg-drives and on-shots.', 290, 340),
(7, 'Mid-wicket', 'Located on the leg-side between mid-on and square leg to field wristy flicks and mid-wicket hits.', 355, 280),
(8, 'Square Leg', 'Positioned square on the leg-side to field glance shots, pulls, and sweeps.', 365, 210),
(9, 'Fine Leg', 'Placed deep on the leg-side behind the stumps to field leg glances and hook shots.', 385, 95),
(10, 'Third Man', 'Positioned deep behind the slips on the off-side boundary to stop sliced cuts and late dabs.', 115, 95),
(11, 'Long-off', 'Located near the boundary straight down the off-side to prevent boundaries and save lofted drives.', 160, 430),
(12, 'Long-on', 'Placed near the boundary straight down the leg-side to catch lofted hits and save runs.', 340, 430);
UNLOCK TABLES;

--
-- Table structure for table `fielding_sets`
--

DROP TABLE IF EXISTS `fielding_set_positions`;
DROP TABLE IF EXISTS `fielding_sets`;

CREATE TABLE `fielding_sets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `set_name` VARCHAR(100) NOT NULL,
  `strategy_type` ENUM('Aggressive', 'Defensive', 'Balanced') NOT NULL DEFAULT 'Balanced',
  `bowling_type` ENUM('Fast', 'Spin', 'Any') NOT NULL DEFAULT 'Any',
  `recommended_overs` ENUM('Powerplay', 'Middle Overs', 'Death Overs', 'Test Match') NOT NULL DEFAULT 'Middle Overs',
  `best_against` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `fielding_set_positions`
--

CREATE TABLE `fielding_set_positions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fielding_set_id` INT NOT NULL,
  `player_number` INT NOT NULL,
  `position_name` VARCHAR(100) NOT NULL,
  `x_coord` INT NOT NULL,
  `y_coord` INT NOT NULL,
  CONSTRAINT `fk_fsp_fielding_set` FOREIGN KEY (`fielding_set_id`) REFERENCES `fielding_sets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `fielding_sets`
--

LOCK TABLES `fielding_sets` WRITE;
INSERT INTO `fielding_sets` (`id`, `set_name`, `strategy_type`, `bowling_type`, `recommended_overs`, `best_against`, `description`) VALUES
(1, 'Attacking Field', 'Aggressive', 'Fast', 'Test Match', 'Top-order batters early in innings', 'Heavy slip cordon and gully to squeeze new batters and catch outside edges. Minimal outfield protection to maximize wicket-taking pressure.'),
(2, 'Defensive Field', 'Defensive', 'Any', 'Death Overs', 'Aggressive hard-hitters trying to clear boundaries', 'Fielders placed on boundary ropes in major hit zones (Deep Mid-Wicket, Long-On, Long-Off, Deep Point, Deep Square Leg) with no close catchers.'),
(3, 'Powerplay Field', 'Balanced', 'Fast', 'Powerplay', 'Opening batters targeting 30-yard circle gaps', 'Strictly enforces 2 boundary catchers restriction during overs 1-6. Placed inside 30-yard circle to cut off quick singles and save boundaries.'),
(4, 'Death Overs Field', 'Defensive', 'Fast', 'Death Overs', 'Slog overs, ramp shots, and yorker bowling', 'Deep boundary protection at Long-On, Long-Off, Deep Mid-Wicket, Deep Point, and Deep Fine Leg to restrict boundary hits against yorkers and slower balls.'),
(5, 'Spin Bowling Field', 'Aggressive', 'Spin', 'Middle Overs', 'Right-handed batters vulnerable to off-spin turning in', 'Close-in catchers at Slip, Silly Point, and Short Leg with a Ring Field on the off-side to force batters into aerial mis-hits.'),
(6, 'Fast Bowling Field', 'Aggressive', 'Fast', 'Powerplay', 'Aggressive top-order batters against new ball movement', 'Dual slips, gully, and deep third man protection for pace bowlers attacking the off-stump channel with outswingers.'),
(7, 'Test Match Close Catching', 'Aggressive', 'Fast', 'Test Match', 'Batters struggling on turning or bouncy pitches', 'All-out attack field with 4 slips, gully, silly point, and short leg. Zero boundary sweepers to pressure batters into defensive errors.'),
(8, 'ODI Balanced Field', 'Balanced', 'Any', 'Middle Overs', 'Rotators of strike and accumulation batters', 'Standard 50-over middle overs ring field. 4 deep boundary catchers protecting major hitting zones while ring fielders contain singles.'),
(9, 'T20 Aggressive Field', 'Aggressive', 'Fast', 'Powerplay', 'Aggressive T20 openers looking to hit over the top early', 'Attacking T20 powerplay field with 1 slip, close-in point, and tight mid-off/mid-on to induce high mishits over the infield.'),
(10, 'New Batsman Field', 'Aggressive', 'Any', 'Test Match', 'Newly arrived batters who haven\'t set their eye in yet', 'Tight ring with 2 slips, short leg, and full pitched bowling alignment to force an early defensive error or close-in catch.');
UNLOCK TABLES;

--
-- Dumping data for table `fielding_set_positions`
--

LOCK TABLES `fielding_set_positions` WRITE;
INSERT INTO `fielding_set_positions` (`id`, `fielding_set_id`, `player_number`, `position_name`, `x_coord`, `y_coord`) VALUES
(1, 1, 1, 'Wicketkeeper', 250, 160),
(2, 1, 2, 'Bowler', 250, 305),
(3, 1, 3, '1st Slip', 228, 150),
(4, 1, 4, '2nd Slip', 210, 148),
(5, 1, 5, '3rd Slip', 192, 152),
(6, 1, 6, 'Gully', 175, 170),
(7, 1, 7, 'Point', 140, 210),
(8, 1, 8, 'Cover', 160, 270),
(9, 1, 9, 'Mid-Off', 210, 320),
(10, 1, 10, 'Mid-On', 290, 320),
(11, 1, 11, 'Short Leg', 280, 190),

(12, 2, 1, 'Wicketkeeper', 250, 150),
(13, 2, 2, 'Bowler', 250, 300),
(14, 2, 3, 'Deep Point', 100, 210),
(15, 2, 4, 'Deep Cover', 110, 310),
(16, 2, 5, 'Long-Off', 170, 435),
(17, 2, 6, 'Long-On', 330, 435),
(18, 2, 7, 'Deep Mid-Wicket', 410, 310),
(19, 2, 8, 'Deep Square Leg', 410, 210),
(20, 2, 9, 'Deep Fine Leg', 370, 85),
(21, 2, 10, 'Third Man', 130, 85),
(22, 2, 11, 'Inside Cover', 180, 260),

(23, 3, 1, 'Wicketkeeper', 250, 155),
(24, 3, 2, 'Bowler', 250, 310),
(25, 3, 3, '1st Slip', 220, 150),
(26, 3, 4, 'Point', 135, 210),
(27, 3, 5, 'Cover', 150, 270),
(28, 3, 6, 'Mid-Off', 210, 335),
(29, 3, 7, 'Mid-On', 290, 335),
(30, 3, 8, 'Mid-Wicket', 350, 270),
(31, 3, 9, 'Square Leg', 365, 210),
(32, 3, 10, 'Deep Third Man', 115, 85),
(33, 3, 11, 'Deep Fine Leg', 385, 85),

(34, 4, 1, 'Wicketkeeper', 250, 145),
(35, 4, 2, 'Bowler', 250, 315),
(36, 4, 3, 'Deep Third Man', 115, 80),
(37, 4, 4, 'Deep Point', 90, 210),
(38, 4, 5, 'Long-Off', 160, 440),
(39, 4, 6, 'Long-On', 340, 440),
(40, 4, 7, 'Deep Mid-Wicket', 410, 320),
(41, 4, 8, 'Deep Square Leg', 410, 190),
(42, 4, 9, 'Deep Fine Leg', 380, 80),
(43, 4, 10, 'Extra Cover', 160, 260),
(44, 4, 11, 'Mid-Wicket', 320, 270),

(45, 5, 1, 'Wicketkeeper', 250, 160),
(46, 5, 2, 'Bowler (Spinner)', 250, 300),
(47, 5, 3, 'Slip', 220, 155),
(48, 5, 4, 'Silly Point', 210, 195),
(49, 5, 5, 'Short Leg', 285, 195),
(50, 5, 6, 'Point', 140, 210),
(51, 5, 7, 'Cover', 160, 265),
(52, 5, 8, 'Mid-Off', 210, 330),
(53, 5, 9, 'Mid-On', 290, 330),
(54, 5, 10, 'Deep Mid-Wicket', 380, 300),
(55, 5, 11, 'Deep Cover', 110, 300),

(56, 6, 1, 'Wicketkeeper', 250, 155),
(57, 6, 2, 'Bowler (Pace)', 250, 310),
(58, 6, 3, '1st Slip', 220, 150),
(59, 6, 4, '2nd Slip', 200, 150),
(60, 6, 5, 'Gully', 175, 175),
(61, 6, 6, 'Point', 135, 210),
(62, 6, 7, 'Cover', 155, 275),
(63, 6, 8, 'Mid-Off', 210, 340),
(64, 6, 9, 'Mid-On', 290, 340),
(65, 6, 10, 'Deep Fine Leg', 380, 90),
(66, 6, 11, 'Deep Third Man', 115, 90),

(67, 7, 1, 'Wicketkeeper', 250, 160),
(68, 7, 2, 'Bowler', 250, 305),
(69, 7, 3, '1st Slip', 230, 145),
(70, 7, 4, '2nd Slip', 212, 143),
(71, 7, 5, '3rd Slip', 195, 145),
(72, 7, 6, '4th Slip', 178, 150),
(73, 7, 7, 'Gully', 160, 168),
(74, 7, 8, 'Silly Point', 215, 195),
(75, 7, 9, 'Short Leg', 285, 195),
(76, 7, 10, 'Mid-Off', 205, 330),
(77, 7, 11, 'Mid-On', 295, 330),

(78, 8, 1, 'Wicketkeeper', 250, 155),
(79, 8, 2, 'Bowler', 250, 305),
(80, 8, 3, 'Slip', 220, 155),
(81, 8, 4, 'Point', 140, 210),
(82, 8, 5, 'Cover', 155, 265),
(83, 8, 6, 'Mid-Off', 210, 330),
(84, 8, 7, 'Mid-On', 290, 330),
(85, 8, 8, 'Deep Mid-Wicket', 390, 320),
(86, 8, 9, 'Long-On', 340, 435),
(87, 8, 10, 'Deep Cover', 110, 320),
(88, 8, 11, 'Deep Fine Leg', 375, 90),

(89, 9, 1, 'Wicketkeeper', 250, 155),
(90, 9, 2, 'Bowler', 250, 310),
(91, 9, 3, '1st Slip', 220, 150),
(92, 9, 4, 'Backward Point', 150, 185),
(93, 9, 5, 'Point', 135, 220),
(94, 9, 6, 'Cover', 160, 275),
(95, 9, 7, 'Tight Mid-Off', 205, 325),
(96, 9, 8, 'Tight Mid-On', 295, 325),
(97, 9, 9, 'Mid-Wicket', 350, 270),
(98, 9, 10, 'Deep Fine Leg', 380, 85),
(99, 9, 11, 'Deep Third Man', 115, 85),

(100, 10, 1, 'Wicketkeeper', 250, 155),
(101, 10, 2, 'Bowler', 250, 305),
(102, 10, 3, '1st Slip', 225, 148),
(103, 10, 4, '2nd Slip', 205, 148),
(104, 10, 5, 'Short Leg', 285, 192),
(105, 10, 6, 'Point', 140, 210),
(106, 10, 7, 'Extra Cover', 155, 260),
(107, 10, 8, 'Mid-Off', 205, 325),
(108, 10, 9, 'Mid-On', 295, 325),
(109, 10, 10, 'Mid-Wicket', 350, 265),
(110, 10, 11, 'Fine Leg', 370, 110);
UNLOCK TABLES;

--
-- Table structure for table `forum_posts`
--

DROP TABLE IF EXISTS `forum_replies`;
DROP TABLE IF EXISTS `forum_posts`;

CREATE TABLE `forum_posts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `guest_name` VARCHAR(100) DEFAULT NULL,
  `module_type` ENUM('rules','batting','bowling','fielding') NOT NULL,
  `question_text` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_forum_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `forum_replies`
--

CREATE TABLE `forum_replies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `post_id` INT NOT NULL,
  `user_id` INT NULL,
  `admin_id` INT NULL,
  `guest_name` VARCHAR(100) DEFAULT NULL,
  `reply_text` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_forum_replies_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_forum_replies_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_forum_replies_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `bookmarks`
--

DROP TABLE IF EXISTS `bookmarks`;

CREATE TABLE `bookmarks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `item_type` ENUM('video','player') NOT NULL,
  `item_id` INT NOT NULL,
  `saved_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_bookmarks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_bookmark` (`user_id`, `item_type`, `item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-07-20 19:46:37

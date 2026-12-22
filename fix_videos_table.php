<?php
require 'config/db.php';

try {
    $pdo->exec("DROP TABLE IF EXISTS `videos`");

    $pdo->exec("CREATE TABLE `videos` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `module_type` enum('batting','bowling','fielding','rules') NOT NULL,
      `title` varchar(200) NOT NULL,
      `youtube_url` varchar(255) NOT NULL,
      `description` text DEFAULT NULL,
      `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
      `display_order` int(11) NOT NULL DEFAULT 0,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("INSERT INTO `videos` (`id`, `module_type`, `title`, `youtube_url`, `description`, `created_at`) VALUES 
    (1,'batting','Batting Basics for Beginners','https://www.youtube.com/embed/vSL-gPMPVXI','Beginner batting stance, grip, and balance tutorial.','2026-07-20 13:33:32'),
    (2,'batting','Front Foot Drive Tutorial','https://www.youtube.com/embed/8f6Dbz9tQHk','Practice tips for playing a controlled front foot drive.','2026-07-20 13:33:32'),
    (3,'batting','Back Foot Shots Explained','https://www.youtube.com/embed/HkDqWgG2j8M','Overview of cuts, pulls, and back foot movement.','2026-07-20 13:33:32'),
    (4,'bowling','Fast Bowling Basics','https://www.youtube.com/embed/F5mKf5p9sZc','Run-up, action, release, and follow-through for fast bowlers.','2026-07-20 13:33:32'),
    (5,'bowling','Spin Bowling Fundamentals','https://www.youtube.com/embed/N3Aea0YCKvA','Basic off-spin and leg-spin bowling concepts.','2026-07-20 13:33:32'),
    (6,'bowling','Bowling Line and Length','https://www.youtube.com/embed/w0tKpHn3W5U','How bowlers control line and length to build pressure.','2026-07-20 13:33:32'),
    (7,'fielding','Cricket Fielding Drills','https://www.youtube.com/embed/UjWjR9H3QmM','Simple fielding drills for catching, throwing, and movement.','2026-07-20 13:33:32'),
    (8,'fielding','Catching Technique','https://www.youtube.com/embed/Y8R3uQ9xq2Q','Safe catching positions and hand placement.','2026-07-20 13:33:32'),
    (9,'fielding','Ground Fielding Skills','https://www.youtube.com/embed/sNnZrWkV5Zo','Stopping, picking up, and returning the ball quickly.','2026-07-20 13:33:32')");

    echo "Successfully recreated and populated the videos table.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

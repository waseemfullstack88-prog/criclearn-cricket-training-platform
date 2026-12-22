<?php
function get_env_value(string $key, $default = null)
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $default;
    }

    return $value;
}

$host = get_env_value('DB_HOST', get_env_value('MYSQL_HOST', '127.0.0.1'));
$dbname = get_env_value('DB_NAME', get_env_value('MYSQL_DATABASE', 'criclearn'));
$username = get_env_value('DB_USER', get_env_value('MYSQL_USER', 'root'));
$password = get_env_value('DB_PASS', get_env_value('MYSQL_PASSWORD', ''));
$port = (int) get_env_value('DB_PORT', '3306');

if (empty($port)) {
    $port = 3306;
}

$pdo = null;
$lastException = null;

// First connect without selecting a database so the database can be created if needed.
$connectDsn = "mysql:host=$host;port=$port;charset=utf8mb4";

try {
    $pdo = new PDO(
        $connectDsn,
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $ex) {
    $lastException = $ex;
}

if (!$pdo) {
    throw $lastException;
}

try {
    if (!empty($dbname)) {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;");
        $pdo->exec("USE `$dbname`;");
    }

    // Reconnect using the selected database for the rest of the setup.
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Ensure core base tables exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `full_name` VARCHAR(100) NOT NULL,
      `email` VARCHAR(150) NOT NULL UNIQUE,
      `password` VARCHAR(255) NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `admins` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `username` VARCHAR(100) NOT NULL UNIQUE,
      `password` VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default admin if missing
    $checkAdmin = $pdo->query("SELECT COUNT(*) FROM `admins`")->fetchColumn();
    if ($checkAdmin == 0) {
        $stmtAdmin = $pdo->prepare("INSERT INTO `admins` (`id`, `username`, `password`) VALUES (1, 'admin', ?)");
        $stmtAdmin->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `players` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `player_name` VARCHAR(100) NOT NULL,
      `country` VARCHAR(100) DEFAULT NULL,
      `description` TEXT DEFAULT NULL,
      `signature_shot_youtube_url` VARCHAR(255) DEFAULT NULL,
      `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
      `display_order` INT NOT NULL DEFAULT 0,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `videos` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `module_type` ENUM('batting','bowling','fielding') NOT NULL,
      `title` VARCHAR(255) NOT NULL,
      `youtube_url` VARCHAR(255) DEFAULT NULL,
      `google_drive_id` VARCHAR(255) DEFAULT NULL,
      `thumbnail_url` VARCHAR(255) DEFAULT NULL,
      `description` TEXT DEFAULT NULL,
      `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
      `display_order` INT NOT NULL DEFAULT 0,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Add Google Drive columns if they don't exist
    $videosTableExists = $pdo->query("SHOW TABLES LIKE 'videos'")->fetch();
    if ($videosTableExists) {
        $hasGoogleDriveId = $pdo->query("SHOW COLUMNS FROM `videos` LIKE 'google_drive_id'")->fetch();
        if (!$hasGoogleDriveId) {
            $pdo->exec("ALTER TABLE `videos` ADD COLUMN `google_drive_id` VARCHAR(255) DEFAULT NULL AFTER `youtube_url`");
        }
        
        $hasThumbnailUrl = $pdo->query("SHOW COLUMNS FROM `videos` LIKE 'thumbnail_url'")->fetch();
        if (!$hasThumbnailUrl) {
            $pdo->exec("ALTER TABLE `videos` ADD COLUMN `thumbnail_url` VARCHAR(255) DEFAULT NULL AFTER `google_drive_id`");
        }
    }

    // Ensure rules table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `rules` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `title` VARCHAR(255) NOT NULL,
      `description` TEXT NOT NULL,
      `image_path` VARCHAR(255) DEFAULT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure default rules use unique images
    $pdo->exec("UPDATE rules SET image_path = '/criclearn/assets/img/rule_teams.png' WHERE title LIKE '%Teams%' OR id = 1");
    $pdo->exec("UPDATE rules SET image_path = '/criclearn/assets/img/rule_pitch.png' WHERE title LIKE '%Pitch%' OR id = 2");
    $pdo->exec("UPDATE rules SET image_path = '/criclearn/assets/img/rule_scoring.png' WHERE title LIKE '%Scoring%' OR id = 3");
    $pdo->exec("UPDATE rules SET image_path = '/criclearn/assets/img/rule_dismissal.png' WHERE title LIKE '%Dismissal%' OR id = 4");

    // Seed default rules if table is empty
    $checkRules = $pdo->query("SELECT COUNT(*) FROM rules")->fetchColumn();
    if ($checkRules == 0) {
        $stmtSeed = $pdo->prepare("INSERT INTO rules (title, description, image_path) VALUES (?, ?, ?)");
        $stmtSeed->execute([
            'Teams & Players',
            'Cricket is played between two teams of 11 players each. One team bats while the other bowls and fields to limit runs.',
            '/criclearn/assets/img/rule_teams.png'
        ]);
        $stmtSeed->execute([
            'Pitch & Crease Rules',
            'The pitch is 22 yards long with wooden wickets at both ends. Batters must keep their bat or foot grounded behind the popping crease.',
            '/criclearn/assets/img/rule_pitch.png'
        ]);
        $stmtSeed->execute([
            'Scoring & Boundaries',
            'Batters score runs by running between wickets or hitting the ball to the boundary line for 4 (ground boundary) or 6 runs (aerial boundary).',
            '/criclearn/assets/img/rule_scoring.png'
        ]);
        $stmtSeed->execute([
            'Methods of Dismissal',
            'A batter can be dismissed Bowled, Caught, LBW (Leg Before Wicket), Run Out, Stumped, or Hit Wicket per ICC rules.',
            '/criclearn/assets/img/rule_dismissal.png'
        ]);
    }

    // Ensure pitch_anatomy table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `pitch_anatomy` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `title` VARCHAR(255) NOT NULL,
      `description` TEXT NOT NULL,
      `image_path` VARCHAR(255) DEFAULT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default pitch anatomy cards individually if they do not exist
    $checkCardExists = $pdo->prepare("SELECT COUNT(*) FROM pitch_anatomy WHERE title = ?");
    $stmtASeed = $pdo->prepare("INSERT INTO pitch_anatomy (title, description, image_path) VALUES (?, ?, ?)");
    
    $defaultAnatomy = [
        [
            'The 22-Yard Pitch',
            'The central strip measures 22 yards (20.12 meters) between wickets and 10 feet (3.05 meters) wide. Pitch surface conditions (green, dry, dusty) dictate bounce and spin.',
            '/criclearn/assets/img/pitch_preview.png'
        ],
        [
            'Wickets & Stumps',
            'Two sets of wooden wickets stand 22 yards apart. Each wicket is 9 inches wide and consists of 3 stumps (28 inches tall) topped with 2 wooden bails.',
            '/criclearn/assets/img/rule_pitch.png'
        ],
        [
            'Popping & Return Creases',
            'The popping crease is drawn 4 feet in front of the bowling crease. The bowler\'s front foot must land on or behind this line to avoid a No-Ball.',
            '/criclearn/assets/img/rule_teams.png'
        ],
        [
            'Boundaries & Circles',
            'The 30-yard inner circle regulates field placement restrictions in limited overs. Outfield boundaries range from 65 to 90 yards from the pitch center.',
            '/criclearn/assets/img/rule_scoring.png'
        ],
        [
            'Pitch Width',
            '10 ft (3.05 m) total width of prepared turf pitch area.',
            '/criclearn/assets/img/fielding_preview.png'
        ],
        [
            'The Bowling Crease',
            'Drawn in line with the stumps, measuring 8 feet 8 inches (2.64 meters) long. It defines the limits of the bowler\'s release alignment.',
            '/criclearn/assets/img/pitch_preview.png'
        ],
        [
            'Return Creases',
            'Drawn at right angles to the popping crease, extending 8 feet behind it. Bowlers must stay within these side lines to avoid a No-Ball.',
            '/criclearn/assets/img/pitch_preview.png'
        ],
        [
            'The Sight Screen',
            'Large boards positioned behind boundaries, painted white (for red balls) or black (for white balls) to help batters spot the ball clearly.',
            '/criclearn/assets/img/pitch_preview.png'
        ]
    ];

    foreach ($defaultAnatomy as $card) {
        $checkCardExists->execute([$card[0]]);
        if ($checkCardExists->fetchColumn() == 0) {
            $stmtASeed->execute($card);
        }
    }

    // Ensure fielding_techniques table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `fielding_techniques` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `title` VARCHAR(255) NOT NULL,
      `category` VARCHAR(100) NOT NULL DEFAULT 'Ground Fielding',
      `difficulty_level` VARCHAR(50) NOT NULL DEFAULT 'Beginner',
      `description` TEXT NOT NULL,
      `image_path` VARCHAR(255) DEFAULT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure default fielding techniques use unique images
    $pdo->exec("UPDATE fielding_techniques SET image_path = '/criclearn/assets/img/fielding_high_catch.png' WHERE title LIKE '%High Cup%' OR id = 1");
    $pdo->exec("UPDATE fielding_techniques SET image_path = '/criclearn/assets/img/fielding_boundary_slide.png' WHERE title LIKE '%Sliding%' OR id = 2");
    $pdo->exec("UPDATE fielding_techniques SET image_path = '/criclearn/assets/img/fielding_preview.png' WHERE title LIKE '%Underarm%' OR id = 3");
    $pdo->exec("UPDATE fielding_techniques SET image_path = '/criclearn/assets/img/bowling_preview.png' WHERE title LIKE '%Wicketkeeping%' OR id = 4");

    // Seed default fielding techniques if table is empty
    $checkFielding = $pdo->query("SELECT COUNT(*) FROM fielding_techniques")->fetchColumn();
    if ($checkFielding == 0) {
        $stmtFSeed = $pdo->prepare("INSERT INTO fielding_techniques (title, category, difficulty_level, description, image_path) VALUES (?, ?, ?, ?, ?)");
        $stmtFSeed->execute([
            'High Cup Catching Technique',
            'Catching',
            'Beginner',
            'Position fingers in a soft cup shape near the eyes or chest. Cushion the ball upon contact to prevent drop-offs on high aerial hits.',
            '/criclearn/assets/img/fielding_high_catch.png'
        ]);
        $stmtFSeed->execute([
            'Sliding Boundary Cutoff',
            'Ground Fielding',
            'Intermediate',
            'Slide on the outer hip along the boundary ropes to intercept fast-moving ground balls and cleanly return to the keeper.',
            '/criclearn/assets/img/fielding_boundary_slide.png'
        ]);
        $stmtFSeed->execute([
            'Direct Hit Underarm Throw',
            'Throwing',
            'Advanced',
            'Swoop on the ball with one fluid motion and release an instinctual underarm flick at the stumps without standing up straight.',
            '/criclearn/assets/img/fielding_preview.png'
        ]);
        $stmtFSeed->execute([
            'Wicketkeeping Glove Work',
            'Wicketkeeping',
            'Advanced',
            'Stay low until the bowler releases, moving soft hands behind the line of seam to execute swift stumpings and catches.',
            '/criclearn/assets/img/bowling_preview.png'
        ]);
    }

    // Ensure batting_techniques table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `batting_techniques` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `title` VARCHAR(255) NOT NULL,
      `category` VARCHAR(100) NOT NULL DEFAULT 'Core Stroke',
      `difficulty_level` VARCHAR(50) NOT NULL DEFAULT 'Beginner',
      `description` TEXT NOT NULL,
      `image_path` VARCHAR(255) DEFAULT NULL,
      `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
      `display_order` INT NOT NULL DEFAULT 0,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default batting techniques if table is empty
    $checkBatting = $pdo->query("SELECT COUNT(*) FROM batting_techniques")->fetchColumn();
    if ($checkBatting == 0) {
        $stmtBSeed = $pdo->prepare("INSERT INTO batting_techniques (title, category, difficulty_level, description, image_path) VALUES (?, ?, ?, ?, ?)");
        $stmtBSeed->execute([
            'The Forward Defense',
            'Defensive',
            'Beginner',
            'Lean forward, keeping the bat close to the front pad. Essential for blocking good-length deliveries and protecting your wicket.',
            '/criclearn/assets/img/batting_preview.png'
        ]);
        $stmtBSeed->execute([
            'The Cover Drive',
            'Attacking',
            'Intermediate',
            'A classic stroke played through the covers with a full stride, timing the ball beautifully off the front foot.',
            '/criclearn/assets/img/batting_preview.png'
        ]);
    }

    // Ensure bowling_techniques table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `bowling_techniques` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `title` VARCHAR(255) NOT NULL,
      `category` VARCHAR(100) NOT NULL DEFAULT 'Pace',
      `difficulty_level` VARCHAR(50) NOT NULL DEFAULT 'Beginner',
      `description` TEXT NOT NULL,
      `image_path` VARCHAR(255) DEFAULT NULL,
      `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
      `display_order` INT NOT NULL DEFAULT 0,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default bowling techniques if table is empty
    $checkBowling = $pdo->query("SELECT COUNT(*) FROM bowling_techniques")->fetchColumn();
    if ($checkBowling == 0) {
        $stmtBoSeed = $pdo->prepare("INSERT INTO bowling_techniques (title, category, difficulty_level, description, image_path) VALUES (?, ?, ?, ?, ?)");
        $stmtBoSeed->execute([
            'The Outswinger',
            'Fast Bowling',
            'Intermediate',
            'Grip the seam angled toward the slips. Release with an upright seam to make the ball swing away from the right-hander.',
            '/criclearn/assets/img/bowling_preview.png'
        ]);
        $stmtBoSeed->execute([
            'Off-Spin Stock Delivery',
            'Spin Bowling',
            'Beginner',
            'Using the index and middle fingers, spin the ball aggressively so it turns from off to leg upon bouncing.',
            '/criclearn/assets/img/bowling_preview.png'
        ]);
    }

    // Ensure player_techniques table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `player_techniques` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `player_id` INT NOT NULL,
      `technique_name` VARCHAR(255) NOT NULL,
      `explanation` TEXT NOT NULL,
      `video_url` VARCHAR(255) DEFAULT NULL,
      `display_order` INT NOT NULL DEFAULT 0,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      CONSTRAINT `fk_player_techniques_player` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Migrate existing signature shots to player_techniques if table is empty
    $checkShots = $pdo->query("SELECT COUNT(*) FROM player_techniques")->fetchColumn();
    if ($checkShots == 0) {
        $players = $pdo->query("SELECT * FROM players")->fetchAll(PDO::FETCH_ASSOC);
        $stmtTech = $pdo->prepare("INSERT INTO player_techniques (player_id, technique_name, explanation, video_url, display_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($players as $player) {
            $techName = 'Signature Technique';
            if (strpos($player['player_name'], 'Babar') !== false) {
                $techName = 'Cover Drive';
            } elseif (strpos($player['player_name'], 'Virat') !== false) {
                $techName = 'Wristy Flick';
            } elseif (strpos($player['player_name'], 'Stokes') !== false) {
                $techName = 'Power Hitting';
            }
            $stmtTech->execute([
                $player['id'],
                $techName,
                $player['description'] ?: 'Masterful execution of player technique.',
                $player['signature_shot_youtube_url'] ?: '',
                1
            ]);
        }
    }

    // Ensure all 5 players exist
    $checkPlayer = $pdo->prepare("SELECT COUNT(*) FROM players WHERE player_name = ?");
    
    $defaultPlayers = [
        ['Babar Azam', 'Pakistan', 'Top-order batter known for timing, cover drives, and consistency across formats.'],
        ['Virat Kohli', 'India', 'Modern batting great known for chasing totals, fitness, and wristy stroke play.'],
        ['Ben Stokes', 'England', 'All-rounder known for aggressive batting, match-winning spells, and high-pressure performances.'],
        ['Shaheen Afridi', 'Pakistan', 'Left-arm fast bowler famous for steep bounce, rapid pace, and lethal inswinging yorkers.'],
        ['Steve Smith', 'Australia', 'Unorthodox batting master class renowned for precision footwork, eccentric leaves, and run-scoring consistency.']
    ];
    
    foreach ($defaultPlayers as $pdata) {
        $checkPlayer->execute([$pdata[0]]);
        if ($checkPlayer->fetchColumn() == 0) {
            $stmt = $pdo->prepare("INSERT INTO players (player_name, country, description) VALUES (?, ?, ?)");
            $stmt->execute($pdata);
        }
    }

    // Seeding techniques for new players
    $checkTech = $pdo->prepare("SELECT COUNT(*) FROM player_techniques WHERE player_id = ? AND technique_name = ?");
    $stmtId = $pdo->prepare("SELECT id FROM players WHERE player_name = ?");
    
    // Steve Smith techniques
    $stmtId->execute(['Steve Smith']);
    $smithId = $stmtId->fetchColumn();
    if ($smithId) {
        $smithTechs = [
            ['Shuffle & Flick', 'Shuffling across the stumps before delivery to flick balls from outside off-stump cleanly through the leg-side.', 'https://www.youtube.com/embed/PjRk9c5XwD8', 1],
            ['Unorthodox Off-Side Cut', 'Masterful cut shot played by stepping back and using strong wrists to pierce gaps in the off-side field.', 'https://www.youtube.com/embed/PjRk9c5XwD8', 2]
        ];
        foreach ($smithTechs as $tech) {
            $checkTech->execute([$smithId, $tech[0]]);
            if ($checkTech->fetchColumn() == 0) {
                $stmtInsert = $pdo->prepare("INSERT INTO player_techniques (player_id, technique_name, explanation, video_url, display_order) VALUES (?, ?, ?, ?, ?)");
                $stmtInsert->execute([$smithId, $tech[0], $tech[1], $tech[2], $tech[3]]);
            }
        }
    }
    
    // Shaheen Afridi techniques
    $stmtId->execute(['Shaheen Afridi']);
    $shaheenId = $stmtId->fetchColumn();
    if ($shaheenId) {
        $shaheenTechs = [
            ['Inswinging Yorker', 'Bowled at high pace targeting the batsman\'s toes, swinging late into the right-hander.', 'https://www.youtube.com/embed/z4y5P7241m0', 1],
            ['Bouncer / Short Ball Spell', 'Steep rising delivery aimed at the helmet line to push the batsman on the back foot.', 'https://www.youtube.com/embed/z4y5P7241m0', 2]
        ];
        foreach ($shaheenTechs as $tech) {
            $checkTech->execute([$shaheenId, $tech[0]]);
            if ($checkTech->fetchColumn() == 0) {
                $stmtInsert = $pdo->prepare("INSERT INTO player_techniques (player_id, technique_name, explanation, video_url, display_order) VALUES (?, ?, ?, ?, ?)");
                $stmtInsert->execute([$shaheenId, $tech[0], $tech[1], $tech[2], $tech[3]]);
            }
        }
    }

    // Add status and display_order columns to tables if they don't exist
    $tablesToAlter = [
        'rules' => [
            'status' => "ALTER TABLE `rules` ADD COLUMN `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active'",
            'display_order' => "ALTER TABLE `rules` ADD COLUMN `display_order` INT NOT NULL DEFAULT 0"
        ],
        'fielding_techniques' => [
            'status' => "ALTER TABLE `fielding_techniques` ADD COLUMN `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active'",
            'display_order' => "ALTER TABLE `fielding_techniques` ADD COLUMN `display_order` INT NOT NULL DEFAULT 0"
        ],
        'batting_techniques' => [
            'status' => "ALTER TABLE `batting_techniques` ADD COLUMN `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active'",
            'display_order' => "ALTER TABLE `batting_techniques` ADD COLUMN `display_order` INT NOT NULL DEFAULT 0"
        ],
        'bowling_techniques' => [
            'status' => "ALTER TABLE `bowling_techniques` ADD COLUMN `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active'",
            'display_order' => "ALTER TABLE `bowling_techniques` ADD COLUMN `display_order` INT NOT NULL DEFAULT 0"
        ],
        'pitch_anatomy' => [
            'status' => "ALTER TABLE `pitch_anatomy` ADD COLUMN `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active'",
            'display_order' => "ALTER TABLE `pitch_anatomy` ADD COLUMN `display_order` INT NOT NULL DEFAULT 0"
        ],
        'players' => [
            'status' => "ALTER TABLE `players` ADD COLUMN `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active'",
            'display_order' => "ALTER TABLE `players` ADD COLUMN `display_order` INT NOT NULL DEFAULT 0"
        ],
        'player_techniques' => [
            'status' => "ALTER TABLE `player_techniques` ADD COLUMN `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active'"
        ],
        'videos' => [
            'status' => "ALTER TABLE `videos` ADD COLUMN `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active'",
            'display_order' => "ALTER TABLE `videos` ADD COLUMN `display_order` INT NOT NULL DEFAULT 0"
        ],
        'users' => [
            'reset_token' => "ALTER TABLE `users` ADD COLUMN `reset_token` VARCHAR(255) DEFAULT NULL",
            'reset_expires' => "ALTER TABLE `users` ADD COLUMN `reset_expires` DATETIME DEFAULT NULL"
        ]
    ];

    foreach ($tablesToAlter as $tableName => $columns) {
        $tableExists = $pdo->query("SHOW TABLES LIKE '$tableName'")->fetch();
        if ($tableExists) {
            foreach ($columns as $columnName => $alterQuery) {
                $checkColumn = $pdo->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'")->fetch();
                if (!$checkColumn) {
                    $pdo->exec($alterQuery);
                }
            }
        }
    }

    // Ensure password_resets table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `password_resets` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `user_id` INT DEFAULT NULL,
      `email` VARCHAR(150) NOT NULL,
      `otp_code` VARCHAR(6) NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `expires_at` DATETIME NOT NULL,
      `verified_at` DATETIME NULL DEFAULT NULL,
      `is_used` TINYINT(1) DEFAULT 0,
      `attempt_count` INT DEFAULT 0,
      CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure password_reset_logs table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `password_reset_logs` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `user_id` INT DEFAULT NULL,
      `email` VARCHAR(150) NOT NULL,
      `event_type` VARCHAR(50) NOT NULL,
      `ip_address` VARCHAR(45) NOT NULL,
      `user_agent` VARCHAR(255) NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT `fk_password_reset_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure video_progress table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `video_progress` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `user_id` INT NOT NULL,
      `video_id` INT NOT NULL,
      `watched_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT `fk_video_progress_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
      CONSTRAINT `fk_video_progress_video` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE,
      UNIQUE KEY `unique_watch` (`user_id`, `video_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure fielding_positions table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `fielding_positions` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `position_name` VARCHAR(100) NOT NULL,
      `description` TEXT NOT NULL,
      `x_coord` INT NOT NULL,
      `y_coord` INT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default 12 fielding positions if table is empty
    $checkFieldingPos = $pdo->query("SELECT COUNT(*) FROM fielding_positions")->fetchColumn();
    if ($checkFieldingPos == 0) {
        $stmtFpSeed = $pdo->prepare("INSERT INTO fielding_positions (id, position_name, description, x_coord, y_coord) VALUES (?, ?, ?, ?, ?)");
        $fpData = [
            [1, 'Slip', 'Positioned behind the batsman on the off-side to catch edges off the bat or gloves.', 215, 155],
            [2, 'Gully', 'Placed between slip and point to intercept thick outside edges or square cuts.', 180, 175],
            [3, 'Point', 'Located square on the off-side to stop cuts, square drives, and quick singles.', 135, 210],
            [4, 'Cover', 'Positioned on the off-side ahead of point to field cover drives and limit run scoring.', 145, 275],
            [5, 'Mid-off', 'Placed on the off-side fairly close to the bowler to stop straight off-drives.', 210, 340],
            [6, 'Mid-on', 'Positioned on the leg-side near the bowler to intercept straight leg-drives and on-shots.', 290, 340],
            [7, 'Mid-wicket', 'Located on the leg-side between mid-on and square leg to field wristy flicks and mid-wicket hits.', 355, 280],
            [8, 'Square Leg', 'Positioned square on the leg-side to field glance shots, pulls, and sweeps.', 365, 210],
            [9, 'Fine Leg', 'Placed deep on the leg-side behind the stumps to field leg glances and hook shots.', 385, 95],
            [10, 'Third Man', 'Positioned deep behind the slips on the off-side boundary to stop sliced cuts and late dabs.', 115, 95],
            [11, 'Long-off', 'Located near the boundary straight down the off-side to prevent boundaries and save lofted drives.', 160, 430],
            [12, 'Long-on', 'Placed near the boundary straight down the leg-side to catch lofted hits and save runs.', 340, 430]
        ];
        foreach ($fpData as $row) {
            $stmtFpSeed->execute($row);
        }
    }

    // Ensure fielding_sets and fielding_set_positions tables exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS `fielding_sets` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `set_name` VARCHAR(100) NOT NULL,
      `strategy_type` ENUM('Aggressive', 'Defensive', 'Balanced') NOT NULL DEFAULT 'Balanced',
      `bowling_type` ENUM('Fast', 'Spin', 'Any') NOT NULL DEFAULT 'Any',
      `recommended_overs` ENUM('Powerplay', 'Middle Overs', 'Death Overs', 'Test Match') NOT NULL DEFAULT 'Middle Overs',
      `best_against` VARCHAR(255) NOT NULL,
      `description` TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `fielding_set_positions` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `fielding_set_id` INT NOT NULL,
      `player_number` INT NOT NULL,
      `position_name` VARCHAR(100) NOT NULL,
      `x_coord` INT NOT NULL,
      `y_coord` INT NOT NULL,
      CONSTRAINT `fk_fsp_fielding_set` FOREIGN KEY (`fielding_set_id`) REFERENCES `fielding_sets` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default 10 fielding sets if table is empty
    $checkSets = $pdo->query("SELECT COUNT(*) FROM fielding_sets")->fetchColumn();
    if ($checkSets == 0) {
        $stmtSet = $pdo->prepare("INSERT INTO fielding_sets (id, set_name, strategy_type, bowling_type, recommended_overs, best_against, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $setsData = [
            [1, 'Attacking Field', 'Aggressive', 'Fast', 'Test Match', 'Top-order batters early in innings', 'Heavy slip cordon and gully to squeeze new batters and catch outside edges. Minimal outfield protection to maximize wicket-taking pressure.'],
            [2, 'Defensive Field', 'Defensive', 'Any', 'Death Overs', 'Aggressive hard-hitters trying to clear boundaries', 'Fielders placed on boundary ropes in major hit zones (Deep Mid-Wicket, Long-On, Long-Off, Deep Point, Deep Square Leg) with no close catchers.'],
            [3, 'Powerplay Field', 'Balanced', 'Fast', 'Powerplay', 'Opening batters targeting 30-yard circle gaps', 'Strictly enforces 2 boundary catchers restriction during overs 1-6. Placed inside 30-yard circle to cut off quick singles and save boundaries.'],
            [4, 'Death Overs Field', 'Defensive', 'Fast', 'Death Overs', 'Slog overs, ramp shots, and yorker bowling', 'Deep boundary protection at Long-On, Long-Off, Deep Mid-Wicket, Deep Point, and Deep Fine Leg to restrict boundary hits against yorkers and slower balls.'],
            [5, 'Spin Bowling Field', 'Aggressive', 'Spin', 'Middle Overs', 'Right-handed batters vulnerable to off-spin turning in', 'Close-in catchers at Slip, Silly Point, and Short Leg with a Ring Field on the off-side to force batters into aerial mis-hits.'],
            [6, 'Fast Bowling Field', 'Aggressive', 'Fast', 'Powerplay', 'Aggressive top-order batters against new ball movement', 'Dual slips, gully, and deep third man protection for pace bowlers attacking the off-stump channel with outswingers.'],
            [7, 'Test Match Close Catching', 'Aggressive', 'Fast', 'Test Match', 'Batters struggling on turning or bouncy pitches', 'All-out attack field with 4 slips, gully, silly point, and short leg. Zero boundary sweepers to pressure batters into defensive errors.'],
            [8, 'ODI Balanced Field', 'Balanced', 'Any', 'Middle Overs', 'Rotators of strike and accumulation batters', 'Standard 50-over middle overs ring field. 4 deep boundary catchers protecting major hitting zones while ring fielders contain singles.'],
            [9, 'T20 Aggressive Field', 'Aggressive', 'Fast', 'Powerplay', 'Aggressive T20 openers looking to hit over the top early', 'Attacking T20 powerplay field with 1 slip, close-in point, and tight mid-off/mid-on to induce high mishits over the infield.'],
            [10, 'New Batsman Field', 'Aggressive', 'Any', 'Test Match', 'Newly arrived batters who haven\'t set their eye in yet', 'Tight ring with 2 slips, short leg, and full pitched bowling alignment to force an early defensive error or close-in catch.']
        ];
        foreach ($setsData as $setRow) {
            $stmtSet->execute($setRow);
        }

        $stmtPos = $pdo->prepare("INSERT INTO fielding_set_positions (id, fielding_set_id, player_number, position_name, x_coord, y_coord) VALUES (?, ?, ?, ?, ?, ?)");
        $positionsData = [
            [1, 1, 1, 'Wicketkeeper', 250, 160], [2, 1, 2, 'Bowler', 250, 305], [3, 1, 3, '1st Slip', 228, 150], [4, 1, 4, '2nd Slip', 210, 148], [5, 1, 5, '3rd Slip', 192, 152], [6, 1, 6, 'Gully', 175, 170], [7, 1, 7, 'Point', 140, 210], [8, 1, 8, 'Cover', 160, 270], [9, 1, 9, 'Mid-Off', 210, 320], [10, 1, 10, 'Mid-On', 290, 320], [11, 1, 11, 'Short Leg', 280, 190],
            [12, 2, 1, 'Wicketkeeper', 250, 150], [13, 2, 2, 'Bowler', 250, 300], [14, 2, 3, 'Deep Point', 100, 210], [15, 2, 4, 'Deep Cover', 110, 310], [16, 2, 5, 'Long-Off', 170, 435], [17, 2, 6, 'Long-On', 330, 435], [18, 2, 7, 'Deep Mid-Wicket', 410, 310], [19, 2, 8, 'Deep Square Leg', 410, 210], [20, 2, 9, 'Deep Fine Leg', 370, 85], [21, 2, 10, 'Third Man', 130, 85], [22, 2, 11, 'Inside Cover', 180, 260],
            [23, 3, 1, 'Wicketkeeper', 250, 155], [24, 3, 2, 'Bowler', 250, 310], [25, 3, 3, '1st Slip', 220, 150], [26, 3, 4, 'Point', 135, 210], [27, 3, 5, 'Cover', 150, 270], [28, 3, 6, 'Mid-Off', 210, 335], [29, 3, 7, 'Mid-On', 290, 335], [30, 3, 8, 'Mid-Wicket', 350, 270], [31, 3, 9, 'Square Leg', 365, 210], [32, 3, 10, 'Deep Third Man', 115, 85], [33, 3, 11, 'Deep Fine Leg', 385, 85],
            [34, 4, 1, 'Wicketkeeper', 250, 145], [35, 4, 2, 'Bowler', 250, 315], [36, 4, 3, 'Deep Third Man', 115, 80], [37, 4, 4, 'Deep Point', 90, 210], [38, 4, 5, 'Long-Off', 160, 440], [39, 4, 6, 'Long-On', 340, 440], [40, 4, 7, 'Deep Mid-Wicket', 410, 320], [41, 4, 8, 'Deep Square Leg', 410, 190], [42, 4, 9, 'Deep Fine Leg', 380, 80], [43, 4, 10, 'Extra Cover', 160, 260], [44, 4, 11, 'Mid-Wicket', 320, 270],
            [45, 5, 1, 'Wicketkeeper', 250, 160], [46, 5, 2, 'Bowler (Spinner)', 250, 300], [47, 5, 3, 'Slip', 220, 155], [48, 5, 4, 'Silly Point', 210, 195], [49, 5, 5, 'Short Leg', 285, 195], [50, 5, 6, 'Point', 140, 210], [51, 5, 7, 'Cover', 160, 265], [52, 5, 8, 'Mid-Off', 210, 330], [53, 5, 9, 'Mid-On', 290, 330], [54, 5, 10, 'Deep Mid-Wicket', 380, 300], [55, 5, 11, 'Deep Cover', 110, 300],
            [56, 6, 1, 'Wicketkeeper', 250, 155], [57, 6, 2, 'Bowler (Pace)', 250, 310], [58, 6, 3, '1st Slip', 220, 150], [59, 6, 4, '2nd Slip', 200, 150], [60, 6, 5, 'Gully', 175, 175], [61, 6, 6, 'Point', 135, 210], [62, 6, 7, 'Cover', 155, 275], [63, 6, 8, 'Mid-Off', 210, 340], [64, 6, 9, 'Mid-On', 290, 340], [65, 6, 10, 'Deep Fine Leg', 380, 90], [66, 6, 11, 'Deep Third Man', 115, 90],
            [67, 7, 1, 'Wicketkeeper', 250, 160], [68, 7, 2, 'Bowler', 250, 305], [69, 7, 3, '1st Slip', 230, 145], [70, 7, 4, '2nd Slip', 212, 143], [71, 7, 5, '3rd Slip', 195, 145], [72, 7, 6, '4th Slip', 178, 150], [73, 7, 7, 'Gully', 160, 168], [74, 7, 8, 'Silly Point', 215, 195], [75, 7, 9, 'Short Leg', 285, 195], [76, 7, 10, 'Mid-Off', 205, 330], [77, 7, 11, 'Mid-On', 295, 330],
            [78, 8, 1, 'Wicketkeeper', 250, 155], [79, 8, 2, 'Bowler', 250, 305], [80, 8, 3, 'Slip', 220, 155], [81, 8, 4, 'Point', 140, 210], [82, 8, 5, 'Cover', 155, 265], [83, 8, 6, 'Mid-Off', 210, 330], [84, 8, 7, 'Mid-On', 290, 330], [85, 8, 8, 'Deep Mid-Wicket', 390, 320], [86, 8, 9, 'Long-On', 340, 435], [87, 8, 10, 'Deep Cover', 110, 320], [88, 8, 11, 'Deep Fine Leg', 375, 90],
            [89, 9, 1, 'Wicketkeeper', 250, 155], [90, 9, 2, 'Bowler', 250, 310], [91, 9, 3, '1st Slip', 220, 150], [92, 9, 4, 'Backward Point', 150, 185], [93, 9, 5, 'Point', 135, 220], [94, 9, 6, 'Cover', 160, 275], [95, 9, 7, 'Tight Mid-Off', 205, 325], [96, 9, 8, 'Tight Mid-On', 295, 325], [97, 9, 9, 'Mid-Wicket', 350, 270], [98, 9, 10, 'Deep Fine Leg', 380, 85], [99, 9, 11, 'Deep Third Man', 115, 85],
            [100, 10, 1, 'Wicketkeeper', 250, 155], [101, 10, 2, 'Bowler', 250, 305], [102, 10, 3, '1st Slip', 225, 148], [103, 10, 4, '2nd Slip', 205, 148], [104, 10, 5, 'Short Leg', 285, 192], [105, 10, 6, 'Point', 140, 210], [106, 10, 7, 'Extra Cover', 155, 260], [107, 10, 8, 'Mid-Off', 205, 325], [108, 10, 9, 'Mid-On', 295, 325], [109, 10, 10, 'Mid-Wicket', 350, 265], [110, 10, 11, 'Fine Leg', 370, 110]
        ];
        foreach ($positionsData as $posRow) {
            $stmtPos->execute($posRow);
        }
    }

    // Ensure forum_posts table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `forum_posts` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `user_id` INT NULL,
      `guest_name` VARCHAR(100) DEFAULT NULL,
      `module_type` ENUM('rules','batting','bowling','fielding') NOT NULL,
      `question_text` TEXT NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT `fk_forum_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure forum_replies table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `forum_replies` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Migrate existing forum tables if needed
    try {
        $pdo->exec("ALTER TABLE `forum_posts` MODIFY `user_id` INT NULL");
        $checkPostGuest = $pdo->query("SHOW COLUMNS FROM `forum_posts` LIKE 'guest_name'")->fetch();
        if (!$checkPostGuest) {
            $pdo->exec("ALTER TABLE `forum_posts` ADD COLUMN `guest_name` VARCHAR(100) DEFAULT NULL AFTER `user_id`");
        }
        $checkReplyGuest = $pdo->query("SHOW COLUMNS FROM `forum_replies` LIKE 'guest_name'")->fetch();
        if (!$checkReplyGuest) {
            $pdo->exec("ALTER TABLE `forum_replies` ADD COLUMN `guest_name` VARCHAR(100) DEFAULT NULL AFTER `admin_id`");
        }
    } catch (PDOException $ex) {
        // Ignore column exists errors
    }

    // Ensure bookmarks table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `bookmarks` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `user_id` INT NOT NULL,
      `item_type` ENUM('video','player') NOT NULL,
      `item_id` INT NOT NULL,
      `saved_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT `fk_bookmarks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
      UNIQUE KEY `unique_bookmark` (`user_id`, `item_type`, `item_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure quiz_questions table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `quiz_questions` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `module_type` ENUM('rules','batting','bowling','fielding') NOT NULL,
      `question_text` TEXT NOT NULL,
      `option_a` VARCHAR(255) NOT NULL,
      `option_b` VARCHAR(255) NOT NULL,
      `option_c` VARCHAR(255) NOT NULL,
      `option_d` VARCHAR(255) NOT NULL,
      `correct_option` CHAR(1) NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure quiz_results table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `quiz_results` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `user_id` INT NOT NULL,
      `module_type` VARCHAR(50) NOT NULL,
      `score` INT NOT NULL,
      `total_questions` INT NOT NULL,
      `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT `fk_quiz_results_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure certificates table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `certificates` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `user_id` INT NOT NULL,
      `module_type` ENUM('rules','batting','bowling','fielding') NOT NULL,
      `issued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT `fk_certificates_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
      UNIQUE KEY `unique_cert` (`user_id`, `module_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Seed default tutorial videos if table is empty
    $checkVideos = $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
    if ($checkVideos == 0) {
        $stmtVidSeed = $pdo->prepare("INSERT INTO videos (module_type, title, youtube_url, description) VALUES (?, ?, ?, ?)");
        $defaultVideos = [
            ['batting', 'Batting Basics for Beginners', 'https://www.youtube.com/embed/vSL-gPMPVXI', 'Beginner batting stance, grip, and balance tutorial.'],
            ['batting', 'Front Foot Drive Tutorial', 'https://www.youtube.com/embed/8f6Dbz9tQHk', 'Practice tips for playing a controlled front foot drive.'],
            ['batting', 'Back Foot Shots Explained', 'https://www.youtube.com/embed/HkDqWgG2j8M', 'Overview of cuts, pulls, and back foot movement.'],
            ['bowling', 'Fast Bowling Basics', 'https://www.youtube.com/embed/F5mKf5p9sZc', 'Run-up, action, release, and follow-through for fast bowlers.'],
            ['bowling', 'Spin Bowling Fundamentals', 'https://www.youtube.com/embed/N3Aea0YCKvA', 'Basic off-spin and leg-spin bowling concepts.'],
            ['bowling', 'Bowling Line and Length', 'https://www.youtube.com/embed/w0tKpHn3W5U', 'How bowlers control line and length to build pressure.'],
            ['fielding', 'Cricket Fielding Drills', 'https://www.youtube.com/embed/UjWjR9H3QmM', 'Simple fielding drills for catching, throwing, and movement.'],
            ['fielding', 'Catching Technique', 'https://www.youtube.com/embed/Y8R3uQ9xq2Q', 'Safe catching positions and hand placement.'],
            ['fielding', 'Ground Fielding Skills', 'https://www.youtube.com/embed/sNnZrWkV5Zo', 'Stopping, picking up, and returning the ball quickly.'],
        ];
        foreach ($defaultVideos as $videoRow) {
            $stmtVidSeed->execute($videoRow);
        }
    }

    // Seed default 20 quiz questions if table is empty
    $checkQuizQ = $pdo->query("SELECT COUNT(*) FROM quiz_questions")->fetchColumn();
    if ($checkQuizQ == 0) {
        $stmtQSeed = $pdo->prepare("INSERT INTO quiz_questions (module_type, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $defaultQuizQuestions = [
            ['rules', 'How many players are usually in a cricket team on the field?', '9', '10', '11', '12', 'C'],
            ['rules', 'How long is a standard cricket pitch?', '18 yards', '20 yards', '22 yards', '24 yards', 'C'],
            ['rules', 'Which dismissal occurs when the ball hits the stumps after being bowled?', 'Caught', 'Bowled', 'Run out', 'Stumped', 'B'],
            ['rules', 'What is awarded when the bowler delivers the ball too wide for the batter to reach?', 'Bye', 'Leg bye', 'Wide', 'Four', 'C'],
            ['rules', 'What does LBW stand for?', 'Leg Before Wicket', 'Long Ball Wide', 'Left Bat Warning', 'Last Batter Wins', 'A'],
            ['batting', 'Which batting shot is commonly played through the covers?', 'Cover drive', 'Hook', 'Sweep', 'Glance', 'A'],
            ['batting', 'What should a batter watch closely as the bowler releases the ball?', 'The scoreboard', 'The ball', 'The umpire hat', 'The boundary rope', 'B'],
            ['batting', 'Which grip is commonly recommended for basic batting control?', 'Both hands apart on the blade', 'Hands together on the handle', 'One hand only', 'Holding the bat upside down', 'B'],
            ['batting', 'Which shot is usually played to a short ball around chest height?', 'Forward defense', 'Pull shot', 'Straight drive', 'Sweep', 'B'],
            ['batting', 'What is the main aim of defensive batting?', 'To hit every ball for six', 'To protect the wicket', 'To bowl faster', 'To change field positions', 'B'],
            ['bowling', 'What is line in bowling?', 'The speed of the ball', 'The direction of the ball toward the batter', 'The color of the seam', 'The number of overs', 'B'],
            ['bowling', 'What is length in bowling?', 'Where the ball pitches', 'How tall the bowler is', 'How long the bat is', 'The size of the boundary', 'A'],
            ['bowling', 'Which bowler usually relies most on pace?', 'Fast bowler', 'Off-spinner', 'Leg-spinner', 'Part-time spinner', 'A'],
            ['bowling', 'What is a yorker?', 'A very short ball', 'A full ball aimed near the batter feet', 'A high full toss', 'A ball outside the boundary', 'B'],
            ['bowling', 'What does a spin bowler try to make the ball do after pitching?', 'Stop completely', 'Turn sideways', 'Bounce twice before the crease', 'Become a wide automatically', 'B'],
            ['fielding', 'What is the main goal of fielding?', 'Score runs', 'Prevent runs and take catches', 'Choose the batting order', 'Repair the pitch', 'B'],
            ['fielding', 'Which fielding skill helps prevent quick singles?', 'Slow walking', 'Clean pickup and throw', 'Changing gloves', 'Ignoring the ball', 'B'],
            ['fielding', 'What should fielders do before the ball is hit?', 'Stay alert and ready', 'Turn away', 'Sit down', 'Leave the ground', 'A'],
            ['fielding', 'Which catch is taken close to the wicketkeeper or slips?', 'Close catch', 'Boundary catch', 'Crowd catch', 'Practice catch only', 'A'],
            ['fielding', 'Why is backing up important in fielding?', 'To stop overthrows', 'To bat twice', 'To replace the umpire', 'To delay the game', 'A']
        ];
        foreach ($defaultQuizQuestions as $qRow) {
            $stmtQSeed->execute($qRow);
        }
    }

} catch (PDOException $e) {
    die('Database connection/query error: ' . $e->getMessage());
}

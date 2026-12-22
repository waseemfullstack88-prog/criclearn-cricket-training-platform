<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$pageTitle = 'Interactive Fielding Positions & Tactical Sets Trainer';

// 1. Fetch single standard fielding positions (public)
$stmt = $pdo->query("SELECT * FROM fielding_positions ORDER BY id ASC");
$singlePositions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Fetch fielding sets only for logged-in students
$fieldingSets = [];
$fieldingSetsJSON = '[]';

if ($isLoggedIn) {
    $stmtSets = $pdo->query("SELECT * FROM fielding_sets ORDER BY id ASC");
    $rawSets = $stmtSets->fetchAll(PDO::FETCH_ASSOC);

    $stmtSetPositions = $pdo->query("SELECT * FROM fielding_set_positions ORDER BY fielding_set_id ASC, player_number ASC");
    $rawSetPositions = $stmtSetPositions->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rawSets as $set) {
        $setId = (int)$set['id'];
        $set['positions'] = [];
        foreach ($rawSetPositions as $pos) {
            if ((int)$pos['fielding_set_id'] === $setId) {
                $set['positions'][] = [
                    'player_number' => (int)$pos['player_number'],
                    'position_name' => $pos['position_name'],
                    'x_coord'       => (int)$pos['x_coord'],
                    'y_coord'       => (int)$pos['y_coord']
                ];
            }
        }
        $fieldingSets[] = $set;
    }

    $fieldingSetsJSON = json_encode($fieldingSets);
}

include '../includes/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <!-- Hero Banner -->
    <div class="student-hero-banner fade-in visible" style="margin-bottom: 24px;">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(13, 148, 136, 0.2); border-color: rgba(13, 148, 136, 0.5); color: #0D9488; margin-bottom: 12px;">
                    🏏 Interactive Tactics & Field Positions
                </span>
                <h1>Cricket Fielding Masterclass & Strategy Trainer</h1>
                <p><?php if ($isLoggedIn): ?>
                    Explore standard fielding positions or switch to the 11-player Tactical Sets Trainer to watch player movement across 10 match strategies.
                <?php else: ?>
                    Explore the 12 standard cricket fielding positions on an interactive ground diagram. Log in to unlock the full 11-player Tactical Sets Trainer with 10 match strategies.
                <?php endif; ?></p>
            </div>
        </div>
    </div>

    <!-- Mode Selector Tabs -->
    <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 32px; border-bottom: 2px solid var(--border-color); padding-bottom: 16px;" class="fade-in visible">
        <?php if ($isLoggedIn): ?>
        <button type="button" id="tab-sets-btn" class="mode-tab-btn active" onclick="switchMode('sets')">
            🛡️ 11-Player Fielding Sets Trainer (10 Tactics)
        </button>
        <?php else: ?>
        <a href="/criclearn/student/login.php" id="tab-sets-btn" class="mode-tab-btn mode-tab-locked" title="Login required">
            🔒 11-Player Fielding Sets Trainer (Login Required)
        </a>
        <?php endif; ?>
        <button type="button" id="tab-single-btn" class="mode-tab-btn <?= $isLoggedIn ? '' : 'active' ?>" onclick="switchMode('single')">
            📍 Standard Positions Explorer (12 Positions)
        </button>
    </div>

    <?php if (!$isLoggedIn): ?>
    <div class="login-upsell-banner fade-in visible" style="background: linear-gradient(135deg, #ECFDF5 0%, #F0FDF4 100%); border: 1px solid #A7F3D0; border-radius: 16px; padding: 20px 24px; margin-bottom: 28px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
        <div>
            <strong style="display: block; color: #064E3B; font-size: 1.05rem; margin-bottom: 4px;">Unlock the 11-Player Tactical Sets Trainer</strong>
            <span style="color: #047857; font-size: 0.92rem;">Practice 10 real match field strategies with animated player placements — available after free registration.</span>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/criclearn/student/login.php" class="primary-button" style="padding: 10px 20px; font-size: 0.92rem; text-decoration: none;">Student Login</a>
            <a href="/criclearn/student/register.php" class="secondary-button" style="padding: 10px 20px; font-size: 0.92rem; text-decoration: none;">Create Free Account</a>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 1: FIELDING SETS TRAINER (logged-in students only) -->
    <?php if ($isLoggedIn): ?>
    <div id="mode-sets-container" class="mode-container active fade-in visible">
        
        <!-- Controls Bar -->
        <div style="background: #FFFFFF; border-radius: 16px; padding: 18px 24px; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0,0,0,0.04); margin-bottom: 24px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <button type="button" onclick="navigateSet(-1)" style="padding: 10px 20px; background: #064E3B; color: #FFFFFF; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s ease;">
                    ⬅ Previous Field
                </button>
                <button type="button" onclick="navigateSet(1)" style="padding: 10px 20px; background: #064E3B; color: #FFFFFF; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s ease;">
                    Next Field ➡
                </button>
                <span id="set-counter" style="font-weight: 700; color: var(--emerald); font-size: 0.95rem;">
                    Field 1 of 10
                </span>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <label for="set-selector" style="font-weight: 600; font-size: 0.9rem; color: #334155;">Select Strategy:</label>
                <select id="set-selector" onchange="selectSet(parseInt(this.value))" style="padding: 10px 16px; border-radius: 10px; border: 1px solid var(--border-color); background: #F8FAF9; font-weight: 600; color: #0F172A; cursor: pointer;">
                    <?php foreach ($fieldingSets as $index => $set): ?>
                        <option value="<?= $index ?>">
                            <?= ($index + 1) ?>. <?= htmlspecialchars($set['set_name']) ?> (<?= htmlspecialchars($set['strategy_type']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Main Sets Layout: Ground Canvas + Strategy Info Panel -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 32px; align-items: start;">
            
            <!-- 11-Player Animated Ground -->
            <div style="background: #FFFFFF; border-radius: 20px; padding: 20px; border: 1px solid var(--border-color); box-shadow: 0 4px 20px rgba(0,0,0,0.06); text-align: center;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <span style="font-size: 0.85rem; font-weight: 700; color: #059669; background: #ECFDF5; padding: 4px 10px; border-radius: 12px; border: 1px solid #A7F3D0;">
                        11 Players On Ground
                    </span>
                    <span style="font-size: 0.8rem; color: var(--text-muted);">
                        Right-Hand Batter View
                    </span>
                </div>

                <div id="sets-field-canvas" style="position: relative; width: 100%; max-width: 500px; height: 0; padding-bottom: 100%; margin: 0 auto; border-radius: 50%; overflow: hidden; background: radial-gradient(circle, #22C55E 0%, #15803D 70%, #166534 100%); border: 8px solid #F8FAFC; box-shadow: inset 0 0 30px rgba(0,0,0,0.25), 0 8px 24px rgba(0,0,0,0.12);">
                    
                    <!-- SVG Ground Diagram overlay -->
                    <svg viewBox="0 0 500 500" style="position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none;">
                        <circle cx="250" cy="250" r="235" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="3" stroke-dasharray="6,4" />
                        <circle cx="250" cy="250" r="140" fill="none" stroke="rgba(255,255,255,0.45)" stroke-width="2" />
                        <rect x="238" y="170" width="24" height="160" fill="#E2E8F0" rx="3" stroke="#CBD5E1" stroke-width="1" />
                        <line x1="230" y1="200" x2="270" y2="200" stroke="#0F172A" stroke-width="2" />
                        <line x1="230" y1="300" x2="270" y2="300" stroke="#0F172A" stroke-width="2" />
                        <circle cx="250" cy="190" r="3" fill="#B45309" />
                        <circle cx="250" cy="310" r="3" fill="#B45309" />
                        <text x="250" y="40" font-size="11" fill="rgba(255,255,255,0.85)" font-weight="bold" text-anchor="middle">Behind Wickets</text>
                        <text x="250" y="475" font-size="11" fill="rgba(255,255,255,0.85)" font-weight="bold" text-anchor="middle">Straight Down</text>
                                 <!-- 11 Animated Player Pins with Hover/Click Popups -->
                    <?php for ($p = 1; $p <= 11; $p++): ?>
                        <div id="player-pin-<?= $p ?>" class="player-set-marker" data-player="<?= $p ?>" style="position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); transition: left 0.6s cubic-bezier(0.34, 1.56, 0.64, 1), top 0.6s cubic-bezier(0.34, 1.56, 0.64, 1); z-index: 10;">
                            <div class="player-dot-badge">
                                <?= $p ?>
                            </div>
                            <div id="player-tag-<?= $p ?>" class="player-name-tag">
                                Player <?= $p ?>
                            </div>

                            <!-- Interactive Popup Tooltip -->
                            <div id="player-popup-<?= $p ?>" class="player-popup-card">
                                <span id="popup-title-<?= $p ?>" class="popup-title">Player <?= $p ?></span>
                                <p id="popup-desc-<?= $p ?>" class="popup-desc">Loading role description...</p>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Strategy Information Card & Selected Fielder Tactical Panel -->
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <!-- Main Strategy Card -->
                <div style="background: #FFFFFF; border-radius: 16px; padding: 28px; border: 2px solid #059669; box-shadow: 0 4px 18px rgba(0,0,0,0.06);">
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px;">
                        <span id="badge-strategy" style="padding: 4px 12px; border-radius: 12px; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; background: #DC2626; color: #FFFFFF;">
                            Aggressive
                        </span>
                        <span id="badge-bowling" style="padding: 4px 12px; border-radius: 12px; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; background: #0284C7; color: #FFFFFF;">
                            Fast Bowling
                        </span>
                        <span id="badge-overs" style="padding: 4px 12px; border-radius: 12px; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; background: #D97706; color: #FFFFFF;">
                            Test Match
                        </span>
                    </div>

                    <h2 id="strategy-title" style="margin: 0 0 10px; font-size: 1.6rem; color: var(--emerald); font-family: 'Outfit', sans-serif;">
                        Attacking Field
                    </h2>

                    <div style="background: #F8FAF9; border: 1px solid var(--border-color); border-radius: 10px; padding: 12px 16px; margin-bottom: 16px;">
                        <strong style="color: #0F172A; font-size: 0.88rem; display: block; margin-bottom: 2px;">🎯 Best Against Target:</strong>
                        <span id="strategy-against" style="color: var(--text-muted); font-size: 0.92rem;">
                            Top-order batters early in innings
                        </span>
                    </div>

                    <h4 style="margin: 0 0 6px; font-size: 1rem; color: #1E293B; font-family: 'Outfit', sans-serif;">Tactical Explanation:</h4>
                    <p id="strategy-desc" style="margin: 0; font-size: 0.95rem; color: #334155; line-height: 1.6;">
                        Heavy slip cordon and gully to squeeze new batters and catch outside edges. Minimal outfield protection to maximize wicket-taking pressure.
                    </p>
                </div>

                <!-- Selected Fielder Tactical Role Panel -->
                <div id="selected-fielder-panel" style="background: #ECFDF5; border-radius: 16px; padding: 20px; border: 1px solid #A7F3D0; box-shadow: 0 4px 14px rgba(5,150,105,0.08); transition: all 0.2s ease;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span id="fielder-badge" style="background: #059669; color: #FFFFFF; font-size: 0.75rem; font-weight: 700; padding: 3px 10px; border-radius: 12px;">
                            Player #1 Role
                        </span>
                        <span id="fielder-coords" style="font-size: 0.8rem; color: #047857; font-family: monospace; font-weight: 600;">
                            (X: 250, Y: 160)
                        </span>
                    </div>
                    <h3 id="fielder-title" style="margin: 0 0 8px; font-size: 1.25rem; color: #064E3B; font-family: 'Outfit', sans-serif;">
                        Wicketkeeper
                    </h3>
                    <p id="fielder-role-desc" style="margin: 0; font-size: 0.9rem; color: #065F46; line-height: 1.5;">
                        Positioned directly behind the stumps to catch edges, collect misses, and execute stumpings and run-outs.
                    </p>
                </div>

                <!-- 11 Player Roster Table for current set -->
                <div style="background: #FFFFFF; border-radius: 16px; padding: 20px; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0,0,0,0.04);">
                    <h3 style="margin: 0 0 14px; font-size: 1.1rem; color: var(--emerald); font-family: 'Outfit', sans-serif;">
                        11 Fielders Placement Roster
                    </h3>
                    <div id="roster-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 8px;">
                        <!-- Rendered via JS -->
                    </div>
                </div>
            </div>

        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 2: SINGLE POSITION EXPLORER (public) -->
    <div id="mode-single-container" class="mode-container fade-in visible" style="<?= $isLoggedIn ? 'display: none;' : '' ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 32px; align-items: start;">
            
            <!-- Cricket Field Container (Single Position) -->
            <div style="background: #FFFFFF; border-radius: 20px; padding: 20px; border: 1px solid var(--border-color); box-shadow: 0 4px 20px rgba(0,0,0,0.06); text-align: center;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <span style="font-size: 0.85rem; font-weight: 700; color: #059669; background: #ECFDF5; padding: 4px 10px; border-radius: 12px; border: 1px solid #A7F3D0;">
                        Right-Hand Batter View
                    </span>
                    <span style="font-size: 0.8rem; color: var(--text-muted);">
                        Off-Side (Left) | Leg-Side (Right)
                    </span>
                </div>

                <div style="position: relative; width: 100%; max-width: 500px; height: 0; padding-bottom: 100%; margin: 0 auto; border-radius: 50%; overflow: hidden; background: radial-gradient(circle, #22C55E 0%, #15803D 70%, #166534 100%); border: 8px solid #F8FAFC; box-shadow: inset 0 0 30px rgba(0,0,0,0.25), 0 8px 24px rgba(0,0,0,0.12);">
                    <svg viewBox="0 0 500 500" style="position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none;">
                        <circle cx="250" cy="250" r="235" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="3" stroke-dasharray="6,4" />
                        <circle cx="250" cy="250" r="140" fill="none" stroke="rgba(255,255,255,0.45)" stroke-width="2" />
                        <rect x="238" y="170" width="24" height="160" fill="#E2E8F0" rx="3" stroke="#CBD5E1" stroke-width="1" />
                        <line x1="230" y1="200" x2="270" y2="200" stroke="#0F172A" stroke-width="2" />
                        <line x1="230" y1="300" x2="270" y2="300" stroke="#0F172A" stroke-width="2" />
                        <circle cx="250" cy="190" r="3" fill="#B45309" />
                        <circle cx="250" cy="310" r="3" fill="#B45309" />
                        <text x="250" y="40" font-size="11" fill="rgba(255,255,255,0.85)" font-weight="bold" text-anchor="middle">Behind Wickets</text>
                        <text x="250" y="475" font-size="11" fill="rgba(255,255,255,0.85)" font-weight="bold" text-anchor="middle">Straight Down</text>
                    </svg>

                    <?php foreach ($singlePositions as $pos): ?>
                        <?php
                        $leftPct = ($pos['x_coord'] / 500) * 100;
                        $topPct = ($pos['y_coord'] / 500) * 100;
                        ?>
                        <button type="button"
                            class="field-marker"
                            data-id="<?= $pos['id'] ?>"
                            data-name="<?= htmlspecialchars($pos['position_name']) ?>"
                            data-desc="<?= htmlspecialchars($pos['description']) ?>"
                            data-x="<?= $pos['x_coord'] ?>"
                            data-y="<?= $pos['y_coord'] ?>"
                            style="position: absolute; left: <?= $leftPct ?>%; top: <?= $topPct ?>%; transform: translate(-50%, -50%); width: 26px; height: 26px; border-radius: 50%; background: #F59E0B; color: #FFFFFF; border: 2px solid #FFFFFF; font-weight: 700; font-size: 0.72rem; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 3px 10px rgba(0,0,0,0.3); transition: transform 0.2s ease, background 0.2s ease; z-index: 10;"
                            title="<?= htmlspecialchars($pos['position_name']) ?>"
                        >
                            <?= $pos['id'] ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Single Position Sidebar Panel -->
            <div style="display: flex; flex-direction: column; gap: 24px;">
                <div id="position-detail-card" style="background: #FFFFFF; border-radius: 16px; padding: 24px; border: 2px solid #059669; box-shadow: 0 4px 18px rgba(0,0,0,0.06);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                        <span id="pos-badge" style="background: #ECFDF5; color: #059669; font-size: 0.78rem; font-weight: 700; padding: 4px 12px; border-radius: 12px; border: 1px solid #A7F3D0;">
                            Position #1
                        </span>
                        <span id="pos-coords" style="font-size: 0.8rem; color: var(--text-muted); font-family: monospace;">
                            (X: 215, Y: 155)
                        </span>
                    </div>
                    <h2 id="pos-title" style="margin: 0 0 10px; font-size: 1.5rem; color: var(--emerald); font-family: 'Outfit', sans-serif;">
                        <?= htmlspecialchars($singlePositions[0]['position_name'] ?? 'Select a Position') ?>
                    </h2>
                    <p id="pos-desc" style="margin: 0; font-size: 0.95rem; color: #334155; line-height: 1.6;">
                        <?= htmlspecialchars($singlePositions[0]['description'] ?? 'Click any marker to see tactical breakdown.') ?>
                    </p>
                </div>

                <div style="background: #FFFFFF; border-radius: 16px; padding: 20px; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0,0,0,0.05);">
                    <h3 style="margin: 0 0 16px; font-size: 1.1rem; color: var(--emerald); font-family: 'Outfit', sans-serif;">
                        All 12 Standard Positions
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px;">
                        <?php foreach ($singlePositions as $index => $pos): ?>
                            <button type="button"
                                class="pos-list-btn <?= $index === 0 ? 'active' : '' ?>"
                                data-id="<?= $pos['id'] ?>"
                                style="padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border-color); background: #F8FAF9; color: #1E293B; font-size: 0.85rem; font-weight: 600; text-align: left; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; gap: 8px;"
                            >
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; border-radius: 50%; background: #059669; color: #FFFFFF; font-size: 0.7rem; font-weight: 700; flex-shrink: 0;">
                                    <?= $pos['id'] ?>
                                </span>
                                <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($pos['position_name']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
.mode-tab-btn {
    padding: 12px 24px;
    border-radius: 12px;
    border: 1px solid var(--border-color);
    background: #FFFFFF;
    color: #475569;
    font-weight: 700;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.25s ease;
}

.mode-tab-btn.active, .mode-tab-btn:hover {
    background: #064E3B !important;
    color: #FFFFFF !important;
    border-color: #064E3B !important;
    box-shadow: 0 4px 14px rgba(6, 78, 59, 0.2);
}

.mode-tab-locked {
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    background: #F8FAFC !important;
    color: #64748B !important;
    border-color: #CBD5E1 !important;
    cursor: pointer;
}

.mode-tab-locked:hover {
    background: #FFF7ED !important;
    color: #C2410C !important;
    border-color: #FDBA74 !important;
    box-shadow: none !important;
}

.player-set-marker {
    cursor: pointer;
}

.player-dot-badge {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #F59E0B;
    color: #FFFFFF;
    border: 2px solid #FFFFFF;
    font-weight: 800;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 3px 10px rgba(0,0,0,0.3);
    transition: transform 0.2s ease, background 0.2s ease;
}

.player-set-marker:hover .player-dot-badge, .player-set-marker.active .player-dot-badge {
    background: #059669 !important;
    transform: scale(1.35) !important;
    z-index: 100 !important;
    box-shadow: 0 0 15px rgba(5, 150, 105, 0.8) !important;
}

.player-name-tag {
    position: absolute;
    bottom: -22px;
    left: 50%;
    transform: translateX(-50%);
    white-space: nowrap;
    background: rgba(15, 23, 42, 0.88);
    color: #FFFFFF;
    font-size: 0.68rem;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 10px;
    backdrop-filter: blur(4px);
    pointer-events: none;
    box-shadow: 0 2px 6px rgba(0,0,0,0.3);
}

.player-popup-card {
    position: absolute;
    top: -95px;
    left: 50%;
    transform: translateX(-50%) scale(0.9);
    width: 200px;
    background: #0F172A;
    color: #FFFFFF;
    padding: 10px 12px;
    border-radius: 10px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.4);
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
    pointer-events: none;
    z-index: 150;
    border: 1px solid rgba(255,255,255,0.15);
}

.player-popup-card::after {
    content: '';
    position: absolute;
    bottom: -6px;
    left: 50%;
    transform: translateX(-50%);
    border-width: 6px 6px 0;
    border-style: solid;
    border-color: #0F172A transparent;
    display: block;
    width: 0;
}

.player-set-marker:hover .player-popup-card, .player-set-marker.active .player-popup-card {
    opacity: 1;
    visibility: visible;
    transform: translateX(-50%) scale(1);
}

.popup-title {
    display: block;
    font-weight: 700;
    font-size: 0.82rem;
    color: #34D399;
    margin-bottom: 2px;
}

.popup-desc {
    margin: 0;
    font-size: 0.74rem;
    color: #CBD5E1;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.roster-card {
    padding: 8px 10px;
    border-radius: 8px;
    background: #F8FAF9;
    border: 1px solid var(--border-color);
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.roster-card:hover, .roster-card.active {
    background: #ECFDF5 !important;
    border-color: #059669 !important;
    color: #059669 !important;
}

.field-marker:hover, .field-marker.active {
    background: #059669 !important;
    transform: translate(-50%, -50%) scale(1.35) !important;
    z-index: 100 !important;
}

.pos-list-btn:hover, .pos-list-btn.active {
    background: #ECFDF5 !important;
    border-color: #059669 !important;
    color: #059669 !important;
}
</style>

<script>
const isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;
const fieldingSetsData = <?= $fieldingSetsJSON ?>;
let currentSetIndex = 0;
let activePlayerNumber = 1;

const positionRoleMap = {
    'Wicketkeeper': 'Positioned directly behind the stumps to catch edges, collect misses, and execute stumpings and run-outs.',
    'Bowler': 'Delivers the ball from the bowling crease towards the batter while coordinating field placements.',
    'Bowler (Fast)': 'Fast bowler attacking the stumps at high pace.',
    'Bowler (Pace)': 'Pace bowler targeting off-stump movement.',
    'Bowler (Spinner)': 'Spin bowler turning the ball off the pitch to create mis-hits.',
    '1st Slip': 'Positioned closest to the wicketkeeper to catch sharp outside edges off the bat.',
    '2nd Slip': 'Stands next to 1st slip to intercept wider outside edges off pace bowling.',
    '3rd Slip': 'Positioned wider in the slip cordon to catch thick outside edges off aggressive drives.',
    '4th Slip': 'Extra slip fielder used in aggressive Test fields for wide edges off outswing bowling.',
    'Slip': 'Positioned behind the batsman on the off-side to catch edges off the bat or gloves.',
    'Gully': 'Placed between slip and point to intercept thick outside edges or square cuts.',
    'Point': 'Located square on the off-side to stop cuts, square drives, and quick singles.',
    'Backward Point': 'Positioned behind point to cut off square cuts and edge glides.',
    'Cover': 'Positioned on the off-side ahead of point to field cover drives and limit run scoring.',
    'Extra Cover': 'Placed between Cover and Mid-Off to cut off drives through the extra cover region.',
    'Deep Cover': 'Positioned deep near the off-side boundary to stop boundary hits and cover aerial drives.',
    'Inside Cover': 'Positioned inside the 30-yard circle to restrict quick singles through the cover region.',
    'Mid-Off': 'Placed on the off-side fairly close to the bowler to stop straight off-drives.',
    'Long-Off': 'Located near the boundary straight down the off-side to prevent boundaries and save lofted drives.',
    'Tight Mid-Off': 'Positioned closer to the pitch to restrict quick singles and pressure the batter.',
    'Mid-On': 'Positioned on the leg-side near the bowler to intercept straight leg-drives and on-shots.',
    'Long-On': 'Placed near the boundary straight down the leg-side to catch lofted hits and save runs.',
    'Tight Mid-On': 'Positioned close to the bowler on the leg-side to cut off quick singles.',
    'Mid-Wicket': 'Located on the leg-side between mid-on and square leg to field wristy flicks and mid-wicket hits.',
    'Deep Mid-Wicket': 'Positioned near the leg-side boundary to catch high slog-sweeps and pull shots.',
    'Square Leg': 'Positioned square on the leg-side to field glance shots, pulls, and sweeps.',
    'Deep Square Leg': 'Placed on the leg-side boundary to catch aerial pull shots and hook shots.',
    'Fine Leg': 'Placed on the leg-side behind the stumps to field leg glances and hook shots.',
    'Deep Fine Leg': 'Boundary fielder positioned behind square on the leg-side to stop fine glances and hooks.',
    'Third Man': 'Positioned deep behind the slips on the off-side boundary to stop sliced cuts and late dabs.',
    'Deep Third Man': 'Deep boundary protection behind slips to stop late cuts, dabs, and top edges.',
    'Short Leg': 'Positioned close to the batter on the leg-side to catch defensive prods, glances, and bat-pad edges.',
    'Silly Point': 'Positioned very close to the batter on the off-side to catch bat-pad catches off spin bowling.'
};

function getRoleDescription(posName) {
    if (positionRoleMap[posName]) return positionRoleMap[posName];
    for (let key in positionRoleMap) {
        if (posName.toLowerCase().includes(key.toLowerCase())) {
            return positionRoleMap[key];
        }
    }
    return 'Positioned strategically on the field to stop runs and take catches according to bowling plans.';
}

function switchMode(mode) {
    if (mode === 'sets' && !isLoggedIn) {
        window.location.href = '/criclearn/student/login.php';
        return;
    }

    const setsContainer = document.getElementById('mode-sets-container');
    const singleContainer = document.getElementById('mode-single-container');
    const tabSetsBtn = document.getElementById('tab-sets-btn');
    const tabSingleBtn = document.getElementById('tab-single-btn');

    if (mode === 'sets') {
        if (setsContainer) setsContainer.style.display = 'block';
        singleContainer.style.display = 'none';
        if (tabSetsBtn) tabSetsBtn.classList.add('active');
        tabSingleBtn.classList.remove('active');
    } else {
        if (setsContainer) setsContainer.style.display = 'none';
        singleContainer.style.display = 'block';
        tabSingleBtn.classList.add('active');
        if (tabSetsBtn) tabSetsBtn.classList.remove('active');
    }
}

function selectPlayerInSet(playerNum) {
    activePlayerNumber = playerNum;
    const setData = fieldingSetsData[currentSetIndex];
    if (!setData) return;

    const positions = setData.positions;
    const playerPos = positions.find(p => p.player_number === playerNum) || { position_name: 'Fielder', x_coord: 250, y_coord: 250 };
    const roleDesc = getRoleDescription(playerPos.position_name);

    // Update Fielder Detail Panel in sidebar
    document.getElementById('fielder-badge').textContent = 'Player #' + playerNum + ' Role';
    document.getElementById('fielder-coords').textContent = '(X: ' + playerPos.x_coord + ', Y: ' + playerPos.y_coord + ')';
    document.getElementById('fielder-title').textContent = playerPos.position_name;
    document.getElementById('fielder-role-desc').textContent = roleDesc;

    // Highlight active pin & popup tooltip
    for (let p = 1; p <= 11; p++) {
        const pin = document.getElementById('player-pin-' + p);
        if (p === playerNum) {
            pin.classList.add('active');
        } else {
            pin.classList.remove('active');
        }
    }

    // Highlight active roster card
    const rosterCards = document.querySelectorAll('.roster-card');
    rosterCards.forEach(card => {
        if (card.getAttribute('data-player') === String(playerNum)) {
            card.classList.add('active');
        } else {
            card.classList.remove('active');
        }
    });
}

function selectSet(index) {
    if (index < 0 || index >= fieldingSetsData.length) return;
    currentSetIndex = index;

    const setData = fieldingSetsData[currentSetIndex];

    // Update Counter & Dropdown
    document.getElementById('set-counter').textContent = 'Field ' + (currentSetIndex + 1) + ' of ' + fieldingSetsData.length;
    document.getElementById('set-selector').value = currentSetIndex;

    // Update Strategy Info Panel
    document.getElementById('strategy-title').textContent = setData.set_name;
    document.getElementById('strategy-against').textContent = setData.best_against;
    document.getElementById('strategy-desc').textContent = setData.description;

    // Strategy badges
    const badgeStrategy = document.getElementById('badge-strategy');
    badgeStrategy.textContent = setData.strategy_type;
    if (setData.strategy_type.toLowerCase() === 'aggressive') {
        badgeStrategy.style.background = '#DC2626';
    } else if (setData.strategy_type.toLowerCase() === 'defensive') {
        badgeStrategy.style.background = '#2563EB';
    } else {
        badgeStrategy.style.background = '#059669';
    }

    const badgeBowling = document.getElementById('badge-bowling');
    badgeBowling.textContent = setData.bowling_type + ' Bowling';

    const badgeOvers = document.getElementById('badge-overs');
    badgeOvers.textContent = setData.recommended_overs;

    // Update 11 Player Markers with smooth transition and dynamic tooltips
    const positions = setData.positions;
    const rosterGrid = document.getElementById('roster-grid');
    rosterGrid.innerHTML = '';

    for (let i = 1; i <= 11; i++) {
        const playerPos = positions.find(p => p.player_number === i) || { position_name: 'Fielder', x_coord: 250, y_coord: 250 };
        const pin = document.getElementById('player-pin-' + i);
        const tag = document.getElementById('player-tag-' + i);
        const popupTitle = document.getElementById('popup-title-' + i);
        const popupDesc = document.getElementById('popup-desc-' + i);

        const leftPct = (playerPos.x_coord / 500) * 100;
        const topPct = (playerPos.y_coord / 500) * 100;

        pin.style.left = leftPct + '%';
        pin.style.top = topPct + '%';
        tag.textContent = playerPos.position_name;

        const roleDesc = getRoleDescription(playerPos.position_name);
        if (popupTitle) popupTitle.textContent = 'Player #' + i + ': ' + playerPos.position_name;
        if (popupDesc) popupDesc.textContent = roleDesc;

        // Render roster card
        const card = document.createElement('div');
        card.className = 'roster-card';
        card.setAttribute('data-player', i);
        card.innerHTML = '<span style="display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; border-radius:50%; background:#F59E0B; color:#FFF; font-weight:800; font-size:0.7rem;">' + i + '</span><span style="font-weight:600; color:#1E293B; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + playerPos.position_name + '</span>';
        
        card.addEventListener('click', function() {
            selectPlayerInSet(i);
        });
        card.addEventListener('mouseenter', function() {
            selectPlayerInSet(i);
        });

        rosterGrid.appendChild(card);
    }

    // Default select Player 1 in new set
    selectPlayerInSet(1);
}

function navigateSet(delta) {
    let newIndex = currentSetIndex + delta;
    if (newIndex < 0) newIndex = fieldingSetsData.length - 1;
    if (newIndex >= fieldingSetsData.length) newIndex = 0;
    selectSet(newIndex);
}

document.addEventListener('DOMContentLoaded', function() {
    // Attach click and hover handlers to 11 pins in sets mode
    for (let p = 1; p <= 11; p++) {
        const pin = document.getElementById('player-pin-' + p);
        if (pin) {
            pin.addEventListener('click', function() {
                selectPlayerInSet(p);
            });
            pin.addEventListener('mouseenter', function() {
                selectPlayerInSet(p);
            });
        }
    }

    // Initialize Tab 1 (Single Position Explorer JS)
    const markers = document.querySelectorAll('.field-marker');
    const listBtns = document.querySelectorAll('.pos-list-btn');

    const titleEl = document.getElementById('pos-title');
    const descEl = document.getElementById('pos-desc');
    const badgeEl = document.getElementById('pos-badge');
    const coordsEl = document.getElementById('pos-coords');

    function selectSinglePosition(id) {
        markers.forEach(m => {
            if (m.getAttribute('data-id') === String(id)) {
                m.classList.add('active');
                titleEl.textContent = m.getAttribute('data-name');
                descEl.textContent = m.getAttribute('data-desc');
                badgeEl.textContent = 'Position #' + m.getAttribute('data-id');
                coordsEl.textContent = '(X: ' + m.getAttribute('data-x') + ', Y: ' + m.getAttribute('data-y') + ')';
            } else {
                m.classList.remove('active');
            }
        });

        listBtns.forEach(b => {
            if (b.getAttribute('data-id') === String(id)) {
                b.classList.add('active');
            } else {
                b.classList.remove('active');
            }
        });
    }

    markers.forEach(m => {
        m.addEventListener('click', function() { selectSinglePosition(this.getAttribute('data-id')); });
        m.addEventListener('mouseenter', function() { selectSinglePosition(this.getAttribute('data-id')); });
    });

    listBtns.forEach(b => {
        b.addEventListener('click', function() { selectSinglePosition(this.getAttribute('data-id')); });
    });

    // Initialize Sets Trainer with Set 0 (logged-in students only)
    if (isLoggedIn && fieldingSetsData.length > 0) {
        selectSet(0);
    }
});
</script>

<?php include '../includes/footer.php'; ?>

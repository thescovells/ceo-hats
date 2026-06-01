<?php
// api.php - Handles AJAX game actions for live CEO Hats sessions
require_once 'config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$session_code = $_GET['session'] ?? $_POST['session'] ?? '';

if (empty($session_code)) {
    echo json_encode(['success' => false, 'error' => 'Session code is required.']);
    exit;
}

// 1. Fetch Session Details
try {
    $stmt = $pdo->prepare("SELECT * FROM ceo_hats_sessions WHERE session_code = ?");
    $stmt->execute([$session_code]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        echo json_encode(['success' => false, 'error' => 'Invalid session code.']);
        exit;
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error.']);
    exit;
}

// Helper to check if current logged-in user owns the session
function isSessionOwner($session, $pdo) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    $user_id = $_SESSION['user_id'];
    $email = $_SESSION['email'] ?? '';
    if (isMasterAdmin($email)) {
        return true;
    }

    if ($session['deck_id'] === 'default') {
        return false; // Only master admin owns default deck
    }

    try {
        $stmt = $pdo->prepare("SELECT id FROM ceo_hats_decks WHERE deck_id = ? AND user_id = ?");
        $stmt->execute([$session['deck_id'], $user_id]);
        return (bool)$stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

// Prefix for isolating session data in PHP session
$team_session_key = 'team_name_' . $session_code;
$temp_team_key = 'temp_team_' . $session_code;

// Set up temporary team token if not already in session
if (!isset($_SESSION[$temp_team_key])) {
    $_SESSION[$temp_team_key] = 'Temp_' . bin2hex(random_bytes(6));
}
$temp_team = $_SESSION[$temp_team_key];

switch ($action) {
    case 'get_claims':
        try {
            // Get all claims
            $stmt = $pdo->prepare("SELECT card_name, team_name FROM ceo_hats_claims WHERE session_code = ?");
            $stmt->execute([$session_code]);
            $claims_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $claims = [];
            foreach ($claims_list as $c) {
                $claims[$c['card_name']] = $c['team_name'];
            }

            // Get current team name if registered
            $my_team = $_SESSION[$team_session_key] ?? null;

            // Find if this team has claimed any card (checking both actual and temporary name)
            $my_claim = null;
            foreach ($claims as $card => $team) {
                if (($my_team !== null && strcasecmp($team, $my_team) === 0) || strcasecmp($team, $temp_team) === 0) {
                    $my_claim = $card;
                }
            }

            echo json_encode([
                'success' => true,
                'claims' => $claims,
                'my_team' => $my_team,
                'temp_team' => $temp_team,
                'my_claim' => $my_claim,
                'session_status' => $session['status']
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Failed to fetch claims.']);
        }
        break;

    case 'set_team':
        $team_name = trim($_POST['team_name'] ?? '');
        if (empty($team_name)) {
            echo json_encode(['success' => false, 'error' => 'Team name cannot be empty.']);
            exit;
        }

        if (strlen($team_name) > 50) {
            echo json_encode(['success' => false, 'error' => 'Team name is too long (max 50 chars).']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Check if actual team name is already taken in this session by another claim
            $stmt = $pdo->prepare("SELECT card_name FROM ceo_hats_claims WHERE session_code = ? AND team_name = ?");
            $stmt->execute([$session_code, $team_name]);
            if ($stmt->fetch()) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => "Team name '{$team_name}' is already taken."]);
                exit;
            }

            // Check if this temp_team claimed a card, and if so update that row to use the new actual team name
            $stmt = $pdo->prepare("UPDATE ceo_hats_claims SET team_name = ? WHERE session_code = ? AND team_name = ?");
            $stmt->execute([$team_name, $session_code, $temp_team]);

            $pdo->commit();
            
            // Save team name in isolated session variable
            $_SESSION[$team_session_key] = $team_name;
            echo json_encode(['success' => true, 'team_name' => $team_name]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['success' => false, 'error' => 'Failed to save team name. Please try again.']);
        }
        break;

    case 'claim':
        if ($session['status'] !== 'active') {
            echo json_encode(['success' => false, 'error' => 'This session is closed. No claims allowed.']);
            exit;
        }

        $my_team = $_SESSION[$team_session_key] ?? '';
        $effective_team = !empty($my_team) ? $my_team : $temp_team;

        $card_name = trim($_POST['card_name'] ?? '');
        if (empty($card_name)) {
            echo json_encode(['success' => false, 'error' => 'Card name is required.']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // 1. Check if team has already claimed a card (using either actual team name or temp_team)
            if (!empty($my_team)) {
                $stmt = $pdo->prepare("SELECT card_name FROM ceo_hats_claims WHERE session_code = ? AND (team_name = ? OR team_name = ?)");
                $stmt->execute([$session_code, $my_team, $temp_team]);
            } else {
                $stmt = $pdo->prepare("SELECT card_name FROM ceo_hats_claims WHERE session_code = ? AND team_name = ?");
                $stmt->execute([$session_code, $temp_team]);
            }
            $existing_team_claim = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing_team_claim) {
                $pdo->rollBack();
                $display_team = !empty($my_team) ? $my_team : "Your team";
                echo json_encode([
                    'success' => false, 
                    'error' => "'{$display_team}' has already claimed {$existing_team_claim['card_name']}. Limit: 1 CEO per team."
                ]);
                exit;
            }

            // 2. Check if card has already been claimed by someone else
            $stmt = $pdo->prepare("SELECT team_name FROM ceo_hats_claims WHERE session_code = ? AND card_name = ?");
            $stmt->execute([$session_code, $card_name]);
            $existing_card_claim = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing_card_claim) {
                $pdo->rollBack();
                $display_claimant = (strpos($existing_card_claim['team_name'], 'Temp_') === 0) ? "another team (pending registration)" : "'{$existing_card_claim['team_name']}'";
                echo json_encode([
                    'success' => false, 
                    'error' => "{$card_name} has already been claimed by {$display_claimant}."
                ]);
                exit;
            }

            // 3. Make claim
            $stmt = $pdo->prepare("INSERT INTO ceo_hats_claims (session_code, card_name, team_name) VALUES (?, ?, ?)");
            $stmt->execute([$session_code, $card_name, $effective_team]);

            $pdo->commit();
            echo json_encode(['success' => true]);

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() == 23000 || strpos($e->getMessage(), 'UNIQUE') !== false) {
                echo json_encode(['success' => false, 'error' => 'This CEO or your team already has a claim.']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Claim failed. Please try again.']);
            }
        }
        break;

    case 'release_claim':
        try {
            $stmt = $pdo->prepare("DELETE FROM ceo_hats_claims WHERE session_code = ? AND team_name = ?");
            $stmt->execute([$session_code, $temp_team]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Failed to release claim.']);
        }
        break;

    case 'reset_claims':
        if (!isSessionOwner($session, $pdo)) {
            echo json_encode(['success' => false, 'error' => 'Permission denied. Only the deck owner can reset claims.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM ceo_hats_claims WHERE session_code = ?");
            $stmt->execute([$session_code]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Database error resetting claims.']);
        }
        break;

    case 'close_session':
        if (!isSessionOwner($session, $pdo)) {
            echo json_encode(['success' => false, 'error' => 'Permission denied. Only the deck owner can close sessions.']);
            exit;
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("DELETE FROM ceo_hats_claims WHERE session_code = ?");
            $stmt->execute([$session_code]);
            $stmt = $pdo->prepare("DELETE FROM ceo_hats_sessions WHERE session_code = ?");
            $stmt->execute([$session_code]);
            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['success' => false, 'error' => 'Database error deleting session.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action.']);
        break;
}
?>

<?php
// session_monitor.php - Live facilitator monitor for CEO Hats sessions
require_once 'config.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$session_code = $_GET['session'] ?? '';

if (empty($session_code)) {
    die("Session code is required.");
}

// 1. Fetch Session Details
try {
    $stmt = $pdo->prepare("SELECT * FROM ceo_hats_sessions WHERE session_code = ?");
    $stmt->execute([$session_code]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        die("Invalid session code.");
    }
} catch (PDOException $e) {
    die("Database error fetching session.");
}

// 2. Verify Session Owner
$user_id = $_SESSION['user_id'];
$email = $_SESSION['email'] ?? '';
$is_master = isMasterAdmin($email);
$has_permission = false;

if ($is_master) {
    $has_permission = true;
} else {
    if ($session['deck_id'] !== 'default') {
        try {
            $stmt = $pdo->prepare("SELECT id FROM ceo_hats_decks WHERE deck_id = ? AND user_id = ?");
            $stmt->execute([$session['deck_id'], $user_id]);
            if ($stmt->fetch()) {
                $has_permission = true;
            }
        } catch (PDOException $e) {
            // error
        }
    }
}

if (!$has_permission) {
    die("Access denied. You do not own this session.");
}

// 3. Load Cards in Deck
$deck_id = $session['deck_id'];
$csv_path = __DIR__ . '/data/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $deck_id) . '.csv';

if (!file_exists($csv_path)) {
    $csv_path = __DIR__ . '/data/default.csv';
}

$cards = [];
if (file_exists($csv_path) && ($handle = fopen($csv_path, "r")) !== FALSE) {
    $headers = fgetcsv($handle, 1000, ",", '"', '\\');
    
    // Normalize headers by trimming BOM and whitespace
    if ($headers) {
        $headers[0] = preg_replace('/^[\x{FEFF}\x{EF}\x{BB}\x{BF}]+/u', '', $headers[0]);
        $headers = array_map('trim', $headers);
    }

    while (($data = fgetcsv($handle, 1000, ",", '"', '\\')) !== FALSE) {
        if (count($headers) == count($data)) {
            $cards[] = array_combine($headers, $data);
        }
    }
    fclose($handle);
} else {
    die("Deck card data not found.");
}

// 4. Construct Share Link & QR Code
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$share_url = $protocol . $_SERVER['HTTP_HOST'] . $cookie_path . '?session=' . $session_code;
$qr_code_url = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&margin=15&data=" . urlencode($share_url);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Workshop Monitor - Code: <?php echo htmlspecialchars($session_code); ?></title>
    <!-- Tailwind CSS v4 CDN -->
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
        .font-playfair {
            font-family: 'Playfair Display', serif;
        }
        .glass-panel {
            background: rgba(30, 41, 59, 0.45);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.5);
        }
        .pulsing-dot {
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulse 1.8s infinite;
        }
        @keyframes pulse {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            70% {
                transform: scale(1);
                box-shadow: 0 0 0 8px rgba(16, 185, 129, 0);
            }
            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 antialiased min-h-screen flex flex-col">

    <!-- Background Decoration Blur -->
    <div class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
        <div class="absolute w-[600px] h-[600px] bg-blue-650 rounded-full blur-[160px] opacity-10 top-[-10%] left-[-15%]"></div>
        <div class="absolute w-[600px] h-[600px] bg-purple-650 rounded-full blur-[160px] opacity-10 bottom-[-10%] right-[-15%]"></div>
    </div>

    <!-- Navigation Header -->
    <nav class="relative z-10 border-b border-white/5 bg-slate-950/80 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center space-x-3">
                    <span class="text-xl font-extrabold tracking-tighter text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-purple-400">CEO Hats</span>
                    <span class="text-white/20">|</span>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">Workshop Facilitator</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-xs font-bold text-slate-400 hover:text-white uppercase tracking-wider transition-colors">
                        &larr; Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Screen View -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-6 lg:px-8 py-8 flex flex-col lg:flex-row gap-8">
        
        <!-- Left Side: Workshop Join Info (QR & Stats) -->
        <div class="w-full lg:w-[350px] shrink-0 space-y-6">
            
            <!-- Scan to Join Card -->
            <div class="glass-panel rounded-3xl p-6 text-center space-y-5">
                <div class="space-y-1">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 pulsing-dot mr-2"></span>
                        <span id="status-text">Active Session</span>
                    </span>
                    <h2 class="text-2xl font-extrabold text-white tracking-tight pt-2">Scan to Join</h2>
                    <p class="text-xs text-slate-400">Scan code to claim your Celebrity CEO Card</p>
                </div>

                <!-- Big QR Code Container -->
                <div class="bg-white p-3.5 rounded-2xl inline-block shadow-inner">
                    <img src="<?php echo htmlspecialchars($qr_code_url); ?>" alt="QR Code to Join" class="w-56 h-56">
                </div>

                <!-- URL -->
                <div class="text-[10px] text-slate-500 font-mono break-all bg-slate-950/40 p-2.5 rounded-xl border border-white/5 select-all">
                    <?php echo htmlspecialchars($share_url); ?>
                </div>
            </div>

            <!-- Claim Stats Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-6">
                <div class="flex justify-between items-center pb-3 border-b border-white/5">
                    <h3 class="text-sm font-bold text-white uppercase tracking-wider">Workshop Status</h3>
                    <div class="flex space-x-1.5">
                        <span class="text-[10px] bg-blue-500/10 text-blue-400 border border-blue-500/20 px-2 py-0.5 rounded font-mono font-bold" id="stat-claimed">0</span>
                        <span class="text-[10px] bg-slate-800 text-slate-400 border border-white/5 px-2 py-0.5 rounded font-mono font-bold" id="stat-available"><?php echo count($cards); ?></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-slate-900/40 border border-white/5 p-3 rounded-xl text-center">
                        <span class="block text-2xl font-black text-blue-400" id="stats-pct">0%</span>
                        <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Claimed</span>
                    </div>
                    <div class="bg-slate-900/40 border border-white/5 p-3 rounded-xl text-center">
                        <span class="block text-2xl font-black text-slate-355" id="stats-total"><?php echo count($cards); ?></span>
                        <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Total CEOs</span>
                    </div>
                </div>

                <div class="space-y-3">
                    <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Active Teams</h4>
                    <div id="claimed-teams-list" class="space-y-2 max-h-56 overflow-y-auto pr-1">
                        <!-- Injected by JS -->
                        <p class="text-xs text-slate-500 italic">No teams registered yet.</p>
                    </div>
                </div>

                <!-- Admin Action Buttons (Subtle design) -->
                <div class="pt-4 border-t border-white/5 flex gap-3 font-sans">
                    <button id="btn-reset" class="flex-1 bg-slate-900 hover:bg-slate-800 border border-white/5 hover:border-white/10 text-slate-300 font-bold py-2 rounded-xl text-xs transition-all cursor-pointer">
                        Reset Claims
                    </button>
                    <button id="btn-close" class="flex-1 bg-red-950/40 hover:bg-red-950/60 border border-red-500/20 hover:border-red-500/35 text-red-400 font-bold py-2 rounded-xl text-xs transition-all cursor-pointer">
                        Close Session
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Side: Beautiful Grid of CEOs -->
        <div class="flex-1 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-bold text-white uppercase tracking-wider font-playfair">Celebrity CEO Deck Status</h3>
                <span class="text-xs text-slate-400 font-sans">Updates in real time</span>
            </div>

            <!-- Cards Grid Layout -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-5 font-sans" id="cards-grid">
                <?php foreach ($cards as $index => $card): 
                    $fallbackImg = "https://ui-avatars.com/api/?name=" . urlencode($card['name']) . "&background=0f172a&color=64748b&size=256";
                    $cardImg = "/ceo-hats/assets/images/" . $card['image_filename'];
                ?>
                    <div class="card-grid-item relative aspect-[2/3] rounded-2xl bg-slate-900/60 border border-white/5 shadow-xl overflow-hidden transition-all duration-500 flex flex-col group" data-card-name="<?php echo htmlspecialchars($card['name']); ?>">
                        
                        <!-- Image Container -->
                        <div class="h-1/2 w-full relative overflow-hidden bg-slate-950">
                            <img src="<?php echo htmlspecialchars($cardImg); ?>" onerror="this.src='<?php echo $fallbackImg; ?>'" class="ceo-img w-full h-full object-cover grayscale contrast-110 brightness-[0.8] transition-all duration-700" alt="<?php echo htmlspecialchars($card['name']); ?>">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900 to-transparent"></div>
                            
                            <!-- Confirmed Claim Overlay -->
                            <div class="claim-overlay absolute inset-0 bg-emerald-950/35 opacity-0 flex flex-col items-center justify-center text-center p-4 transition-all duration-500 z-10 pointer-events-none">
                                <span class="text-3xl mb-1 filter drop-shadow-md">👑</span>
                                <span class="text-[9px] font-bold text-emerald-400 uppercase tracking-widest">Claimed By</span>
                                <span class="claimed-team-name text-sm font-black text-white mt-1.5 select-all truncate max-w-full leading-tight font-playfair animate-fade-in"></span>
                            </div>
                            
                            <!-- Pending Claim Overlay -->
                            <div class="pending-overlay absolute inset-0 bg-amber-950/35 opacity-0 flex flex-col items-center justify-center text-center p-4 transition-all duration-500 z-10 pointer-events-none">
                                <span class="text-3xl mb-1 animate-bounce">🔒</span>
                                <span class="text-[9px] font-bold text-amber-400 uppercase tracking-widest">Claiming...</span>
                                <span class="text-xs text-slate-200 mt-1.5 font-medium leading-tight">Pending Registration</span>
                            </div>
                        </div>

                        <!-- Card details -->
                        <div class="h-1/2 p-4 flex flex-col justify-between text-left relative z-20">
                            <div class="space-y-1">
                                <h4 class="text-sm font-bold text-slate-200 tracking-tight leading-tight group-hover:text-white transition-colors font-playfair"><?php echo htmlspecialchars($card['name']); ?></h4>
                                <p class="text-blue-400 font-semibold text-[10px] uppercase tracking-wider leading-none"><?php echo htmlspecialchars($card['company']); ?></p>
                            </div>
                            
                            <div class="space-y-2">
                                <span class="inline-block text-[9px] bg-slate-800 text-slate-400 font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">
                                    <?php echo htmlspecialchars($card['archetype']); ?>
                                </span>
                                <div class="status-badge-container">
                                    <span class="inline-flex items-center text-[9px] font-bold uppercase tracking-wider text-slate-400 bg-slate-800/40 border border-white/5 px-2.5 py-1 rounded-full w-full justify-center">
                                        ● Available
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <footer class="relative z-10 w-full max-w-7xl mx-auto px-6 py-6 text-center border-t border-white/5 text-slate-600 text-xs">
        <p>&copy; <?php echo date('Y'); ?> CEO Hats. Powered by Heddle.work. All rights reserved.</p>
    </footer>

    <script>
        const SESSION_CODE = <?php echo json_encode($session_code); ?>;

        // Poll API
        let pollInterval;
        
        async function fetchClaims() {
            try {
                const response = await fetch(`api.php?action=get_claims&session=${SESSION_CODE}`);
                const data = await response.json();
                
                if (data.success) {
                    updateMonitorUI(data);
                } else {
                    console.error('Error fetching claims:', data.error);
                }
            } catch (err) {
                console.error('Polling error:', err);
            }
        }

        function updateMonitorUI(data) {
            const claims = data.claims || {};
            const totalCards = <?php echo count($cards); ?>;
            const claimedCount = Object.keys(claims).length;
            const availableCount = totalCards - claimedCount;

            // Update stats
            document.getElementById('stat-claimed').textContent = claimedCount;
            document.getElementById('stat-available').textContent = availableCount;
            
            // Calculate percentage
            const pct = totalCards > 0 ? Math.round((claimedCount / totalCards) * 100) : 0;
            document.getElementById('stats-pct').textContent = pct + '%';

            // Update session status text
            const isClosed = data.session_status === 'closed';
            const statusText = document.getElementById('status-text');
            if (isClosed) {
                statusText.textContent = 'Session Closed';
                statusText.parentElement.className = 'inline-flex items-center px-3 py-1 rounded-full text-[10px] font-bold bg-red-500/10 text-red-400 border border-red-500/20 uppercase tracking-wider';
                const dot = statusText.parentElement.querySelector('.pulsing-dot');
                if (dot) dot.remove();
            }

            // Update active teams list
            const teamListEl = document.getElementById('claimed-teams-list');
            teamListEl.innerHTML = '';
            
            // Separate final claims vs pending claims
            let finalClaimsCount = 0;
            for (const [card, team] of Object.entries(claims)) {
                if (!team.startsWith('Temp_')) {
                    finalClaimsCount++;
                    const item = document.createElement('div');
                    item.className = 'bg-slate-900/60 border border-white/5 px-3 py-2 rounded-xl flex items-center justify-between text-xs font-semibold';
                    item.innerHTML = `
                        <span class="text-slate-200">${escapeHtml(team)}</span>
                        <span class="text-[9px] bg-blue-500/10 text-blue-400 px-2 py-0.5 rounded border border-blue-500/20">${escapeHtml(card)}</span>
                    `;
                    teamListEl.appendChild(item);
                }
            }

            if (finalClaimsCount === 0) {
                teamListEl.innerHTML = '<p class="text-xs text-slate-550 italic">No teams claimed yet.</p>';
            }

            // Update individual card grid item states
            const gridItems = document.querySelectorAll('.card-grid-item');
            gridItems.forEach(item => {
                const cardName = item.getAttribute('data-card-name');
                const imgEl = item.querySelector('.ceo-img');
                const claimOverlay = item.querySelector('.claim-overlay');
                const pendingOverlay = item.querySelector('.pending-overlay');
                const badgeContainer = item.querySelector('.status-badge-container');
                
                const claimedBy = claims[cardName];
                
                if (claimedBy) {
                    const isPending = claimedBy.startsWith('Temp_');
                    
                    if (isPending) {
                        // Pending claim state
                        item.className = "card-grid-item relative aspect-[2/3] rounded-2xl bg-slate-900/60 border border-amber-500/50 shadow-xl overflow-hidden transition-all duration-500 flex flex-col scale-[1.02] shadow-amber-950/10";
                        if (imgEl) {
                            imgEl.className = "ceo-img w-full h-full object-cover grayscale contrast-110 brightness-[0.7] transition-all duration-700";
                        }
                        if (claimOverlay) claimOverlay.style.opacity = '0';
                        if (pendingOverlay) pendingOverlay.style.opacity = '1';
                        
                        if (badgeContainer) {
                            badgeContainer.innerHTML = `
                                <span class="inline-flex items-center text-[9px] font-bold uppercase tracking-wider text-amber-400 bg-amber-950/40 border border-amber-800/40 px-2.5 py-1 rounded-full w-full justify-center">
                                    ● Claiming...
                                </span>
                            `;
                        }
                    } else {
                        // Confirmed claim state
                        item.className = "card-grid-item relative aspect-[2/3] rounded-2xl bg-slate-900/60 border border-emerald-500/50 shadow-2xl overflow-hidden transition-all duration-500 flex flex-col scale-[1.02] shadow-emerald-950/10";
                        if (imgEl) {
                            imgEl.className = "ceo-img w-full h-full object-cover contrast-100 brightness-[1.02] transition-all duration-700";
                        }
                        if (pendingOverlay) pendingOverlay.style.opacity = '0';
                        if (claimOverlay) {
                            claimOverlay.style.opacity = '1';
                            const teamNameEl = claimOverlay.querySelector('.claimed-team-name');
                            if (teamNameEl) teamNameEl.textContent = claimedBy;
                        }
                        
                        if (badgeContainer) {
                            badgeContainer.innerHTML = `
                                <span class="inline-flex items-center text-[9px] font-bold uppercase tracking-wider text-emerald-400 bg-emerald-950/40 border border-emerald-800/40 px-2.5 py-1 rounded-full w-full justify-center">
                                    ● Claimed
                                </span>
                            `;
                        }
                    }
                } else {
                    // Available state
                    item.className = "card-grid-item relative aspect-[2/3] rounded-2xl bg-slate-900/60 border border-white/5 shadow-xl overflow-hidden transition-all duration-500 flex flex-col group";
                    if (imgEl) {
                        imgEl.className = "ceo-img w-full h-full object-cover grayscale contrast-110 brightness-[0.8] transition-all duration-700";
                    }
                    if (claimOverlay) claimOverlay.style.opacity = '0';
                    if (pendingOverlay) pendingOverlay.style.opacity = '0';
                    
                    if (badgeContainer) {
                        badgeContainer.innerHTML = `
                            <span class="inline-flex items-center text-[9px] font-bold uppercase tracking-wider text-slate-400 bg-slate-800/40 border border-white/5 px-2.5 py-1 rounded-full w-full justify-center">
                                ● Available
                            </span>
                        `;
                    }
                }
            });
        }

        function escapeHtml(unsafe) {
            return unsafe
                 .replace(/&/g, "&amp;")
                 .replace(/</g, "&lt;")
                 .replace(/>/g, "&gt;")
                 .replace(/"/g, "&quot;")
                 .replace(/'/g, "&#039;");
        }

        // Action Handlers
        document.getElementById('btn-reset').addEventListener('click', async () => {
            if (!confirm('Are you sure you want to reset all claims? This will allow teams to claim new cards.')) {
                return;
            }
            try {
                const response = await fetch(`api.php?action=reset_claims&session=${SESSION_CODE}`, {
                    method: 'POST'
                });
                const data = await response.json();
                if (data.success) {
                    fetchClaims();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (err) {
                alert('Request failed');
            }
        });

        document.getElementById('btn-close').addEventListener('click', async () => {
            if (!confirm('Are you sure you want to close this session? This will delete the session entirely and return you to the dashboard.')) {
                return;
            }
            try {
                const response = await fetch(`api.php?action=close_session&session=${SESSION_CODE}`, {
                    method: 'POST'
                });
                const data = await response.json();
                if (data.success) {
                    window.location.href = 'dashboard.php';
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (err) {
                alert('Request failed');
            }
        });

        // Initialize polling
        fetchClaims();
        pollInterval = setInterval(fetchClaims, 2000);
    </script>
</body>
</html>

<?php
require_once 'config.php';

$session_code = $_GET['session'] ?? '';
$session = null;
$deck_id = null;
$message = '';
$show_landing = false;

if (!empty($session_code)) {
    // Load session
    try {
        $stmt = $pdo->prepare("SELECT * FROM ceo_hats_sessions WHERE session_code = ?");
        $stmt->execute([$session_code]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($session) {
            $deck_id = $session['deck_id'];
            $show_landing = false;
        } else {
            // Invalid session
            $show_landing = true;
            $message = "Invalid session code.";
        }
    } catch (PDOException $e) {
        $show_landing = true;
        $message = "Database error loading session.";
    }
} else {
    // Check if a specific deck is requested
    $show_landing = !isset($_GET['deck']);
    if (!$show_landing) {
        $deck_id = $_GET['deck'] ?? 'default';
    }
}

$cards = [];
$cards_json = '[]';
$shared_provs = [];

if (!$show_landing && $deck_id) {
    // Fetch deck shared provocations from database if it exists
    try {
        $stmt = $pdo->prepare("SELECT shared_prov_1, shared_prov_2, shared_prov_3 FROM ceo_hats_decks WHERE deck_id = ?");
        $stmt->execute([$deck_id]);
        $db_deck = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($db_deck) {
            if (!empty(trim($db_deck['shared_prov_1'] ?? ''))) $shared_provs[] = trim($db_deck['shared_prov_1']);
            if (!empty(trim($db_deck['shared_prov_2'] ?? ''))) $shared_provs[] = trim($db_deck['shared_prov_2']);
            if (!empty(trim($db_deck['shared_prov_3'] ?? ''))) $shared_provs[] = trim($db_deck['shared_prov_3']);
        }
    } catch (PDOException $e) {
        // Fallback below
    }
    
    // Fallback if empty
    if (empty($shared_provs)) {
        $shared_provs[] = "What is the very first thing they would change about our customer experience?";
    }

    $csv_path = __DIR__ . '/data/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $deck_id) . '.csv';

    if (!file_exists($csv_path)) {
        $csv_path = __DIR__ . '/data/default.csv';
    }

    if (file_exists($csv_path) && ($handle = fopen($csv_path, "r")) !== FALSE) {
        $headers = fgetcsv($handle, 1000, ",", '"', '\\');
        
        // Normalize headers by trimming BOM and whitespace
        if ($headers) {
            $headers[0] = preg_replace('/^[\x{FEFF}\x{EF}\x{BB}\x{BF}]+/u', '', $headers[0]);
            $headers = array_map('trim', $headers);
        }

        while (($data = fgetcsv($handle, 1000, ",", '"', '\\')) !== FALSE) {
            if (count($headers) == count($data)) {
                $card = array_combine($headers, $data);
                // Parse style bullets
                $card['style_bullets_array'] = explode('|', $card['style_bullets']);
                $cards[] = $card;
            }
        }
        fclose($handle);
    } else {
        die("No deck data found.");
    }

    // Convert to JSON for JS
    $cards_json = json_encode($cards, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
}
?>

<?php if ($show_landing): ?>
    <?php
    $app_slug = 'ceo-hats';
    $page_title = 'CEO Hats - Strategy & Workshop Facilitation Tool';
    require_once __DIR__ . '/header.php';
    ?>

    <main class="flex-grow bg-slate-900 text-slate-100 relative overflow-hidden">
        <!-- Background Decoration inside main area -->
        <div class="absolute inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
            <div class="absolute w-[500px] h-[500px] bg-blue-600 rounded-full blur-[140px] opacity-10 top-[-10%] left-[-10%]"></div>
            <div class="absolute w-[500px] h-[500px] bg-purple-600 rounded-full blur-[140px] opacity-10 bottom-[-10%] right-[-10%]"></div>
        </div>

        <div class="relative z-10 max-w-6xl mx-auto px-6 py-6 flex flex-col min-h-[70vh]">
            <?php if (!empty($message)): ?>
                <div class="w-full mb-8">
                    <div class="p-4 rounded-xl border border-red-500/20 bg-red-500/10 text-red-400 text-sm font-medium">
                        ⚠️ <?php echo htmlspecialchars($message); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Hero Section -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-12 items-center py-12 md:py-20">
                <!-- Left: Text Content -->
                <div class="md:col-span-7 space-y-6 text-left">
                    <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-blue-500/10 border border-blue-500/20 text-xs font-semibold text-blue-400">
                        <span>⚡ Facilitator Deck Builder Active</span>
                    </div>
                    <h2 class="text-4xl sm:text-5xl md:text-6xl font-extrabold tracking-tight leading-tight text-white font-playfair">
                        Unleash Iconic <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-indigo-400 to-purple-400">Mindsets</span> in Your Strategy Sessions
                    </h2>
                    <p class="text-slate-300 text-base sm:text-lg max-w-xl font-light leading-relaxed font-sans">
                        A premium, mobile-first workshop tool that transforms strategic brainstorming. Run live claiming sessions where teams rush to claim their preferred Celebrity CEO's mindset to tackle business challenges.
                    </p>
                    
                    <div class="flex flex-col sm:flex-row gap-4 pt-4">
                        <a href="/ceo-hats/index.php?deck=default" class="inline-flex justify-center items-center px-6 py-3.5 border border-transparent text-base font-bold rounded-xl text-white bg-blue-600 hover:bg-blue-700 shadow-xl transition-all hover:scale-105 active:scale-95 text-center cursor-pointer">
                            🚀 Try the Demo Deck
                        </a>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="/ceo-hats/dashboard.php" class="inline-flex justify-center items-center px-6 py-3.5 border border-white/10 text-base font-bold rounded-xl text-slate-300 bg-slate-800/80 hover:bg-slate-800 hover:text-white backdrop-blur-md transition-all hover:scale-105 active:scale-95 text-center cursor-pointer">
                                Go to Dashboard
                            </a>
                        <?php else: ?>
                            <a href="/ceo-hats/login.php" class="inline-flex justify-center items-center px-6 py-3.5 border border-white/10 text-base font-bold rounded-xl text-slate-300 bg-slate-800/80 hover:bg-slate-800 hover:text-white backdrop-blur-md transition-all hover:scale-105 active:scale-95 text-center cursor-pointer">
                                Create / Edit Decks
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right: Visual Stack Preview -->
                <div class="md:col-span-5 flex justify-center relative py-8">
                    <div class="relative w-64 sm:w-72 aspect-[2/3] transform rotate-[-3deg] hover:rotate-0 transition-transform duration-500 cursor-pointer group">
                        <!-- Background Card 2 -->
                        <div class="absolute inset-0 bg-slate-800/30 backdrop-blur-md border border-white/5 rounded-3xl transform translate-x-4 -translate-y-4 rotate-[6deg] opacity-40 shadow-2xl"></div>
                        <!-- Background Card 1 -->
                        <div class="absolute inset-0 bg-slate-800/60 backdrop-blur-md border border-white/5 rounded-3xl transform translate-x-2 -translate-y-2 rotate-[3deg] opacity-70 shadow-2xl"></div>
                        
                        <!-- Top Preview Card -->
                        <div class="absolute inset-0 bg-gradient-to-br from-slate-800 to-slate-900 border border-white/20 rounded-3xl shadow-2xl overflow-hidden flex flex-col">
                            <div class="h-1/2 w-full relative">
                                <img src="/ceo-hats/assets/images/steve_jobs.png" onerror="this.src='https://ui-avatars.com/api/?name=Steve+Jobs&background=3b82f6&color=fff&size=256'" alt="Steve Jobs" class="w-full h-full object-cover grayscale contrast-110 brightness-95">
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-900 to-transparent"></div>
                                <div class="absolute bottom-4 left-4">
                                    <h3 class="text-xl font-bold text-white font-playfair">Steve Jobs</h3>
                                    <p class="text-xs text-blue-400 font-semibold tracking-wider uppercase">Apple</p>
                                </div>
                            </div>
                            <div class="h-1/2 p-5 flex flex-col items-center justify-center text-center space-y-3">
                                <span class="inline-block badge-gradient text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                                    The Visionary Dictator
                                </span>
                                <p class="text-xs text-slate-400 italic">"What product or service line would they instantly kill tomorrow?"</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- How it works section -->
        <section class="border-t border-white/10 bg-slate-950/40 py-20 relative z-10">
            <div class="max-w-6xl mx-auto px-6">
                <div class="text-center max-w-2xl mx-auto space-y-4 mb-16">
                    <h3 class="text-3xl font-extrabold text-white font-playfair">
                        How CEO Hats Elevates Strategy Play
                    </h3>
                    <p class="text-slate-400 text-sm leading-relaxed font-light">
                        Designed to preserve high-energy, human-to-human engagement in the meeting room while using a digital deck as the catalyst.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Step 1 -->
                    <div class="bg-slate-800/40 border border-white/5 p-8 rounded-2xl space-y-4 backdrop-blur-md">
                        <div class="w-12 h-12 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400 font-bold text-lg font-mono">
                            01
                        </div>
                        <h4 class="text-lg font-bold text-white font-playfair">Rush &amp; Claim</h4>
                        <p class="text-slate-400 text-xs sm:text-sm leading-relaxed">
                            Facilitators start a live session. Teams join on their mobile devices and rush to claim their preferred CEO mindset before another group locks them out.
                        </p>
                    </div>

                    <!-- Step 2 -->
                    <div class="bg-slate-800/40 border border-white/5 p-8 rounded-2xl space-y-4 backdrop-blur-md">
                        <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold text-lg font-mono">
                            02
                        </div>
                        <h4 class="text-lg font-bold text-white font-playfair">Trigger Provocations</h4>
                        <p class="text-slate-400 text-xs sm:text-sm leading-relaxed">
                            Flip your card to expose the custom "1+2 formula": a global shared provocation and two hyper-focused, CEO-specific business model challenges.
                        </p>
                    </div>

                    <!-- Step 3 -->
                    <div class="bg-slate-800/40 border border-white/5 p-8 rounded-2xl space-y-4 backdrop-blur-md">
                        <div class="w-12 h-12 rounded-xl bg-purple-500/10 border border-purple-500/30 flex items-center justify-center text-purple-400 font-bold text-lg font-mono">
                            03
                        </div>
                        <h4 class="text-lg font-bold text-white font-playfair">Ideate on Post-Its</h4>
                        <p class="text-slate-400 text-xs sm:text-sm leading-relaxed">
                            Keep the focus in the room. Teams brainstorm rapid-fire answers and pin them to physical walls, keeping collaboration tactile, high-energy, and interactive.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features & AI Integration -->
        <section class="py-20 max-w-6xl mx-auto px-6 grid grid-cols-1 md:grid-cols-2 gap-16 items-center relative z-10">
            <div class="space-y-6">
                <h3 class="text-3xl font-extrabold text-white font-playfair">
                    Custom Decks in Seconds with AI
                </h3>
                <p class="text-slate-350 font-light leading-relaxed text-sm sm:text-base font-sans">
                    Need a custom deck focused on healthcare, logistics, or web design? Our built-in **AI Prompt Generator** lets you copy a tailored template directly to Claude or ChatGPT to instantly output structured CSVs. Upload them directly in your facilitator dashboard to deploy instantly.
                </p>
                <div class="space-y-3 pt-2 font-sans">
                    <div class="flex items-start space-x-3 text-xs sm:text-sm text-slate-350">
                        <svg class="w-5 h-5 text-blue-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        <span>Fully editable cards via Web UI or CSV uploads</span>
                    </div>
                    <div class="flex items-start space-x-3 text-xs sm:text-sm text-slate-350">
                        <svg class="w-5 h-5 text-blue-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        <span>Responsive design works flawlessly on phones, tablets, or projectors</span>
                    </div>
                    <div class="flex items-start space-x-3 text-xs sm:text-sm text-slate-350">
                        <svg class="w-5 h-5 text-blue-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        <span>Standard session progress auto-saves locally</span>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-slate-800 to-slate-950 border border-white/10 p-6 sm:p-8 rounded-3xl shadow-2xl relative overflow-hidden group">
                <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-purple-500/10 rounded-full blur-3xl"></div>
                <div class="space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-purple-400">Facilitator Dashboard Preview</h4>
                    <div class="space-y-3">
                        <div class="bg-slate-900/80 border border-white/5 p-4 rounded-xl flex items-center justify-between">
                            <div class="space-y-1">
                                <p class="text-sm font-bold text-white">Acme Strategy 2026</p>
                                <p class="text-[10px] text-slate-500 font-mono">ID: acme_deck_92x</p>
                            </div>
                            <span class="bg-blue-500/10 border border-blue-500/20 text-blue-400 text-[10px] font-bold px-2.5 py-0.5 rounded-full">Active</span>
                        </div>
                        <div class="bg-slate-900/80 border border-white/5 p-4 rounded-xl flex items-center justify-between opacity-70">
                            <div class="space-y-1">
                                <p class="text-sm font-bold text-white">Healthcare Warmup</p>
                                <p class="text-[10px] text-slate-500 font-mono">ID: hlth_deck_45a</p>
                            </div>
                            <span class="bg-slate-500/10 border border-slate-500/20 text-slate-400 text-[10px] font-bold px-2.5 py-0.5 rounded-full">Draft</span>
                        </div>
                    </div>
                    <div class="pt-4 border-t border-white/5 flex justify-end">
                        <a href="/ceo-hats/login.php" class="text-xs font-bold text-blue-400 hover:text-blue-300">Open Dashboard &rarr;</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Banner -->
        <section class="bg-gradient-to-r from-blue-600/20 to-purple-600/20 border-y border-white/10 py-16 text-center relative z-10">
            <div class="max-w-4xl mx-auto px-6 space-y-6">
                <h3 class="text-3xl font-extrabold text-white font-playfair">Ready to break the status quo?</h3>
                <p class="text-slate-300 text-sm sm:text-base max-w-xl mx-auto font-light leading-relaxed font-sans">
                    Deploy our Celebrity CEO cards now, or log in to customize and control your own custom session cards.
                </p>
                <div class="flex justify-center space-x-4 pt-2">
                    <a href="/ceo-hats/index.php?deck=default" class="bg-white text-slate-900 hover:bg-slate-100 px-6 py-3 rounded-xl text-xs sm:text-sm font-bold shadow-lg transition-transform hover:scale-105 cursor-pointer">
                        Launch Free Demo
                    </a>
                    <a href="/ceo-hats/login.php" class="bg-slate-800/80 hover:bg-slate-800 border border-white/10 text-white px-6 py-3 rounded-xl text-xs sm:text-sm font-bold shadow-lg transition-transform hover:scale-105 cursor-pointer">
                        Facilitator Log In
                    </a>
                </div>
            </div>
        </section>
    </main>

    <?php require_once __DIR__ . '/footer.php'; ?>

<?php else: ?>
    <!-- Interactive Card Swiper Game View -->
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
        <title>CEO Hats</title>
        <!-- Tailwind CSS v4 CDN -->
        <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
        <!-- Hammer.js for Touch Gestures -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/hammer.js/2.0.8/hammer.min.js"></script>
        
        <link rel="stylesheet" href="/ceo-hats/assets/css/style.css">
        
        <!-- Google Fonts for premium typography -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    </head>
    <body class="bg-slate-900 text-slate-100 antialiased overflow-hidden select-none touch-manipulation">

        <!-- Background Decoration -->
        <div class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
            <div class="absolute w-[500px] h-[500px] bg-blue-600 rounded-full blur-[140px] opacity-10 top-[-10%] left-[-10%]"></div>
            <div class="absolute w-[500px] h-[500px] bg-purple-600 rounded-full blur-[140px] opacity-10 bottom-[-10%] right-[-10%]"></div>
        </div>

        <!-- Header -->
        <header class="fixed top-0 inset-x-0 z-40 p-6 flex justify-between items-center pointer-events-none">
            <a href="/ceo-hats/index.php" class="pointer-events-auto">
                <h1 class="text-2xl font-extrabold tracking-tighter text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-purple-400" style="font-family: 'Outfit', sans-serif;">
                    CEO Hats
                </h1>
            </a>
            <div id="progress-container" class="text-sm font-medium bg-white/10 backdrop-blur-md px-3 py-1 rounded-full border border-white/20">
                <span id="deck-progress">1</span> / <?php echo count($cards); ?>
            </div>
        </header>

        <!-- Main Card Area -->
        <main class="fixed inset-0 z-10 flex items-center justify-center pt-16 pb-36 px-4 overflow-hidden">
            <div id="tinder-container" class="relative w-full max-w-sm aspect-[3/4] sm:aspect-[2/3] perspective-1000">
                <!-- Cards will be injected here by JS -->
            </div>
        </main>
        
        <!-- Footer Controls & Instructions -->
        <footer class="fixed bottom-0 inset-x-0 z-40 pb-6 pt-4 pointer-events-none text-center bg-gradient-to-t from-slate-900 via-slate-900/90 to-transparent flex flex-col items-center justify-end space-y-4">
            <!-- Control Buttons -->
            <div class="flex items-center justify-center space-x-6 pointer-events-auto mb-1">
                <!-- Swipe Left -->
                <button id="btn-swipe-left" class="w-14 h-14 rounded-full bg-slate-800/80 border border-white/10 hover:border-red-500/50 hover:bg-red-950/20 text-slate-400 hover:text-red-400 shadow-lg flex items-center justify-center transition-all duration-300 hover:scale-110 active:scale-95 cursor-pointer group" title="Swipe Left (Discard)">
                    <svg class="w-6 h-6 transform transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                </button>
                
                <!-- Flip Card -->
                <button id="btn-flip" class="w-16 h-16 rounded-full bg-blue-600/95 hover:bg-blue-600 border border-blue-400/30 text-white shadow-xl flex items-center justify-center transition-all duration-300 hover:scale-110 active:scale-95 cursor-pointer text-2xl" title="Flip Card">
                    🔄
                </button>
                
                <!-- Swipe Right -->
                <button id="btn-swipe-right" class="w-14 h-14 rounded-full bg-slate-800/80 border border-white/10 hover:border-emerald-500/50 hover:bg-emerald-950/20 text-slate-400 hover:text-emerald-400 shadow-lg flex items-center justify-center transition-all duration-300 hover:scale-110 active:scale-95 cursor-pointer group" title="Swipe Right (Next Card)">
                    <svg class="w-6 h-6 transform transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                </button>
            </div>
        </footer>

        <!-- Team Registration Modal -->
        <div id="team-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-md hidden">
            <div class="bg-slate-900 border border-white/10 rounded-3xl p-8 max-w-sm w-full mx-4 shadow-2xl space-y-6">
                <div class="text-center space-y-2">
                    <h3 class="text-2xl font-extrabold text-white font-playfair">Register Your Team</h3>
                    <p class="text-xs text-slate-400">Enter a team name to join this live claiming session.</p>
                </div>
                <form id="team-form" class="space-y-4" onsubmit="return false;">
                    <div>
                        <label for="team-name-input" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Team Name</label>
                        <input type="text" id="team-name-input" required maxlength="50" placeholder="e.g. Blue Ravens" class="w-full bg-slate-800/80 border border-white/10 rounded-xl px-4 py-3 text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all">
                    </div>
                    <button type="submit" id="team-submit-btn" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition-all hover:scale-105 active:scale-95 shadow-lg cursor-pointer">
                        Join Session
                    </button>
                    <button type="button" id="team-cancel-btn" class="w-full bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold py-3.5 rounded-xl transition-all hover:scale-105 active:scale-95 shadow-lg cursor-pointer mt-2 text-sm border border-white/10">
                        Cancel Claim
                    </button>
                </form>
            </div>
        </div>

        <!-- Pass data to JS -->
        <script>
            window.INITIAL_CARDS_DATA = <?php echo $cards_json; ?>;
            window.SESSION_CODE = <?php echo json_encode($session_code); ?>;
            window.DECK_SHARED_PROVOCATIONS = <?php echo json_encode($shared_provs); ?>;
        </script>
        <script src="/ceo-hats/assets/js/main.js"></script>
    </body>
    </html>
<?php endif; ?>

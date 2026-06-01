<?php
require_once 'config.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$email = $_SESSION['email'] ?? '';
$username = $_SESSION['username'] ?? explode('@', $email)[0];
$message = '';
$messageType = 'success';

$is_master = isMasterAdmin($email);

// Ensure data directory exists
$data_dir = __DIR__ . '/data';
if (!is_dir($data_dir)) {
    mkdir($data_dir, 0755, true);
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_deck') {
        $deck_name = trim($_POST['deck_name'] ?? '');
        if (!empty($deck_name)) {
            $deck_id = generateUniqueId();
            try {
                $stmt = $pdo->prepare("INSERT INTO ceo_hats_decks (user_id, deck_id, deck_name) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $deck_id, $deck_name]);
                
                // Copy default.csv if it exists to the new deck
                $default_csv = $data_dir . '/default.csv';
                $new_csv = $data_dir . '/' . $deck_id . '.csv';
                if (file_exists($default_csv)) {
                    copy($default_csv, $new_csv);
                }
                
                $message = "Deck '{$deck_name}' created successfully!";
            } catch (PDOException $e) {
                $message = "Error creating deck.";
                $messageType = 'error';
            }
        } else {
            $message = "Deck name cannot be empty.";
            $messageType = 'error';
        }
    } elseif ($action === 'upload_csv') {
        $deck_id = $_POST['deck_id'] ?? '';
        
        // Check permissions: either owner of the deck OR master admin (if editing default)
        $has_permission = false;
        if ($deck_id === 'default' && $is_master) {
            $has_permission = true;
        } else {
            $stmt = $pdo->prepare("SELECT id FROM ceo_hats_decks WHERE deck_id = ? AND user_id = ?");
            $stmt->execute([$deck_id, $user_id]);
            if ($stmt->fetch()) {
                $has_permission = true;
            }
        }

        if ($has_permission) {
            if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
                $file_tmp_path = $_FILES['csv_file']['tmp_name'];
                $file_name = $_FILES['csv_file']['name'];
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                if ($file_extension === 'csv') {
                    $dest_path = $data_dir . '/' . $deck_id . '.csv';
                    if (move_uploaded_file($file_tmp_path, $dest_path)) {
                        $message = "CSV file uploaded successfully for this deck.";
                    } else {
                        $message = "There was an error writing the file.";
                        $messageType = 'error';
                    }
                } else {
                    $message = "Upload failed. Allowed file types: CSV.";
                    $messageType = 'error';
                }
            } else {
                $message = "No file uploaded or upload error.";
                $messageType = 'error';
            }
        } else {
            $message = "Invalid deck ID or permission denied.";
            $messageType = 'error';
        }
    } elseif ($action === 'delete_deck') {
        $deck_id = $_POST['deck_id'] ?? '';
        
        // Verify deck belongs to user (you cannot delete the system default deck)
        $stmt = $pdo->prepare("SELECT id FROM ceo_hats_decks WHERE deck_id = ? AND user_id = ?");
        $stmt->execute([$deck_id, $user_id]);
        if ($stmt->fetch()) {
            try {
                $stmt = $pdo->prepare("DELETE FROM ceo_hats_decks WHERE deck_id = ?");
                $stmt->execute([$deck_id]);
                
                // Delete associated CSV file
                $csv_file = $data_dir . '/' . $deck_id . '.csv';
                if (file_exists($csv_file)) {
                    @unlink($csv_file);
                }
                
                $message = "Deck deleted successfully.";
            } catch (PDOException $e) {
                $message = "Error deleting deck.";
                $messageType = 'error';
            }
        } else {
            $message = "Invalid deck ID or permission denied.";
            $messageType = 'error';
        }
    } elseif ($action === 'start_session') {
        $deck_id = $_POST['deck_id'] ?? '';
        
        // Check permissions: either owner of the deck OR master admin (if editing default)
        $has_permission = false;
        if ($deck_id === 'default' && $is_master) {
            $has_permission = true;
        } else {
            $stmt = $pdo->prepare("SELECT id FROM ceo_hats_decks WHERE deck_id = ? AND user_id = ?");
            $stmt->execute([$deck_id, $user_id]);
            if ($stmt->fetch()) {
                $has_permission = true;
            }
        }

        if ($has_permission) {
            $session_code = generateUniqueId(6);
            try {
                $stmt = $pdo->prepare("INSERT INTO ceo_hats_sessions (deck_id, session_code) VALUES (?, ?)");
                $stmt->execute([$deck_id, $session_code]);
                header("Location: session_monitor.php?session=" . urlencode($session_code));
                exit;
            } catch (PDOException $e) {
                $message = "Failed to start live session. Please try again.";
                $messageType = 'error';
            }
        } else {
            $message = "Invalid deck ID or permission denied.";
            $messageType = 'error';
        }
    } elseif ($action === 'logout') {
        session_destroy();
        header("Location: login.php");
        exit;
    }
}

// Fetch user's decks
$stmt = $pdo->prepare("SELECT * FROM ceo_hats_decks WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$decks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$app_slug = 'ceo-hats';
$page_title = 'Facilitator Dashboard - CEO Hats';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow bg-slate-50 text-slate-800 antialiased py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Welcome banner with logout -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-8">
            <div class="text-sm text-slate-500 font-sans">
                Welcome, <strong class="text-slate-800 font-bold"><?php echo htmlspecialchars($username); ?></strong>
                <?php if ($is_master): ?>
                    <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800 border border-purple-200">Master Admin</span>
                <?php endif; ?>
            </div>
            <form method="POST" class="inline">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="text-xs font-bold uppercase tracking-wider text-red-650 hover:text-red-800 border-2 border-red-200 hover:border-red-400 px-4 py-2 rounded-xl transition-all cursor-pointer">
                    Log Out
                </button>
            </form>
        </div>

        <?php if ($message): ?>
            <div class="mb-8 p-4 rounded-xl border-l-4 <?php echo $messageType === 'error' ? 'bg-red-50 border-red-500 text-red-700' : 'bg-green-50 border-green-500 text-green-700'; ?>" role="alert">
                <p class="font-medium text-sm"><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left Column: Decks -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-slate-900 font-playfair">Your Decks</h2>
                        <button onclick="document.getElementById('create-deck-modal').classList.remove('hidden')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors cursor-pointer font-sans">
                            + New Deck
                        </button>
                    </div>

                    <div class="grid gap-6">
                        <!-- Master Admin: Virtualized System Default Deck -->
                        <?php if ($is_master): ?>
                            <div class="border-2 border-purple-200 bg-purple-50/30 rounded-xl p-5 relative">
                                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-4">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h3 class="text-lg font-bold text-purple-950 font-playfair">Default Deck</h3>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                                System Default
                                            </span>
                                        </div>
                                        <p class="text-xs text-purple-700 mt-1 font-mono">ID: default</p>
                                    </div>
                                    <div class="flex space-x-2">
                                        <a href="index.php?deck=default" target="_blank" class="text-sm font-medium text-purple-700 hover:text-purple-900 bg-purple-100 hover:bg-purple-200 px-3 py-1.5 rounded-md transition-colors">
                                            View Deck &rarr;
                                        </a>
                                    </div>
                                </div>
                                
                                <div class="mt-4 pt-4 border-t border-purple-100 flex items-center justify-between flex-wrap gap-4">
                                    <p class="text-xs text-purple-600 font-medium font-sans">As a Master Admin, you can edit this global default deck directly.</p>
                                    <div class="flex items-center space-x-2">
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="action" value="start_session">
                                            <input type="hidden" name="deck_id" value="default">
                                            <button type="submit" class="bg-purple-100 hover:bg-purple-200 text-purple-850 px-3 py-2 rounded-lg text-xs font-bold transition-colors cursor-pointer">
                                                ⚡ Start Live Session
                                            </button>
                                        </form>
                                        <a href="edit_deck.php?deck=default" class="bg-purple-700 hover:bg-purple-800 text-white px-4 py-2 rounded-lg text-xs font-bold transition-colors font-sans">
                                            Edit Cards Web UI
                                        </a>
                                    </div>
                                </div>

                                <!-- Sessions List for Default Deck -->
                                <?php 
                                $sess_stmt = $pdo->prepare("SELECT * FROM ceo_hats_sessions WHERE deck_id = 'default' ORDER BY created_at DESC");
                                $sess_stmt->execute();
                                $deck_sessions = $sess_stmt->fetchAll(PDO::FETCH_ASSOC);
                                if (count($deck_sessions) > 0): 
                                ?>
                                    <div class="mt-4 pt-4 border-t border-purple-100">
                                        <h4 class="text-xs font-bold text-purple-950 uppercase tracking-wider mb-2 font-sans">Claiming Sessions</h4>
                                        <div class="space-y-2">
                                            <?php foreach ($deck_sessions as $sess): 
                                                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
                                                $sess_url = $protocol . $_SERVER['HTTP_HOST'] . $cookie_path . '?session=' . $sess['session_code'];
                                                $status_bg = $sess['status'] === 'active' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200';
                                            ?>
                                                <div class="flex items-center justify-between bg-purple-50/50 border border-purple-200/40 p-3 rounded-lg text-xs">
                                                    <div>
                                                        <div class="flex items-center space-x-2">
                                                            <span class="font-bold text-purple-950">Code: <?php echo htmlspecialchars($sess['session_code']); ?></span>
                                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border <?php echo $status_bg; ?>"><?php echo ucfirst($sess['status']); ?></span>
                                                        </div>
                                                        <p class="text-purple-700 mt-1 font-mono break-all select-all"><?php echo htmlspecialchars($sess_url); ?></p>
                                                    </div>
                                                    <div class="flex items-center space-x-2 shrink-0">
                                                        <a href="session_monitor.php?session=<?php echo urlencode($sess['session_code']); ?>" class="bg-purple-700 hover:bg-purple-800 text-white px-3 py-1.5 rounded-lg font-bold transition-colors">
                                                            Monitor
                                                        </a>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Standard Decks -->
                        <?php if (count($decks) > 0): ?>
                            <?php foreach ($decks as $deck): ?>
                                <div class="border border-slate-200 rounded-xl p-5 hover:border-blue-300 transition-colors bg-white">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="text-lg font-bold text-slate-900 font-playfair"><?php echo htmlspecialchars($deck['deck_name']); ?></h3>
                                            <p class="text-xs text-slate-500 mt-1 font-mono">ID: <?php echo htmlspecialchars($deck['deck_id']); ?></p>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <a href="index.php?deck=<?php echo urlencode($deck['deck_id']); ?>" target="_blank" class="text-sm font-medium text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-md transition-colors">
                                                Launch &rarr;
                                            </a>
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this deck? This will remove all custom card modifications.');" class="inline">
                                                <input type="hidden" name="action" value="delete_deck">
                                                <input type="hidden" name="deck_id" value="<?php echo htmlspecialchars($deck['deck_id']); ?>">
                                                <button type="submit" class="text-sm font-medium text-red-650 hover:text-red-800 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-md transition-colors cursor-pointer">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                        <!-- File upload -->
                                        <form method="POST" enctype="multipart/form-data" class="flex items-center space-x-3 flex-1 font-sans">
                                            <input type="hidden" name="action" value="upload_csv">
                                            <input type="hidden" name="deck_id" value="<?php echo htmlspecialchars($deck['deck_id']); ?>">
                                            
                                            <input type="file" name="csv_file" accept=".csv" required class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                                            <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 transition-colors cursor-pointer">
                                                Upload CSV
                                            </button>
                                        </form>

                                        <div class="flex items-center justify-end space-x-2">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="start_session">
                                                <input type="hidden" name="deck_id" value="<?php echo htmlspecialchars($deck['deck_id']); ?>">
                                                <button type="submit" class="bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded-lg text-xs font-bold transition-colors cursor-pointer font-sans">
                                                    ⚡ Start Live Session
                                                </button>
                                            </form>
                                            <a href="edit_deck.php?deck=<?php echo urlencode($deck['deck_id']); ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-xs font-bold transition-colors font-sans">
                                                Edit Cards Web UI
                                            </a>
                                        </div>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-2 font-medium font-sans">Uploading a CSV will overwrite current cards. Or click 'Edit Cards Web UI' to edit online.</p>

                                    <!-- Sessions List for Custom Deck -->
                                    <?php 
                                    $sess_stmt = $pdo->prepare("SELECT * FROM ceo_hats_sessions WHERE deck_id = ? ORDER BY created_at DESC");
                                    $sess_stmt->execute([$deck['deck_id']]);
                                    $deck_sessions = $sess_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    if (count($deck_sessions) > 0): 
                                    ?>
                                        <div class="mt-4 pt-4 border-t border-slate-100">
                                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2 font-sans">Claiming Sessions</h4>
                                            <div class="space-y-2">
                                                <?php foreach ($deck_sessions as $sess): 
                                                    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
                                                    $sess_url = $protocol . $_SERVER['HTTP_HOST'] . $cookie_path . '?session=' . $sess['session_code'];
                                                    $status_bg = $sess['status'] === 'active' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200';
                                                ?>
                                                    <div class="flex items-center justify-between bg-slate-50 border border-slate-200/60 p-3 rounded-lg text-xs">
                                                        <div>
                                                            <div class="flex items-center space-x-2">
                                                                 <span class="font-bold text-slate-800">Code: <?php echo htmlspecialchars($sess['session_code']); ?></span>
                                                                 <span class="px-2 py-0.5 rounded text-[10px] font-bold border <?php echo $status_bg; ?>"><?php echo ucfirst($sess['status']); ?></span>
                                                            </div>
                                                            <p class="text-slate-500 mt-1 font-mono break-all select-all"><?php echo htmlspecialchars($sess_url); ?></p>
                                                        </div>
                                                        <div class="flex items-center space-x-2 shrink-0">
                                                            <a href="session_monitor.php?session=<?php echo urlencode($sess['session_code']); ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg font-bold transition-colors">
                                                                Monitor
                                                            </a>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php elseif (!$is_master): ?>
                            <div class="text-center py-10 bg-slate-50 rounded-xl border-2 border-dashed border-slate-200 font-sans">
                                <p class="text-slate-500">You don't have any decks yet. Create one to get started.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
 
            <!-- Right Column: CSV File Format Guide -->
            <div class="space-y-6">
                <div class="rounded-2xl p-6 text-slate-100 shadow-lg space-y-6 border border-slate-800 bg-slate-900">
                    <div>
                        <h2 class="text-xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-indigo-300 mb-1 font-playfair">CSV Import Guide</h2>
                        <p class="text-xs text-slate-400 font-sans">Format your custom decks correctly to upload them successfully.</p>
                    </div>
                    
                    <div class="space-y-3">
                        <h3 class="text-xs font-bold text-indigo-300 uppercase tracking-wider font-sans">Required Column Headers</h3>
                        <div class="bg-slate-950 p-3 rounded-lg border border-slate-800 font-mono text-[11px] text-emerald-400 break-all select-all">
                            id,name,company,archetype,background,style_bullets,specific_prov_1,specific_prov_2,specific_prov_3,image_filename
                        </div>
                    </div>

                    <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1 border-t border-b border-slate-800 py-3">
                        <h3 class="text-xs font-bold text-indigo-300 uppercase tracking-wider mb-2 font-sans">Column Guidelines</h3>
                        
                        <div class="space-y-2.5 text-xs font-sans">
                            <div class="flex justify-between items-start gap-4">
                                <span class="font-mono font-bold text-blue-400 shrink-0">id</span>
                                <span class="text-slate-300 text-right">Unique number starting at 1.</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">name</span>
                                <span class="text-slate-300 text-right">CEO / Leader's name (required).</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">company</span>
                                <span class="text-slate-300 text-right">Company / organization name.</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">archetype</span>
                                <span class="text-slate-300 text-right">Leadership style badge.</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">background</span>
                                <span class="text-slate-300 text-right">Brief biography or history for card back.</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">style_bullets</span>
                                <span class="text-slate-300 text-right">Bullet points separated by a pipe character (<code class="bg-slate-950 px-1 rounded text-[10px] text-emerald-400">|</code>).</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">specific_prov_1</span>
                                <span class="text-slate-300 text-right">CEO-specific provocation question #1.</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">specific_prov_2</span>
                                <span class="text-slate-300 text-right">CEO-specific provocation question #2.</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">specific_prov_3</span>
                                <span class="text-slate-300 text-right">CEO-specific provocation question #3 (optional).</span>
                            </div>
                            <div class="flex justify-between items-start gap-4 border-t border-slate-800 pt-2.5">
                                <span class="font-mono font-bold text-blue-400 shrink-0">image_filename</span>
                                <span class="text-slate-300 text-right">Filename of local image, or empty for generated initials.</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <h3 class="text-xs font-bold text-indigo-300 uppercase tracking-wider font-sans">Example CSV Template</h3>
                        <div class="relative">
                            <textarea id="csv-template-box" readonly class="w-full h-32 bg-slate-950 border border-slate-800 rounded-lg p-3 text-[10px] font-mono text-slate-400 focus:ring-1 focus:ring-blue-500 focus:outline-none resize-none">id,name,company,archetype,background,style_bullets,specific_prov_1,specific_prov_2,specific_prov_3,image_filename
1,Steve Jobs,Apple,The Visionary Dictator,"Resurrected a failing computer company...",Relentless focus|Dictatorial decision making,"What product/service would they kill?","How would they simplify onboarding?",,steve_jobs.png</textarea>
                            <button onclick="copyCSVTemplate()" class="absolute top-2 right-2 bg-slate-800 hover:bg-slate-700 p-1.5 rounded text-[10px] font-semibold text-slate-300 transition-colors cursor-pointer border border-slate-700 font-sans">
                                Copy CSV
                            </button>
                        </div>
                        
                        <a href="data/default.csv" download class="w-full flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-xl text-xs font-bold transition-all shadow-md cursor-pointer hover:scale-[1.02] active:scale-[0.98] font-sans">
                            📥 Download default.csv Template
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

<!-- Create Deck Modal -->
<div id="create-deck-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-2xl">
        <h3 class="text-xl font-bold mb-4 text-slate-900 font-playfair">Create New Deck</h3>
        <form method="POST">
            <input type="hidden" name="action" value="create_deck">
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-755 mb-1 font-sans">Deck Name</label>
                <input type="text" name="deck_name" required placeholder="e.g., Acme Corp Session" class="block w-full px-4 py-3 rounded-lg border border-slate-300 shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm font-sans">
            </div>
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="document.getElementById('create-deck-modal').classList.add('hidden')" class="px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer font-sans">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors cursor-pointer font-sans">Create Deck</button>
            </div>
        </form>
    </div>
</div>

<script>
    function copyCSVTemplate() {
        const templateBox = document.getElementById('csv-template-box');
        templateBox.select();
        document.execCommand('copy');
        alert('CSV Template copied to clipboard!');
    }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>

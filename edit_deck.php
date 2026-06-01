<?php
require_once 'config.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$email = $_SESSION['email'] ?? '';
$is_master = isMasterAdmin($email);

$deck_id = $_GET['deck'] ?? '';
if (empty($deck_id)) {
    header("Location: dashboard.php");
    exit;
}

// Security & Verification check
$deck_name = "";
$shared_prov_1 = "";
$shared_prov_2 = "";
$shared_prov_3 = "";

if ($deck_id === 'default') {
    if (!$is_master) {
        die("Access denied. Only Master Admins can edit the default deck.");
    }
    $deck_name = "System Default Deck";
    
    // Try fetching default deck row from database
    try {
        $stmt = $pdo->prepare("SELECT * FROM ceo_hats_decks WHERE deck_id = 'default'");
        $stmt->execute();
        $db_deck = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($db_deck) {
            $shared_prov_1 = $db_deck['shared_prov_1'] ?? "";
            $shared_prov_2 = $db_deck['shared_prov_2'] ?? "";
            $shared_prov_3 = $db_deck['shared_prov_3'] ?? "";
        } else {
            $shared_prov_1 = "What is the very first thing they would change about our customer experience?";
        }
    } catch (PDOException $e) {
        $shared_prov_1 = "What is the very first thing they would change about our customer experience?";
    }
} else {
    $stmt = $pdo->prepare("SELECT * FROM ceo_hats_decks WHERE deck_id = ? AND user_id = ?");
    $stmt->execute([$deck_id, $user_id]);
    $deck = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$deck) {
        die("Deck not found or you do not have permission to edit it.");
    }
    $deck_name = $deck['deck_name'];
    $shared_prov_1 = $deck['shared_prov_1'] ?? "";
    $shared_prov_2 = $deck['shared_prov_2'] ?? "";
    $shared_prov_3 = $deck['shared_prov_3'] ?? "";
    
    if (empty($shared_prov_1) && empty($shared_prov_2) && empty($shared_prov_3)) {
        $shared_prov_1 = "What is the very first thing they would change about our customer experience?";
    }
}

$csv_path = __DIR__ . '/data/' . $deck_id . '.csv';
$images_dir = __DIR__ . '/assets/images';

// Ensure directories exist
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0755, true);
}
if (!is_dir($images_dir)) {
    mkdir($images_dir, 0755, true);
}

// Helper to convert uploaded images to grayscale
function convertImageToGrayscale($sourcePath, $destPath, $ext) {
    if (!extension_loaded('gd')) {
        return false;
    }
    
    $im = null;
    switch ($ext) {
        case 'jpg':
        case 'jpeg':
            $im = @imagecreatefromjpeg($sourcePath);
            break;
        case 'png':
            $im = @imagecreatefrompng($sourcePath);
            break;
        case 'gif':
            $im = @imagecreatefromgif($sourcePath);
            break;
        case 'webp':
            if (function_exists('imagecreatefromwebp')) {
                $im = @imagecreatefromwebp($sourcePath);
            }
            break;
    }
    
    if (!$im) {
        return false;
    }
    
    imagefilter($im, IMG_FILTER_GRAYSCALE);
    
    $result = false;
    switch ($ext) {
        case 'jpg':
        case 'jpeg':
            $result = imagejpeg($im, $destPath, 85);
            break;
        case 'png':
            $result = imagepng($im, $destPath);
            break;
        case 'gif':
            $result = imagegif($im, $destPath);
            break;
        case 'webp':
            if (function_exists('imagewebp')) {
                $result = imagewebp($im, $destPath, 85);
            }
            break;
    }
    
    imagedestroy($im);
    return $result;
}

// Load current cards from CSV
$cards = [];
if (file_exists($csv_path)) {
    if (($handle = fopen($csv_path, 'r')) !== FALSE) {
        $headers = fgetcsv($handle, 1000, ',', '"', '\\');
        
        // Normalize headers by trimming BOM and whitespace
        if ($headers) {
            $headers[0] = preg_replace('/^[\x{FEFF}\x{EF}\x{BB}\x{BF}]+/u', '', $headers[0]);
            $headers = array_map('trim', $headers);
        }

        while (($data = fgetcsv($handle, 1000, ',', '"', '\\')) !== FALSE) {
            if (count($headers) == count($data)) {
                $row = array_combine($headers, $data);
                if (!isset($row['specific_prov_3'])) {
                    $row['specific_prov_3'] = '';
                }
                $cards[] = $row;
            }
        }
        fclose($handle);
    }
}

// If deck is empty/new, initialize with one empty card
if (empty($cards)) {
    $cards[] = [
        'id' => '1',
        'name' => '',
        'company' => '',
        'archetype' => '',
        'background' => '',
        'style_bullets' => '',
        'specific_prov_1' => '',
        'specific_prov_2' => '',
        'specific_prov_3' => '',
        'image_filename' => ''
    ];
}

$message = '';
$messageType = 'success';

// Handle POST Save / Card management
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_deck') {
        // Save deck-level shared provocations
        $sh_prov_1 = trim($_POST['shared_prov_1'] ?? '');
        $sh_prov_2 = trim($_POST['shared_prov_2'] ?? '');
        $sh_prov_3 = trim($_POST['shared_prov_3'] ?? '');
        
        try {
            $pdo->beginTransaction();
            
            if ($deck_id === 'default') {
                // Ensure default row exists for master admin edits
                $stmt = $pdo->prepare("SELECT id FROM ceo_hats_decks WHERE deck_id = 'default'");
                $stmt->execute();
                if (!$stmt->fetch()) {
                    $stmt = $pdo->prepare("INSERT INTO ceo_hats_decks (user_id, deck_id, deck_name) VALUES (?, 'default', 'System Default Deck')");
                    $stmt->execute([$user_id]);
                }
            }
            
            $stmt = $pdo->prepare("UPDATE ceo_hats_decks SET shared_prov_1 = ?, shared_prov_2 = ?, shared_prov_3 = ? WHERE deck_id = ?");
            $stmt->execute([$sh_prov_1, $sh_prov_2, $sh_prov_3, $deck_id]);
            
            $pdo->commit();
            
            $shared_prov_1 = $sh_prov_1;
            $shared_prov_2 = $sh_prov_2;
            $shared_prov_3 = $sh_prov_3;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Keep going, try saving cards
        }

        $posted_cards = $_POST['cards'] ?? [];
        $new_cards_list = [];

        foreach ($posted_cards as $index => $card_data) {
            $name = trim($card_data['name'] ?? '');
            if (empty($name)) {
                continue; // Skip cards with empty names
            }

            // Normalize style bullets: convert textarea newlines to |
            $raw_bullets = $card_data['style_bullets'] ?? '';
            $bullets_array = preg_split('/\r\n|[\r\n]/', $raw_bullets);
            $bullets_array = array_filter(array_map('trim', $bullets_array));
            $style_bullets = implode('|', $bullets_array);

            // Handle Image Upload for this specific card
            $image_filename = $card_data['existing_image'] ?? '';
            
            if (isset($_FILES['cards']['name'][$index]['image_file']) && 
                $_FILES['cards']['error'][$index]['image_file'] === UPLOAD_ERR_OK) {
                
                $tmp_name = $_FILES['cards']['tmp_name'][$index]['image_file'];
                $orig_name = $_FILES['cards']['name'][$index]['image_file'];
                $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    $new_filename = 'card_' . $deck_id . '_' . $index . '_' . time() . '.' . $ext;
                    $dest = $images_dir . '/' . $new_filename;
                    if (move_uploaded_file($tmp_name, $dest)) {
                        convertImageToGrayscale($dest, $dest, $ext);
                        $image_filename = $new_filename;
                    }
                }
            }

            $new_cards_list[] = [
                'id' => (string)($index + 1),
                'name' => $name,
                'company' => trim($card_data['company'] ?? ''),
                'archetype' => trim($card_data['archetype'] ?? ''),
                'background' => trim($card_data['background'] ?? ''),
                'style_bullets' => $style_bullets,
                'specific_prov_1' => trim($card_data['specific_prov_1'] ?? ''),
                'specific_prov_2' => trim($card_data['specific_prov_2'] ?? ''),
                'specific_prov_3' => trim($card_data['specific_prov_3'] ?? ''),
                'image_filename' => $image_filename
            ];
        }

        if (!empty($new_cards_list)) {
            // Write to CSV
            $fp = fopen($csv_path, 'w');
            fputcsv($fp, ['id', 'name', 'company', 'archetype', 'background', 'style_bullets', 'specific_prov_1', 'specific_prov_2', 'specific_prov_3', 'image_filename']);
            foreach ($new_cards_list as $c) {
                fputcsv($fp, [
                    $c['id'],
                    $c['name'],
                    $c['company'],
                    $c['archetype'],
                    $c['background'],
                    $c['style_bullets'],
                    $c['specific_prov_1'],
                    $c['specific_prov_2'],
                    $c['specific_prov_3'],
                    $c['image_filename']
                ]);
            }
            fclose($fp);

            $cards = $new_cards_list;
            $message = "Deck saved successfully!";
        } else {
            $message = "Cannot save empty deck. Please add at least one CEO card with a Name.";
            $messageType = 'error';
        }
    }
}

$app_slug = 'ceo-hats';
$page_title = "Edit Deck: " . htmlspecialchars($deck_name);
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow bg-slate-50 text-slate-800 antialiased py-8">
    <!-- Subnavigation header with Save Button -->
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 mb-6 flex justify-between items-center bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex items-center space-x-3">
            <a href="dashboard.php" class="text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-slate-800 transition-colors">
                &larr; Dashboard
            </a>
            <span class="text-slate-300">/</span>
            <span class="text-sm font-bold text-slate-900 font-playfair"><?php echo htmlspecialchars($deck_name); ?></span>
        </div>
        <button type="submit" form="deck-editor-form" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg text-xs font-bold shadow-md transition-colors cursor-pointer font-sans">
            Save Deck
        </button>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <?php if ($message): ?>
            <div class="mb-8 p-4 rounded-xl border-l-4 <?php echo $messageType === 'error' ? 'bg-red-50 border-red-500 text-red-700' : 'bg-green-50 border-green-500 text-green-700'; ?>" role="alert">
                <p class="font-medium text-sm"><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>

        <form id="deck-editor-form" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_deck">
            
            <!-- Deck-Level Shared Provocations -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 mb-8">
                <h3 class="text-lg font-bold text-slate-800 mb-2 border-b border-slate-100 pb-3 font-playfair">Deck Shared Provocations (Max 3)</h3>
                <p class="text-xs text-slate-400 mb-5 font-sans">These prompts are displayed across all cards in this deck. Leave optional fields blank to show fewer than 3.</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 font-sans">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-550 mb-1">Shared Provocation 1 *</label>
                        <textarea name="shared_prov_1" rows="3" required placeholder="What is the very first thing they would change about our customer experience?" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"><?php echo htmlspecialchars($shared_prov_1); ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-550 mb-1">Shared Provocation 2 (Optional)</label>
                        <textarea name="shared_prov_2" rows="3" placeholder="Optional shared prompt" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"><?php echo htmlspecialchars($shared_prov_2); ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-550 mb-1">Shared Provocation 3 (Optional)</label>
                        <textarea name="shared_prov_3" rows="3" placeholder="Optional shared prompt" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"><?php echo htmlspecialchars($shared_prov_3); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Card List -->
            <div id="cards-list" class="space-y-8">
                <?php foreach ($cards as $idx => $card): 
                    // Format style bullets for textarea (newlines instead of |)
                    $bullets_value = isset($card['style_bullets']) ? str_replace('|', "\n", $card['style_bullets']) : '';
                    $current_image = trim($card['image_filename'] ?? '');
                ?>
                    <div class="bg-white border border-slate-200 rounded-2xl p-6 relative group" data-card-index="<?php echo $idx; ?>">
                        <div class="absolute top-4 right-4 flex items-center space-x-2">
                            <span class="bg-slate-100 text-slate-655 text-xs font-extrabold px-3 py-1 rounded-full border border-slate-200 font-sans">
                                CEO #<span class="card-num"><?php echo $idx + 1; ?></span>
                            </span>
                            <button type="button" onclick="deleteCard(this)" class="bg-red-50 hover:bg-red-100 text-red-650 p-1.5 rounded-lg border border-red-100 transition-colors cursor-pointer" title="Delete CEO Card">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </div>

                        <h3 class="text-lg font-bold text-slate-800 mb-6 border-b border-slate-100 pb-3 font-playfair">Card Details</h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 font-sans">
                            <!-- Left: Basic Details -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">CEO Name *</label>
                                    <input type="text" name="cards[<?php echo $idx; ?>][name]" value="<?php echo htmlspecialchars($card['name'] ?? ''); ?>" required placeholder="Steve Jobs" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Company</label>
                                    <input type="text" name="cards[<?php echo $idx; ?>][company]" value="<?php echo htmlspecialchars($card['company'] ?? ''); ?>" placeholder="Apple" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Archetype Badge</label>
                                    <input type="text" name="cards[<?php echo $idx; ?>][archetype]" value="<?php echo htmlspecialchars($card['archetype'] ?? ''); ?>" placeholder="The Visionary Dictator" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Card Image</label>
                                    <input type="hidden" name="cards[<?php echo $idx; ?>][existing_image]" value="<?php echo htmlspecialchars($current_image); ?>">
                                    
                                    <div class="flex items-center space-x-3 mt-1">
                                        <?php if ($current_image): ?>
                                            <img src="/ceo-hats/assets/images/<?php echo htmlspecialchars($current_image); ?>" alt="Preview" class="w-12 h-12 object-cover rounded-lg border border-slate-200 shadow-sm editor-image-preview">
                                        <?php else: ?>
                                            <div class="w-12 h-12 rounded-lg bg-slate-100 flex items-center justify-center border border-dashed border-slate-300 text-[10px] text-slate-400 font-bold">No Img</div>
                                        <?php endif; ?>
                                        
                                        <input type="file" name="cards[<?php echo $idx; ?>][image_file]" accept="image/*" class="block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                                    </div>
                                </div>
                            </div>

                            <!-- Center: Bio & Bullets -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Background Bio</label>
                                    <textarea name="cards[<?php echo $idx; ?>][background]" rows="3" placeholder="Co-founder of Apple known for his uncompromising pursuit of perfection..." class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"><?php echo htmlspecialchars($card['background'] ?? ''); ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Leadership Style Bullets (one per line)</label>
                                    <textarea name="cards[<?php echo $idx; ?>][style_bullets]" rows="4" placeholder="Relentless focus on simplicity&#10;Dictatorial decision making&#10;Extreme attention to detail" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"><?php echo htmlspecialchars($bullets_value); ?></textarea>
                                </div>
                            </div>

                            <!-- Right: Specific Provocations -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Specific Provocation 1 *</label>
                                    <textarea name="cards[<?php echo $idx; ?>][specific_prov_1]" rows="2" required placeholder="What product or service line would they instantly kill tomorrow?" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"><?php echo htmlspecialchars($card['specific_prov_1'] ?? ''); ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Specific Provocation 2 *</label>
                                    <textarea name="cards[<?php echo $idx; ?>][specific_prov_2]" rows="2" required placeholder="How would they ruthlessly simplify our onboarding experience?" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"><?php echo htmlspecialchars($card['specific_prov_2'] ?? ''); ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Specific Provocation 3 (Optional)</label>
                                    <textarea name="cards[<?php echo $idx; ?>][specific_prov_3]" rows="2" placeholder="Optional third specific prompt" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"><?php echo htmlspecialchars($card['specific_prov_3'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Add Card Button -->
            <div class="mt-8 flex justify-center">
                <button type="button" onclick="addCard()" class="bg-white hover:bg-slate-100 text-slate-700 px-6 py-3 rounded-xl border border-slate-300 shadow-sm font-bold transition-all hover:scale-105 cursor-pointer font-sans">
                    + Add New CEO Card
                </button>
            </div>

        </form>
    </div>
</main>

<!-- Template for dynamic card insertion -->
<template id="card-template">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 relative group" data-card-index="{INDEX}">
        <div class="absolute top-4 right-4 flex items-center space-x-2 font-sans">
            <span class="bg-slate-100 text-slate-600 text-xs font-extrabold px-3 py-1 rounded-full border border-slate-200">
                CEO #<span class="card-num">{NUMBER}</span>
            </span>
            <button type="button" onclick="deleteCard(this)" class="bg-red-50 hover:bg-red-100 text-red-650 p-1.5 rounded-lg border border-red-100 transition-colors cursor-pointer" title="Delete CEO Card">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
            </button>
        </div>

        <h3 class="text-lg font-bold text-slate-800 mb-6 border-b border-slate-100 pb-3 font-playfair">Card Details</h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 font-sans">
            <!-- Left: Basic Details -->
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">CEO Name *</label>
                    <input type="text" name="cards[{INDEX}][name]" required placeholder="Elon Musk" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Company</label>
                    <input type="text" name="cards[{INDEX}][company]" placeholder="Tesla" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Archetype Badge</label>
                    <input type="text" name="cards[{INDEX}][archetype]" placeholder="The Hardcore Innovator" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Card Image</label>
                    <input type="hidden" name="cards[{INDEX}][existing_image]" value="">
                    
                    <div class="flex items-center space-x-3 mt-1">
                        <div class="w-12 h-12 rounded-lg bg-slate-100 flex items-center justify-center border border-dashed border-slate-300 text-[10px] text-slate-400 font-bold">No Img</div>
                        <input type="file" name="cards[{INDEX}][image_file]" accept="image/*" class="block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                    </div>
                </div>
            </div>

            <!-- Center: Bio & Bullets -->
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-550 mb-1">Background Bio</label>
                    <textarea name="cards[{INDEX}][background]" rows="3" placeholder="Founder of SpaceX and Tesla..." class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-550 mb-1">Leadership Style Bullets (one per line)</label>
                    <textarea name="cards[{INDEX}][style_bullets]" rows="4" placeholder="Extremely high expectations&#10;First-principles thinking&#10;Flat organization structures" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"></textarea>
                </div>
            </div>

            <!-- Right: Specific Provocations -->
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-550 mb-1">Specific Provocation 1 *</label>
                    <textarea name="cards[{INDEX}][specific_prov_1]" rows="2" required placeholder="What product or service line would they instantly kill tomorrow?" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-550 mb-1">Specific Provocation 2 *</label>
                    <textarea name="cards[{INDEX}][specific_prov_2]" rows="2" required placeholder="How would they ruthlessly simplify our onboarding experience?" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-550 mb-1">Specific Provocation 3 (Optional)</label>
                    <textarea name="cards[{INDEX}][specific_prov_3]" rows="2" placeholder="Optional third specific prompt" class="block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm resize-y"></textarea>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    function addCard() {
        const list = document.getElementById('cards-list');
        const template = document.getElementById('card-template').innerHTML;
        
        // Calculate next index
        const index = list.children.length;
        const number = index + 1;
        
        // Interpolate values in template
        const html = template
            .replace(/{INDEX}/g, index)
            .replace(/{NUMBER}/g, number);
        
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = html.trim();
        const newCard = tempDiv.firstChild;
        
        list.appendChild(newCard);
        
        // Smooth scroll to the new card
        newCard.scrollIntoView({ behavior: 'smooth' });
    }

    function deleteCard(btn) {
        const card = btn.closest('.bg-white');
        if (confirm("Are you sure you want to delete this CEO card? This will take effect once you save the changes.")) {
            card.remove();
            reindexCards();
        }
    }

    function reindexCards() {
        const list = document.getElementById('cards-list');
        Array.from(list.children).forEach((card, index) => {
            card.setAttribute('data-card-index', index);
            card.querySelector('.card-num').textContent = index + 1;
            
            // Update form names
            const inputs = card.querySelectorAll('[name^="cards["]');
            inputs.forEach(input => {
                const currentName = input.getAttribute('name');
                const newName = currentName.replace(/cards\[\d+\]/, 'cards[' + index + ']');
                input.setAttribute('name', newName);
            });
        });
    }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>

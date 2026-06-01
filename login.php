<?php
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';
$debug_link = '';

// Handle Token Login URL (?token=xyz)
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    try {
        $stmt = $pdo->prepare("SELECT id, email FROM ceo_hats_users WHERE login_token = ? AND login_token_expires > ?");
        $stmt->execute([$token, date('Y-m-d H:i:s')]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Log user in
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['username'] = explode('@', $user['email'])[0]; // Fallback username for UI display

            // Clear token
            $clear_stmt = $pdo->prepare("UPDATE ceo_hats_users SET login_token = NULL, login_token_expires = NULL WHERE id = ?");
            $clear_stmt->execute([$user['id']]);

            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid or expired magic link. Please request a new one.";
        }
    } catch (PDOException $e) {
        $error = "Authentication failed. Please try again.";
    }
}

// Handle Form Submission (Request Magic Link)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            // 1. Ensure user exists (auto-registration)
            $stmt = $pdo->prepare("SELECT id FROM ceo_hats_users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $stmt = $pdo->prepare("INSERT INTO ceo_hats_users (email) VALUES (?)");
                $stmt->execute([$email]);
                $userId = $pdo->lastInsertId();
            } else {
                $userId = $user['id'];
            }

            // 2. Generate secure token
            $token = bin2hex(random_bytes(24));
            // Set expire time to 15 minutes from now
            $expires = date('Y-m-d H:i:s', time() + 900);

            // 3. Save token
            $stmt = $pdo->prepare("UPDATE ceo_hats_users SET login_token = ?, login_token_expires = ? WHERE id = ?");
            $stmt->execute([$token, $expires, $userId]);

            // 4. Construct link
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
            $link = $protocol . $_SERVER['HTTP_HOST'] . $app_path . 'login.php?token=' . $token;

            // 5. Send email
            $subject = "Your Magic Login Link - CEO Hats";
            $message = "Click the link below to log in to your CEO Hats facilitator account:\r\n\r\n";
            $message .= $link . "\r\n\r\n";
            $message .= "This link will expire in 15 minutes.\r\n";
            $headers = "From: no-reply@heddle.work\r\n" .
                       "Reply-To: no-reply@heddle.work\r\n" .
                       "X-Mailer: PHP/" . phpversion();

            $mail_sent = @mail($email, $subject, $message, $headers);

            $success = "Magic login link has been sent to " . htmlspecialchars($email) . ". Please check your inbox (and spam folder).";

            // Local development helper: show link on screen if mail fails or if running on local environment
            $is_local = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1']) || strpos($_SERVER['HTTP_HOST'], '.local') !== false;
            if ($is_local || !$mail_sent) {
                $debug_link = $link;
            }

        } catch (PDOException $e) {
            $error = "Error generating magic link. Please try again.";
        }
    }
}

$app_slug = 'ceo-hats';
$page_title = 'Facilitator Login - CEO Hats';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow bg-slate-900 text-slate-100 flex items-center justify-center py-16 px-4 relative overflow-hidden">
    <!-- Background Decoration inside main area -->
    <div class="absolute inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none">
        <div class="absolute w-96 h-96 bg-blue-600 rounded-full blur-[120px] opacity-20 top-[-10%] left-[-10%]"></div>
        <div class="absolute w-96 h-96 bg-purple-600 rounded-full blur-[120px] opacity-20 bottom-[-10%] right-[-10%]"></div>
    </div>

    <div class="max-w-md w-full bg-slate-800/80 backdrop-blur-xl rounded-2xl shadow-2xl p-8 border border-white/10 relative z-10">
        <div class="text-center mb-8">
            <h2 class="text-2xl font-extrabold tracking-tight text-white font-playfair">
                Facilitator Access
            </h2>
            <p class="text-slate-400 mt-2 text-sm font-sans">Request a magic link to log in or register.</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-950/60 border border-red-500/30 text-red-300 p-4 rounded-xl mb-6 text-sm" role="alert">
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-emerald-950/60 border border-emerald-500/30 text-emerald-300 p-4 rounded-xl mb-6 text-sm" role="alert">
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
        <?php endif; ?>

        <?php if ($debug_link): ?>
            <div class="bg-blue-950/60 border border-blue-500/30 text-blue-300 p-4 rounded-xl mb-6 text-xs font-mono break-all" role="alert">
                <p class="font-bold mb-1">Local / Debug Login Link:</p>
                <a href="<?php echo $debug_link; ?>" class="underline hover:text-blue-200"><?php echo htmlspecialchars($debug_link); ?></a>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="space-y-6">
            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-350 mb-2">Email Address</label>
                <input type="email" name="email" id="email" required placeholder="name@domain.com" class="block w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg shadow-inner text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors sm:text-sm font-sans">
            </div>

            <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-lg text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors cursor-pointer">
                Send Magic Link
            </button>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>

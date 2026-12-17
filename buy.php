<?php
// /buy.php - Frosted Glass Checkout supporting Free ₹0, Razorpay (Test & Live + DB Order Persistence), Direct UPI + UTR, and Sandbox Demo
require_once __DIR__ . '/common/config.php';

$course_id = intval($_GET['course_id'] ?? ($_POST['course_id'] ?? 0));
if ($course_id <= 0) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid course selected.']);
        exit;
    }
    header('Location: course.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !is_student_logged_in() && !is_admin_logged_in()) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Please sign in first to complete checkout.']);
    exit;
}

require_student_login();
$user_id = intval($_SESSION['user_id'] ?? 0);
$settings = get_settings($db);

$stmt = $db->prepare("SELECT * FROM courses WHERE id = ? LIMIT 1");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
if (!$course) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Course not found.']);
        exit;
    }
    header('Location: course.php');
    exit;
}

if ($user_id > 0 && has_course_access($db, $user_id, $course_id)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'Course already unlocked!', 'redirect' => "watch.php?course_id=$course_id"]);
        exit;
    }
    session_write_close();
    header('Location: watch.php?course_id=' . $course_id);
    exit;
}

$student = get_current_student_row($db);
if (!$student && $user_id > 0) {
    $ustmt = $db->prepare("SELECT name, email, phone FROM users WHERE id = ? LIMIT 1");
    $ustmt->execute([$user_id]);
    $student = $ustmt->fetch();
}
$student = $student ?: ['name' => 'Student', 'email' => '', 'phone' => ''];
$clean_phone = preg_replace('/\D+/', '', (string)($student['phone'] ?? ''));
if (strlen($clean_phone) > 10) $clean_phone = substr($clean_phone, -10);
if (strlen($clean_phone) !== 10) $clean_phone = '';

$amount_inr = floatval($course['price']);
if (!is_admin_logged_in() && (intval($course['is_hidden'] ?? 0) === 1 || ($amount_inr > 0 && is_paid_courses_hidden($db)))) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'This course is currently unavailable.']);
        exit;
    }
    header('Location: course.php');
    exit;
}
$amount_paise = (int)round($amount_inr * 100);
$razorpay_key = trim($settings['razorpay_key'] ?? '');
$razorpay_secret = trim($settings['razorpay_secret'] ?? '');
$upi_id = trim($settings['upi_id'] ?? '');
$configured_mode = trim($settings['payment_mode'] ?? 'sandbox');

$razorpay_missing_keys = false;
if ($amount_inr <= 0) {
    $checkout_mode = 'free';
} elseif ($configured_mode === 'razorpay') {
    if (!empty($razorpay_key) && !empty($razorpay_secret)) {
        $checkout_mode = 'razorpay';
    } else {
        $razorpay_missing_keys = true;
        $checkout_mode = !empty($upi_id) ? 'upi_manual' : 'razorpay_unconfigured';
    }
} elseif ($configured_mode === 'upi_manual' && !empty($upi_id)) {
    $checkout_mode = 'upi_manual';
} else {
    $checkout_mode = 'sandbox';
}

function beu_razorpay_api(string $method, string $path, string $key, string $secret, ?array $payload = null): array {
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'code' => 0, 'error' => 'Server cURL extension unavailable.', 'data' => null];
    }
    $ch = curl_init('https://api.razorpay.com/v1/' . ltrim($path, '/'));
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $key . ':' . $secret,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true
    ];
    $ca_candidates = array_filter([
        '/etc/pki/tls/certs/ca-bundle.crt',
        '/etc/ssl/certs/ca-certificates.crt',
        '/etc/ssl/cert.pem',
        function_exists('openssl_get_cert_locations') ? (openssl_get_cert_locations()['default_cert_file'] ?? '') : ''
    ]);
    foreach ($ca_candidates as $ca_path) {
        if (is_file($ca_path)) {
            $opts[CURLOPT_CAINFO] = $ca_path;
            break;
        }
    }
    if (strtoupper($method) === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_HTTPHEADER] = ['Content-Type: application/json'];
        $opts[CURLOPT_POSTFIELDS] = json_encode($payload ?? []);
    }
    curl_setopt_array($ch, $opts);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cerr = curl_error($ch);
    if ($res === false) {
        return ['ok' => false, 'code' => 0, 'error' => 'Razorpay connection error: ' . ($cerr ?: 'network failure'), 'data' => null];
    }
    $data = json_decode((string)$res, true);
    $ok = ($code >= 200 && $code < 300) && is_array($data);
    $err_msg = is_array($data) ? ($data['error']['description'] ?? $data['error']['reason'] ?? '') : '';
    if (!$ok && $err_msg === '') {
        $err_msg = "Razorpay API returned HTTP {$code}.";
    }
    return ['ok' => $ok, 'code' => $code, 'error' => $err_msg, 'data' => $data];
}

// POST Payment Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!verify_csrf()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Security token expired. Refresh and try again.']);
        exit;
    }

    $action = $_POST['action'] ?? '';
    $receipt = 'BEU_' . $user_id . '_' . $course_id . '_' . time();

    try {
        if ($action === 'enroll_free' && $amount_inr <= 0) {
            $ins = $db->prepare("INSERT INTO orders (user_id, course_id, amount, status, payment_id, receipt, payment_method) VALUES (?, ?, 0, 'success', ?, ?, 'free')");
            $ins->execute([$user_id, $course_id, 'FREE_' . time(), $receipt]);
            echo json_encode(['status' => 'success', 'message' => 'Enrolled for free!', 'redirect' => "watch.php?course_id=$course_id"]);
            exit;
        }

        if ($action === 'sandbox_pay') {
            $ins = $db->prepare("INSERT INTO orders (user_id, course_id, amount, status, payment_id, receipt, payment_method) VALUES (?, ?, ?, 'success', ?, ?, 'sandbox')");
            $ins->execute([$user_id, $course_id, $amount_inr, 'pay_demo_' . bin2hex(random_bytes(5)), $receipt]);
            echo json_encode(['status' => 'success', 'message' => 'Test enrollment unlocked!', 'redirect' => "watch.php?course_id=$course_id"]);
            exit;
        }

        if ($action === 'submit_upi_utr') {
            $utr = strtoupper(trim($_POST['utr_number'] ?? ''));
            if (!preg_match('/^[A-Z0-9]{8,22}$/', $utr)) {
                echo json_encode(['status' => 'error', 'message' => 'Enter a valid 12-digit UPI UTR / Reference number.']);
                exit;
            }
            $ins = $db->prepare("INSERT INTO orders (user_id, course_id, amount, status, payment_id, receipt, payment_method) VALUES (?, ?, ?, 'pending', ?, ?, 'upi_manual')");
            $ins->execute([$user_id, $course_id, $amount_inr, 'UTR_' . $utr, $receipt]);
            echo json_encode(['status' => 'pending', 'message' => "UTR $utr submitted! Course unlocks as soon as admin verifies your payment."]);
            exit;
        }

        if ($action === 'create_razorpay_order') {
            if ($checkout_mode !== 'razorpay') {
                echo json_encode(['status' => 'error', 'message' => 'Razorpay gateway is not active or keys are missing in Admin Settings.']);
                exit;
            }
            if ($amount_paise < 100) {
                echo json_encode(['status' => 'error', 'message' => 'Razorpay requires a minimum course price of ₹1.00.']);
                exit;
            }

            $rzp = beu_razorpay_api('POST', 'orders', $razorpay_key, $razorpay_secret, [
                'amount' => $amount_paise,
                'currency' => 'INR',
                'receipt' => $receipt,
                'notes' => ['user_id' => (string)$user_id, 'course_id' => (string)$course_id]
            ]);
            if (!$rzp['ok'] || empty($rzp['data']['id'])) {
                echo json_encode(['status' => 'error', 'message' => $rzp['error'] ?: 'Failed to initialize Razorpay order.']);
                exit;
            }
            $rzp_order_id = (string)$rzp['data']['id'];

            // Persist pending order in DB so verification survives serverless hops/app switches
            $db->prepare("INSERT INTO orders (user_id, course_id, amount, status, payment_id, receipt, payment_method) VALUES (?, ?, ?, 'pending', ?, ?, 'razorpay')")
               ->execute([$user_id, $course_id, $amount_inr, $rzp_order_id, $receipt]);

            $_SESSION['pending_rzp_order'] = [
                'order_id' => $rzp_order_id,
                'user_id' => $user_id,
                'course_id' => $course_id,
                'amount' => $amount_inr,
                'receipt' => $receipt
            ];

            echo json_encode([
                'status' => 'success',
                'order_id' => $rzp_order_id,
                'amount' => $amount_paise,
                'key' => $razorpay_key
            ]);
            exit;
        }

        if ($action === 'verify_razorpay') {
            if (empty($razorpay_secret)) {
                echo json_encode(['status' => 'error', 'message' => 'Razorpay secret not configured.']);
                exit;
            }
            $rzp_order_id = trim($_POST['razorpay_order_id'] ?? '');
            $rzp_payment_id = trim($_POST['razorpay_payment_id'] ?? '');
            $rzp_sig = trim($_POST['razorpay_signature'] ?? '');

            if ($rzp_order_id === '' || $rzp_payment_id === '' || $rzp_sig === '') {
                echo json_encode(['status' => 'error', 'message' => 'Incomplete Razorpay payment response.']);
                exit;
            }

            $expected_sig = hash_hmac('sha256', $rzp_order_id . '|' . $rzp_payment_id, $razorpay_secret);
            if (!hash_equals($expected_sig, $rzp_sig)) {
                echo json_encode(['status' => 'error', 'message' => 'Payment signature verification failed.']);
                exit;
            }

            // 3-tier resilient lookup: DB pending row -> Session -> Live Razorpay Order API
            $db_ord = $db->prepare("SELECT * FROM orders WHERE payment_id = ? AND user_id = ? AND course_id = ? AND payment_method = 'razorpay' ORDER BY id DESC LIMIT 1");
            $db_ord->execute([$rzp_order_id, $user_id, $course_id]);
            $existing_pending = $db_ord->fetch();

            $pending_sess = $_SESSION['pending_rzp_order'] ?? null;
            $sess_matches = $pending_sess
                && ($pending_sess['order_id'] ?? '') === $rzp_order_id
                && intval($pending_sess['course_id']) === $course_id
                && intval($pending_sess['user_id']) === $user_id;

            if (!$existing_pending && !$sess_matches) {
                $remote = beu_razorpay_api('GET', 'orders/' . rawurlencode($rzp_order_id), $razorpay_key, $razorpay_secret);
                $notes = $remote['data']['notes'] ?? [];
                if (!$remote['ok'] || intval($notes['user_id'] ?? 0) !== $user_id || intval($notes['course_id'] ?? 0) !== $course_id) {
                    echo json_encode(['status' => 'error', 'message' => 'Order ownership verification failed. Contact support with Payment ID: ' . $rzp_payment_id]);
                    exit;
                }
            }

            unset($_SESSION['pending_rzp_order']);

            if ($existing_pending) {
                $db->prepare("UPDATE orders SET status = 'success', payment_id = ? WHERE id = ?")
                   ->execute([$rzp_payment_id, (int)$existing_pending['id']]);
            } else {
                $use_receipt = $sess_matches ? ($pending_sess['receipt'] ?? $receipt) : $receipt;
                $db->prepare("INSERT INTO orders (user_id, course_id, amount, status, payment_id, receipt, payment_method) VALUES (?, ?, ?, 'success', ?, ?, 'razorpay')")
                   ->execute([$user_id, $course_id, $amount_inr, $rzp_payment_id, $use_receipt]);
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Payment verified! Course unlocked.',
                'redirect' => "watch.php?course_id=$course_id"
            ]);
            exit;
        }

        echo json_encode(['status' => 'error', 'message' => 'Invalid checkout action.']);
    } catch (Exception $e) {
        error_log('buy.php error: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Checkout error occurred. Please retry.']);
    }
    exit;
}

$page_title = 'Checkout';
require_once __DIR__ . '/common/header.php';

$mrp = floatval($course['mrp']);
$upi_intent_url = $upi_id !== '' ? ('upi://pay?' . http_build_query([
    'pa' => $upi_id,
    'pn' => $settings['app_name'] ?? 'BEU Bihar',
    'am' => number_format($amount_inr, 2, '.', ''),
    'cu' => 'INR',
    'tn' => 'Course #' . $course_id
])) : '';
?>

<div class="w-full max-w-xl mx-auto px-3 sm:px-4 pt-5 pb-24 space-y-5 min-w-0">

    <a href="course_detail.php?id=<?php echo $course_id; ?>" class="inline-flex items-center gap-2 text-xs font-bold text-slate-300 hover:text-cyan-300">
        <i class="fas fa-arrow-left"></i> Back to Course Details
    </a>

    <!-- Course Order Summary Glass Card -->
    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6 space-y-5 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-36 h-36 bg-cyan-500/20 blur-3xl rounded-full pointer-events-none"></div>

        <div class="flex items-start justify-between gap-4 border-b border-white/10 pb-4">
            <div class="space-y-1">
                <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/20 border border-cyan-400/35 text-cyan-300 text-[10px] font-extrabold uppercase tracking-widest">
                    <?php echo htmlspecialchars($course['category'] ?? 'BEU B.Tech'); ?>
                </span>
                <h1 class="text-lg font-extrabold text-white leading-snug pt-1"><?php echo htmlspecialchars($course['title']); ?></h1>
                <p class="text-[11px] text-slate-300">Full Access • Video Lectures • Toppers PDFs • Quizzes • Certificate</p>
            </div>
        </div>

        <div class="space-y-2 text-xs">
            <div class="flex justify-between text-slate-300">
                <span>Student Account</span>
                <span class="font-bold text-white"><?php echo htmlspecialchars($student['name']); ?></span>
            </div>
            <?php if ($mrp > $amount_inr): ?>
            <div class="flex justify-between text-slate-400">
                <span>Original MRP</span>
                <span class="line-through">₹<?php echo number_format($mrp, 2); ?></span>
            </div>
            <?php endif; ?>
            <div class="flex justify-between items-center pt-2 border-t border-white/10">
                <span class="text-sm font-extrabold text-white">Total Payable</span>
                <span class="text-2xl font-black text-cyan-300"><?php echo $amount_inr <= 0 ? 'FREE (₹0)' : '₹' . number_format($amount_inr, 2); ?></span>
            </div>
        </div>

        <!-- Dynamic Payment Action Box -->
        <div id="checkout_status" class="hidden p-3.5 rounded-2xl text-xs font-bold"></div>

        <?php if ($checkout_mode === 'free'): ?>
            <button type="button" id="pay_action_btn" onclick="runCheckoutAction('enroll_free')" class="w-full btn-glow py-3.5 rounded-2xl text-xs font-extrabold uppercase tracking-widest shadow-xl">
                Unlock Course Free Now <i class="fas fa-unlock-alt ml-1.5"></i>
            </button>

        <?php elseif ($checkout_mode === 'razorpay'): ?>
            <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            <button type="button" id="rzp_pay_btn" onclick="startRazorpay()" class="w-full btn-glow py-3.5 rounded-2xl text-xs font-extrabold uppercase tracking-widest shadow-xl">
                Pay ₹<?php echo number_format($amount_inr, 2); ?> via Razorpay (UPI / Card / NetBanking)
            </button>
            <p class="text-[10px] text-center text-slate-400">
                Mode: <strong class="text-cyan-300"><?php echo stripos($razorpay_key, 'rzp_live_') === 0 ? 'Razorpay Live' : 'Razorpay Test'; ?></strong>
            </p>

        <?php elseif ($checkout_mode === 'razorpay_unconfigured'): ?>
            <div class="p-4 rounded-2xl bg-amber-500/15 border border-amber-400/35 text-xs text-amber-200 space-y-2">
                <p class="font-extrabold"><i class="fas fa-exclamation-triangle mr-1"></i> Razorpay Keys Not Configured</p>
                <p class="text-[11px] opacity-90">Razorpay gateway is selected, but Key ID or Key Secret is empty in <strong>Admin &rarr; Settings &rarr; Payment Gateway</strong>.</p>
            </div>

        <?php elseif ($checkout_mode === 'upi_manual'): ?>
            <div class="p-4 rounded-2xl bg-white/5 border border-white/10 space-y-3 text-center">
                <p class="text-xs font-extrabold text-cyan-300 uppercase tracking-wider">Direct UPI Payment</p>
                <p class="text-xs text-slate-200">Pay <strong class="text-white">₹<?php echo number_format($amount_inr, 2); ?></strong> to UPI ID: <code class="px-2 py-0.5 rounded bg-black/40 text-cyan-300"><?php echo htmlspecialchars($upi_id); ?></code></p>
                <a href="<?php echo htmlspecialchars($upi_intent_url); ?>" class="inline-flex items-center gap-2 glass-pill hover:bg-white/15 px-4 py-2 rounded-xl text-xs font-bold text-white">
                    <i class="fas fa-mobile-alt text-emerald-400"></i> Open UPI App
                </a>
                <form onsubmit="submitUtr(event)" class="space-y-2.5 pt-2 text-left">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-300">Enter 12-Digit UTR / Transaction ID</label>
                    <input type="text" id="utr_number" required minlength="8" maxlength="22" placeholder="e.g. 412345678901" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-mono uppercase">
                    <button type="submit" id="pay_action_btn" class="w-full btn-glow py-3 rounded-xl text-xs font-extrabold uppercase tracking-wider">
                        Submit UTR for Verification
                    </button>
                </form>
            </div>

        <?php else: ?>
            <div class="p-4 rounded-2xl bg-indigo-500/15 border border-indigo-400/30 space-y-3">
                <p class="text-[11px] text-indigo-200 font-semibold">
                    <i class="fas fa-flask mr-1 text-cyan-300"></i> Sandbox Demo Checkout Mode active (configure Razorpay or UPI ID in Admin Settings for live charges).
                </p>
                <button type="button" id="pay_action_btn" onclick="runCheckoutAction('sandbox_pay')" class="w-full btn-glow py-3.5 rounded-2xl text-xs font-extrabold uppercase tracking-widest shadow-xl">
                    Complete Test Purchase &amp; Unlock Now <i class="fas fa-bolt ml-1"></i>
                </button>
            </div>
        <?php endif; ?>

        <p class="text-[10px] text-center text-slate-400">
            <i class="fas fa-shield-alt text-emerald-400 mr-1"></i> 256-bit CSRF &amp; Server-Verified Checkout • <a href="terms.php" class="text-cyan-300 underline">Refund Policy</a>
        </p>
    </div>
</div>

<script>
const COURSE_ID = <?php echo $course_id; ?>;
const CSRF = window.CSRF_TOKEN;

function showCheckoutStatus(msg, ok) {
    const box = document.getElementById('checkout_status');
    box.classList.remove('hidden', 'bg-red-500/20', 'text-red-200', 'bg-emerald-500/20', 'text-emerald-200');
    box.classList.add(ok ? 'bg-emerald-500/20' : 'bg-red-500/20', ok ? 'text-emerald-200' : 'text-red-200');
    box.textContent = msg;
}

async function postBuyAction(fd) {
    const res = await fetch('buy.php?course_id=' + COURSE_ID, { method: 'POST', credentials: 'same-origin', body: fd });
    const ctype = (res.headers.get('content-type') || '').toLowerCase();
    if (!ctype.includes('application/json')) {
        throw new Error('Unexpected server response (' + res.status + '). Please refresh and retry.');
    }
    return await res.json();
}

async function runCheckoutAction(action, extra = {}) {
    const btn = document.getElementById('pay_action_btn') || document.getElementById('rzp_pay_btn');
    const origText = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Processing...'; }
    try {
        const fd = new FormData();
        fd.append('csrf_token', CSRF);
        fd.append('course_id', COURSE_ID);
        fd.append('action', action);
        Object.entries(extra).forEach(([k, v]) => fd.append(k, v));

        const data = await postBuyAction(fd);
        if (data.status === 'success') {
            showCheckoutStatus(data.message, true);
            setTimeout(() => { window.location.href = data.redirect || ('watch.php?course_id=' + COURSE_ID); }, 600);
        } else if (data.status === 'pending') {
            showCheckoutStatus(data.message, true);
            if (btn) { btn.disabled = false; btn.innerHTML = origText; }
        } else {
            showCheckoutStatus(data.message || 'Checkout failed.', false);
            if (btn) { btn.disabled = false; btn.innerHTML = origText; }
        }
    } catch (err) {
        showCheckoutStatus(err.message || 'Network error while verifying checkout.', false);
        if (btn) { btn.disabled = false; btn.innerHTML = origText; }
    }
}

function submitUtr(e) {
    e.preventDefault();
    runCheckoutAction('submit_upi_utr', { utr_number: document.getElementById('utr_number').value });
}

function ensureRazorpayLoaded() {
    if (typeof window.Razorpay === 'function') return Promise.resolve();
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://checkout.razorpay.com/v1/checkout.js';
        s.onload = () => typeof window.Razorpay === 'function' ? resolve() : reject(new Error('Razorpay script unavailable.'));
        s.onerror = () => reject(new Error('Unable to load Razorpay Checkout (check internet or adblocker).'));
        document.head.appendChild(s);
    });
}

async function startRazorpay() {
    const btn = document.getElementById('rzp_pay_btn');
    const origText = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Creating Order...'; }

    try {
        await ensureRazorpayLoaded();
        const fd = new FormData();
        fd.append('csrf_token', CSRF);
        fd.append('course_id', COURSE_ID);
        fd.append('action', 'create_razorpay_order');

        const order = await postBuyAction(fd);
        if (order.status !== 'success') {
            showCheckoutStatus(order.message || 'Unable to initialize Razorpay order.', false);
            if (btn) { btn.disabled = false; btn.innerHTML = origText; }
            return;
        }

        const rzp = new window.Razorpay({
            key: order.key,
            amount: order.amount,
            currency: 'INR',
            name: <?php echo json_encode($settings['app_name'] ?? 'BEU Bihar'); ?>,
            description: <?php echo json_encode($course['title']); ?>,
            order_id: order.order_id,
            prefill: {
                name: <?php echo json_encode($student['name']); ?>,
                email: <?php echo json_encode($student['email']); ?>,
                contact: <?php echo json_encode($clean_phone); ?>
            },
            modal: {
                ondismiss: function() {
                    if (btn) { btn.disabled = false; btn.innerHTML = origText; }
                }
            },
            handler: function(response) {
                showCheckoutStatus('Verifying payment with server...', true);
                runCheckoutAction('verify_razorpay', {
                    razorpay_order_id: response.razorpay_order_id,
                    razorpay_payment_id: response.razorpay_payment_id,
                    razorpay_signature: response.razorpay_signature
                });
            }
        });
        rzp.on('payment.failed', function(resp) {
            const msg = (resp && resp.error && resp.error.description) ? resp.error.description : 'Payment failed or cancelled.';
            showCheckoutStatus(msg, false);
            if (btn) { btn.disabled = false; btn.innerHTML = origText; }
        });
        rzp.open();
    } catch (err) {
        showCheckoutStatus(err.message || 'Failed to launch Razorpay Checkout.', false);
        if (btn) { btn.disabled = false; btn.innerHTML = origText; }
    }
}
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

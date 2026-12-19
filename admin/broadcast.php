<?php
// /admin/broadcast.php
require_once __DIR__ . '/common/header.php';
require_once __DIR__ . '/../common/telegram_helper.php';

$cfg = get_bot_automation_config($db);
$base_url = beu_bot_base_url();
$tg_webhook_url = $base_url . '/api/telegram_webhook.php';
$wa_webhook_url = $base_url . '/api/whatsapp_webhook.php';
$cron_url = $base_url . '/api/cron_broadcast.php?secret=' . urlencode($cfg['cron_secret']);

$success_msg = '';
$error_msg = '';
$broadcast_preview = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } else {
        $act = $_POST['action'] ?? '';
        if ($act === 'save_config') {
            $pairs = [
                'telegram_bot_token' => trim($_POST['telegram_bot_token'] ?? ''),
                'telegram_bot_username' => ltrim(trim($_POST['telegram_bot_username'] ?? ''), '@'),
                'telegram_channel_id' => trim($_POST['telegram_channel_id'] ?? ''),
                'telegram_access_mode' => in_array($_POST['telegram_access_mode'] ?? '', ['free', 'hybrid', 'paid'], true) ? $_POST['telegram_access_mode'] : 'hybrid',
                'telegram_paid_join_url' => trim($_POST['telegram_paid_join_url'] ?? ''),
                'whatsapp_cloud_token' => trim($_POST['whatsapp_cloud_token'] ?? ''),
                'whatsapp_phone_number_id' => trim($_POST['whatsapp_phone_number_id'] ?? ''),
                'whatsapp_verify_token' => trim($_POST['whatsapp_verify_token'] ?? 'beubihar_wa_verify_2026'),
                'cron_secret' => trim($_POST['cron_secret'] ?? 'beubihar_cron_2026')
            ];
            save_bot_automation_config($db, $pairs);
            $cfg = get_bot_automation_config($db);
            $cron_url = $base_url . '/api/cron_broadcast.php?secret=' . urlencode($cfg['cron_secret']);
            $success_msg = 'Telegram & WhatsApp Bot configuration saved successfully.';
        } elseif ($act === 'set_tg_webhook') {
            $tok = trim($cfg['telegram_bot_token']);
            if ($tok === '') {
                $error_msg = 'Enter and save your Telegram Bot Token (from @BotFather) first.';
            } else {
                $me = tg_api_call($tok, 'getMe');
                $wh = tg_api_call($tok, 'setWebhook', ['url' => $tg_webhook_url, 'allowed_updates' => ['message', 'callback_query']]);
                if (!empty($wh['ok'])) {
                    if (!empty($me['result']['username'])) {
                        save_bot_automation_config($db, ['telegram_bot_username' => $me['result']['username']]);
                        $cfg = get_bot_automation_config($db);
                    }
                    $bot_name = $me['result']['username'] ?? 'Bot';
                    $success_msg = "Telegram Webhook connected live for @{$bot_name} -> {$tg_webhook_url}";
                } else {
                    $error_msg = 'Telegram API error: ' . htmlspecialchars($wh['description'] ?? $wh['error'] ?? 'Could not register webhook.');
                }
            }
        } elseif ($act === 'publish_broadcast') {
            $kind = $_POST['kind'] ?? 'course';
            $branch = $_POST['branch'] ?? 'CSE';
            $sem = max(1, min(8, intval($_POST['sem'] ?? 1)));
            $ref_id = intval($_POST['ref_id'] ?? 0);
            $custom_msg = trim($_POST['custom_msg'] ?? '');
            $send_tg = !empty($_POST['send_telegram']);

            $broadcast_preview = tg_broadcast_latest($db, $kind, $base_url, $ref_id, $branch, $sem, $custom_msg, $send_tg);
            if ($send_tg && !empty($broadcast_preview['telegram_result']['ok'])) {
                $success_msg = 'Posted to Telegram Channel AND generated ready-to-share WhatsApp post below!';
            } elseif ($send_tg && !empty($broadcast_preview['telegram_result']['skipped'])) {
                $success_msg = 'WhatsApp Channel post generated below! (Telegram send skipped until Bot Token + Channel ID are saved.)';
            } elseif ($send_tg) {
                $error_msg = 'WhatsApp preview generated, but Telegram returned: ' . htmlspecialchars($broadcast_preview['telegram_result']['description'] ?? $broadcast_preview['telegram_result']['error'] ?? 'Check Bot Admin permissions on Channel.');
            } else {
                $success_msg = 'Generated clean Broadcast Preview & WhatsApp Channel post below!';
            }
        }
    }
}

$courses_list = $db->query("SELECT id, title, price FROM courses ORDER BY id DESC LIMIT 20")->fetchAll();
$notices_list = $db->query("SELECT id, title, date FROM notices_db ORDER BY id DESC LIMIT 12")->fetchAll();
$branches = get_beu_branches();
?>

<div class="max-w-7xl mx-auto p-4 md:p-6 pb-20">
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
            <i class="fab fa-telegram text-sky-600"></i> Telegram Selective Bot &amp; Free WhatsApp Publisher
        </h2>
        <p class="text-xs font-semibold text-slate-500 mt-1">
            Interactive Branch &rarr; Sem (1–8) &rarr; Syllabus / PYQ / Organizer / Notes Bot + Channel Auto-Broadcast + Free Meta WhatsApp Cloud API.
        </p>
    </div>
    <a href="auto_import.php" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-black hover:bg-slate-800 transition">
        <i class="fas fa-robot mr-1.5"></i> Back to Auto-Scraper
    </a>
</div>

<?php if ($success_msg): ?>
    <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
        <i class="fas fa-check-circle text-emerald-600 text-base"></i> <?= $success_msg ?>
    </div>
<?php endif; ?>
<?php if ($error_msg): ?>
    <div class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2">
        <i class="fas fa-triangle-exclamation text-rose-600 text-base"></i> <?= $error_msg ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left Column: Instant Broadcast + WhatsApp Generator -->
    <div class="lg:col-span-7 space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-base font-black text-slate-900 mb-1 flex items-center gap-2">
                <i class="fas fa-bullhorn text-indigo-600"></i> Instant Channel Broadcast &amp; WhatsApp Generator
            </h3>
            <p class="text-[11px] font-semibold text-slate-500 mb-4">
                Publish a new Course, Official Notice, or selective Branch-Semester pack directly to your Telegram Channel &amp; generate a 1-click WhatsApp Channel post.
            </p>
            <form method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="publish_broadcast">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Content Type</label>
                        <select name="kind" id="bKind" onchange="toggleBFields()" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold bg-slate-50">
                            <option value="course">Course / Paid Pack</option>
                            <option value="notice">BEU Official Notice</option>
                            <option value="bundle">Branch × Sem Study Pack</option>
                            <option value="custom">Custom Announcement</option>
                        </select>
                    </div>
                    <div id="bCourseBox">
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Pick Course (optional)</label>
                        <select name="ref_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold bg-slate-50">
                            <option value="0">Latest Course (Auto)</option>
                            <?php foreach ($courses_list as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['title']) ?> (<?= ((float)$c['price'] <= 0) ? 'Free' : '₹' . intval($c['price']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="bBranchSemBox" class="hidden sm:col-span-2 grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Branch</label>
                            <select name="branch" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold bg-slate-50">
                                <?php foreach ($branches as $bk => $bm): ?>
                                    <option value="<?= htmlspecialchars($bk) ?>"><?= htmlspecialchars($bk) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Semester</label>
                            <select name="sem" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold bg-slate-50">
                                <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?= $s ?>">Sem <?= $s ?></option><?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Custom Message (for Custom Announcement)</label>
                    <textarea name="custom_msg" rows="2" placeholder="E.g. 2026 AKU/BEU CSE Sem-3 DSA &amp; ME Thermodynamics Organizers uploaded..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium"></textarea>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="send_telegram" value="1" checked class="rounded border-slate-300 text-indigo-600">
                        Also push live to Telegram Channel
                    </label>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-indigo-600 text-white text-xs font-black shadow-md hover:opacity-95 transition">
                        <i class="fas fa-paper-plane mr-1.5"></i> Broadcast &amp; Generate WhatsApp Post
                    </button>
                </div>
            </form>

            <?php if ($broadcast_preview): ?>
                <div class="mt-5 p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-emerald-900"><i class="fab fa-whatsapp text-emerald-600 mr-1"></i> Ready for WhatsApp Channel / Group</span>
                        <div class="flex gap-2">
                            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('waPreviewTxt').value); this.textContent='Copied!';" class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 text-[11px] font-black">
                                Copy Post
                            </button>
                            <a href="<?= htmlspecialchars($broadcast_preview['whatsapp_share_url']) ?>" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-black">
                                Share on WhatsApp
                            </a>
                        </div>
                    </div>
                    <textarea id="waPreviewTxt" rows="6" readonly class="w-full rounded-xl border border-emerald-200 bg-white p-3 text-xs font-mono text-slate-700"><?= htmlspecialchars($broadcast_preview['whatsapp_text']) ?></textarea>
                </div>
            <?php endif; ?>
        </div>

        <!-- Automation & Free Architecture Explainer -->
        <div class="bg-slate-900 text-white rounded-3xl p-6 space-y-4">
            <h3 class="text-base font-black flex items-center gap-2">
                <i class="fas fa-clock text-amber-400"></i> Zero-Cost Auto-Schedule &amp; WhatsApp Setup
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div class="p-4 rounded-2xl bg-white/10 space-y-2">
                    <p class="font-black text-sky-300">1. Auto-Publish Cron (100% Free)</p>
                    <p class="text-slate-300 text-[11px] leading-relaxed">
                        Paste this URL into <b>cron-job.org</b> (every 30 mins). Whenever you upload a Notice or Course, it auto-posts to your Telegram Channel once.
                    </p>
                    <input type="text" readonly value="<?= htmlspecialchars($cron_url) ?>" onclick="this.select()" class="w-full bg-black/40 border border-white/15 rounded-lg px-2.5 py-1.5 text-[10px] font-mono text-sky-200">
                </div>
                <div class="p-4 rounded-2xl bg-white/10 space-y-2">
                    <p class="font-black text-emerald-300">2. Free WhatsApp Auto-Reply Bot</p>
                    <p class="text-slate-300 text-[11px] leading-relaxed">
                        Meta WhatsApp Cloud API gives <b>1,000 free user-initiated chats/month</b>. Point Meta Webhook URL below so students texting <i>"CSE 1 Syllabus"</i> get instant PDFs:
                    </p>
                    <input type="text" readonly value="<?= htmlspecialchars($wa_webhook_url) ?>" onclick="this.select()" class="w-full bg-black/40 border border-white/15 rounded-lg px-2.5 py-1.5 text-[10px] font-mono text-emerald-200">
                    <p class="text-[10px] text-slate-400">Verify Token: <code class="text-emerald-300"><?= htmlspecialchars($cfg['whatsapp_verify_token']) ?></code></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Telegram + WhatsApp Credentials -->
    <div class="lg:col-span-5 space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-black text-slate-900">Bot &amp; Channel Credentials</h3>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="set_tg_webhook">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 text-[11px] font-black hover:bg-sky-100">
                        <i class="fas fa-plug mr-1"></i> Connect Webhook
                    </button>
                </form>
            </div>
            <form method="POST" class="space-y-3.5">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_config">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Telegram Bot Token (@BotFather)</label>
                    <input type="password" name="telegram_bot_token" value="<?= htmlspecialchars($cfg['telegram_bot_token']) ?>" placeholder="123456:ABC-DEF..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Bot Username</label>
                        <input type="text" name="telegram_bot_username" value="<?= htmlspecialchars($cfg['telegram_bot_username']) ?>" placeholder="beubihar_bot" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Channel ID / @handle</label>
                        <input type="text" name="telegram_channel_id" value="<?= htmlspecialchars($cfg['telegram_channel_id']) ?>" placeholder="@beubihar or -100..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Bot Access Strategy (Free vs Paid)</label>
                    <select name="telegram_access_mode" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold bg-slate-50">
                        <option value="hybrid" <?= $cfg['telegram_access_mode'] === 'hybrid' ? 'selected' : '' ?>>Hybrid (Syllabus + Samples Free &rarr; Paid Full Pack CTA)</option>
                        <option value="free" <?= $cfg['telegram_access_mode'] === 'free' ? 'selected' : '' ?>>100% Free Direct PDFs inside Telegram</option>
                        <option value="paid" <?= $cfg['telegram_access_mode'] === 'paid' ? 'selected' : '' ?>>Paid VIP Mode (Syllabus outline + Paid Vault link)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Optional VIP Telegram / Course Link</label>
                    <input type="url" name="telegram_paid_join_url" value="<?= htmlspecialchars($cfg['telegram_paid_join_url']) ?>" placeholder="https://t.me/+... or course link" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                </div>
                <hr class="border-slate-100 my-2">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Meta WhatsApp Permanent Token (Free Tier)</label>
                    <input type="password" name="whatsapp_cloud_token" value="<?= htmlspecialchars($cfg['whatsapp_cloud_token']) ?>" placeholder="EAAG..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">WA Phone Number ID</label>
                        <input type="text" name="whatsapp_phone_number_id" value="<?= htmlspecialchars($cfg['whatsapp_phone_number_id']) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">WA Verify Token</label>
                        <input type="text" name="whatsapp_verify_token" value="<?= htmlspecialchars($cfg['whatsapp_verify_token']) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Auto-Broadcast Cron Secret</label>
                    <input type="text" name="cron_secret" value="<?= htmlspecialchars($cfg['cron_secret']) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 text-white text-xs font-black hover:bg-slate-800 transition">
                    <i class="fas fa-save mr-1.5"></i> Save Bot &amp; Automation Settings
                </button>
            </form>
            <p class="mt-3 text-[10px] text-slate-400 font-semibold">
                Telegram Webhook URL: <code class="text-slate-600"><?= htmlspecialchars($tg_webhook_url) ?></code>
            </p>
        </div>
    </div>
</div>
</div>

<script>
function toggleBFields() {
    var k = document.getElementById('bKind').value;
    document.getElementById('bCourseBox').classList.toggle('hidden', k !== 'course');
    document.getElementById('bBranchSemBox').classList.toggle('hidden', k !== 'bundle');
}
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

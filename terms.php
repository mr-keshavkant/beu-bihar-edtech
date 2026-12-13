<?php
// /terms.php
require_once __DIR__ . '/common/header.php';
?>
<div class="p-4 space-y-5 pb-20">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <span class="text-[10px] font-black uppercase tracking-widest text-indigo-600">Legal</span>
            <h1 class="text-xl font-black text-slate-900 mt-0.5">Terms & Refund Policy</h1>
            <p class="text-[11px] text-slate-400">Effective: <?php echo date('F Y'); ?></p>
        </div>

        <div class="space-y-3 text-xs text-slate-600 leading-relaxed">
            <h2 class="font-extrabold text-slate-900 text-sm">1. Course Access & License</h2>
            <p>Enrolled courses, PDF notes, and mock tests are licensed for personal academic use only. Redistribution, screen-recording for resale, or sharing account credentials is prohibited.</p>

            <h2 class="font-extrabold text-slate-900 text-sm pt-2">2. Payments & Refund Policy</h2>
            <p>All course fees are displayed clearly before checkout. Free preview lessons and notes are available before purchase so you can evaluate course quality. If a duplicate payment or technical billing failure occurs, contact support within 7 days for resolution.</p>

            <h2 class="font-extrabold text-slate-900 text-sm pt-2">3. Support</h2>
            <p>Reach out at <a href="mailto:<?php echo htmlspecialchars($settings['support_email']); ?>" class="text-indigo-600 font-bold"><?php echo htmlspecialchars($settings['support_email']); ?></a> for assistance.</p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/common/bottom.php'; ?>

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
            <?php $hide_paid = is_paid_courses_hidden($db); ?>
            <h2 class="font-extrabold text-slate-900 text-sm">1. Study Content &amp; License</h2>
            <p>Courses, syllabus PDFs, handwritten notes, PYQs, and quizzes are provided for personal academic preparation only. Unauthorized commercial redistribution is prohibited.</p>

            <?php if ($hide_paid): ?>
            <h2 class="font-extrabold text-slate-900 text-sm pt-2">2. Community Conduct &amp; Safety</h2>
            <p>Students using BEU Connect Chat must keep discussions respectful and academic. Offensive content, harassment, adult material, and unauthorized uploads are automatically moderated and may lead to suspension.</p>
            <?php else: ?>
            <h2 class="font-extrabold text-slate-900 text-sm pt-2">2. Payments &amp; Refund Policy</h2>
            <p>All course fees are displayed clearly before checkout. Free preview lessons and notes are available before purchase so you can evaluate course quality. If a duplicate payment or technical billing failure occurs, contact support within 7 days for resolution.</p>
            <?php endif; ?>

            <h2 class="font-extrabold text-slate-900 text-sm pt-2">3. Support</h2>
            <p>Reach out at <a href="mailto:<?php echo htmlspecialchars($settings['support_email']); ?>" class="text-indigo-600 font-bold"><?php echo htmlspecialchars($settings['support_email']); ?></a> for assistance.</p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/common/bottom.php'; ?>

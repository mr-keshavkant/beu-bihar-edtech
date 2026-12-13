<?php
// /admin/payments.php
require_once __DIR__ . '/common/header.php';

try {
    $revenue = (float)($db->query("SELECT SUM(amount) FROM orders WHERE status = 'success'")->fetchColumn() ?: 0);
    $success_count = (int)($db->query("SELECT COUNT(*) FROM orders WHERE status = 'success'")->fetchColumn() ?: 0);
    $failed_count = (int)($db->query("SELECT COUNT(*) FROM orders WHERE status = 'failed'")->fetchColumn() ?: 0);

    $stmt_logs = $db->query("
        SELECT orders.*, users.name AS user_name, courses.title AS course_title
        FROM orders
        JOIN users ON orders.user_id = users.id
        JOIN courses ON orders.course_id = courses.id
        WHERE orders.status IN ('success', 'failed')
        ORDER BY orders.id DESC
    ");
    $logs = $stmt_logs->fetchAll();
} catch (Exception $e) {
    $revenue = 0;
    $success_count = $failed_count = 0;
    $logs = [];
}
?>

<div id="payments_admin_main" class="p-4 md:p-6 space-y-6 max-w-5xl mx-auto pb-16">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-lg font-black uppercase tracking-wider text-slate-900">Payment Ledger</h1>
            <p class="text-xs text-slate-500">Razorpay, UPI, Free & Manual transaction history</p>
        </div>
        <a href="index.php" class="text-xs font-bold text-slate-500 hover:text-indigo-600 uppercase">
            <i class="fas fa-arrow-left mr-1"></i> Dashboard
        </a>
    </div>

    <div class="grid grid-cols-3 gap-4 bg-white border border-slate-200 rounded-2xl p-5 shadow-sm text-center">
        <div>
            <span class="block text-[10px] font-black uppercase tracking-widest text-slate-400">Total Collected</span>
            <span class="text-xl font-black text-emerald-600">₹<?php echo number_format($revenue, 2); ?></span>
        </div>
        <div class="border-l border-slate-100">
            <span class="block text-[10px] font-black uppercase tracking-widest text-slate-400">Successes</span>
            <span class="text-xl font-black text-emerald-700"><?php echo $success_count; ?></span>
        </div>
        <div class="border-l border-slate-100">
            <span class="block text-[10px] font-black uppercase tracking-widest text-slate-400">Failures</span>
            <span class="text-xl font-black text-red-600"><?php echo $failed_count; ?></span>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php if (!empty($logs)): ?>
            <?php foreach ($logs as $item):
                $is_succ = ($item['status'] === 'success');
            ?>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm space-y-2">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center space-x-2">
                            <span class="w-2.5 h-2.5 rounded-full <?php echo $is_succ ? 'bg-emerald-600' : 'bg-red-600'; ?>"></span>
                            <span class="text-sm font-black text-slate-900">₹<?php echo number_format($item['amount'], 2); ?></span>
                            <span class="text-[9px] uppercase font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600"><?php echo htmlspecialchars($item['payment_method'] ?? 'razorpay'); ?></span>
                        </div>
                        <span class="text-[10px] uppercase font-black <?php echo $is_succ ? 'text-emerald-700' : 'text-red-600'; ?>">
                            <?php echo $is_succ ? 'Success' : 'Failed'; ?>
                        </span>
                    </div>

                    <div class="text-xs text-slate-600 space-y-1">
                        <p class="truncate"><strong>Course:</strong> <?php echo htmlspecialchars($item['course_title']); ?></p>
                        <p class="truncate"><strong>Student:</strong> <?php echo htmlspecialchars($item['user_name']); ?></p>
                        <p class="truncate font-mono text-[11px]"><strong>Pay / UTR ID:</strong> <?php echo htmlspecialchars($item['payment_id'] ?: 'N/A'); ?></p>
                        <p class="truncate font-mono text-[11px]"><strong>Receipt:</strong> <?php echo htmlspecialchars($item['receipt'] ?: ($item['razorpay_order_id'] ?: 'N/A')); ?></p>
                    </div>

                    <div class="pt-2 border-t border-slate-100 text-[10px] text-slate-400 font-mono text-right">
                        <?php echo date('Y-m-d H:i:s', strtotime($item['created_at'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-span-2 text-center py-12 bg-white border border-dashed border-slate-200 rounded-2xl text-xs text-slate-400 font-bold uppercase">
                No transactions recorded yet.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

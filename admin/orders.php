<?php
// /admin/orders.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update_status') {
            $order_id = intval($_POST['order_id'] ?? 0);
            $status = trim($_POST['status'] ?? '');
            if ($order_id > 0 && in_array($status, ['pending', 'success', 'failed'], true)) {
                $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $order_id]);
                $success_msg = 'Order status updated!';
            } else {
                $error_msg = 'Invalid order or status.';
            }
        } elseif ($action === 'manual_enroll') {
            $user_id = intval($_POST['user_id'] ?? 0);
            $course_id = intval($_POST['course_id'] ?? 0);
            $amount = max(0.0, floatval($_POST['amount'] ?? 0));
            if ($user_id > 0 && $course_id > 0) {
                $rcpt = 'manual_' . $user_id . '_' . $course_id . '_' . time();
                $db->prepare("INSERT INTO orders (user_id, course_id, amount, status, razorpay_order_id, payment_id, receipt, payment_method) VALUES (?, ?, ?, 'success', ?, 'ADMIN_GRANTED', ?, 'manual')")->execute([$user_id, $course_id, $amount, $rcpt, $rcpt]);
                $success_msg = 'Student enrolled successfully!';
            } else {
                $error_msg = 'Select both student and course.';
            }
        }
    }
}

$filter_status = trim($_GET['status'] ?? '');
$where = '';
$params = [];
if (in_array($filter_status, ['pending', 'success', 'failed'], true)) {
    $where = "WHERE orders.status = ?";
    $params[] = $filter_status;
}

try {
    $stmt = $db->prepare("
        SELECT orders.*, users.name AS user_name, users.email AS user_email, courses.title AS course_title
        FROM orders
        JOIN users ON orders.user_id = users.id
        JOIN courses ON orders.course_id = courses.id
        $where
        ORDER BY orders.id DESC
    ");
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    $all_users = $db->query("SELECT id, name, email FROM users ORDER BY name ASC")->fetchAll();
    $all_courses = $db->query("SELECT id, title, price FROM courses ORDER BY title ASC")->fetchAll();
} catch (Exception $e) {
    $orders = $all_users = $all_courses = [];
}
?>

<div id="orders_admin_main" class="p-4 md:p-6 space-y-6 max-w-5xl mx-auto pb-16">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-lg font-black uppercase tracking-wider text-slate-900">Orders & Manual Enrollment</h1>
            <p class="text-xs text-slate-500"><?php echo count($orders); ?> order(s) found</p>
        </div>
        <div class="flex gap-2 text-xs">
            <a href="orders.php" class="px-3 py-1.5 rounded-lg font-bold <?php echo $filter_status === '' ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600'; ?>">All</a>
            <a href="orders.php?status=pending" class="px-3 py-1.5 rounded-lg font-bold <?php echo $filter_status === 'pending' ? 'bg-amber-500 text-white' : 'bg-white border border-slate-200 text-slate-600'; ?>">Pending</a>
            <a href="orders.php?status=success" class="px-3 py-1.5 rounded-lg font-bold <?php echo $filter_status === 'success' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600'; ?>">Success</a>
        </div>
    </div>

    <?php if ($success_msg): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl"><i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($success_msg); ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl"><i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <!-- 1-Click Manual Course Enrollment -->
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
        <h2 class="text-xs font-black uppercase tracking-widest text-indigo-600 mb-3"><i class="fas fa-user-check mr-1"></i> Grant Course Access Manually</h2>
        <form method="POST" action="orders.php" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="manual_enroll">
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Student</label>
                <select name="user_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="">Select Student...</option>
                    <?php foreach ($all_users as $u): ?>
                        <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name'] . ' (' . $u['email'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Course</label>
                <select name="course_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="">Select Course...</option>
                    <?php foreach ($all_courses as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title'] . ' (₹' . $c['price'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Amount Paid (₹)</label>
                <input type="number" step="0.01" name="amount" value="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
            </div>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider">
                Enroll Student
            </button>
        </form>
    </div>

    <!-- Orders Feed -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php if (!empty($orders)): ?>
            <?php foreach ($orders as $ord):
                $status_color = $ord['status'] === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($ord['status'] === 'failed' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-amber-50 text-amber-800 border-amber-200');
            ?>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm space-y-3">
                    <div class="flex justify-between items-start">
                        <div>
                            <span class="block text-[10px] font-mono text-slate-400">ORD-<?php echo str_pad($ord['id'], 6, '0', STR_PAD_LEFT); ?> • <?php echo htmlspecialchars(strtoupper($ord['payment_method'] ?? 'razorpay')); ?></span>
                            <span class="block text-xs font-black text-slate-800 mt-0.5"><?php echo htmlspecialchars($ord['course_title']); ?></span>
                        </div>
                        <span class="px-2.5 py-0.5 border rounded-full text-[9px] font-black uppercase <?php echo $status_color; ?>"><?php echo htmlspecialchars($ord['status']); ?></span>
                    </div>

                    <div class="text-xs text-slate-600 space-y-1">
                        <p><strong>Student:</strong> <?php echo htmlspecialchars($ord['user_name']); ?> (<?php echo htmlspecialchars($ord['user_email']); ?>)</p>
                        <p class="font-mono text-[11px]"><strong>UTR / Pay ID:</strong> <?php echo htmlspecialchars($ord['payment_id'] ?: ($ord['razorpay_order_id'] ?: 'N/A')); ?></p>
                        <p class="text-[10px] text-slate-400"><?php echo date('M d, Y H:i', strtotime($ord['created_at'])); ?></p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="font-black text-sm text-emerald-700">₹<?php echo number_format($ord['amount'], 2); ?></span>
                        <form action="" method="POST" class="flex items-center gap-1.5">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                            <select name="status" class="bg-slate-50 border border-slate-200 rounded-lg text-[10px] font-bold py-1.5 px-2">
                                <option value="pending" <?php echo $ord['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="success" <?php echo $ord['status'] === 'success' ? 'selected' : ''; ?>>Approve (Success)</option>
                                <option value="failed" <?php echo $ord['status'] === 'failed' ? 'selected' : ''; ?>>Reject (Failed)</option>
                            </select>
                            <button type="submit" class="bg-slate-900 text-white px-3 py-1.5 rounded-lg text-[10px] font-black uppercase">Save</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-span-2 text-center py-12 bg-white border border-dashed border-slate-200 rounded-2xl text-xs text-slate-400 font-bold uppercase">
                No orders found.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

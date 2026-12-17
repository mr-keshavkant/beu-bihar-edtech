<?php
require_once __DIR__ . '/common/config.php';
$page_title = 'Courses Catalog';
require_once __DIR__ . '/common/header.php';

$category = trim($_GET['category'] ?? '');
$search = trim($_GET['search'] ?? '');
$sort = trim($_GET['sort'] ?? 'latest');

$enrolled_ids = [];
if (!empty($user_id)) {
    $estmt = $db->prepare("SELECT course_id FROM orders WHERE user_id = ? AND status = 'success'");
    $estmt->execute([$user_id]);
    $enrolled_ids = array_map('intval', $estmt->fetchAll(PDO::FETCH_COLUMN));
}

$paid_hidden = is_paid_courses_hidden($db);
$vis_sql = beu_course_visibility_sql($db);

$categories = [];
try {
    $categories = $db->query("SELECT DISTINCT category FROM courses WHERE category IS NOT NULL AND category != '' AND title NOT LIKE '%Study Hub & PYQ Pack%' AND {$vis_sql} ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

$sql = "SELECT * FROM courses WHERE title NOT LIKE '%Study Hub & PYQ Pack%' AND {$vis_sql}";
$params = [];
if ($category !== '') {
    $sql .= " AND category = ?";
    $params[] = $category;
}
if ($search !== '') {
    $sql .= " AND (title LIKE ? OR description LIKE ? OR category LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($sort === 'price_low') {
    $sql .= " ORDER BY price ASC, id DESC";
} elseif ($sort === 'price_high') {
    $sql .= " ORDER BY price DESC, id DESC";
} elseif ($sort === 'popular') {
    $sql .= " ORDER BY id ASC";
} else {
    $sql .= " ORDER BY id DESC";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">

    <div class="glass-panel-strong rounded-3xl p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h1 class="text-xl font-extrabold text-white"><?php echo $paid_hidden ? 'Free BEU Video Courses &amp; Study Packs' : 'BEU Video Courses &amp; Batches'; ?></h1>
                <p class="text-xs text-slate-300">Complete video lectures, verified topper notes, quizzes &amp; certificates.</p>
            </div>
            <span class="glass-pill px-3 py-1.5 rounded-full text-[11px] font-bold text-cyan-300 w-fit">
                <?php echo count($courses); ?> Courses Found
            </span>
        </div>

        <form method="GET" class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search subject, branch, or topic..."
                       class="w-full glass-input rounded-2xl pl-9 pr-4 py-2.5 text-xs">
            </div>
            <select name="sort" onchange="this.form.submit()" class="glass-input rounded-2xl px-3.5 py-2.5 text-xs font-bold">
                <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Newest First</option>
                <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                <?php if (!$paid_hidden): ?>
                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                <?php endif; ?>
            </select>
            <?php if ($category !== ''): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
            <?php endif; ?>
            <button type="submit" class="btn-glow px-5 py-2.5 rounded-2xl text-xs font-extrabold uppercase tracking-wider">Filter</button>
        </form>

        <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
            <a href="course.php?search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>"
               class="shrink-0 px-3.5 py-1.5 rounded-full text-[11px] font-extrabold transition <?php echo $category === '' ? 'btn-glow' : 'glass-pill text-slate-300 hover:bg-white/15'; ?>">
                All Branches
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="course.php?category=<?php echo urlencode($cat); ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>"
                   class="shrink-0 px-3.5 py-1.5 rounded-full text-[11px] font-extrabold transition <?php echo $category === $cat ? 'btn-glow' : 'glass-pill text-slate-300 hover:bg-white/15'; ?>">
                    <?php echo htmlspecialchars($cat); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!empty($courses)): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($courses as $course):
                $cid = (int)$course['id'];
                $price = (float)($course['price'] ?? 0);
                $mrp = (float)($course['mrp'] ?? 0);
                $isEnrolled = in_array($cid, $enrolled_ids, true);
                $img = trim($course['image'] ?? '');
            ?>
                <div class="glass-panel rounded-3xl overflow-hidden flex flex-col justify-between hover:border-cyan-400/40 transition group">
                    <a href="course_detail.php?id=<?php echo $cid; ?>" class="block">
                        <div class="h-40 bg-slate-900/70 relative overflow-hidden">
                            <?php if ($img !== '' && file_exists(__DIR__ . '/uploads/' . $img)): ?>
                                <img src="uploads/<?php echo htmlspecialchars($img); ?>" alt="" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-cyan-500/25 via-indigo-600/35 to-violet-700/35 flex items-center justify-center">
                                    <i class="fas fa-play-circle text-4xl text-cyan-300/60"></i>
                                </div>
                            <?php endif; ?>
                            <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full glass-panel-strong text-[9px] font-extrabold uppercase tracking-wider text-cyan-300">
                                <?php echo htmlspecialchars($course['category'] ?? 'BEU'); ?>
                            </span>
                        </div>
                        <div class="p-4 space-y-1.5">
                            <h3 class="text-sm font-extrabold text-white line-clamp-2 min-h-[40px]"><?php echo htmlspecialchars($course['title']); ?></h3>
                            <p class="text-[11px] text-slate-400 line-clamp-2"><?php echo htmlspecialchars($course['description'] ?? ''); ?></p>
                        </div>
                    </a>
                    <div class="px-4 pb-4 pt-2 border-t border-white/10 flex items-center justify-between gap-2">
                        <div>
                            <span class="text-base font-black text-white"><?php echo $price <= 0 ? 'FREE' : '₹' . number_format($price); ?></span>
                            <?php if ($mrp > $price): ?>
                                <span class="text-[10px] text-slate-400 line-through ml-1">₹<?php echo number_format($mrp); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="course_detail.php?id=<?php echo $cid; ?>" class="glass-pill px-3 py-2 rounded-xl text-[10px] font-bold text-slate-200 hover:bg-white/15">Details</a>
                            <?php if ($isEnrolled): ?>
                                <a href="watch.php?course_id=<?php echo $cid; ?>" class="px-3.5 py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 text-[10px] font-extrabold uppercase">Watch</a>
                            <?php else: ?>
                                <a href="buy.php?course_id=<?php echo $cid; ?>" class="btn-glow px-3.5 py-2 rounded-xl text-[10px] font-extrabold uppercase"><?php echo $price <= 0 ? 'Enroll Free' : 'Buy Now'; ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="glass-panel rounded-3xl p-12 text-center space-y-2">
            <i class="fas fa-search text-slate-400 text-3xl"></i>
            <h3 class="text-sm font-extrabold text-white">No Matching Courses</h3>
            <p class="text-xs text-slate-400">Clear your filter or browse all BEU branches.</p>
            <a href="course.php" class="inline-block btn-glow px-5 py-2 rounded-xl text-xs font-extrabold mt-2">Show All Courses</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

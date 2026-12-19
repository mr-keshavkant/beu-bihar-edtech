<?php
// /admin/organizers.php — Unified BEU Library Studio (Syllabus / Notes / PYQs / Solved Organizers / Books + Descriptions)
require_once __DIR__ . '/common/header.php';
require_once __DIR__ . '/../common/beu_data.php';

ensure_beu_library_schema($db);

$grid_branches = get_beu_grid_branches();
$categories = [
    'pyq' => 'PYQ Question Paper',
    'organizer' => 'Solved Organizer',
    'notes' => 'Handwritten Notes',
    'book' => 'Reference Book',
    'syllabus' => 'Official Syllabus'
];

$success_msg = '';
$error_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'add_organizer') {
            $branch = beu_resolve_grid_branch((string)($_POST['branch'] ?? 'CSE'));
            $semester = max(1, min(8, intval($_POST['semester'] ?? 1)));
            $doc_cat = strtolower(trim((string)($_POST['doc_category'] ?? 'organizer')));
            if (!isset($categories[$doc_cat])) $doc_cat = 'organizer';
            $subject = trim($_POST['subject'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $paper_year = trim($_POST['paper_year'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $drive_url = trim($_POST['file_url'] ?? '');

            if ($subject === '' || $title === '') {
                $error_msg = 'Subject and Title are required.';
            } else {
                $final_url = $drive_url;
                if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
                    if ($ext !== 'pdf') {
                        $error_msg = 'Only PDF files are allowed.';
                    } else {
                        $notes_dir = __DIR__ . '/../uploads/notes';
                        if (!is_dir($notes_dir)) mkdir($notes_dir, 0777, true);
                        $new_name = strtoupper($doc_cat) . '_' . time() . '_' . uniqid() . '.pdf';
                        if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $notes_dir . '/' . $new_name)) {
                            $final_url = $new_name;
                        }
                    }
                }

                if ($error_msg === '') {
                    if ($final_url === '') {
                        $error_msg = 'Upload a PDF file or enter a Google Drive link.';
                    } else {
                        $db->prepare("INSERT INTO organizers_db (branch, semester, subject, title, paper_year, file_url, doc_category, description, source_site) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Admin Studio')")
                            ->execute([$branch, $semester, $subject, $title, $paper_year, $final_url, $doc_cat, $description]);
                        $success_msg = 'Added to BEU ' . $categories[$doc_cat] . ' Library!';
                    }
                }
            }
        } elseif ($action === 'update_organizer') {
            $id = intval($_POST['id'] ?? 0);
            $branch = beu_resolve_grid_branch((string)($_POST['branch'] ?? 'CSE'));
            $semester = max(1, min(8, intval($_POST['semester'] ?? 1)));
            $doc_cat = strtolower(trim((string)($_POST['doc_category'] ?? 'organizer')));
            if (!isset($categories[$doc_cat])) $doc_cat = 'organizer';
            $subject = trim($_POST['subject'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $paper_year = trim($_POST['paper_year'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if ($id > 0 && $title !== '') {
                $db->prepare("UPDATE organizers_db SET branch = ?, semester = ?, doc_category = ?, subject = ?, title = ?, paper_year = ?, description = ? WHERE id = ?")
                    ->execute([$branch, $semester, $doc_cat, $subject, $title, $paper_year, $description, $id]);
                $success_msg = 'Updated record #' . $id . '.';
            }
        } elseif ($action === 'delete_organizer') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $db->prepare("SELECT file_url FROM organizers_db WHERE id = ?");
            $stmt->execute([$id]);
            $fu = $stmt->fetchColumn();
            if ($fu && strpos($fu, 'http') !== 0) {
                @unlink(__DIR__ . '/../uploads/notes/' . basename($fu));
            }
            $db->prepare("DELETE FROM organizers_db WHERE id = ?")->execute([$id]);
            $success_msg = 'Resource deleted.';
        }
    }
}

$f_cat = strtolower(trim($_GET['cat'] ?? 'all'));
$f_br = strtoupper(trim($_GET['branch'] ?? 'ALL'));
$f_sem = intval($_GET['sem'] ?? 0);
$f_q = trim($_GET['q'] ?? '');

$where = 'WHERE 1=1';
$params = [];
if (isset($categories[$f_cat])) { $where .= ' AND doc_category = ?'; $params[] = $f_cat; }
if ($f_br !== '' && $f_br !== 'ALL') { $where .= ' AND branch = ?'; $params[] = $f_br; }
if ($f_sem > 0 && $f_sem <= 8) { $where .= ' AND semester = ?'; $params[] = $f_sem; }
if ($f_q !== '') {
    $where .= ' AND (title LIKE ? OR subject LIKE ? OR description LIKE ?)';
    $lk = '%' . $f_q . '%';
    array_push($params, $lk, $lk, $lk);
}

$st = $db->prepare("SELECT * FROM organizers_db $where ORDER BY semester ASC, id DESC");
$st->execute($params);
$organizers = $st->fetchAll();

$catCounts = [];
foreach ($db->query("SELECT COALESCE(doc_category,'organizer') AS cat, COUNT(*) AS cnt FROM organizers_db GROUP BY COALESCE(doc_category,'organizer')")->fetchAll() as $cc) {
    $catCounts[$cc['cat']] = (int)$cc['cnt'];
}
?>

<div class="max-w-6xl mx-auto p-4 md:p-6 space-y-6 pb-20">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black uppercase tracking-wider">BEU Library Studio</span>
            <h1 class="text-xl font-black text-slate-900 mt-1">Manage Syllabus, Notes, PYQs &amp; Organizers</h1>
            <p class="text-xs text-slate-500">Organized by Branch &times; Semester &times; Category with detailed descriptions matching Student App.</p>
        </div>
        <div class="flex gap-2">
            <a href="auto_import.php" class="px-3.5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-extrabold uppercase"><i class="fas fa-magic mr-1"></i> Auto-Scraper</a>
            <a href="index.php" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold uppercase"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
        </div>
    </div>

    <?php if ($success_msg): ?><div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($error_msg); ?></div><?php endif; ?>

    <!-- Category Summary Filter Pills -->
    <div class="flex flex-wrap gap-2">
        <a href="?cat=all&branch=<?php echo urlencode($f_br); ?>&sem=<?php echo $f_sem; ?>" class="px-3.5 py-2 rounded-xl text-xs font-extrabold <?php echo $f_cat === 'all' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-700'; ?>">
            All (<?php echo array_sum($catCounts); ?>)
        </a>
        <?php foreach ($categories as $ck => $clabel): ?>
            <a href="?cat=<?php echo $ck; ?>&branch=<?php echo urlencode($f_br); ?>&sem=<?php echo $f_sem; ?>" class="px-3.5 py-2 rounded-xl text-xs font-extrabold <?php echo $f_cat === $ck ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700'; ?>">
                <?php echo htmlspecialchars($clabel); ?> (<?php echo $catCounts[$ck] ?? 0; ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Add Resource Studio Form -->
        <div class="lg:col-span-4 bg-white border border-slate-200 rounded-2xl p-5 shadow-sm h-fit">
            <h2 class="text-xs font-black uppercase tracking-widest text-indigo-600 mb-4">Add Resource to Library</h2>
            <form method="POST" enctype="multipart/form-data" class="space-y-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_organizer">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Category *</label>
                    <select name="doc_category" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                        <?php foreach ($categories as $ck => $cl): ?>
                            <option value="<?php echo $ck; ?>"><?php echo htmlspecialchars($cl); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Branch (22 BEU)</label>
                        <select name="branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                            <?php foreach ($grid_branches as $gk => $gm): ?>
                                <option value="<?php echo htmlspecialchars($gk); ?>"><?php echo htmlspecialchars($gm['short']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Semester</label>
                        <select name="semester" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                            <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>">Sem <?php echo $s; ?></option><?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Subject Name *</label>
                    <input type="text" name="subject" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold" placeholder="e.g. Data Structures & Algorithms">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Title *</label>
                        <input type="text" name="title" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold" placeholder="DSA Handwritten Unit Notes">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Year / Era</label>
                        <input type="text" name="paper_year" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2.5 text-xs font-bold" placeholder="2025">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Detailed Description</label>
                    <textarea name="description" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs" placeholder="Topics covered, unit breakdown, BEU exam importance..."></textarea>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Google Drive / PDF Link</label>
                    <input type="url" name="file_url" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs" placeholder="https://drive.google.com/file/d/...">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">OR Upload PDF File</label>
                    <input type="file" name="pdf_file" accept="application/pdf" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest">Save to BEU Library</button>
            </form>
        </div>

        <!-- Library Filter & Editable Records -->
        <div class="lg:col-span-8 space-y-4">
            <form method="GET" class="bg-white border border-slate-200 rounded-2xl p-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="hidden" name="cat" value="<?php echo htmlspecialchars($f_cat); ?>">
                <select name="branch" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                    <option value="ALL">All Branches</option>
                    <?php foreach ($grid_branches as $gk => $gm): ?>
                        <option value="<?php echo htmlspecialchars($gk); ?>" <?php echo $f_br === $gk ? 'selected' : ''; ?>><?php echo htmlspecialchars($gm['short']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="sem" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                    <option value="0">All Semesters</option>
                    <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>" <?php echo $f_sem === $s ? 'selected' : ''; ?>>Semester <?php echo $s; ?></option><?php endfor; ?>
                </select>
                <div class="flex gap-1.5">
                    <input type="search" name="q" value="<?php echo htmlspecialchars($f_q); ?>" placeholder="Search title, subject..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    <button type="submit" class="px-3.5 bg-slate-900 text-white rounded-xl text-xs font-bold">Go</button>
                </div>
            </form>

            <div class="space-y-3">
                <?php foreach ($organizers as $org):
                    $catKey = $org['doc_category'] ?? 'organizer';
                    $rawU = trim((string)$org['file_url']);
                    $viewHref = (strpos($rawU, 'http') === 0)
                        ? ('../view_pdf.php?drive=' . urlencode($rawU) . '&title=' . urlencode($org['title']))
                        : ('../view_pdf.php?file=' . urlencode(basename($rawU)));
                ?>
                    <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2.5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 bg-indigo-100 text-indigo-700 text-[10px] font-black rounded"><?php echo htmlspecialchars($org['branch']); ?> &bull; Sem <?php echo (int)$org['semester']; ?></span>
                                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 text-[10px] font-black rounded uppercase"><?php echo htmlspecialchars($catKey); ?></span>
                                    <?php if (!empty($org['paper_year'])): ?><span class="text-[10px] text-amber-600 font-bold"><?php echo htmlspecialchars($org['paper_year']); ?></span><?php endif; ?>
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-900"><?php echo htmlspecialchars($org['title']); ?></h3>
                                <p class="text-[11px] font-bold text-slate-500"><?php echo htmlspecialchars($org['subject']); ?></p>
                                <p class="text-xs text-slate-600 leading-relaxed"><?php echo htmlspecialchars(beu_resource_description($org)); ?></p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="<?php echo htmlspecialchars($viewHref); ?>" target="_blank" class="px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 text-[11px] font-extrabold">Preview</a>
                                <form method="POST" onsubmit="return confirm('Delete this item?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_organizer">
                                    <input type="hidden" name="id" value="<?php echo (int)$org['id']; ?>">
                                    <button type="submit" class="w-8 h-8 rounded-lg bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white flex items-center justify-center"><i class="fas fa-trash text-xs"></i></button>
                                </form>
                            </div>
                        </div>

                        <details class="text-xs">
                            <summary class="cursor-pointer font-bold text-indigo-600 text-[11px]">Edit Metadata &amp; Description</summary>
                            <form method="POST" class="mt-2.5 grid grid-cols-1 sm:grid-cols-3 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="update_organizer">
                                <input type="hidden" name="id" value="<?php echo (int)$org['id']; ?>">
                                <select name="doc_category" class="bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold">
                                    <?php foreach ($categories as $ck => $cl): ?><option value="<?php echo $ck; ?>" <?php echo $catKey === $ck ? 'selected' : ''; ?>><?php echo htmlspecialchars($cl); ?></option><?php endforeach; ?>
                                </select>
                                <select name="branch" class="bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold">
                                    <?php foreach ($grid_branches as $gk => $gm): ?><option value="<?php echo htmlspecialchars($gk); ?>" <?php echo $org['branch'] === $gk ? 'selected' : ''; ?>><?php echo htmlspecialchars($gm['short']); ?></option><?php endforeach; ?>
                                </select>
                                <select name="semester" class="bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold">
                                    <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>" <?php echo (int)$org['semester'] === $s ? 'selected' : ''; ?>>Sem <?php echo $s; ?></option><?php endfor; ?>
                                </select>
                                <input type="text" name="subject" value="<?php echo htmlspecialchars($org['subject']); ?>" placeholder="Subject" class="bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-bold">
                                <input type="text" name="title" value="<?php echo htmlspecialchars($org['title']); ?>" placeholder="Title" class="bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-bold">
                                <input type="text" name="paper_year" value="<?php echo htmlspecialchars($org['paper_year'] ?? ''); ?>" placeholder="Year" class="bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-bold">
                                <textarea name="description" rows="2" placeholder="Description..." class="sm:col-span-3 bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs"><?php echo htmlspecialchars($org['description'] ?? ''); ?></textarea>
                                <button type="submit" class="sm:col-span-3 bg-indigo-600 text-white py-2 rounded-lg text-xs font-black uppercase">Save Changes</button>
                            </form>
                        </details>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>

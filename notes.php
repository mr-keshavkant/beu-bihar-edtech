<?php
// /notes.php - Strictly Separated Handwritten Notes & Reference Books Library (Branch x Semester)
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

ensure_beu_library_schema($db);

$page_title = 'Handwritten Notes & Books';
require_once __DIR__ . '/common/header.php';

$branches = get_beu_branches();
$syllabus_catalog = get_beu_syllabus_catalog();

$doc_type = strtolower(trim($_GET['doc_type'] ?? 'notes'));
if (!in_array($doc_type, ['notes', 'book'], true)) $doc_type = 'notes';

$default_br = (!empty($user_branch_hdr) && isset($branches[$user_branch_hdr])) ? $user_branch_hdr : 'CSE';
$selected_branch = strtoupper(trim($_GET['branch'] ?? $default_br));
if (!isset($branches[$selected_branch])) $selected_branch = 'CSE';

$default_sem = ($user_sem_hdr >= 1 && $user_sem_hdr <= 8) ? $user_sem_hdr : 1;
$selected_sem = max(1, min(8, intval($_GET['sem'] ?? $default_sem)));

$subjects = $syllabus_catalog[$selected_branch][$selected_sem] ?? [];
$active_meta = $branches[$selected_branch];

// Fetch matching Branch/Semester Courses & filtered Library Notes / Books (NO PYQ mixing!)
$all_courses = [];
$filtered_docs = [];
$matched_branch_course = null;
$notes_count = 0;
$books_count = 0;

try {
    $all_courses = $db->query("SELECT * FROM courses ORDER BY id ASC")->fetchAll();
    foreach ($all_courses as $c) {
        $ct = strtolower(($c['title'] ?? '') . ' ' . ($c['category'] ?? ''));
        if (stripos($ct, strtolower($selected_branch)) !== false && preg_match("/sem[- ]*$selected_sem\b/", $ct)) {
            $matched_branch_course = $c;
            break;
        }
    }
    if (!$matched_branch_course) {
        foreach ($all_courses as $c) {
            if (stripos($c['category'] ?? '', $selected_branch) !== false || stripos($c['title'] ?? '', $selected_branch) !== false) {
                $matched_branch_course = $c;
                break;
            }
        }
    }

    $notes_count = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'notes'")->fetchColumn()
        + (int)$db->query("SELECT COUNT(*) FROM notes n JOIN chapters ch ON ch.id = n.chapter_id JOIN courses c ON c.id = ch.course_id WHERE n.doc_category = 'notes' AND n.is_free_preview = 1 AND c.title NOT LIKE '%Study Hub & PYQ Pack%'")->fetchColumn();
    $books_count = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'book'")->fetchColumn()
        + (int)$db->query("SELECT COUNT(*) FROM notes n JOIN chapters ch ON ch.id = n.chapter_id JOIN courses c ON c.id = ch.course_id WHERE n.doc_category = 'book' AND n.is_free_preview = 1 AND c.title NOT LIKE '%Study Hub & PYQ Pack%'")->fetchColumn();

    $seen_urls = [];
    // 1. Primary strictly classified Library Notes / Books from organizers_db
    if ($selected_sem <= 2) {
        $lib_stmt = $db->prepare("SELECT id, branch, semester, subject, title, paper_year, file_url, doc_category FROM organizers_db WHERE doc_category = ? AND semester = ? AND (branch = ? OR branch = 'CSE') ORDER BY (branch = ?) DESC, id DESC");
        $lib_stmt->execute([$doc_type, $selected_sem, $selected_branch, $selected_branch]);
    } else {
        $lib_stmt = $db->prepare("SELECT id, branch, semester, subject, title, paper_year, file_url, doc_category FROM organizers_db WHERE doc_category = ? AND semester = ? AND branch = ? ORDER BY id DESC");
        $lib_stmt->execute([$doc_type, $selected_sem, $selected_branch]);
    }
    foreach ($lib_stmt->fetchAll() as $lr) {
        $u = trim((string)$lr['file_url']);
        if ($u === '' || isset($seen_urls[$u])) continue;
        $seen_urls[$u] = true;
        $filtered_docs[] = [
            'is_library' => true,
            'file_url' => $u,
            'title' => $lr['title'],
            'course_title' => ($lr['branch'] !== $selected_branch && $selected_sem <= 2) ? '1st Year Common (BEU)' : ($lr['branch'] . ' • Sem ' . $lr['semester'] . ' Library')
        ];
    }

    // 2. Real Admin Video Course attached Notes / Books matching strict Branch & Sem
    $nstmt = $db->prepare("
        SELECT n.*, c.title AS course_title, c.category, ch.course_id
        FROM notes n
        JOIN chapters ch ON ch.id = n.chapter_id
        JOIN courses c ON c.id = ch.course_id
        WHERE n.is_free_preview = 1 AND n.doc_category = ? AND c.title NOT LIKE '%Study Hub & PYQ Pack%'
        ORDER BY n.id DESC
    ");
    $nstmt->execute([$doc_type]);
    foreach ($nstmt->fetchAll() as $d) {
        $u = trim((string)($d['pdf_url'] ?? $d['filename'] ?? ''));
        if ($u !== '' && isset($seen_urls[$u])) continue;
        $hay = strtolower(($d['title'] ?? '') . ' ' . ($d['course_title'] ?? '') . ' ' . ($d['category'] ?? ''));
        $branch_ok = false;
        if ($selected_branch === 'CSE' && preg_match('/\bcse\b|computer|dsa/', $hay)) $branch_ok = true;
        elseif ($selected_branch === 'CE' && preg_match('/\bce\b|\bcivil\b/', $hay)) $branch_ok = true;
        elseif ($selected_branch === 'ME' && preg_match('/\bme\b|\bmechanical\b|thermo/', $hay)) $branch_ok = true;
        elseif ($selected_branch === 'EE' && preg_match('/\bee\b|\belectrical\b/', $hay)) $branch_ok = true;
        elseif ($selected_branch === 'ECE' && preg_match('/\bece\b|\belectronics\b/', $hay)) $branch_ok = true;
        elseif ($selected_branch === 'AI/ML' && preg_match('/\bai\b|\bml\b|aiml/', $hay)) $branch_ok = true;
        elseif ($selected_sem <= 2 && preg_match('/1st\s*year|sem\s*1\s*[&\/]\s*2|\bbee\b|\bpps\b/', $hay)) $branch_ok = true;
        if (!$branch_ok) continue;
        if (preg_match('/sem[- ]*([1-8])\b/', $hay, $sm) && (int)$sm[1] !== $selected_sem) continue;
        if ($u !== '') $seen_urls[$u] = true;
        $filtered_docs[] = $d;
    }
} catch (Exception $e) {}
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-4 min-w-0">

    <!-- Header Card -->
    <div class="glass-panel-strong rounded-3xl p-4 sm:p-6 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-40 h-40 rounded-full bg-gradient-to-br <?php echo htmlspecialchars($active_meta['color']); ?> opacity-20 blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-pink-300 inline-block mb-1.5">
                    <i class="fas fa-book-reader mr-1"></i> <?php echo $doc_type === 'book' ? 'BEU Engineering Reference Books' : 'BEU Handwritten Notes & Units'; ?>
                </span>
                <h1 class="text-lg sm:text-xl font-extrabold text-white"><?php echo htmlspecialchars($active_meta['name']); ?></h1>
                <p class="text-xs text-slate-300 mt-0.5">Semester <?php echo $selected_sem; ?> &bull; Handwritten Notes &amp; Books only. Looking for PYQs? <a href="organizers.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="font-bold text-amber-300 underline">Open PYQs &amp; Organizers &rarr;</a></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <?php if ($matched_branch_course): ?>
                    <a href="course_detail.php?id=<?php echo (int)$matched_branch_course['id']; ?>" class="btn-glow px-4 py-2.5 rounded-2xl text-xs font-extrabold uppercase tracking-wider text-center">
                        Explore <?php echo htmlspecialchars($active_meta['short']); ?> Batch
                    </a>
                <?php endif; ?>
                <button type="button" onclick="beuSyncLatest(this)" title="Fetch Latest" class="w-9 h-9 rounded-xl glass-pill text-cyan-300 hover:bg-white/15 flex items-center justify-center transition">
                    <i class="fas fa-sync-alt text-xs"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Notes vs Books Tabs (Strictly Separated from PYQs!) -->
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <a href="?doc_type=notes&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
           class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition <?php echo $doc_type === 'notes' ? 'btn-glow' : 'glass-panel text-slate-300'; ?>">
            <i class="fas fa-sticky-note mr-1.5"></i> Handwritten Notes (<?php echo $notes_count; ?>)
        </a>
        <a href="?doc_type=book&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
           class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition <?php echo $doc_type === 'book' ? 'btn-glow' : 'glass-panel text-slate-300'; ?>">
            <i class="fas fa-book mr-1.5"></i> Reference Books (<?php echo $books_count; ?>)
        </a>
        <a href="organizers.php?doc_type=pyq&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
           class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold glass-panel text-amber-300">
            <i class="fas fa-file-invoice mr-1.5"></i> PYQ Papers &amp; Organizers &rarr;
        </a>
    </div>

    <!-- Branch Selector -->
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <?php foreach ($branches as $bKey => $bMeta): $isA = ($bKey === $selected_branch); ?>
            <a href="?doc_type=<?php echo urlencode($doc_type); ?>&branch=<?php echo urlencode($bKey); ?>&sem=<?php echo $selected_sem; ?>"
               class="shrink-0 px-3.5 py-2 rounded-2xl text-xs font-bold flex items-center gap-2 transition <?php echo $isA ? 'bg-gradient-to-r ' . $bMeta['color'] . ' text-white keep-white shadow-lg' : 'glass-panel text-slate-300'; ?>">
                <i class="fas <?php echo htmlspecialchars($bMeta['icon']); ?>"></i>
                <span><?php echo htmlspecialchars($bMeta['short']); ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Semesters 1 to 8 -->
    <div class="grid grid-cols-4 sm:grid-cols-8 gap-2">
        <?php for ($s = 1; $s <= 8; $s++): ?>
            <a href="?doc_type=<?php echo urlencode($doc_type); ?>&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $s; ?>"
               class="py-2 rounded-xl text-center text-xs font-extrabold transition <?php echo $s === $selected_sem ? 'btn-glow' : 'glass-panel text-slate-300'; ?>">
                Sem <?php echo $s; ?>
            </a>
        <?php endfor; ?>
    </div>

    <!-- Filtered Notes / Books for Selected Branch & Semester -->
    <div class="glass-panel rounded-3xl p-4 sm:p-5 space-y-3 border border-emerald-400/25">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-emerald-300 flex items-center gap-2">
                <i class="fas <?php echo $doc_type === 'book' ? 'fa-book' : 'fa-file-pdf'; ?>"></i>
                <?php echo htmlspecialchars($active_meta['short']); ?> Sem-<?php echo $selected_sem; ?> <?php echo $doc_type === 'book' ? 'Textbooks & Reference' : 'Handwritten Notes'; ?>
            </h2>
            <span class="text-[10px] font-bold text-slate-400"><?php echo count($filtered_docs); ?> Ready to Read</span>
        </div>

        <?php if (!empty($filtered_docs)): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <?php foreach ($filtered_docs as $fn):
                    $doc_href = !empty($fn['is_library'])
                        ? ('view_pdf.php?drive=' . urlencode($fn['file_url']) . '&title=' . urlencode($fn['title']))
                        : ('view_pdf.php?note_id=' . (int)$fn['id'] . '&course_id=' . (int)$fn['course_id']);
                ?>
                    <a href="<?php echo htmlspecialchars($doc_href); ?>"
                       class="p-3.5 rounded-2xl bg-white/5 hover:bg-emerald-500/15 border border-white/10 flex items-center justify-between gap-3 transition min-w-0">
                        <div class="min-w-0">
                            <span class="text-[9px] font-extrabold uppercase text-emerald-300 block truncate"><?php echo htmlspecialchars($fn['course_title']); ?></span>
                            <h3 class="text-xs font-bold text-white truncate mt-0.5"><?php echo htmlspecialchars($fn['title']); ?></h3>
                        </div>
                        <span class="px-2.5 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 text-[10px] font-extrabold shrink-0">Read PDF</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-6 text-center rounded-2xl bg-white/5 border border-dashed border-white/15 space-y-2">
                <p class="text-xs font-bold text-slate-300">No <?php echo $doc_type === 'book' ? 'reference books' : 'handwritten notes'; ?> uploaded yet specifically for <?php echo htmlspecialchars($active_meta['short']); ?> Sem <?php echo $selected_sem; ?>.</p>
                <p class="text-[11px] text-slate-400">Use Admin &rarr; Auto-Scraper / Drive Folder Sync to bulk import PDFs into this section.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Subject-Wise Study & Course Links -->
    <div class="space-y-3">
        <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-300 px-1">
            Semester <?php echo $selected_sem; ?> Subjects (<?php echo count($subjects); ?>)
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <?php foreach ($subjects as $subj):
                $target_course = $matched_branch_course;
                $sLower = strtolower($subj['name'] ?? '');
                foreach ($all_courses as $c) {
                    if (stripos($c['title'] ?? '', substr($sLower, 0, 10)) !== false) {
                        $target_course = $c;
                        break;
                    }
                }
            ?>
                <div class="glass-panel rounded-2xl p-4 space-y-3 flex flex-col justify-between min-w-0">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 text-[10px] font-black uppercase"><?php echo htmlspecialchars($subj['code']); ?></span>
                                <span class="text-[10px] font-bold text-slate-400"><?php echo (int)($subj['credits'] ?? 3); ?> Credits</span>
                            </div>
                            <h3 class="text-sm font-extrabold text-white mt-1 leading-snug"><?php echo htmlspecialchars($subj['name']); ?></h3>
                        </div>
                        <a href="download_syllabus.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>&subject_code=<?php echo urlencode($subj['code']); ?>" target="_blank"
                           class="glass-pill px-2.5 py-1.5 rounded-xl text-[10px] font-bold text-cyan-300 shrink-0">
                            <i class="fas fa-file-pdf mr-1"></i> Syllabus
                        </a>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="organizers.php?doc_type=pyq&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>&q=<?php echo urlencode(explode(' ', $subj['name'])[0]); ?>"
                           class="glass-pill px-3 py-2 rounded-xl text-[10px] font-extrabold text-amber-300 flex items-center gap-1.5">
                            <i class="fas fa-file-alt"></i> Subject PYQs
                        </a>
                        <?php if ($target_course): ?>
                            <a href="course_detail.php?id=<?php echo (int)$target_course['id']; ?>"
                               class="btn-glow px-3.5 py-2 rounded-xl text-[10px] font-extrabold uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fas fa-graduation-cap"></i> Open Course Batch
                            </a>
                        <?php else: ?>
                            <a href="course.php?search=<?php echo urlencode($subj['name']); ?>"
                               class="btn-glow px-3.5 py-2 rounded-xl text-[10px] font-extrabold uppercase tracking-wider">
                                Find Batch
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

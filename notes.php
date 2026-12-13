<?php
// /notes.php - All 6 BEU Branches x 8 Semesters Toppers Notes & Course PDFs
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

$page_title = 'Toppers Notes';
require_once __DIR__ . '/common/header.php';

$branches = get_beu_branches();
$syllabus_catalog = get_beu_syllabus_catalog();

$selected_branch = trim($_GET['branch'] ?? ($user_branch_hdr ?? 'CSE'));
if (!isset($branches[$selected_branch])) $selected_branch = 'CSE';
$selected_sem = max(1, min(8, intval($_GET['sem'] ?? ($user_sem_hdr ?? 1))));

$subjects = $syllabus_catalog[$selected_branch][$selected_sem] ?? [];

// Fetch matching BEU courses and free preview notes from DB
$all_courses = [];
$free_db_notes = [];
$matched_branch_course = null;
try {
    $all_courses = $db->query("SELECT * FROM courses ORDER BY id ASC")->fetchAll();
    foreach ($all_courses as $c) {
        if (stripos($c['category'] ?? '', $selected_branch) !== false || stripos($c['title'] ?? '', $selected_branch) !== false) {
            $matched_branch_course = $c;
            break;
        }
    }
    if (!$matched_branch_course && !empty($all_courses)) {
        $matched_branch_course = $all_courses[0];
    }

    $nstmt = $db->query("
        SELECT n.*, c.title AS course_title, c.category, ch.course_id
        FROM notes n
        JOIN chapters ch ON ch.id = n.chapter_id
        JOIN courses c ON c.id = ch.course_id
        WHERE n.is_free_preview = 1
        ORDER BY n.id DESC
    ");
    $free_db_notes = $nstmt->fetchAll();
} catch (Exception $e) {}

$active_meta = $branches[$selected_branch];
?>

<div class="max-w-4xl mx-auto px-4 pt-5 pb-24 space-y-5">

    <!-- Header Card -->
    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-40 h-40 rounded-full bg-gradient-to-br <?php echo htmlspecialchars($active_meta['color']); ?> opacity-20 blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-pink-300 inline-block mb-1.5">
                    <i class="fas fa-book-reader mr-1"></i> BEU Exam Notes &amp; PDFs
                </span>
                <h1 class="text-xl font-extrabold text-white"><?php echo htmlspecialchars($active_meta['name']); ?></h1>
                <p class="text-xs text-slate-300 mt-0.5">Semester <?php echo $selected_sem; ?> • Verified Handwritten Notes &amp; Quick Revision Sheets</p>
            </div>
            <?php if ($matched_branch_course): ?>
                <a href="buy.php?course_id=<?php echo (int)$matched_branch_course['id']; ?>" class="btn-glow px-4 py-2.5 rounded-2xl text-xs font-extrabold uppercase tracking-wider shrink-0 text-center">
                    Unlock Full <?php echo htmlspecialchars($active_meta['short']); ?> Bundle
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- All 6 BEU Branches -->
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <?php foreach ($branches as $bKey => $bMeta): $isA = ($bKey === $selected_branch); ?>
            <a href="?branch=<?php echo urlencode($bKey); ?>&sem=<?php echo $selected_sem; ?>"
               class="shrink-0 px-3.5 py-2 rounded-2xl text-xs font-bold flex items-center gap-2 transition <?php echo $isA ? 'bg-gradient-to-r ' . $bMeta['color'] . ' text-white shadow-lg' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
                <i class="fas <?php echo htmlspecialchars($bMeta['icon']); ?>"></i>
                <span><?php echo htmlspecialchars($bMeta['short']); ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Semesters 1 to 8 -->
    <div class="grid grid-cols-4 sm:grid-cols-8 gap-2">
        <?php for ($s = 1; $s <= 8; $s++): ?>
            <a href="?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $s; ?>"
               class="py-2 rounded-xl text-center text-xs font-extrabold transition <?php echo $s === $selected_sem ? 'btn-glow' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
                Sem <?php echo $s; ?>
            </a>
        <?php endfor; ?>
    </div>

    <!-- Free Verified Admin PDFs -->
    <?php if (!empty($free_db_notes)): ?>
    <div class="glass-panel rounded-3xl p-4 sm:p-5 space-y-3 border border-emerald-400/25">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-emerald-300 flex items-center gap-2">
                <i class="fas fa-file-pdf"></i> Free Topper PDFs Ready to Read
            </h2>
            <span class="text-[10px] font-bold text-slate-400"><?php echo count($free_db_notes); ?> Uploaded</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <?php foreach ($free_db_notes as $fn): ?>
                <a href="view_pdf.php?note_id=<?php echo (int)$fn['id']; ?>&course_id=<?php echo (int)$fn['course_id']; ?>"
                   class="p-3 rounded-2xl bg-white/5 hover:bg-emerald-500/15 border border-white/10 flex items-center justify-between gap-3 transition">
                    <div class="min-w-0">
                        <span class="text-[9px] font-extrabold uppercase text-emerald-300 block"><?php echo htmlspecialchars($fn['course_title']); ?></span>
                        <h3 class="text-xs font-bold text-white truncate"><?php echo htmlspecialchars($fn['title']); ?></h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-emerald-500/20 text-emerald-300 text-[10px] font-extrabold shrink-0">Read PDF</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Semester Subjects + Study Resources -->
    <div class="space-y-3">
        <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-300 px-1">
            Semester <?php echo $selected_sem; ?> Subjects (<?php echo count($subjects); ?>)
        </h2>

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
            <div class="glass-panel rounded-2xl p-4 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 text-[10px] font-black uppercase"><?php echo htmlspecialchars($subj['code']); ?></span>
                            <span class="text-[10px] font-bold text-slate-400"><?php echo (int)($subj['credits'] ?? 3); ?> Credits</span>
                        </div>
                        <h3 class="text-sm font-extrabold text-white mt-1"><?php echo htmlspecialchars($subj['name']); ?></h3>
                    </div>
                    <a href="download_syllabus.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>&subject_code=<?php echo urlencode($subj['code']); ?>" target="_blank"
                       class="glass-pill px-3 py-1.5 rounded-xl text-[10px] font-bold text-cyan-300 hover:bg-white/15 shrink-0">
                        <i class="fas fa-file-pdf mr-1"></i> Syllabus
                    </a>
                </div>

                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="organizers.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
                       class="glass-pill hover:bg-white/15 px-3 py-2 rounded-xl text-[10px] font-extrabold text-amber-300 flex items-center gap-1.5">
                        <i class="fas fa-file-alt"></i> View PYQ Organizer
                    </a>
                    <?php if ($target_course): ?>
                        <a href="course_detail.php?id=<?php echo (int)$target_course['id']; ?>"
                           class="glass-pill hover:bg-white/15 px-3 py-2 rounded-xl text-[10px] font-extrabold text-slate-200 flex items-center gap-1.5">
                            <i class="fas fa-eye text-cyan-300"></i> Preview Lectures
                        </a>
                        <a href="buy.php?course_id=<?php echo (int)$target_course['id']; ?>"
                           class="btn-glow px-3.5 py-2 rounded-xl text-[10px] font-extrabold uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fas fa-crown"></i> Unlock Full Notes &amp; Videos
                        </a>
                    <?php else: ?>
                        <a href="course.php?search=<?php echo urlencode($subj['name']); ?>"
                           class="btn-glow px-3.5 py-2 rounded-xl text-[10px] font-extrabold uppercase tracking-wider">
                            Browse Matching Courses
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

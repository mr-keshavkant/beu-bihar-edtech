<?php
// /admin/course_studio.php — All-In-One Course Builder:
// Course Switcher + Add/Rename/Delete Chapters + Add/Edit/Delete Videos, Notes/PDFs, Assignments & Quizzes in 1 Screen
require_once __DIR__ . '/common/header.php';
require_once __DIR__ . '/../common/beu_data.php';

ensure_beu_library_schema($db);

$all_courses = $db->query("SELECT id, title, category, price FROM courses ORDER BY id DESC")->fetchAll();
$course_id = intval($_GET['course_id'] ?? ($all_courses[0]['id'] ?? 0));
$course = null;
foreach ($all_courses as $ac) {
    if ((int)$ac['id'] === $course_id) { $course = $ac; break; }
}

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $course) {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Refresh and retry.';
    } else {
        $act = $_POST['action'] ?? '';
        try {
            if ($act === 'add_chapter') {
                $t = trim($_POST['chapter_title'] ?? '');
                if ($t !== '') {
                    $db->prepare("INSERT INTO chapters (course_id, title) VALUES (?, ?)")->execute([$course_id, $t]);
                    $success_msg = "Chapter '$t' added!";
                }
            } elseif ($act === 'rename_chapter') {
                $chid = intval($_POST['chapter_id'] ?? 0);
                $t = trim($_POST['chapter_title'] ?? '');
                if ($chid > 0 && $t !== '') {
                    $db->prepare("UPDATE chapters SET title = ? WHERE id = ? AND course_id = ?")->execute([$t, $chid, $course_id]);
                    $success_msg = 'Chapter renamed!';
                }
            } elseif ($act === 'delete_chapter') {
                $chid = intval($_POST['chapter_id'] ?? 0);
                if ($chid > 0) {
                    $db->prepare("DELETE FROM videos WHERE chapter_id = ?")->execute([$chid]);
                    $db->prepare("DELETE FROM notes WHERE chapter_id = ?")->execute([$chid]);
                    $db->prepare("DELETE FROM chapters WHERE id = ? AND course_id = ?")->execute([$chid, $course_id]);
                    $success_msg = 'Chapter deleted cleanly.';
                }
            } elseif ($act === 'add_video') {
                $chid = intval($_POST['chapter_id'] ?? 0);
                $t = trim($_POST['video_title'] ?? '');
                $url = trim($_POST['video_url'] ?? '');
                $free = !empty($_POST['is_free_preview']) ? 1 : 0;
                if ($chid > 0 && $t !== '' && $url !== '') {
                    $db->prepare("INSERT INTO videos (chapter_id, title, filename, video_url, is_free_preview) VALUES (?, ?, 'LINKED', ?, ?)")
                       ->execute([$chid, $t, $url, $free]);
                    $success_msg = "Video lecture '$t' added cleanly!";
                } else {
                    $error_msg = 'Select chapter, enter title, and paste YouTube / Google Drive / MP4 URL.';
                }
            } elseif ($act === 'delete_video') {
                $vid = intval($_POST['video_id'] ?? 0);
                $db->prepare("DELETE FROM videos WHERE id = ?")->execute([$vid]);
                $success_msg = 'Video removed.';
            } elseif ($act === 'toggle_video_free') {
                $vid = intval($_POST['video_id'] ?? 0);
                $val = intval($_POST['val'] ?? 0) ? 1 : 0;
                $db->prepare("UPDATE videos SET is_free_preview = ? WHERE id = ?")->execute([$val, $vid]);
                $success_msg = 'Video preview updated.';
            } elseif ($act === 'add_note') {
                $chid = intval($_POST['chapter_id'] ?? 0);
                $t = trim($_POST['note_title'] ?? '');
                $url = trim($_POST['pdf_url'] ?? '');
                $dcat = in_array($_POST['doc_category'] ?? '', ['notes', 'pyq', 'organizer', 'book', 'syllabus'], true) ? $_POST['doc_category'] : 'notes';
                $free = !empty($_POST['is_free_preview']) ? 1 : 0;

                if ($chid > 0 && !empty($_FILES['pdf_file']) && ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $dir = __DIR__ . '/../uploads/notes';
                    if (!is_dir($dir)) @mkdir($dir, 0775, true);
                    $fn = 'note_' . time() . '_' . uniqid() . '.pdf';
                    if (@move_uploaded_file($_FILES['pdf_file']['tmp_name'], $dir . '/' . $fn)) {
                        $use_t = $t ?: pathinfo($_FILES['pdf_file']['name'], PATHINFO_FILENAME);
                        $db->prepare("INSERT INTO notes (chapter_id, title, filename, is_free_preview, doc_category) VALUES (?, ?, ?, ?, ?)")
                           ->execute([$chid, $use_t, $fn, $free, $dcat]);
                        $success_msg = "Uploaded PDF '$use_t'!";
                    } else {
                        $error_msg = 'Disk upload not writable; paste a Google Drive PDF link below instead!';
                    }
                } elseif ($chid > 0 && $t !== '' && $url !== '') {
                    $db->prepare("INSERT INTO notes (chapter_id, title, filename, pdf_url, is_free_preview, doc_category) VALUES (?, ?, 'LINKED', ?, ?, ?)")
                       ->execute([$chid, $t, $url, $free, $dcat]);
                    $success_msg = "Linked PDF '$t'!";
                } else {
                    $error_msg = 'Choose a chapter and provide either a PDF file or a Google Drive / PDF URL + Title.';
                }
            } elseif ($act === 'delete_note') {
                $nid = intval($_POST['note_id'] ?? 0);
                $db->prepare("DELETE FROM notes WHERE id = ?")->execute([$nid]);
                $success_msg = 'PDF removed from chapter.';
            } elseif ($act === 'add_assignment') {
                $t = trim($_POST['asg_title'] ?? '');
                $desc = trim($_POST['asg_desc'] ?? '');
                $dl = trim($_POST['asg_deadline'] ?? date('Y-m-d', strtotime('+14 days')));
                if ($t !== '') {
                    $db->prepare("INSERT INTO assignments (course_id, title, description, deadline) VALUES (?, ?, ?, ?)")
                       ->execute([$course_id, $t, $desc, $dl]);
                    $success_msg = "Assignment '$t' added!";
                }
            } elseif ($act === 'delete_assignment') {
                $aid = intval($_POST['asg_id'] ?? 0);
                $db->prepare("DELETE FROM assignments WHERE id = ? AND course_id = ?")->execute([$aid, $course_id]);
                $success_msg = 'Assignment deleted.';
            } elseif ($act === 'add_quiz_q') {
                $chid = intval($_POST['chapter_id'] ?? 0);
                $qtxt = trim($_POST['question'] ?? '');
                $oa = trim($_POST['opt_a'] ?? '');
                $ob = trim($_POST['opt_b'] ?? '');
                $oc = trim($_POST['opt_c'] ?? '');
                $od = trim($_POST['opt_d'] ?? '');
                $corr = strtoupper(trim($_POST['correct_opt'] ?? 'A'));
                if ($chid > 0 && $qtxt !== '' && $oa !== '' && $ob !== '') {
                    $db->prepare("INSERT INTO quiz_questions (chapter_id, question, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, '')")
                       ->execute([$chid, $qtxt, $oa, $ob, $oc ?: 'None', $od ?: 'All', $corr]);
                    $success_msg = 'Quiz MCQ added to chapter!';
                }
            }
        } catch (Exception $e) {
            $error_msg = 'Database error: ' . $e->getMessage();
        }
    }
}

$chapters = [];
$assignments = [];
if ($course) {
    $st_ch = $db->prepare("SELECT * FROM chapters WHERE course_id = ? ORDER BY id ASC");
    $st_ch->execute([$course_id]);
    $chapters = $st_ch->fetchAll();

    $st_asg = $db->prepare("SELECT * FROM assignments WHERE course_id = ? ORDER BY id DESC");
    $st_asg->execute([$course_id]);
    $assignments = $st_asg->fetchAll();
}
?>

<div class="max-w-6xl mx-auto p-4 md:p-6 space-y-6 pb-20">
    <!-- Top Studio Header + Course Switcher -->
    <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black uppercase">Unified Course Content Studio</span>
            <h1 class="text-lg font-black text-slate-900 mt-1"><?php echo $course ? htmlspecialchars($course['title']) : 'No Course Selected'; ?></h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select onchange="if(this.value) window.location.href='course_studio.php?course_id='+this.value" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-black max-w-xs">
                <?php foreach ($all_courses as $ac): ?>
                    <option value="<?php echo (int)$ac['id']; ?>" <?php echo ((int)$ac['id'] === $course_id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ac['title']); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($course): ?>
                <a href="../watch.php?course_id=<?php echo $course_id; ?>" target="_blank" class="px-3.5 py-2 bg-emerald-600 text-white rounded-xl text-xs font-black uppercase"><i class="fas fa-play mr-1"></i> Preview Student Player</a>
            <?php endif; ?>
            <a href="course.php" class="px-3.5 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold uppercase">All Courses</a>
        </div>
    </div>

    <?php if ($success_msg): ?><div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-2xl"><i class="fas fa-check-circle mr-1"></i><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold rounded-2xl"><?php echo htmlspecialchars($error_msg); ?></div><?php endif; ?>

    <?php if ($course): ?>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Quick Add Content Panels -->
        <div class="lg:col-span-5 space-y-5">
            <!-- 1. Add Chapter -->
            <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_chapter">
                <h2 class="text-xs font-black uppercase text-slate-900"><i class="fas fa-layer-group text-indigo-600 mr-1.5"></i>1. Add New Chapter / Module</h2>
                <div class="flex gap-2">
                    <input type="text" name="chapter_title" required placeholder="e.g. Unit 2: Linked Lists & Trees" class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-black uppercase">Add</button>
                </div>
            </form>

            <!-- 2. Add Video Lecture -->
            <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3 text-xs">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_video">
                <h2 class="text-xs font-black uppercase text-slate-900"><i class="fas fa-video text-rose-600 mr-1.5"></i>2. Add Video (YouTube / Drive / MP4 URL)</h2>
                <select name="chapter_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold">
                    <?php foreach ($chapters as $ch): ?><option value="<?php echo (int)$ch['id']; ?>"><?php echo htmlspecialchars($ch['title']); ?></option><?php endforeach; ?>
                </select>
                <input type="text" name="video_title" required placeholder="Lecture Title" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold">
                <input type="url" name="video_url" required placeholder="https://youtube.com/watch?v=... OR https://drive.google.com/file/d/..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-1.5 font-bold cursor-pointer"><input type="checkbox" name="is_free_preview" value="1" class="accent-indigo-600"> Free Demo Video</label>
                    <button type="submit" class="px-4 py-2 bg-rose-600 text-white rounded-xl font-black uppercase">Add Video</button>
                </div>
            </form>

            <!-- 3. Add PDF / Handwritten Note -->
            <form method="POST" enctype="multipart/form-data" class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3 text-xs">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_note">
                <h2 class="text-xs font-black uppercase text-slate-900"><i class="fas fa-file-pdf text-emerald-600 mr-1.5"></i>3. Add Study Note / PDF</h2>
                <select name="chapter_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold">
                    <?php foreach ($chapters as $ch): ?><option value="<?php echo (int)$ch['id']; ?>"><?php echo htmlspecialchars($ch['title']); ?></option><?php endforeach; ?>
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="note_title" placeholder="PDF Title" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold">
                    <select name="doc_category" class="bg-slate-50 border border-slate-200 rounded-xl px-2 py-2 font-bold">
                        <option value="notes">Handwritten Notes</option><option value="pyq">PYQ Paper</option><option value="organizer">Organizer</option><option value="book">Book</option><option value="syllabus">Syllabus</option>
                    </select>
                </div>
                <input type="url" name="pdf_url" placeholder="Paste Google Drive / PDF URL (Recommended on cloud)" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <input type="file" name="pdf_file" accept=".pdf" class="w-full text-[11px]">
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-1.5 font-bold cursor-pointer"><input type="checkbox" name="is_free_preview" value="1" checked class="accent-indigo-600"> Free Preview</label>
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-xl font-black uppercase">Save PDF</button>
                </div>
            </form>

            <!-- 4. Add Assignment & Quiz Quick Card -->
            <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3 text-xs">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_assignment">
                <h2 class="text-xs font-black uppercase text-slate-900"><i class="fas fa-tasks text-amber-600 mr-1.5"></i>4. Add Course Assignment</h2>
                <input type="text" name="asg_title" required placeholder="Assignment Title" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold">
                <textarea name="asg_desc" rows="2" placeholder="Instructions..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"></textarea>
                <div class="flex gap-2">
                    <input type="date" name="asg_deadline" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold">
                    <button type="submit" class="flex-1 bg-amber-600 text-white rounded-xl font-black uppercase">Add Assignment</button>
                </div>
            </form>

            <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-2.5 text-xs">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_quiz_q">
                <h2 class="text-xs font-black uppercase text-slate-900"><i class="fas fa-question-circle text-sky-600 mr-1.5"></i>5. Quick Add Quiz MCQ</h2>
                <select name="chapter_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold">
                    <?php foreach ($chapters as $ch): ?><option value="<?php echo (int)$ch['id']; ?>"><?php echo htmlspecialchars($ch['title']); ?></option><?php endforeach; ?>
                </select>
                <input type="text" name="question" required placeholder="Question..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold">
                <div class="grid grid-cols-2 gap-1.5">
                    <input type="text" name="opt_a" required placeholder="Option A" class="bg-slate-50 border rounded-lg px-2.5 py-1.5">
                    <input type="text" name="opt_b" required placeholder="Option B" class="bg-slate-50 border rounded-lg px-2.5 py-1.5">
                    <input type="text" name="opt_c" placeholder="Option C" class="bg-slate-50 border rounded-lg px-2.5 py-1.5">
                    <input type="text" name="opt_d" placeholder="Option D" class="bg-slate-50 border rounded-lg px-2.5 py-1.5">
                </div>
                <div class="flex gap-2">
                    <select name="correct_opt" class="bg-slate-50 border rounded-xl px-3 py-2 font-black"><option value="A">Correct: A</option><option value="B">Correct: B</option><option value="C">Correct: C</option><option value="D">Correct: D</option></select>
                    <button type="submit" class="flex-1 bg-sky-600 text-white rounded-xl font-black uppercase">Add Question</button>
                </div>
            </form>
        </div>

        <!-- Right: Full Course Structure Explorer (Rename Chapters, Preview/Delete Items) -->
        <div class="lg:col-span-7 space-y-4">
            <?php if (empty($chapters)): ?>
                <div class="bg-white border rounded-3xl p-8 text-center text-xs text-slate-400">No chapters yet. Add Chapter 1 on the left!</div>
            <?php else: foreach ($chapters as $ch):
                $chid = (int)$ch['id'];
                $vids = $db->prepare("SELECT * FROM videos WHERE chapter_id = ? ORDER BY id ASC"); $vids->execute([$chid]); $vrows = $vids->fetchAll();
                $notes = $db->prepare("SELECT * FROM notes WHERE chapter_id = ? ORDER BY id ASC"); $notes->execute([$chid]); $nrows = $notes->fetchAll();
                $qcnt = 0;
                try { $qcnt = (int)$db->query("SELECT COUNT(*) FROM quiz_questions WHERE chapter_id = $chid")->fetchColumn(); } catch (Exception $e) {}
            ?>
                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                        <form method="POST" class="flex items-center gap-2 flex-1 min-w-0">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="rename_chapter">
                            <input type="hidden" name="chapter_id" value="<?php echo $chid; ?>">
                            <input type="text" name="chapter_title" value="<?php echo htmlspecialchars($ch['title']); ?>" class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-black text-slate-900">
                            <button type="submit" class="px-2.5 py-1.5 bg-slate-200 rounded-lg text-[10px] font-black uppercase">Rename</button>
                        </form>
                        <div class="flex items-center gap-2 text-[10px] font-black">
                            <a href="quiz.php?chapter_id=<?php echo $chid; ?>" class="px-2.5 py-1.5 bg-sky-50 text-sky-700 rounded-lg"><?php echo $qcnt; ?> MCQs</a>
                            <form method="POST" onsubmit="return confirm('Delete entire chapter & its items?')">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_chapter">
                                <input type="hidden" name="chapter_id" value="<?php echo $chid; ?>">
                                <button type="submit" class="px-2.5 py-1.5 bg-rose-50 text-rose-700 rounded-lg"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </div>

                    <!-- Videos -->
                    <?php foreach ($vrows as $v): ?>
                        <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-rose-50/50 border border-rose-100 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <i class="fas fa-play-circle text-rose-600"></i>
                                <span class="font-bold text-slate-800 truncate"><?php echo htmlspecialchars($v['title']); ?></span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <form method="POST"><?php echo csrf_field(); ?><input type="hidden" name="action" value="toggle_video_free"><input type="hidden" name="video_id" value="<?php echo (int)$v['id']; ?>"><input type="hidden" name="val" value="<?php echo $v['is_free_preview'] ? 0 : 1; ?>"><button class="px-2 py-1 rounded text-[10px] font-black <?php echo $v['is_free_preview'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'; ?>"><?php echo $v['is_free_preview'] ? 'Free' : 'Paid'; ?></button></form>
                                <a href="../watch.php?course_id=<?php echo $course_id; ?>&video_id=<?php echo (int)$v['id']; ?>" target="_blank" class="px-2 py-1 bg-white border rounded text-[10px] font-bold">Play</a>
                                <form method="POST"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete_video"><input type="hidden" name="video_id" value="<?php echo (int)$v['id']; ?>"><button class="px-2 py-1 text-rose-600"><i class="fas fa-trash"></i></button></form>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Notes / PDFs -->
                    <?php foreach ($nrows as $n): ?>
                        <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-emerald-50/50 border border-emerald-100 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <i class="fas fa-file-pdf text-emerald-600"></i>
                                <span class="font-bold text-slate-800 truncate"><?php echo htmlspecialchars($n['title']); ?></span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="../view_pdf.php?note_id=<?php echo (int)$n['id']; ?>" target="_blank" class="px-2 py-1 bg-white border rounded text-[10px] font-bold">Open PDF</a>
                                <form method="POST"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete_note"><input type="hidden" name="note_id" value="<?php echo (int)$n['id']; ?>"><button class="px-2 py-1 text-rose-600"><i class="fas fa-trash"></i></button></form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; endif; ?>

            <?php if (!empty($assignments)): ?>
                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-2.5">
                    <h3 class="text-xs font-black uppercase text-slate-900">Course Assignments (<?php echo count($assignments); ?>)</h3>
                    <?php foreach ($assignments as $a): ?>
                        <div class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50/60 border border-amber-100 text-xs">
                            <div><p class="font-black text-slate-900"><?php echo htmlspecialchars($a['title']); ?></p><p class="text-[10px] text-slate-500">Due: <?php echo htmlspecialchars($a['deadline']); ?></p></div>
                            <form method="POST"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete_assignment"><input type="hidden" name="asg_id" value="<?php echo (int)$a['id']; ?>"><button class="text-rose-600 px-2"><i class="fas fa-trash"></i></button></form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

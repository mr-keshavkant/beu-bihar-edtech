<?php
// /admin/quiz.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

// Handle POST operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } elseif (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_question') {
            $chapter_id = intval($_POST['chapter_id'] ?? 0);
            $question = trim($_POST['question'] ?? '');
            $option_a = trim($_POST['option_a'] ?? '');
            $option_b = trim($_POST['option_b'] ?? '');
            $option_c = trim($_POST['option_c'] ?? '');
            $option_d = trim($_POST['option_d'] ?? '');
            $correct_option = trim($_POST['correct_option'] ?? '');
            $explanation = trim($_POST['explanation'] ?? '');
            
            if ($chapter_id <= 0 || empty($question) || empty($option_a) || empty($option_b) || empty($option_c) || empty($option_d) || empty($correct_option)) {
                $error_msg = 'All question fields are required.';
            } else {
                try {
                    $stmt = $db->prepare("INSERT INTO quiz_questions (chapter_id, question, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$chapter_id, $question, $option_a, $option_b, $option_c, $option_d, $correct_option, $explanation]);
                    $success_msg = 'Question added successfully!';
                } catch (Exception $e) {
                    $error_msg = 'Database error: ' . $e->getMessage();
                }
            }
        } elseif ($_POST['action'] === 'bulk_import') {
            $chapter_id = intval($_POST['chapter_id'] ?? 0);
            $raw = trim($_POST['bulk_data'] ?? '');
            if ($chapter_id <= 0 || empty($raw)) {
                $error_msg = 'Please select a chapter and paste MCQ lines.';
            } else {
                $lines = preg_split('/\r\n|\r|\n/', $raw);
                $added = 0;
                $stmt = $db->prepare("INSERT INTO quiz_questions (chapter_id, question, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '') continue;
                    $parts = array_map('trim', explode('|', $line));
                    if (count($parts) >= 6) {
                        $corr = strtoupper(substr($parts[5], 0, 1));
                        if (!in_array($corr, ['A', 'B', 'C', 'D'], true)) $corr = 'A';
                        $stmt->execute([$chapter_id, $parts[0], $parts[1], $parts[2], $parts[3], $parts[4], $corr, $parts[6] ?? '']);
                        $added++;
                    }
                }
                $success_msg = $added > 0 ? "Bulk imported $added MCQ question(s)!" : 'No valid lines found. Format: Question | Opt A | Opt B | Opt C | Opt D | A/B/C/D | Explanation';
            }
        } elseif ($_POST['action'] === 'delete_question') {
            $question_id = intval($_POST['question_id'] ?? 0);
            try {
                $stmt = $db->prepare("DELETE FROM quiz_questions WHERE id = ?");
                $stmt->execute([$question_id]);
                $success_msg = 'Question deleted successfully!';
            } catch (Exception $e) {
                $error_msg = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all courses
$courses = $db->query("SELECT * FROM courses ORDER BY title ASC")->fetchAll();

// Get selected course & chapters
$selected_course_id = intval($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
$chapters = [];
if ($selected_course_id > 0) {
    $stmt = $db->prepare("SELECT * FROM chapters WHERE course_id = ? ORDER BY id ASC");
    $stmt->execute([$selected_course_id]);
    $chapters = $stmt->fetchAll();
}

$selected_chapter_id = intval($_GET['chapter_id'] ?? ($chapters[0]['id'] ?? 0));

// Fetch questions for selected chapter
$questions = [];
if ($selected_chapter_id > 0) {
    $stmt = $db->prepare("SELECT * FROM quiz_questions WHERE chapter_id = ? ORDER BY id ASC");
    $stmt->execute([$selected_chapter_id]);
    $questions = $stmt->fetchAll();
}
?>

<div class="max-w-5xl mx-auto p-4 md:p-6">
    <div class="flex items-center space-x-2 mb-6">
        <div class="w-10 h-10 bg-[#0284C7] text-white flex items-center justify-center text-lg font-bold rounded-xl shadow-md">
            <i class="fas fa-question-circle"></i>
        </div>
        <div>
            <h1 class="text-xl font-black uppercase tracking-wider text-slate-800">Manage Quiz/Tests</h1>
            <p class="text-xs text-slate-500">Create multiple choice questions and mock tests per chapter</p>
        </div>
    </div>

    <!-- Alerts -->
    <?php if (!empty($success_msg)): ?>
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 text-xs font-bold uppercase tracking-wider text-center rounded-xl">
            <i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($success_msg); ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 text-xs font-bold uppercase tracking-wider text-center rounded-xl">
            <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($error_msg); ?>
        </div>
    <?php endif; ?>

    <!-- Selector Form -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">1. Select Course</label>
                <select name="course_id" onchange="window.location.href='quiz.php?course_id='+this.value" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7] transition-all">
                    <?php if (empty($courses)): ?>
                        <option value="0">No Courses Available</option>
                    <?php else: ?>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $selected_course_id == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">2. Select Chapter</label>
                <select name="chapter_id" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7] transition-all">
                    <?php if (empty($chapters)): ?>
                        <option value="0">No Chapters Available</option>
                    <?php else: ?>
                        <?php foreach ($chapters as $ch): ?>
                            <option value="<?php echo $ch['id']; ?>" <?php echo $selected_chapter_id == $ch['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ch['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <button type="submit" class="bg-[#0284C7] hover:bg-[#026c9c] text-white text-xs font-black uppercase tracking-widest px-6 py-3.5 rounded-xl shadow-md transition-all">
                Load Quiz Questions
            </button>
        </form>
    </div>

    <?php if ($selected_chapter_id > 0): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Add Question Form -->
            <div class="lg:col-span-5">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
                    <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Add MCQ Question</h2>
                    
                    <form method="POST" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="add_question">
                        <input type="hidden" name="chapter_id" value="<?php echo $selected_chapter_id; ?>">
                        
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Question Description</label>
                            <textarea name="question" required rows="3" placeholder="Enter question..." class="w-full bg-slate-50 border border-slate-200 p-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Option A</label>
                                <input type="text" name="option_a" required class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Option B</label>
                                <input type="text" name="option_b" required class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Option C</label>
                                <input type="text" name="option_c" required class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Option D</label>
                                <input type="text" name="option_d" required class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Correct Option</label>
                            <select name="correct_option" required class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                                <option value="A">Option A</option>
                                <option value="B">Option B</option>
                                <option value="C">Option C</option>
                                <option value="D">Option D</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Explanation (Optional)</label>
                            <textarea name="explanation" rows="2" placeholder="Explain why correct_option is correct..." class="w-full bg-slate-50 border border-slate-200 p-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]"></textarea>
                        </div>

                        <button type="submit" class="w-full bg-[#0284C7] hover:bg-[#026c9c] text-white py-3 text-xs font-black uppercase tracking-widest rounded-xl shadow-md transition-all">
                            Add Question <i class="fas fa-plus ml-1"></i>
                        </button>
                    </form>

                    <!-- Bulk MCQ Importer -->
                    <div class="mt-6 pt-5 border-t border-slate-100">
                        <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 mb-2"><i class="fas fa-bolt mr-1"></i> Bulk Import MCQs</h3>
                        <p class="text-[10px] text-slate-400 mb-2">One question per line:<br><code>Question | Option A | Option B | Option C | Option D | Correct(A/B/C/D) | Explanation</code></p>
                        <form method="POST" class="space-y-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="bulk_import">
                            <input type="hidden" name="chapter_id" value="<?php echo $selected_chapter_id; ?>">
                            <textarea name="bulk_data" rows="4" required placeholder="What is Ohm's Law? | V=IR | V=I/R | P=VI | None | A | Voltage equals current times resistance." class="w-full bg-slate-50 border border-slate-200 p-3 text-[11px] font-mono rounded-xl focus:outline-none focus:border-indigo-600"></textarea>
                            <button type="submit" class="w-full bg-slate-900 hover:bg-indigo-600 text-white py-2.5 text-xs font-black uppercase tracking-widest rounded-xl transition">
                                Import All Lines
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Questions List -->
            <div class="lg:col-span-7">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 min-h-[400px]">
                    <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Questions List (<?php echo count($questions); ?>)</h2>
                    
                    <?php if (empty($questions)): ?>
                        <div class="flex flex-col items-center justify-center h-64 text-center text-slate-400">
                            <i class="fas fa-question text-3xl mb-2"></i>
                            <p class="text-xs">No questions configured for this chapter yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($questions as $idx => $q): ?>
                                <div class="p-4 border border-slate-100 bg-slate-50 rounded-2xl">
                                    <div class="flex justify-between items-start mb-2">
                                        <span class="bg-[#0284C7] text-white text-[9px] font-black uppercase px-2 py-0.5 rounded-full tracking-wider">Q<?php echo $idx + 1; ?></span>
                                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this question?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="delete_question">
                                            <input type="hidden" name="question_id" value="<?php echo $q['id']; ?>">
                                            <button type="submit" class="text-red-500 hover:text-red-700 text-xs transition-colors p-1">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                    
                                    <p class="font-bold text-xs text-slate-800 mb-3"><?php echo htmlspecialchars($q['question']); ?></p>
                                    
                                    <div class="grid grid-cols-2 gap-2 text-[11px] mb-3">
                                        <div class="p-2 border rounded-xl <?php echo $q['correct_option'] === 'A' ? 'bg-green-50 border-green-200 font-bold text-green-700' : 'bg-white border-slate-100'; ?>">
                                            <span class="font-black mr-1">A.</span> <?php echo htmlspecialchars($q['option_a']); ?>
                                        </div>
                                        <div class="p-2 border rounded-xl <?php echo $q['correct_option'] === 'B' ? 'bg-green-50 border-green-200 font-bold text-green-700' : 'bg-white border-slate-100'; ?>">
                                            <span class="font-black mr-1">B.</span> <?php echo htmlspecialchars($q['option_b']); ?>
                                        </div>
                                        <div class="p-2 border rounded-xl <?php echo $q['correct_option'] === 'C' ? 'bg-green-50 border-green-200 font-bold text-green-700' : 'bg-white border-slate-100'; ?>">
                                            <span class="font-black mr-1">C.</span> <?php echo htmlspecialchars($q['option_c']); ?>
                                        </div>
                                        <div class="p-2 border rounded-xl <?php echo $q['correct_option'] === 'D' ? 'bg-green-50 border-green-200 font-bold text-green-700' : 'bg-white border-slate-100'; ?>">
                                            <span class="font-black mr-1">D.</span> <?php echo htmlspecialchars($q['option_d']); ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($q['explanation'])): ?>
                                        <div class="p-2.5 bg-sky-50 border border-sky-100 rounded-xl text-[10px] text-slate-600">
                                            <span class="font-black uppercase text-sky-700 mr-1">Explanation:</span> <?php echo htmlspecialchars($q['explanation']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/common/bottom.php';
?>

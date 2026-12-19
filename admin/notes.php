<?php
// /admin/notes.php
require_once __DIR__ . '/common/header.php';
require_once __DIR__ . '/../common/beu_data.php';

ensure_beu_library_schema($db);

$success_msg = '';
$error_msg = '';

// Handle POST operations
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } elseif (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_note') {
            $chapter_id = intval($_POST['chapter_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $doc_category = strtolower(trim($_POST['doc_category'] ?? 'notes'));
            if (!in_array($doc_category, ['notes', 'book', 'pyq', 'organizer', 'syllabus'], true)) $doc_category = 'notes';
            $description = trim($_POST['description'] ?? '');
            $upload_type = $_POST['upload_type'] ?? 'file';
            $is_free_preview = isset($_POST['is_free_preview']) ? 1 : 0;

            if ($chapter_id <= 0) {
                $error_msg = 'Please select a valid chapter.';
            } elseif ($upload_type === 'link') {
                $pdf_url = trim($_POST['pdf_url'] ?? '');
                if (empty($title) || empty($pdf_url)) {
                    $error_msg = 'Please enter both Note Title and PDF URL.';
                } else {
                    try {
                        $stmt = $db->prepare("INSERT INTO notes (chapter_id, title, filename, pdf_url, is_free_preview, doc_category, description) VALUES (?, ?, 'LINKED', ?, ?, ?, ?)");
                        $stmt->execute([$chapter_id, $title, $pdf_url, $is_free_preview, $doc_category, $description]);
                        $success_msg = 'PDF cloud link saved successfully!';
                    } catch (Exception $e) {
                        $error_msg = 'Database error: ' . $e->getMessage();
                    }
                }
            } else {
                // Support both single and multi-PDF bulk upload
                $files = $_FILES['pdf_files'] ?? null;
                if (!$files || empty($files['name'][0])) {
                    $error_msg = 'Please select one or more PDF files.';
                } else {
                    $notes_dir = __DIR__ . '/../uploads/notes';
                    if (!is_dir($notes_dir)) mkdir($notes_dir, 0777, true);
                    $uploaded_count = 0;
                    $count_files = count($files['name']);
                    for ($i = 0; $i < $count_files; $i++) {
                        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                        $orig_name = $files['name'][$i];
                        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                        if ($ext !== 'pdf') continue;
                        $note_title = ($count_files === 1 && !empty($title))
                            ? $title
                            : str_replace(['_', '-', '.pdf'], [' ', ' ', ''], pathinfo($orig_name, PATHINFO_FILENAME));
                        $new_filename = 'note_' . time() . '_' . uniqid() . '.pdf';
                        if (move_uploaded_file($files['tmp_name'][$i], $notes_dir . '/' . $new_filename)) {
                            $db->prepare("INSERT INTO notes (chapter_id, title, filename, is_free_preview, doc_category, description) VALUES (?, ?, ?, ?, ?, ?)")
                                ->execute([$chapter_id, $note_title, $new_filename, $is_free_preview, $doc_category, $description]);
                            $uploaded_count++;
                        }
                    }
                    if ($uploaded_count > 0) {
                        $success_msg = "Uploaded $uploaded_count PDF note(s) successfully!";
                    } else {
                        $error_msg = 'No valid PDF files were uploaded.';
                    }
                }
            }
        } elseif ($_POST['action'] === 'toggle_preview') {
            $note_id = intval($_POST['note_id'] ?? 0);
            $val = intval($_POST['val'] ?? 0) ? 1 : 0;
            $db->prepare("UPDATE notes SET is_free_preview = ? WHERE id = ?")->execute([$val, $note_id]);
            $success_msg = 'Preview visibility updated!';
        } elseif ($_POST['action'] === 'delete_note') {
            $note_id = intval($_POST['note_id'] ?? 0);
            try {
                // Get filename to delete the actual file
                $stmt = $db->prepare("SELECT filename FROM notes WHERE id = ?");
                $stmt->execute([$note_id]);
                $note = $stmt->fetch();
                
                if ($note) {
                    if ($note['filename'] !== 'LINKED') {
                        $file_path = __DIR__ . '/../uploads/notes/' . $note['filename'];
                        if (file_exists($file_path)) {
                            @unlink($file_path);
                        }
                    }
                    $stmt_del = $db->prepare("DELETE FROM notes WHERE id = ?");
                    $stmt_del->execute([$note_id]);
                    $success_msg = 'Note deleted successfully!';
                } else {
                    $error_msg = 'Note not found.';
                }
            } catch (Exception $e) {
                $error_msg = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all courses for the selector
$courses = $db->query("SELECT * FROM courses ORDER BY title ASC")->fetchAll();

// Get selected course & chapters
$selected_course_id = intval($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
$chapters = [];
if ($selected_course_id > 0) {
    $stmt = $db->prepare("SELECT * FROM chapters WHERE course_id = ? ORDER BY id ASC");
    $stmt->execute([$selected_course_id]);
    $chapters = $stmt->fetchAll();
}

// Fetch all notes for selected course's chapters
$all_notes = [];
if (!empty($chapters)) {
    $chapter_ids = array_column($chapters, 'id');
    $placeholders = implode(',', array_fill(0, count($chapter_ids), '?'));
    $stmt = $db->prepare("SELECT n.*, c.title AS chapter_title FROM notes n JOIN chapters c ON n.chapter_id = c.id WHERE n.chapter_id IN ($placeholders) ORDER BY n.id DESC");
    $stmt->execute($chapter_ids);
    $all_notes = $stmt->fetchAll();
}
?>

<div class="max-w-4xl mx-auto p-4 md:p-6">
    <div class="flex items-center space-x-2 mb-6">
        <div class="w-10 h-10 bg-[#0284C7] text-white flex items-center justify-center text-lg font-bold rounded-xl shadow-md">
            <i class="fas fa-file-pdf"></i>
        </div>
        <div>
            <h1 class="text-xl font-black uppercase tracking-wider text-slate-800">Manage PDF Notes</h1>
            <p class="text-xs text-slate-500">Upload and link study resources for chapters</p>
        </div>
    </div>

    <!-- Feedback messages -->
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

    <!-- Course Selector Form -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 mb-6">
        <form method="GET" class="flex flex-col md:flex-row md:items-end gap-4">
            <div class="flex-grow">
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Select Course</label>
                <select name="course_id" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7] transition-all">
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
            <button type="submit" class="bg-[#0284C7] hover:bg-[#026c9c] text-white text-xs font-black uppercase tracking-widest px-6 py-3.5 rounded-xl shadow-md transition-all">
                Load Chapters
            </button>
        </form>
    </div>

    <?php if ($selected_course_id > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Upload New Note Form -->
            <div class="md:col-span-1">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 sticky top-20">
                    <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Upload/Link PDF Note</h2>
                    
                    <?php if (empty($chapters)): ?>
                        <p class="text-xs text-slate-400 text-center py-4">No chapters in this course yet. Please create chapters in Course Manager first.</p>
                    <?php else: ?>
                        <form method="POST" enctype="multipart/form-data" class="space-y-4">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="add_note">
                            
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Select Chapter</label>
                                <select name="chapter_id" required class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                                    <?php foreach ($chapters as $ch): ?>
                                        <option value="<?php echo $ch['id']; ?>"><?php echo htmlspecialchars($ch['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Note Title (optional for bulk PDFs)</label>
                                <input type="text" name="title" placeholder="e.g. Unit 1 Notes (auto-named if multiple)" class="w-full bg-slate-50 border border-slate-200 px-3 py-2.5 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                            </div>

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Category</label>
                                <select name="doc_category" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl">
                                    <option value="notes">Handwritten Notes</option>
                                    <option value="book">Reference Book</option>
                                    <option value="pyq">PYQ Paper</option>
                                    <option value="organizer">Solved Organizer</option>
                                    <option value="syllabus">Syllabus PDF</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Topic Description</label>
                                <textarea name="description" rows="2" placeholder="Unit summary, covered concepts..." class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs rounded-xl"></textarea>
                            </div>

                            <!-- Upload Type Selector -->
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Resource Source Type</label>
                                <div class="flex items-center space-x-4 text-xs font-bold text-slate-700">
                                    <label class="flex items-center space-x-1.5 cursor-pointer">
                                        <input type="radio" name="upload_type" id="pdf_type_file" value="file" checked onchange="togglePdfFields('file')" class="text-[#0284C7] focus:ring-[#0284C7]">
                                        <span>Local PDF File</span>
                                    </label>
                                    <label class="flex items-center space-x-1.5 cursor-pointer">
                                        <input type="radio" name="upload_type" id="pdf_type_link" value="link" onchange="togglePdfFields('link')" class="text-[#0284C7] focus:ring-[#0284C7]">
                                        <span>Cloud/Drive Link</span>
                                    </label>
                                </div>
                            </div>

                            <div id="pdf_file_block">
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Select PDF File(s) — Multi-select supported!</label>
                                <input type="file" name="pdf_files[]" id="pdf_file_input" multiple accept="application/pdf" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl">
                            </div>

                            <div id="pdf_link_block" class="hidden">
                                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">PDF Cloud URL (Google Drive / etc.)</label>
                                <input type="url" name="pdf_url" id="pdf_url_input" placeholder="https://drive.google.com/file/d/xxxxxx/view" class="w-full bg-slate-50 border border-slate-200 px-3 py-2.5 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                                <span class="block text-[8px] text-slate-400 mt-1 font-semibold leading-relaxed">💡 External drive URLs are automatically streamed, masked, and secured in our canvas-based PDF player.</span>
                            </div>

                            <label class="flex items-center space-x-2 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-xl p-2.5 cursor-pointer">
                                <input type="checkbox" name="is_free_preview" value="1" class="w-4 h-4 accent-emerald-600">
                                <span>Free Demo Preview (visible to Guests)</span>
                            </label>

                            <button type="submit" class="w-full bg-[#0284C7] hover:bg-[#026c9c] text-white py-3.5 text-xs font-black uppercase tracking-widest rounded-xl shadow-md transition-all cursor-pointer">
                                Save Resource <i class="fas fa-plus ml-1"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Existing Notes List -->
            <div class="md:col-span-2">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 min-h-[300px]">
                    <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Uploaded Notes</h2>
                    
                    <?php if (empty($all_notes)): ?>
                        <div class="flex flex-col items-center justify-center h-48 text-center text-slate-400">
                            <i class="fas fa-folder-open text-3xl mb-2"></i>
                            <p class="text-xs">No PDF notes uploaded for this course yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($all_notes as $n): ?>
                                <div class="p-4 border border-slate-100 bg-slate-50 rounded-xl flex items-center justify-between">
                                    <div class="flex items-start space-x-3 max-w-[80%]">
                                        <div class="w-8 h-8 bg-red-50 text-red-600 flex items-center justify-center rounded-lg mt-0.5 text-sm">
                                            <i class="fas <?php echo $n['filename'] === 'LINKED' ? 'fa-link' : 'fa-file-pdf'; ?>"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-xs text-slate-800 leading-snug"><?php echo htmlspecialchars($n['title']); ?></h4>
                                            <?php if (!empty($n['description'])): ?>
                                                <p class="text-[11px] text-slate-600 mt-0.5 line-clamp-2"><?php echo htmlspecialchars($n['description']); ?></p>
                                            <?php endif; ?>
                                            <p class="text-[9px] uppercase tracking-wider text-slate-400 mt-1 font-bold">
                                                <?php echo strtoupper(htmlspecialchars($n['doc_category'] ?? 'notes')); ?> &bull; Chapter: <?php echo htmlspecialchars($n['chapter_title']); ?> 
                                                <?php if ($n['filename'] === 'LINKED'): ?>
                                                    <span class="text-emerald-600 ml-1.5">• Cloud Link</span>
                                                <?php else: ?>
                                                    <span class="text-gray-400 ml-1.5">• Local Upload</span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <form method="POST" class="inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle_preview">
                                            <input type="hidden" name="note_id" value="<?php echo $n['id']; ?>">
                                            <input type="hidden" name="val" value="<?php echo !empty($n['is_free_preview']) ? 0 : 1; ?>">
                                            <button type="submit" class="px-2.5 h-8 rounded-lg text-[9px] font-black uppercase <?php echo !empty($n['is_free_preview']) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'; ?>" title="Toggle Free Preview">
                                                <?php echo !empty($n['is_free_preview']) ? 'Free' : 'Paid'; ?>
                                            </button>
                                        </form>
                                        <a href="../view_pdf.php?note_id=<?php echo $n['id']; ?>" target="_blank" class="w-8 h-8 bg-slate-200 text-slate-600 flex items-center justify-center rounded-lg hover:bg-slate-300 transition-colors" title="Preview Note">
                                            <i class="fas fa-eye text-xs"></i>
                                        </a>
                                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this PDF Note?');" class="inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="delete_note">
                                            <input type="hidden" name="note_id" value="<?php echo $n['id']; ?>">
                                            <button type="submit" class="w-8 h-8 bg-red-100 text-red-600 flex items-center justify-center rounded-lg hover:bg-red-200 transition-colors cursor-pointer" title="Delete Note">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function togglePdfFields(type) {
    const fileBlock = document.getElementById('pdf_file_block');
    const linkBlock = document.getElementById('pdf_link_block');
    const fileInput = document.getElementById('pdf_file_input');
    const linkInput = document.getElementById('pdf_url_input');

    if (type === 'file') {
        fileBlock.classList.remove('hidden');
        linkBlock.classList.add('hidden');
        fileInput.setAttribute('required', 'true');
        linkInput.removeAttribute('required');
    } else {
        fileBlock.classList.add('hidden');
        linkBlock.classList.remove('hidden');
        fileInput.removeAttribute('required');
        linkInput.setAttribute('required', 'true');
    }
}
document.addEventListener('DOMContentLoaded', () => {
    togglePdfFields('file');
});
</script>

<?php
require_once __DIR__ . '/common/bottom.php';
?>

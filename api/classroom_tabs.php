<?php
// /api/classroom_tabs.php
require_once __DIR__ . '/../common/config.php';

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0 && !is_admin_logged_in()) {
    http_response_code(401);
    echo "<p class='text-xs text-red-500 font-bold text-center p-8'>Please sign in to access classroom materials.</p>";
    exit;
}
$course_id = intval($_GET['course_id'] ?? 0);
$chapter_id = intval($_GET['chapter_id'] ?? 0);
$tab = trim($_GET['tab'] ?? 'notes');

if ($course_id <= 0) {
    echo "<p class='text-xs text-slate-400 text-center p-8'>Invalid course.</p>";
    exit;
}

$has_access = is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));

// Verify chapter belongs to course
if ($chapter_id > 0) {
    $chk_ch = $db->prepare("SELECT COUNT(*) FROM chapters WHERE id = ? AND course_id = ?");
    $chk_ch->execute([$chapter_id, $course_id]);
    if ((int)$chk_ch->fetchColumn() === 0) {
        echo "<p class='text-xs text-red-500 font-bold text-center p-8'>Invalid chapter selected.</p>";
        exit;
    }
}

switch ($tab) {
    case 'notes':
        if ($chapter_id <= 0) {
            echo "<div class='p-8 text-center text-slate-400 text-xs italic'><i class='fas fa-info-circle mr-1'></i> Please select a chapter video to view chapter study notes.</div>";
            break;
        }
        
        try {
            $stmt = $db->prepare("SELECT * FROM notes WHERE chapter_id = ? ORDER BY id DESC");
            $stmt->execute([$chapter_id]);
            $notes = $stmt->fetchAll();

            if (empty($notes)) {
                echo "
                <div class='p-8 text-center text-slate-400 rounded-2xl bg-slate-50 border border-dashed border-slate-200'>
                    <i class='far fa-file-pdf text-3xl mb-2 text-slate-300'></i>
                    <p class='text-xs font-bold uppercase tracking-wider'>No PDF study notes available</p>
                    <p class='text-[10px] text-slate-400 mt-1 font-semibold'>Notes for this chapter will be uploaded soon.</p>
                </div>";
            } else {
                echo "<div class='space-y-3'>";
                echo "<h3 class='text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2'>Chapter PDF Notes</h3>";
                foreach ($notes as $n) {
                    $can_read = $has_access || !empty($n['is_free_preview']);
                    $action_btn = $can_read
                        ? "<a href='view_pdf.php?note_id=" . htmlspecialchars($n['id']) . "' class='inline-flex items-center space-x-1.5 bg-[#0284C7] text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest shadow-sm hover:bg-[#026c9c] transition-colors'><i class='fas fa-eye'></i> <span>Read PDF</span></a>"
                        : "<a href='buy.php?course_id=" . $course_id . "' class='inline-flex items-center space-x-1.5 bg-slate-200 text-slate-700 px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest'><i class='fas fa-lock'></i> <span>Unlock</span></a>";
                    $badge = !empty($n['is_free_preview']) && !$has_access ? "<span class='ml-2 px-1.5 py-0.5 bg-emerald-50 text-emerald-700 rounded text-[8px] font-black uppercase'>Free</span>" : "";
                    echo "
                    <div class='p-4 border border-slate-100 bg-white shadow-sm rounded-xl flex items-center justify-between gap-2 hover:border-indigo-200 transition-all'>
                        <div class='flex items-center space-x-3 min-w-0'>
                            <div class='w-10 h-10 bg-red-50 text-red-600 flex items-center justify-center rounded-lg text-lg flex-shrink-0'>
                                <i class='fas fa-file-pdf'></i>
                            </div>
                            <div class='min-w-0'>
                                <h4 class='font-bold text-xs text-slate-800 leading-snug truncate'>" . htmlspecialchars($n['title']) . "$badge</h4>
                                <p class='text-[9px] uppercase tracking-wider text-slate-400 font-bold mt-1'>Study PDF Document</p>
                            </div>
                        </div>
                        $action_btn
                    </div>";
                }
                echo "</div>";
            }
        } catch (Exception $e) {
            echo "<p class='text-xs text-red-500'>Error loading notes: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        break;

    case 'quiz':
        if ($chapter_id <= 0) {
            echo "<div class='p-8 text-center text-slate-400 text-xs italic'><i class='fas fa-info-circle mr-1'></i> Please select a chapter video to load the practice test.</div>";
            break;
        }

        $chap_has_preview = (int)$db->query("SELECT COUNT(*) FROM videos WHERE chapter_id = $chapter_id AND is_free_preview = 1")->fetchColumn() > 0;
        if (!$has_access && !$chap_has_preview) {
            echo "<div class='p-8 text-center bg-white rounded-2xl border border-slate-100 space-y-3'><i class='fas fa-lock text-2xl text-slate-300'></i><p class='text-xs font-bold text-slate-700'>Enroll in this course to unlock chapter mock quizzes.</p><a href='buy.php?course_id=$course_id' class='inline-block px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-black uppercase'>Enroll Now</a></div>";
            break;
        }
        try {
            $attempts = [];
            if ($user_id > 0) {
                $stmt_att = $db->prepare("SELECT * FROM quiz_attempts WHERE user_id = ? AND chapter_id = ? ORDER BY attempted_at DESC");
                $stmt_att->execute([$user_id, $chapter_id]);
                $attempts = $stmt_att->fetchAll();
            }

            $stmt_ques = $db->prepare("SELECT * FROM quiz_questions WHERE chapter_id = ? ORDER BY id ASC");
            $stmt_ques->execute([$chapter_id]);
            $questions = $stmt_ques->fetchAll();

            if (empty($questions)) {
                echo "
                <div class='p-8 text-center text-slate-400 rounded-2xl bg-slate-50 border border-dashed border-slate-200'>
                    <i class='far fa-question-circle text-3xl mb-2 text-slate-300'></i>
                    <p class='text-xs font-bold uppercase tracking-wider'>No mock test available</p>
                    <p class='text-[10px] text-slate-400 mt-1 font-semibold'>Questions for this chapter have not been added yet.</p>
                </div>";
                break;
            }

            if (!empty($attempts)) {
                echo "
                <div class='mb-4 p-4 bg-sky-50 border border-sky-100 rounded-2xl flex items-center justify-between'>
                    <div>
                        <h4 class='font-bold text-xs text-slate-800 uppercase tracking-wide'><i class='fas fa-history mr-1 text-[#0284C7]'></i> Previous Attempts</h4>
                        <p class='text-[10px] text-slate-500 mt-0.5'>Retake anytime to improve your score and earn XP.</p>
                    </div>
                    <div class='text-right'>
                        <span class='block text-[8px] text-slate-400 font-bold uppercase tracking-widest'>Last Score</span>
                        <span class='block text-sm font-black text-[#0284C7]'>" . $attempts[0]['score'] . " / " . $attempts[0]['total_questions'] . "</span>
                    </div>
                </div>";
            }

            echo "
            <div id='quiz_active_box' class='bg-white border border-slate-100 shadow-sm p-5 rounded-2xl'>
                <div id='quiz_intro'>
                    <div class='flex flex-col items-center text-center p-3'>
                        <div class='w-12 h-12 bg-sky-50 text-[#0284C7] flex items-center justify-center rounded-full text-xl mb-3'>
                            <i class='fas fa-hourglass-half'></i>
                        </div>
                        <h3 class='font-black text-sm text-slate-800 uppercase tracking-wide mb-1'>Practice Mock Quiz</h3>
                        <p class='text-xs text-slate-500 max-w-sm mb-4 leading-relaxed'>Timed 10-minute MCQ practice test with instant score breakdown & explanations.</p>
                        <div class='grid grid-cols-2 gap-4 w-full max-w-xs mb-6 text-center'>
                            <div class='bg-slate-50 p-2.5 rounded-xl border border-slate-100'>
                                <span class='block text-[8px] font-black uppercase text-slate-400 tracking-wider'>Total MCQs</span>
                                <span class='block text-xs font-bold text-slate-700 mt-0.5'>" . count($questions) . " Questions</span>
                            </div>
                            <div class='bg-slate-50 p-2.5 rounded-xl border border-slate-100'>
                                <span class='block text-[8px] font-black uppercase text-slate-400 tracking-wider'>Timer Limit</span>
                                <span class='block text-xs font-bold text-slate-700 mt-0.5'>10 Minutes</span>
                            </div>
                        </div>
                        <button onclick='startChapterQuiz()' class='bg-[#0284C7] hover:bg-[#026c9c] text-white font-black text-xs uppercase tracking-widest px-8 py-3.5 rounded-xl shadow-md transition-all w-full max-w-xs'>
                            Start Quiz <i class='fas fa-arrow-right ml-1'></i>
                        </button>
                    </div>
                </div>

                <!-- Hidden Quiz Playing area -->
                <div id='quiz_player' class='hidden space-y-6'>
                    <!-- Timer and Progress Bar -->
                    <div class='flex justify-between items-center bg-slate-50 p-3 rounded-xl border border-slate-100 mb-4'>
                        <div class='flex items-center space-x-1.5 text-xs text-slate-700 font-bold'>
                            <i class='far fa-clock text-red-500 animate-pulse'></i>
                            <span>Time Remaining: <span id='quiz_timer_display' class='font-mono font-black text-red-600 text-sm'>10:00</span></span>
                        </div>
                        <span class='text-[10px] text-slate-400 font-bold uppercase tracking-wider' id='quiz_progress_text'>Q 1 of " . count($questions) . "</span>
                    </div>

                    <!-- Question Slides Container -->
                    <form id='quiz_submit_form' onsubmit='submitChapterQuiz(event)'>
                        <input type='hidden' name='chapter_id' value='$chapter_id'>";
                        
                        foreach ($questions as $qIndex => $q) {
                            $hidden_class = ($qIndex === 0) ? "" : "hidden";
                            echo "
                            <div class='quiz-question-slide $hidden_class' id='slide_{$qIndex}' data-index='{$qIndex}'>
                                <p class='font-bold text-xs text-slate-800 leading-relaxed mb-4'>" . ($qIndex + 1) . ". " . htmlspecialchars($q['question']) . "</p>
                                <div class='space-y-3.5'>";
                                
                                    // Option A
                                    echo "
                                    <label class='flex items-center space-x-3 p-3.5 border border-slate-200 bg-slate-50/50 rounded-xl cursor-pointer hover:bg-slate-50 hover:border-sky-300 transition-all select-none'>
                                        <input type='radio' name='answers[" . $q['id'] . "]' value='A' class='w-4 h-4 text-[#0284C7] border-slate-300 focus:ring-[#0284C7]'>
                                        <span class='text-xs text-slate-700 font-bold'><span class='font-black text-slate-400 mr-1'>A.</span> " . htmlspecialchars($q['option_a']) . "</span>
                                    </label>";
                                    
                                    // Option B
                                    echo "
                                    <label class='flex items-center space-x-3 p-3.5 border border-slate-150 bg-slate-50/50 rounded-xl cursor-pointer hover:bg-slate-50 hover:border-sky-300 transition-all select-none'>
                                        <input type='radio' name='answers[" . $q['id'] . "]' value='B' class='w-4 h-4 text-[#0284C7] border-slate-300 focus:ring-[#0284C7]'>
                                        <span class='text-xs text-slate-700 font-bold'><span class='font-black text-slate-400 mr-1'>B.</span> " . htmlspecialchars($q['option_b']) . "</span>
                                    </label>";
                                    
                                    // Option C
                                    echo "
                                    <label class='flex items-center space-x-3 p-3.5 border border-slate-150 bg-slate-50/50 rounded-xl cursor-pointer hover:bg-slate-50 hover:border-sky-300 transition-all select-none'>
                                        <input type='radio' name='answers[" . $q['id'] . "]' value='C' class='w-4 h-4 text-[#0284C7] border-slate-300 focus:ring-[#0284C7]'>
                                        <span class='text-xs text-slate-700 font-bold'><span class='font-black text-slate-400 mr-1'>C.</span> " . htmlspecialchars($q['option_c']) . "</span>
                                    </label>";
                                    
                                    // Option D
                                    echo "
                                    <label class='flex items-center space-x-3 p-3.5 border border-slate-150 bg-slate-50/50 rounded-xl cursor-pointer hover:bg-slate-50 hover:border-sky-300 transition-all select-none'>
                                        <input type='radio' name='answers[" . $q['id'] . "]' value='D' class='w-4 h-4 text-[#0284C7] border-slate-300 focus:ring-[#0284C7]'>
                                        <span class='text-xs text-slate-700 font-bold'><span class='font-black text-slate-400 mr-1'>D.</span> " . htmlspecialchars($q['option_d']) . "</span>
                                    </label>";

                                echo "
                                </div>
                                
                                <!-- Navigation Buttons Row -->
                                <div class='flex justify-between items-center mt-6 pt-4 border-t border-slate-100'>";
                                    if ($qIndex > 0) {
                                        echo "
                                        <button type='button' onclick='navigateSlide(" . ($qIndex - 1) . ")' class='bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-[10px] uppercase tracking-widest px-4 py-2.5 rounded-lg transition-colors'>
                                            <i class='fas fa-arrow-left mr-1'></i> Previous
                                        </button>";
                                    } else {
                                        echo "<div></div>";
                                    }

                                    if ($qIndex < count($questions) - 1) {
                                        echo "
                                        <button type='button' onclick='navigateSlide(" . ($qIndex + 1) . ")' class='bg-[#0284C7] hover:bg-[#026c9c] text-white font-bold text-[10px] uppercase tracking-widest px-4 py-2.5 rounded-lg transition-colors ml-auto'>
                                            Next <i class='fas fa-arrow-right ml-1'></i>
                                        </button>";
                                    } else {
                                        echo "
                                        <button type='submit' class='bg-green-600 hover:bg-green-700 text-white font-black text-[10px] uppercase tracking-widest px-5 py-3 rounded-lg shadow-md transition-all ml-auto'>
                                            Submit Answers <i class='fas fa-check-double ml-1'></i>
                                        </button>";
                                    }
                                echo "
                                </div>
                            </div>";
                        }
                        echo "
                    </form>
                </div>

                <!-- Hidden Quiz Score/Answers Explanations results area -->
                <div id='quiz_results' class='hidden space-y-6'>
                    <div class='text-center p-4 bg-green-50 border border-green-150 rounded-2xl'>
                        <div class='w-12 h-12 bg-green-100 text-green-600 flex items-center justify-center rounded-full text-xl mx-auto mb-2 shadow-sm'>
                            <i class='fas fa-check-circle'></i>
                        </div>
                        <h4 class='font-black text-sm text-green-800 uppercase tracking-wide'>Quiz Completed!</h4>
                        <p class='text-[10px] text-green-600 font-semibold mt-0.5'>Your score has been saved to your profile.</p>
                        <div class='text-3xl font-black text-green-700 mt-3' id='results_score_display'>0 / 0</div>
                    </div>
                    
                    <div class='border-t border-slate-100 pt-4'>
                        <h3 class='text-xs font-black uppercase tracking-widest text-slate-400 mb-4'>Detailed Answer Key & Explanations</h3>
                        <div id='results_details_list' class='space-y-4'></div>
                    </div>
                    
                    <button onclick='reloadQuizTab()' class='bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs uppercase tracking-widest py-3 px-6 rounded-xl w-full transition-all'>
                        Retake Test <i class='fas fa-redo ml-1'></i>
                    </button>
                </div>
            </div>";
        } catch (Exception $e) {
            echo "<p class='text-xs text-red-500'>Error loading quiz: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        break;

    case 'assignments':
        if (!$has_access) {
            echo "<div class='p-8 text-center bg-white rounded-2xl border border-slate-100 space-y-3'><i class='fas fa-lock text-2xl text-slate-300'></i><p class='text-xs font-bold text-slate-700'>Enroll in this course to view & submit assignments.</p><a href='buy.php?course_id=$course_id' class='inline-block px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-black uppercase'>Enroll Now</a></div>";
            break;
        }
        try {
            // Fetch assignments for this course
            $stmt_asg = $db->prepare("SELECT * FROM assignments WHERE course_id = ? ORDER BY deadline ASC");
            $stmt_asg->execute([$course_id]);
            $assignments = $stmt_asg->fetchAll();

            if (empty($assignments)) {
                echo "
                <div class='p-8 text-center text-slate-400 rounded-2xl bg-slate-50 border border-dashed border-slate-200'>
                    <i class='far fa-tasks text-3xl mb-2 text-slate-300'></i>
                    <p class='text-xs font-bold uppercase tracking-wider'>No assignments configured</p>
                    <p class='text-[10px] text-slate-400 mt-1 font-semibold'>No assignments have been added to this course yet.</p>
                </div>";
                break;
            }

            echo "<div class='space-y-6'>";
            echo "<h3 class='text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 pb-2 mb-4'>Course Homework & Assignments</h3>";
            
            foreach ($assignments as $asg) {
                // Check if user has already submitted this assignment
                $stmt_sub = $db->prepare("SELECT * FROM assignment_submissions WHERE assignment_id = ? AND user_id = ?");
                $stmt_sub->execute([$asg['id'], $user_id]);
                $submission = $stmt_sub->fetch();
                
                $deadline_passed = (time() > strtotime($asg['deadline']));
                
                echo "
                <div class='p-4 border border-slate-150 bg-white rounded-2xl shadow-sm space-y-4'>
                    <div class='flex justify-between items-start flex-wrap gap-2'>
                        <div>
                            <h4 class='font-black text-xs text-slate-800 leading-snug'>" . htmlspecialchars($asg['title']) . "</h4>
                            <p class='text-[10px] text-slate-500 mt-1 font-semibold'>" . htmlspecialchars($asg['description']) . "</p>
                        </div>
                        <div class='text-right flex-shrink-0'>
                            <span class='block text-[8px] text-slate-400 font-bold uppercase tracking-widest'>Deadline</span>
                            <span class='block text-[10px] font-bold mt-0.5 " . ($deadline_passed ? "text-red-500" : "text-amber-600") . "'>" . date('Y-m-d H:i', strtotime($asg['deadline'])) . "</span>
                        </div>
                    </div>";

                    if ($asg['file_path']) {
                        echo "
                        <div class='flex items-center space-x-2'>
                            <a href='uploads/assignments/" . htmlspecialchars($asg['file_path']) . "' download class='inline-flex items-center text-[9px] font-black text-[#0284C7] uppercase hover:underline'>
                                <i class='fas fa-file-download mr-1'></i> Download Assignment Question/Reference File
                            </a>
                        </div>";
                    }

                    // Submission status / Grade Card
                    if ($submission) {
                        echo "
                        <div class='p-3 bg-slate-50 rounded-xl border border-slate-100 flex items-center justify-between text-[11px] flex-wrap gap-2'>
                            <div>
                                <span class='text-[9px] font-black uppercase text-green-600'><i class='fas fa-check-circle mr-0.5'></i> Already Submitted</span>
                                <p class='text-[9px] text-slate-400 mt-0.5 font-bold'>Submitted on: " . date('Y-m-d H:i', strtotime($submission['submitted_at'])) . "</p>
                            </div>";
                            
                            if ($submission['grade'] !== null) {
                                echo "
                                <div class='text-right'>
                                    <span class='block text-[8px] text-slate-400 uppercase tracking-widest font-bold'>Grade / Score</span>
                                    <span class='inline-block bg-green-50 border border-green-100 text-green-700 font-black px-2.5 py-1 text-xs rounded-lg mt-0.5'>" . htmlspecialchars($submission['grade']) . "</span>
                                </div>";
                            } else {
                                echo "
                                <span class='bg-amber-50 border border-amber-100 text-amber-700 px-2.5 py-1 text-[9px] font-black uppercase rounded-lg animate-pulse'>Pending Evaluation</span>";
                            }
                        echo "
                        </div>";

                        if ($submission['feedback']) {
                            echo "
                            <p class='p-2.5 bg-sky-50 border border-sky-100 rounded-xl text-[10px] text-slate-600'>
                                <span class='font-black text-sky-700 uppercase mr-1'>Teacher Feedback:</span> " . htmlspecialchars($submission['feedback']) . "
                            </p>";
                        }
                    } else {
                        if ($deadline_passed) {
                            echo "
                            <div class='p-3 bg-red-50 border border-red-100 rounded-xl text-[10px] text-red-600 font-bold uppercase text-center'>
                                <i class='fas fa-times-circle mr-0.5'></i> Submission deadline has passed. Upload locked.
                            </div>";
                        } else {
                            echo "
                            <!-- File Submission upload form using dynamic ajax -->
                            <form onsubmit='submitStudentAssignment(event, " . $asg['id'] . ")' class='border-t border-slate-100 pt-3 flex flex-col md:flex-row md:items-center gap-3'>
                                <div class='flex-grow'>
                                    <label class='block text-[8px] font-black uppercase tracking-widest text-slate-400 mb-1.5'>Upload Submission (PDF/ZIP/RAR)</label>
                                    <input type='file' name='submission_file' required class='w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl file:mr-4 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-[10px] file:font-bold file:bg-[#0284C7] file:text-white file:uppercase hover:file:bg-[#026c9c]'>
                                </div>
                                <button type='submit' class='bg-slate-800 hover:bg-slate-900 text-white text-[10px] font-black uppercase tracking-widest px-6 py-3 rounded-xl shadow-md transition-all flex-shrink-0 self-end md:self-center'>
                                    Submit Work
                                </button>
                            </form>";
                        }
                    }
                echo "
                </div>";
            }
            echo "</div>";
        } catch (Exception $e) {
            echo "<p class='text-xs text-red-500'>Error loading assignments: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        break;

    case 'forum':
        if (!$has_access) {
            echo "<div class='p-8 text-center bg-white rounded-2xl border border-slate-100 space-y-3'><i class='fas fa-comments text-2xl text-slate-300'></i><p class='text-xs font-bold text-slate-700'>Enroll in this course to ask doubts & join discussions.</p><a href='buy.php?course_id=$course_id' class='inline-block px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-black uppercase'>Enroll Now</a></div>";
            break;
        }
        try {
            // Fetch discussions for this course
            $stmt = $db->prepare("SELECT d.*, u.name as user_name FROM discussions d LEFT JOIN users u ON d.user_id = u.id WHERE d.course_id = ? AND d.parent_id IS NULL AND d.status = 'approved' ORDER BY d.created_at DESC");
            $stmt->execute([$course_id]);
            $posts = $stmt->fetchAll();

            // Fetch replies
            $stmt_rep = $db->prepare("SELECT d.*, u.name as user_name FROM discussions d LEFT JOIN users u ON d.user_id = u.id WHERE d.course_id = ? AND d.parent_id IS NOT NULL AND d.status = 'approved' ORDER BY d.created_at ASC");
            $stmt_rep->execute([$course_id]);
            $raw_reps = $stmt_rep->fetchAll();
            $replies = [];
            foreach ($raw_reps as $r) {
                $replies[$r['parent_id']][] = $r;
            }

            echo "<div class='space-y-6'>";
            echo "
            <!-- Ask question form -->
            <div class='p-4 border border-slate-150 bg-white rounded-2xl shadow-sm'>
                <h4 class='text-[10px] font-black uppercase tracking-widest text-slate-400 mb-3 border-b border-slate-100 pb-1.5'>Ask a New Question on Discussion Board</h4>
                <form onsubmit='submitDiscussionPost(event)' class='flex flex-col gap-3'>
                    <input type='hidden' name='course_id' value='$course_id'>
                    <textarea name='message' required rows='2' placeholder='Type your question or discuss course contents here...' class='w-full bg-slate-50 border border-slate-200 p-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]'></textarea>
                    <button type='submit' class='bg-[#0284C7] hover:bg-[#026c9c] text-white text-[10px] font-black uppercase tracking-widest py-3 px-6 rounded-xl shadow-md self-end transition-all'>
                        Publish Question <i class='fas fa-paper-plane ml-1'></i>
                    </button>
                </form>
            </div>";

            echo "
            <div class='space-y-4'>
                <h3 class='text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 pb-2 mb-4'>Student & Instructor Forum Board</h3>";
                
                if (empty($posts)) {
                    echo "
                    <p class='text-xs text-slate-400 text-center py-8 italic'>No doubts asked yet. Start the first discussion!</p>";
                } else {
                    foreach ($posts as $p) {
                        echo "
                        <div class='p-4 border border-slate-100 bg-white shadow-sm rounded-xl space-y-3.5'>
                            <div class='flex justify-between items-center flex-wrap gap-2'>
                                <h4 class='font-bold text-xs text-slate-800'><i class='far fa-user-circle text-[#0284C7] mr-1'></i> " . htmlspecialchars($p['user_name'] ?? 'Student') . "</h4>
                                <span class='text-[9px] text-slate-400 font-bold'>" . date('Y-m-d H:i', strtotime($p['created_at'])) . "</span>
                            </div>
                            
                            <p class='text-xs text-slate-700 leading-relaxed bg-slate-50 p-3 rounded-xl border border-slate-100 font-semibold'>" . nl2br(htmlspecialchars($p['message'])) . "</p>";

                            // Render replies if any
                            if (isset($replies[$p['id']])) {
                                echo "<div class='ml-6 space-y-3 border-l-2 border-slate-200/60 pl-4'>";
                                foreach ($replies[$p['id']] as $r) {
                                    $author = $r['is_admin'] ? "Administrator" : htmlspecialchars($r['user_name'] ?? 'Student');
                                    $bg_color = $r['is_admin'] ? "bg-sky-50/50 border border-sky-100" : "bg-slate-50 border border-slate-100";
                                    $badge = $r['is_admin'] ? "<span class='bg-[#0284C7] text-white text-[7px] font-black uppercase px-1 py-0.5 rounded mr-1 tracking-widest'>Staff</span>" : "";
                                    
                                    echo "
                                    <div class='p-3 rounded-xl $bg_color text-xs'>
                                        <div class='flex justify-between items-center mb-1'>
                                            <span class='font-bold text-slate-700'>$badge $author</span>
                                            <span class='text-[8px] text-slate-400 font-bold'>" . date('Y-m-d H:i', strtotime($r['created_at'])) . "</span>
                                        </div>
                                        <p class='text-slate-600 font-semibold'>" . nl2br(htmlspecialchars($r['message'])) . "</p>
                                    </div>";
                                }
                                echo "</div>";
                            }

                            // Reply form for student
                            echo "
                            <form onsubmit='submitDiscussionReply(event, " . $p['id'] . ")' class='ml-6 pt-2 border-t border-slate-100 flex items-center gap-2.5'>
                                <input type='hidden' name='course_id' value='$course_id'>
                                <input type='hidden' name='parent_id' value='" . $p['id'] . "'>
                                <input type='text' name='message' required placeholder='Write a helpful reply...' class='flex-grow bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-semibold rounded-xl focus:outline-none focus:border-[#0284C7]'>
                                <button type='submit' class='bg-slate-800 hover:bg-slate-900 text-white text-[9px] font-black uppercase tracking-widest px-4 py-2.5 rounded-xl transition-all flex-shrink-0'>
                                    Reply
                                </button>
                            </form>
                        </div>";
                    }
                }
            echo "</div>";
            echo "</div>";
        } catch (Exception $e) {
            echo "<p class='text-xs text-red-500'>Error loading forum: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        break;

    case 'certificate':
        if (!$has_access) {
            echo "<div class='p-8 text-center bg-white rounded-2xl border border-slate-100 space-y-3'><i class='fas fa-award text-2xl text-amber-400'></i><p class='text-xs font-bold text-slate-700'>Enroll & complete 100% of lectures to earn your verified certificate.</p><a href='buy.php?course_id=$course_id' class='inline-block px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-black uppercase'>Enroll Now</a></div>";
            break;
        }
        try {
            // Get course title and count total videos
            $stmt_course = $db->prepare("SELECT title FROM courses WHERE id = ?");
            $stmt_course->execute([$course_id]);
            $course_title = $stmt_course->fetchColumn();

            $stmt_tot = $db->prepare("SELECT COUNT(*) FROM videos v JOIN chapters ch ON v.chapter_id = ch.id WHERE ch.course_id = ?");
            $stmt_tot->execute([$course_id]);
            $total_videos = intval($stmt_tot->fetchColumn());

            $completed_videos = 0;
            if ($total_videos > 0) {
                $stmt_done = $db->prepare("SELECT COUNT(DISTINCT vp.video_id) FROM video_progress vp JOIN videos v ON vp.video_id = v.id JOIN chapters ch ON v.chapter_id = ch.id WHERE ch.course_id = ? AND vp.user_id = ? AND vp.completed = 1");
                $stmt_done->execute([$course_id, $user_id]);
                $completed_videos = intval($stmt_done->fetchColumn());
            }

            $percentage = $total_videos > 0 ? round(($completed_videos / $total_videos) * 100) : 0;

            // Check if certificate exists
            $stmt_cert = $db->prepare("SELECT certificate_code, issued_at FROM certificates WHERE user_id = ? AND course_id = ?");
            $stmt_cert->execute([$user_id, $course_id]);
            $cert = $stmt_cert->fetch();

            echo "
            <div class='bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex flex-col items-center text-center'>
                <div class='w-16 h-16 bg-amber-50 text-amber-500 flex items-center justify-center rounded-full text-3xl mb-4 shadow-sm animate-pulse-slow'>
                    <i class='fas fa-trophy'></i>
                </div>
                <h3 class='font-black text-sm text-slate-800 uppercase tracking-wide mb-1'>Course Completion & Certification</h3>
                <p class='text-xs text-slate-500 max-w-sm mb-6 leading-relaxed'>Complete 100% of course lectures to automatically unlock your verified certificate.</p>
                
                <div class='w-full max-w-md p-4 bg-slate-50 rounded-2xl border border-slate-100 mb-6'>
                    <div class='flex justify-between items-center mb-1.5'>
                        <span class='text-[10px] font-black uppercase text-slate-400 tracking-wider'>Your Progress</span>
                        <span class='text-xs font-black text-[#0284C7]'>$percentage% Completed</span>
                    </div>
                    <div class='w-full bg-slate-200 h-2.5 rounded-full overflow-hidden'>
                        <div class='bg-[#0284C7] h-full transition-all duration-500' style='width: $percentage%'></div>
                    </div>
                    <div class='text-[9px] uppercase tracking-wider text-slate-400 font-bold text-left mt-2.5'>
                        Watched: $completed_videos out of $total_videos videos
                    </div>
                </div>";

                if ($cert) {
                    echo "
                    <div class='w-full max-w-md p-4 bg-green-50 border border-green-150 rounded-2xl text-center space-y-4 mb-4'>
                        <div>
                            <span class='text-[10px] font-black uppercase text-green-700 tracking-widest'><i class='fas fa-medal mr-0.5 animate-bounce-slow'></i> Certificate Issued!</span>
                            <p class='text-[11px] text-green-600 font-semibold mt-1'>Congratulations! Your verified certificate is ready.</p>
                            <p class='text-[9px] text-slate-400 font-bold uppercase mt-1'>Issued on: " . date('Y-m-d', strtotime($cert['issued_at'])) . "</p>
                        </div>
                        <a href='certificate.php?code=" . htmlspecialchars($cert['certificate_code']) . "' target='_blank' class='inline-flex items-center space-x-2 bg-green-600 hover:bg-green-700 text-white font-black text-xs uppercase tracking-widest px-6 py-3.5 rounded-xl shadow-md transition-all w-full justify-center'>
                            <i class='fas fa-award'></i> <span>Download/Print Certificate</span>
                        </a>
                    </div>";
                } else {
                    echo "
                    <div class='p-3 bg-amber-50 border border-amber-100 rounded-xl text-[10px] text-amber-700 font-bold uppercase w-full max-w-md'>
                        <i class='fas fa-lock mr-0.5'></i> Locked. Watch all course videos to unlock certification.
                    </div>";
                }
            echo "</div>";
        } catch (Exception $e) {
            echo "<p class='text-xs text-red-500'>Error loading certificate: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        break;
}
?>

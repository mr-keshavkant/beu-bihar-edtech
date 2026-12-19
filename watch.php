<?php
// /watch.php
require_once __DIR__ . '/common/config.php';

require_student_login();
$user_id = intval($_SESSION['user_id'] ?? 0);
$course_id = intval($_GET['course_id'] ?? 0);
$requested_video_id = intval($_GET['video_id'] ?? 0);

if ($course_id <= 0) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $db->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    if (!$course) {
        header('Location: index.php');
        exit;
    }
} catch (Exception $e) {
    header('Location: index.php');
    exit;
}

$has_access = is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));

// Fetch chapters & videos
$classroom_data = [];
$first_video_id = 0;
$first_video_title = '';
$first_chapter_id = 0;
$first_video_src = ['mode' => 'html5', 'provider' => 'stream', 'embed_url' => ''];
$has_any_preview = false;
$has_free_notes = false;
$total_notes_count = 0;

try {
    $nc_stmt = $db->prepare("SELECT COUNT(*) FROM notes n JOIN chapters ch ON ch.id = n.chapter_id WHERE ch.course_id = ?");
    $nc_stmt->execute([$course_id]);
    $total_notes_count = (int)$nc_stmt->fetchColumn();

    $fn_stmt = $db->prepare("SELECT COUNT(*) FROM notes n JOIN chapters ch ON ch.id = n.chapter_id WHERE ch.course_id = ? AND n.is_free_preview = 1");
    $fn_stmt->execute([$course_id]);
    $has_free_notes = ((int)$fn_stmt->fetchColumn() > 0);

    $chap_stmt = $db->prepare("SELECT * FROM chapters WHERE course_id = ? ORDER BY id ASC");
    $chap_stmt->execute([$course_id]);
    $chapters = $chap_stmt->fetchAll();

    foreach ($chapters as $chap) {
        $vid_stmt = $db->prepare("SELECT * FROM videos WHERE chapter_id = ? ORDER BY id ASC");
        $vid_stmt->execute([$chap['id']]);
        $vids = $vid_stmt->fetchAll();

        foreach ($vids as $v) {
            if (!empty($v['is_free_preview'])) $has_any_preview = true;
            $can_watch_this = $has_access || !empty($v['is_free_preview']);
            if ($requested_video_id > 0 && (int)$v['id'] === $requested_video_id && $can_watch_this) {
                $first_video_id = (int)$v['id'];
                $first_video_title = $v['title'];
                $first_chapter_id = (int)$chap['id'];
                $first_video_src = resolve_smart_video_source($v);
            }
            if ($first_video_id === 0 && $can_watch_this) {
                $first_video_id = (int)$v['id'];
                $first_video_title = $v['title'];
                $first_chapter_id = (int)$chap['id'];
                $first_video_src = resolve_smart_video_source($v);
            }
        }

        $classroom_data[] = [
            'chapter' => $chap,
            'videos' => $vids
        ];
    }
} catch (Exception $e) {
    $classroom_data = [];
}

if (!$has_access && !$has_any_preview && !$has_free_notes) {
    header('Location: course_detail.php?id=' . $course_id);
    exit;
}

require_once __DIR__ . '/common/header.php';
$vault_uid = intval($user_id ?? 0);
$vault_watermark = htmlspecialchars(($user_name ?? 'Student') . ' • #' . $vault_uid, ENT_QUOTES, 'UTF-8');
?>
<script src="assets/beu_vault.js?v=1"></script>

<div id="classroom_container" class="w-full max-w-6xl mx-auto px-3 sm:px-5 pt-4 pb-24 min-w-0">
    <!-- Top Back & Course Progress Breadcrumb -->
    <div class="flex items-center justify-between gap-2 mb-3">
        <a href="course_detail.php?id=<?php echo $course_id; ?>" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold inline-flex items-center gap-1.5 shrink-0">
            <i class="fas fa-arrow-left text-[10px]"></i> Course Details
        </a>
        <span class="glass-pill px-3 py-1.5 rounded-xl text-[10px] font-extrabold uppercase tracking-wider text-cyan-300 truncate">
            <?php echo htmlspecialchars($course['category'] ?? 'BEU Batch'); ?>
        </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start min-w-0">
    <!-- Left / Main Theater & Classroom Workspace -->
    <div id="video_player_column" class="lg:col-span-8 space-y-4 min-w-0">
        <div class="glass-panel-strong rounded-3xl overflow-hidden shadow-xl">
        <?php if (!$has_access): ?>
            <div class="bg-amber-500 text-slate-950 px-3.5 py-2 text-[10px] font-black uppercase tracking-wider flex items-center justify-between gap-2">
                <span><i class="fas fa-eye mr-1"></i> Free Preview Mode</span>
                <a href="buy.php?course_id=<?php echo $course_id; ?>" class="bg-slate-900 text-white keep-white px-3 py-1 rounded-full shrink-0">Unlock Course</a>
            </div>
        <?php endif; ?>

        <?php if ($first_video_id === 0): ?>
            <div id="player_box" class="relative w-full py-10 px-5 bg-gradient-to-br from-sky-600 via-indigo-700 to-violet-700 text-white keep-white text-center space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-white/15 mx-auto flex items-center justify-center text-xl">
                    <i class="fas fa-book-open"></i>
                </div>
                <h2 class="text-base sm:text-lg font-extrabold"><?php echo htmlspecialchars($course['title']); ?></h2>
                <p class="text-xs text-sky-100 max-w-md mx-auto">Study Library Mode: <?php echo $total_notes_count; ?> PDFs (Handwritten Notes, PYQs, Organizers &amp; Books) organized cleanly below.</p>
            </div>
            <div id="html5_player_wrap" class="hidden"><video id="custom_player"></video><button id="center_play_btn"></button><div id="player_settings_overlay"></div><div id="player_controls"><input id="timeline_slider"><button id="play_pause_btn"></button><span id="time_display"></span><button id="open_settings_btn"></button><span id="speed_badge"></span><button id="volume_btn"></button><button id="fullscreen_btn"></button><button id="close_settings_btn"></button></div></div>
            <div id="smart_iframe_container" class="hidden"><iframe id="smart_iframe_player"></iframe></div>
        <?php else: ?>
        <div id="player_box" class="relative w-full aspect-[16/9] group bg-black overflow-hidden select-none" oncontextmenu="return false">
            <!-- Subtle Anti-Piracy Floating Student Watermark -->
            <div class="pointer-events-none absolute top-3 left-3 z-30 px-2.5 py-0.5 rounded-full bg-black/50 border border-white/10 text-[9px] font-mono text-white/50 select-none">
                <?php echo $vault_watermark; ?>
            </div>
            <!-- Smart Embed Player (YouTube Protected — Pop-out / Share / External Link Shields Active) -->
            <div id="smart_iframe_container" class="w-full h-full relative <?php echo $first_video_src['mode'] === 'iframe' ? '' : 'hidden'; ?>">
                <iframe id="smart_iframe_player" class="w-full h-full border-0"
                    src="<?php echo $first_video_src['mode'] === 'iframe' ? htmlspecialchars($first_video_src['embed_url']) : ''; ?>"
                    allow="autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                <!-- Transparent Anti-Redirect Shields blocking YouTube Title, Watch Later, Share & Watch-on-YouTube logo -->
                <div class="absolute top-0 left-0 right-0 h-14 z-20 bg-transparent" oncontextmenu="return false" title="Protected In-App Stream"></div>
                <div class="absolute bottom-0 right-0 w-32 h-11 z-20 bg-transparent" oncontextmenu="return false" title="Protected In-App Stream"></div>
            </div>

            <!-- Custom HTML5 MP4 Player -->
            <div id="html5_player_wrap" class="relative w-full h-full <?php echo $first_video_src['mode'] === 'iframe' ? 'hidden' : ''; ?>">
            <video id="custom_player" class="w-full h-full object-contain" playsinline controlslist="nodownload" webkit-playsinline preload="metadata">
                <?php if ($first_video_id > 0 && $first_video_src['mode'] === 'html5'): ?>
                    <source src="video_stream.php?video_id=<?php echo $first_video_id; ?>" type="video/mp4">
                <?php endif; ?>
            </video>

            <button id="center_play_btn" type="button" aria-label="Play video" class="absolute inset-0 m-auto w-14 h-14 bg-black/60 rounded-full flex items-center justify-center text-white text-2xl focus:outline-none transition-all duration-300">
                <i class="fas fa-play"></i>
            </button>

            <!-- Speed & Quality Settings Overlay -->
            <div id="player_settings_overlay" class="absolute inset-0 bg-black/85 flex flex-col justify-center items-center text-white p-4 hidden z-40">
                <div class="bg-slate-900 border border-slate-700 p-4 rounded-2xl w-72 space-y-4 shadow-2xl">
                    <div class="flex justify-between items-center border-b border-slate-800 pb-2">
                        <h4 class="text-[10px] font-black uppercase tracking-widest text-slate-400"><i class="fas fa-sliders-h mr-1 text-sky-400"></i> Playback Settings</h4>
                        <button id="close_settings_btn" type="button" class="text-slate-400 hover:text-white text-sm">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div>
                        <label class="block text-[9px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Playback Speed</label>
                        <div class="grid grid-cols-4 gap-1.5 text-[10px] font-mono">
                            <button type="button" class="speed-btn py-1.5 rounded bg-slate-800 border border-slate-700" data-speed="0.75">0.75x</button>
                            <button type="button" class="speed-btn py-1.5 rounded bg-[#0284C7] border border-[#0284C7] font-bold" data-speed="1.0">1.0x</button>
                            <button type="button" class="speed-btn py-1.5 rounded bg-slate-800 border border-slate-700" data-speed="1.25">1.25x</button>
                            <button type="button" class="speed-btn py-1.5 rounded bg-slate-800 border border-slate-700" data-speed="1.5">1.5x</button>
                            <button type="button" class="speed-btn py-1.5 rounded bg-slate-800 border border-slate-700" data-speed="1.75">1.75x</button>
                            <button type="button" class="speed-btn py-1.5 rounded bg-slate-800 border border-slate-700" data-speed="2.0">2.0x</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[9px] font-black uppercase tracking-widest text-slate-400 mb-1.5">Video Quality</label>
                        <div class="flex space-x-2 text-[10px] font-bold uppercase">
                            <button type="button" class="quality-btn flex-grow py-1.5 px-2 rounded bg-[#0284C7] border border-[#0284C7]" data-quality="auto">Auto</button>
                            <button type="button" id="quality_hd_btn" class="quality-btn flex-grow py-1.5 px-2 rounded bg-slate-800 border border-slate-700 hidden" data-quality="hd">720p</button>
                            <button type="button" id="quality_sd_btn" class="quality-btn flex-grow py-1.5 px-2 rounded bg-slate-800 border border-slate-700 hidden" data-quality="sd">360p</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Controls Bar -->
            <div id="player_controls" class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/90 to-transparent p-3 flex flex-col space-y-2 opacity-100 transition-opacity duration-300">
                <input type="range" id="timeline_slider" min="0" max="100" value="0" class="w-full h-1 bg-white/30 accent-[#0284C7] cursor-pointer">
                <div class="flex items-center justify-between text-white text-xs px-1">
                    <div class="flex items-center space-x-2.5 sm:space-x-3">
                        <button id="seek_back_btn" type="button" title="-10s" class="focus:outline-none text-xs px-1.5 py-0.5 rounded bg-white/10 hover:bg-white/20">-10s</button>
                        <button id="play_pause_btn" type="button" class="focus:outline-none text-sm"><i class="fas fa-play"></i></button>
                        <button id="seek_fwd_btn" type="button" title="+10s" class="focus:outline-none text-xs px-1.5 py-0.5 rounded bg-white/10 hover:bg-white/20">+10s</button>
                        <span class="font-mono text-[10px]" id="time_display">00:00 / 00:00</span>
                    </div>
                    <div class="flex items-center space-x-3.5">
                        <button id="open_settings_btn" type="button" title="Speed & Quality" class="focus:outline-none text-xs px-1.5 py-0.5 rounded bg-white/15 hover:bg-white/25">
                            <i class="fas fa-cog mr-1"></i><span id="speed_badge">1x</span>
                        </button>
                        <button id="volume_btn" type="button" class="focus:outline-none text-sm"><i class="fas fa-volume-up"></i></button>
                        <button id="fullscreen_btn" type="button" class="focus:outline-none text-sm"><i class="fas fa-expand"></i></button>
                    </div>
                </div>
            </div>
            </div> <!-- End html5_player_wrap -->
        </div>

        <?php endif; ?>

        <div class="p-4 flex flex-wrap items-center justify-between gap-2 border-t border-white/10">
            <div class="min-w-0 flex-1">
                <h1 id="active_video_title" class="font-extrabold text-sm sm:text-base text-white leading-snug truncate">
                    <?php echo $first_video_id > 0 ? htmlspecialchars($first_video_title) : htmlspecialchars($course['title']); ?>
                </h1>
                <p class="text-[11px] text-cyan-300 font-bold uppercase tracking-wider mt-0.5 truncate"><?php echo htmlspecialchars($course['title']); ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                <span id="resume_status_badge" class="hidden glass-pill text-indigo-300 text-[10px] font-black uppercase px-2.5 py-1 rounded-full">
                    <i class="fas fa-history mr-0.5"></i> Resumed
                </span>
                <?php if ($first_video_id > 0): ?>
                    <button type="button" id="vault_save_btn" onclick="saveCurrentVideoToVault()" class="px-3 py-1.5 bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-300 border border-cyan-400/30 rounded-xl text-[10px] font-black uppercase tracking-wider transition <?php echo $first_video_src['mode'] === 'iframe' ? 'hidden' : ''; ?>">
                        <i class="fas fa-shield-alt mr-1"></i> Save Offline
                    </button>
                    <button type="button" onclick="toggleQuickNotesBox()" class="px-3 py-1.5 glass-pill text-amber-300 rounded-xl text-[10px] font-black uppercase tracking-wider transition">
                        <i class="fas fa-pen mr-1"></i> Timestamp Notes
                    </button>
                <?php endif; ?>
                <?php if ($user_id > 0 && $first_video_id > 0): ?>
                    <button type="button" id="mark_complete_btn" onclick="markCurrentLessonComplete()" class="px-3 py-1.5 bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 border border-emerald-400/30 rounded-xl text-[10px] font-black uppercase tracking-wider transition">
                        <i class="fas fa-check-circle mr-1"></i> Mark Done
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Timestamped Personal Lecture Notes Drawer -->
        <div id="ts_notes_box" class="hidden px-4 pb-4 pt-2 border-t border-white/10 space-y-2.5 bg-white/5">
            <form onsubmit="addTimestampNote(event)" class="flex gap-2">
                <input id="ts_note_inp" type="text" required placeholder="Add timestamp note at current time (e.g. Important BEU derivation)..." class="flex-1 glass-input rounded-xl px-3 py-2 text-xs">
                <button type="submit" class="btn-glow px-3.5 rounded-xl text-[10px] font-black uppercase shrink-0">Pin Note</button>
            </form>
            <div id="ts_notes_list" class="space-y-1.5 max-h-40 overflow-y-auto"></div>
        </div>
        </div><!-- end theater card -->

        <!-- Segmented Modern EdTech Workspace Pills -->
        <div class="glass-panel rounded-2xl p-1.5 flex gap-1.5 overflow-x-auto no-scrollbar text-[11px] font-extrabold uppercase tracking-wider whitespace-nowrap">
            <button type="button" onclick="switchClassroomTab('lessons')" id="tab_btn_lessons" class="lg:hidden shrink-0 px-3.5 py-2 rounded-xl transition glass-pill whitespace-nowrap">
                <i class="fas fa-play-circle mr-1"></i> Playlist
            </button>
            <button type="button" onclick="switchClassroomTab('notes')" id="tab_btn_notes" class="shrink-0 flex-1 px-3.5 py-2 rounded-xl transition btn-glow whitespace-nowrap">
                <i class="fas fa-book-reader mr-1"></i> Library (<?php echo $total_notes_count; ?>)
            </button>
            <button type="button" onclick="switchClassroomTab('quiz')" id="tab_btn_quiz" class="shrink-0 flex-1 px-3.5 py-2 rounded-xl transition text-slate-400 whitespace-nowrap">
                <i class="fas fa-question-circle mr-1"></i> Quiz
            </button>
            <button type="button" onclick="switchClassroomTab('assignments')" id="tab_btn_assignments" class="shrink-0 flex-1 px-3.5 py-2 rounded-xl transition text-slate-400 whitespace-nowrap">
                <i class="fas fa-tasks mr-1"></i> Tasks
            </button>
            <button type="button" onclick="switchClassroomTab('forum')" id="tab_btn_forum" class="shrink-0 flex-1 px-3.5 py-2 rounded-xl transition text-slate-400 whitespace-nowrap">
                <i class="fas fa-comments mr-1"></i> Doubts
            </button>
            <button type="button" onclick="switchClassroomTab('certificate')" id="tab_btn_certificate" class="shrink-0 flex-1 px-3.5 py-2 rounded-xl transition text-slate-400 whitespace-nowrap">
                <i class="fas fa-award mr-1"></i> Cert
            </button>
        </div>

        <div id="classroom_tab_content" class="glass-panel-strong rounded-3xl p-4 sm:p-5 min-h-[240px]"></div>
    </div>

    <!-- Curriculum / Modules Column -->
    <div id="curriculum_column" class="hidden lg:block lg:col-span-4 glass-panel-strong rounded-3xl overflow-hidden min-w-0">
        <div class="p-4 border-b border-white/10 flex items-center justify-between">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-400">Modules &amp; Lectures</h2>
            <span class="px-2.5 py-0.5 rounded-full glass-pill text-cyan-300 text-[10px] font-extrabold uppercase"><?php echo count($classroom_data); ?> Units</span>
        </div>

        <div class="divide-y divide-white/10 max-h-[70vh] overflow-y-auto">
            <?php if (!empty($classroom_data)): ?>
                <?php foreach ($classroom_data as $index => $item):
                    $chapter = $item['chapter'];
                    $videos = $item['videos'];
                    $is_first = ($index === 0);
                ?>
                    <div class="chapter-item">
                        <button type="button" class="chapter-header-btn w-full px-4 py-3.5 text-left flex justify-between items-center font-bold text-xs text-white hover:bg-white/5" data-target="chapter_body_<?php echo $chapter['id']; ?>">
                            <span class="truncate pr-3">Unit <?php echo $index + 1; ?>: <?php echo htmlspecialchars($chapter['title']); ?></span>
                            <i class="fas fa-chevron-<?php echo $is_first ? 'up' : 'down'; ?> text-slate-400 text-[10px] shrink-0"></i>
                        </button>

                        <div id="chapter_body_<?php echo $chapter['id']; ?>" class="chapter-body <?php echo $is_first ? '' : 'hidden'; ?> divide-y divide-white/5 border-t border-white/10">
                            <?php if (!empty($videos)): ?>
                                <?php foreach ($videos as $vIndex => $vid):
                                    $can_watch = $has_access || !empty($vid['is_free_preview']);
                                ?>
                                    <?php if ($can_watch):
                                        $vid_src = resolve_smart_video_source($vid);
                                    ?>
                                        <button type="button" class="video-select-btn w-full px-4 py-3 text-left flex items-center justify-between text-xs transition <?php echo ($vid['id'] == $first_video_id) ? 'bg-sky-500/15 text-cyan-300 font-black' : 'text-slate-300 hover:bg-white/5'; ?>"
                                                data-video-id="<?php echo $vid['id']; ?>"
                                                data-chapter-id="<?php echo $chapter['id']; ?>"
                                                data-video-title="<?php echo htmlspecialchars($vid['title']); ?>"
                                                data-player-mode="<?php echo htmlspecialchars($vid_src['mode']); ?>"
                                                data-embed-url="<?php echo htmlspecialchars($vid_src['embed_url']); ?>"
                                                data-has-hd="<?php echo !empty($vid['video_url_720p']) ? 'true' : 'false'; ?>"
                                                data-has-sd="<?php echo !empty($vid['video_url_360p']) ? 'true' : 'false'; ?>">
                                            <span class="flex items-center space-x-2.5 min-w-0">
                                                <i class="fas fa-play-circle text-cyan-400 text-sm flex-shrink-0"></i>
                                                <span class="truncate"><?php echo $vIndex + 1; ?>. <?php echo htmlspecialchars($vid['title']); ?></span>
                                            </span>
                                            <?php if (!$has_access): ?>
                                                <span class="text-[9px] font-black uppercase bg-emerald-500/15 text-emerald-300 px-1.5 py-0.5 rounded flex-shrink-0">Free</span>
                                            <?php endif; ?>
                                        </button>
                                    <?php else: ?>
                                        <a href="buy.php?course_id=<?php echo $course_id; ?>" class="w-full px-4 py-3 text-left flex items-center justify-between text-xs text-slate-400 hover:bg-white/5">
                                            <span class="flex items-center space-x-2.5 min-w-0">
                                                <i class="fas fa-lock text-amber-400 text-xs flex-shrink-0"></i>
                                                <span class="truncate"><?php echo $vIndex + 1; ?>. <?php echo htmlspecialchars($vid['title']); ?></span>
                                            </span>
                                            <span class="text-[9px] font-black uppercase text-indigo-400 flex-shrink-0">Unlock</span>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="px-4 py-3 text-[11px] text-slate-400 flex items-center justify-between">
                                    <span>PDF Study Module</span>
                                    <button type="button" onclick="activeChapterId=<?php echo (int)$chapter['id']; ?>;switchClassroomTab('notes')" class="text-cyan-300 font-bold underline">Open PDFs &rarr;</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="p-8 text-center text-xs text-slate-400 italic">No modules added yet.</div>
            <?php endif; ?>
        </div>
    </div>
    </div><!-- end grid -->
</div>

<script>
    let activeVideoId = <?php echo $first_video_id; ?>;
    let activeChapterId = <?php echo $first_chapter_id; ?>;
    let activePlayerMode = <?php echo json_encode($first_video_src['mode']); ?>;
    let activeTab = 'notes';
    let saveProgressInterval = null;
    let quizCountdownTimer = null;
    let controlsHideTimer = null;
    const courseId = <?php echo $course_id; ?>;
    const courseTitleStr = <?php echo json_encode($course['title'] ?? 'BEU Course'); ?>;
    const userLoggedIn = <?php echo $user_id > 0 ? 'true' : 'false'; ?>;
    const vaultUid = <?php echo intval($user_id ?? 0); ?>;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let activeVaultRevoke = null;

    let activeQuality = 'auto';
    let activePlaybackSpeed = 1.0;

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    document.addEventListener('DOMContentLoaded', function() {
        const video = document.getElementById('custom_player');
        const playerBox = document.getElementById('player_box');
        const playerControls = document.getElementById('player_controls');
        const playPauseBtn = document.getElementById('play_pause_btn');
        const centerPlayBtn = document.getElementById('center_play_btn');
        const timelineSlider = document.getElementById('timeline_slider');
        const timeDisplay = document.getElementById('time_display');
        const volumeBtn = document.getElementById('volume_btn');
        const fullscreenBtn = document.getElementById('fullscreen_btn');
        const activeTitle = document.getElementById('active_video_title');
        const overlay = document.getElementById('player_settings_overlay');
        const speedBadge = document.getElementById('speed_badge');

        if (!video) return;

        function safePlay(el) {
            const p = el.play();
            if (p !== undefined) p.catch(() => {});
        }

        function showControlsTemporarily() {
            playerControls.classList.remove('opacity-0', 'pointer-events-none');
            clearTimeout(controlsHideTimer);
            if (!video.paused) {
                controlsHideTimer = setTimeout(() => {
                    playerControls.classList.add('opacity-0', 'pointer-events-none');
                }, 3000);
            }
        }

        playerBox.addEventListener('contextmenu', e => e.preventDefault());
        playerBox.addEventListener('mousemove', showControlsTemporarily);
        playerBox.addEventListener('touchstart', showControlsTemporarily, { passive: true });

        switchClassroomTab('notes');
        if (activeVideoId > 0 && activePlayerMode === 'html5') loadVideoProgress(activeVideoId);
        updateQualityButtons(document.querySelector('.video-select-btn.font-black'));
        syncVaultButtonState();
        renderTimestampNotes();

        document.getElementById('seek_back_btn')?.addEventListener('click', () => {
            if (!isNaN(video.currentTime)) video.currentTime = Math.max(0, video.currentTime - 10);
        });
        document.getElementById('seek_fwd_btn')?.addEventListener('click', () => {
            if (!isNaN(video.duration)) video.currentTime = Math.min(video.duration, video.currentTime + 10);
        });
        document.addEventListener('keydown', (e) => {
            if (e.target && ['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) return;
            if (activePlayerMode !== 'html5') return;
            if (e.key === ' ') { e.preventDefault(); togglePlay(); }
            else if (e.key === 'ArrowLeft') { video.currentTime = Math.max(0, video.currentTime - 10); }
            else if (e.key === 'ArrowRight' && !isNaN(video.duration)) { video.currentTime = Math.min(video.duration, video.currentTime + 10); }
            else if (e.key.toLowerCase() === 'm') { video.muted = !video.muted; }
            else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); }
        });

        function togglePlay() {
            if (video.paused) {
                safePlay(video);
                playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
                centerPlayBtn.classList.add('opacity-0', 'scale-75', 'hidden');
                startProgressSaving();
                showControlsTemporarily();
            } else {
                video.pause();
                playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
                centerPlayBtn.classList.remove('hidden', 'opacity-0', 'scale-75');
                playerControls.classList.remove('opacity-0', 'pointer-events-none');
                saveVideoProgress(false);
                stopProgressSaving();
            }
        }

        playPauseBtn.addEventListener('click', togglePlay);
        centerPlayBtn.addEventListener('click', togglePlay);
        video.addEventListener('click', togglePlay);

        video.addEventListener('timeupdate', function() {
            if (isNaN(video.duration) || video.duration <= 0) return;
            timelineSlider.value = (video.currentTime / video.duration) * 100;
            const curMin = String(Math.floor(video.currentTime / 60)).padStart(2, '0');
            const curSec = String(Math.floor(video.currentTime % 60)).padStart(2, '0');
            const durMin = String(Math.floor(video.duration / 60)).padStart(2, '0');
            const durSec = String(Math.floor(video.duration % 60)).padStart(2, '0');
            timeDisplay.textContent = `${curMin}:${curSec} / ${durMin}:${durSec}`;
        });

        timelineSlider.addEventListener('input', function() {
            if (isNaN(video.duration)) return;
            video.currentTime = (timelineSlider.value / 100) * video.duration;
        });

        volumeBtn.addEventListener('click', function() {
            video.muted = !video.muted;
            volumeBtn.innerHTML = video.muted ? '<i class="fas fa-volume-mute"></i>' : '<i class="fas fa-volume-up"></i>';
        });

        fullscreenBtn.addEventListener('click', function() {
            if (!document.fullscreenElement) {
                if (playerBox.requestFullscreen) {
                    playerBox.requestFullscreen().catch(() => {
                        if (video.webkitEnterFullscreen) video.webkitEnterFullscreen();
                    });
                } else if (video.webkitEnterFullscreen) {
                    video.webkitEnterFullscreen();
                }
            } else if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        });

        document.addEventListener('fullscreenchange', function() {
            fullscreenBtn.innerHTML = document.fullscreenElement ? '<i class="fas fa-compress"></i>' : '<i class="fas fa-expand"></i>';
        });

        video.addEventListener('ended', function() {
            playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
            centerPlayBtn.classList.remove('hidden', 'opacity-0', 'scale-75');
            stopProgressSaving();
            saveVideoProgress(true);
        });

        document.querySelectorAll('.chapter-header-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const targetBody = document.getElementById(this.getAttribute('data-target'));
                const chevron = this.querySelector('.fa-chevron-down, .fa-chevron-up');
                targetBody.classList.toggle('hidden');
                if (targetBody.classList.contains('hidden')) {
                    chevron.classList.replace('fa-chevron-up', 'fa-chevron-down');
                } else {
                    chevron.classList.replace('fa-chevron-down', 'fa-chevron-up');
                }
            });
        });

        const videoButtons = document.querySelectorAll('.video-select-btn');
        const iframeWrap = document.getElementById('smart_iframe_container');
        const iframeEl = document.getElementById('smart_iframe_player');
        const html5Wrap = document.getElementById('html5_player_wrap');

        videoButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                const videoId = parseInt(this.getAttribute('data-video-id'));
                const chapterId = parseInt(this.getAttribute('data-chapter-id'));
                const videoTitle = this.getAttribute('data-video-title');
                const mode = this.getAttribute('data-player-mode') || 'html5';
                const embedUrl = this.getAttribute('data-embed-url') || '';

                if (activePlayerMode === 'html5') saveVideoProgress(false);
                stopProgressSaving();

                activeVideoId = videoId;
                activeChapterId = chapterId;
                activePlayerMode = mode;

                videoButtons.forEach(b => {
                    b.classList.remove('bg-[#0284C7]/5', 'text-[#0284C7]', 'font-black');
                    b.classList.add('text-gray-600', 'hover:bg-gray-100');
                });
                this.classList.remove('text-gray-600', 'hover:bg-gray-100');
                this.classList.add('bg-[#0284C7]/5', 'text-[#0284C7]', 'font-black');

                activeTitle.textContent = videoTitle;

                if (mode === 'iframe' && embedUrl) {
                    video.pause();
                    video.removeAttribute('src');
                    html5Wrap.classList.add('hidden');
                    iframeWrap.classList.remove('hidden');
                    iframeEl.src = embedUrl;
                } else {
                    iframeEl.src = '';
                    iframeWrap.classList.add('hidden');
                    html5Wrap.classList.remove('hidden');
                    updateQualityButtons(this);
                    revokeActiveVaultBlob();
                    playLessonWithOfflineFallback(videoId);
                    loadVideoProgress(videoId);
                    playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
                    centerPlayBtn.classList.add('opacity-0', 'scale-75', 'hidden');
                    safePlay(video);
                    startProgressSaving();
                }
                syncVaultButtonState();
                renderTimestampNotes();
                switchClassroomTab(activeTab);
            });
        });

        document.getElementById('open_settings_btn').addEventListener('click', () => overlay.classList.remove('hidden'));
        document.getElementById('close_settings_btn').addEventListener('click', () => overlay.classList.add('hidden'));

        const speedBtns = document.querySelectorAll('.speed-btn');
        speedBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const speed = parseFloat(this.getAttribute('data-speed'));
                activePlaybackSpeed = speed;
                video.playbackRate = speed;
                speedBadge.textContent = speed + 'x';
                speedBtns.forEach(b => {
                    const active = parseFloat(b.getAttribute('data-speed')) === speed;
                    b.className = 'speed-btn py-1.5 rounded ' + (active ? 'bg-[#0284C7] border border-[#0284C7] font-bold' : 'bg-slate-800 border border-slate-700');
                });
            });
        });

        const qualityBtns = document.querySelectorAll('.quality-btn');
        qualityBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const quality = this.getAttribute('data-quality');
                activeQuality = quality;
                qualityBtns.forEach(b => {
                    const active = b.getAttribute('data-quality') === quality;
                    b.className = 'quality-btn flex-grow py-1.5 px-2 rounded ' + (active ? 'bg-[#0284C7] border border-[#0284C7]' : 'bg-slate-800 border border-slate-700');
                });
                const wasPaused = video.paused;
                const savedTime = video.currentTime;
                video.src = `video_stream.php?video_id=${activeVideoId}&quality=${quality}`;
                video.load();
                video.addEventListener('loadedmetadata', function onLoaded() {
                    video.currentTime = savedTime;
                    video.playbackRate = activePlaybackSpeed;
                    if (!wasPaused) safePlay(video);
                }, { once: true });
            });
        });

        function updateQualityButtons(btn) {
            const hasHd = btn ? (btn.getAttribute('data-has-hd') === 'true') : false;
            const hasSd = btn ? (btn.getAttribute('data-has-sd') === 'true') : false;
            document.getElementById('quality_hd_btn').classList.toggle('hidden', !hasHd);
            document.getElementById('quality_sd_btn').classList.toggle('hidden', !hasSd);
            if ((activeQuality === 'hd' && !hasHd) || (activeQuality === 'sd' && !hasSd)) {
                activeQuality = 'auto';
            }
        }
    });

    function startProgressSaving() {
        if (!userLoggedIn) return;
        if (saveProgressInterval) clearInterval(saveProgressInterval);
        saveProgressInterval = setInterval(() => saveVideoProgress(false), 5000);
    }

    function stopProgressSaving() {
        if (saveProgressInterval) { clearInterval(saveProgressInterval); saveProgressInterval = null; }
    }

    function markCurrentLessonComplete() {
        if (!userLoggedIn || activeVideoId <= 0) return;
        const formData = new FormData();
        formData.append('video_id', activeVideoId);
        formData.append('progress_seconds', 0);
        formData.append('completed', 1);
        formData.append('csrf_token', csrfToken);
        fetch('api/save_progress.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showToast('Lesson marked complete! +25 XP');
                if (data.certificate_issued) {
                    showToast('Course completed! Certificate unlocked!');
                }
                if (activeTab === 'certificate') switchClassroomTab('certificate');
            }
        });
    }

    function saveVideoProgress(isCompleted = false) {
        if (!userLoggedIn) return;
        const video = document.getElementById('custom_player');
        if (!video || activeVideoId <= 0) return;

        const formData = new FormData();
        formData.append('video_id', activeVideoId);
        formData.append('progress_seconds', video.currentTime || 0);
        formData.append('completed', isCompleted ? 1 : 0);
        formData.append('csrf_token', csrfToken);

        fetch('api/save_progress.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.certificate_issued) {
                showToast('Course completed! Certificate unlocked.');
                if (activeTab === 'certificate') switchClassroomTab('certificate');
            }
        })
        .catch(() => {});
    }

    function loadVideoProgress(videoId) {
        if (!userLoggedIn) return;
        const video = document.getElementById('custom_player');
        const badge = document.getElementById('resume_status_badge');
        if (!video) return;

        fetch(`api/get_progress.php?video_id=${videoId}`)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.progress_seconds > 1) {
                const seekToSaved = () => {
                    if (video.duration && data.progress_seconds < video.duration - 2) {
                        video.currentTime = data.progress_seconds;
                        badge.classList.remove('hidden');
                        setTimeout(() => badge.classList.add('hidden'), 3000);
                    }
                };
                if (video.readyState >= 1) seekToSaved();
                else video.addEventListener('loadedmetadata', seekToSaved, { once: true });
            } else {
                badge.classList.add('hidden');
            }
        })
        .catch(() => {});
    }

    function filterCourseLib(cat, btn) {
        document.querySelectorAll('.clib-pill').forEach(p => {
            p.classList.remove('btn-glow');
            p.classList.add('glass-pill');
        });
        btn.classList.remove('glass-pill');
        btn.classList.add('btn-glow');
        document.querySelectorAll('.clib-group').forEach(g => {
            g.classList.toggle('hidden', cat !== 'all' && g.getAttribute('data-cat') !== cat);
        });
    }

    function switchClassroomTab(tabName) {
        activeTab = tabName;
        const currCol = document.getElementById('curriculum_column');
        const contentBox = document.getElementById('classroom_tab_content');

        ['lessons', 'notes', 'quiz', 'assignments', 'forum', 'certificate'].forEach(t => {
            const btn = document.getElementById('tab_btn_' + t);
            if (!btn) return;
            if (t === tabName) {
                btn.classList.add('btn-glow');
                btn.classList.remove('text-slate-400', 'glass-pill');
            } else {
                btn.classList.remove('btn-glow');
                btn.classList.add('text-slate-400');
            }
        });

        if (tabName === 'lessons') {
            if (currCol) currCol.classList.remove('hidden');
            if (contentBox) contentBox.classList.add('hidden', 'lg:block');
            return;
        } else {
            if (currCol) { currCol.classList.add('hidden'); currCol.classList.add('lg:block'); }
            if (contentBox) contentBox.classList.remove('hidden');
        }

        if (quizCountdownTimer) { clearInterval(quizCountdownTimer); quizCountdownTimer = null; }

        contentBox.innerHTML = "<div class='flex justify-center items-center h-40'><i class='fas fa-circle-notch animate-spin text-[#0284C7] text-2xl'></i></div>";

        fetch(`api/classroom_tabs.php?course_id=${courseId}&chapter_id=${activeChapterId}&tab=${tabName}`)
        .then(res => res.text())
        .then(html => { contentBox.innerHTML = html; })
        .catch(() => {
            contentBox.innerHTML = "<p class='text-xs text-red-500 font-bold text-center py-10'>Unable to load tab content.</p>";
        });
    }

    function startChapterQuiz() {
        document.getElementById('quiz_intro').classList.add('hidden');
        document.getElementById('quiz_player').classList.remove('hidden');

        let secondsLeft = 600;
        const timerDisplay = document.getElementById('quiz_timer_display');
        quizCountdownTimer = setInterval(() => {
            secondsLeft--;
            if (secondsLeft <= 0) {
                clearInterval(quizCountdownTimer);
                showToast("Time's up! Submitting quiz...", 'warning');
                document.getElementById('quiz_submit_form').dispatchEvent(new Event('submit', { cancelable: true }));
            } else {
                const mins = String(Math.floor(secondsLeft / 60)).padStart(2, '0');
                const secs = String(Math.floor(secondsLeft % 60)).padStart(2, '0');
                timerDisplay.textContent = `${mins}:${secs}`;
            }
        }, 1000);
    }

    function navigateSlide(slideIndex) {
        const slides = document.querySelectorAll('.quiz-question-slide');
        slides.forEach(s => s.classList.add('hidden'));
        const activeSlide = document.getElementById('slide_' + slideIndex);
        if (activeSlide) {
            activeSlide.classList.remove('hidden');
            document.getElementById('quiz_progress_text').textContent = `Q ${slideIndex + 1} of ${slides.length}`;
        }
    }

    function submitChapterQuiz(event) {
        event.preventDefault();
        if (!userLoggedIn) {
            showToast('Please log in to save quiz scores.', 'warning');
            return;
        }
        if (quizCountdownTimer) { clearInterval(quizCountdownTimer); quizCountdownTimer = null; }

        const form = document.getElementById('quiz_submit_form');
        const formData = new FormData(form);
        formData.append('csrf_token', csrfToken);

        const quizPlayer = document.getElementById('quiz_player');
        quizPlayer.innerHTML = "<div class='flex justify-center items-center h-36'><i class='fas fa-circle-notch animate-spin text-[#0284C7] text-2xl'></i></div>";

        fetch('api/submit_quiz.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                quizPlayer.classList.add('hidden');
                const resultsPanel = document.getElementById('quiz_results');
                resultsPanel.classList.remove('hidden');
                document.getElementById('results_score_display').textContent = `${data.score} / ${data.total_questions}`;
                showToast(`Quiz saved! +${20 + (data.score * 5)} XP`);

                let listHtml = '';
                Object.keys(data.results).forEach((qId, idx) => {
                    const r = data.results[qId];
                    const cls = r.is_correct ? 'text-green-700 bg-green-50 border border-green-100' : 'text-red-700 bg-red-50 border border-red-100';
                    const icon = r.is_correct ? '<i class="fas fa-check-circle mr-1 text-green-600"></i>' : '<i class="fas fa-times-circle mr-1 text-red-600"></i>';
                    listHtml += `
                        <div class="p-4 rounded-xl ${cls} text-xs">
                            <div class="font-bold flex items-center mb-1">${icon} Question #${idx + 1}</div>
                            <p class="font-semibold mb-1">Your Answer: ${escapeHtml(r.user_option || 'Skipped')} | Correct: <span class="font-black">${escapeHtml(r.correct_option)}</span></p>
                            ${r.explanation ? `<p class="text-[11px] leading-relaxed border-t border-dashed border-slate-200 pt-1.5 mt-1.5"><span class="font-black uppercase text-sky-700">Explanation:</span> ${escapeHtml(r.explanation)}</p>` : ''}
                        </div>`;
                });
                document.getElementById('results_details_list').innerHTML = listHtml;
            } else {
                showToast(data.message || 'Quiz error', 'error');
                switchClassroomTab('quiz');
            }
        })
        .catch(() => {
            showToast('Network error submitting quiz.', 'error');
            switchClassroomTab('quiz');
        });
    }

    function reloadQuizTab() { switchClassroomTab('quiz'); }

    function submitStudentAssignment(event, assignmentId) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        formData.append('assignment_id', assignmentId);
        formData.append('csrf_token', csrfToken);

        const btn = form.querySelector('button[type="submit"]');
        const origText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = "<i class='fas fa-circle-notch animate-spin mr-1'></i> Uploading...";

        fetch('api/submit_assignment.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showToast(data.message);
                switchClassroomTab('assignments');
            } else {
                showToast(data.message || 'Upload error', 'error');
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        })
        .catch(() => {
            showToast('Upload failed. Check file size/type.', 'error');
            btn.disabled = false;
            btn.innerHTML = origText;
        });
    }

    function submitDiscussionPost(event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        formData.append('csrf_token', csrfToken);
        fetch('api/post_discussion.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                form.reset();
                showToast('Question posted!');
                switchClassroomTab('forum');
            } else showToast(data.message, 'error');
        });
    }

    function submitDiscussionReply(event, parentId) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);
        formData.append('parent_id', parentId);
        formData.append('csrf_token', csrfToken);
        fetch('api/post_discussion.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                form.reset();
                showToast('Reply posted!');
                switchClassroomTab('forum');
            } else showToast(data.message, 'error');
        });
    }
</script>

<script>
    function revokeActiveVaultBlob() {
        if (typeof activeVaultRevoke === 'function') {
            activeVaultRevoke();
            activeVaultRevoke = null;
        }
    }
    window.addEventListener('pagehide', revokeActiveVaultBlob);

    async function playLessonWithOfflineFallback(videoId) {
        const video = document.getElementById('custom_player');
        if (!video) return;
        const vidKey = 'vid_' + videoId;
        if (window.BeuVault && window.BeuVault.isSupported()) {
            try {
                const exists = await window.BeuVault.hasItem(vidKey, vaultUid);
                if (exists && !navigator.onLine) {
                    const dec = await window.BeuVault.openDecryptedBlobUrl(vidKey, vaultUid);
                    activeVaultRevoke = dec.revoke;
                    video.src = dec.url;
                    video.load();
                    if (window.showToast) showToast('Playing from Encrypted Offline Vault');
                    return;
                }
            } catch (e) {}
        }
        video.src = `video_stream.php?video_id=${videoId}&quality=${activeQuality}`;
        video.load();
    }

    async function syncVaultButtonState() {
        const btn = document.getElementById('vault_save_btn');
        if (!btn) return;
        if (activePlayerMode !== 'html5' || activeVideoId <= 0) {
            btn.classList.add('hidden');
            return;
        }
        btn.classList.remove('hidden');
        if (window.BeuVault && await window.BeuVault.hasItem('vid_' + activeVideoId, vaultUid)) {
            btn.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Saved Offline';
            btn.className = 'px-3 py-1.5 bg-emerald-500/20 text-emerald-300 border border-emerald-400/35 rounded-xl text-[10px] font-black uppercase tracking-wider transition';
        } else {
            btn.innerHTML = '<i class="fas fa-shield-alt mr-1"></i> Save Offline';
            btn.className = 'px-3 py-1.5 bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-300 border border-cyan-400/30 rounded-xl text-[10px] font-black uppercase tracking-wider transition';
        }
    }

    async function saveCurrentVideoToVault() {
        const btn = document.getElementById('vault_save_btn');
        if (!btn || !window.BeuVault || !window.BeuVault.isSupported()) {
            if (window.showToast) showToast('Encrypted Offline Vault requires HTTPS.', 'error');
            return;
        }
        if (activePlayerMode !== 'html5' || activeVideoId <= 0) return;
        const vidKey = 'vid_' + activeVideoId;
        if (await window.BeuVault.hasItem(vidKey, vaultUid)) {
            window.location.href = 'vault.php';
            return;
        }
        btn.disabled = true;
        try {
            const titleText = document.getElementById('active_video_title')?.textContent?.trim() || ('Lecture #' + activeVideoId);
            await window.BeuVault.saveEncryptedItem({
                id: vidKey,
                ownerId: vaultUid,
                kind: 'video',
                courseId: courseId,
                videoId: activeVideoId,
                title: titleText,
                subtitle: courseTitleStr,
                url: `video_stream.php?video_id=${activeVideoId}&quality=${activeQuality}`
            }, (pct) => {
                btn.innerHTML = `<i class="fas fa-circle-notch animate-spin mr-1"></i> Encrypting ${pct}%`;
            });
            if (window.showToast) showToast('Saved inside Encrypted In-App Vault!');
        } catch (e) {
            if (window.showToast) showToast(e.message || 'Offline save failed', 'error');
        }
        btn.disabled = false;
        syncVaultButtonState();
    }

    function toggleQuickNotesBox() {
        document.getElementById('ts_notes_box')?.classList.toggle('hidden');
        renderTimestampNotes();
    }
    function getTsNotesKey() {
        return 'beu_ts_notes_u' + vaultUid + '_v' + activeVideoId;
    }
    function renderTimestampNotes() {
        const listEl = document.getElementById('ts_notes_list');
        if (!listEl) return;
        let items = [];
        try { items = JSON.parse(localStorage.getItem(getTsNotesKey()) || '[]'); } catch {}
        if (!items.length) {
            listEl.innerHTML = '<p class="text-[11px] text-slate-400">No pinned notes for this lecture yet.</p>';
            return;
        }
        listEl.innerHTML = items.map((it, idx) => {
            const m = String(Math.floor((it.t || 0) / 60)).padStart(2, '0');
            const s = String(Math.floor((it.t || 0) % 60)).padStart(2, '0');
            return `
                <div class="glass-panel rounded-xl px-3 py-2 flex items-center justify-between gap-2 text-xs">
                    <button type="button" onclick="seekToTs(${Number(it.t || 0)})" class="flex items-center gap-2 text-left min-w-0 flex-1">
                        <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 font-mono text-[10px] font-black shrink-0">${m}:${s}</span>
                        <span class="text-white truncate">${escapeHtml(it.txt)}</span>
                    </button>
                    <button type="button" onclick="deleteTsNote(${idx})" class="text-rose-400 text-xs px-1"><i class="fas fa-times"></i></button>
                </div>`;
        }).join('');
    }
    function addTimestampNote(e) {
        e.preventDefault();
        const inp = document.getElementById('ts_note_inp');
        const txt = (inp?.value || '').trim();
        if (!txt) return;
        const vid = document.getElementById('custom_player');
        const t = vid && !isNaN(vid.currentTime) ? Math.floor(vid.currentTime) : 0;
        let items = [];
        try { items = JSON.parse(localStorage.getItem(getTsNotesKey()) || '[]'); } catch {}
        items.unshift({ t, txt });
        localStorage.setItem(getTsNotesKey(), JSON.stringify(items.slice(0, 40)));
        inp.value = '';
        renderTimestampNotes();
    }
    function seekToTs(sec) {
        const vid = document.getElementById('custom_player');
        if (vid && activePlayerMode === 'html5') {
            vid.currentTime = sec;
            vid.play().catch(() => {});
        }
    }
    function deleteTsNote(idx) {
        let items = [];
        try { items = JSON.parse(localStorage.getItem(getTsNotesKey()) || '[]'); } catch {}
        items.splice(idx, 1);
        localStorage.setItem(getTsNotesKey(), JSON.stringify(items));
        renderTimestampNotes();
    }
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

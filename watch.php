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

try {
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

if (!$has_access && !$has_any_preview) {
    header('Location: course_detail.php?id=' . $course_id);
    exit;
}

require_once __DIR__ . '/common/header.php';
?>

<div id="classroom_container" class="pb-16 flex flex-col md:flex-row min-w-0 max-w-6xl mx-auto">

    <!-- Video Player Column -->
    <div id="video_player_column" class="w-full md:w-3/5 bg-black sticky top-14 z-30 md:static min-w-0">
        <?php if (!$has_access): ?>
            <div class="bg-amber-500 text-slate-950 px-3 py-1.5 text-[10px] font-black uppercase tracking-wider flex items-center justify-between">
                <span><i class="fas fa-eye mr-1"></i> Free Demo Preview Mode</span>
                <a href="buy.php?course_id=<?php echo $course_id; ?>" class="bg-slate-900 text-white px-2.5 py-0.5 rounded-full">Unlock Full Course</a>
            </div>
        <?php endif; ?>

        <div id="player_box" class="relative w-full aspect-[16/9] group bg-black overflow-hidden select-none">
            <!-- Smart Embed Player (Google Drive / YouTube) -->
            <div id="smart_iframe_container" class="w-full h-full <?php echo $first_video_src['mode'] === 'iframe' ? '' : 'hidden'; ?>">
                <iframe id="smart_iframe_player" class="w-full h-full border-0"
                    src="<?php echo $first_video_src['mode'] === 'iframe' ? htmlspecialchars($first_video_src['embed_url']) : ''; ?>"
                    allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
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
                    <div class="flex items-center space-x-3">
                        <button id="play_pause_btn" type="button" class="focus:outline-none text-sm"><i class="fas fa-play"></i></button>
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

        <div class="p-4 bg-white border-b border-gray-100 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <h1 id="active_video_title" class="font-black text-sm text-gray-800 leading-snug truncate">
                    <?php echo $first_video_id > 0 ? htmlspecialchars($first_video_title) : 'No Video Loaded'; ?>
                </h1>
                <p class="text-[10px] text-[#0284C7] font-bold uppercase tracking-widest mt-0.5 truncate">Course: <?php echo htmlspecialchars($course['title']); ?></p>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <span id="resume_status_badge" class="hidden bg-indigo-50 text-indigo-600 text-[9px] font-black uppercase px-2.5 py-1 rounded-full">
                    <i class="fas fa-history mr-0.5"></i> Resumed
                </span>
                <?php if ($user_id > 0 && $first_video_id > 0): ?>
                    <button type="button" id="mark_complete_btn" onclick="markCurrentLessonComplete()" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-[10px] font-black uppercase tracking-wider transition">
                        <i class="fas fa-check-circle mr-1"></i> Mark Done
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Classroom Tabs -->
        <div class="bg-white border-b border-slate-100 flex overflow-x-auto whitespace-nowrap text-[11px] font-black uppercase tracking-wider">
            <button onclick="switchClassroomTab('notes')" id="tab_btn_notes" class="flex-grow text-center py-3.5 px-3 border-b-2 border-transparent text-slate-400">
                <i class="fas fa-file-pdf mr-1"></i> Notes
            </button>
            <button onclick="switchClassroomTab('quiz')" id="tab_btn_quiz" class="flex-grow text-center py-3.5 px-3 border-b-2 border-transparent text-slate-400">
                <i class="fas fa-question-circle mr-1"></i> Quiz
            </button>
            <button onclick="switchClassroomTab('assignments')" id="tab_btn_assignments" class="flex-grow text-center py-3.5 px-3 border-b-2 border-transparent text-slate-400">
                <i class="fas fa-tasks mr-1"></i> Tasks
            </button>
            <button onclick="switchClassroomTab('forum')" id="tab_btn_forum" class="flex-grow text-center py-3.5 px-3 border-b-2 border-transparent text-slate-400">
                <i class="fas fa-comments mr-1"></i> Doubts
            </button>
            <button onclick="switchClassroomTab('certificate')" id="tab_btn_certificate" class="flex-grow text-center py-3.5 px-3 border-b-2 border-transparent text-slate-400">
                <i class="fas fa-award mr-1"></i> Cert
            </button>
        </div>

        <div id="classroom_tab_content" class="p-4 bg-slate-50 min-h-[260px]"></div>
    </div>

    <!-- Curriculum Sidebar -->
    <div id="curriculum_column" class="w-full md:w-2/5 bg-white overflow-y-auto min-w-0">
        <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-xs font-black uppercase tracking-widest text-gray-400">Course Contents</h2>
            <span class="text-[9px] bg-sky-50 text-[#0284C7] px-2 py-0.5 font-bold uppercase rounded-full">Syllabus</span>
        </div>

        <div class="divide-y divide-gray-100">
            <?php if (!empty($classroom_data)): ?>
                <?php foreach ($classroom_data as $index => $item):
                    $chapter = $item['chapter'];
                    $videos = $item['videos'];
                    $is_first = ($index === 0);
                ?>
                    <div class="chapter-item">
                        <button type="button" class="chapter-header-btn w-full px-4 py-3.5 text-left flex justify-between items-center bg-white font-bold text-xs text-gray-800" data-target="chapter_body_<?php echo $chapter['id']; ?>">
                            <span class="truncate pr-4">Chapter <?php echo $index + 1; ?>: <?php echo htmlspecialchars($chapter['title']); ?></span>
                            <i class="fas fa-chevron-<?php echo $is_first ? 'up' : 'down'; ?> text-gray-400 text-[10px]"></i>
                        </button>

                        <div id="chapter_body_<?php echo $chapter['id']; ?>" class="chapter-body bg-gray-50/50 <?php echo $is_first ? '' : 'hidden'; ?> divide-y divide-gray-100 border-t border-gray-50">
                            <?php if (!empty($videos)): ?>
                                <?php foreach ($videos as $vIndex => $vid):
                                    $can_watch = $has_access || !empty($vid['is_free_preview']);
                                ?>
                                    <?php if ($can_watch):
                                        $vid_src = resolve_smart_video_source($vid);
                                    ?>
                                        <button type="button" class="video-select-btn w-full px-5 py-3 text-left flex items-center justify-between text-xs <?php echo ($vid['id'] == $first_video_id) ? 'bg-[#0284C7]/5 text-[#0284C7] font-black' : 'text-gray-600 hover:bg-gray-100'; ?>"
                                                data-video-id="<?php echo $vid['id']; ?>"
                                                data-chapter-id="<?php echo $chapter['id']; ?>"
                                                data-video-title="<?php echo htmlspecialchars($vid['title']); ?>"
                                                data-player-mode="<?php echo htmlspecialchars($vid_src['mode']); ?>"
                                                data-embed-url="<?php echo htmlspecialchars($vid_src['embed_url']); ?>"
                                                data-has-hd="<?php echo !empty($vid['video_url_720p']) ? 'true' : 'false'; ?>"
                                                data-has-sd="<?php echo !empty($vid['video_url_360p']) ? 'true' : 'false'; ?>">
                                            <span class="flex items-center space-x-2.5 min-w-0">
                                                <i class="fas fa-play-circle text-[#0284C7] text-sm flex-shrink-0"></i>
                                                <span class="truncate"><?php echo $vIndex + 1; ?>. <?php echo htmlspecialchars($vid['title']); ?></span>
                                            </span>
                                            <?php if (!$has_access): ?>
                                                <span class="text-[8px] font-black uppercase bg-emerald-50 text-emerald-700 px-1.5 py-0.5 rounded flex-shrink-0">Free</span>
                                            <?php endif; ?>
                                        </button>
                                    <?php else: ?>
                                        <a href="buy.php?course_id=<?php echo $course_id; ?>" class="w-full px-5 py-3 text-left flex items-center justify-between text-xs text-gray-400 hover:bg-gray-100">
                                            <span class="flex items-center space-x-2.5 min-w-0">
                                                <i class="fas fa-lock text-gray-300 text-sm flex-shrink-0"></i>
                                                <span class="truncate"><?php echo $vIndex + 1; ?>. <?php echo htmlspecialchars($vid['title']); ?></span>
                                            </span>
                                            <span class="text-[8px] font-black uppercase text-indigo-600 flex-shrink-0">Unlock</span>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="px-6 py-3 text-xs text-gray-400 italic">No videos in this chapter.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="p-8 text-center text-xs text-gray-400 italic">No curriculum has been added yet.</div>
            <?php endif; ?>
        </div>
    </div>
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
    const userLoggedIn = <?php echo $user_id > 0 ? 'true' : 'false'; ?>;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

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
                    video.src = `video_stream.php?video_id=${videoId}&quality=${activeQuality}`;
                    video.load();
                    loadVideoProgress(videoId);
                    playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
                    centerPlayBtn.classList.add('opacity-0', 'scale-75', 'hidden');
                    safePlay(video);
                    startProgressSaving();
                }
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

    function switchClassroomTab(tabName) {
        activeTab = tabName;
        ['notes', 'quiz', 'assignments', 'forum', 'certificate'].forEach(t => {
            const btn = document.getElementById('tab_btn_' + t);
            if (!btn) return;
            btn.classList.toggle('border-[#0284C7]', t === tabName);
            btn.classList.toggle('text-[#0284C7]', t === tabName);
            btn.classList.toggle('text-slate-400', t !== tabName);
            btn.classList.toggle('border-transparent', t !== tabName);
        });

        if (quizCountdownTimer) { clearInterval(quizCountdownTimer); quizCountdownTimer = null; }

        const contentBox = document.getElementById('classroom_tab_content');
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

<?php require_once __DIR__ . '/common/bottom.php'; ?>

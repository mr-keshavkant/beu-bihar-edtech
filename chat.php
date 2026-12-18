<?php
// /chat.php — Full-Screen WhatsApp-Style BEU Connect: Online Presence, Clickable Privacy Profiles,
// Friend DMs + Unread Badges, Study Groups, Quote/Reply, Reactions, Edit/Delete, Docs/Images + Free GDrive Storage
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/chat_helper.php';

ensure_chat_schema($db);
seed_default_branch_rooms($db);

$page_title = 'BEU Connect Chat';
require_once __DIR__ . '/common/header.php';

$cfg = get_chat_admin_settings($db);
$chat_enabled = ($cfg['chat_enabled'] ?? '1') === '1';

$me = get_current_student_row($db) ?: [];
$chat_uid = intval($me['id'] ?? ($user_id ?? 0));
if ($chat_uid <= 0 && is_admin_logged_in()) {
    $adm_row = $db->query("SELECT * FROM users WHERE email = 'admin@beubihar.org.in' LIMIT 1")->fetch();
    if ($adm_row) {
        $me = $adm_row;
        $chat_uid = (int)$adm_row['id'];
    } else {
        try {
            $db->prepare("INSERT INTO users (name, phone, email, password, branch, semester, college_name, bio, profile_completed, profile_approved, email_verified) VALUES ('BEU Admin Mentor', '9999999999', 'admin@beubihar.org.in', ?, 'CSE', 1, 'BEU Patna Admin', 'Official Admin & Mentor', 1, 1, 1)")
               ->execute([password_hash('AdminChat#' . bin2hex(random_bytes(6)), PASSWORD_DEFAULT)]);
            $chat_uid = (int)$db->lastInsertId();
            $st = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            $st->execute([$chat_uid]);
            $me = $st->fetch() ?: [];
        } catch (Exception $e) {}
    }
}
$profile_done = user_has_complete_profile($me);
$profile_approved = $profile_done && ((($cfg['chat_require_profile_approval'] ?? '0') !== '1') || intval($me['profile_approved'] ?? 0) === 1);
$is_banned = intval($me['chat_banned'] ?? 0) === 1;
$gdrive_active = trim((string)($cfg['gdrive_upload_webhook_url'] ?? '')) !== '';
?>

<?php if (!$chat_enabled): ?>
    <div class="flex-1 flex items-center justify-center p-4">
        <div class="glass-panel-strong rounded-3xl p-8 text-center space-y-3 max-w-md w-full">
            <i class="fas fa-comments-slash text-4xl text-amber-400"></i>
            <h1 class="text-lg font-extrabold text-white">BEU Connect Chat Paused</h1>
            <p class="text-xs text-slate-400">Admin has temporarily disabled community chat. Library &amp; Syllabus remain accessible.</p>
            <a href="index.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-black uppercase">Back to Dashboard</a>
        </div>
    </div>
<?php elseif ($is_banned): ?>
    <div class="flex-1 flex items-center justify-center p-4">
        <div class="glass-panel-strong rounded-3xl p-8 text-center space-y-3 max-w-md w-full">
            <i class="fas fa-user-slash text-4xl text-rose-400"></i>
            <h1 class="text-lg font-extrabold text-white">Chat Access Suspended</h1>
            <p class="text-xs text-slate-400">Multiple safety violations were detected on your account. Contact Admin support.</p>
            <a href="help.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-black uppercase">Help Center</a>
        </div>
    </div>
<?php elseif (!$profile_done || !$profile_approved): ?>
    <div class="flex-1 flex items-center justify-center p-4">
        <div class="glass-panel-strong rounded-3xl p-6 sm:p-8 text-center max-w-lg w-full space-y-4">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white keep-white flex items-center justify-center text-2xl mx-auto shadow-lg">
                <i class="fas fa-user-check"></i>
            </div>
            <h1 class="text-lg font-extrabold text-white">
                <?php echo !$profile_done ? 'Complete Your Student Profile to Join BEU Chat' : 'Profile Pending Admin Verification'; ?>
            </h1>
            <p class="text-xs text-slate-300 leading-relaxed">
                <?php if (!$profile_done): ?>
                    Fill your <strong>Full Name, Engineering College, Branch &amp; Semester</strong> once (with Privacy controls) to add friends, view who is online &amp; chat in BEU groups.
                <?php else: ?>
                    Your profile details are submitted and awaiting quick Admin approval.
                <?php endif; ?>
            </p>
            <div class="flex items-center justify-center gap-2">
                <a href="index.php" class="glass-pill px-4 py-3 rounded-2xl text-xs font-bold text-slate-300">Back Home</a>
                <a href="profile.php" class="btn-glow px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-wider">
                    <i class="fas fa-id-card mr-1.5"></i> <?php echo !$profile_done ? 'Complete Profile Now' : 'View Profile'; ?>
                </a>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- FULL-SCREEN BALANCED WHATSAPP-GRADE CHAT SHELL -->
    <div id="beu_chat_shell" class="flex-1 min-h-0 w-full flex overflow-hidden glass-panel-strong border-x-0 border-b-0">

        <!-- LEFT PANE: Peers, Online Strip, Friend Requests, Groups, Friend DMs -->
        <aside id="chat_sidebar" class="w-full md:w-[340px] lg:w-[380px] shrink-0 border-r border-white/10 flex flex-col min-h-0 bg-slate-950/20">
            <!-- Top Workspace Bar -->
            <div class="px-3.5 py-3 border-b border-white/10 space-y-2.5 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <a href="index.php" class="w-8 h-8 rounded-xl glass-pill flex items-center justify-center text-slate-300 hover:text-white shrink-0" title="Back to Home">
                            <i class="fas fa-arrow-left text-xs"></i>
                        </a>
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white keep-white flex items-center justify-center text-sm shrink-0 shadow">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h1 class="text-sm font-black text-white truncate">BEU Connect</h1>
                                <span id="online_count_pill" class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[9px] font-black flex items-center gap-1 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> <span id="online_num">1</span> Online
                                </span>
                            </div>
                            <p class="text-[10px] text-slate-400 truncate">
                                <?php echo $gdrive_active ? 'Drive Sync Active &bull; Docs/Img' : 'Fast Study Chat &bull; Docs/Img Only'; ?>
                            </p>
                        </div>
                    </div>
                    <?php if (($cfg['chat_allow_groups'] ?? '1') === '1'): ?>
                    <button type="button" onclick="openCreateGroupModal()" class="px-2.5 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 hover:bg-emerald-500/30 text-[10px] font-black shrink-0 transition">
                        <i class="fas fa-plus mr-1"></i> Group
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Search Bar -->
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
                    <input type="text" id="peer_search_input" oninput="debouncedSearchPeers(this.value)"
                           placeholder="Search BEU classmates by name, branch, college..."
                           class="w-full glass-input rounded-xl pl-8 pr-7 py-2 text-xs font-semibold">
                    <button type="button" id="clear_search_btn" onclick="clearPeerSearch()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white text-xs">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>

                <!-- Connection / Sync Indicator -->
                <div id="sync_banner" class="hidden px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-400/30 text-amber-200 text-[10px] font-bold flex items-center justify-between">
                    <span id="sync_banner_text">Reconnecting...</span>
                    <button type="button" onclick="manualRetrySync()" class="underline font-black">Retry</button>
                </div>
            </div>

            <!-- Scrollable Rooms, Requests & Peers List -->
            <div class="flex-1 overflow-y-auto p-3 space-y-4 min-h-0">
                <!-- Online Now Strip -->
                <div id="online_strip_wrap" class="hidden space-y-1.5">
                    <p class="text-[9px] font-black uppercase tracking-widest text-emerald-400 px-1">Online Now</p>
                    <div id="online_strip" class="flex gap-2 overflow-x-auto no-scrollbar pb-1"></div>
                </div>

                <!-- Search Discovery Results -->
                <div id="search_results_wrap" class="hidden space-y-1.5">
                    <div class="flex items-center justify-between px-1">
                        <p class="text-[9px] font-black uppercase tracking-widest text-cyan-300">Classmates Found</p>
                        <button type="button" onclick="clearPeerSearch()" class="text-[10px] text-slate-400 hover:text-white">Close</button>
                    </div>
                    <div id="search_results_list" class="space-y-1.5"></div>
                </div>

                <!-- Incoming Friend Requests -->
                <div id="incoming_req_wrap" class="hidden space-y-1.5">
                    <p class="text-[9px] font-black uppercase tracking-widest text-amber-300 px-1">
                        <i class="fas fa-user-plus mr-1"></i> Friend Requests (<span id="incoming_count">0</span>)
                    </p>
                    <div id="incoming_req_list" class="space-y-1.5"></div>
                </div>

                <!-- Study Groups -->
                <div class="space-y-1.5">
                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 px-1">Study Groups &amp; Branch Rooms</p>
                    <div id="groups_list" class="space-y-1"></div>
                </div>

                <!-- Direct Friends DM -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between px-1">
                        <p class="text-[9px] font-black uppercase tracking-widest text-slate-400">Friends (Direct Message)</p>
                        <button type="button" onclick="browseAllClassmates()" class="text-[10px] font-bold text-cyan-300 hover:underline">+ Find Peers</button>
                    </div>
                    <div id="friends_list" class="space-y-1"></div>
                </div>
            </div>
        </aside>

        <!-- RIGHT PANE: Full-Height Active Conversation -->
        <section id="chat_main" class="hidden md:flex flex-1 flex-col min-w-0 min-h-0 relative">
            <!-- Active Room Header -->
            <div class="px-3.5 sm:px-5 py-2.5 border-b border-white/10 flex items-center justify-between gap-2 shrink-0 bg-slate-950/25">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" onclick="showMobileSidebar()" class="md:hidden w-8 h-8 rounded-xl glass-pill flex items-center justify-center text-slate-200 shrink-0" aria-label="Back to chats">
                        <i class="fas fa-arrow-left text-xs"></i>
                    </button>
                    <div id="active_room_avatar" class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white keep-white flex items-center justify-center font-black text-sm shrink-0 overflow-hidden cursor-pointer shadow" onclick="onActiveHeaderClick()">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="min-w-0 cursor-pointer" onclick="onActiveHeaderClick()">
                        <h2 id="active_room_title" class="text-sm font-black text-white truncate">Select a room or friend</h2>
                        <p id="active_room_sub" class="text-[10px] text-emerald-300 font-bold truncate">BEU Academic Safe Space</p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="toggleInChatSearch()" class="w-8 h-8 rounded-xl glass-pill text-slate-300 hover:text-cyan-300 flex items-center justify-center text-xs" title="Search in chat">
                        <i class="fas fa-search"></i>
                    </button>
                    <div class="relative">
                        <button type="button" onclick="toggleThemeMenu()" class="px-2.5 py-1.5 rounded-xl glass-pill text-[11px] font-extrabold text-cyan-300 hover:bg-white/15 transition" title="Chat Wallpaper & Bubble Theme">
                            <i class="fas fa-palette mr-1"></i> <span class="hidden sm:inline">Theme</span>
                        </button>
                        <div id="theme_picker_menu" class="hidden absolute right-0 top-10 z-50 w-52 glass-panel-strong rounded-2xl p-2 shadow-2xl border border-white/15 space-y-1">
                            <p class="text-[9px] font-black uppercase text-slate-400 px-2 pt-1">Select Chat Theme</p>
                            <button type="button" onclick="setChatTheme('aurora')" class="w-full text-left px-2.5 py-1.5 rounded-xl text-xs font-bold hover:bg-white/10 flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-gradient-to-r from-sky-500 to-indigo-600"></span> Midnight Aurora</button>
                            <button type="button" onclick="setChatTheme('whatsapp')" class="w-full text-left px-2.5 py-1.5 rounded-xl text-xs font-bold hover:bg-white/10 flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-gradient-to-r from-emerald-600 to-teal-700"></span> Emerald WhatsApp</button>
                            <button type="button" onclick="setChatTheme('ocean')" class="w-full text-left px-2.5 py-1.5 rounded-xl text-xs font-bold hover:bg-white/10 flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-gradient-to-r from-cyan-500 to-blue-700"></span> Cyber Ocean</button>
                            <button type="button" onclick="setChatTheme('sunset')" class="w-full text-left px-2.5 py-1.5 rounded-xl text-xs font-bold hover:bg-white/10 flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-gradient-to-r from-fuchsia-600 to-amber-500"></span> Royal Sunset</button>
                            <button type="button" onclick="setChatTheme('clean')" class="w-full text-left px-2.5 py-1.5 rounded-xl text-xs font-bold hover:bg-white/10 flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-slate-400"></span> Clean Slate</button>
                        </div>
                    </div>
                    <button type="button" id="group_members_btn" onclick="openGroupMembersModal()" class="hidden px-3 py-1.5 rounded-xl glass-pill text-[11px] font-extrabold text-cyan-300 hover:bg-white/15 transition">
                        <i class="fas fa-user-friends mr-1"></i> <span class="hidden sm:inline">Members</span>
                    </button>
                    <button type="button" id="view_peer_btn" onclick="onActiveHeaderClick()" class="hidden px-3 py-1.5 rounded-xl glass-pill text-[11px] font-extrabold text-cyan-300 hover:bg-white/15 transition">
                        <i class="fas fa-id-badge mr-1"></i> <span class="hidden sm:inline">Profile</span>
                    </button>
                </div>
            </div>

            <!-- In-Chat Search Strip -->
            <div id="inchat_search_bar" class="hidden px-4 py-2 border-b border-white/10 bg-slate-950/30 flex items-center gap-2 shrink-0">
                <i class="fas fa-search text-xs text-slate-400"></i>
                <input type="text" id="inchat_search_input" oninput="filterVisibleMessages(this.value)" placeholder="Filter messages in this room..." class="flex-1 bg-transparent text-xs text-white focus:outline-none">
                <button type="button" onclick="toggleInChatSearch(true)" class="text-xs text-slate-400 hover:text-white">&times;</button>
            </div>

            <!-- Pinned Message Banner -->
            <div id="pinned_msg_banner" class="hidden px-4 py-2 border-b border-cyan-400/25 bg-cyan-500/10 flex items-center justify-between gap-2 shrink-0 cursor-pointer" onclick="scrollToPinnedMsg()">
                <div class="flex items-center gap-2 min-w-0">
                    <i class="fas fa-thumbtack text-cyan-300 text-xs shrink-0"></i>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black text-cyan-300 uppercase">Pinned by <span id="pinned_sender">Admin</span></p>
                        <p id="pinned_preview" class="text-xs text-slate-200 truncate"></p>
                    </div>
                </div>
                <button type="button" onclick="event.stopPropagation(); unpinCurrentMessage()" class="text-[10px] text-slate-400 hover:text-rose-300 px-1.5 font-bold" title="Unpin">&times;</button>
            </div>

            <!-- Messages Scroll Feed -->
            <div id="messages_feed" onscroll="onFeedScroll()" class="flex-1 overflow-y-auto px-3 sm:px-6 py-4 space-y-3 min-h-0 transition-colors">
                <div class="text-center text-xs text-slate-400 py-14">Loading BEU Connect...</div>
            </div>

            <!-- Scroll Bottom FAB -->
            <button type="button" id="scroll_bottom_btn" onclick="scrollFeedToBottom()" class="hidden absolute right-5 bottom-24 z-30 w-10 h-10 rounded-full glass-panel-strong border border-cyan-400/40 text-cyan-300 shadow-xl flex items-center justify-center hover:scale-110 transition" title="Jump to latest messages">
                <i class="fas fa-arrow-down text-xs"></i>
            </button>

            <!-- Reply / Edit Context Strip -->
            <div id="composer_context_strip" class="hidden px-4 py-2 border-t border-white/10 bg-indigo-500/15 flex items-center justify-between gap-3 shrink-0">
                <div class="min-w-0 border-l-2 border-cyan-400 pl-2.5">
                    <p id="composer_ctx_label" class="text-[10px] font-black text-cyan-300 uppercase tracking-wider">Replying</p>
                    <p id="composer_ctx_text" class="text-xs text-slate-200 truncate"></p>
                </div>
                <button type="button" onclick="clearComposerContext()" class="w-7 h-7 rounded-full glass-pill text-slate-300 hover:text-white flex items-center justify-center text-xs shrink-0">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Emoji & Quick Study Phrases Popover -->
            <div id="composer_emoji_popover" class="hidden px-3 sm:px-5 py-2.5 border-t border-white/10 bg-slate-950/60 backdrop-blur-md space-y-2 shrink-0">
                <div class="flex flex-wrap gap-1.5">
                    <?php foreach (['👍','❤️','😂','🔥','🙏','👏','😮','😢','🎉','💯','🤔','🤝','📚','📝','✅','🚀','💡','🎓'] as $ce): ?>
                        <button type="button" onclick="insertComposerText('<?= $ce ?>')" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 hover:scale-110 transition text-lg flex items-center justify-center"><?= $ce ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <?php foreach (['Notes milega?', 'PYQ bhejo please', 'Thank you! 🙏', 'Exam schedule kab hai?', 'Clear hai 👍'] as $qp): ?>
                        <button type="button" onclick="insertComposerText('<?= htmlspecialchars($qp, ENT_QUOTES) ?> ')" class="px-2.5 py-1 rounded-full bg-cyan-500/15 border border-cyan-400/30 text-[11px] font-bold text-cyan-200 hover:bg-cyan-500/25"><?= htmlspecialchars($qp) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Composer Bar -->
            <form id="chat_composer" onsubmit="sendChatMessage(event)" class="px-3 sm:px-5 py-2.5 border-t border-white/10 bg-slate-950/35 shrink-0 space-y-2">
                <div id="att_preview_chip" class="hidden items-center justify-between px-3 py-1.5 rounded-xl bg-cyan-500/15 border border-cyan-400/30 text-[11px] text-cyan-200">
                    <span id="att_preview_name" class="truncate font-bold"></span>
                    <button type="button" onclick="clearAttachment()" class="text-rose-300 hover:text-rose-200 font-black ml-2">&times;</button>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleComposerEmoji()" class="w-10 h-10 rounded-xl glass-pill flex items-center justify-center text-amber-300 hover:text-white shrink-0 transition text-base" title="Emojis & Quick Replies">
                        😊
                    </button>
                    <label class="w-10 h-10 rounded-xl glass-pill flex items-center justify-center text-cyan-300 hover:text-white cursor-pointer shrink-0 transition" title="Attach small PDF / Doc / Image (Videos Blocked)">
                        <i class="fas fa-paperclip text-sm"></i>
                        <input type="file" id="chat_file_input" class="hidden" accept=".pdf,.doc,.docx,.txt,.csv,.jpg,.jpeg,.png,.webp" onchange="onFileSelected(this)">
                    </label>
                    <input type="text" id="chat_msg_input" maxlength="1000" autocomplete="off"
                           placeholder="Message classmates or ask a BEU doubt..."
                           class="flex-1 min-w-0 glass-input rounded-xl px-3.5 py-2.5 text-sm font-medium">
                    <button type="submit" id="chat_send_btn" class="h-10 px-4 sm:px-5 rounded-xl btn-glow text-xs font-black uppercase tracking-wider shrink-0 flex items-center gap-1.5">
                        <span class="hidden sm:inline" id="chat_send_label">Send</span>
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
                <div class="flex items-center justify-between text-[9px] text-slate-400 px-1">
                    <span><i class="fas fa-shield-alt text-emerald-400 mr-1"></i> Safe Campus Mode &bull; Videos blocked &bull; Max <span id="max_kb_lbl"><?php echo intval($cfg['chat_max_file_kb'] ?? 768); ?></span> KB</span>
                    <span id="storage_badge"><?php echo $gdrive_active ? '<i class="fab fa-google-drive text-cyan-300 mr-0.5"></i> Drive Vault' : 'Instant Sync'; ?></span>
                </div>
            </form>
        </section>
    </div>

    <!-- PROFILE INSPECTOR MODAL -->
    <div id="profile_modal" class="hidden fixed inset-0 z-[80] bg-slate-950/75 backdrop-blur-md flex items-center justify-center p-4" onclick="if(event.target===this) closeProfileModal()">
        <div class="glass-panel-strong rounded-3xl max-w-sm w-full p-5 space-y-4 shadow-2xl border border-white/15">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-3 min-w-0">
                    <div id="pm_avatar" class="w-14 h-14 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white keep-white flex items-center justify-center font-black text-xl overflow-hidden shrink-0"></div>
                    <div class="min-w-0">
                        <h3 id="pm_name" class="text-base font-black text-white truncate"></h3>
                        <p id="pm_branch" class="text-[11px] font-bold text-cyan-300 truncate"></p>
                        <span id="pm_status" class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-300 mt-0.5"></span>
                    </div>
                </div>
                <button type="button" onclick="closeProfileModal()" class="w-8 h-8 rounded-full glass-pill text-slate-300 hover:text-white flex items-center justify-center">&times;</button>
            </div>
            <div id="pm_details" class="space-y-2 text-xs bg-white/5 rounded-2xl p-3 border border-white/10"></div>
            <div id="pm_actions" class="flex gap-2"></div>
        </div>
    </div>

    <!-- CREATE GROUP MODAL -->
    <div id="create_group_modal" class="hidden fixed inset-0 z-[80] bg-slate-950/75 backdrop-blur-md flex items-center justify-center p-4" onclick="if(event.target===this) closeCreateGroupModal()">
        <form onsubmit="submitCreateGroup(event)" class="glass-panel-strong rounded-3xl max-w-md w-full p-5 space-y-3.5 shadow-2xl border border-white/15">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black text-white"><i class="fas fa-users text-emerald-400 mr-1.5"></i> Create Study Group</h3>
                <button type="button" onclick="closeCreateGroupModal()" class="w-8 h-8 rounded-full glass-pill text-slate-300 hover:text-white">&times;</button>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Group Name *</label>
                <input type="text" id="cg_name" required minlength="3" placeholder="e.g. MIT Muzaffarpur Sem 4 CSE" class="w-full glass-input rounded-xl px-3.5 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Topic / Description</label>
                <input type="text" id="cg_desc" placeholder="Notes, PYQs, Exam Prep..." class="w-full glass-input rounded-xl px-3.5 py-2 text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Branch</label>
                    <select id="cg_branch" class="w-full glass-input rounded-xl px-3 py-2 text-xs font-bold">
                        <option value="ALL">All Branches</option>
                        <option value="CSE">CSE / IT</option>
                        <option value="AI/ML">CSE (AI/ML)</option>
                        <option value="CE">Civil (CE)</option>
                        <option value="ME">Mechanical (ME)</option>
                        <option value="EE">Electrical (EE)</option>
                        <option value="ECE">ECE</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Semester</label>
                    <select id="cg_sem" class="w-full glass-input rounded-xl px-3 py-2 text-xs font-bold">
                        <option value="0">All Semesters</option>
                        <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>">Sem <?php echo $s; ?></option><?php endfor; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full btn-glow py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider">Create Study Group</button>
        </form>
    </div>

    <!-- GROUP MEMBERS & INVITE MODAL -->
    <div id="group_members_modal" class="hidden fixed inset-0 z-[80] bg-slate-950/75 backdrop-blur-md flex items-center justify-center p-4" onclick="if(event.target===this) closeGroupMembersModal()">
        <div class="glass-panel-strong rounded-3xl max-w-md w-full p-5 space-y-3.5 shadow-2xl border border-white/15 max-h-[85vh] flex flex-col">
            <div class="flex items-center justify-between gap-2">
                <h3 id="gm_title" class="text-sm font-black text-white truncate">Group Members</h3>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="gm_leave_btn" onclick="leaveCurrentGroup()" class="hidden px-2.5 py-1 rounded-lg bg-rose-500/20 text-rose-300 text-[10px] font-black">Leave</button>
                    <button type="button" onclick="closeGroupMembersModal()" class="w-8 h-8 rounded-full glass-pill text-slate-300 hover:text-white">&times;</button>
                </div>
            </div>
            <div id="gm_invite_box" class="bg-white/5 rounded-2xl p-2.5 border border-white/10 space-y-1.5">
                <p class="text-[10px] font-black uppercase text-cyan-300">Add Friends to Group</p>
                <div id="gm_invite_list" class="flex flex-wrap gap-1.5"></div>
            </div>
            <div id="gm_members_list" class="flex-1 overflow-y-auto space-y-1.5 min-h-[120px]"></div>
        </div>
    </div>

<script>
let CHAT_CSRF = <?php echo json_encode(csrf_token()); ?>;
const MY_UID = <?php echo (int)$chat_uid; ?>;
const MY_NAME = <?php echo json_encode($me['name'] ?? 'You'); ?>;
const REACTION_EMOJIS = <?php echo json_encode(beu_chat_allowed_emojis(), JSON_UNESCAPED_UNICODE); ?>;

const CHAT_THEMES = {
    aurora:   { feed: 'background: radial-gradient(circle at 20% 20%, rgba(14,165,233,.10), transparent 50%), radial-gradient(circle at 80% 80%, rgba(99,102,241,.10), transparent 50%);', mine: 'from-sky-600 to-indigo-600' },
    whatsapp: { feed: 'background-color: rgba(6, 28, 24, 0.72); background-image: radial-gradient(rgba(16,185,129,.12) 1px, transparent 1px); background-size: 20px 20px;', mine: 'from-emerald-600 to-teal-700' },
    ocean:    { feed: 'background: linear-gradient(160deg, rgba(8,47,73,.72), rgba(15,23,42,.82));', mine: 'from-cyan-500 to-blue-700' },
    sunset:   { feed: 'background: linear-gradient(160deg, rgba(59,7,100,.62), rgba(124,45,18,.42));', mine: 'from-fuchsia-600 to-rose-600' },
    clean:    { feed: 'background: rgba(15,23,42,.22);', mine: 'from-blue-600 to-indigo-600' }
};
let CURRENT_THEME = 'aurora';
try { CURRENT_THEME = localStorage.getItem('beu_chat_theme') || 'aurora'; } catch(e) {}

let STATE = {
    groups: [],
    friends: [],
    incoming: [],
    onlinePeers: [],
    activeRoom: { type: 'group', id: 0, title: '', sub: '', is_official: 1, peer: null }
};
let MESSAGES = [];
let LAST_MSG_ID = 0;
let PINNED_MSG = null;
let OPEN_REACT_BAR_ID = 0;
let SEARCH_FILTER = '';
let REPLY_TO = null;      // { id, preview }
let EDITING_MSG = null;   // { id, body }
let AUTH_FAIL_COUNT = 0;
let MSG_POLL_TIMER = null;
let STATE_POLL_TIMER = null;
let SEARCH_DEBOUNCE = null;
let IS_LOADING_MSGS = false;

function esc(str) {
    const d = document.createElement('div');
    d.textContent = String(str || '');
    return d.innerHTML;
}

function avatarHtml(name, url, sizeClass = 'w-9 h-9', isOnline = false) {
    const dot = isOnline ? '<span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-slate-900"></span>' : '';
    const inner = url
        ? `<img src="${esc(url)}" class="w-full h-full object-cover rounded-xl">`
        : `<span class="font-black text-xs text-white keep-white">${esc((name || 'B').charAt(0).toUpperCase())}</span>`;
    return `<div class="relative ${sizeClass} rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center shrink-0">${inner}${dot}</div>`;
}

async function apiFetch(url, options = {}, retriedCsrf = false) {
    const opts = Object.assign({ credentials: 'same-origin' }, options);
    const res = await fetch(url, opts);
    if (res.status === 401) {
        AUTH_FAIL_COUNT++;
        if (AUTH_FAIL_COUNT >= 2) {
            showSyncBanner('Session paused. Please log in again.', true);
        }
        return { ok: false, auth_error: true, error: 'Session refresh required.' };
    }
    if (res.status === 403 && !retriedCsrf) {
        // Auto-refresh CSRF silently via init_state & retry POST seamlessly
        const rSync = await fetch('api/chat_api.php?action=init_state', { credentials: 'same-origin' });
        if (rSync.ok) {
            try {
                const sd = await rSync.json();
                if (sd && sd.csrf_token) {
                    CHAT_CSRF = sd.csrf_token;
                    if (opts.body instanceof FormData) opts.body.set('csrf_token', CHAT_CSRF);
                    return apiFetch(url, opts, true);
                }
            } catch (e) {}
        }
    }
    const ctype = (res.headers.get('content-type') || '').toLowerCase();
    if (!ctype.includes('application/json')) {
        showSyncBanner('Network checkpoint check — retrying quietly...', false);
        return { ok: false, transient: true, error: 'Temporary network verification.' };
    }
    const data = await res.json();
    AUTH_FAIL_COUNT = 0;
    hideSyncBanner();
    return data;
}

function showSyncBanner(msg, isAuth) {
    const b = document.getElementById('sync_banner');
    const t = document.getElementById('sync_banner_text');
    if (!b || !t) return;
    t.textContent = msg;
    b.classList.remove('hidden');
    if (isAuth) {
        setTimeout(() => {
            if (AUTH_FAIL_COUNT >= 2) window.location.href = 'login.php?redirect=chat.php';
        }, 1800);
    }
}

function hideSyncBanner() {
    document.getElementById('sync_banner')?.classList.add('hidden');
}

function manualRetrySync() {
    AUTH_FAIL_COUNT = 0;
    loadInitState(true).then(() => loadMessages(true));
}

async function loadInitState(autoSelectFirst = false) {
    try {
        const d = await apiFetch('api/chat_api.php?action=init_state');
        if (!d || !d.ok) {
            if (d && (d.need_profile || d.banned || d.chat_disabled)) location.reload();
            return;
        }
        if (d.csrf_token) CHAT_CSRF = d.csrf_token;
        STATE.groups = d.groups || [];
        STATE.friends = d.friends || [];
        STATE.incoming = d.incoming_requests || [];
        STATE.onlinePeers = d.online_peers || [];
        if (d.settings && d.settings.max_file_kb) {
            document.getElementById('max_kb_lbl').textContent = d.settings.max_file_kb;
        }
        document.getElementById('online_num').textContent = d.online_count || 1;
        renderOnlineStrip();
        renderIncoming();
        renderGroups();
        renderFriends();

        if (autoSelectFirst && STATE.activeRoom.id === 0 && STATE.groups.length > 0) {
            selectGroup(STATE.groups[0].id, false);
        }
    } catch (e) {}
}

function renderOnlineStrip() {
    const wrap = document.getElementById('online_strip_wrap');
    const el = document.getElementById('online_strip');
    if (!STATE.onlinePeers.length) { wrap.classList.add('hidden'); return; }
    wrap.classList.remove('hidden');
    el.innerHTML = STATE.onlinePeers.map(p => `
        <button type="button" onclick="openProfileModal(${p.id})" class="flex flex-col items-center gap-1 w-14 shrink-0 group">
            ${avatarHtml(p.name, p.avatar_url, 'w-10 h-10', true)}
            <span class="text-[9px] font-bold text-slate-300 group-hover:text-cyan-300 truncate w-full text-center">${esc(p.name.split(' ')[0])}</span>
        </button>
    `).join('');
}

function renderIncoming() {
    const wrap = document.getElementById('incoming_req_wrap');
    const el = document.getElementById('incoming_req_list');
    document.getElementById('incoming_count').textContent = STATE.incoming.length;
    if (!STATE.incoming.length) { wrap.classList.add('hidden'); return; }
    wrap.classList.remove('hidden');
    el.innerHTML = STATE.incoming.map(u => `
        <div class="flex items-center justify-between gap-2 p-2 rounded-2xl bg-amber-500/10 border border-amber-400/25">
            <div class="flex items-center gap-2 min-w-0 cursor-pointer" onclick="openProfileModal(${u.id})">
                ${avatarHtml(u.name, u.avatar_url, 'w-8 h-8', u.is_online)}
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-white truncate">${esc(u.name)}</p>
                    <p class="text-[10px] text-amber-200 truncate">${esc(u.branch || 'BEU')} &bull; Sem ${u.semester || '?'}</p>
                </div>
            </div>
            <div class="flex gap-1 shrink-0">
                <button type="button" onclick="respondFriend(${u.id}, 'accept')" class="px-2 py-1 rounded-lg bg-emerald-600 text-white keep-white text-[10px] font-black">Accept</button>
                <button type="button" onclick="respondFriend(${u.id}, 'reject')" class="px-2 py-1 rounded-lg bg-white/10 text-slate-300 text-[10px] font-black">&times;</button>
            </div>
        </div>
    `).join('');
}

function renderGroups() {
    const el = document.getElementById('groups_list');
    el.innerHTML = STATE.groups.map(g => {
        const active = STATE.activeRoom.type === 'group' && Number(STATE.activeRoom.id) === Number(g.id);
        const badge = Number(g.unread_count || 0) > 0 && !active
            ? `<span class="px-1.5 py-0.5 rounded-full bg-emerald-500 text-white keep-white text-[9px] font-black">${g.unread_count}</span>`
            : `<span class="text-[10px] font-bold text-slate-400">${g.member_count || 0}</span>`;
        return `
            <button type="button" onclick="selectGroup(${g.id}, true)"
                class="w-full text-left flex items-center gap-2.5 p-2.5 rounded-2xl transition ${active ? 'bg-gradient-to-r from-sky-500/25 to-indigo-500/25 border border-cyan-400/40' : 'hover:bg-white/5 border border-transparent'}">
                <div class="w-10 h-10 rounded-xl ${Number(g.is_official) === 1 ? 'bg-gradient-to-br from-emerald-500 to-teal-600' : 'bg-gradient-to-br from-indigo-500 to-purple-600'} text-white keep-white flex items-center justify-center text-sm shrink-0 shadow">
                    <i class="fas ${Number(g.is_official) === 1 ? 'fa-graduation-cap' : 'fa-users'}"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1">
                        <p class="text-xs font-extrabold text-white truncate">${esc(g.name)}</p>
                        ${badge}
                    </div>
                    <p class="text-[10px] text-slate-400 truncate">${esc(g.description || (g.branch + ' Study Room'))}</p>
                </div>
            </button>`;
    }).join('');
}

function renderFriends() {
    const el = document.getElementById('friends_list');
    if (!STATE.friends.length) {
        el.innerHTML = `<div class="p-3 rounded-2xl bg-white/5 text-[11px] text-slate-400 text-center">No friends added yet. Tap <strong>Find Peers</strong> above or click any classmate avatar in chat to send a Friend Request!</div>`;
        return;
    }
    el.innerHTML = STATE.friends.map(f => {
        const active = STATE.activeRoom.type === 'dm' && Number(STATE.activeRoom.id) === Number(f.id);
        const badge = Number(f.unread_count || 0) > 0 && !active
            ? `<span class="px-1.5 py-0.5 rounded-full bg-emerald-500 text-white keep-white text-[9px] font-black ml-1">${f.unread_count}</span>`
            : '';
        return `
            <button type="button" onclick="selectFriend(${f.id}, true)"
                class="w-full text-left flex items-center gap-2.5 p-2.5 rounded-2xl transition ${active ? 'bg-gradient-to-r from-sky-500/25 to-indigo-500/25 border border-cyan-400/40' : 'hover:bg-white/5 border border-transparent'}">
                ${avatarHtml(f.name, f.avatar_url, 'w-10 h-10', f.is_online)}
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1">
                        <p class="text-xs font-extrabold text-white truncate">${esc(f.name)}</p>
                        <div class="flex items-center shrink-0">
                            <span class="text-[9px] font-bold ${f.is_online ? 'text-emerald-400' : 'text-slate-400'}">${esc(f.last_seen_label)}</span>
                            ${badge}
                        </div>
                    </div>
                    <p class="text-[10px] text-slate-400 truncate">${esc(f.branch || 'BEU')} &bull; Sem ${f.semester || '?'}</p>
                </div>
            </button>`;
    }).join('');
}

function openMobileChat() {
    if (window.innerWidth < 768) {
        document.getElementById('chat_sidebar').classList.add('hidden');
        document.getElementById('chat_main').classList.remove('hidden');
        document.getElementById('chat_main').classList.add('flex');
    }
}

function showMobileSidebar() {
    document.getElementById('chat_main').classList.add('hidden');
    document.getElementById('chat_main').classList.remove('flex');
    document.getElementById('chat_sidebar').classList.remove('hidden');
}

function selectGroup(gid, switchMobile = true) {
    const g = STATE.groups.find(x => Number(x.id) === Number(gid));
    if (!g) return;
    g.unread_count = 0;
    STATE.activeRoom = {
        type: 'group',
        id: Number(g.id),
        title: g.name,
        sub: `${g.member_count || 0} members • ${g.description || 'Study Group'}`,
        is_official: Number(g.is_official || 0),
        peer: null
    };
    MESSAGES = [];
    LAST_MSG_ID = 0;
    clearComposerContext();
    document.getElementById('active_room_title').textContent = g.name;
    document.getElementById('active_room_sub').textContent = STATE.activeRoom.sub;
    document.getElementById('active_room_avatar').innerHTML = `<i class="fas ${Number(g.is_official) === 1 ? 'fa-graduation-cap' : 'fa-users'}"></i>`;
    document.getElementById('group_members_btn').classList.remove('hidden');
    document.getElementById('view_peer_btn').classList.add('hidden');
    renderGroups(); renderFriends();
    if (switchMobile) openMobileChat();
    document.getElementById('messages_feed').innerHTML = '<div class="text-center text-xs text-slate-400 py-14">Loading messages...</div>';
    loadMessages(true);
}

function selectFriend(fid, switchMobile = true) {
    const f = STATE.friends.find(x => Number(x.id) === Number(fid));
    if (!f) return;
    f.unread_count = 0;
    STATE.activeRoom = {
        type: 'dm',
        id: Number(f.id),
        title: f.name,
        sub: `${f.last_seen_label} • ${f.branch || 'BEU'} Sem ${f.semester || '?'}`,
        is_official: 0,
        peer: f
    };
    MESSAGES = [];
    LAST_MSG_ID = 0;
    clearComposerContext();
    document.getElementById('active_room_title').textContent = f.name;
    document.getElementById('active_room_sub').textContent = STATE.activeRoom.sub;
    document.getElementById('active_room_avatar').innerHTML = avatarHtml(f.name, f.avatar_url, 'w-10 h-10', f.is_online);
    document.getElementById('group_members_btn').classList.add('hidden');
    document.getElementById('view_peer_btn').classList.remove('hidden');
    renderGroups(); renderFriends();
    if (switchMobile) openMobileChat();
    document.getElementById('messages_feed').innerHTML = '<div class="text-center text-xs text-slate-400 py-14">Loading direct chat...</div>';
    loadMessages(true);
}

function onActiveHeaderClick() {
    if (STATE.activeRoom.type === 'dm' && STATE.activeRoom.id > 0) openProfileModal(STATE.activeRoom.id);
    else if (STATE.activeRoom.type === 'group' && STATE.activeRoom.id > 0) openGroupMembersModal();
}

async function loadMessages(forceFull = false) {
    if (STATE.activeRoom.id <= 0 || IS_LOADING_MSGS) return;
    IS_LOADING_MSGS = true;
    try {
        const since = forceFull ? 0 : LAST_MSG_ID;
        const param = STATE.activeRoom.type === 'group'
            ? `room_type=group&group_id=${STATE.activeRoom.id}&since_id=${since}`
            : `room_type=dm&peer_id=${STATE.activeRoom.id}&since_id=${since}`;
        const d = await apiFetch(`api/chat_api.php?action=fetch_messages&${param}`);
        if (!d || !d.ok) return;

        if (d.online_count) document.getElementById('online_num').textContent = d.online_count;
        if (d.peer_status) {
            document.getElementById('active_room_sub').textContent = `${d.peer_status.label} • Direct Friend Chat`;
        }

        const feed = document.getElementById('messages_feed');
        const wasNearBottom = (feed.scrollHeight - feed.scrollTop - feed.clientHeight) < 120;

        if (!d.incremental) {
            MESSAGES = d.messages || [];
            LAST_MSG_ID = d.last_id || (MESSAGES.length ? MESSAGES[MESSAGES.length - 1].id : 0);
            PINNED_MSG = d.pinned_message || null;
            renderPinnedBanner();
            renderAllMessages(true);
        } else {
            let changed = false;
            const incoming = d.messages || [];
            for (const nm of incoming) {
                if (!MESSAGES.some(m => m.id === nm.id)) {
                    MESSAGES.push(nm);
                    changed = true;
                }
            }
            if (d.last_id && d.last_id > LAST_MSG_ID) LAST_MSG_ID = d.last_id;
            const updates = d.updates || [];
            for (const up of updates) {
                const target = MESSAGES.find(m => m.id === up.id);
                if (target) {
                    if (target.body !== up.body || target.edited_at !== up.edited_at || JSON.stringify(target.reactions || []) !== JSON.stringify(up.reactions || [])) {
                        target.body = up.body;
                        target.edited_at = up.edited_at;
                        target.reactions = up.reactions || [];
                        changed = true;
                    }
                }
            }
            if (changed) renderAllMessages(wasNearBottom);
        }
    } catch (e) {
    } finally {
        IS_LOADING_MSGS = false;
    }
}

function toggleThemeMenu() {
    document.getElementById('theme_picker_menu')?.classList.toggle('hidden');
}

function setChatTheme(key) {
    if (!CHAT_THEMES[key]) key = 'aurora';
    CURRENT_THEME = key;
    try { localStorage.setItem('beu_chat_theme', key); } catch(e) {}
    applyChatTheme();
    document.getElementById('theme_picker_menu')?.classList.add('hidden');
}

function applyChatTheme() {
    const t = CHAT_THEMES[CURRENT_THEME] || CHAT_THEMES.aurora;
    const feed = document.getElementById('messages_feed');
    if (feed) feed.setAttribute('style', t.feed);
    renderAllMessages(false);
}

function toggleInChatSearch(forceClose = false) {
    const bar = document.getElementById('inchat_search_bar');
    const inp = document.getElementById('inchat_search_input');
    if (forceClose || !bar.classList.contains('hidden')) {
        bar.classList.add('hidden');
        SEARCH_FILTER = '';
        if (inp) inp.value = '';
        renderAllMessages(false);
    } else {
        bar.classList.remove('hidden');
        inp?.focus();
    }
}

function filterVisibleMessages(val) {
    SEARCH_FILTER = (val || '').trim().toLowerCase();
    renderAllMessages(false);
}

function renderPinnedBanner() {
    const el = document.getElementById('pinned_msg_banner');
    if (!PINNED_MSG) { el.classList.add('hidden'); return; }
    document.getElementById('pinned_sender').textContent = PINNED_MSG.sender_name || 'Admin';
    document.getElementById('pinned_preview').textContent = PINNED_MSG.preview || '';
    el.classList.remove('hidden');
}

function scrollToPinnedMsg() {
    if (PINNED_MSG && PINNED_MSG.id) scrollToMsg(PINNED_MSG.id);
}

async function pinMessage(mid) {
    if (STATE.activeRoom.type !== 'group') return;
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'pin_message');
    fd.append('group_id', STATE.activeRoom.id);
    fd.append('message_id', mid);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) {
        const m = MESSAGES.find(x => x.id === mid);
        PINNED_MSG = m ? { id: mid, sender_name: m.sender_name || MY_NAME, preview: (m.body || m.attachment_name || '').slice(0, 120) } : null;
        renderPinnedBanner();
        showToast('Message pinned to room!', 'success');
    } else {
        showToast((d && d.error) || 'Only group creator or Admin can pin.', 'error');
    }
}

async function unpinCurrentMessage() {
    if (STATE.activeRoom.type !== 'group') return;
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'pin_message');
    fd.append('group_id', STATE.activeRoom.id);
    fd.append('message_id', 0);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) { PINNED_MSG = null; renderPinnedBanner(); }
}

function toggleComposerEmoji() {
    document.getElementById('composer_emoji_popover')?.classList.toggle('hidden');
}

function insertComposerText(txt) {
    const inp = document.getElementById('chat_msg_input');
    inp.value = (inp.value || '') + txt;
    inp.focus();
}

function onFeedScroll() {
    const feed = document.getElementById('messages_feed');
    const btn = document.getElementById('scroll_bottom_btn');
    if (!feed || !btn) return;
    const dist = feed.scrollHeight - feed.scrollTop - feed.clientHeight;
    if (dist > 180) btn.classList.remove('hidden');
    else btn.classList.add('hidden');
}

function scrollFeedToBottom() {
    const feed = document.getElementById('messages_feed');
    if (feed) feed.scrollTo({ top: feed.scrollHeight, behavior: 'smooth' });
}

function toggleReactDock(mid) {
    OPEN_REACT_BAR_ID = (OPEN_REACT_BAR_ID === mid) ? 0 : mid;
    renderAllMessages(false);
}

function copyMessageText(mid) {
    const m = MESSAGES.find(x => x.id === mid);
    if (!m || !m.body) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(m.body).then(() => showToast('Copied!', 'info')).catch(() => {});
    }
}

function renderMessageBubbleHtml(m) {
    let attHtml = '';
    if (m.file_url) {
        if (m.msg_type === 'image') {
            attHtml = `<a href="${esc(m.file_url)}" target="_blank" rel="noopener noreferrer" class="block mt-1.5 rounded-xl overflow-hidden border border-white/15 max-w-[230px]">
                <img src="${esc(m.file_url)}" alt="${esc(m.attachment_name)}" class="max-h-48 w-full object-cover">
            </a>`;
        } else {
            const driveTag = m.is_external ? `<span class="text-[9px] text-emerald-300 font-black">Google Drive</span>` : `<span class="text-[9px] opacity-75">View / Download</span>`;
            attHtml = `<a href="${esc(m.file_url)}" target="_blank" rel="noopener noreferrer" class="mt-1.5 flex items-center gap-2 px-3 py-2 rounded-xl bg-black/25 border border-white/15 text-xs font-bold hover:bg-black/40 transition">
                <i class="fas fa-file-pdf text-rose-300 text-base shrink-0"></i>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-white">${esc(m.attachment_name || 'Document')}</p>
                    ${driveTag}
                </div>
                <i class="fas fa-external-link-alt text-[10px] opacity-75 shrink-0"></i>
            </a>`;
        }
    }

    const quoteHtml = m.reply_preview
        ? `<div onclick="scrollToMsg(${m.reply_to_id})" class="mb-1.5 px-2.5 py-1.5 rounded-xl bg-black/20 border-l-2 border-cyan-300 text-[11px] opacity-90 cursor-pointer truncate">${esc(m.reply_preview)}</div>`
        : '';

    const reacts = (m.reactions || []).map(r => `
        <button type="button" onclick="reactMessage(${m.id}, '${r.emoji}')"
            class="px-2.5 py-1 rounded-full text-sm sm:text-base font-extrabold border shadow-sm transition hover:scale-110 active:scale-95 flex items-center gap-1 ${r.mine ? 'bg-cyan-500/35 border-cyan-300/70 text-white' : 'bg-white/10 border-white/20 text-slate-100 hover:bg-white/20'}">
            <span class="leading-none">${r.emoji}</span>
            <span class="text-[11px] font-black">${r.count}</span>
        </button>
    `).join('');

    const emojiQuick = REACTION_EMOJIS.map(e =>
        `<button type="button" onclick="OPEN_REACT_BAR_ID=0; reactMessage(${m.id}, '${e}')" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/25 hover:scale-125 transition flex items-center justify-center text-lg">${e}</button>`
    ).join('');

    const mineGrad = (CHAT_THEMES[CURRENT_THEME] || CHAT_THEMES.aurora).mine;
    const canEdit = m.is_mine && m.body && m.body.trim() !== '' && !m.pending;
    const dockOpen = Number(OPEN_REACT_BAR_ID) === Number(m.id);

    return `
    <div id="msg_row_${m.id}" class="flex items-end gap-2 ${m.is_mine ? 'justify-end' : 'justify-start'} group ${m.pending ? 'opacity-75' : ''}">
        ${!m.is_mine ? `<div class="cursor-pointer shrink-0" onclick="openProfileModal(${m.sender_id})">${avatarHtml(m.sender_name, m.avatar_url, 'w-8 h-8', m.sender_online)}</div>` : ''}
        <div class="max-w-[85%] sm:max-w-[68%] flex flex-col ${m.is_mine ? 'items-end' : 'items-start'}">
            <div class="rounded-2xl px-3.5 py-2.5 shadow-md ${m.is_mine ? 'bg-gradient-to-br ' + mineGrad + ' text-white keep-white rounded-br-sm' : 'glass-panel border border-white/15 text-slate-100 rounded-bl-sm'}">
                ${!m.is_mine ? `
                    <button type="button" onclick="openProfileModal(${m.sender_id})" class="flex items-center gap-1.5 mb-0.5 text-left hover:underline">
                        <span class="text-[11px] font-black text-cyan-300">${esc(m.sender_name)}</span>
                        <span class="text-[9px] font-bold text-slate-400">${esc(m.sender_tag)}</span>
                    </button>` : ''}
                ${quoteHtml}
                ${m.body ? `<p class="text-[13.5px] leading-relaxed whitespace-pre-wrap break-words">${esc(m.body)}</p>` : ''}
                ${attHtml}
                <div class="flex items-center justify-end gap-2 mt-1 text-[9px] ${m.is_mine ? 'text-white/75' : 'text-slate-400'}">
                    ${m.edited_at ? '<span>edited</span>' : ''}
                    <span>${m.pending ? '<i class="far fa-clock"></i> sending' : esc(m.time)}</span>
                </div>
            </div>
            ${reacts ? `<div class="flex flex-wrap gap-1.5 mt-1.5 px-0.5">${reacts}</div>` : ''}
            ${dockOpen ? `<div class="flex flex-wrap gap-1.5 mt-1.5 p-2 rounded-2xl glass-panel-strong border border-cyan-400/35 shadow-xl max-w-[290px]">${emojiQuick}</div>` : ''}
            ${!m.pending ? `
            <div class="${dockOpen ? 'flex' : 'flex sm:opacity-0 sm:group-hover:opacity-100 transition-opacity'} items-center gap-1 mt-1 px-2 py-0.5 rounded-full glass-panel border border-white/10 text-[10px]">
                <button type="button" onclick="toggleReactDock(${m.id})" class="text-amber-300 hover:scale-110 font-bold px-1.5 py-0.5 text-xs" title="React">😊+</button>
                <button type="button" onclick="startReply(${m.id})" class="text-cyan-300 hover:text-white font-bold px-1"><i class="fas fa-reply"></i> Reply</button>
                ${m.body ? `<button type="button" onclick="copyMessageText(${m.id})" class="text-slate-300 hover:text-white font-bold px-1">Copy</button>` : ''}
                ${STATE.activeRoom.type === 'group' ? `<button type="button" onclick="pinMessage(${m.id})" class="text-indigo-300 hover:text-white font-bold px-1">Pin</button>` : ''}
                ${canEdit ? `<button type="button" onclick="startEditMessage(${m.id})" class="text-amber-300 hover:text-white font-bold px-1">Edit</button>` : ''}
                ${m.is_mine
                    ? `<button type="button" onclick="deleteMessage(${m.id})" class="text-rose-400 hover:text-rose-300 font-bold px-1">Delete</button>`
                    : `<button type="button" onclick="reportMessage(${m.id})" class="text-amber-400 hover:text-amber-300 font-bold px-1">Report</button>
                       <button type="button" onclick="blockChatUser(${m.sender_id}, '${esc(m.sender_name).replace(/'/g, '')}')" class="text-rose-400 hover:text-rose-300 font-bold px-1">Block</button>`}
            </div>` : ''}
        </div>
    </div>`;
}

function renderAllMessages(scrollBottom = false) {
    const feed = document.getElementById('messages_feed');
    const list = SEARCH_FILTER
        ? MESSAGES.filter(m => (m.body || '').toLowerCase().includes(SEARCH_FILTER) || (m.sender_name || '').toLowerCase().includes(SEARCH_FILTER))
        : MESSAGES;
    if (!list.length) {
        feed.innerHTML = `<div class="text-center py-16 space-y-2">
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/15 text-emerald-300 flex items-center justify-center mx-auto text-xl"><i class="fas fa-comments"></i></div>
            <p class="text-xs font-bold text-slate-300">${SEARCH_FILTER ? 'No messages match "' + esc(SEARCH_FILTER) + '".' : 'Say hello! Start a helpful BEU study discussion.'}</p>
        </div>`;
        return;
    }
    feed.innerHTML = list.map(renderMessageBubbleHtml).join('');
    if (scrollBottom) feed.scrollTop = feed.scrollHeight;
}

function scrollToMsg(mid) {
    const el = document.getElementById('msg_row_' + mid);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.classList.add('ring-2', 'ring-cyan-400', 'rounded-2xl');
        setTimeout(() => el.classList.remove('ring-2', 'ring-cyan-400', 'rounded-2xl'), 1400);
    }
}

function startReply(mid) {
    const m = MESSAGES.find(x => x.id === mid);
    if (!m) return;
    EDITING_MSG = null;
    const snip = (m.body || m.attachment_name || 'Attachment').slice(0, 90);
    REPLY_TO = { id: m.id, preview: `${m.sender_name}: ${snip}` };
    document.getElementById('composer_ctx_label').textContent = `Replying to ${m.sender_name}`;
    document.getElementById('composer_ctx_text').textContent = snip;
    document.getElementById('composer_context_strip').classList.remove('hidden');
    document.getElementById('chat_send_label').textContent = 'Reply';
    document.getElementById('chat_msg_input').focus();
}

function startEditMessage(mid) {
    const m = MESSAGES.find(x => x.id === mid && x.is_mine);
    if (!m) return;
    REPLY_TO = null;
    EDITING_MSG = { id: m.id, body: m.body || '' };
    document.getElementById('composer_ctx_label').textContent = 'Editing your message';
    document.getElementById('composer_ctx_text').textContent = m.body || '';
    document.getElementById('composer_context_strip').classList.remove('hidden');
    document.getElementById('chat_msg_input').value = m.body || '';
    document.getElementById('chat_send_label').textContent = 'Save';
    document.getElementById('chat_msg_input').focus();
}

function clearComposerContext() {
    REPLY_TO = null;
    EDITING_MSG = null;
    document.getElementById('composer_context_strip').classList.add('hidden');
    document.getElementById('chat_send_label').textContent = 'Send';
}

function onFileSelected(inp) {
    const f = inp.files && inp.files[0];
    if (!f) { clearAttachment(); return; }
    if (/\.(mp4|mov|mkv|avi|webm|flv|wmv|3gp|m4v|mpeg)$/i.test(f.name) || (f.type && f.type.startsWith('video/'))) {
        showToast('Video uploads are strictly disabled in Chat. Share small PDFs or images only.', 'error');
        inp.value = '';
        return;
    }
    document.getElementById('att_preview_name').textContent = `📎 ${f.name} (${Math.round(f.size / 1024)} KB)`;
    document.getElementById('att_preview_chip').classList.remove('hidden');
    document.getElementById('att_preview_chip').classList.add('flex');
}

function clearAttachment() {
    document.getElementById('chat_file_input').value = '';
    document.getElementById('att_preview_chip').classList.add('hidden');
    document.getElementById('att_preview_chip').classList.remove('flex');
}

async function sendChatMessage(e) {
    e.preventDefault();
    if (STATE.activeRoom.id <= 0) return;
    const inp = document.getElementById('chat_msg_input');
    const fileInp = document.getElementById('chat_file_input');
    const body = inp.value.trim();

    if (EDITING_MSG) {
        if (!body) return;
        const fd = new FormData();
        fd.append('csrf_token', CHAT_CSRF);
        fd.append('action', 'edit_message');
        fd.append('message_id', EDITING_MSG.id);
        fd.append('body', body);
        const btn = document.getElementById('chat_send_btn');
        btn.disabled = true;
        try {
            const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
            if (d && d.ok) {
                const target = MESSAGES.find(m => m.id === EDITING_MSG.id);
                if (target) { target.body = d.body; target.edited_at = d.edited_at; }
                inp.value = '';
                clearComposerContext();
                renderAllMessages(false);
            } else if (d && d.error) {
                showToast(d.error, 'error');
            }
        } finally { btn.disabled = false; }
        return;
    }

    if (!body && (!fileInp.files || !fileInp.files.length)) return;

    const btn = document.getElementById('chat_send_btn');
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'send_message');
    fd.append('room_type', STATE.activeRoom.type);
    if (STATE.activeRoom.type === 'group') fd.append('group_id', STATE.activeRoom.id);
    else fd.append('recipient_id', STATE.activeRoom.id);
    fd.append('body', body);
    const savedReply = REPLY_TO ? Object.assign({}, REPLY_TO) : null;
    if (savedReply) fd.append('reply_to_id', savedReply.id);
    const hasFile = !!(fileInp.files && fileInp.files[0]);
    if (hasFile) fd.append('attachment', fileInp.files[0]);

    // 0ms Optimistic Render for instant real-time chat feel
    let tempId = 'tmp_' + Date.now();
    if (!hasFile) {
        MESSAGES.push({
            id: tempId,
            pending: true,
            is_mine: true,
            sender_id: MY_UID,
            sender_name: MY_NAME,
            body: body,
            reply_to_id: savedReply ? savedReply.id : 0,
            reply_preview: savedReply ? savedReply.preview : '',
            reactions: [],
            time: 'now'
        });
        inp.value = '';
        clearComposerContext();
        document.getElementById('composer_emoji_popover')?.classList.add('hidden');
        renderAllMessages(true);
    } else {
        btn.disabled = true;
    }

    try {
        const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
        MESSAGES = MESSAGES.filter(m => m.id !== tempId);
        if (!d || !d.ok) {
            if (!hasFile && !inp.value) inp.value = body;
            showToast((d && d.error) || 'Could not send message.', 'error');
            renderAllMessages(false);
        } else {
            if (hasFile) { inp.value = ''; clearAttachment(); clearComposerContext(); }
            if (d.message) {
                if (!MESSAGES.some(m => m.id === d.message.id)) MESSAGES.push(d.message);
                LAST_MSG_ID = Math.max(LAST_MSG_ID, d.message.id);
                renderAllMessages(true);
            } else {
                await loadMessages(false);
            }
        }
    } catch (err) {
        MESSAGES = MESSAGES.filter(m => m.id !== tempId);
        if (!hasFile && !inp.value) inp.value = body;
        renderAllMessages(false);
        showToast('Network error while sending.', 'error');
    } finally {
        btn.disabled = false;
    }
}

async function reactMessage(mid, emoji) {
    // 0ms Optimistic Reaction Toggle
    const target = MESSAGES.find(m => m.id === mid);
    if (target) {
        const list = Array.isArray(target.reactions) ? target.reactions.map(r => Object.assign({}, r)) : [];
        const ex = list.find(r => r.emoji === emoji);
        if (ex) {
            if (ex.mine) {
                ex.mine = false;
                ex.count = Math.max(0, ex.count - 1);
            } else {
                ex.mine = true;
                ex.count += 1;
            }
        } else {
            list.push({ emoji, count: 1, mine: true });
        }
        target.reactions = list.filter(r => r.count > 0);
        renderAllMessages(false);
    }

    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'react_message');
    fd.append('message_id', mid);
    fd.append('emoji', emoji);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok && target) {
        target.reactions = d.reactions || [];
        renderAllMessages(false);
    }
}

async function deleteMessage(mid) {
    const prev = MESSAGES.slice();
    MESSAGES = MESSAGES.filter(m => m.id !== mid);
    renderAllMessages(false);
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'delete_message');
    fd.append('message_id', mid);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (!d || !d.ok) {
        MESSAGES = prev;
        renderAllMessages(false);
    }
}

async function reportMessage(mid) {
    const reason = prompt('Reason for reporting this message to Admin:');
    if (!reason) return;
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'report_message');
    fd.append('message_id', mid);
    fd.append('reason', reason);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) showToast(d.message, 'success');
}

function debouncedSearchPeers(q) {
    clearTimeout(SEARCH_DEBOUNCE);
    const clr = document.getElementById('clear_search_btn');
    if (q.trim() === '') {
        clr.classList.add('hidden');
        document.getElementById('search_results_wrap').classList.add('hidden');
        return;
    }
    clr.classList.remove('hidden');
    SEARCH_DEBOUNCE = setTimeout(() => runPeerSearch(q.trim()), 260);
}

function browseAllClassmates() {
    document.getElementById('peer_search_input').focus();
    runPeerSearch('');
}

function clearPeerSearch() {
    document.getElementById('peer_search_input').value = '';
    document.getElementById('clear_search_btn').classList.add('hidden');
    document.getElementById('search_results_wrap').classList.add('hidden');
}

async function runPeerSearch(q) {
    const wrap = document.getElementById('search_results_wrap');
    const el = document.getElementById('search_results_list');
    wrap.classList.remove('hidden');
    el.innerHTML = '<p class="text-[11px] text-slate-400 px-1">Searching...</p>';
    const d = await apiFetch('api/chat_api.php?action=discover_users&q=' + encodeURIComponent(q));
    if (!d || !d.ok) return;
    if (!d.users.length) {
        el.innerHTML = '<p class="text-[11px] text-slate-400 px-1">No classmates matched.</p>';
        return;
    }
    el.innerHTML = d.users.map(u => {
        let btn = `<button type="button" onclick="sendFriendReq(${u.id})" class="px-2.5 py-1 rounded-lg bg-sky-600 text-white keep-white text-[10px] font-black shrink-0">+ Add</button>`;
        if (u.relation === 'accepted') btn = `<button type="button" onclick="selectFriend(${u.id}, true)" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white keep-white text-[10px] font-black shrink-0">Message</button>`;
        else if (u.relation === 'outgoing') btn = `<span class="text-[10px] font-bold text-amber-300 shrink-0">Sent</span>`;
        else if (u.relation === 'pending') btn = `<button type="button" onclick="respondFriend(${u.id}, 'accept')" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white keep-white text-[10px] font-black shrink-0">Accept</button>`;

        return `<div class="flex items-center justify-between gap-2 p-2 rounded-2xl bg-white/5 border border-white/10">
            <div class="flex items-center gap-2 min-w-0 cursor-pointer" onclick="openProfileModal(${u.id})">
                ${avatarHtml(u.name, u.avatar_url, 'w-8 h-8', u.is_online)}
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-white truncate">${esc(u.name)}</p>
                    <p class="text-[10px] text-slate-400 truncate">${esc(u.branch || 'BEU')} &bull; ${esc(u.college_name || 'BEU College')}</p>
                </div>
            </div>
            ${btn}
        </div>`;
    }).join('');
}

async function openProfileModal(uid) {
    const modal = document.getElementById('profile_modal');
    modal.classList.remove('hidden');
    document.getElementById('pm_name').textContent = 'Loading...';
    document.getElementById('pm_details').innerHTML = '';
    document.getElementById('pm_actions').innerHTML = '';

    const d = await apiFetch('api/chat_api.php?action=get_user_profile&user_id=' + uid);
    if (!d || !d.ok) { closeProfileModal(); return; }
    const p = d.profile;
    document.getElementById('pm_avatar').innerHTML = p.avatar_url
        ? `<img src="${esc(p.avatar_url)}" class="w-full h-full object-cover">`
        : esc((p.name || 'S').charAt(0).toUpperCase());
    document.getElementById('pm_name').textContent = p.name;
    document.getElementById('pm_branch').textContent = `${p.branch || 'BEU'} • Sem ${p.semester || '?'}`;
    document.getElementById('pm_status').innerHTML = p.is_online
        ? '<span class="w-2 h-2 rounded-full bg-emerald-400 inline-block"></span> Online now'
        : `<span class="text-slate-400">Last seen: ${esc(p.last_seen_label)}</span>`;

    let rows = [];
    if (p.college_name) rows.push(`<div><span class="text-slate-400 font-bold">College:</span> <span class="text-white font-semibold">${esc(p.college_name)}</span></div>`);
    if (p.bio) rows.push(`<div><span class="text-slate-400 font-bold">Bio:</span> <span class="text-slate-200">${esc(p.bio)}</span></div>`);
    if (p.reg_no) rows.push(`<div><span class="text-slate-400 font-bold">Reg No:</span> <span class="text-cyan-300 font-mono">${esc(p.reg_no)}</span></div>`);
    if (p.email) rows.push(`<div><span class="text-slate-400 font-bold">Email:</span> <span class="text-slate-200">${esc(p.email)}</span></div>`);
    if (p.phone) rows.push(`<div><span class="text-slate-400 font-bold">Phone:</span> <span class="text-slate-200">${esc(p.phone)}</span></div>`);
    if (!p.email && !p.phone && uid !== MY_UID) {
        rows.push(`<p class="text-[10px] text-slate-400 italic"><i class="fas fa-lock mr-1"></i> Contact info hidden per student's privacy settings.</p>`);
    }
    document.getElementById('pm_details').innerHTML = rows.join('');

    const act = document.getElementById('pm_actions');
    if (uid === MY_UID) {
        act.innerHTML = `<a href="profile.php" class="flex-1 btn-glow py-2.5 rounded-xl text-xs font-black text-center">Edit My Profile & Privacy</a>`;
    } else if (p.relation === 'blocked') {
        act.innerHTML = `<button type="button" onclick="unblockChatUser(${p.id})" class="flex-1 py-2.5 rounded-xl bg-amber-500/20 text-amber-200 text-xs font-black">Unblock Student</button>`;
    } else if (p.relation === 'accepted') {
        act.innerHTML = `
            <button type="button" onclick="closeProfileModal(); selectFriend(${p.id}, true)" class="flex-1 btn-glow py-2.5 rounded-xl text-xs font-black"><i class="fas fa-comment-dots mr-1"></i> Message</button>
            <button type="button" onclick="respondFriend(${p.id}, 'remove')" class="px-3 py-2.5 rounded-xl bg-white/10 text-slate-200 text-xs font-black">Unfriend</button>
            <button type="button" onclick="blockChatUser(${p.id}, '${esc(p.name).replace(/'/g, '')}')" class="px-3 py-2.5 rounded-xl bg-rose-500/20 text-rose-300 text-xs font-black">Block</button>`;
    } else if (p.relation === 'outgoing') {
        act.innerHTML = `<span class="flex-1 py-2.5 rounded-xl bg-amber-500/15 text-amber-300 text-xs font-black text-center">Request Sent</span>
            <button type="button" onclick="blockChatUser(${p.id}, '${esc(p.name).replace(/'/g, '')}')" class="px-3 py-2.5 rounded-xl bg-rose-500/20 text-rose-300 text-xs font-black">Block</button>`;
    } else if (p.relation === 'pending') {
        act.innerHTML = `<button type="button" onclick="respondFriend(${p.id}, 'accept')" class="flex-1 btn-glow py-2.5 rounded-xl text-xs font-black">Accept</button>
            <button type="button" onclick="blockChatUser(${p.id}, '${esc(p.name).replace(/'/g, '')}')" class="px-3 py-2.5 rounded-xl bg-rose-500/20 text-rose-300 text-xs font-black">Block</button>`;
    } else {
        act.innerHTML = `<button type="button" onclick="sendFriendReq(${p.id})" class="flex-1 btn-glow py-2.5 rounded-xl text-xs font-black"><i class="fas fa-user-plus mr-1"></i> Add Friend</button>
            <button type="button" onclick="blockChatUser(${p.id}, '${esc(p.name).replace(/'/g, '')}')" class="px-3 py-2.5 rounded-xl bg-rose-500/20 text-rose-300 text-xs font-black">Block</button>`;
    }
}

async function blockChatUser(targetId, targetName = 'this user') {
    if (!confirm('Block ' + targetName + '? Their messages will be hidden immediately.')) return;
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'block_user');
    fd.append('target_id', targetId);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) {
        MESSAGES = MESSAGES.filter(m => Number(m.sender_id) !== Number(targetId));
        renderAllMessages(false);
        showToast(d.message || 'User blocked.', 'info');
        closeProfileModal();
        loadInitState();
    }
}

async function unblockChatUser(targetId) {
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'unblock_user');
    fd.append('target_id', targetId);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) {
        showToast('User unblocked.', 'info');
        closeProfileModal();
        loadInitState();
        loadMessages(true);
    }
}
function closeProfileModal() { document.getElementById('profile_modal').classList.add('hidden'); }

async function sendFriendReq(targetId) {
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'friend_request');
    fd.append('target_id', targetId);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) {
        showToast(d.message, 'success');
        closeProfileModal();
        loadInitState();
    }
}

async function respondFriend(targetId, decision) {
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'friend_respond');
    fd.append('target_id', targetId);
    fd.append('decision', decision);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) {
        showToast(decision === 'accept' ? 'Friend request accepted!' : (decision === 'remove' ? 'Removed friend.' : 'Declined.'), 'info');
        closeProfileModal();
        loadInitState();
    }
}

function openCreateGroupModal() { document.getElementById('create_group_modal').classList.remove('hidden'); }
function closeCreateGroupModal() { document.getElementById('create_group_modal').classList.add('hidden'); }

async function submitCreateGroup(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'create_group');
    fd.append('name', document.getElementById('cg_name').value);
    fd.append('description', document.getElementById('cg_desc').value);
    fd.append('branch', document.getElementById('cg_branch').value);
    fd.append('semester', document.getElementById('cg_sem').value);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) {
        showToast(d.message, 'success');
        closeCreateGroupModal();
        await loadInitState();
        if (d.status === 'approved') selectGroup(d.group_id, true);
    } else {
        showToast((d && d.error) || 'Failed to create group', 'error');
    }
}

async function openGroupMembersModal() {
    if (STATE.activeRoom.type !== 'group' || STATE.activeRoom.id <= 0) return;
    document.getElementById('group_members_modal').classList.remove('hidden');
    document.getElementById('gm_title').textContent = STATE.activeRoom.title + ' • Members';
    const leaveBtn = document.getElementById('gm_leave_btn');
    if (STATE.activeRoom.is_official === 1) leaveBtn.classList.add('hidden');
    else leaveBtn.classList.remove('hidden');

    const d = await apiFetch('api/chat_api.php?action=group_members&group_id=' + STATE.activeRoom.id);
    if (!d || !d.ok) return;

    const invBox = document.getElementById('gm_invite_list');
    const memberIds = new Set((d.members || []).map(x => x.id));
    const invitable = STATE.friends.filter(f => !memberIds.has(f.id));
    invBox.innerHTML = invitable.length
        ? invitable.map(f => `<button type="button" onclick="inviteToCurrentGroup(${f.id})" class="px-2.5 py-1 rounded-xl bg-emerald-500/20 text-emerald-300 text-[10px] font-black">+ ${esc(f.name.split(' ')[0])}</button>`).join('')
        : `<span class="text-[10px] text-slate-400">All accepted friends are already in or can join freely.</span>`;

    document.getElementById('gm_members_list').innerHTML = (d.members || []).length
        ? d.members.map(m => `
            <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-white/5 cursor-pointer hover:bg-white/10" onclick="closeGroupMembersModal(); openProfileModal(${m.id})">
                <div class="flex items-center gap-2 min-w-0">
                    ${avatarHtml(m.name, m.avatar_url, 'w-8 h-8', m.is_online)}
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-white truncate">${esc(m.name)}</p>
                        <p class="text-[10px] text-slate-400 truncate">${esc(m.branch || 'BEU')} Sem ${m.semester || '?'} &bull; ${esc(m.last_seen_label)}</p>
                    </div>
                </div>
                <span class="text-[9px] font-black uppercase text-cyan-300">${esc(m.role)}</span>
            </div>`).join('')
        : '<p class="text-xs text-slate-400 text-center py-4">Send the first message to appear in this room\'s active member roster.</p>';
}
function closeGroupMembersModal() { document.getElementById('group_members_modal').classList.add('hidden'); }

async function inviteToCurrentGroup(peerId) {
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'invite_to_group');
    fd.append('group_id', STATE.activeRoom.id);
    fd.append('peer_id', peerId);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) { showToast(d.message, 'success'); openGroupMembersModal(); }
}

async function leaveCurrentGroup() {
    if (STATE.activeRoom.type !== 'group' || STATE.activeRoom.id <= 0) return;
    const fd = new FormData();
    fd.append('csrf_token', CHAT_CSRF);
    fd.append('action', 'leave_group');
    fd.append('group_id', STATE.activeRoom.id);
    const d = await apiFetch('api/chat_api.php', { method: 'POST', body: fd });
    if (d && d.ok) {
        showToast('Left group.', 'info');
        closeGroupMembersModal();
        STATE.activeRoom.id = 0;
        await loadInitState(true);
    }
}

function startPollingLoops() {
    stopPollingLoops();
    MSG_POLL_TIMER = setInterval(() => {
        if (!document.hidden && STATE.activeRoom.id > 0) loadMessages(false);
    }, 4000);
    STATE_POLL_TIMER = setInterval(() => {
        if (!document.hidden) loadInitState(false);
    }, 35000);
}

function stopPollingLoops() {
    if (MSG_POLL_TIMER) { clearInterval(MSG_POLL_TIMER); MSG_POLL_TIMER = null; }
    if (STATE_POLL_TIMER) { clearInterval(STATE_POLL_TIMER); STATE_POLL_TIMER = null; }
}

document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
        loadMessages(false);
    }
});

document.addEventListener('DOMContentLoaded', () => {
    applyChatTheme();
    loadInitState(true);
    startPollingLoops();
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

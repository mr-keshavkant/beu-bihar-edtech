<?php
// /chat.php — Full WhatsApp-Style BEU Connect: Online Status Bar, Clickable Privacy Profiles,
// Friend Approvals/Search, Custom Groups + Member Invite, Small Docs Only & NSFW/Video Blocked
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/chat_helper.php';

ensure_chat_schema($db);
seed_default_branch_rooms($db);

$page_title = 'BEU Connect Chat';
require_once __DIR__ . '/common/header.php';

$cfg = get_chat_admin_settings($db);
$chat_enabled = ($cfg['chat_enabled'] ?? '1') === '1';

$me = [];
$chat_uid = intval($user_id ?? 0);
if ($chat_uid <= 0 && is_admin_logged_in()) {
    $adm_row = $db->query("SELECT id FROM users WHERE email = 'admin@beubihar.org.in' LIMIT 1")->fetch();
    if ($adm_row) {
        $chat_uid = (int)$adm_row['id'];
    } else {
        try {
            $db->prepare("INSERT INTO users (name, phone, email, password, branch, semester, college_name, bio, profile_completed, profile_approved, email_verified) VALUES ('BEU Admin Mentor', '9999999999', 'admin@beubihar.org.in', ?, 'CSE', 1, 'BEU Patna Admin', 'Official Admin & Mentor', 1, 1, 1)")
               ->execute([password_hash('AdminChat#' . bin2hex(random_bytes(6)), PASSWORD_DEFAULT)]);
            $chat_uid = (int)$db->lastInsertId();
        } catch (Exception $e) {}
    }
}
if ($chat_uid > 0) {
    $st = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $st->execute([$chat_uid]);
    $me = $st->fetch() ?: [];
}
$profile_done = user_has_complete_profile($me);
$profile_approved = $profile_done && ((($cfg['chat_require_profile_approval'] ?? '0') !== '1') || intval($me['profile_approved'] ?? 0) === 1);
$is_banned = intval($me['chat_banned'] ?? 0) === 1;
?>

<div class="w-full max-w-6xl mx-auto px-2 sm:px-5 pt-3 pb-24 min-w-0">

<?php if (!$chat_enabled): ?>
    <div class="glass-panel-strong rounded-3xl p-8 text-center space-y-3 mt-6">
        <i class="fas fa-comments-slash text-4xl text-amber-400"></i>
        <h1 class="text-lg font-extrabold text-white">BEU Connect Chat Paused</h1>
        <p class="text-xs text-slate-400">Admin has temporarily disabled community chat. Library &amp; Syllabus remain accessible.</p>
        <a href="index.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-black uppercase">Back to Dashboard</a>
    </div>
<?php elseif ($is_banned): ?>
    <div class="glass-panel-strong rounded-3xl p-8 text-center space-y-3 mt-6">
        <i class="fas fa-user-slash text-4xl text-rose-400"></i>
        <h1 class="text-lg font-extrabold text-white">Chat Access Suspended</h1>
        <p class="text-xs text-slate-400">Multiple safety violations were detected on your account. Contact Admin support.</p>
        <a href="help.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-black uppercase">Help Center</a>
    </div>
<?php elseif (!$profile_done || !$profile_approved): ?>
    <div class="glass-panel-strong rounded-3xl p-6 sm:p-8 text-center max-w-lg mx-auto space-y-4 mt-6">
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
        <a href="profile.php" class="inline-block btn-glow px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-wider">
            <i class="fas fa-id-card mr-1.5"></i> <?php echo !$profile_done ? 'Complete Profile Now' : 'View Profile'; ?>
        </a>
    </div>
<?php else: ?>
    <div class="glass-panel-strong rounded-3xl overflow-hidden grid grid-cols-1 md:grid-cols-12 h-[calc(100vh-145px)] min-h-[520px] border border-white/15">
        <!-- LEFT PANE: Online Bar, Incoming Requests, Groups, Friends, Search Peers -->
        <div id="chat_sidebar" class="md:col-span-4 border-r border-white/10 flex flex-col min-h-0">
            <div class="p-3.5 border-b border-white/10 space-y-2.5 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white keep-white flex items-center justify-center text-sm shrink-0">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h1 class="text-xs font-black text-white truncate">BEU Connect</h1>
                                <span id="online_count_pill" class="px-1.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[9px] font-black flex items-center gap-1 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> <span id="online_num">1</span> Online
                                </span>
                            </div>
                            <p class="text-[10px] text-slate-400 truncate">Groups &bull; Friends &bull; Docs Only</p>
                        </div>
                    </div>
                    <?php if (($cfg['chat_allow_groups'] ?? '1') === '1'): ?>
                    <button type="button" onclick="openCreateGroupModal()" class="px-2.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white keep-white text-[10px] font-black uppercase shrink-0 shadow">
                        <i class="fas fa-plus mr-1"></i> Group
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Live Online Peers Horizontal Strip -->
                <div id="online_strip_wrap" class="hidden flex gap-2 overflow-x-auto no-scrollbar pb-0.5"></div>

                <!-- 3 Mode Tabs -->
                <div class="grid grid-cols-3 gap-1 bg-white/5 p-1 rounded-xl text-[10px] font-black uppercase">
                    <button type="button" onclick="switchChatList('groups')" id="cltab_groups" class="py-1.5 rounded-lg bg-cyan-500/20 text-cyan-300">Groups</button>
                    <button type="button" onclick="switchChatList('friends')" id="cltab_friends" class="py-1.5 rounded-lg text-slate-400">Friends <span id="fr_cnt_badge"></span></button>
                    <button type="button" onclick="switchChatList('discover')" id="cltab_discover" class="py-1.5 rounded-lg text-slate-400">Find Peers</button>
                </div>
            </div>

            <div id="incoming_req_box" class="hidden p-2.5 bg-amber-500/15 border-b border-amber-400/25 space-y-1.5 max-h-40 overflow-y-auto shrink-0"></div>
            <div id="list_groups" class="flex-1 overflow-y-auto p-2 space-y-1"></div>
            <div id="list_friends" class="hidden flex-1 overflow-y-auto p-2 space-y-1"></div>
            <div id="list_discover" class="hidden flex-1 overflow-y-auto p-2 space-y-2">
                <div class="flex gap-1.5 px-1">
                    <input type="text" id="peer_search_inp" onkeyup="if(event.key==='Enter')loadDiscoverUsers()" placeholder="Search name, CSE, college..." class="w-full glass-input rounded-xl px-3 py-2 text-xs">
                    <button type="button" onclick="loadDiscoverUsers()" class="btn-glow px-3 rounded-xl text-xs"><i class="fas fa-search"></i></button>
                </div>
                <div id="discover_results" class="space-y-1.5"></div>
            </div>
        </div>

        <!-- RIGHT PANE: Active Chat -->
        <div id="chat_main" class="hidden md:flex md:col-span-8 flex-col min-h-0 bg-slate-950/15">
            <div class="p-3.5 border-b border-white/10 flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0 cursor-pointer" onclick="handleHeaderTap()">
                    <button type="button" onclick="event.stopPropagation(); mobileBackToList()" class="md:hidden w-8 h-8 rounded-xl glass-pill flex items-center justify-center text-slate-300 shrink-0">
                        <i class="fas fa-arrow-left text-xs"></i>
                    </button>
                    <div id="active_avatar" class="w-9 h-9 rounded-xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white keep-white font-black text-sm flex items-center justify-center shrink-0">B</div>
                    <div class="min-w-0">
                        <h2 id="active_title" class="text-xs sm:text-sm font-extrabold text-white truncate">Select a Group or Friend</h2>
                        <p id="active_sub" class="text-[10px] text-slate-400 truncate">Tap header for Info / Members</p>
                    </div>
                </div>
                <button type="button" onclick="handleHeaderTap()" class="px-2.5 py-1 rounded-xl glass-pill text-[10px] font-black uppercase text-cyan-300 shrink-0">
                    <i class="fas fa-info-circle mr-1"></i> Info
                </button>
            </div>

            <div id="msg_stream" class="flex-1 overflow-y-auto p-3 sm:p-4 space-y-2.5"></div>

            <form id="chat_composer" class="p-2.5 sm:p-3 border-t border-white/10 flex items-center gap-2 shrink-0">
                <label class="w-9 h-9 rounded-xl glass-pill flex items-center justify-center text-cyan-300 hover:bg-white/10 cursor-pointer shrink-0" title="Attach small PDF/Doc/Image (No Videos)">
                    <i class="fas fa-paperclip text-sm"></i>
                    <input type="file" id="chat_file_inp" class="hidden" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.webp">
                </label>
                <div class="flex-1 min-w-0">
                    <div id="file_chip" class="hidden text-[10px] font-bold text-emerald-300 mb-1 truncate"></div>
                    <input type="text" id="chat_msg_inp" autocomplete="off" placeholder="Message peers cleanly (Docs & images allowed; videos/NSFW blocked)..." class="w-full glass-input rounded-2xl px-3.5 py-2.5 text-xs">
                </div>
                <button type="submit" class="btn-glow px-4 py-2.5 rounded-2xl text-xs font-black shrink-0"><i class="fas fa-paper-plane"></i></button>
            </form>
        </div>
    </div>

    <!-- Peer Profile Viewer Modal (Privacy-Aware + Friend Actions + Online Dot) -->
    <div id="peer_profile_modal" class="hidden fixed inset-0 z-[85] bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="glass-panel-strong rounded-3xl max-w-sm w-full p-5 space-y-4 shadow-2xl relative">
            <button type="button" onclick="closePeerProfile()" class="absolute top-4 right-4 w-8 h-8 rounded-full glass-pill text-slate-400 hover:text-white flex items-center justify-center text-xs"><i class="fas fa-times"></i></button>
            <div id="pp_body" class="space-y-3"></div>
        </div>
    </div>

    <!-- Group Info & Invite Friends Modal -->
    <div id="group_info_modal" class="hidden fixed inset-0 z-[85] bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="glass-panel-strong rounded-3xl max-w-md w-full p-5 space-y-3.5 shadow-2xl relative max-h-[82vh] flex flex-col">
            <div class="flex items-center justify-between shrink-0">
                <h3 class="text-sm font-black text-white" id="gi_title">Group Members</h3>
                <button type="button" onclick="document.getElementById('group_info_modal').classList.add('hidden')" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
            </div>
            <div id="gi_invite_box" class="space-y-1.5 shrink-0"></div>
            <div id="gi_members" class="flex-1 overflow-y-auto space-y-1.5 pr-1"></div>
        </div>
    </div>

    <!-- Create Group Modal (with optional initial Friend Invite checkboxes) -->
    <div id="group_modal" class="hidden fixed inset-0 z-[85] bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="glass-panel-strong rounded-3xl max-w-sm w-full p-5 space-y-3.5 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black text-white">Create WhatsApp-Style Study Group</h3>
                <button type="button" onclick="closeCreateGroupModal()" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
            </div>
            <form id="create_group_form" class="space-y-3">
                <input type="text" id="cg_name" required minlength="3" placeholder="Group Name (e.g. CSE Sem-3 DSA Squad)" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-bold">
                <textarea id="cg_desc" rows="2" placeholder="Study topic / description..." class="w-full glass-input rounded-xl px-3.5 py-2 text-xs"></textarea>
                <div class="grid grid-cols-2 gap-2">
                    <select id="cg_branch" class="glass-input rounded-xl px-3 py-2 text-xs font-bold">
                        <option value="ALL">All Branches</option>
                        <option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option>
                        <option value="EE">EE</option><option value="ECE">ECE</option><option value="AI/ML">AI/ML</option>
                    </select>
                    <select id="cg_sem" class="glass-input rounded-xl px-3 py-2 text-xs font-bold">
                        <option value="0">All Sems</option>
                        <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>">Sem <?php echo $s; ?></option><?php endfor; ?>
                    </select>
                </div>
                <div id="cg_friend_picks" class="max-h-28 overflow-y-auto space-y-1 text-xs"></div>
                <button type="submit" class="w-full btn-glow py-2.5 rounded-xl text-xs font-black uppercase">Create Group</button>
            </form>
        </div>
    </div>

    <script>
    let state = { roomType: 'group', groupId: 0, peerId: 0, data: null };
    const peerCache = new Map();

    async function loadInitState() {
        const res = await fetch('api/chat_api.php?action=init_state');
        const d = await res.json();
        if (!d.ok) return;
        state.data = d;
        document.getElementById('online_num').textContent = d.online_count || 1;
        document.getElementById('fr_cnt_badge').textContent = (d.friends && d.friends.length) ? '(' + d.friends.length + ')' : '';

        renderOnlineStrip(d.online_peers || []);
        renderGroupsList(d.groups || []);
        renderFriendsList(d.friends || []);
        renderIncoming(d.incoming_requests || []);

        if (state.groupId === 0 && (d.groups || []).length > 0 && window.innerWidth >= 768) {
            openGroupChat(d.groups[0]);
        }
    }

    function renderOnlineStrip(peers) {
        const w = document.getElementById('online_strip_wrap');
        if (!peers.length) { w.classList.add('hidden'); return; }
        w.classList.remove('hidden');
        w.innerHTML = '';
        peers.forEach(p => {
            const b = document.createElement('button');
            b.type = 'button';
            b.onclick = () => viewPeerProfile(p.id);
            b.className = 'shrink-0 flex flex-col items-center gap-1 w-12';
            const av = p.avatar_url
                ? `<img src="${esc(p.avatar_url)}" class="w-9 h-9 rounded-full object-cover border-2 border-emerald-400">`
                : `<div class="w-9 h-9 rounded-full bg-emerald-600 text-white keep-white font-black text-xs flex items-center justify-center border-2 border-emerald-300">${esc((p.name||'S')[0])}</div>`;
            b.innerHTML = `<div class="relative">${av}<span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 border border-slate-900"></span></div><span class="text-[9px] font-bold text-slate-300 truncate w-full text-center">${esc((p.name||'').split(' ')[0])}</span>`;
            w.appendChild(b);
        });
    }

    function renderGroupsList(groups) {
        const el = document.getElementById('list_groups');
        el.innerHTML = '';
        groups.forEach(g => {
            const active = state.roomType === 'group' && Number(state.groupId) === Number(g.id);
            const isPend = g.status !== 'approved';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `w-full text-left p-2.5 rounded-2xl flex items-center gap-2.5 transition ${active ? 'bg-cyan-500/20 border border-cyan-400/35' : 'hover:bg-white/5'} ${isPend ? 'opacity-70' : ''}`;
            btn.onclick = () => isPend ? showToast('Group awaiting Admin approval', 'info') : openGroupChat(g);
            btn.innerHTML = `<div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-cyan-500 text-white keep-white font-black text-xs flex items-center justify-center shrink-0">${g.is_official == 1 ? '<i class="fas fa-graduation-cap"></i>' : '<i class="fas fa-users"></i>'}</div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1"><p class="text-xs font-extrabold text-white truncate">${esc(g.name)}</p>${isPend ? '<span class="px-1.5 py-0.5 rounded bg-amber-500/25 text-amber-300 text-[8px] font-black uppercase">Pending</span>' : `<span class="text-[9px] text-slate-400">${g.member_count || 0}</span>`}</div>
                    <p class="text-[10px] text-slate-400 truncate">${esc(g.branch || 'BEU')} • ${esc(g.description || '')}</p>
                </div>`;
            el.appendChild(btn);
        });
    }

    function renderFriendsList(friends) {
        const el = document.getElementById('list_friends');
        if (!friends.length) {
            el.innerHTML = '<div class="p-6 text-center text-xs text-slate-400">No friends added yet. Tap <b>Find Peers</b> or click any student name in a group!</div>';
            return;
        }
        el.innerHTML = '';
        friends.forEach(f => {
            const active = state.roomType === 'dm' && Number(state.peerId) === Number(f.id);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `w-full text-left p-2.5 rounded-2xl flex items-center gap-2.5 transition ${active ? 'bg-emerald-500/20 border border-emerald-400/35' : 'hover:bg-white/5'}`;
            btn.onclick = () => openDmChat(f);
            const dot = f.is_online ? '<span class="w-2.5 h-2.5 rounded-full bg-emerald-400 border border-slate-900 absolute -bottom-0.5 -right-0.5"></span>' : '';
            const av = f.avatar_url ? `<img src="${esc(f.avatar_url)}" class="w-9 h-9 rounded-xl object-cover">` : `<div class="w-9 h-9 rounded-xl bg-emerald-600 text-white keep-white font-black text-xs flex items-center justify-center">${esc((f.name||'S')[0])}</div>`;
            btn.innerHTML = `<div class="relative shrink-0">${av}${dot}</div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1"><p class="text-xs font-extrabold text-white truncate">${esc(f.name)}</p><span class="text-[9px] ${f.is_online ? 'text-emerald-400 font-black' : 'text-slate-400'}">${esc(f.last_seen_label || '')}</span></div>
                    <p class="text-[10px] text-slate-400 truncate">${esc(f.branch)} Sem ${f.semester} • ${esc(f.college_name)}</p>
                </div>`;
            el.appendChild(btn);
        });
    }

    function renderIncoming(reqs) {
        const box = document.getElementById('incoming_req_box');
        if (!reqs.length) { box.classList.add('hidden'); return; }
        box.classList.remove('hidden');
        box.innerHTML = '<p class="text-[10px] font-black uppercase text-amber-300 px-1">Friend Requests (' + reqs.length + ')</p>';
        reqs.forEach(r => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 p-2 rounded-xl bg-white/5';
            row.innerHTML = `<button type="button" onclick="viewPeerProfile(${r.id})" class="min-w-0 text-left"><p class="text-[11px] font-extrabold text-white truncate hover:underline">${esc(r.name)}</p><p class="text-[9px] text-slate-400 truncate">${esc(r.branch)} S${r.semester} • ${esc(r.college_name)}</p></button>
                <div class="flex gap-1 shrink-0">
                    <button type="button" onclick="respondFriend(${r.id}, 'accept')" class="px-2 py-1 rounded-lg bg-emerald-600 text-white text-[9px] font-black">Accept</button>
                    <button type="button" onclick="respondFriend(${r.id}, 'reject')" class="px-2 py-1 rounded-lg bg-rose-600/80 text-white text-[9px] font-black">Decline</button>
                </div>`;
            box.appendChild(row);
        });
    }

    async function loadDiscoverUsers() {
        const q = document.getElementById('peer_search_inp').value;
        const res = await fetch('api/chat_api.php?action=discover_users&q=' + encodeURIComponent(q));
        const d = await res.json();
        const box = document.getElementById('discover_results');
        box.innerHTML = '';
        if (!(d.users || []).length) {
            box.innerHTML = '<p class="text-xs text-slate-400 text-center py-6">No matching BEU students found yet.</p>';
            return;
        }
        (d.users || []).forEach(u => {
            peerCache.set(Number(u.id), u);
            const card = document.createElement('div');
            card.className = 'p-2.5 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-2';
            let actionHtml = `<button type="button" onclick="sendFriendReq(${u.id})" class="px-2.5 py-1.5 rounded-xl btn-glow text-[10px] font-black shrink-0">Add Friend</button>`;
            if (u.relation === 'accepted') actionHtml = `<button type="button" onclick="openDmById(${u.id})" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 text-white text-[10px] font-black shrink-0">Message</button>`;
            else if (u.relation === 'outgoing') actionHtml = `<span class="text-[10px] font-bold text-amber-300 shrink-0">Pending</span>`;
            else if (u.relation === 'pending') actionHtml = `<button type="button" onclick="respondFriend(${u.id}, 'accept')" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 text-white text-[10px] font-black shrink-0">Accept</button>`;
            const dot = u.is_online ? '<span class="w-2.5 h-2.5 rounded-full bg-emerald-400 border border-slate-900 absolute -bottom-0.5 -right-0.5"></span>' : '';
            const av = u.avatar_url ? `<img src="${esc(u.avatar_url)}" class="w-9 h-9 rounded-xl object-cover">` : `<div class="w-9 h-9 rounded-xl bg-indigo-600 text-white keep-white font-black text-xs flex items-center justify-center">${esc((u.name||'S')[0])}</div>`;
            card.innerHTML = `<button type="button" onclick="viewPeerProfile(${u.id})" class="flex items-center gap-2.5 min-w-0 text-left flex-1"><div class="relative shrink-0">${av}${dot}</div><div class="min-w-0"><p class="text-xs font-extrabold text-white truncate">${esc(u.name)}</p><p class="text-[10px] text-slate-400 truncate">${esc(u.branch || 'BEU')} S${u.semester || 1} • ${esc(u.is_online ? 'Online' : u.last_seen_label)}</p></div></button>${actionHtml}`;
            box.appendChild(card);
        });
    }

    function openDmById(pid) {
        const u = peerCache.get(Number(pid)) || (state.data?.friends || []).find(f => Number(f.id) === Number(pid));
        if (u) openDmChat(u);
    }

    async function viewPeerProfile(uid) {
        const res = await fetch('api/chat_api.php?action=get_user_profile&user_id=' + encodeURIComponent(uid));
        const d = await res.json();
        if (!d.ok) return showToast(d.error || 'Profile unavailable', 'error');
        const p = d.profile;
        peerCache.set(Number(p.id), p);
        const av = p.avatar_url
            ? `<img src="${esc(p.avatar_url)}" class="w-16 h-16 rounded-2xl object-cover border border-white/20 mx-auto">`
            : `<div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white keep-white font-black text-2xl flex items-center justify-center mx-auto">${esc((p.name||'S')[0])}</div>`;

        let btn = `<button type="button" onclick="sendFriendReq(${p.id}); viewPeerProfile(${p.id})" class="w-full btn-glow py-2.5 rounded-xl text-xs font-black uppercase">Send Friend Request</button>`;
        if (p.relation === 'accepted') {
            btn = `<div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="closePeerProfile(); openDmById(${p.id})" class="btn-glow py-2.5 rounded-xl text-xs font-black uppercase">Message</button>
                <button type="button" onclick="respondFriend(${p.id}, 'remove'); closePeerProfile()" class="py-2.5 rounded-xl bg-rose-600/20 border border-rose-400/35 text-rose-300 text-xs font-black uppercase">Unfriend</button>
            </div>`;
        } else if (p.relation === 'outgoing') {
            btn = `<button type="button" onclick="respondFriend(${p.id}, 'remove'); closePeerProfile()" class="w-full py-2.5 rounded-xl glass-pill text-amber-300 text-xs font-black uppercase">Cancel Sent Request</button>`;
        } else if (p.relation === 'pending') {
            btn = `<button type="button" onclick="respondFriend(${p.id}, 'accept'); closePeerProfile()" class="w-full py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-black uppercase">Accept Friend Request</button>`;
        } else if (p.relation === 'self') {
            btn = `<a href="profile.php" class="block text-center w-full glass-pill py-2.5 rounded-xl text-xs font-black uppercase text-cyan-300">Edit My Profile</a>`;
        }

        document.getElementById('pp_body').innerHTML = `
            <div class="text-center space-y-1.5">
                ${av}
                <h3 class="text-base font-black text-white">${esc(p.name)}</h3>
                <p class="text-[11px] font-bold ${p.is_online ? 'text-emerald-400' : 'text-slate-400'}">
                    ${p.is_online ? '<i class="fas fa-circle text-[8px] mr-1"></i> Online Now' : 'Last seen ' + esc(p.last_seen_label)}
                </p>
                <p class="text-xs font-bold text-cyan-300">${esc(p.branch || 'BEU')} &bull; Semester ${p.semester || 1}</p>
                ${p.college_name ? `<p class="text-[11px] text-slate-300">${esc(p.college_name)}</p>` : ''}
            </div>
            <div class="p-3 rounded-2xl bg-white/5 border border-white/10 text-xs space-y-1.5">
                <p class="text-slate-200"><strong>Bio:</strong> ${esc(p.bio || 'No bio added')}</p>
                ${p.reg_no ? `<p class="text-slate-300"><strong>Reg No:</strong> ${esc(p.reg_no)}</p>` : ''}
                ${p.email ? `<p class="text-slate-300"><strong>Email:</strong> ${esc(p.email)}</p>` : ''}
                ${p.phone ? `<p class="text-slate-300"><strong>Phone:</strong> ${esc(p.phone)}</p>` : ''}
            </div>
            ${btn}
        `;
        document.getElementById('peer_profile_modal').classList.remove('hidden');
    }
    function closePeerProfile() { document.getElementById('peer_profile_modal').classList.add('hidden'); }

    function handleHeaderTap() {
        if (state.roomType === 'dm' && state.peerId > 0) viewPeerProfile(state.peerId);
        else if (state.roomType === 'group' && state.groupId > 0) openGroupInfo();
    }

    async function openGroupInfo() {
        const res = await fetch('api/chat_api.php?action=group_members&group_id=' + state.groupId);
        const d = await res.json();
        if (!d.ok) return;
        document.getElementById('gi_title').textContent = (d.group?.name || 'Group') + ` (${(d.members||[]).length} Members)`;
        const inv = document.getElementById('gi_invite_box');
        const friends = (state.data?.friends || []);
        if (friends.length) {
            inv.innerHTML = `<div class="flex gap-2"><select id="gi_add_sel" class="flex-1 glass-input rounded-xl px-2.5 py-2 text-xs font-bold">${friends.map(f=>`<option value="${f.id}">${esc(f.name)} (${esc(f.branch)})</option>`).join('')}</select><button type="button" onclick="inviteFriendToGroup()" class="btn-glow px-3 py-2 rounded-xl text-[10px] font-black uppercase">Add Friend</button></div>`;
        } else { inv.innerHTML = ''; }

        const mbox = document.getElementById('gi_members');
        mbox.innerHTML = '';
        (d.members || []).forEach(m => {
            const r = document.createElement('button');
            r.type = 'button';
            r.onclick = () => { document.getElementById('group_info_modal').classList.add('hidden'); viewPeerProfile(m.id); };
            r.className = 'w-full text-left p-2.5 rounded-xl bg-white/5 hover:bg-white/10 flex items-center justify-between gap-2 text-xs';
            r.innerHTML = `<div><p class="font-extrabold text-white">${esc(m.name)}</p><p class="text-[10px] text-slate-400">${esc(m.branch)} S${m.semester} • ${esc(m.college_name)}</p></div><span class="text-[10px] font-black ${m.is_online ? 'text-emerald-400' : 'text-slate-400'}">${m.is_online ? 'Online' : esc(m.last_seen_label)}</span>`;
            mbox.appendChild(r);
        });
        document.getElementById('group_info_modal').classList.remove('hidden');
    }

    async function inviteFriendToGroup() {
        const sel = document.getElementById('gi_add_sel');
        if (!sel) return;
        const fd = new FormData();
        fd.append('action', 'invite_to_group'); fd.append('csrf_token', window.CSRF_TOKEN || '');
        fd.append('group_id', state.groupId); fd.append('peer_id', sel.value);
        const r = await (await fetch('api/chat_api.php', { method: 'POST', body: fd })).json();
        showToast(r.message || 'Added');
        openGroupInfo();
    }

    function openGroupChat(g) {
        state.roomType = 'group'; state.groupId = g.id; state.peerId = 0;
        document.getElementById('active_title').textContent = g.name;
        document.getElementById('active_sub').textContent = `${g.branch || 'BEU'} Study Group • Tap to see members`;
        document.getElementById('active_avatar').textContent = (g.name || 'G')[0];
        showMainMobile();
        loadMessages();
        if (state.data) renderGroupsList(state.data.groups || []);
    }

    function openDmChat(f) {
        state.roomType = 'dm'; state.peerId = f.id; state.groupId = 0;
        document.getElementById('active_title').textContent = f.name;
        document.getElementById('active_sub').textContent = f.is_online ? `Online • ${f.branch} Sem ${f.semester}` : `Last seen ${f.last_seen_label || 'recently'} • Tap for profile`;
        document.getElementById('active_avatar').textContent = (f.name || 'S')[0];
        showMainMobile();
        loadMessages();
        if (state.data) renderFriendsList(state.data.friends || []);
    }

    function showMainMobile() {
        if (window.innerWidth < 768) {
            document.getElementById('chat_sidebar').classList.add('hidden');
            document.getElementById('chat_main').classList.remove('hidden');
            document.getElementById('chat_main').classList.add('flex');
        }
    }
    function mobileBackToList() {
        document.getElementById('chat_sidebar').classList.remove('hidden');
        document.getElementById('chat_main').classList.add('hidden');
        document.getElementById('chat_main').classList.remove('flex');
    }

    function switchChatList(tab) {
        ['groups', 'friends', 'discover'].forEach(t => {
            document.getElementById('list_' + t).classList.toggle('hidden', t !== tab);
            document.getElementById('cltab_' + t).className = (t === tab) ? 'py-1.5 rounded-lg bg-cyan-500/20 text-cyan-300' : 'py-1.5 rounded-lg text-slate-400';
        });
        if (tab === 'discover') loadDiscoverUsers();
    }

    async function loadMessages() {
        if (state.roomType === 'group' && !state.groupId) return;
        if (state.roomType === 'dm' && !state.peerId) return;
        const url = `api/chat_api.php?action=fetch_messages&room_type=${state.roomType}&group_id=${state.groupId}&peer_id=${state.peerId}`;
        const res = await fetch(url);
        const d = await res.json();
        if (!d.ok) return;
        if (typeof d.online_count === 'number') document.getElementById('online_num').textContent = d.online_count;
        if (d.peer_status) {
            document.getElementById('active_sub').textContent = (d.peer_status.is_online ? '🟢 Online now' : 'Last seen ' + d.peer_status.label) + ' • Tap to view profile';
        }
        const box = document.getElementById('msg_stream');
        const atBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 80;
        box.innerHTML = '';
        if (!(d.messages || []).length) {
            box.innerHTML = '<div class="text-center text-xs text-slate-400 pt-10">No messages yet. Say hello and share BEU study PDFs cleanly!</div>';
            return;
        }
        d.messages.forEach(m => {
            const wrap = document.createElement('div');
            wrap.className = `flex ${m.is_mine ? 'justify-end' : 'justify-start'}`;
            let mediaHtml = '';
            if (m.file_url) {
                mediaHtml = m.msg_type === 'image'
                    ? `<a href="${esc(m.file_url)}" target="_blank" class="block mt-1.5"><img src="${esc(m.file_url)}" class="max-h-48 rounded-xl border border-white/15"></a>`
                    : `<a href="${esc(m.file_url)}" target="_blank" class="mt-1.5 flex items-center gap-2 px-3 py-2 rounded-xl bg-black/25 text-cyan-300 text-[11px] font-bold hover:underline"><i class="fas fa-file-pdf text-rose-400"></i><span>${esc(m.attachment_name || 'Document')}</span></a>`;
            }
            const bubbleCls = m.is_mine ? 'bg-gradient-to-br from-emerald-600 to-teal-700 text-white keep-white' : 'glass-panel text-slate-100';
            wrap.innerHTML = `<div class="max-w-[82%] sm:max-w-[70%] rounded-2xl px-3.5 py-2.5 ${bubbleCls} space-y-1">
                ${!m.is_mine ? `<button type="button" onclick="viewPeerProfile(${m.sender_id})" class="flex items-center gap-1.5 text-[10px] font-black text-cyan-300 hover:underline">${m.sender_online ? '<span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>' : ''}<span>${esc(m.sender_name)} (${esc(m.sender_tag)})</span></button>` : ''}
                ${m.body ? `<p class="text-xs leading-relaxed break-words">${esc(m.body)}</p>` : ''}
                ${mediaHtml}
                <div class="flex items-center justify-end gap-2 text-[9px] opacity-70 pt-0.5">
                    <span>${esc(m.time)}</span>
                    ${m.is_mine ? `<button type="button" onclick="deleteMsg(${m.id})" title="Delete"><i class="fas fa-trash"></i></button>` : `<button type="button" onclick="reportMsg(${m.id})" title="Report"><i class="fas fa-flag"></i></button>`}
                </div>
            </div>`;
            box.appendChild(wrap);
        });
        if (atBottom) box.scrollTop = box.scrollHeight;
    }

    document.getElementById('chat_file_inp')?.addEventListener('change', function() {
        const chip = document.getElementById('file_chip');
        if (this.files && this.files[0]) {
            chip.textContent = 'Attached: ' + this.files[0].name;
            chip.classList.remove('hidden');
        } else chip.classList.add('hidden');
    });

    document.getElementById('chat_composer')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const inp = document.getElementById('chat_msg_inp');
        const finp = document.getElementById('chat_file_inp');
        const fd = new FormData();
        fd.append('action', 'send_message'); fd.append('csrf_token', window.CSRF_TOKEN || '');
        fd.append('room_type', state.roomType); fd.append('group_id', state.groupId);
        fd.append('recipient_id', state.peerId); fd.append('body', inp.value);
        if (finp.files && finp.files[0]) fd.append('attachment', finp.files[0]);

        const d = await (await fetch('api/chat_api.php', { method: 'POST', body: fd })).json();
        if (!d.ok) { showToast(d.error || 'Message blocked', 'error'); return; }
        inp.value = ''; finp.value = '';
        document.getElementById('file_chip').classList.add('hidden');
        await loadMessages();
        const box = document.getElementById('msg_stream');
        box.scrollTop = box.scrollHeight;
    });

    async function sendFriendReq(tid) {
        const fd = new FormData();
        fd.append('action', 'friend_request'); fd.append('csrf_token', window.CSRF_TOKEN || ''); fd.append('target_id', tid);
        const r = await (await fetch('api/chat_api.php', { method: 'POST', body: fd })).json();
        showToast(r.message || r.error || 'Updated', r.ok ? 'success' : 'error');
        loadDiscoverUsers(); loadInitState();
    }

    async function respondFriend(tid, dec) {
        const fd = new FormData();
        fd.append('action', 'friend_respond'); fd.append('csrf_token', window.CSRF_TOKEN || ''); fd.append('target_id', tid); fd.append('decision', dec);
        await fetch('api/chat_api.php', { method: 'POST', body: fd });
        loadInitState();
        if (!document.getElementById('list_discover').classList.contains('hidden')) loadDiscoverUsers();
    }

    async function deleteMsg(id) {
        const fd = new FormData();
        fd.append('action', 'delete_message'); fd.append('csrf_token', window.CSRF_TOKEN || ''); fd.append('message_id', id);
        await fetch('api/chat_api.php', { method: 'POST', body: fd });
        loadMessages();
    }

    async function reportMsg(id) {
        const fd = new FormData();
        fd.append('action', 'report_message'); fd.append('csrf_token', window.CSRF_TOKEN || ''); fd.append('message_id', id);
        const r = await (await fetch('api/chat_api.php', { method: 'POST', body: fd })).json();
        showToast(r.message || 'Reported');
    }

    function openCreateGroupModal() {
        const picks = document.getElementById('cg_friend_picks');
        const friends = state.data?.friends || [];
        if (friends.length) {
            picks.innerHTML = '<p class="text-[10px] font-black uppercase text-slate-400">Invite Friends (optional)</p>' + friends.map(f => `<label class="flex items-center gap-2 p-1.5 rounded-lg bg-white/5 cursor-pointer"><input type="checkbox" class="cg-inv" value="${f.id}"> <span>${esc(f.name)} (${esc(f.branch)})</span></label>`).join('');
        } else picks.innerHTML = '';
        document.getElementById('group_modal').classList.remove('hidden');
    }
    function closeCreateGroupModal() { document.getElementById('group_modal').classList.add('hidden'); }
    document.getElementById('create_group_form')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const inv = Array.from(document.querySelectorAll('.cg-inv:checked')).map(c => c.value).join(',');
        const fd = new FormData();
        fd.append('action', 'create_group'); fd.append('csrf_token', window.CSRF_TOKEN || '');
        fd.append('name', document.getElementById('cg_name').value);
        fd.append('description', document.getElementById('cg_desc').value);
        fd.append('branch', document.getElementById('cg_branch').value);
        fd.append('semester', document.getElementById('cg_sem').value);
        fd.append('invite_ids', inv);
        const r = await (await fetch('api/chat_api.php', { method: 'POST', body: fd })).json();
        showToast(r.message || r.error, r.ok ? 'success' : 'error');
        if (r.ok) {
            document.getElementById('cg_name').value = '';
            document.getElementById('cg_desc').value = '';
            closeCreateGroupModal();
            await loadInitState();
            if (r.group && r.status === 'approved') openGroupChat(r.group);
        }
    });

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    loadInitState();
    setInterval(loadMessages, 3500);
    setInterval(loadInitState, 25000);
    </script>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

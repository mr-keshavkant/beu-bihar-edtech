<?php
// /chat.php — WhatsApp-Style BEU Connect Study Groups & Friend Direct Chat
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/chat_helper.php';

ensure_chat_schema($db);
seed_default_branch_rooms($db);

$page_title = 'BEU Connect Chat';
require_once __DIR__ . '/common/header.php';

$cfg = get_chat_admin_settings($db);
$chat_enabled = ($cfg['chat_enabled'] ?? '1') === '1';

$me = [];
if ($user_id) {
    $st = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $st->execute([$user_id]);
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
        <p class="text-xs text-slate-400">Admin has temporarily disabled community chat. Syllabus, PYQs, Organizers &amp; Notes remain 100% accessible.</p>
        <a href="index.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-black uppercase">Back to Dashboard</a>
    </div>
<?php elseif ($is_banned): ?>
    <div class="glass-panel-strong rounded-3xl p-8 text-center space-y-3 mt-6">
        <i class="fas fa-user-slash text-4xl text-rose-400"></i>
        <h1 class="text-lg font-extrabold text-white">Chat Access Suspended</h1>
        <p class="text-xs text-slate-400">Multiple content safety violations were detected on your account. Contact Admin support via Help Center.</p>
        <a href="help.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-black uppercase">Help &amp; Support</a>
    </div>
<?php elseif (!$profile_done || !$profile_approved): ?>
    <div class="glass-panel-strong rounded-3xl p-6 sm:p-8 text-center max-w-lg mx-auto space-y-4 mt-6">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white keep-white flex items-center justify-center text-2xl mx-auto shadow-lg">
            <i class="fas fa-user-check"></i>
        </div>
        <h1 class="text-lg font-extrabold text-white">
            <?php echo !$profile_done ? 'Complete Your Student Profile to Unlock Chat' : 'Profile Pending Admin Approval'; ?>
        </h1>
        <p class="text-xs text-slate-300 leading-relaxed">
            <?php if (!$profile_done): ?>
                To keep BEU Study Groups &amp; Friend Chats safe and spam-free, every student must fill their <strong>Full Name, Engineering College Name, Branch, Semester &amp; Study Bio</strong> once (with custom Privacy controls).
            <?php else: ?>
                Your complete profile has been submitted! Once Admin verifies your account, all Study Groups and Friend DMs unlock automatically.
            <?php endif; ?>
        </p>
        <a href="profile.php" class="inline-block btn-glow px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-wider">
            <i class="fas fa-id-card mr-1.5"></i> <?php echo !$profile_done ? 'Complete Profile Now' : 'View / Edit Profile'; ?>
        </a>
    </div>
<?php else: ?>
    <!-- Full WhatsApp-Style Modern BEU Connect UI -->
    <div class="glass-panel-strong rounded-3xl overflow-hidden grid grid-cols-1 md:grid-cols-12 h-[calc(100vh-145px)] min-h-[500px] border border-white/15">
        <!-- LEFT SIDEBAR: Rooms / Friends / Discover -->
        <div id="chat_sidebar" class="md:col-span-4 border-r border-white/10 flex flex-col min-h-0">
            <div class="p-3.5 border-b border-white/10 space-y-2.5 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white keep-white flex items-center justify-center text-sm shrink-0">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="min-w-0">
                            <h1 class="text-xs font-black text-white truncate">BEU Connect</h1>
                            <p class="text-[10px] text-emerald-400 font-bold truncate">Text &amp; PDFs • Zero Videos / Zero NSFW</p>
                        </div>
                    </div>
                    <button type="button" id="btn_open_new_group" onclick="openCreateGroupModal()" class="hidden px-2.5 py-1.5 rounded-xl bg-indigo-600 text-white keep-white text-[10px] font-black uppercase shrink-0">
                        <i class="fas fa-plus mr-1"></i> Group
                    </button>
                </div>

                <!-- 3 Mode Tabs -->
                <div class="grid grid-cols-3 gap-1 bg-white/5 p-1 rounded-xl text-[10px] font-black uppercase">
                    <button type="button" onclick="switchChatList('groups')" id="cltab_groups" class="py-1.5 rounded-lg bg-cyan-500/20 text-cyan-300">Groups</button>
                    <button type="button" onclick="switchChatList('friends')" id="cltab_friends" class="py-1.5 rounded-lg text-slate-400">Friends</button>
                    <button type="button" onclick="switchChatList('discover')" id="cltab_discover" class="py-1.5 rounded-lg text-slate-400">Find Peers</button>
                </div>
            </div>

            <!-- Incoming Friend Requests Banner -->
            <div id="incoming_req_box" class="hidden p-2.5 bg-amber-500/15 border-b border-amber-400/25 space-y-1.5 max-h-36 overflow-y-auto shrink-0"></div>

            <!-- Groups List -->
            <div id="list_groups" class="flex-1 overflow-y-auto p-2 space-y-1"></div>

            <!-- Friends DM List -->
            <div id="list_friends" class="hidden flex-1 overflow-y-auto p-2 space-y-1"></div>

            <!-- Discover Peers -->
            <div id="list_discover" class="hidden flex-1 overflow-y-auto p-2 space-y-2">
                <div class="flex gap-1.5 px-1">
                    <input type="text" id="peer_search_inp" placeholder="Search name, CSE, MIT..." class="w-full glass-input rounded-xl px-3 py-2 text-xs">
                    <button type="button" onclick="loadDiscoverUsers()" class="btn-glow px-3 rounded-xl text-xs"><i class="fas fa-search"></i></button>
                </div>
                <div id="discover_results" class="space-y-1.5"></div>
            </div>
        </div>

        <!-- RIGHT PANE: Active Conversation Thread -->
        <div id="chat_main" class="hidden md:flex md:col-span-8 flex-col min-h-0 bg-slate-950/15">
            <!-- Chat Header -->
            <div class="p-3.5 border-b border-white/10 flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" onclick="mobileBackToList()" class="md:hidden w-8 h-8 rounded-xl glass-pill flex items-center justify-center text-slate-300 shrink-0">
                        <i class="fas fa-arrow-left text-xs"></i>
                    </button>
                    <div id="active_avatar" class="w-9 h-9 rounded-xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white keep-white font-black text-sm flex items-center justify-center shrink-0">B</div>
                    <div class="min-w-0">
                        <h2 id="active_title" class="text-xs sm:text-sm font-extrabold text-white truncate">Select a Group or Friend</h2>
                        <p id="active_sub" class="text-[10px] text-slate-400 truncate">Strict Academic Study Space</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full glass-pill text-[9px] font-black uppercase text-emerald-300 shrink-0">
                    <i class="fas fa-shield-alt mr-1"></i> Moderated
                </span>
            </div>

            <!-- Messages Stream -->
            <div id="msg_stream" class="flex-1 overflow-y-auto p-3 sm:p-4 space-y-2.5"></div>

            <!-- Composer Bar -->
            <form id="chat_composer" class="p-2.5 sm:p-3 border-t border-white/10 flex items-center gap-2 shrink-0">
                <label class="w-9 h-9 rounded-xl glass-pill flex items-center justify-center text-cyan-300 hover:bg-white/10 cursor-pointer shrink-0" title="Attach small PDF/Doc/Image (No Videos)">
                    <i class="fas fa-paperclip text-sm"></i>
                    <input type="file" id="chat_file_inp" class="hidden" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.webp">
                </label>
                <div class="flex-1 min-w-0">
                    <div id="file_chip" class="hidden text-[10px] font-bold text-emerald-300 mb-1 truncate"></div>
                    <input type="text" id="chat_msg_inp" autocomplete="off" placeholder="Message BEU peers cleanly (no videos/explicit content)..." class="w-full glass-input rounded-2xl px-3.5 py-2.5 text-xs">
                </div>
                <button type="submit" id="chat_send_btn" class="btn-glow px-4 py-2.5 rounded-2xl text-xs font-black shrink-0">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Create Group Modal -->
    <div id="group_modal" class="hidden fixed inset-0 z-[80] bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="glass-panel-strong rounded-3xl max-w-sm w-full p-5 space-y-3.5 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black text-white">Create Study Group</h3>
                <button type="button" onclick="closeCreateGroupModal()" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
            </div>
            <form id="create_group_form" class="space-y-3">
                <input type="text" id="cg_name" required minlength="3" placeholder="Group Name (e.g. BCE Sem-4 Gate Prep)" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-bold">
                <textarea id="cg_desc" rows="2" placeholder="Topic / Rules..." class="w-full glass-input rounded-xl px-3.5 py-2 text-xs"></textarea>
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
                <button type="submit" class="w-full btn-glow py-2.5 rounded-xl text-xs font-black uppercase">Submit Group</button>
            </form>
        </div>
    </div>

    <script>
    let state = { roomType: 'group', groupId: 0, peerId: 0, data: null };

    async function loadInitState() {
        const res = await fetch('api/chat_api.php?action=init_state');
        const d = await res.json();
        if (!d.ok) return;
        state.data = d;

        document.getElementById('btn_open_new_group').classList.toggle('hidden', !d.settings.allow_groups);
        renderGroupsList(d.groups || []);
        renderFriendsList(d.friends || []);
        renderIncoming(d.incoming_requests || []);

        if (state.groupId === 0 && (d.groups || []).length > 0 && window.innerWidth >= 768) {
            openGroupChat(d.groups[0]);
        }
    }

    function renderGroupsList(groups) {
        const el = document.getElementById('list_groups');
        el.innerHTML = '';
        groups.forEach(g => {
            const active = state.roomType === 'group' && Number(state.groupId) === Number(g.id);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `w-full text-left p-2.5 rounded-2xl flex items-center gap-2.5 transition ${active ? 'bg-cyan-500/20 border border-cyan-400/35' : 'hover:bg-white/5'}`;
            btn.onclick = () => openGroupChat(g);
            btn.innerHTML = `<div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-cyan-500 text-white keep-white font-black text-xs flex items-center justify-center shrink-0">${g.is_official == 1 ? '<i class="fas fa-graduation-cap"></i>' : '<i class="fas fa-users"></i>'}</div>
                <div class="min-w-0 flex-1"><p class="text-xs font-extrabold text-white truncate">${esc(g.name)}</p><p class="text-[10px] text-slate-400 truncate">${esc(g.branch || 'BEU')} • ${esc(g.description || '')}</p></div>`;
            el.appendChild(btn);
        });
    }

    function renderFriendsList(friends) {
        const el = document.getElementById('list_friends');
        if (!friends.length) {
            el.innerHTML = '<div class="p-6 text-center text-xs text-slate-400">No friends connected yet. Open <b>Find Peers</b> tab to send friend requests!</div>';
            return;
        }
        el.innerHTML = '';
        friends.forEach(f => {
            const active = state.roomType === 'dm' && Number(state.peerId) === Number(f.id);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `w-full text-left p-2.5 rounded-2xl flex items-center gap-2.5 transition ${active ? 'bg-emerald-500/20 border border-emerald-400/35' : 'hover:bg-white/5'}`;
            btn.onclick = () => openDmChat(f);
            const av = f.avatar_url ? `<img src="${esc(f.avatar_url)}" class="w-9 h-9 rounded-xl object-cover shrink-0">` : `<div class="w-9 h-9 rounded-xl bg-emerald-600 text-white keep-white font-black text-xs flex items-center justify-center shrink-0">${esc((f.name||'S')[0])}</div>`;
            btn.innerHTML = `${av}<div class="min-w-0 flex-1"><p class="text-xs font-extrabold text-white truncate">${esc(f.name)}</p><p class="text-[10px] text-slate-400 truncate">${esc(f.branch)} Sem ${f.semester} • ${esc(f.college_name)}</p></div>`;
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
            row.innerHTML = `<div class="min-w-0"><p class="text-[11px] font-extrabold text-white truncate">${esc(r.name)}</p><p class="text-[9px] text-slate-400 truncate">${esc(r.branch)} S${r.semester}</p></div>
                <div class="flex gap-1 shrink-0">
                    <button type="button" onclick="respondFriend(${r.id}, 'accept')" class="px-2 py-1 rounded-lg bg-emerald-600 text-white text-[9px] font-black">Accept</button>
                    <button type="button" onclick="respondFriend(${r.id}, 'reject')" class="px-2 py-1 rounded-lg bg-rose-600/80 text-white text-[9px] font-black">Ignore</button>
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
        (d.users || []).forEach(u => {
            const card = document.createElement('div');
            card.className = 'p-2.5 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-2';
            let actionHtml = `<button type="button" onclick="sendFriendReq(${u.id})" class="px-2.5 py-1.5 rounded-xl btn-glow text-[10px] font-black">Add Friend</button>`;
            if (u.relation === 'accepted') actionHtml = `<span class="text-[10px] font-black text-emerald-400">Friends</span>`;
            else if (u.relation === 'outgoing') actionHtml = `<span class="text-[10px] font-bold text-slate-400">Sent</span>`;
            const av = u.avatar_url ? `<img src="${esc(u.avatar_url)}" class="w-9 h-9 rounded-xl object-cover shrink-0">` : `<div class="w-9 h-9 rounded-xl bg-indigo-600 text-white keep-white font-black text-xs flex items-center justify-center shrink-0">${esc((u.name||'S')[0])}</div>`;
            card.innerHTML = `<div class="flex items-center gap-2.5 min-w-0">${av}<div class="min-w-0"><p class="text-xs font-extrabold text-white truncate">${esc(u.name)}</p><p class="text-[10px] text-slate-400 truncate">${esc(u.branch)} S${u.semester} • ${esc(u.college_name)}</p>${u.bio ? `<p class="text-[9px] text-cyan-300 truncate">${esc(u.bio)}</p>` : ''}</div></div>${actionHtml}`;
            box.appendChild(card);
        });
    }

    function openGroupChat(g) {
        state.roomType = 'group'; state.groupId = g.id; state.peerId = 0;
        document.getElementById('active_title').textContent = g.name;
        document.getElementById('active_sub').textContent = (g.branch || 'ALL') + ' Study Group • ' + (g.description || '');
        document.getElementById('active_avatar').textContent = (g.name || 'G')[0];
        showMainMobile();
        loadMessages();
        if (state.data) renderGroupsList(state.data.groups || []);
    }

    function openDmChat(f) {
        state.roomType = 'dm'; state.peerId = f.id; state.groupId = 0;
        document.getElementById('active_title').textContent = f.name;
        document.getElementById('active_sub').textContent = `${f.branch} Sem ${f.semester} • ${f.college_name}${f.reg_no ? ' • Reg: ' + f.reg_no : ''}`;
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
                if (m.msg_type === 'image') {
                    mediaHtml = `<a href="${esc(m.file_url)}" target="_blank" class="block mt-1.5"><img src="${esc(m.file_url)}" class="max-h-48 rounded-xl border border-white/15"></a>`;
                } else {
                    mediaHtml = `<a href="${esc(m.file_url)}" target="_blank" class="mt-1.5 flex items-center gap-2 px-3 py-2 rounded-xl bg-black/25 text-cyan-300 text-[11px] font-bold hover:underline"><i class="fas fa-file-pdf text-rose-400"></i><span>${esc(m.attachment_name || 'Document')}</span></a>`;
                }
            }
            const bubbleCls = m.is_mine ? 'bg-gradient-to-br from-emerald-600 to-teal-700 text-white keep-white' : 'glass-panel text-slate-100';
            wrap.innerHTML = `<div class="max-w-[82%] sm:max-w-[70%] rounded-2xl px-3.5 py-2.5 ${bubbleCls} space-y-1">
                ${!m.is_mine ? `<div class="flex items-center justify-between gap-3"><span class="text-[10px] font-black text-cyan-300">${esc(m.sender_name)} (${esc(m.sender_tag)})</span></div>` : ''}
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
        } else {
            chip.classList.add('hidden');
        }
    });

    document.getElementById('chat_composer')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const inp = document.getElementById('chat_msg_inp');
        const finp = document.getElementById('chat_file_inp');
        const fd = new FormData();
        fd.append('action', 'send_message');
        fd.append('csrf_token', window.CSRF_TOKEN || '');
        fd.append('room_type', state.roomType);
        fd.append('group_id', state.groupId);
        fd.append('recipient_id', state.peerId);
        fd.append('body', inp.value);
        if (finp.files && finp.files[0]) fd.append('attachment', finp.files[0]);

        const res = await fetch('api/chat_api.php', { method: 'POST', body: fd });
        const d = await res.json();
        if (!d.ok) { showToast(d.error || 'Message blocked', 'error'); return; }
        inp.value = '';
        finp.value = '';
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

    function openCreateGroupModal() { document.getElementById('group_modal').classList.remove('hidden'); }
    function closeCreateGroupModal() { document.getElementById('group_modal').classList.add('hidden'); }
    document.getElementById('create_group_form')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData();
        fd.append('action', 'create_group'); fd.append('csrf_token', window.CSRF_TOKEN || '');
        fd.append('name', document.getElementById('cg_name').value);
        fd.append('description', document.getElementById('cg_desc').value);
        fd.append('branch', document.getElementById('cg_branch').value);
        fd.append('semester', document.getElementById('cg_sem').value);
        const r = await (await fetch('api/chat_api.php', { method: 'POST', body: fd })).json();
        showToast(r.message || r.error, r.ok ? 'success' : 'error');
        if (r.ok) { closeCreateGroupModal(); loadInitState(); }
    });

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    loadInitState();
    setInterval(loadMessages, 3500);
    </script>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>

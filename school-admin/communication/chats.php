<?php
$page = 'communication';
$pageTitle = 'Messaging - SchoolOS';
$topbarTitle = 'Chats';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$current_role = 'school_admin';
$current_id = $_SESSION['school_admin_id'] ?? 0;
?>

<main class="flex-1 flex flex-col overflow-hidden bg-[var(--bg-app)]">
    <!-- Main Chat Layout: Split Screen -->
    <div class="flex-1 flex overflow-hidden m-4 md:m-6 rounded-2xl bg-[var(--bg-panel)] border border-[var(--border-color)] shadow-sm">
        
        <!-- Left Panel: Chat List -->
        <div class="w-full md:w-80 lg:w-96 flex flex-col border-r border-[var(--border-color)] bg-white dark:bg-slate-900">
            <!-- Header -->
            <div class="p-4 border-b border-[var(--border-color)] flex items-center justify-between">
                <h2 class="text-lg font-bold text-[var(--text-main)]">Chats</h2>
                <button onclick="showNewChat()" class="bg-primary-500 hover:bg-primary-600 text-white px-3 py-1.5 rounded-lg text-sm font-semibold flex items-center gap-2 transition-colors">
                    <i class="fa-solid fa-plus"></i> New Chat
                </button>
            </div>
            <!-- Search -->
            <div class="p-3">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-[var(--text-muted)] text-sm"></i>
                    <input type="text" id="chatSearch" placeholder="Search chats..." class="w-full bg-[var(--bg-app)] border border-[var(--border-color)] rounded-full pl-9 pr-4 py-2 text-sm focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all">
                </div>
            </div>
            <!-- List -->
            <div class="flex-1 overflow-y-auto sidebar-scroll" id="chatListContainer">
                <div class="p-4 text-center text-[var(--text-muted)] text-sm" id="chatListLoading">
                    <i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Loading chats...
                </div>
            </div>
        </div>

        <!-- Right Panel: Conversation / New Chat -->
        <div class="hidden md:flex flex-1 flex-col relative" id="chatMainArea">
            
            <!-- Default / Empty State -->
            <div id="chatEmptyState" class="flex-1 flex flex-col items-center justify-center text-[var(--text-muted)]">
                <div class="w-20 h-20 bg-primary-50 dark:bg-primary-900/20 rounded-full flex items-center justify-center text-primary-500 mb-4">
                    <i class="fa-solid fa-messages text-3xl"></i>
                </div>
                <h3 class="text-lg font-bold text-[var(--text-main)]">Select a chat to start messaging</h3>
                <p class="text-sm mt-1">Or start a new conversation with staff or students.</p>
            </div>

            <!-- New Chat Form -->
            <div id="newChatForm" class="hidden flex-1 flex-col overflow-y-auto p-6 md:p-10">
                <div class="max-w-2xl mx-auto w-full bg-white dark:bg-slate-800 rounded-2xl border border-[var(--border-color)] shadow-sm p-6">
                    <div class="text-center mb-6">
                        <i class="fa-solid fa-comments text-3xl text-primary-500 mb-2"></i>
                        <h2 class="text-xl font-bold text-[var(--text-main)]">Start new chat</h2>
                    </div>

                    <form id="startChatForm" onsubmit="sendNewMessage(event)">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-xs font-bold text-[var(--text-main)] mb-1">Send message to*</label>
                                <select id="newChatRole" class="w-full bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:outline-none" required>
                                    <option value="">Select Role...</option>
                                    <optgroup label="Individuals">
                                        <option value="student">Specific Student</option>
                                        <option value="teacher">Specific Teacher</option>
                                        <option value="office_executive">Specific Office Executive</option>
                                    </optgroup>
                                    <optgroup label="Groups / Broadcasts">
                                        <option value="all_students">All Students</option>
                                        <option value="all_teachers">All Teachers</option>
                                        <option value="all_office_executives">All Office Executives</option>
                                        <option value="all_staff">All Staff</option>
                                    </optgroup>
                                </select>
                            </div>
                            <div class="relative" id="userSearchContainer">
                                <label class="block text-xs font-bold text-[var(--text-main)] mb-1">Search User*</label>
                                <input type="text" id="userSearchInput" placeholder="Type name..." class="w-full bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:outline-none" autocomplete="off">
                                <input type="hidden" id="selectedUserId">
                                <div id="userSearchResults" class="absolute z-10 w-full mt-1 bg-white dark:bg-slate-800 border border-[var(--border-color)] rounded-xl shadow-lg max-h-48 overflow-y-auto hidden"></div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-[var(--text-main)] mb-1">Message*</label>
                            <textarea id="newMessageText" rows="4" placeholder="Write your Message here..." class="w-full bg-[var(--bg-app)] border border-[var(--border-color)] rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 focus:outline-none resize-none" required></textarea>
                            <p class="text-right text-[10px] text-[var(--text-muted)] mt-1">Max 500 characters</p>
                        </div>

                        <div class="flex items-center justify-between">
                            <button type="button" class="text-[var(--text-muted)] hover:text-primary-500 text-sm font-semibold flex items-center gap-2 transition-colors">
                                <i class="fa-solid fa-paperclip"></i> Attach a file
                            </button>
                            <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-6 py-2.5 rounded-xl text-sm font-bold flex items-center gap-2 transition-colors shadow-sm shadow-primary-500/20">
                                <i class="fa-solid fa-paper-plane"></i> Send Message
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Active Chat Area -->
            <div id="activeChatArea" class="hidden flex-1 flex-col h-full">
                <!-- Chat Header -->
                <div class="p-4 border-b border-[var(--border-color)] flex items-center gap-3 bg-white dark:bg-slate-900 shrink-0">
                    <button class="md:hidden text-[var(--text-muted)] p-2 -ml-2" onclick="closeActiveChat()">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary-500 to-secondary-500 flex items-center justify-center text-white text-lg shadow-sm" id="activeChatAvatar"></div>
                    <div>
                        <h3 class="text-sm font-bold text-[var(--text-main)]" id="activeChatName">Loading...</h3>
                        <p class="text-[10px] text-[var(--text-muted)]" id="activeChatSubtitle">Student</p>
                    </div>
                </div>
                
                <!-- Messages -->
                <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-[var(--bg-app)]" id="messagesContainer">
                    <!-- Messages will be injected here -->
                </div>

                <!-- Input Area -->
                <div class="p-4 bg-white dark:bg-slate-900 border-t border-[var(--border-color)] shrink-0" id="replyFormContainer">
                    <form id="replyForm" onsubmit="replyMessage(event)" class="flex items-center gap-2">
                        <input type="hidden" id="activeChatRole">
                        <input type="hidden" id="activeChatId">
                        
                        <button type="button" class="w-10 h-10 rounded-full text-[var(--text-muted)] hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0">
                            <i class="fa-solid fa-paperclip"></i>
                        </button>
                        <input type="text" id="replyMessageText" placeholder="Type a message..." class="flex-1 bg-[var(--bg-app)] border border-[var(--border-color)] rounded-full px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:outline-none" required autocomplete="off">
                        <button type="submit" class="w-10 h-10 rounded-full bg-primary-500 hover:bg-primary-600 text-white flex items-center justify-center transition-colors shrink-0 shadow-sm shadow-primary-500/20">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
let currentChatInterval = null;

document.addEventListener('DOMContentLoaded', () => {
    loadChatList();
    
    // User search logic for new chat
    const searchInput = document.getElementById('userSearchInput');
    const resultsDiv = document.getElementById('userSearchResults');
    const hiddenId = document.getElementById('selectedUserId');
    const roleSelect = document.getElementById('newChatRole');
    let searchTimeout;

    searchInput.addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        const q = e.target.value.trim();
        if(q.length < 2) {
            resultsDiv.classList.add('hidden');
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`/schoolos/ajax/chat_search_users.php?q=${encodeURIComponent(q)}`)
                .then(res => res.json())
                .then(data => {
                    if(data.status === 'success' && data.data.length > 0) {
                        let html = '';
                        data.data.forEach(u => {
                            if (roleSelect.value !== '' && !roleSelect.value.startsWith('all_') && roleSelect.value !== u.role) return;
                            
                            html += `
                                <div class="p-3 hover:bg-slate-50 dark:hover:bg-slate-700 cursor-pointer border-b border-[var(--border-color)] last:border-0" 
                                     onclick="selectUser('${u.id}', '${u.name}', '${u.role}')">
                                    <p class="text-sm font-bold text-[var(--text-main)]">${u.name}</p>
                                    <p class="text-[10px] text-[var(--text-muted)]">${u.subtext}</p>
                                </div>
                            `;
                        });
                        if (html === '') html = '<div class="p-3 text-sm text-[var(--text-muted)]">No match found for selected role.</div>';
                        resultsDiv.innerHTML = html;
                        resultsDiv.classList.remove('hidden');
                    } else {
                        resultsDiv.innerHTML = '<div class="p-3 text-sm text-[var(--text-muted)]">No users found.</div>';
                        resultsDiv.classList.remove('hidden');
                    }
                });
        }, 300);
    });

    roleSelect.addEventListener('change', (e) => {
        const val = e.target.value;
        const searchContainer = document.getElementById('userSearchContainer');
        if (val.startsWith('all_')) {
            searchContainer.style.opacity = '0.5';
            searchContainer.style.pointerEvents = 'none';
            searchInput.removeAttribute('required');
            document.getElementById('selectedUserId').value = '0'; // 0 means group broadcast
            searchInput.value = '';
            resultsDiv.classList.add('hidden');
        } else {
            searchContainer.style.opacity = '1';
            searchContainer.style.pointerEvents = 'auto';
            searchInput.setAttribute('required', 'required');
            document.getElementById('selectedUserId').value = '';
            searchInput.value = '';
        }
    });

    document.addEventListener('click', (e) => {
        if(!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
            resultsDiv.classList.add('hidden');
        }
    });
});

window.selectUser = function(id, name, role) {
    document.getElementById('userSearchInput').value = name;
    document.getElementById('selectedUserId').value = id;
    document.getElementById('newChatRole').value = role;
    document.getElementById('userSearchResults').classList.add('hidden');
};

function loadChatList() {
    fetch('/schoolos/ajax/chat_list.php')
        .then(res => res.json())
        .then(data => {
            const container = document.getElementById('chatListContainer');
            if (data.status === 'success') {
                if (data.data.length === 0) {
                    container.innerHTML = '<div class="p-6 text-center text-sm text-[var(--text-muted)]">No conversations yet.</div>';
                    return;
                }
                
                let html = '';
                data.data.forEach(chat => {
                    const isUnread = chat.is_read == 0 && chat.other_role != '<?php echo $current_role; ?>'; // simplistic unread check
                    const initials = chat.other_name.charAt(0).toUpperCase();
                    
                    html += `
                        <div class="flex items-center gap-3 p-3 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer border-b border-[var(--border-color)] transition-colors"
                             onclick="openChat('${chat.other_role}', '${chat.other_id}', '${chat.other_name.replace(/'/g, "\\'")}', '${chat.other_subtitle.replace(/'/g, "\\'")}')">
                            <div class="relative">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary-500 to-secondary-500 flex items-center justify-center text-white font-bold shadow-sm">
                                    ${initials}
                                </div>
                                ${isUnread ? '<div class="absolute top-0 right-0 w-2.5 h-2.5 bg-rose-500 rounded-full border-2 border-white dark:border-slate-900"></div>' : ''}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex justify-between items-center mb-0.5">
                                    <h4 class="text-sm font-bold text-[var(--text-main)] truncate ${isUnread ? 'text-primary-600 dark:text-primary-400' : ''}">${chat.other_name}</h4>
                                    <span class="text-[9px] text-[var(--text-muted)]">${formatTime(chat.created_at)}</span>
                                </div>
                                <p class="text-[11px] text-[var(--text-muted)] truncate ${isUnread ? 'font-semibold text-[var(--text-main)]' : ''}">${chat.message}</p>
                            </div>
                        </div>
                    `;
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = `<div class="p-4 text-rose-500 text-sm">${data.message || 'Error loading chats'}</div>`;
            }
        });
}

function showNewChat() {
    document.getElementById('chatEmptyState').classList.add('hidden');
    document.getElementById('activeChatArea').classList.add('hidden');
    document.getElementById('newChatForm').classList.remove('hidden');
    document.getElementById('newChatForm').classList.add('flex');
    
    // Mobile handling
    document.getElementById('chatMainArea').classList.remove('hidden');
    document.getElementById('chatMainArea').classList.add('flex');
    
    if(currentChatInterval) clearInterval(currentChatInterval);
}

function closeActiveChat() {
    document.getElementById('chatMainArea').classList.remove('flex');
    document.getElementById('chatMainArea').classList.add('hidden');
    if(currentChatInterval) clearInterval(currentChatInterval);
}

function openChat(role, id, name, subtitle) {
    document.getElementById('chatEmptyState').classList.add('hidden');
    document.getElementById('newChatForm').classList.add('hidden');
    document.getElementById('newChatForm').classList.remove('flex');
    
    document.getElementById('activeChatArea').classList.remove('hidden');
    document.getElementById('activeChatArea').classList.add('flex');
    
    // Mobile handling
    document.getElementById('chatMainArea').classList.remove('hidden');
    document.getElementById('chatMainArea').classList.add('flex');
    
    document.getElementById('activeChatName').innerText = name;
    document.getElementById('activeChatSubtitle').innerText = subtitle;
    document.getElementById('activeChatAvatar').innerText = name.charAt(0).toUpperCase();
    
    document.getElementById('activeChatRole').value = role;
    document.getElementById('activeChatId').value = id;
    
    fetchMessages(role, id);
    
    if(currentChatInterval) clearInterval(currentChatInterval);
    currentChatInterval = setInterval(() => fetchMessages(role, id, false), 5000);
}

function fetchMessages(role, id, scroll = true) {
    fetch(`/schoolos/ajax/chat_messages.php?role=${role}&id=${id}`)
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                const container = document.getElementById('messagesContainer');
                let html = '';
                
                data.data.forEach(msg => {
                    const isMe = (msg.sender_role === data.me_role && msg.sender_id == data.me_id);
                    const senderName = data.is_group && !isMe ? `<p class="text-[10px] text-[var(--text-muted)] mb-1 font-bold">${msg.sender_name}</p>` : '';
                    
                    if (isMe) {
                        html += `
                            <div class="flex justify-end">
                                <div class="max-w-[75%] bg-primary-500 text-white rounded-2xl rounded-tr-sm px-4 py-2.5 shadow-sm">
                                    <p class="text-sm break-words">${msg.message}</p>
                                    <p class="text-[9px] text-primary-100 text-right mt-1">${formatTime(msg.created_at)}</p>
                                </div>
                            </div>
                        `;
                    } else {
                        html += `
                            <div class="flex justify-start">
                                <div class="max-w-[75%] bg-white dark:bg-slate-800 border border-[var(--border-color)] text-[var(--text-main)] rounded-2xl rounded-tl-sm px-4 py-2.5 shadow-sm">
                                    ${senderName}
                                    <p class="text-sm break-words">${msg.message}</p>
                                    <p class="text-[9px] text-[var(--text-muted)] text-right mt-1">${formatTime(msg.created_at)}</p>
                                </div>
                            </div>
                        `;
                    }
                });
                
                if (html === '') html = '<div class="text-center text-sm text-[var(--text-muted)] mt-10">Say hi! Start the conversation.</div>';
                
                const wasAtBottom = container.scrollHeight - container.scrollTop === container.clientHeight;
                container.innerHTML = html;
                if (scroll || wasAtBottom) {
                    container.scrollTop = container.scrollHeight;
                }
                
                if (data.is_group) {
                    document.getElementById('replyFormContainer').classList.add('hidden');
                } else {
                    document.getElementById('replyFormContainer').classList.remove('hidden');
                }
                
                if(scroll) loadChatList(); // Refresh left panel read status
            }
        });
}

function sendNewMessage(e) {
    e.preventDefault();
    let role = document.getElementById('newChatRole').value;
    let id = document.getElementById('selectedUserId').value;
    const msg = document.getElementById('newMessageText').value;
    
    if(!role) return alert('Please select a role.');
    if(!id) return alert('Please select a user or group.');
    if(!msg) return alert('Please type a message.');
    
    let chatName = document.getElementById('userSearchInput').value;
    let chatSubtitle = 'Staff';

    if (role.startsWith('all_')) {
        const roleSel = document.getElementById('newChatRole');
        chatName = roleSel.options[roleSel.selectedIndex].text;
        chatSubtitle = 'Group Broadcast';
    } else {
        chatName = chatName || 'User';
    }
    
    sendPost(role, id, msg, () => {
        document.getElementById('newMessageText').value = '';
        document.getElementById('userSearchInput').value = '';
        document.getElementById('selectedUserId').value = '';
        openChat(role, id, chatName, chatSubtitle);
        loadChatList();
    });
}

function replyMessage(e) {
    e.preventDefault();
    const role = document.getElementById('activeChatRole').value;
    const id = document.getElementById('activeChatId').value;
    const input = document.getElementById('replyMessageText');
    const msg = input.value;
    
    if(!msg.trim()) return;
    
    input.value = ''; // clear early
    
    sendPost(role, id, msg, () => {
        fetchMessages(role, id, true);
        loadChatList();
    });
}

function sendPost(role, id, msg, callback) {
    const formData = new FormData();
    formData.append('receiver_role', role);
    formData.append('receiver_id', id);
    formData.append('message', msg);
    
    fetch('/schoolos/ajax/chat_send.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            if(callback) callback();
        } else {
            alert(data.message || data.error || 'Failed to send message');
        }
    });
}

function formatTime(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

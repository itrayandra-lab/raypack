document.addEventListener('DOMContentLoaded', function () {
    const aiSidebar      = document.getElementById('aiSidebar');
    const aiToggleBtn    = document.getElementById('aiToggleBtn');
    const aiCloseBtn     = document.getElementById('aiCloseBtn');
    const aiResizeHandle = document.getElementById('aiResizeHandle');
    const aiChatBody     = document.getElementById('aiChatBody');
    const aiPromptInput  = document.getElementById('aiPromptInput');
    const aiSendBtn      = document.getElementById('aiSendBtn');
    const aiModelTrigger = document.getElementById('aiModelTrigger');
    const aiModelDropdown= document.getElementById('aiModelDropdown');
    const aiModelLabel   = document.getElementById('aiModelLabel');

    if (!aiSidebar) return;

    // Restore saved width
    const savedWidth = localStorage.getItem('aiSidebarWidth');
    if (savedWidth) aiSidebar.style.width = savedWidth + 'px';

    // ===== Open / Close =====
    function openAiSidebar() {
        aiSidebar.style.right = '0';
        aiSidebar.classList.add('open');
        aiToggleBtn.classList.add('hidden-toggle');
        document.body.classList.add('ai-sidebar-open');
        updateContentMargin(parseInt(aiSidebar.offsetWidth));
    }

    function closeAiSidebar() {
        const w = parseInt(aiSidebar.offsetWidth);
        aiSidebar.style.right = '-' + w + 'px';
        aiSidebar.classList.remove('open');
        aiToggleBtn.classList.remove('hidden-toggle');
        document.body.classList.remove('ai-sidebar-open');
        const cp = document.querySelector('.content-page');
        if (cp) cp.style.marginRight = '';
    }

    function updateContentMargin(w) {
        const cp = document.querySelector('.content-page');
        if (cp && aiSidebar.classList.contains('open')) {
            cp.style.marginRight = w + 'px';
            cp.style.transition = 'margin-right .1s';
        }
    }

    aiToggleBtn.addEventListener('click', openAiSidebar);
    aiCloseBtn.addEventListener('click', closeAiSidebar);

    // Topbar AI button
    const topbarAiBtn = document.getElementById('topbarAiBtn');
    if (topbarAiBtn) {
        topbarAiBtn.addEventListener('click', function (e) {
            e.preventDefault();
            openAiSidebar();
        });
    }

    // ===== Model dropdown =====
    aiModelTrigger.addEventListener('click', function (e) {
        e.stopPropagation();
        aiModelDropdown.classList.toggle('open');
    });

    document.addEventListener('click', function (e) {
        if (!aiModelDropdown.contains(e.target)) {
            aiModelDropdown.classList.remove('open');
        }
    });

    document.querySelectorAll('.ai-model-item').forEach(function (item) {
        item.addEventListener('click', function () {
            document.querySelectorAll('.ai-model-item').forEach(i => i.classList.remove('active'));
            this.classList.add('active');
            aiModelLabel.textContent = this.querySelector('.ai-model-name').textContent;
            aiModelDropdown.classList.remove('open');
        });
    });

    // ===== Resize drag =====
    let isResizing = false, startX, startWidth;

    aiResizeHandle.addEventListener('mousedown', function (e) {
        isResizing = true;
        startX = e.clientX;
        startWidth = parseInt(aiSidebar.offsetWidth, 10);
        aiResizeHandle.classList.add('dragging');
        document.body.style.userSelect = 'none';
        document.body.style.cursor = 'ew-resize';
    });

    document.addEventListener('mousemove', function (e) {
        if (!isResizing) return;
        let newWidth = startWidth + (startX - e.clientX);
        newWidth = Math.max(280, Math.min(650, newWidth));
        aiSidebar.style.width = newWidth + 'px';
        localStorage.setItem('aiSidebarWidth', newWidth);
        updateContentMargin(newWidth);
    });

    document.addEventListener('mouseup', function () {
        if (!isResizing) return;
        isResizing = false;
        aiResizeHandle.classList.remove('dragging');
        document.body.style.userSelect = '';
        document.body.style.cursor = '';
    });

    // ===== Chat =====
    function getTime() {
        const now = new Date();
        return String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
    }

    function appendMsg(text, role) {
        const welcome = aiChatBody.querySelector('.ai-welcome');
        if (welcome) welcome.remove();

        const wrap   = document.createElement('div');
        wrap.className = 'ai-msg ' + role;

        const bubble = document.createElement('div');
        bubble.className = 'ai-bubble';
        bubble.textContent = text;

        const time = document.createElement('div');
        time.className = 'ai-msg-time';
        time.textContent = getTime();

        wrap.appendChild(bubble);
        wrap.appendChild(time);
        aiChatBody.appendChild(wrap);
        aiChatBody.scrollTop = aiChatBody.scrollHeight;
        return wrap;
    }

    function showTyping() {
        const wrap = document.createElement('div');
        wrap.className = 'ai-msg bot ai-typing';
        wrap.innerHTML = '<div class="ai-bubble"><span class="dot"></span><span class="dot"></span><span class="dot"></span></div>';
        aiChatBody.appendChild(wrap);
        aiChatBody.scrollTop = aiChatBody.scrollHeight;
        return wrap;
    }

    function sendMessage() {
        const text = aiPromptInput.value.trim();
        if (!text) return;

        appendMsg(text, 'user');
        aiPromptInput.value = '';
        aiPromptInput.style.height = 'auto';
        aiSendBtn.classList.remove('active');
        aiSendBtn.disabled = true;

        const typing = showTyping();

        // TODO: ganti dengan API call ke AI backend
        setTimeout(function () {
            typing.remove();
            appendMsg('Fitur AI sedang dalam pengembangan. Pesan Anda: "' + text + '"', 'bot');
        }, 1200);
    }

    aiSendBtn.addEventListener('click', sendMessage);

    aiPromptInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    aiPromptInput.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 160) + 'px';
        if (this.value.trim()) {
            aiSendBtn.classList.add('active');
            aiSendBtn.disabled = false;
        } else {
            aiSendBtn.classList.remove('active');
            aiSendBtn.disabled = true;
        }
    });
});

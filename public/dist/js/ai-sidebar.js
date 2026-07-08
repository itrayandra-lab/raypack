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

    // Restore saved width tapi pastikan sidebar tertutup dulu
    const savedWidth = localStorage.getItem('aiSidebarWidth');
    if (savedWidth) {
        aiSidebar.style.width = savedWidth + 'px';
    }
    // Selalu mulai dalam keadaan tertutup saat page load
    aiSidebar.style.right = '-' + (parseInt(aiSidebar.offsetWidth) || 400) + 'px';
    aiSidebar.classList.remove('open');
    document.body.classList.remove('ai-sidebar-open');
    if (aiCloseBtn) aiCloseBtn.style.display = 'none';
    const cp = document.querySelector('.content-page');
    if (cp) cp.style.marginRight = '';

    // ===== Open / Close =====
    function openAiSidebar() {
        aiSidebar.style.right = '0';
        aiSidebar.classList.add('open');
        aiToggleBtn.classList.add('hidden-toggle');
        document.body.classList.add('ai-sidebar-open');
        updateContentMargin(parseInt(aiSidebar.offsetWidth));
        if (aiCloseBtn) { aiCloseBtn.style.display = 'flex'; }
    }

    function closeAiSidebar() {
        const w = parseInt(aiSidebar.offsetWidth);
        aiSidebar.style.right = '-' + w + 'px';
        aiSidebar.classList.remove('open');
        aiToggleBtn.classList.remove('hidden-toggle');
        document.body.classList.remove('ai-sidebar-open');
        const cp = document.querySelector('.content-page');
        if (cp) cp.style.marginRight = '';
        if (aiCloseBtn) { aiCloseBtn.style.display = 'none'; }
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
    let selectedModel = { model: 'default', brain: '', prompt: '' };

    function applyModelSelection(item) {
        document.querySelectorAll('.ai-model-item').forEach(i => i.classList.remove('active'));
        item.classList.add('active');
        aiModelLabel.textContent = item.querySelector('.ai-model-name').textContent;
        selectedModel = {
            model:  item.dataset.model  || 'default',
            brain:  item.dataset.brain  || '',
            prompt: item.dataset.prompt || '',
        };
    }

    // Restore dari localStorage
    var savedModelId = localStorage.getItem('aiSelectedModelId');
    var savedModelName = localStorage.getItem('aiSelectedModelName');
    var restored = false;
    if (savedModelId) {
        var savedItem = document.querySelector('.ai-model-item[data-id="' + savedModelId + '"]');
        if (savedItem) { applyModelSelection(savedItem); restored = true; }
    }
    if (!restored && savedModelName === 'default') {
        var defaultItem = document.querySelector('.ai-model-item[data-model="default"]');
        if (defaultItem) { applyModelSelection(defaultItem); restored = true; }
    }
    if (!restored) {
        var defaultItem = document.querySelector('.ai-model-item[data-model="default"]');
        if (defaultItem) { applyModelSelection(defaultItem); }
    }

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
            applyModelSelection(this);
            // Simpan ke localStorage
            var modelId = this.dataset.id || '';
            var modelName = this.dataset.model || 'default';
            localStorage.setItem('aiSelectedModelId', modelId);
            localStorage.setItem('aiSelectedModelName', modelName);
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

    function inlineFormat(text) {
        // Bold **text**
        text = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        // Italic *text* (tidak menabrak bold)
        text = text.replace(/(?<!\*)\*(?!\*)(.*?)(?<!\*)\*(?!\*)/g, '<em>$1</em>');
        // Inline code `code`
        text = text.replace(/`([^`]+)`/g, '<code>$1</code>');
        // Markdown link [text](url)
        text = text.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
        // Plain URL (http/https)
        text = text.replace(/(?<!href=")https?:\/\/[^\s<]+/g, '<a href="$&" target="_blank" rel="noopener">$&</a>');
        return text;
    }

    function markdownToHtml(text) {
        var lines = text.split('\n');
        var result = [];
        var inTable = false;
        var tableRows = [];
        var listBuffer = [];

        function flushList() {
            if (listBuffer.length) {
                result.push('<ul class="ai-list">' + listBuffer.join('') + '</ul>');
                listBuffer = [];
            }
        }

        function flushTable() {
            if (inTable && tableRows.length) {
                result.push(buildTable(tableRows));
                inTable = false;
                tableRows = [];
            }
        }

        for (var i = 0; i < lines.length; i++) {
            var raw  = lines[i];
            var line = raw.trim();

            // Tabel (format: | col1 | col2 | atau col1 | col2)
            if ((line.startsWith('|') && line.endsWith('|')) || /^[^|]+\|[^|]+/.test(line)) {
                flushList();
                if (/^[\s\-|:+]+$/.test(line)) continue; // separator row
                if (!inTable) { inTable = true; tableRows = []; }
                var cells = (line.startsWith('|') ? line.slice(1, -1) : line).split('|').map(function(c) { return inlineFormat(c.trim()); });
                tableRows.push(cells);
                continue;
            }

            flushTable();

            // Heading ### (h3)
            if (/^###\s/.test(line)) {
                flushList();
                result.push('<div class="ai-h3">' + inlineFormat(line.replace(/^###\s+/, '')) + '</div>');
                continue;
            }
            // Heading ## (h2)
            if (/^##\s/.test(line)) {
                flushList();
                result.push('<div class="ai-h2">' + inlineFormat(line.replace(/^##\s+/, '')) + '</div>');
                continue;
            }
            // Heading # (h1)
            if (/^#\s/.test(line)) {
                flushList();
                result.push('<div class="ai-h1">' + inlineFormat(line.replace(/^#\s+/, '')) + '</div>');
                continue;
            }
            // Horizontal rule ---
            if (/^---+$/.test(line)) {
                flushList();
                result.push('<hr class="ai-hr">');
                continue;
            }
            // List item
            if (/^[-*]\s/.test(line)) {
                listBuffer.push('<li>' + inlineFormat(line.slice(2)) + '</li>');
                continue;
            }
            // Numbered list
            if (/^\d+\.\s/.test(line)) {
                listBuffer.push('<li>' + inlineFormat(line.replace(/^\d+\.\s/, '')) + '</li>');
                continue;
            }
            // Empty line
            if (line === '') {
                flushList();
                result.push('<br>');
                continue;
            }
            // Paragraph
            flushList();
            result.push('<p>' + inlineFormat(line) + '</p>');
        }

        flushTable();
        flushList();

        return result.join('');
    }

    function buildTable(rows) {
        if (!rows.length) return '';
        var html = '<div class="ai-table-wrap"><table class="ai-table"><thead><tr>';
        rows[0].forEach(function(cell) {
            html += '<th>' + cell + '</th>';
        });
        html += '</tr></thead><tbody>';
        for (var i = 1; i < rows.length; i++) {
            html += '<tr>';
            rows[i].forEach(function(cell) {
                html += '<td>' + cell + '</td>';
            });
            html += '</tr>';
        }
        html += '</tbody></table></div>';
        return html;
    }

    function appendMsg(text, role) {
        const welcome = aiChatBody.querySelector('.ai-welcome');
        if (welcome) welcome.remove();

        const wrap   = document.createElement('div');
        wrap.className = 'ai-msg ' + role;

        const bubble = document.createElement('div');
        bubble.className = 'ai-bubble';

        if (role === 'bot') {
            bubble.innerHTML = markdownToHtml(text);
        } else {
            bubble.textContent = text;
        }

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

        // Jika model punya brain (webhook n8n), kirim ke sana
        if (selectedModel.brain) {
            fetch(selectedModel.brain, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_query:           text,
                    custom_instruction:   selectedModel.prompt,
                })
            })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                typing.remove();
                // n8n biasanya return { output: "..." } atau { message: "..." }
                const reply = data.output || data.message || data.text || data.response || JSON.stringify(data);
                appendMsg(reply, 'bot');
            })
            .catch(function (err) {
                typing.remove();
                appendMsg('Gagal menghubungi AI. Error: ' + err.message, 'bot');
            });
        } else {
            // Default: belum ada webhook
            setTimeout(function () {
                typing.remove();
                appendMsg('Pilih model AI terlebih dahulu dari dropdown di atas.', 'bot');
            }, 600);
        }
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

    // Expose functions globally for external triggers
    window.openAiSidebar = openAiSidebar;
    window.sendAiMessage = function (text) {
        aiPromptInput.value = text;
        aiPromptInput.style.height = 'auto';
        aiPromptInput.style.height = Math.min(aiPromptInput.scrollHeight, 160) + 'px';
        aiSendBtn.classList.add('active');
        aiSendBtn.disabled = false;
        sendMessage();
    };
});

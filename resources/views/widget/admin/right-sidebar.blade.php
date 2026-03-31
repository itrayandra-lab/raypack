<!-- AI Right Sidebar -->
<div class="ai-sidebar" id="aiSidebar">
    <!-- Resize Handle -->
    <div class="ai-resize-handle" id="aiResizeHandle" title="Drag to resize"></div>

    <!-- Header -->
    <div class="ai-sidebar-header">
        <div class="ai-model-dropdown" id="aiModelDropdown">
            <button class="ai-model-trigger" id="aiModelTrigger">
                <i class="fa fa-magic"></i>
                <span id="aiModelLabel">Auto</span>
                <i class="fa fa-chevron-down ai-chevron"></i>
            </button>
            <div class="ai-model-menu" id="aiModelMenu">
                <div class="ai-model-item active" data-model="auto">
                    <div class="ai-model-info">
                        <span class="ai-model-name">Auto</span>
                        <span class="ai-model-desc">Pilih model terbaik otomatis</span>
                    </div>
                    <i class="fa fa-check ai-model-check"></i>
                </div>
                <div class="ai-model-item" data-model="gpt4">
                    <div class="ai-model-info">
                        <span class="ai-model-name">GPT-4o</span>
                        <span class="ai-model-desc">Cepat & akurat</span>
                    </div>
                    <i class="fa fa-check ai-model-check"></i>
                </div>
                <div class="ai-model-item" data-model="gemini">
                    <div class="ai-model-info">
                        <span class="ai-model-name">Gemini Pro</span>
                        <span class="ai-model-desc">Multimodal & analitik</span>
                    </div>
                    <i class="fa fa-check ai-model-check"></i>
                </div>
                <div class="ai-model-item" data-model="claude">
                    <div class="ai-model-info">
                        <span class="ai-model-name">Claude 3</span>
                        <span class="ai-model-desc">Konteks panjang</span>
                    </div>
                    <i class="fa fa-check ai-model-check"></i>
                </div>
            </div>
        </div>
        <div class="ai-header-actions">
            <button class="ai-header-btn" title="History percakapan" disabled>
                <i class="fa fa-history"></i>
            </button>
            <button class="ai-header-btn" title="Chat baru" disabled>
                <i class="fa fa-plus"></i>
            </button>
            <button class="ai-close-btn" id="aiCloseBtn" title="Tutup">
                <i class="fa fa-times"></i>
            </button>
        </div>
    </div>

    <!-- Chat Messages -->
    <div class="ai-chat-body" id="aiChatBody">
        <div class="ai-welcome">
            <div class="ai-welcome-icon">
                <i class="fa fa-magic"></i>
            </div>
            <p class="ai-welcome-title">Halo, saya AI Assistant</p>
            <p class="ai-welcome-sub">Tanyakan apa saja seputar data ERP, laporan, atau bantuan lainnya.</p>
        </div>
    </div>

    <!-- Input Area -->
    <div class="ai-chat-footer">
        <div class="ai-input-container">
            <div class="ai-input-box">
                <textarea
                    id="aiPromptInput"
                    class="ai-prompt-input"
                    placeholder="Tanyakan apa saja..."
                    rows="1"
                ></textarea>
                <div class="ai-input-toolbar">
                    <div class="ai-input-tools-left">
                        <button class="ai-tool-btn" title="Lampirkan file" disabled>
                            <i class="fa fa-paperclip"></i>
                        </button>
                        <button class="ai-tool-btn" title="Mikrofon" disabled>
                            <i class="fa fa-microphone"></i>
                        </button>
                    </div>
                    <button class="ai-send-btn" id="aiSendBtn" title="Kirim" disabled>
                        <i class="fa fa-arrow-up"></i>
                    </button>
                </div>
            </div>
        </div>
        <p class="ai-disclaimer">AI dapat membuat kesalahan. Periksa info penting.</p>
    </div>
</div>

<!-- AI Toggle Button (fixed, outside sidebar) -->
<div class="ai-toggle-btn" id="aiToggleBtn" title="AI Assistant">
    <i class="fa fa-magic"></i>
    <span>AI</span>
</div>

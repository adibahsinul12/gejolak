<div class="harpa-chat-wrap no-print" id="harpa-chat-wrap" data-endpoint="{{ route('asisten.tanya') }}" data-csrf="{{ csrf_token() }}">
    <section class="harpa-chat-box" id="harpa-chat-box" role="dialog" aria-label="Asisten Data HARPA" hidden>
        <header class="harpa-chat-head">
            <div class="harpa-chat-head-info">
                <span class="harpa-chat-avatar" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                </span>
                <div>
                    <strong>Asisten Data HARPA</strong>
                    <small><span class="pulse-dot" aria-hidden="true"></span> Lokal &middot; Database &amp; BMKG</small>
                </div>
            </div>
            <button type="button" class="harpa-chat-close" id="harpa-chat-close" aria-label="Tutup Asisten HARPA">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </header>

        <div class="harpa-chat-messages" id="harpa-chat-messages">
            <div class="harpa-msg is-bot">
                <p>Halo! Saya <strong>Asisten Data HARPA</strong>. Tanyakan harga komoditas terbaru, gejolak harga, cuaca BMKG, stok, atau panduan penggunaan langsung dari database lokal.</p>
            </div>
        </div>

        <div class="harpa-chat-chips" id="harpa-chat-chips">
            <button type="button" class="harpa-chip" data-chat-prompt="Gejolak terbaru?">Gejolak terbaru?</button>
            <button type="button" class="harpa-chip" data-chat-prompt="Harga Telur Ayam Ras">Cek harga Telur</button>
            <button type="button" class="harpa-chip" data-chat-prompt="Cuaca Singkawang hari ini?">Cuaca hari ini?</button>
            <button type="button" class="harpa-chip" data-chat-prompt="Ringkasan data">Ringkasan data</button>
        </div>

        <form class="harpa-chat-form" id="harpa-chat-form">
            <input type="text" id="harpa-chat-input" maxlength="250" placeholder="Tanya harga, gejolak, cuaca..." autocomplete="off" required>
            <button type="submit" id="harpa-chat-send" aria-label="Kirim pertanyaan">Kirim</button>
        </form>
    </section>

    <button type="button" class="harpa-chat-fab is-compact" id="harpa-chat-fab" aria-expanded="false" aria-controls="harpa-chat-box" aria-label="Buka Asisten Data HARPA" title="Asisten Data HARPA">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
        <span class="harpa-chat-fab-label">Asisten</span>
    </button>
</div>

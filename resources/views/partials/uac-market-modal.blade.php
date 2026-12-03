@if(auth()->check() && auth()->user()->role === 'enumerator' && isset($pasarBantuanOpsi) && $pasarBantuanOpsi->isNotEmpty())
<div id="harpa-uac-modal" class="harpa-dialog no-print" role="alertdialog" aria-modal="true" aria-labelledby="harpa-uac-title" hidden>
    <div class="harpa-dialog-backdrop" data-uac-close></div>
    <div class="harpa-uac-box" role="document">
        <div class="harpa-uac-head">
            <span class="harpa-uac-shield" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            </span>
            <div>
                <span class="harpa-uac-kicker">Kontrol Akses Pasar &middot; Mode Bantuan Darurat</span>
                <h3 id="harpa-uac-title">Izinkan Pengisian Pasar Lain?</h3>
            </div>
        </div>

        <form method="POST" action="{{ route('bantuan-pasar.activate') }}" class="harpa-uac-body">
            @csrf
            <p class="harpa-uac-warn">
                Anda akan mengaktifkan izin sementara (<strong>30 menit</strong>) untuk membantu mengisi data pasar di luar penugasan tetap Anda.
                <strong>Seluruh aktivitas dan alasan akan dicatat di Log Aktivitas Admin.</strong>
            </p>

            <label for="uac_market_id">Pasar Tujuan Bantuan *</label>
            <select id="uac_market_id" name="market_id" required>
                <option value="">- pilih pasar yang akan dibantu -</option>
                @foreach($pasarBantuanOpsi as $pb)
                    <option value="{{ $pb->id }}">{{ $pb->nama }} ({{ ucfirst($pb->jenis) }})</option>
                @endforeach
            </select>

            <label for="uac_alasan">Alasan Pengisian (Wajib untuk Audit) *</label>
            <input id="uac_alasan" type="text" name="alasan" minlength="5" maxlength="200" placeholder="contoh: Enumerator Pasar Alianyang sedang sakit / tidak bisa dihubungi" required>

            <div class="harpa-uac-actions">
                <button type="button" class="btn secondary" data-uac-close>Tidak / Batal</button>
                <button type="submit" class="btn">Ya, Izinkan (30 Menit)</button>
            </div>
        </form>
    </div>
</div>
@endif

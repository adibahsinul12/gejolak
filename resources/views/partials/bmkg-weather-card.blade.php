<section class="card bmkg-card" aria-label="Prakiraan Cuaca BMKG Kota Singkawang">
    @if(!empty($cuaca))
        @php
            $now = $cuaca['saat_ini'];
            $dampak = $cuaca['dampak'];
            $kelasDampak = match ($dampak['tingkat']) {
                'waspada'   => 'is-waspada',
                'perhatian' => 'is-perhatian',
                default     => 'is-kondusif',
            };
        @endphp

        <div class="bmkg-top">
            <div>
                <span class="eyebrow">
                    <span class="pulse-dot" aria-hidden="true"></span>
                    Prakiraan Cuaca BMKG &middot; {{ $cuaca['lokasi'] }}
                </span>
                <div class="bmkg-sub">
                    {{ $cuaca['sub_lokasi'] }} &middot; Diperbarui {{ $cuaca['diperbarui'] }}
                    @if(!empty($cuaca['dari_cache_cadangan']))
                        &middot; <em>Data tersimpan terakhir</em>
                    @endif
                </div>
            </div>

            <div class="bmkg-dampak {{ $kelasDampak }}">
                <strong>{{ $dampak['label'] }}</strong>
                <span>{{ $dampak['pesan'] }}</span>
            </div>
        </div>

        <div class="bmkg-body">
            <div class="bmkg-now">
                <span class="bmkg-now-icon is-{{ $now['ikon'] }}" aria-hidden="true">@include('partials.bmkg-weather-icon', ['tipe' => $now['ikon'], 'ukuran' => 34])</span>
                <div>
                    <div class="bmkg-temp">{{ $now['suhu'] }}&deg;C</div>
                    <div class="bmkg-desc">{{ $now['deskripsi'] }}</div>
                    <div class="bmkg-metrics">
                        <span>Kelembapan {{ $now['kelembapan'] }}%</span>
                        <span>&middot;</span>
                        <span>Angin {{ number_format($now['angin'], 1, ',', '.') }} km/jam</span>
                    </div>
                </div>
            </div>

            @if(!empty($cuaca['berikutnya']))
                <div class="bmkg-slots">
                    @foreach($cuaca['berikutnya'] as $slot)
                        <div class="bmkg-slot">
                            <span class="bmkg-slot-time">{{ $slot['jam'] }}</span>
                            <span class="bmkg-slot-icon is-{{ $slot['ikon'] }}" aria-hidden="true">@include('partials.bmkg-weather-icon', ['tipe' => $slot['ikon'], 'ukuran' => 22])</span>
                            <strong class="bmkg-slot-temp">{{ $slot['suhu'] }}&deg;C</strong>
                            <span class="bmkg-slot-desc">{{ $slot['deskripsi'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bmkg-foot">
            <span>Sumber resmi: <strong>BMKG</strong> (Badan Meteorologi, Klimatologi, dan Geofisika)</span>
            <span>Faktor pendukung pantauan panen &amp; distribusi pangan</span>
        </div>
    @else
        <div class="bmkg-offline">
            <div>
                <span class="eyebrow">Prakiraan Cuaca BMKG &middot; Kota Singkawang</span>
                <p class="hint" style="margin: 4px 0 0;">
                    Data prakiraan cuaca BMKG belum tersedia saat ini (memerlukan koneksi internet untuk sinkronisasi otomatis).
                </p>
            </div>
        </div>
    @endif
</section>

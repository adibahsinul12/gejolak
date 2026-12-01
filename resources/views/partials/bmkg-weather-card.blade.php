@php
    $renderIkonCuaca = function (string $tipe, int $ukuran = 28): string {
        return match ($tipe) {
            'petir' => '<svg width="'.$ukuran.'" height="'.$ukuran.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 16.9A5 5 0 0 0 18 7h-1.26a8 8 0 1 0-11.62 9"/><polyline points="13 11 9 17 15 17 11 23"/></svg>',
            'hujan' => '<svg width="'.$ukuran.'" height="'.$ukuran.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 16.58A5 5 0 0 0 18 7h-1.26A8 8 0 1 0 4 15.25"/><line x1="8" y1="19" x2="8" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/><line x1="16" y1="19" x2="16" y2="21"/></svg>',
            'cerah' => '<svg width="'.$ukuran.'" height="'.$ukuran.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>',
            'cerah_berawan' => '<svg width="'.$ukuran.'" height="'.$ukuran.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v2"/><path d="M4.93 4.93l1.41 1.41"/><path d="M20 12h2"/><path d="M19.07 4.93l-1.41 1.41"/><path d="M15.947 12.65a4 4 0 0 0-5.925-4.128"/><path d="M13 22H7a5 5 0 1 1 4.9-6H13a3 3 0 0 1 0 6z"/></svg>',
            default => '<svg width="'.$ukuran.'" height="'.$ukuran.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"/></svg>',
        };
    };
@endphp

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
                <span class="bmkg-now-icon is-{{ $now['ikon'] }}" aria-hidden="true">{!! $renderIkonCuaca($now['ikon'], 34) !!}</span>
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
                            <span class="bmkg-slot-icon is-{{ $slot['ikon'] }}" aria-hidden="true">{!! $renderIkonCuaca($slot['ikon'], 22) !!}</span>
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

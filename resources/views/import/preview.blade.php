@extends('layouts.app')

@section('title', 'Pratinjau Impor')

@section('content')
<div class="card">
    <h2>Pratinjau Impor</h2>

    @if(!empty($peringatanPasar))
        <div class="alert err">
            <strong>Peringatan Validasi Pasar:</strong> {{ $peringatanPasar }}
        </div>
    @endif

    <table>
        <tr><th>Berkas</th><td>{{ $namaFile }}</td></tr>
        <tr><th>Jenis</th><td>{{ ucfirst($jenis) }}</td></tr>
        <tr><th>Pasar</th><td>{{ $pasar->nama }}</td></tr>
        <tr><th>Periode terbaca (pilihan awal)</th><td>{{ $hasil['ringkasan']['tanggal_awal'] ?? '-' }} sampai {{ $hasil['ringkasan']['tanggal_akhir'] ?? '-' }}</td></tr>
        <tr><th>Jumlah harga terbaca (pilihan awal)</th><td>{{ $hasil['ringkasan']['harga_terbaca'] }}</td></tr>
        <tr><th>Data yang sudah ada pada periode ini</th><td>{{ $sudahAda }} (akan diperbarui)</td></tr>
    </table>

    <form id="form-simpan" method="POST" action="{{ route('import.store') }}"
          onsubmit="this.querySelector('button[type=submit]').disabled = true;">
        @csrf

        <h3>Daftar Lembar dalam Berkas</h3>
        <p class="hint">Secara bawaan hanya lembar valid pertama yang dicentang untuk mencegah duplikasi dari lembar salinan (seperti "Laporan (2)" atau "Sheet1"). Centang lembar tambahan hanya jika memang berisi data berbeda.</p>

        <table>
            <thead>
                <tr>
                    <th>Impor lembar ini</th>
                    <th>Nama Lembar</th>
                    <th>Jumlah Hari</th>
                    <th>Rentang Tanggal</th>
                    <th>Jumlah Harga</th>
                    <th>Peringatan</th>
                </tr>
            </thead>
            <tbody>
            @foreach($hasil['lembar'] as $l)
                <tr>
                    <td>
                        @if($l['valid'] && $l['jumlah_harga'] > 0)
                            <input type="checkbox" name="lembar[]" value="{{ $l['nama_lembar'] }}"
                                   class="chk-inline" @checked($l['terpilih_default'])>
                        @else
                            <span class="badge nonaktif">Dilewati</span>
                        @endif
                    </td>
                    <td>{{ $l['nama_lembar_trim'] }}</td>
                    <td>{{ $l['jumlah_hari'] }}</td>
                    <td>
                        @if($l['tanggal_mulai'])
                            {{ $l['tanggal_mulai'] }} s.d. {{ $l['tanggal_akhir'] }}
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $l['jumlah_harga'] }}</td>
                    <td>
                        @if(count($l['daftar_peringatan']))
                            <ul class="peringatan-list">
                                @foreach($l['daftar_peringatan'] as $p)
                                    <li>{{ $p }}</li>
                                @endforeach
                            </ul>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        @if(!empty($ringkasBulan))
            <input type="hidden" name="filter_bulan_aktif" value="1">
            <h3>Standar Periode Per Bulan</h3>
            @if(count($ringkasBulan) > 1)
                <div class="alert info">
                    Berkas ini memuat <strong>{{ count($ringkasBulan) }} bulan sekaligus</strong>. Anda dapat mencentang semua bulan atau memilih bulan tertentu saja sebelum disimpan.
                </div>
            @endif
            <table>
                <thead>
                    <tr>
                        <th>Impor bulan ini</th>
                        <th>Bulan</th>
                        <th>Kelengkapan Hari</th>
                        <th>Rentang Tanggal</th>
                        <th>Jumlah Harga</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($ringkasBulan as $rb)
                    <tr>
                        <td>
                            <input type="checkbox" name="bulan[]" value="{{ $rb['ym'] }}" class="chk-inline" checked>
                        </td>
                        <td><strong>{{ $rb['label'] }}</strong></td>
                        <td>
                            {{ $rb['hari_terisi'] }} / {{ $rb['hari_kalender'] }} hari
                            @if($rb['lengkap'])
                                <span class="badge aktif">Lengkap</span>
                            @else
                                <span class="badge sedang">Kurang {{ $rb['hari_kurang'] }} hari</span>
                            @endif
                        </td>
                        <td>{{ $rb['tanggal_awal'] }} s.d. {{ $rb['tanggal_akhir'] }}</td>
                        <td>{{ number_format($rb['jumlah_harga'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif

        @if(!empty($previewChartPayload['komoditas']))
            <section class="import-preview-chart-card" id="import-preview-chart-card" aria-label="Pratinjau grafik sebelum disimpan">
                <div class="import-preview-chart-head">
                    <div>
                        <span class="eyebrow">Pratinjau Visual Sebelum Disimpan</span>
                        <h3 style="margin: 2px 0 0;">Grafik &amp; Perbandingan Data Impor</h3>
                    </div>

                    <div class="import-preview-controls">
                        <select id="preview-komoditas" aria-label="Pilih komoditas pratinjau">
                            @foreach($previewChartPayload['komoditas'] as $pk)
                                <option value="{{ $pk['id'] }}">{{ $pk['nama'] }}</option>
                            @endforeach
                        </select>

                        <div class="import-preview-tabs" role="tablist" aria-label="Mode perbandingan pratinjau">
                            <button type="button" class="import-preview-tab is-active" role="tab" aria-selected="true" data-preview-mode="harian">Harian</button>
                            <button type="button" class="import-preview-tab" role="tab" aria-selected="false" data-preview-mode="mingguan">Mingguan</button>
                            <button type="button" class="import-preview-tab" role="tab" aria-selected="false" data-preview-mode="bulanan">Bulanan</button>
                            <button type="button" class="import-preview-tab" role="tab" aria-selected="false" data-preview-mode="tahunan">Tahunan</button>
                        </div>
                    </div>
                </div>

                <div class="chart-box chart-box-preview">
                    <canvas id="grafik-preview-impor"></canvas>
                </div>

                <div class="import-preview-summary" id="preview-chart-summary"></div>
                <p class="hint" style="margin: 6px 0 0;">
                    Pratinjau cepat dihitung ringan di browser (tanpa skrip Python) dan otomatis mengikuti pilihan lembar &amp; bulan di atas.
                    Deteksi penuh berjalan setelah tombol <strong>Simpan ke Database</strong> diklik.
                </p>
            </section>
        @endif

        <h3>Rincian per Komoditas (Pilihan Awal)</h3>
        <table>
            <thead><tr><th>Komoditas</th><th>Hari terisi</th></tr></thead>
            <tbody>
            @forelse($hasil['ringkasan']['per_komoditas'] as $id => $jumlah)
                <tr><td>{{ $komoditas[$id] ?? $id }}</td><td>{{ $jumlah }}</td></tr>
            @empty
                <tr><td colspan="2">Belum ada data pada lembar pilihan awal.</td></tr>
            @endforelse
            </tbody>
        </table>

        @if(count($hasil['tidak_dikenal']))
            <div class="alert info">
                <strong>Informasi — Kolom tidak dikenali (diabaikan):</strong>
                {{ implode(', ', $hasil['tidak_dikenal']) }}.
                Tambahkan sebagai alias di menu Komoditas bila kolom tersebut merupakan komoditas pangan.
            </div>
        @endif

        <h3>Contoh Data (10 Baris Pertama)</h3>
        <table>
            <thead><tr><th>Tanggal</th><th>Komoditas</th><th>Harga</th></tr></thead>
            <tbody>
            @forelse($contoh as $c)
                <tr>
                    <td>{{ $c['tanggal'] }}</td>
                    <td>{{ $komoditas[$c['commodity_id']] ?? $c['commodity_id'] }}</td>
                    <td>Rp{{ number_format($c['harga'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Tidak ada contoh data.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="aksi" style="margin-top: 16px;">
            <button type="submit">Simpan ke Database</button>
            <button type="submit" form="form-batal" class="secondary">Batal</button>
        </div>
    </form>

    <form id="form-batal" method="POST" action="{{ route('import.batal') }}">
        @csrf
    </form>
</div>

@if(!empty($previewChartPayload['komoditas']))
    <script src="{{ asset('js/chart.umd.js') }}"></script>
    <script>
    (function () {
        var payload = @json($previewChartPayload);
        var selectKom = document.getElementById('preview-komoditas');
        var tabBtns = document.querySelectorAll('[data-preview-mode]');
        var canvas = document.getElementById('grafik-preview-impor');
        var summaryEl = document.getElementById('preview-chart-summary');
        if (!canvas || !selectKom || !payload || !payload.komoditas || !payload.komoditas.length) return;

        var BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        var modeAktif = 'harian';
        var chartInstance = null;

        function fmtRp(val) {
            if (val === null || val === undefined || isNaN(val)) return '-';
            return 'Rp' + Math.round(Number(val)).toLocaleString('id-ID');
        }

        function labelBulan(ym) {
            var p = String(ym).split('-');
            if (p.length !== 2) return ym;
            var m = parseInt(p[1], 10);
            return (BULAN[m] || p[1]) + ' ' + p[0];
        }

        function labelTanggal(ymd) {
            var p = String(ymd).split('-');
            if (p.length !== 3) return ymd;
            var m = parseInt(p[1], 10);
            return p[2] + ' ' + (BULAN[m] || p[1]);
        }

        function bulanSebelumnya(ym) {
            var p = String(ym).split('-');
            if (p.length !== 2) return null;
            var y = parseInt(p[0], 10);
            var m = parseInt(p[1], 10) - 1;
            if (m < 1) { m = 12; y -= 1; }
            return y + '-' + String(m).padStart(2, '0');
        }

        function ambilLembarTerpilih() {
            var set = {};
            var inputs = document.querySelectorAll('input[name="lembar[]"]');
            inputs.forEach(function (inp) {
                if (inp.checked) set[inp.value] = true;
            });
            return set;
        }

        function ambilBulanTerpilih() {
            var inputs = document.querySelectorAll('input[name="bulan[]"]');
            if (!inputs.length) return null;
            var set = {};
            inputs.forEach(function (inp) {
                if (inp.checked) set[inp.value] = true;
            });
            return set;
        }

        function ambilBarisExcelAktif(cid) {
            var semua = (payload.excel && payload.excel[cid]) ? payload.excel[cid] : [];
            var lembarSet = ambilLembarTerpilih();
            var bulanSet = ambilBulanTerpilih();
            var perTanggal = {};

            semua.forEach(function (r) {
                if (!lembarSet[r.s]) return;
                var ym = String(r.t).slice(0, 7);
                if (bulanSet !== null && !bulanSet[ym]) return;
                perTanggal[r.t] = Number(r.h);
            });

            return Object.keys(perTanggal).sort().map(function (t) {
                return { t: t, h: perTanggal[t] };
            });
        }

        function cariInfoKom(cid) {
            for (var i = 0; i < payload.komoditas.length; i++) {
                if (String(payload.komoditas[i].id) === String(cid)) return payload.komoditas[i];
            }
            return { id: cid, nama: 'Komoditas', ambang: 10 };
        }

        function rataRata(arr) {
            if (!arr.length) return null;
            var total = 0;
            for (var i = 0; i < arr.length; i++) total += arr[i];
            return total / arr.length;
        }

        function renderGrafik() {
            var cid = selectKom.value;
            var infoKom = cariInfoKom(cid);
            var ambang = Number(infoKom.ambang || 10);
            var rows = ambilBarisExcelAktif(cid);
            var hist = (payload.historis && payload.historis[cid]) ? payload.historis[cid] : { bulanan: {}, tahunan: {}, mingguan: {} };

            if (chartInstance) {
                chartInstance.destroy();
                chartInstance = null;
            }

            if (!rows.length) {
                summaryEl.innerHTML = '<span>Tidak ada data terpilih untuk <strong>' + infoKom.nama + '</strong>. Centang minimal satu lembar dan bulan di atas.</span>';
                return;
            }

            var chartType = 'line';
            var labels = [];
            var datasets = [];
            var ringkasHtml = '';

            if (modeAktif === 'harian') {
                var nilai = [];
                var warnaTitik = [];
                var radiusTitik = [];
                var jumlahLonjakan = 0;

                for (var i = 0; i < rows.length; i++) {
                    labels.push(labelTanggal(rows[i].t));
                    nilai.push(rows[i].h);
                    var warna = '#15803d';
                    var rad = 2.6;
                    if (i > 0 && rows[i - 1].h > 0) {
                        var pct = ((rows[i].h - rows[i - 1].h) / rows[i - 1].h) * 100;
                        if (pct >= ambang) {
                            warna = '#dc2626';
                            rad = 4.8;
                            jumlahLonjakan++;
                        } else if (pct <= -ambang) {
                            warna = '#ea580c';
                            rad = 4.8;
                            jumlahLonjakan++;
                        }
                    }
                    warnaTitik.push(warna);
                    radiusTitik.push(rad);
                }

                datasets.push({
                    label: infoKom.nama + ' — Berkas Impor (Rp)',
                    data: nilai,
                    borderColor: '#15803d',
                    backgroundColor: 'rgba(21, 128, 61, 0.10)',
                    fill: true,
                    borderWidth: 2.2,
                    pointBackgroundColor: warnaTitik,
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 1.4,
                    pointRadius: radiusTitik,
                    pointHoverRadius: 5.5,
                    clip: false,
                    tension: 0.22
                });

                var minH = Math.min.apply(null, nilai);
                var maxH = Math.max.apply(null, nilai);
                var avgH = rataRata(nilai);
                ringkasHtml =
                    '<span><strong>' + rows.length + ' hari</strong> terbaca</span>' +
                    '<span>Rata-rata: <strong>' + fmtRp(avgH) + '</strong></span>' +
                    '<span>Rentang: <strong>' + fmtRp(minH) + ' – ' + fmtRp(maxH) + '</strong></span>' +
                    '<span>Lonjakan &ge; ' + ambang + '%: <strong>' + jumlahLonjakan + ' hari</strong></span>';
            } else if (modeAktif === 'mingguan') {
                chartType = 'bar';
                // Ambil bulan terakhir yang ada di berkas Excel sebagai fokus perbandingan mingguan
                var ymFokus = rows[rows.length - 1].t.slice(0, 7);
                var ymLalu = bulanSebelumnya(ymFokus);
                var accMgg = { 1: [], 2: [], 3: [], 4: [], 5: [] };

                rows.forEach(function (r) {
                    if (r.t.slice(0, 7) !== ymFokus) return;
                    var hari = parseInt(r.t.slice(8, 10), 10);
                    var mgg = Math.min(5, Math.ceil(hari / 7));
                    accMgg[mgg].push(r.h);
                });

                var histMggLalu = (ymLalu && hist.mingguan && hist.mingguan[ymLalu]) ? hist.mingguan[ymLalu] : {};
                var dataBaru = [];
                var dataLalu = [];
                var adaPembanding = false;

                for (var m = 1; m <= 5; m++) {
                    var avgB = rataRata(accMgg[m]);
                    var valL = histMggLalu[m] !== undefined ? Number(histMggLalu[m]) : null;
                    if (avgB === null && valL === null) continue;
                    labels.push('Minggu ' + m);
                    dataBaru.push(avgB !== null ? Math.round(avgB) : null);
                    dataLalu.push(valL);
                    if (valL !== null) adaPembanding = true;
                }

                datasets.push({
                    label: 'Berkas Impor (' + labelBulan(ymFokus) + ')',
                    data: dataBaru,
                    backgroundColor: 'rgba(21, 128, 61, 0.82)',
                    borderRadius: 6
                });

                if (adaPembanding) {
                    datasets.push({
                        label: 'DB Bulan Sebelumnya (' + labelBulan(ymLalu) + ')',
                        data: dataLalu,
                        backgroundColor: 'rgba(100, 116, 139, 0.45)',
                        borderRadius: 6
                    });
                }

                var avgBaruAll = rataRata(dataBaru.filter(function (v) { return v !== null; }));
                var avgLaluAll = rataRata(dataLalu.filter(function (v) { return v !== null; }));
                var selisihTeks = '';
                if (avgBaruAll !== null && avgLaluAll !== null && avgLaluAll > 0) {
                    var diffPct = ((avgBaruAll - avgLaluAll) / avgLaluAll) * 100;
                    selisihTeks = '<span>Perubahan vs ' + labelBulan(ymLalu) + ': <strong>' + (diffPct >= 0 ? '+' : '') + diffPct.toFixed(1) + '%</strong></span>';
                } else {
                    selisihTeks = '<span>Belum ada data ' + labelBulan(ymLalu) + ' di DB sebagai pembanding mingguan.</span>';
                }

                ringkasHtml =
                    '<span>Fokus bulan: <strong>' + labelBulan(ymFokus) + '</strong></span>' +
                    '<span>Rata-rata berkas: <strong>' + fmtRp(avgBaruAll) + '</strong></span>' +
                    selisihTeks;
            } else if (modeAktif === 'bulanan') {
                chartType = 'bar';
                var accExcelBln = {};
                rows.forEach(function (r) {
                    var ym = r.t.slice(0, 7);
                    if (!accExcelBln[ym]) accExcelBln[ym] = [];
                    accExcelBln[ym].push(r.h);
                });

                var semuaBulanMap = {};
                Object.keys(hist.bulanan || {}).forEach(function (ym) { semuaBulanMap[ym] = true; });
                Object.keys(accExcelBln).forEach(function (ym) { semuaBulanMap[ym] = true; });

                var semuaBulan = Object.keys(semuaBulanMap).sort();
                if (semuaBulan.length > 12) {
                    semuaBulan = semuaBulan.slice(-12);
                }

                var dataDbBln = [];
                var dataExBln = [];
                semuaBulan.forEach(function (ym) {
                    labels.push(labelBulan(ym));
                    dataDbBln.push(hist.bulanan && hist.bulanan[ym] !== undefined ? Number(hist.bulanan[ym]) : null);
                    dataExBln.push(accExcelBln[ym] ? Math.round(rataRata(accExcelBln[ym])) : null);
                });

                datasets.push({
                    label: 'Historis Database (Rp)',
                    data: dataDbBln,
                    backgroundColor: 'rgba(100, 116, 139, 0.45)',
                    borderRadius: 6
                });
                datasets.push({
                    label: 'Berkas Impor (Rp)',
                    data: dataExBln,
                    backgroundColor: 'rgba(21, 128, 61, 0.85)',
                    borderRadius: 6
                });

                var ymTerakhir = Object.keys(accExcelBln).sort().pop();
                var rataExTerakhir = rataRata(accExcelBln[ymTerakhir] || []);
                var ymPrev = bulanSebelumnya(ymTerakhir);
                var rataDbPrev = (ymPrev && hist.bulanan && hist.bulanan[ymPrev] !== undefined) ? Number(hist.bulanan[ymPrev]) : null;
                var infoBanding = rataDbPrev
                    ? '<span>vs ' + labelBulan(ymPrev) + ' (' + fmtRp(rataDbPrev) + '): <strong>' + (((rataExTerakhir - rataDbPrev) / rataDbPrev) * 100 >= 0 ? '+' : '') + (((rataExTerakhir - rataDbPrev) / rataDbPrev) * 100).toFixed(1) + '%</strong></span>'
                    : '<span>Menampilkan hingga 12 bulan terakhir pada pasar ini.</span>';

                ringkasHtml =
                    '<span>Bulan impor: <strong>' + labelBulan(ymTerakhir) + ' (' + fmtRp(rataExTerakhir) + ')</strong></span>' +
                    infoBanding;
            } else {
                chartType = 'bar';
                var accExcelThn = {};
                rows.forEach(function (r) {
                    var th = r.t.slice(0, 4);
                    if (!accExcelThn[th]) accExcelThn[th] = [];
                    accExcelThn[th].push(r.h);
                });

                var semuaTahunMap = {};
                Object.keys(hist.tahunan || {}).forEach(function (th) { semuaTahunMap[th] = true; });
                Object.keys(accExcelThn).forEach(function (th) { semuaTahunMap[th] = true; });

                var semuaTahun = Object.keys(semuaTahunMap).sort();
                var dataDbThn = [];
                var dataExThn = [];

                semuaTahun.forEach(function (th) {
                    labels.push('Tahun ' + th);
                    dataDbThn.push(hist.tahunan && hist.tahunan[th] !== undefined ? Number(hist.tahunan[th]) : null);
                    dataExThn.push(accExcelThn[th] ? Math.round(rataRata(accExcelThn[th])) : null);
                });

                datasets.push({
                    label: 'Rata-Rata Tahunan DB (Rp)',
                    data: dataDbThn,
                    backgroundColor: 'rgba(100, 116, 139, 0.45)',
                    borderRadius: 6
                });
                datasets.push({
                    label: 'Rata-Rata Berkas Impor (Rp)',
                    data: dataExThn,
                    backgroundColor: 'rgba(21, 128, 61, 0.85)',
                    borderRadius: 6
                });

                var thTerakhir = Object.keys(accExcelThn).sort().pop();
                var rataThEx = rataRata(accExcelThn[thTerakhir] || []);
                var thPrev = String(parseInt(thTerakhir, 10) - 1);
                var rataThPrev = (hist.tahunan && hist.tahunan[thPrev] !== undefined) ? Number(hist.tahunan[thPrev]) : null;
                var bandingTh = rataThPrev
                    ? '<span>vs Tahun ' + thPrev + ' (' + fmtRp(rataThPrev) + '): <strong>' + (((rataThEx - rataThPrev) / rataThPrev) * 100 >= 0 ? '+' : '') + (((rataThEx - rataThPrev) / rataThPrev) * 100).toFixed(1) + '%</strong></span>'
                    : '<span>Belum ada data tahun ' + thPrev + ' di database.</span>';

                ringkasHtml =
                    '<span>Tahun berkas: <strong>' + thTerakhir + ' (' + fmtRp(rataThEx) + ')</strong></span>' +
                    bandingTh;
            }

            summaryEl.innerHTML = ringkasHtml;

            chartInstance = new Chart(canvas, {
                type: chartType,
                data: { labels: labels, datasets: datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            labels: { boxWidth: 14, font: { size: 12 } }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (c) {
                                    if (c.parsed.y === null || c.parsed.y === undefined) return '';
                                    return c.dataset.label + ': ' + fmtRp(c.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: {
                                autoSkip: true,
                                maxTicksLimit: 10,
                                maxRotation: 0,
                                minRotation: 0
                            }
                        },
                        y: {
                            beginAtZero: false,
                            grace: '8%',
                            ticks: {
                                callback: function (v) { return fmtRp(v); }
                            }
                        }
                    }
                }
            });
        }

        selectKom.addEventListener('change', renderGrafik);
        tabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                modeAktif = btn.dataset.previewMode || 'harian';
                tabBtns.forEach(function (b) {
                    var aktif = b === btn;
                    b.classList.toggle('is-active', aktif);
                    b.setAttribute('aria-selected', aktif ? 'true' : 'false');
                });
                renderGrafik();
            });
        });

        document.querySelectorAll('input[name="lembar[]"], input[name="bulan[]"]').forEach(function (chk) {
            chk.addEventListener('change', renderGrafik);
        });

        renderGrafik();
    })();
    </script>
@endif
@endsection

"""
Deteksi anomali harga pangan menggunakan Isolation Forest (scikit-learn).
Dijalankan oleh Laravel melalui: php artisan harpa:iforest
"""

import argparse
import os
import sys
import numpy as np
import pandas as pd
from sklearn.ensemble import IsolationForest


KOLOM_FITUR = ["pct_1h", "pct_7h", "selisih_rata7", "std7", "rasio_rata30"]
KOLOM_WAJIB = ["tanggal", "commodity_id", "market_id", "jenis"] + KOLOM_FITUR
KOLOM_OUTPUT = ["tanggal", "commodity_id", "market_id", "jenis", "skor", "label"]


def main() -> int:
    parser = argparse.ArgumentParser(description="Isolation Forest untuk deteksi gejolak harga pangan HARPA")
    parser.add_argument("--input", required=True, help="Path berkas CSV fitur masukan")
    parser.add_argument("--output", required=True, help="Path berkas CSV hasil keluaran")
    parser.add_argument("--contamination", type=float, default=0.05, help="Proporsi anomali (default 0.05)")
    parser.add_argument("--min-rows", type=int, default=30, help="Minimal jumlah baris per kelompok (default 30)")
    args = parser.parse_args()

    if not (0.0 < args.contamination <= 0.5):
        print("Parameter --contamination harus berada pada rentang (0, 0.5].", file=sys.stderr)
        return 1

    if args.min_rows < 2:
        print("Parameter --min-rows minimal 2.", file=sys.stderr)
        return 1

    if not os.path.isfile(args.input):
        print(f"Berkas masukan tidak ditemukan: {args.input}", file=sys.stderr)
        return 1

    df = pd.read_csv(args.input)

    kolom_kurang = [k for k in KOLOM_WAJIB if k not in df.columns]
    if kolom_kurang:
        print(f"Kolom wajib tidak ditemukan pada CSV masukan: {', '.join(kolom_kurang)}", file=sys.stderr)
        return 1

    os.makedirs(os.path.dirname(os.path.abspath(args.output)), exist_ok=True)

    if df.empty:
        pd.DataFrame(columns=KOLOM_OUTPUT).to_csv(args.output, index=False)
        print("Input kosong. Kelompok diproses: 0, dilewati: 0.")
        return 0

    hasil_list = []
    diproses = 0
    dilewati = 0

    for (commodity_id, market_id, jenis), grup in df.groupby(["commodity_id", "market_id", "jenis"], sort=False):
        grup_bersih = grup.copy()
        for kol in KOLOM_FITUR:
            grup_bersih[kol] = pd.to_numeric(grup_bersih[kol], errors="coerce")
        grup_bersih[KOLOM_FITUR] = grup_bersih[KOLOM_FITUR].replace([np.inf, -np.inf], np.nan)
        grup_bersih = grup_bersih.dropna(subset=KOLOM_FITUR)
        if len(grup_bersih) < args.min_rows:
            dilewati += 1
            continue

        diproses += 1
        X = grup_bersih[KOLOM_FITUR].astype(float)

        model = IsolationForest(
            n_estimators=100,
            max_samples="auto",
            contamination=args.contamination,
            random_state=42,
        )
        model.fit(X)

        # Pada decision_function(), semakin kecil/negatif nilai skor, semakin kuat indikasi anomali.
        # Pada predict(), -1 berarti anomali dan 1 berarti normal.
        grup_bersih["skor"] = model.decision_function(X).round(6)
        grup_bersih["label"] = model.predict(X).astype(int)

        hasil_list.append(grup_bersih[KOLOM_OUTPUT])

    if hasil_list:
        out_df = pd.concat(hasil_list, ignore_index=True)
    else:
        out_df = pd.DataFrame(columns=KOLOM_OUTPUT)

    out_df.to_csv(args.output, index=False)
    print(f"Selesai. Kelompok diproses: {diproses}, dilewati (< {args.min_rows} baris): {dilewati}, total baris keluaran: {len(out_df)}.")
    return 0


if __name__ == "__main__":
    sys.exit(main())

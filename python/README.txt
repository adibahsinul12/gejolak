PANDUAN PEMASANGAN PYTHON UNTUK ISOLATION FOREST (HARPA)
=========================================================

1. Pastikan Python 3.10+ sudah terpasang di Windows.
   Cek di PowerShell:
       python --version

2. Buat lingkungan virtual (venv) di dalam folder proyek HARPA:
       python -m venv python/venv

3. Aktifkan venv (PowerShell):
       python\venv\Scripts\activate

4. Pasang paket yang dibutuhkan:
       pip install -r python/requirements.txt

5. (Opsional) Jika Python terpasang di lokasi khusus, tambahkan di file .env:
       HARPA_PYTHON_BIN=C:\Path\Ke\python.exe

6. Jalankan pipeline lengkap dari folder proyek Laravel:
       php artisan harpa:iforest

Catatan: Folder python/venv dan storage/app/ml sudah masuk .gitignore
sehingga tidak ikut ter-commit ke Git.

<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\OrgMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class OrgStructureController extends Controller
{
    private function folderFoto(): string
    {
        $dir = storage_path('app/struktur_foto');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public function photo(OrgMember $orgMember)
    {
        if (! $orgMember->foto_path) {
            abort(404);
        }

        $folderReal = realpath($this->folderFoto());
        $namaAman = basename($orgMember->foto_path);
        $path = $this->folderFoto().DIRECTORY_SEPARATOR.$namaAman;
        $pathReal = realpath($path);

        if (! $folderReal || ! $pathReal || ! str_starts_with($pathReal, $folderReal.DIRECTORY_SEPARATOR) || ! is_file($pathReal)) {
            abort(404);
        }

        return response()->file($pathReal, [
            'Cache-Control'          => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function index()
    {
        $members = OrgMember::with('parent')->orderBy('parent_id')->orderBy('urutan')->orderBy('id')->get();
        $orgTree = OrgMember::pohon();

        return view('struktur.index', compact('members', 'orgTree'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:org_members,id'],
            'jabatan'   => ['required', 'string', 'max:120'],
            'nama'      => ['nullable', 'string', 'max:120'],
            'tugas'     => ['nullable', 'string', 'max:1000'],
            'urutan'    => ['nullable', 'integer', 'min:0', 'max:999'],
            'foto'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
        ], [
            'jabatan.required' => 'Nama jabatan wajib diisi.',
            'foto.image'       => 'Berkas foto harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto.max'         => 'Ukuran foto maksimal 2 MB.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $this->simpanFoto($request->file('foto'));
        }

        $member = OrgMember::create([
            'parent_id' => $data['parent_id'] ?? null,
            'jabatan'   => trim($data['jabatan']),
            'nama'      => filled($data['nama'] ?? null) ? trim($data['nama']) : null,
            'tugas'     => filled($data['tugas'] ?? null) ? trim($data['tugas']) : null,
            'foto_path' => $fotoPath,
            'urutan'    => (int) ($data['urutan'] ?? 0),
        ]);

        ActivityLog::catat('struktur_tambah', "Menambahkan posisi struktur: {$member->jabatan}.");

        return redirect()->route('struktur.index')->with('ok', 'Posisi struktur organisasi berhasil ditambahkan.');
    }

    public function update(Request $request, OrgMember $orgMember)
    {
        $data = $request->validate([
            'parent_id'  => ['nullable', 'integer', 'exists:org_members,id'],
            'jabatan'    => ['required', 'string', 'max:120'],
            'nama'       => ['nullable', 'string', 'max:120'],
            'tugas'      => ['nullable', 'string', 'max:1000'],
            'urutan'     => ['nullable', 'integer', 'min:0', 'max:999'],
            'foto'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ], [
            'jabatan.required' => 'Nama jabatan wajib diisi.',
            'foto.image'       => 'Berkas foto harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto.max'         => 'Ukuran foto maksimal 2 MB.',
        ]);

        $parentId = isset($data['parent_id']) && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null;
        if ($orgMember->adalahKeturunanAtauDiri($parentId)) {
            return back()->withErrors(['parent_id' => 'Atasan tidak boleh mengarah ke diri sendiri atau bawahannya.']);
        }

        $fotoPath = $orgMember->foto_path;

        if ($request->boolean('hapus_foto') && $fotoPath) {
            $this->hapusBerkasFoto($fotoPath);
            $fotoPath = null;
        }

        if ($request->hasFile('foto')) {
            if ($fotoPath) {
                $this->hapusBerkasFoto($fotoPath);
            }
            $fotoPath = $this->simpanFoto($request->file('foto'));
        }

        $orgMember->update([
            'parent_id' => $parentId,
            'jabatan'   => trim($data['jabatan']),
            'nama'      => filled($data['nama'] ?? null) ? trim($data['nama']) : null,
            'tugas'     => filled($data['tugas'] ?? null) ? trim($data['tugas']) : null,
            'foto_path' => $fotoPath,
            'urutan'    => (int) ($data['urutan'] ?? 0),
        ]);

        ActivityLog::catat('struktur_ubah', "Memperbarui posisi struktur: {$orgMember->jabatan}.");

        return redirect()->route('struktur.index')->with('ok', 'Data struktur organisasi berhasil diperbarui.');
    }

    public function destroy(OrgMember $orgMember)
    {
        $jabatan = $orgMember->jabatan;
        if ($orgMember->foto_path) {
            $this->hapusBerkasFoto($orgMember->foto_path);
        }
        $orgMember->delete();

        ActivityLog::catat('struktur_hapus', "Menghapus posisi struktur: {$jabatan}.");

        return redirect()->route('struktur.index')->with('ok', "Posisi \"{$jabatan}\" berhasil dihapus.");
    }

    private function simpanFoto($file): string
    {
        $ext = strtolower((string) ($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg'));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $namaFile = 'org_'.Str::random(16).'.'.$ext;
        $file->move($this->folderFoto(), $namaFile);

        return $namaFile;
    }

    private function hapusBerkasFoto(string $fotoPath): void
    {
        $path = $this->folderFoto().DIRECTORY_SEPARATOR.basename($fotoPath);
        if (is_file($path)) {
            File::delete($path);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Market;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('market')->orderBy('role')->orderBy('name')->get();
        $resetRequests = PasswordResetRequest::with('user')
            ->where('status', 'menunggu')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.users.index', compact('users', 'resetRequests'));
    }

    public function create()
    {
        return view('admin.users.form', [
            'user'    => new User(['role' => 'enumerator', 'aktif' => true]),
            'markets' => Market::aktif()->orderBy('jenis')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $data['password'] = $request->validate(['password' => ['required', 'min:6', 'confirmed']])['password'];

        User::create($data);

        return redirect()->route('admin.users.index')->with('ok', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'user'    => $user,
            'markets' => Market::aktif()->orderBy('jenis')->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->data($request, $user);

        // Password hanya diganti kalau diisi.
        if ($request->filled('password')) {
            $data['password'] = $request->validate(['password' => ['min:6', 'confirmed']])['password'];
        }

        // Pengaman: admin tidak boleh menurunkan atau menonaktifkan dirinya sendiri.
        if ($user->id === auth()->id()) {
            $data['role']  = $user->role;
            $data['aktif'] = true;
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('ok', 'Pengguna berhasil diperbarui.');
    }

    // Tidak menghapus, hanya menonaktifkan.
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['nama' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->update(['aktif' => false]);
        $this->putusSesiPengguna($user->id);

        return redirect()->route('admin.users.index')->with('ok', 'Pengguna dinonaktifkan.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password_baru' => ['required', 'string', 'min:6'],
        ], [
            'password_baru.required' => 'Kata sandi baru wajib diisi.',
            'password_baru.min'      => 'Kata sandi baru minimal 6 karakter.',
        ]);

        $user->update(['password' => $data['password_baru']]);
        $this->putusSesiPengguna($user->id);

        PasswordResetRequest::where('user_id', $user->id)
            ->where('status', 'menunggu')
            ->update([
                'status'         => 'selesai',
                'ditangani_oleh' => auth()->id(),
                'ditangani_pada' => now(),
            ]);

        ActivityLog::catat('reset_password_admin', "Admin mereset kata sandi pengguna '{$user->username}'.", auth()->id());

        return redirect()->route('admin.users.index')
            ->with('ok', "Kata sandi untuk {$user->name} ({$user->username}) berhasil direset.");
    }

    public function dismissResetRequest(PasswordResetRequest $resetRequest)
    {
        if ($resetRequest->status === 'menunggu') {
            $resetRequest->update([
                'status'         => 'ditolak',
                'ditangani_oleh' => auth()->id(),
                'ditangani_pada' => now(),
            ]);
        }

        return redirect()->route('admin.users.index')->with('ok', 'Permintaan reset kata sandi telah ditutup.');
    }

    private function putusSesiPengguna(int $userId): void
    {
        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $userId)->delete();
        }
    }

    private function data(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name'          => ['required', 'max:100'],
            'username'      => ['required', 'alpha_dash', 'min:3', 'max:50', Rule::unique('users', 'username')->ignore($user?->id)],
            'role'          => ['required', 'in:admin,enumerator,pimpinan'],
            'jenis_default' => ['nullable', 'in:produsen,konsumen'],
            'market_id'     => ['nullable', 'exists:markets,id'],
        ]);

        $data['aktif'] = $request->boolean('aktif');

        // Hanya enumerator yang punya jenis bawaan dan pasar.
        if ($data['role'] !== 'enumerator') {
            $data['jenis_default'] = null;
            $data['market_id']     = null;
        }

        return $data;
    }
}
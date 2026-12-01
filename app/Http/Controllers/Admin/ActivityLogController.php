<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $aksi = trim((string) $request->input('aksi', ''));

        $logs = ActivityLog::with('user')
            ->when($aksi !== '', fn ($q) => $q->where('aksi', $aksi))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $daftarAksi = ActivityLog::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');

        return view('admin.activity-logs.index', compact('logs', 'daftarAksi', 'aksi'));
    }
}

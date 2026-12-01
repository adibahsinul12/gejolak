<?php

namespace App\Providers;

use App\Models\OrgMember;
use App\Models\PasswordResetRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('partials.about-harpa-modal', function ($view) {
            $orgTree = collect();
            try {
                if (Schema::hasTable('org_members')) {
                    $orgTree = OrgMember::pohon();
                }
            } catch (\Throwable $e) {
                $orgTree = collect();
            }

            $view->with('orgTree', $orgTree);
        });

        View::composer('layouts.app', function ($view) {
            $pendingResetCount = 0;
            try {
                $user = auth()->user();
                if ($user && $user->isAdmin() && Schema::hasTable('password_reset_requests')) {
                    $pendingResetCount = PasswordResetRequest::where('status', 'menunggu')->count();
                }
            } catch (\Throwable $e) {
                $pendingResetCount = 0;
            }

            $view->with('pendingResetCount', $pendingResetCount);
        });
    }
}

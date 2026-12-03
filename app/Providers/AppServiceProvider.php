<?php

namespace App\Providers;

use App\Models\AlertReason;
use App\Models\AppSetting;
use App\Models\Import;
use App\Models\Market;
use App\Models\OrgMember;
use App\Models\PasswordResetRequest;
use App\Models\PriceAlert;
use App\Policies\AlertReasonPolicy;
use App\Policies\ImportPolicy;
use App\Policies\PriceAlertPolicy;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(PriceAlert::class, PriceAlertPolicy::class);
        Gate::policy(AlertReason::class, AlertReasonPolicy::class);
        Gate::policy(Import::class, ImportPolicy::class);
        View::composer('partials.about-harpa-modal', function ($view) {
            $orgTree = collect();
            $tampilkanLandingPresentasi = true;
            try {
                if (Schema::hasTable('org_members')) {
                    $orgTree = OrgMember::pohon();
                }
                if (Schema::hasTable('app_settings')) {
                    $tampilkanLandingPresentasi = AppSetting::getValue('tampilkan_landing_presentasi', '1') === '1';
                }
            } catch (\Throwable $e) {
                $orgTree = collect();
            }

            $view->with('orgTree', $orgTree)
                ->with('tampilkanLandingPresentasi', $tampilkanLandingPresentasi);
        });

        View::composer('layouts.app', function ($view) {
            $pendingResetCount = 0;
            $pasarBantuanOpsi = collect();
            $bantuanAktif = null;
            try {
                $user = auth()->user();
                if ($user && $user->isAdmin() && Schema::hasTable('password_reset_requests')) {
                    $pendingResetCount = PasswordResetRequest::where('status', 'menunggu')->count();
                }
                if ($user && $user->role === 'enumerator' && Schema::hasTable('markets')) {
                    $bantuanAktif = $user->activeEmergencyMarket();
                    $sudahPunya = $user->allowedMarketIds();
                    $pasarBantuanOpsi = Market::aktif()
                        ->when(! empty($sudahPunya), fn ($q) => $q->whereNotIn('id', $sudahPunya))
                        ->orderBy('jenis')
                        ->orderBy('nama')
                        ->get();
                }
            } catch (\Throwable $e) {
                $pendingResetCount = 0;
                $pasarBantuanOpsi = collect();
            }

            $view->with('pendingResetCount', $pendingResetCount)
                ->with('pasarBantuanOpsi', $pasarBantuanOpsi)
                ->with('bantuanAktif', $bantuanAktif);
        });
    }
}

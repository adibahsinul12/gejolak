<?php

namespace App\Providers;

use App\Models\OrgMember;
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
    }
}

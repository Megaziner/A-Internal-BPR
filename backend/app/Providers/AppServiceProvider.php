<?php
namespace App\Providers;
use App\Models\User;
use App\Domain\Access;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
    public function boot(): void {
        Gate::define('read-record', [Access::class,'read']);
        Gate::define('review-record', [Access::class,'review']);
        Gate::define('manage-catalog',fn(User $u)=>$u->active && $u->hasRole('admin'));
        if (str_starts_with(config('app.url',''),'https://')) \Illuminate\Support\Facades\URL::forceScheme('https');
    }
}

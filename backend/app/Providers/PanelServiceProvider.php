<?php
namespace App\Providers;
use App\Filament\Pages\Workspace;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\Http\Middleware\{Authenticate,DisableBladeIconComponents,DispatchServingFilamentEvent};
use Illuminate\Cookie\Middleware\{EncryptCookies,AddQueuedCookiesToResponse};
use Illuminate\Session\Middleware\{StartSession,AuthenticateSession};
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
class PanelServiceProvider extends PanelProvider {
    public function panel(Panel $panel): Panel {
        return $panel->default()->id('monitor')->path('panel')->login()->brandName('Bank Kotabaru')->brandLogo(fn()=>view('panel.brand'))->darkMode(false)
            ->topbar(false)->maxContentWidth(Width::Full)
            ->colors(['primary'=>\Filament\Support\Colors\Color::Blue])->viteTheme('resources/css/panel.css')
            ->pages([Workspace::class])->middleware([EncryptCookies::class,AddQueuedCookiesToResponse::class,StartSession::class,
                AuthenticateSession::class,ShareErrorsFromSession::class,PreventRequestForgery::class,SubstituteBindings::class,
                DisableBladeIconComponents::class,DispatchServingFilamentEvent::class])->authMiddleware([Authenticate::class], isPersistent:true);
    }
}

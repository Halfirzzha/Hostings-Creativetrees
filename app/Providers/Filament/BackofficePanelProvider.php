<?php

namespace App\Providers\Filament;

use App\Filament\Auth\TreesLogin;
use App\Filament\Widgets\BillingStatsOverview;
use App\Filament\Widgets\HostingStatsOverview;
use App\Filament\Widgets\ProvisioningActivityWidget;
use App\Filament\Widgets\RecentOrdersWidget;
use App\Filament\Widgets\RevenueChartWidget;
use App\Filament\Widgets\SystemHealthWidget;
use App\Http\Middleware\EnforceMaxSessionAge;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class BackofficePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('creative')
            ->path('creative')
            ->login(TreesLogin::class)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->brandName('Creative Trees Portal')
            ->plugin(FilamentShieldPlugin::make())
            ->navigationGroups([
                NavigationGroup::make('Infrastructure')
                    ->collapsible(false),

                NavigationGroup::make('Customers')
                    ->collapsible(false),

                NavigationGroup::make('Billing & Payments')
                    ->collapsible(false),

                NavigationGroup::make('Automation')
                    ->collapsible(false),

                NavigationGroup::make('System Settings')
                    ->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                BillingStatsOverview::class,
                HostingStatsOverview::class,
                SystemHealthWidget::class,
                RevenueChartWidget::class,
                RecentOrdersWidget::class,
                ProvisioningActivityWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnforceMaxSessionAge::class,
            ]);
    }
}

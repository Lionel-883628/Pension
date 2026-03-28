<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class CustomerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('customer')
            ->path('customer')
            ->login()
            ->registration()
            ->brandName('RIB PENSION - Customer Portal')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->collapsibleNavigationGroups()
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->renderHook(
                'panels::head.end',
                fn (): string => \Illuminate\Support\Facades\Blade::render('
                    <style>
                        /* Dashboard - Amber */
                        .fi-sidebar-item-btn[href$="/customer"] .fi-sidebar-item-icon { color: #FBBF24 !important; }
                        
                        /* Members - Sky Blue */
                        .fi-sidebar-item-btn[href*="/members"] .fi-sidebar-item-icon { color: #0EA5E9 !important; }
                        
                        /* Contributions - Emerald Green */
                        .fi-sidebar-item-btn[href*="/contribution-schedules"] .fi-sidebar-item-icon { color: #10B981 !important; }

                        /* My Fund - Indigo */
                        .fi-sidebar-item-btn[href*="/my-fund"] .fi-sidebar-item-icon { color: #6366F1 !important; }

                        /* Reports - Rose */
                        .fi-sidebar-item-btn[href*="/reports/"] .fi-sidebar-item-icon { color: #F43F5E !important; }

                        /* Settings - Indigo/Purple */
                        .fi-sidebar-item-btn[href*="/user-management"] .fi-sidebar-item-icon { color: #6366F1 !important; }

                        /* Premium Hover & Active Effects */
                        .fi-sidebar-item-btn:hover .fi-sidebar-item-icon,
                        .fi-sidebar-item-btn.fi-active .fi-sidebar-item-icon {
                            filter: drop-shadow(0 0 8px currentColor);
                            transform: scale(1.1);
                            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                        }

                        /* Sidebar Text for Active Items */
                        .fi-sidebar-item-btn.fi-active .fi-sidebar-item-label {
                            font-weight: 700 !important;
                            letter-spacing: 0.025em;
                        }
                    </style>
                '),
            )
            ->discoverResources(in: app_path('Filament/Customer/Resources'), for: 'App\\Filament\\Customer\\Resources')
            ->discoverPages(in: app_path('Filament/Customer/Pages'), for: 'App\\Filament\\Customer\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Customer/Widgets'), for: 'App\\Filament\\Customer\\Widgets')
            ->widgets([
                \App\Filament\Customer\Widgets\CustomerStatsOverview::class,
                \App\Filament\Customer\Widgets\CustomerMemberGrowthChart::class,
                \App\Filament\Customer\Widgets\CustomerContributionTrendsChart::class,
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
            ]);
    }
}

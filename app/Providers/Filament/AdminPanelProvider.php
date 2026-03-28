<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\ClaimsByTypeChart;
use App\Filament\Widgets\ContributionsByFundChart;
use App\Filament\Widgets\ContributionTrendsChart;
use App\Filament\Widgets\MemberGrowthChart;
use App\Filament\Widgets\RecentMembersWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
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
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('RIB PENSION')
            ->colors([
                'primary' => Color::Indigo,
                'danger' => Color::Red,
                'info' => Color::Blue,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->navigationGroups([
                'Members',
                'Contributions',
                'Processing',
                'Fund Management',
                'Reports',
                'Settings',
                'System',
            ])
            ->collapsibleNavigationGroups()
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                StatsOverviewWidget::class,
                ContributionTrendsChart::class,
                ClaimsByTypeChart::class,
                MemberGrowthChart::class,
                ContributionsByFundChart::class,
                RecentMembersWidget::class,
            ])
            ->plugin(
                FilamentShieldPlugin::make()
                    ->navigationGroup('System')
            )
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
            ->renderHook(
                'panels::head.end',
                fn (): string => Blade::render('
                    <style>
                        /* Dashboard - Amber */
                        .fi-sidebar-item-btn[href$="/admin"] .fi-sidebar-item-icon { color: #FBBF24 !important; }
                        
                        /* Members - Sky Blue */
                        .fi-sidebar-item-btn[href*="/members"] .fi-sidebar-item-icon { color: #0EA5E9 !important; }
                        .fi-sidebar-item-btn[href*="/member-balances"] .fi-sidebar-item-icon { color: #0EA5E9 !important; }
                        
                        /* Contributions - Emerald Green */
                        .fi-sidebar-item-btn[href*="/contributions"] .fi-sidebar-item-icon { color: #10B981 !important; }
                        .fi-sidebar-item-btn[href*="/contribution-schedules"] .fi-sidebar-item-icon { color: #10B981 !important; }
                        
                        /* Processing / Claims - Orange */
                        .fi-sidebar-item-btn[href*="/processing-claims"] .fi-sidebar-item-icon { color: #F97316 !important; }
                        .fi-sidebar-item-btn[href*="/processing-report"] .fi-sidebar-item-icon { color: #F97316 !important; }
                        
                        /* Fund Management - Indigo */
                        .fi-sidebar-item-btn[href*="/pension-funds"] .fi-sidebar-item-icon { color: #6366F1 !important; }
                        .fi-sidebar-item-btn[href*="/customers"] .fi-sidebar-item-icon { color: #6366F1 !important; }
                        
                        /* Reports - Rose */
                        .fi-sidebar-item-btn[href*="/reports/"] .fi-sidebar-item-icon { color: #F43F5E !important; }
                        .fi-sidebar-item-btn[href*="/member-report"] .fi-sidebar-item-icon { color: #F43F5E !important; }
                        .fi-sidebar-item-btn[href*="/contribution-report"] .fi-sidebar-item-icon { color: #F43F5E !important; }
                        .fi-sidebar-item-btn[href*="/interest-report"] .fi-sidebar-item-icon { color: #F43F5E !important; }

                        /* Settings - Purple */
                        .fi-sidebar-item-btn[href*="/tax-settings"] .fi-sidebar-item-icon { color: #A855F7 !important; }
                        
                        /* System - Slate/Indigo */
                        .fi-sidebar-item-btn[href*="/users"] .fi-sidebar-item-icon { color: #64748b !important; }
                        .fi-sidebar-item-btn[href*="/roles"] .fi-sidebar-item-icon { color: #64748b !important; }
                        .fi-sidebar-item-btn[href*="/activity-logs"] .fi-sidebar-item-icon { color: #64748b !important; }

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
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Models\OrganizationSetting;
use App\Filament\Widgets\CashFlowChartWidget;
use App\Filament\Widgets\OverdueLoansWidget;
use App\Filament\Widgets\SimdiraQuickActionsWidget;
use App\Filament\Widgets\SimdiraStatsOverview;
use App\Filament\Widgets\UpcomingAgendaWidget;
use App\Http\Middleware\EnsureBackendApiOnline;
use App\Http\Middleware\SecurityHeadersMiddleware;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentTimezone;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        FilamentTimezone::set('Asia/Jakarta');

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->spa()
            ->login(Login::class)
            ->profile(EditProfile::class, isSimple: false)
            ->defaultThemeMode(ThemeMode::Light)
            ->font('Plus Jakarta Sans')
            ->brandName(fn (): string => OrganizationSetting::getValue('app_name', 'SIMDIRA') . ' · ' . OrganizationSetting::getValue('org_name', 'HIMADIRA') . ' ' . OrganizationSetting::getValue('cabinet_name', 'Kabinet Resonansi'))
            ->favicon(fn (): string => OrganizationSetting::mediaUrl('logo_himadira', 'himadira/logos/logo-himadira.png'))
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.25rem')
            ->sidebarFullyCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('15s')
            ->breadcrumbs(true)
            ->unsavedChangesAlerts()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.theme-styles'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn () => view('filament.topbar-controls'),
            )
            ->userMenuItems([
                MenuItem::make()
                    ->label('Buka Portal Publik')
                    ->url(fn (): string => url('/'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-globe-alt'),
                MenuItem::make()
                    ->label('Master Kalender Proker')
                    ->url(fn (): string => url('/admin/master-calendar-page'))
                    ->icon('heroicon-o-calendar-days')
                    ->visible(fn (): bool => auth()->user()?->can('View:MasterCalendarPage') ?? false),
                MenuItem::make()
                    ->label('Cetak Rekap Lapor Dira')
                    ->url(fn (): string => route('pdf.aspiration-report'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-printer')
                    ->visible(fn (): bool => auth()->user()?->can('ViewAny:Aspiration') ?? false),
                MenuItem::make()
                    ->label('Dokumentasi REST API (:8001)')
                    ->url(fn (): string => rtrim(str_replace('/api', '', (string) config('simdira.backend_api_url', 'http://127.0.0.1:8001/api')), '/') . '/docs/api', shouldOpenInNewTab: true)
                    ->icon('heroicon-o-code-bracket-square'),
            ])
            ->colors([
                'primary' => Color::hex(OrganizationSetting::getValue('primary_color', '#005DA3') ?: '#005DA3'),
                'info' => Color::hex('#0EA5E9'),
                'warning' => Color::hex('#EAB308'),
                'success' => Color::Emerald,
                'danger' => Color::Rose,
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('Manajemen Organisasi'),
                NavigationGroup::make('Kalender & Proker'),
                NavigationGroup::make('Rapat & Evaluasi'),
                NavigationGroup::make('Keuangan & Kas'),
                NavigationGroup::make('Inventaris & Kesekretariatan'),
                NavigationGroup::make('Rekrutmen & Aspirasi'),
                NavigationGroup::make('Konten & Keamanan'),
                NavigationGroup::make('Filament Shield'),
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup('Filament Shield')
                    ->navigationLabel('Peran & Hak Akses'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                SimdiraQuickActionsWidget::class,
                SimdiraStatsOverview::class,
                CashFlowChartWidget::class,
                UpcomingAgendaWidget::class,
                OverdueLoansWidget::class,
            ])
            ->middleware([
                SecurityHeadersMiddleware::class,
                EnsureBackendApiOnline::class,
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

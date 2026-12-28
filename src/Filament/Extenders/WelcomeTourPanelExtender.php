<?php

declare(strict_types=1);

namespace Capell\WelcomeTour\Filament\Extenders;

use Capell\Admin\Contracts\Extenders\AdminPanelExtender;
use Capell\Core\Enums\Install\InstallMode;
use Capell\Core\Facades\CapellCore;
use Capell\WelcomeTour\Filament\Pages\WelcomeTourDashboard;
use Capell\WelcomeTour\Providers\WelcomeTourServiceProvider;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use JibayMcs\FilamentTour\FilamentTourPlugin;

final class WelcomeTourPanelExtender implements AdminPanelExtender
{
    public function extend(Panel $panel): void
    {
        // The tour starts from Capell's own dashboard, which a panel of the application's own does not have.
        if (InstallMode::isEmbedded()) {
            return;
        }

        if (config('capell-welcome-tour.enabled', true) !== true
            || ! CapellCore::isPackageInstalled(WelcomeTourServiceProvider::$packageName)) {
            return;
        }

        $panel->pages([WelcomeTourDashboard::class]);

        if (! $panel->hasPlugin('filament-tour')) {
            $panel->plugin(FilamentTourPlugin::make()->onlyVisibleOnce(false));
        }

        $panel->renderHook(
            PanelsRenderHook::BODY_START,
            fn (): string => Blade::render("@livewire('capell-welcome-tour.orchestrator')"),
        );
    }
}

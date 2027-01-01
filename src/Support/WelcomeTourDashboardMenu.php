<?php

declare(strict_types=1);

namespace Capell\WelcomeTour\Support;

use Capell\Admin\Data\AdminZoneContextData;
use Capell\Admin\Data\AdminZoneContributionData;
use Capell\Admin\Enums\AdminZone;
use Capell\Admin\Filament\Pages\CapellDashboard;
use Capell\Admin\Support\AdminZoneRegistry;
use Capell\Core\Facades\CapellCore;
use Capell\WelcomeTour\Actions\BuildWelcomeTourSummaryAction;
use Capell\WelcomeTour\Actions\ResolveWelcomeTourEnabledAction;
use Capell\WelcomeTour\Providers\WelcomeTourServiceProvider;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/** Puts Restart tour in the dashboard's More actions menu rather than beside the header buttons. */
final class WelcomeTourDashboardMenu
{
    public const string KEY = 'capell-welcome-tour.dashboard.restart';

    public static function register(AdminZoneRegistry $registry): void
    {
        // The registry freezes once the admin runtime is active; a later boot leaves the earlier registration in place.
        if ($registry->isFrozen()) {
            return;
        }

        $registry->register(new AdminZoneContributionData(
            zone: AdminZone::DashboardMoreActions,
            key: self::KEY,
            resolver: static fn (): array => [self::action()],
            visibility: static fn (AdminZoneContextData $context): bool => $context->surface === CapellDashboard::class
                && config('capell-welcome-tour.enabled', true) === true
                && CapellCore::isPackageInstalled(WelcomeTourServiceProvider::$packageName)
                && ResolveWelcomeTourEnabledAction::run()
                // Without steps there is nothing to show, and the item would only load the dashboard again.
                && BuildWelcomeTourSummaryAction::run()->chapters !== [],
            owner: WelcomeTourServiceProvider::$packageName,
            source: self::class,
        ));
    }

    public static function action(): Action
    {
        return Action::make('restartWelcomeTour')
            ->label(__('capell-welcome-tour::welcome_tour.restart_tour'))
            ->icon(Heroicon::OutlinedAcademicCap)
            // Steps an administrator writes can point at this item, as they could at the old header button.
            ->extraAttributes(['data-tour-id' => 'welcome-tour-dashboard'])
            ->alpineClickHandler("Livewire.dispatch('capell-welcome-tour::restart')");
    }
}

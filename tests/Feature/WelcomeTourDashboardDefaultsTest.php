<?php

declare(strict_types=1);

use Capell\Admin\Filament\Pages\CapellDashboard;
use Capell\Core\Actions\FirstRun\RecordSitePublishedAction;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\WelcomeTour\Filament\Pages\WelcomeTourDashboard;
use Capell\WelcomeTour\Filament\Widgets\WelcomeTourChecklistFilamentWidget;
use Livewire\Livewire;

/** @return list<string> the widgets ticked in Edit dashboard on the page: what that dashboard is made of */
function welcomeTourDashboardWidgets(string $page): array
{
    $data = Livewire::test($page)->mountAction('editWorkFirstLayout')->get('mountedActions.0.data');

    return array_values(array_merge(...array_map(
        static fn (string $group): array => $data['selected_' . $group] ?? [],
        ['work', 'content', 'performance', 'system', 'extensions'],
    )));
}

it('leads the welcome tour dashboard with the onboarding checklist and leaves it off the home dashboard', function (): void {
    config()->set('capell-welcome-tour.enabled', true);
    $this->actingAsAdmin();
    $site = Site::factory()->createOne();
    Page::factory()->home()->site($site)->createOne(['visible_from' => now()->subMonth()]);
    RecordSitePublishedAction::run($site->id);

    expect(welcomeTourDashboardWidgets(WelcomeTourDashboard::class))->toContain(WelcomeTourChecklistFilamentWidget::class)
        ->and(welcomeTourDashboardWidgets(CapellDashboard::class))->not->toContain(WelcomeTourChecklistFilamentWidget::class);
});

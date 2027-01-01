<?php

declare(strict_types=1);

use Capell\Admin\Actions\AssignPermissionsToRole;
use Capell\Admin\Actions\EnsureCapellPermissionsAction;
use Capell\Admin\Actions\GrantCapellDefaultRolePermissionsAction;
use Capell\Admin\Actions\SeedDefaultRolesAction;
use Capell\Admin\Enums\DashboardEnum;
use Capell\Admin\Enums\DashboardRegionEnum;
use Capell\Admin\Enums\PageEnum;
use Capell\Admin\Enums\PermissionSyncMode;
use Capell\Admin\Enums\ResourceEnum;
use Capell\Admin\Facades\CapellAdmin;
use Capell\Admin\Support\Dashboard\DashboardFilamentWidgetRegistry;
use Capell\Core\Actions\FirstRun\RecordSitePublishedAction;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Tests\Fixtures\Models\User;
use Capell\WelcomeTour\Actions\BuildWelcomeTourChecklistAction;
use Capell\WelcomeTour\Filament\Pages\WelcomeTourDashboard;
use Capell\WelcomeTour\Filament\Widgets\WelcomeTourChecklistFilamentWidget;
use Capell\WelcomeTour\Settings\WelcomeTourSettings;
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

/** A live site whose pages somebody else made, and an Author of it who has done nothing yet. */
function signInNewAuthorOnLiveSite(): void
{
    config()->set('capell-welcome-tour.enabled', true);
    EnsureCapellPermissionsAction::run();
    AssignPermissionsToRole::run(resources: ResourceEnum::cases(), pages: PageEnum::cases());
    GrantCapellDefaultRolePermissionsAction::run(PermissionSyncMode::Install);
    SeedDefaultRolesAction::run();

    $site = Site::factory()->createOne();
    Page::factory()->home()->site($site)->createOne(['visible_from' => now()->subMonth()]);
    RecordSitePublishedAction::run($site->id);

    $author = test()->createUserWithRole('author');
    assert($author instanceof User);
    test()->actingAs($author);
}

it('leads the welcome tour dashboard with the onboarding checklist', function (): void {
    config()->set('capell-welcome-tour.enabled', true);
    $this->actingAsAdmin();
    $site = Site::factory()->createOne();
    Page::factory()->home()->site($site)->createOne(['visible_from' => now()->subMonth()]);
    RecordSitePublishedAction::run($site->id);

    expect(welcomeTourDashboardWidgets(WelcomeTourDashboard::class))->toContain(WelcomeTourChecklistFilamentWidget::class);
});

it('is the pinned setup list Core puts first on the dashboard', function (): void {
    expect(CapellAdmin::getDashboardFilamentWidgetsByRegion(DashboardEnum::Main, DashboardRegionEnum::Setup))
        ->toContain(WelcomeTourChecklistFilamentWidget::class)
        ->and(DashboardFilamentWidgetRegistry::isPinned(WelcomeTourChecklistFilamentWidget::class))->toBeTrue();
});

it('offers a new Author only the step they can do, until it is done', function (): void {
    signInNewAuthorOnLiveSite();

    expect(array_column(BuildWelcomeTourChecklistAction::run(auth()->user()), 'key'))->toBe(['create-page'])
        ->and(WelcomeTourChecklistFilamentWidget::canView())->toBeTrue();

    $list = Livewire::test(WelcomeTourChecklistFilamentWidget::class)
        ->call('setChecklistItemCompletion', 'create-page', true);

    expect(WelcomeTourChecklistFilamentWidget::canView())->toBeFalse();

    // The list on the screen still answers, so a step ticked by mistake can be opened again.
    $list->call('setChecklistItemCompletion', 'create-page', false)->assertOk();

    expect(WelcomeTourChecklistFilamentWidget::canView())->toBeTrue();
});

it('stays away once an Author hides it', function (): void {
    signInNewAuthorOnLiveSite();

    Livewire::test(WelcomeTourChecklistFilamentWidget::class)->call('dismissChecklist')->assertOk();

    expect(WelcomeTourChecklistFilamentWidget::canView())->toBeFalse();
});

it('has nothing for someone who can do none of the steps', function (): void {
    signInNewAuthorOnLiveSite();
    config()->set('capell-welcome-tour.checklist', []);

    expect(WelcomeTourChecklistFilamentWidget::canView())->toBeFalse();
});

/** Bug caught: the owner switched the welcome tour off and everyone still got its list on the dashboard. */
it('goes from the dashboard when the owner switches the welcome tour off', function (): void {
    signInNewAuthorOnLiveSite();

    expect(WelcomeTourChecklistFilamentWidget::canView())->toBeTrue();

    $settings = WelcomeTourSettings::instance();
    $settings->enabled = false;
    $settings->save();

    expect(WelcomeTourChecklistFilamentWidget::canView())->toBeFalse();
});

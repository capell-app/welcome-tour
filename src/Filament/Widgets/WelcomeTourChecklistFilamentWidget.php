<?php

declare(strict_types=1);

namespace Capell\WelcomeTour\Filament\Widgets;

use Capell\Admin\Contracts\CapellFilamentWidgetContract;
use Capell\Admin\Filament\Concerns\GatedByRoleAndSettings;
use Capell\Admin\Support\AdminPanelEntrypoint;
use Capell\Core\Contracts\Extensions\RegistersExtensionFilamentWidget;
use Capell\Core\Support\TableName;
use Capell\WelcomeTour\Actions\BuildWelcomeTourChecklistAction;
use Capell\WelcomeTour\Actions\BuildWelcomeTourSummaryAction;
use Capell\WelcomeTour\Actions\ResolveWelcomeTourEnabledAction;
use Capell\WelcomeTour\Actions\Users\CanShowWelcomeTourAction;
use Capell\WelcomeTour\Actions\Users\GetUserWelcomeTourStateAction;
use Capell\WelcomeTour\Actions\Users\RestartWelcomeTourProgressAction;
use Capell\WelcomeTour\Actions\Users\SetWelcomeTourChecklistItemCompletionAction;
use Capell\WelcomeTour\Actions\Users\SetWelcomeTourChecklistVisibilityAction;
use Capell\WelcomeTour\Data\WelcomeTourChecklistItemData;
use Capell\WelcomeTour\Support\WelcomeTourSchema;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Override;

final class WelcomeTourChecklistFilamentWidget extends Widget implements CapellFilamentWidgetContract, RegistersExtensionFilamentWidget
{
    use GatedByRoleAndSettings;

    #[Locked]
    public string $returnPath = '';

    /** @var list<string> */
    protected static array $rolesConfigKeys = ['author', 'editor', 'administrator', 'super_admin'];

    protected static string $settingsKey = '';

    protected string $view = 'capell-welcome-tour::filament.widgets.welcome-tour-checklist';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -1;

    #[Override]
    public static function compatibleCapellApiVersion(): string
    {
        return '^1.0';
    }

    /** Whether there is a list to show this person: one they have not hidden, with a step left that they can do. */
    #[Override]
    public static function canView(): bool
    {
        return self::mayUse() && self::isWanted() && ((bool) session()->get('capell_welcome_tour.show_checklist', false) || self::hasStepsLeft());
    }

    /**
     * Filament asks canView() again on every click. A list that is on the screen keeps answering after its last step
     * is ticked, so the step can be opened again; who may use it is still checked each time.
     */
    #[Override]
    public function bootCanAuthorizeAccess(): void
    {
        abort_unless(self::mayUse(), 403);
    }

    public function mount(): void
    {
        $this->returnPath = $this->returnPathFromReferer()
            ?? '/' . trim(AdminPanelEntrypoint::panelPath(), '/');

        if (! $this->shouldSendWelcomeNotification()) {
            return;
        }

        Notification::make('welcome-tour-introduction')
            ->title(__('capell-welcome-tour::welcome_tour.callout_heading'))
            ->body(__('capell-welcome-tour::welcome_tour.callout_description'))
            ->icon('heroicon-o-sparkles')
            ->actions([
                Action::make('take-tour')
                    ->label(__('capell-welcome-tour::welcome_tour.take_tour'))
                    ->dispatch('capell-welcome-tour::start')
                    ->close(),
                Action::make('not-now')
                    ->label(__('capell-welcome-tour::welcome_tour.not_now'))
                    ->color('gray')
                    ->dispatch('capell-welcome-tour::dismiss')
                    ->close(),
            ])
            ->persistent()
            ->send();
    }

    /**
     * @return list<WelcomeTourChecklistItemData>
     */
    #[Computed(persist: true, seconds: 60)]
    public function items(): array
    {
        $user = auth()->user();

        return BuildWelcomeTourChecklistAction::run($user instanceof Model ? $user : null);
    }

    public function completedCount(): int
    {
        return count(array_filter(
            $this->items(),
            fn (WelcomeTourChecklistItemData $item): bool => $item->complete,
        ));
    }

    public function hasTourSteps(): bool
    {
        return BuildWelcomeTourSummaryAction::run()->chapters !== [];
    }

    public function shouldSendWelcomeNotification(): bool
    {
        $user = auth()->user();

        return ! config('capell-welcome-tour.presentation_mode', false)
            && $user instanceof Model
            && ! (bool) session()->get('capell_welcome_tour.active', false)
            && WelcomeTourSchema::hasTable(TableName::resolve('sites'))
            && DB::table(TableName::resolve('sites'))->exists()
            && $this->hasTourSteps()
            && CanShowWelcomeTourAction::run($user);
    }

    public function startTour(): void
    {
        $user = auth()->user();
        $destination = $this->returnPath !== ''
            ? $this->returnPath
            : '/' . AdminPanelEntrypoint::panelPath();

        if ($user instanceof Model) {
            RestartWelcomeTourProgressAction::run($user);
            SetWelcomeTourChecklistVisibilityAction::run($user, visible: true);

            $firstChapter = BuildWelcomeTourSummaryAction::run()->chapters[0] ?? null;
            $currentPath = parse_url($destination, PHP_URL_PATH);

            if ($firstChapter !== null && $currentPath !== $firstChapter->route) {
                $destination = $firstChapter->route;
            }
        }

        session()->put('capell_welcome_tour.active', true);
        session()->put('capell_welcome_tour.show_checklist', true);
        $this->redirect($destination);
    }

    public function shouldShowChecklist(): bool
    {
        return self::isWanted();
    }

    public function dismissChecklist(): void
    {
        session()->forget('capell_welcome_tour.show_checklist');
        $user = auth()->user();

        if ($user instanceof Model) {
            SetWelcomeTourChecklistVisibilityAction::run($user, visible: false);

            return;
        }

        session()->put('capell_welcome_tour.checklist_dismissed', true);
    }

    public function setChecklistItemCompletion(string $itemKey, bool $completed): void
    {
        $user = auth()->user();

        if (! $user instanceof Model) {
            return;
        }

        SetWelcomeTourChecklistItemCompletionAction::run($user, $itemKey, $completed);
        unset($this->items);
    }

    /** The extension is on and the person holds a role the list is for. */
    private static function mayUse(): bool
    {
        return config('capell-welcome-tour.enabled', true) === true
            && ResolveWelcomeTourEnabledAction::run()
            && self::canViewCheck();
    }

    /** The person has not hidden the list, or has asked for the tour again since. */
    private static function isWanted(): bool
    {
        if ((bool) session()->get('capell_welcome_tour.show_checklist', false)) {
            return true;
        }

        $user = auth()->user();

        if (! $user instanceof Model) {
            return ! (bool) session()->get('capell_welcome_tour.checklist_dismissed', false);
        }

        return ! GetUserWelcomeTourStateAction::run($user)->checklistDismissed;
    }

    /** Asked several times while one dashboard is drawn, so the answer is kept until a step is ticked. */
    private static function hasStepsLeft(): bool
    {
        $user = auth()->user();
        $user = $user instanceof Model ? $user : null;

        $ticked = $user instanceof Model ? GetUserWelcomeTourStateAction::run($user)->completedChecklistItemKeys : [];

        return once(static fn (): bool => array_any(
            BuildWelcomeTourChecklistAction::run($user),
            static fn (WelcomeTourChecklistItemData $item): bool => ! $item->complete && ! in_array($item->key, $ticked, true),
        ));
    }

    private function returnPathFromReferer(): ?string
    {
        $referer = request()->headers->get('referer');

        if (! is_string($referer) || $referer === '') {
            return null;
        }

        $parts = parse_url($referer);
        $host = is_array($parts) ? ($parts['host'] ?? null) : null;
        $path = is_array($parts) ? ($parts['path'] ?? null) : null;

        if (! is_string($host)
            || ! hash_equals(strtolower(request()->getHost()), strtolower($host))
            || ! is_string($path)
            || ! str_starts_with($path, '/')) {
            return null;
        }

        $query = $parts['query'] ?? null;

        return $path . (is_string($query) && $query !== '' ? '?' . $query : '');
    }
}

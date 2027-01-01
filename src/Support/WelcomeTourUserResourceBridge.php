<?php

declare(strict_types=1);

namespace Capell\WelcomeTour\Support;

use Capell\Admin\Data\Schemas\UserSchemaContextData;
use Capell\Admin\Enums\UserSchemaHookEnum;
use Capell\Admin\Support\Bridges\AbstractUserResourceBridge;
use Capell\Core\Facades\CapellCore;
use Capell\WelcomeTour\Actions\ResolveWelcomeTourEnabledAction;
use Capell\WelcomeTour\Actions\Users\CanShowWelcomeTourAction;
use Capell\WelcomeTour\Actions\Users\SetUserWelcomeTourPreferenceAction;
use Capell\WelcomeTour\Providers\WelcomeTourServiceProvider;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Override;

final class WelcomeTourUserResourceBridge extends AbstractUserResourceBridge
{
    #[Override]
    public function supports(UserSchemaContextData $context): bool
    {
        return config('capell-welcome-tour.enabled', true) === true
            && CapellCore::isPackageEnabled(WelcomeTourServiceProvider::$packageName)
            && ResolveWelcomeTourEnabledAction::run();
    }

    /**
     * @return array<int, Component>
     */
    #[Override]
    public function extendComponentsForHook(Schema $schema, UserSchemaHookEnum $hook, UserSchemaContextData $context): array
    {
        if ($hook !== UserSchemaHookEnum::AfterIdentity) {
            return [];
        }

        if ($context->operation !== 'edit') {
            return [];
        }

        if (! WelcomeTourSchema::hasDismissedHintsColumn() && ! WelcomeTourSchema::hasUserStateTable()) {
            return [];
        }

        return [
            Toggle::make('welcome_tour_enabled')
                ->label(__('capell-welcome-tour::welcome_tour.user_enabled'))
                ->helperText(__('capell-welcome-tour::welcome_tour.user_enabled_helper'))
                ->default(true)
                ->formatStateUsing(fn (?Model $record): bool => CanShowWelcomeTourAction::run($record))
                ->dehydrated(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    public function mutateDataBeforeCreate(array $data): array
    {
        unset($data['welcome_tour_enabled']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    public function mutateDataBeforeSave(Model $record, array $data): array
    {
        if (! array_key_exists('welcome_tour_enabled', $data)) {
            return $data;
        }

        $enabled = (bool) $data['welcome_tour_enabled'];

        // The switch is saved with every other field. Store it only when it was moved, so changing a name neither
        // turns "Remind me later" into a dismissal nor stops someone who may not change another person's tour.
        if ($enabled !== CanShowWelcomeTourAction::run($record)) {
            SetUserWelcomeTourPreferenceAction::run($record, $enabled);
        }

        unset($data['welcome_tour_enabled']);

        return $data;
    }
}

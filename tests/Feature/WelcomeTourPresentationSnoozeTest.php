<?php

declare(strict_types=1);

use Capell\Admin\Facades\CapellAdmin;
use Capell\WelcomeTour\Filament\Pages\WelcomeTourDashboard;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAsAdmin();
    CapellAdmin::clearWelcomeTourSteps();
});

it('hides remind me later in presentation mode, where the tour restarts every visit', function (): void {
    config()->set('capell-welcome-tour.presentation_mode', true);

    Livewire::test(WelcomeTourDashboard::class)
        ->assertActionHidden('snoozeWelcomeTour')
        ->assertActionVisible('restartWelcomeTour');
});

it('keeps remind me later for accounts whose snooze is saved', function (): void {
    config()->set('capell-welcome-tour.presentation_mode', false);

    Livewire::test(WelcomeTourDashboard::class)
        ->assertActionVisible('snoozeWelcomeTour');
});

it('renders embedded tour controls for saved preferences and keeps preview status visible', function (bool $presentation, bool $preview): void {
    config()->set('capell-welcome-tour.presentation_mode', $presentation);

    $html = view('capell-welcome-tour::livewire.welcome-tour-orchestrator', [
        'tourIdToOpen' => 'welcome-tour.dashboard',
        'currentTargetSelector' => '#tour-target',
        'isPreview' => $preview,
    ])->render();
    $document = new DOMDocument;
    $document->loadHTML('<!DOCTYPE html>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $progress = $xpath->query('//*[@data-tour-progress]');
    $previewStatus = $xpath->query('//*[@data-tour-progress]/span[normalize-space(.)]');
    assert($progress !== false && $previewStatus !== false);

    expect(str_contains($html, 'wire:click="snooze"'))->toBe(! $presentation)
        ->and($progress->length)->toBe((int) (! $presentation || $preview))
        ->and($previewStatus->length)->toBe((int) $preview);
})->with([
    'saved preferences' => [false, false],
    'presentation visit' => [true, false],
    'preview with saved preferences' => [false, true],
    'presentation preview' => [true, true],
]);

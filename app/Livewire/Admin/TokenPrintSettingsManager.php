<?php

namespace App\Livewire\Admin;

use App\Services\OrganizationSettingsService;
use App\Services\TokenPrintSettingsService;
use App\Support\TokenPrintLayout;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TokenPrintSettingsManager extends Component
{
    /** @var array<string, mixed> */
    public array $layout = [];

    public string $selectedElementKey = 'token_number';

    public string $english_instruction = '';

    public string $bangla_instruction = '';

    public function mount(TokenPrintSettingsService $printSettings): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->fillFromSettings($printSettings->current());
    }

    public function selectElement(string $key): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        if (isset($this->layout['elements'][$key])) {
            $this->selectedElementKey = $key;
        }
    }

    public function moveUp(string $key): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->moveElement($key, -1);
    }

    public function moveDown(string $key): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->moveElement($key, 1);
    }

    public function resetSelectedElement(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $defaults = TokenPrintLayout::defaults();
        $key = $this->selectedElementKey;
        if (! isset($defaults['elements'][$key], $this->layout['elements'][$key])) {
            return;
        }

        $currentOrder = $this->layout['elements'][$key]['order'];
        $this->layout['elements'][$key] = $defaults['elements'][$key];
        $this->layout['elements'][$key]['key'] = $key;
        $this->layout['elements'][$key]['order'] = $currentOrder;
    }

    public function save(TokenPrintSettingsService $printSettings): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $this->validate([
            'english_instruction' => ['nullable', 'string', 'max:300'],
            'bangla_instruction' => ['nullable', 'string', 'max:300'],
        ]);

        $updated = $printSettings->update($user, [
            'layout' => $this->layout,
            'english_instruction' => $this->english_instruction,
            'bangla_instruction' => $this->bangla_instruction,
        ]);

        $this->fillFromSettings($updated);

        session()->flash('status', 'Token print layout and settings saved.');
    }

    public function resetDefaults(TokenPrintSettingsService $printSettings): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $updated = $printSettings->resetDefaults($user);
        $this->fillFromSettings($updated);

        session()->flash('status', 'Token print template reset to defaults.');
    }

    private function moveElement(string $key, int $direction): void
    {
        $ordered = TokenPrintLayout::orderedElements($this->layout);
        $index = null;
        foreach ($ordered as $idx => $el) {
            if ($el['key'] === $key) {
                $index = $idx;
                break;
            }
        }

        if ($index === null) {
            return;
        }

        $targetIndex = $index + $direction;
        if ($targetIndex < 0 || $targetIndex >= count($ordered)) {
            return;
        }

        $swap = $ordered[$targetIndex];
        $ordered[$targetIndex] = $ordered[$index];
        $ordered[$index] = $swap;

        foreach ($ordered as $pos => $el) {
            $this->layout['elements'][$el['key']]['order'] = $pos + 1;
        }
    }

    /**
     * @param  array<string, mixed>  $current
     */
    private function fillFromSettings(array $current): void
    {
        $this->layout = TokenPrintLayout::mergeWithDefaults($current['layout'] ?? null);
        $this->english_instruction = (string) ($current['english_instruction'] ?? '');
        $this->bangla_instruction = (string) ($current['bangla_instruction'] ?? '');

        if (! isset($this->layout['elements'][$this->selectedElementKey])) {
            $this->selectedElementKey = 'token_number';
        }
    }

    public function render(OrganizationSettingsService $orgSettings)
    {
        $org = $orgSettings->current();
        $nowLocal = CarbonImmutable::now(TqmsTime::businessTimezone());

        // Enforce mandatory token_number visibility in live preview as well
        $this->layout['elements']['token_number']['enabled'] = true;

        $previewPrintSettings = [
            'layout' => TokenPrintLayout::mergeWithDefaults($this->layout),
            'english_instruction' => $this->english_instruction,
            'bangla_instruction' => $this->bangla_instruction,
        ];

        $sampleTokenData = [
            'token_no' => 'REG-001',
            'service_name' => 'Registration',
            'service_date_formatted' => $nowLocal->format('d M Y'),
            'issued_date_local' => $nowLocal->format('d M Y'),
            'issued_time_local' => $nowLocal->format('h:i:s A'),
            'issuer_name' => 'OPD Issuer',
            'issuer_location' => 'Ground Floor OPD Lobby',
            'is_sample' => true,
        ];

        $initials = htmlspecialchars((string) ($org['initials'] ?? 'KY'), ENT_QUOTES, 'UTF-8');
        $sampleLogoSvg = 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="88" height="44" viewBox="0 0 88 44">'
            .'<rect width="88" height="44" rx="8" fill="#111827"/>'
            .'<text x="44" y="28" text-anchor="middle" font-family="Arial,sans-serif" font-size="18" font-weight="bold" fill="#ffffff">'.$initials.'</text>'
            .'</svg>'
        );

        $previewOrg = [
            'organization_name' => $org['organization_name'],
            'logo_url' => $org['logo_url'] ?? $sampleLogoSvg,
            'subtitle' => $org['subtitle'] ?? 'Sample Subtitle / Slogan',
            'address' => $org['address'] ?? 'Sample Hospital Address',
            'phone' => $org['phone'] ?? '+880-0000-000000',
            'website' => $org['website'] ?? 'https://hospital.example.org',
            'initials' => $org['initials'],
        ];

        $orderedElements = TokenPrintLayout::orderedElements($previewPrintSettings['layout']);
        $selectedElement = $previewPrintSettings['layout']['elements'][$this->selectedElementKey] ?? null;

        return view('livewire.admin.token-print-settings-manager', [
            'org' => $org,
            'previewOrg' => $previewOrg,
            'previewPrintSettings' => $previewPrintSettings,
            'sampleTokenData' => $sampleTokenData,
            'orderedElements' => $orderedElements,
            'selectedElement' => $selectedElement,
            'fontOptions' => array_keys(TokenPrintLayout::FONT_STACKS),
            'fontWeights' => TokenPrintLayout::FONT_WEIGHTS,
            'alignments' => TokenPrintLayout::ALIGNMENTS,
            'textTransforms' => TokenPrintLayout::TEXT_TRANSFORMS,
            'borderStyles' => TokenPrintLayout::BORDER_STYLES,
            'serviceDateDisabled' => empty($previewPrintSettings['layout']['elements']['service_date']['enabled']),
        ])->title('Token Print Designer - '.$org['organization_name']);
    }
}

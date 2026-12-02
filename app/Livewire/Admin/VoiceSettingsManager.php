<?php

namespace App\Livewire\Admin;

use App\Services\OrganizationSettingsService;
use App\Services\VoiceSettingsService;
use App\Support\VoiceAnnouncementFormatter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class VoiceSettingsManager extends Component
{
    public bool $enabled = true;

    public string $voice_name = '';

    public float $rate = 0.90;

    public float $pitch = 1.00;

    public int $volume = 100;

    public int $repeat_count = 1;

    public function mount(VoiceSettingsService $voiceSettings): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->fillFromSettings($voiceSettings->current());
    }

    public function save(VoiceSettingsService $voiceSettings): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $validated = $this->validate([
            'enabled' => ['boolean'],
            'voice_name' => ['nullable', 'string', 'max:150'],
            'rate' => ['required', 'numeric', 'min:0.5', 'max:1.5'],
            'pitch' => ['required', 'numeric', 'min:0.5', 'max:1.5'],
            'volume' => ['required', 'integer', 'min:0', 'max:100'],
            'repeat_count' => ['required', 'integer', 'in:1,2'],
        ]);

        $updated = $voiceSettings->update($user, $validated);
        $this->fillFromSettings($updated);

        session()->flash('status', 'Voice announcement settings saved.');
    }

    public function resetDefaults(VoiceSettingsService $voiceSettings): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $updated = $voiceSettings->resetDefaults($user);
        $this->fillFromSettings($updated);

        session()->flash('status', 'Voice announcement settings reset to defaults.');
    }

    /**
     * @param  array<string, mixed>  $current
     */
    private function fillFromSettings(array $current): void
    {
        $this->enabled = (bool) ($current['enabled'] ?? true);
        $this->voice_name = (string) ($current['voice_name'] ?? '');
        $this->rate = (float) ($current['rate'] ?? 0.90);
        $this->pitch = (float) ($current['pitch'] ?? 1.00);
        $this->volume = (int) ($current['volume'] ?? 100);
        $this->repeat_count = (int) ($current['repeat_count'] ?? 1);
    }

    public function render(OrganizationSettingsService $orgSettings)
    {
        $org = $orgSettings->current();

        return view('livewire.admin.voice-settings-manager', [
            'samplePhrase' => VoiceAnnouncementFormatter::format('REG-005', 'C03'),
        ])->title('Voice Announcement - '.$org['organization_name']);
    }
}

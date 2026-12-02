<?php

namespace App\Livewire\Admin;

use App\Services\OrganizationSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class OrganizationSettingsManager extends Component
{
    use WithFileUploads;

    public string $organization_name = '';

    public string $subtitle = '';

    public string $address = '';

    public string $website = '';

    public string $phone = '';

    public $logo = null;

    public ?string $currentLogoUrl = null;

    public function mount(OrganizationSettingsService $settings): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->fillFromSettings($settings->current());
    }

    public function save(OrganizationSettingsService $settings): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $validated = $this->validate([
            'organization_name' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:300'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'website.url' => 'Website must be a valid HTTP or HTTPS URL (e.g. https://example.org).',
            'logo.max' => 'Logo image must not exceed 2 MB.',
        ]);

        $updated = $settings->update($user, $validated, $this->logo);

        $this->logo = null;
        $this->fillFromSettings($updated);

        session()->flash('status', 'Organization settings updated successfully.');
    }

    public function removeLogo(OrganizationSettingsService $settings): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $updated = $settings->removeLogo($user);
        $this->logo = null;
        $this->fillFromSettings($updated);

        session()->flash('status', 'Organization logo removed.');
    }

    /**
     * @param  array<string, mixed>  $current
     */
    private function fillFromSettings(array $current): void
    {
        $this->organization_name = (string) ($current['organization_name'] ?? '');
        $this->subtitle = (string) ($current['subtitle'] ?? '');
        $this->address = (string) ($current['address'] ?? '');
        $this->website = (string) ($current['website'] ?? '');
        $this->phone = (string) ($current['phone'] ?? '');
        $this->currentLogoUrl = $current['logo_url'] ?? null;
    }

    public function render(OrganizationSettingsService $settings)
    {
        $org = $settings->current();

        return view('livewire.admin.organization-settings-manager', [
            'org' => $org,
        ])->title('Organization Settings - '.$org['organization_name']);
    }
}

<?php

namespace App\Livewire\Admin;

use App\Models\Counter;
use App\Models\DisplayMedia;
use App\Services\DisplayAdvertisementService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class DisplaySettingsManager extends Component
{
    use WithFileUploads;

    // Display Configuration
    public bool $enabled = false;

    public string $position = 'right';

    public int $area_percent = 50;

    public int $default_duration = 10;

    public string $media_fit = 'contain';

    public string $transition = 'fade';

    public bool $video_audio_enabled = false;

    // Media Drawer Form
    public bool $showMediaDrawer = false;

    public ?int $editingMediaId = null;

    public string $title = '';

    public string $media_type = 'image';

    public $mediaFile = null;

    public ?int $duration_seconds = 10;

    public int $display_order = 1;

    /** @var array<int, int|string> */
    public array $counter_scope = [];

    public string $start_date = '';

    public string $end_date = '';

    public bool $is_active = true;

    public ?int $deletingMediaId = null;

    public function mount(DisplayAdvertisementService $adService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->fillSettings($adService->currentSettings());
    }

    public function saveSettings(DisplayAdvertisementService $adService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $validated = $this->validate([
            'enabled' => ['boolean'],
            'position' => ['required', Rule::in(['left', 'right', 'bottom'])],
            'area_percent' => ['required', 'integer', 'min:25', 'max:65'],
            'default_duration' => ['required', 'integer', 'min:3', 'max:300'],
            'media_fit' => ['required', Rule::in(['contain', 'cover'])],
            'transition' => ['required', Rule::in(['fade', 'none'])],
            'video_audio_enabled' => ['boolean'],
        ]);

        $updated = $adService->updateSettings($user, $validated);
        $this->fillSettings($updated);

        session()->flash('status', 'Display & advertisement configuration saved.');
    }

    public function resetSettingsDefaults(DisplayAdvertisementService $adService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $updated = $adService->resetSettingsDefaults($user);
        $this->fillSettings($updated);

        session()->flash('status', 'Display configuration reset to defaults.');
    }

    public function createMedia(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->cancelMediaEdit();
        $nextOrder = ((int) DisplayMedia::query()->max('display_order')) + 1;
        $this->display_order = $nextOrder;
        $this->duration_seconds = $this->default_duration;
        $this->showMediaDrawer = true;
    }

    public function editMedia(int $id): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $media = DisplayMedia::findOrFail($id);
        $this->editingMediaId = $media->id;
        $this->title = $media->title;
        $this->media_type = $media->media_type;
        $this->mediaFile = null;
        $this->duration_seconds = $media->duration_seconds ?? $this->default_duration;
        $this->display_order = $media->display_order;
        $this->counter_scope = collect($media->counter_scope ?? [])->map(fn ($v) => (string) $v)->all();
        $this->start_date = $media->start_date ? $media->start_date->toDateString() : '';
        $this->end_date = $media->end_date ? $media->end_date->toDateString() : '';
        $this->is_active = $media->is_active;
        $this->showMediaDrawer = true;
        $this->resetValidation();
    }

    public function cancelMediaEdit(): void
    {
        $this->reset([
            'editingMediaId',
            'title',
            'mediaFile',
            'counter_scope',
            'start_date',
            'end_date',
            'showMediaDrawer',
        ]);
        $this->media_type = 'image';
        $this->duration_seconds = $this->default_duration;
        $this->display_order = 1;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function saveMedia(DisplayAdvertisementService $adService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $maxKb = $this->media_type === 'video'
            ? max(1024, (int) config('tqms.display_media_max_video_kb', 102400))
            : max(512, (int) config('tqms.display_media_max_image_kb', 10240));

        $fileRules = $this->editingMediaId ? ['nullable'] : ['required'];
        $fileRules[] = 'file';
        $fileRules[] = 'max:'.$maxKb;
        $fileRules[] = $this->media_type === 'video'
            ? 'mimetypes:video/mp4,video/webm'
            : 'mimetypes:image/jpeg,image/png,image/webp';

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'media_type' => ['required', Rule::in(['image', 'video'])],
            'mediaFile' => $fileRules,
            'duration_seconds' => [
                Rule::requiredIf($this->media_type === 'image'),
                'nullable',
                'integer',
                'min:3',
                'max:300',
            ],
            'display_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'counter_scope' => ['array'],
            'counter_scope.*' => ['integer', 'exists:tq_counters,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
        ], [
            'mediaFile.required' => 'Please select an image or video file to upload.',
            'mediaFile.mimetypes' => $this->media_type === 'video'
                ? 'Videos must be MP4 or WebM.'
                : 'Images must be JPG, JPEG, PNG, or WebP.',
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
        ]);

        $adService->saveMedia($user, $this->editingMediaId, $validated, $this->mediaFile);

        session()->flash('status', $this->editingMediaId ? 'Advertisement media updated.' : 'Advertisement media uploaded.');
        $this->cancelMediaEdit();
    }

    public function toggleMediaActive(int $id, DisplayAdvertisementService $adService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $media = $adService->toggleActive($user, $id);
        session()->flash('status', $media->is_active ? "Activated \"{$media->title}\"." : "Deactivated \"{$media->title}\".");
    }

    public function moveMedia(int $id, string $direction, DisplayAdvertisementService $adService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        $adService->moveOrder($user, $id, $direction);
    }

    public function promptDeleteMedia(int $id): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->deletingMediaId = $id;
    }

    public function cancelDeleteMedia(): void
    {
        $this->deletingMediaId = null;
    }

    public function confirmDeleteMedia(DisplayAdvertisementService $adService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin(), 403);

        if ($this->deletingMediaId) {
            $adService->deleteMedia($user, $this->deletingMediaId);
            $this->deletingMediaId = null;
            session()->flash('status', 'Advertisement media removed.');
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function fillSettings(array $settings): void
    {
        $this->enabled = (bool) ($settings['enabled'] ?? false);
        $this->position = (string) ($settings['position'] ?? 'right');
        $this->area_percent = (int) ($settings['area_percent'] ?? 50);
        $this->default_duration = (int) ($settings['default_duration'] ?? 10);
        $this->media_fit = (string) ($settings['media_fit'] ?? 'contain');
        $this->transition = (string) ($settings['transition'] ?? 'fade');
        $this->video_audio_enabled = (bool) ($settings['video_audio_enabled'] ?? false);
    }

    public function render()
    {
        $mediaItems = DisplayMedia::query()
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(function (DisplayMedia $item) {
                $item->setAttribute('public_url', Storage::disk(DisplayAdvertisementService::MEDIA_DISK)->url($item->file_path));

                return $item;
            });

        $counters = Counter::query()->where('is_active', true)->orderBy('code')->get();
        $deletingMedia = $this->deletingMediaId ? DisplayMedia::find($this->deletingMediaId) : null;

        return view('livewire.admin.display-settings-manager', [
            'mediaItems' => $mediaItems,
            'counters' => $counters,
            'deletingMedia' => $deletingMedia,
            'maxImageMb' => round((int) config('tqms.display_media_max_image_kb', 10240) / 1024, 1),
            'maxVideoMb' => round((int) config('tqms.display_media_max_video_kb', 102400) / 1024, 1),
        ])->title('Display & Advertisement Settings - KYAMCH TQMS');
    }
}

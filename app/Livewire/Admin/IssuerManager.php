<?php

namespace App\Livewire\Admin;

use App\Models\Issuer;
use App\Models\Service;
use App\Services\MasterDataService;
use App\Support\IssuerSchedule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class IssuerManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showFormDrawer = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $location = '';

    public bool $is_active = true;

    public string $token_cutoff_time = '06:00';

    public string $work_start_time = '';

    public string $work_end_time = '';

    public bool $is_24_hours = false;

    /** @var array<int, int|string> */
    public array $service_ids = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->cancelEdit();
        $this->showFormDrawer = true;
    }

    public function updatedName(string $value): void
    {
        if (! $this->editingId && trim($this->slug) === '') {
            $this->slug = Str::slug($value);
        }
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $issuer = Issuer::with('services')->findOrFail($id);
        $this->editingId = $issuer->id;
        $this->name = $issuer->name;
        $this->slug = $issuer->slug;
        $this->location = $issuer->location ?? '';
        $this->is_active = $issuer->is_active;
        $this->token_cutoff_time = substr((string) ($issuer->token_cutoff_time ?? '06:00:00'), 0, 5);
        $this->work_start_time = $issuer->work_start_time ? substr((string) $issuer->work_start_time, 0, 5) : '';
        $this->work_end_time = $issuer->work_end_time ? substr((string) $issuer->work_end_time, 0, 5) : '';
        $this->is_24_hours = (bool) $issuer->is_24_hours;
        $this->service_ids = $issuer->services->pluck('id')->map(fn ($v) => (string) $v)->all();
        $this->showFormDrawer = true;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'name', 'slug', 'location', 'is_active', 'work_start_time', 'work_end_time', 'is_24_hours', 'service_ids', 'showFormDrawer']);
        $this->token_cutoff_time = '06:00';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(MasterDataService $masterService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->slug = Str::slug(trim($this->slug) !== '' ? $this->slug : $this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('tq_issuers', 'name')->ignore($this->editingId)],
            'slug' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('tq_issuers', 'slug')->ignore($this->editingId),
            ],
            'location' => ['nullable', 'string', 'max:150'],
            'is_active' => ['boolean'],
            'token_cutoff_time' => ['required', 'date_format:H:i'],
            'is_24_hours' => ['boolean'],
            'work_start_time' => [Rule::requiredIf(! $this->is_24_hours), 'nullable', 'date_format:H:i'],
            'work_end_time' => [Rule::requiredIf(! $this->is_24_hours), 'nullable', 'date_format:H:i'],
            'service_ids' => ['array'],
            'service_ids.*' => ['integer', 'exists:tq_services,id'],
        ], [
            'slug.regex' => 'URL slug must contain only lowercase letters, numbers, and hyphens.',
            'work_start_time.required' => 'Working start time is required unless 24-hour operation is enabled.',
            'work_end_time.required' => 'Working end time is required unless 24-hour operation is enabled.',
        ]);

        if (! $this->is_24_hours && IssuerSchedule::normalizeTime($this->work_start_time) === IssuerSchedule::normalizeTime($this->work_end_time)) {
            $this->addError('work_end_time', 'Working end time must differ from start time unless 24-hour operation is enabled.');

            return;
        }

        $masterService->saveIssuer($this->editingId, $validated, $validated['service_ids'] ?? []);

        session()->flash('status', $this->editingId ? 'Token issuer updated.' : 'Token issuer created.');
        $this->cancelEdit();
    }

    public function render()
    {
        $issuers = Issuer::query()
            ->with('services')
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('location', 'like', $term));
            })
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(10);

        $allServices = Service::query()
            ->with('category')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.issuer-manager', [
            'issuers' => $issuers,
            'allServices' => $allServices,
        ])->title('Token Issuers - KYAMCH TQMS');
    }
}

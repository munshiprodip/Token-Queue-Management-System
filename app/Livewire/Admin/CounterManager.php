<?php

namespace App\Livewire\Admin;

use App\Enums\TokenStatus;
use App\Models\Counter;
use App\Models\Service;
use App\Services\MasterDataService;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class CounterManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showFormDrawer = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $name = '';

    public string $location = '';

    public bool $is_active = true;

    /** @var array<int, int|string> */
    public array $service_ids = [];

    /** @var array<int, string> */
    public array $displayCounters = [];

    public ?int $releasingCounterId = null;

    public string $releaseReason = '';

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

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $counter = Counter::with('services')->findOrFail($id);
        $this->editingId = $counter->id;
        $this->code = $counter->code;
        $this->name = $counter->name;
        $this->location = $counter->location ?? '';
        $this->is_active = $counter->is_active;
        $this->service_ids = $counter->services->pluck('id')->map(fn ($v) => (string) $v)->all();
        $this->showFormDrawer = true;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'code', 'name', 'location', 'is_active', 'service_ids', 'showFormDrawer']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(MasterDataService $masterService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->code = Str::upper(trim($this->code));

        $validated = $this->validate([
            'code' => [
                'required',
                'string',
                'max:24',
                'regex:/^[A-Z0-9_-]{1,24}$/',
                Rule::unique('tq_counters', 'code')->ignore($this->editingId),
            ],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:150'],
            'is_active' => ['boolean'],
            'service_ids' => ['array'],
            'service_ids.*' => ['integer', 'exists:tq_services,id'],
        ], [
            'code.regex' => 'Counter code must be 1 to 24 uppercase letters, digits, underscores, or hyphens.',
        ]);

        $masterService->saveCounter($this->editingId, $validated, $validated['service_ids'] ?? []);

        session()->flash('status', $this->editingId ? 'Service counter updated.' : 'Service counter created.');
        $this->cancelEdit();
    }

    public function promptRelease(int $counterId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->releasingCounterId = $counterId;
        $this->releaseReason = '';
        $this->resetValidation('releaseReason');
    }

    public function cancelRelease(): void
    {
        $this->releasingCounterId = null;
        $this->releaseReason = '';
        $this->resetValidation('releaseReason');
    }

    public function confirmRelease(MasterDataService $masterService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        if (! $this->releasingCounterId) {
            return;
        }

        $this->validate([
            'releaseReason' => ['required', 'string', 'max:255'],
        ]);

        $masterService->releaseIdleCounter($this->releasingCounterId, auth()->id(), $this->releaseReason);

        session()->flash('status', 'Abandoned idle counter released.');
        $this->cancelRelease();
    }

    public function render()
    {
        $counters = Counter::query()
            ->with(['services', 'operator'])
            ->withCount(['tokens as active_called_count' => fn ($q) => $q->where('status', TokenStatus::CALLED->value)])
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('location', 'like', $term));
            })
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('code')
            ->paginate(10);

        $allServices = Service::query()
            ->with('category')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $activeCounterCodes = Counter::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->pluck('code')
            ->all();

        $selectedCodes = collect($this->displayCounters)
            ->filter(fn ($code) => in_array($code, $activeCounterCodes, true))
            ->values()
            ->all();

        $displayUrl = $selectedCodes !== []
            ? url('/display?counters='.implode(',', $selectedCodes))
            : null;

        return view('livewire.admin.counter-manager', [
            'counters' => $counters,
            'allServices' => $allServices,
            'activeCounterCodes' => $activeCounterCodes,
            'displayUrl' => $displayUrl,
        ])->title('Service Counters - KYAMCH TQMS');
    }
}

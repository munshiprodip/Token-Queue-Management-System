<?php

namespace App\Livewire\Admin;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\TokenSequence;
use App\Services\MasterDataService;
use App\Support\ServiceIcons;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ServiceManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $statusFilter = '';

    public string $iconSearch = '';

    public bool $showFormDrawer = false;

    public ?int $editingId = null;

    public ?int $category_id = null;

    public string $name = '';

    public string $token_prefix = '';

    public string $icon = '';

    public int $display_order = 0;

    public bool $is_active = true;

    public bool $prefixLocked = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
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

    public function selectIcon(string $iconKey): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        if (ServiceIcons::isValid($iconKey)) {
            $this->icon = $iconKey;
        }
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $service = Service::findOrFail($id);
        $this->editingId = $service->id;
        $this->category_id = $service->category_id;
        $this->name = $service->name;
        $this->token_prefix = $service->token_prefix;
        $this->icon = (string) ($service->icon ?? '');
        $this->display_order = $service->display_order;
        $this->is_active = $service->is_active;
        $this->prefixLocked = Token::where('service_id', $service->id)->exists()
            || TokenSequence::where('service_id', $service->id)->exists();
        $this->showFormDrawer = true;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'category_id', 'name', 'token_prefix', 'icon', 'iconSearch', 'display_order', 'is_active', 'prefixLocked', 'showFormDrawer']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(MasterDataService $masterService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->token_prefix = Str::upper(trim($this->token_prefix));

        $validated = $this->validate([
            'category_id' => ['required', 'integer', 'exists:tq_service_categories,id'],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('tq_services', 'name')
                    ->where(fn ($q) => $q->where('category_id', $this->category_id))
                    ->ignore($this->editingId),
            ],
            'token_prefix' => [
                'required',
                'string',
                'max:8',
                'regex:/^[A-Z0-9]{1,8}$/',
                Rule::unique('tq_services', 'token_prefix')->ignore($this->editingId),
            ],
            'icon' => ['nullable', 'string', Rule::in(array_merge([''], array_keys(ServiceIcons::all())))],
            'display_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ], [
            'token_prefix.regex' => 'Token prefix must be 1 to 8 uppercase letters or digits.',
        ]);

        $masterService->saveService($this->editingId, $validated);

        session()->flash('status', $this->editingId ? 'Service updated.' : 'Service created.');
        $this->cancelEdit();
    }

    public function render()
    {
        $services = Service::query()
            ->with('category')
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('token_prefix', 'like', $term));
            })
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category_id', (int) $this->categoryFilter))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('display_order')
            ->orderBy('name')
            ->paginate(10);

        $categories = ServiceCategory::query()
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.service-manager', [
            'services' => $services,
            'categories' => $categories,
            'availableIcons' => ServiceIcons::search($this->iconSearch),
        ])->title('Services - KYAMCH TQMS');
    }
}

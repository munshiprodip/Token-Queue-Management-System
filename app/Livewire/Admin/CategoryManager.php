<?php

namespace App\Livewire\Admin;

use App\Models\ServiceCategory;
use App\Services\MasterDataService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class CategoryManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showFormDrawer = false;

    public ?int $editingId = null;

    public string $name = '';

    public int $display_order = 0;

    public bool $is_active = true;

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

        $category = ServiceCategory::findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->display_order = $category->display_order;
        $this->is_active = $category->is_active;
        $this->showFormDrawer = true;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'name', 'display_order', 'is_active', 'showFormDrawer']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(MasterDataService $service): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('tq_service_categories', 'name')->ignore($this->editingId)],
            'display_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ]);

        $service->saveCategory($this->editingId, $validated);

        session()->flash('status', $this->editingId ? 'Service category updated.' : 'Service category created.');
        $this->cancelEdit();
    }

    public function render()
    {
        $categories = ServiceCategory::query()
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%'))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->withCount('services')
            ->orderBy('display_order')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin.category-manager', [
            'categories' => $categories,
        ])->title('Service Categories - KYAMCH TQMS');
    }
}

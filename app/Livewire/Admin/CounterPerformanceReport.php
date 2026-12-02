<?php

namespace App\Livewire\Admin;

use App\Models\Counter;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\ReportQueryService;
use App\Support\TqmsTime;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CounterPerformanceReport extends Component
{
    public string $date_from = '';

    public string $date_to = '';

    public string $category_id = '';

    public string $service_id = '';

    public string $counter_id = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $today = TqmsTime::todayDate();
        $this->date_from = $today;
        $this->date_to = $today;
    }

    public function render(ReportQueryService $reports)
    {
        $filters = [
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'category_id' => $this->category_id,
            'service_id' => $this->service_id,
            'counter_id' => $this->counter_id,
        ];

        $rows = $reports->counterPerformance($filters);

        return view('livewire.admin.counter-performance-report', [
            'rows' => $rows,
            'categories' => ServiceCategory::orderBy('display_order')->orderBy('name')->get(),
            'services' => Service::orderBy('display_order')->orderBy('name')->get(),
            'counters' => Counter::orderBy('code')->get(),
            'csvUrl' => route('admin.reports.counters.csv', array_filter($filters, fn ($v) => $v !== '')),
        ])->title('Counter Performance - KYAMCH TQMS');
    }
}

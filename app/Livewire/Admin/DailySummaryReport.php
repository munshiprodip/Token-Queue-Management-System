<?php

namespace App\Livewire\Admin;

use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\ReportQueryService;
use App\Support\TqmsTime;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class DailySummaryReport extends Component
{
    public string $date_from = '';

    public string $date_to = '';

    public string $category_id = '';

    public string $service_id = '';

    public string $issuer_id = '';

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
            'issuer_id' => $this->issuer_id,
        ];

        $rows = $reports->dailySummary($filters);

        return view('livewire.admin.daily-summary-report', [
            'rows' => $rows,
            'categories' => ServiceCategory::orderBy('display_order')->orderBy('name')->get(),
            'services' => Service::orderBy('display_order')->orderBy('name')->get(),
            'issuers' => Issuer::orderBy('name')->get(),
            'csvUrl' => route('admin.reports.daily.csv', array_filter($filters, fn ($v) => $v !== '')),
        ])->title('Daily Token Summary - KYAMCH TQMS');
    }
}

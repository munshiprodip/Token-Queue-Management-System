<?php

namespace App\Livewire\Admin;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceTokenReset;
use App\Services\ServiceTokenResetService;
use App\Support\TqmsTime;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ServiceTokenResetManager extends Component
{
    use WithPagination;

    public string $category_id = '';

    public string $service_id = '';

    public string $token_date = '';

    public string $reset_type = ServiceTokenResetService::TYPE_WAITING_QUEUE;

    public string $reason = '';

    public bool $confirmed = false;

    public string $request_key = '';

    public bool $showConfirmModal = false;

    public ?string $pendingFingerprint = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->token_date = TqmsTime::todayDate();
        $firstService = Service::query()->orderBy('display_order')->orderBy('name')->first();
        if ($firstService) {
            $this->service_id = (string) $firstService->id;
        }
        $this->request_key = (string) Str::uuid();
    }

    public function updatedCategoryId(): void
    {
        $filtered = Service::query()
            ->when($this->category_id !== '', fn ($q) => $q->where('category_id', (int) $this->category_id))
            ->orderBy('display_order')
            ->orderBy('name')
            ->first();

        $this->service_id = $filtered ? (string) $filtered->id : '';
        $this->dismissConfirmation();
    }

    public function updatedServiceId(): void
    {
        $this->dismissConfirmation();
    }

    public function updatedTokenDate(): void
    {
        $this->dismissConfirmation();
    }

    public function updatedResetType(): void
    {
        $this->dismissConfirmation();
    }

    public function promptConfirmation(ServiceTokenResetService $resetService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $today = TqmsTime::todayDate();

        $this->validate([
            'service_id' => ['required', 'integer', 'exists:tq_services,id'],
            'token_date' => ['required', 'date', 'after_or_equal:'.$today],
            'reset_type' => ['required', Rule::in([
                ServiceTokenResetService::TYPE_WAITING_QUEUE,
                ServiceTokenResetService::TYPE_TOKEN_SEQUENCE,
            ])],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'confirmed' => ['accepted'],
        ], [
            'token_date.after_or_equal' => "Historical service dates before {$today} cannot be reset.",
            'confirmed.accepted' => 'You must confirm that you understand the consequences of this reset.',
        ]);

        $summary = $resetService->summarizeScope((int) $this->service_id, $this->token_date);

        if ($this->reset_type === ServiceTokenResetService::TYPE_WAITING_QUEUE) {
            if ($summary['called_count'] > 0) {
                $this->addError('reset', 'Cannot reset waiting queue while tokens are currently CALLED at a counter.');

                return;
            }
            if ($summary['affected_queue_count'] === 0) {
                $this->addError('reset', 'There are no WAITING or SKIPPED tokens to cancel for this service and date.');

                return;
            }
        } else {
            if ($summary['total_issued'] > 0) {
                $this->addError('reset', 'Cannot reset token sequence because tokens have already been issued for this service and date.');

                return;
            }
        }

        $this->pendingFingerprint = $summary['fingerprint'];
        $this->showConfirmModal = true;
    }

    public function dismissConfirmation(): void
    {
        $this->showConfirmModal = false;
        $this->pendingFingerprint = null;
        $this->resetValidation('reset');
    }

    public function executeReset(ServiceTokenResetService $resetService): void
    {
        $admin = auth()->user();
        abort_unless($admin && $admin->isAdmin(), 403);

        try {
            $record = $resetService->executeReset($admin, [
                'service_id' => (int) $this->service_id,
                'token_date' => $this->token_date,
                'reset_type' => $this->reset_type,
                'reason' => $this->reason,
                'request_key' => $this->request_key,
                'expected_fingerprint' => $this->pendingFingerprint,
            ]);
        } catch (ValidationException $e) {
            $this->showConfirmModal = false;
            $this->pendingFingerprint = null;
            throw $e;
        }

        $this->showConfirmModal = false;
        $this->pendingFingerprint = null;
        $this->reason = '';
        $this->confirmed = false;
        $this->request_key = (string) Str::uuid();

        $msg = $record->reset_type === ServiceTokenResetService::TYPE_WAITING_QUEUE
            ? "Waiting queue reset complete. {$record->affected_tokens_count} token(s) cancelled; sequence preserved at {$record->new_sequence}."
            : 'Token sequence reset to 000. Next token will start from 001.';

        session()->flash('status', $msg);
        $this->resetPage();
    }

    public function render(ServiceTokenResetService $resetService)
    {
        $today = TqmsTime::todayDate();

        $categories = ServiceCategory::query()->orderBy('display_order')->orderBy('name')->get();
        $services = Service::query()
            ->with('category')
            ->when($this->category_id !== '', fn ($q) => $q->where('category_id', (int) $this->category_id))
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $summary = null;
        if ($this->service_id !== '' && $this->token_date !== '') {
            $summary = $resetService->summarizeScope((int) $this->service_id, $this->token_date);
        }

        $history = ServiceTokenReset::query()
            ->with(['service', 'resetBy'])
            ->orderByDesc('reset_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.admin.service-token-reset-manager', [
            'today' => $today,
            'categories' => $categories,
            'services' => $services,
            'summary' => $summary,
            'history' => $history,
        ])->title('Reset Service Tokens - KYAMCH TQMS');
    }
}

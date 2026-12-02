<?php

namespace App\Livewire\Kiosk;

use App\Models\Issuer;
use App\Models\Service;
use App\Services\TokenIssuanceService;
use App\Support\IssuerSchedule;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.kiosk')]
class SelfServiceKiosk extends Component
{
    public string $slug = '';

    public string $requestKey = '';

    /** @var array{id: int, token_no: string, service_name: string, service_date_formatted: string, issuer_name: string, issuer_location: string|null, issued_date_local: string, issued_time_local: string, open_counters_count: int, print_nonce: string}|null */
    public ?array $issuedReceipt = null;

    public ?string $errorMessage = null;

    public function mount(string $slug): void
    {
        $this->slug = Str::lower(trim($slug));
        $this->requestKey = (string) Str::uuid();
    }

    public function selectAndIssue(int $serviceId, TokenIssuanceService $issuanceService): void
    {
        $this->errorMessage = null;

        $rateKey = 'kiosk-issue:'.$this->slug.'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 60)) {
            $this->errorMessage = 'Too many requests. Please wait a moment and try again.';

            return;
        }
        RateLimiter::hit($rateKey, 60);

        try {
            $result = $issuanceService->issueKioskToken($this->slug, $serviceId, $this->requestKey);
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first() ?? 'Unable to issue token.';

            return;
        }

        $token = $result['token'];
        $serviceDateFormatted = CarbonImmutable::createFromFormat('Y-m-d', $token->token_date, TqmsTime::businessTimezone())
            ->format('d M Y');

        $this->issuedReceipt = [
            'id' => $token->id,
            'token_no' => $token->token_no,
            'service_name' => $token->service?->name ?? '',
            'service_date_formatted' => $serviceDateFormatted,
            'issuer_name' => $token->issuer?->name ?? '',
            'issuer_location' => $token->issuer?->location,
            'issued_date_local' => TqmsTime::formatLocal($token->issued_at, 'd M Y'),
            'issued_time_local' => TqmsTime::formatLocal($token->issued_at, 'h:i:s A'),
            'open_counters_count' => $result['open_counters_count'],
            'print_nonce' => (string) Str::uuid(),
        ];

        // Rotate key only after committed issuance so retries return the committed token.
        $this->requestKey = (string) Str::uuid();

        $this->dispatch('kiosk-print', nonce: $this->issuedReceipt['print_nonce']);
    }

    public function resetForNextPatient(): void
    {
        $this->issuedReceipt = null;
        $this->errorMessage = null;
    }

    public function render()
    {
        $issuer = Issuer::query()
            ->where('slug', $this->slug)
            ->first();

        $isAvailable = $issuer !== null && $issuer->is_active;
        $isOpenNow = $isAvailable && IssuerSchedule::isWithinWorkingHours($issuer);

        $serviceDateEn = null;
        $serviceDateBn = null;
        $workingHoursLabel = null;

        if ($isAvailable) {
            $serviceDate = IssuerSchedule::calculateServiceDate($issuer);
            $serviceDateEn = CarbonImmutable::createFromFormat('Y-m-d', $serviceDate, TqmsTime::businessTimezone())
                ->format('d F Y');
            $serviceDateBn = TqmsTime::formatBanglaDate($serviceDate);
            $workingHoursLabel = IssuerSchedule::workingHoursLabel($issuer);
        }

        $services = collect();
        if ($isOpenNow) {
            $services = Service::query()
                ->with('category')
                ->where('is_active', true)
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->whereHas('issuers', fn ($q) => $q->where('tq_issuers.id', $issuer->id))
                ->withCount([
                    'counters as active_counters_count' => fn ($q) => $q->where('is_active', true),
                ])
                ->orderBy('display_order')
                ->orderBy('name')
                ->get();
        }

        return view('livewire.kiosk.self-service-kiosk', [
            'issuer' => $issuer,
            'isAvailable' => $isAvailable,
            'isOpenNow' => $isOpenNow,
            'serviceDateEn' => $serviceDateEn,
            'serviceDateBn' => $serviceDateBn,
            'workingHoursLabel' => $workingHoursLabel,
            'services' => $services,
        ])->title(($issuer ? $issuer->name.' — ' : '').'Self-Service Kiosk');
    }
}

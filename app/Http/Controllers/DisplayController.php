<?php

namespace App\Http\Controllers;

use App\Enums\TokenEventType;
use App\Enums\TokenStatus;
use App\Models\Counter;
use App\Models\Token;
use App\Models\TokenEvent;
use App\Services\DisplayAdvertisementService;
use App\Services\OrganizationSettingsService;
use App\Services\VoiceSettingsService;
use App\Support\TqmsTime;
use App\Support\VoiceAnnouncementFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DisplayController extends Controller
{
    public function show(
        Request $request,
        VoiceSettingsService $voiceSettings,
        DisplayAdvertisementService $adService
    ): View {
        $counters = $this->resolveScopedCounters($request);
        $adSettings = $adService->currentSettings();
        $adPlaylist = $counters->isNotEmpty()
            ? $adService->eligibleMediaForCounters($counters->pluck('id')->all())
            : [];

        return view('display.show', [
            'counters' => $counters,
            'scopeQuery' => $counters->pluck('code')->implode(','),
            'pollMs' => (int) config('tqms.display_poll_ms', 2500),
            'hasValidScope' => $counters->isNotEmpty(),
            'voiceSettings' => $voiceSettings->current(),
            'adConfig' => [
                'signature' => $adService->configSignature($adSettings, $adPlaylist),
                'settings' => $adSettings,
                'playlist' => $adPlaylist,
            ],
        ]);
    }

    public function poll(
        Request $request,
        OrganizationSettingsService $orgSettings,
        VoiceSettingsService $voiceSettings,
        DisplayAdvertisementService $adService
    ): JsonResponse {
        $counters = $this->resolveScopedCounters($request);

        if ($counters->isEmpty()) {
            return response()->json([
                'valid_scope' => false,
                'message' => 'Invalid or missing counter scope.',
                'counters' => [],
                'latest_call' => null,
                'events' => [],
                'server_time_local' => TqmsTime::formatLocal(TqmsTime::nowUtc(), 'd M Y, h:i:s A'),
            ], 422);
        }

        $counterIds = $counters->pluck('id')->all();

        $calledTokens = Token::query()
            ->with('service')
            ->whereIn('counter_id', $counterIds)
            ->where('status', TokenStatus::CALLED->value)
            ->get()
            ->keyBy('counter_id');

        $counterSnapshots = $counters->map(function (Counter $counter) use ($calledTokens): array {
            /** @var Token|null $tok */
            $tok = $calledTokens->get($counter->id);

            return [
                'counter_id' => $counter->id,
                'counter_code' => $counter->code,
                'counter_name' => $counter->name,
                'is_open' => $counter->is_open,
                'token_id' => $tok?->id,
                'token_no' => $tok?->token_no,
                'service_name' => $tok?->service?->name,
                'called_at_ts' => $tok?->called_at?->timestamp,
                'called_at_local' => $tok ? TqmsTime::formatLocal($tok->called_at, 'h:i:s A') : null,
            ];
        })->values();

        /** @var Token|null $latestToken */
        $latestToken = $calledTokens->sortByDesc(fn (Token $t) => [$t->called_at?->timestamp ?? 0, $t->id])->first();

        $freshnessSeconds = max(10, (int) config('tqms.display_freshness_seconds', 60));
        $cutoff = TqmsTime::nowUtc()->subSeconds($freshnessSeconds);

        // Retrieve recent CALL/RECALL events with overlap and filter strictly to still-CALLED tokens at that counter.
        $events = TokenEvent::query()
            ->with(['token.service', 'counter'])
            ->whereIn('counter_id', $counterIds)
            ->whereIn('event_type', [TokenEventType::CALL->value, TokenEventType::RECALL->value])
            ->where('action_at', '>=', $cutoff)
            ->orderBy('action_at')
            ->orderBy('id')
            ->get()
            ->filter(function (TokenEvent $event) use ($calledTokens): bool {
                /** @var Token|null $currentAtCounter */
                $currentAtCounter = $calledTokens->get($event->counter_id);

                return $currentAtCounter !== null && $currentAtCounter->id === $event->token_id;
            })
            ->map(fn (TokenEvent $event): array => [
                'event_id' => $event->id,
                'event_type' => $event->event_type->value,
                'token_no' => $event->token?->token_no,
                'service_name' => $event->token?->service?->name,
                'counter_code' => $event->counter?->code,
                'counter_name' => $event->counter?->name,
                'action_at_local' => TqmsTime::formatLocal($event->action_at, 'h:i:s A'),
                'announcement_text' => VoiceAnnouncementFormatter::format(
                    (string) $event->token?->token_no,
                    (string) $event->counter?->code
                ),
            ])
            ->values();

        $adSettings = $adService->currentSettings();
        $adPlaylist = $adService->eligibleMediaForCounters($counterIds);

        return response()->json([
            'valid_scope' => true,
            'organization' => $orgSettings->publicBranding(),
            'voice_settings' => $voiceSettings->current(),
            'ad_config' => [
                'signature' => $adService->configSignature($adSettings, $adPlaylist),
                'settings' => $adSettings,
                'playlist' => $adPlaylist,
            ],
            'counters' => $counterSnapshots,
            'latest_call' => $latestToken ? [
                'token_no' => $latestToken->token_no,
                'service_name' => $latestToken->service?->name,
                'counter_code' => $counters->firstWhere('id', $latestToken->counter_id)?->code,
                'counter_name' => $counters->firstWhere('id', $latestToken->counter_id)?->name,
                'called_at_local' => TqmsTime::formatLocal($latestToken->called_at, 'h:i:s A'),
            ] : null,
            'events' => $events,
            'server_time_local' => TqmsTime::formatLocal(TqmsTime::nowUtc(), 'd M Y, h:i:s A'),
        ]);
    }

    /**
     * @return Collection<int, Counter>
     */
    private function resolveScopedCounters(Request $request): Collection
    {
        $raw = (string) $request->query('counters', '');
        $codes = collect(explode(',', $raw))
            ->map(fn (string $code) => Str::upper(trim($code)))
            ->filter(fn (string $code) => $code !== '' && preg_match('/^[A-Z0-9_-]{1,24}$/', $code) === 1)
            ->unique()
            ->values()
            ->all();

        if ($codes === []) {
            return collect();
        }

        return Counter::query()
            ->where('is_active', true)
            ->whereIn('code', $codes)
            ->orderBy('code')
            ->get();
    }
}

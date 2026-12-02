<?php

namespace App\Support;

use App\Models\Issuer;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class IssuerSchedule
{
    public static function normalizeTime(?string $time): ?string
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        return CarbonImmutable::parse(trim($time), TqmsTime::businessTimezone())->format('H:i:s');
    }

    /**
     * Calculate the token service date (Y-m-d) in Asia/Dhaka using the issuer's cutoff time.
     *
     * IF current local time >= cutoff time: Current Local Date + 1 day
     * ELSE: Current Local Date
     */
    public static function calculateServiceDate(Issuer $issuer, ?CarbonInterface $now = null): string
    {
        $instant = $now ? CarbonImmutable::instance($now) : TqmsTime::nowUtc();
        $local = $instant->setTimezone(TqmsTime::businessTimezone());

        $cutoff = self::normalizeTime($issuer->token_cutoff_time) ?? '06:00:00';
        $currentTime = $local->format('H:i:s');

        if ($currentTime >= $cutoff) {
            return $local->addDay()->toDateString();
        }

        return $local->toDateString();
    }

    /**
     * Validate whether the current server time (Asia/Dhaka) is within the issuer's configured working hours.
     *
     * Opening time is inclusive; closing time is exclusive.
     */
    public static function isWithinWorkingHours(Issuer $issuer, ?CarbonInterface $now = null): bool
    {
        if (! $issuer->is_active) {
            return false;
        }

        if ($issuer->is_24_hours) {
            return true;
        }

        $start = self::normalizeTime($issuer->work_start_time);
        $end = self::normalizeTime($issuer->work_end_time);

        if (! $start || ! $end || $start === $end) {
            return false;
        }

        $instant = $now ? CarbonImmutable::instance($now) : TqmsTime::nowUtc();
        $currentTime = $instant->setTimezone(TqmsTime::businessTimezone())->format('H:i:s');

        if ($start < $end) {
            return $currentTime >= $start && $currentTime < $end;
        }

        // Overnight interval (e.g. 20:00:00 to 04:00:00)
        return $currentTime >= $start || $currentTime < $end;
    }

    public static function workingHoursLabel(Issuer $issuer): string
    {
        if ($issuer->is_24_hours) {
            return '24 Hours';
        }

        $start = self::normalizeTime($issuer->work_start_time);
        $end = self::normalizeTime($issuer->work_end_time);

        if (! $start || ! $end || $start === $end) {
            return 'Not Configured';
        }

        return TqmsTime::formatTime12h($start).' – '.TqmsTime::formatTime12h($end);
    }
}

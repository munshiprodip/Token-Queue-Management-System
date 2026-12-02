<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class TqmsTime
{
    public static function businessTimezone(): string
    {
        return (string) config('tqms.business_timezone', 'Asia/Dhaka');
    }

    public static function nowUtc(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC');
    }

    public static function todayDate(?CarbonInterface $now = null): string
    {
        $instant = $now ? CarbonImmutable::instance($now) : self::nowUtc();

        return $instant->setTimezone(self::businessTimezone())->toDateString();
    }

    public static function formatLocal(?CarbonInterface $dt, string $format = 'd M Y, h:i A'): string
    {
        if (! $dt) {
            return '—';
        }

        return CarbonImmutable::instance($dt)->setTimezone(self::businessTimezone())->format($format);
    }

    public static function formatLocalTime(?CarbonInterface $dt): string
    {
        return self::formatLocal($dt, 'h:i:s A');
    }

    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null || $seconds < 0) {
            return '—';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %02dm %02ds', $hours, $minutes, $secs);
        }

        if ($minutes > 0) {
            return sprintf('%dm %02ds', $minutes, $secs);
        }

        return sprintf('%ds', $secs);
    }

    public static function formatBanglaDate(string $ymd): string
    {
        $date = CarbonImmutable::createFromFormat('Y-m-d', $ymd, self::businessTimezone());

        $months = [
            1 => 'জানুয়ারি',
            2 => 'ফেব্রুয়ারি',
            3 => 'মার্চ',
            4 => 'এপ্রিল',
            5 => 'মে',
            6 => 'জুন',
            7 => 'জুলাই',
            8 => 'আগস্ট',
            9 => 'সেপ্টেম্বর',
            10 => 'অক্টোবর',
            11 => 'নভেম্বর',
            12 => 'ডিসেম্বর',
        ];

        $banglaDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $day = str_replace(range('0', '9'), $banglaDigits, $date->format('d'));
        $year = str_replace(range('0', '9'), $banglaDigits, $date->format('Y'));
        $month = $months[(int) $date->format('n')] ?? $date->format('F');

        return "{$day} {$month} {$year}";
    }

    public static function formatTime12h(?string $time): string
    {
        if (! $time) {
            return '—';
        }

        return CarbonImmutable::parse($time, self::businessTimezone())->format('h:i A');
    }
}

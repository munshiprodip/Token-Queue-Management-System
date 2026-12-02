<?php

namespace App\Support;

class VoiceAnnouncementFormatter
{
    private const DIGIT_WORDS = [
        '0' => 'zero',
        '1' => 'one',
        '2' => 'two',
        '3' => 'three',
        '4' => 'four',
        '5' => 'five',
        '6' => 'six',
        '7' => 'seven',
        '8' => 'eight',
        '9' => 'nine',
    ];

    /**
     * Format token number and counter code into exact humanized speech text:
     * "[Prefix-SL], counter number [Counter Number]."
     *
     * Example: REG-005 + C03 => "R E G zero zero five, counter number three."
     */
    public static function format(string $tokenNo, string $counterCode): string
    {
        $cleanToken = strtoupper(trim($tokenNo));
        $parts = explode('-', $cleanToken, 2);

        $prefix = $parts[0] ?? '';
        $serial = $parts[1] ?? '';

        $spokenPrefixParts = [];
        foreach (str_split($prefix) as $char) {
            if (isset(self::DIGIT_WORDS[$char])) {
                $spokenPrefixParts[] = self::DIGIT_WORDS[$char];
            } elseif (ctype_alpha($char)) {
                $spokenPrefixParts[] = $char;
            }
        }

        $spokenSerialParts = [];
        foreach (str_split($serial) as $char) {
            if (isset(self::DIGIT_WORDS[$char])) {
                $spokenSerialParts[] = self::DIGIT_WORDS[$char];
            }
        }

        $tokenPhrase = trim(implode(' ', array_merge($spokenPrefixParts, $spokenSerialParts)));
        $counterPhrase = self::formatCounterNumber($counterCode);

        return "{$tokenPhrase}, counter number {$counterPhrase}.";
    }

    public static function formatCounterNumber(string $counterCode): string
    {
        $clean = strtoupper(trim($counterCode));

        if (preg_match('/(\d+)/', $clean, $matches) === 1) {
            $num = (int) $matches[1];

            return self::numberToWords($num);
        }

        return strtolower($clean);
    }

    private static function numberToWords(int $num): string
    {
        if ($num === 0) {
            return 'zero';
        }

        $ones = [
            0 => '', 1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four',
            5 => 'five', 6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine',
            10 => 'ten', 11 => 'eleven', 12 => 'twelve', 13 => 'thirteen', 14 => 'fourteen',
            15 => 'fifteen', 16 => 'sixteen', 17 => 'seventeen', 18 => 'eighteen', 19 => 'nineteen',
        ];

        $tens = [
            2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty',
            6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety',
        ];

        if ($num < 20) {
            return $ones[$num];
        }

        if ($num < 100) {
            $t = intdiv($num, 10);
            $r = $num % 10;

            return $r > 0 ? "{$tens[$t]} {$ones[$r]}" : $tens[$t];
        }

        if ($num < 1000) {
            $h = intdiv($num, 100);
            $r = $num % 100;

            return $r > 0 ? "{$ones[$h]} hundred ".self::numberToWords($r) : "{$ones[$h]} hundred";
        }

        return (string) $num;
    }
}

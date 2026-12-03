<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;

class UserManual
{
    public const VERSION = '1.3';

    public const LAST_UPDATED = '2026-12-03';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allChapters(): array
    {
        $both = [UserRole::ADMIN->value, UserRole::COUNTER_OPERATOR->value];
        $adminOnly = [UserRole::ADMIN->value];

        return [
            [
                'slug' => 'home',
                'number' => '00',
                'title' => 'User Manual Home',
                'group' => 'Getting Started',
                'icon' => 'book-open',
                'roles' => $both,
                'summary' => 'Welcome overview, hospital workflow diagram, user roles, and quick links to operational guides.',
                'keywords' => ['home', 'overview', 'getting started', 'workflow', 'roles'],
                'related' => ['introduction', 'login-navigation', 'counter-operations', 'troubleshooting'],
                'view' => 'manual.chapters.home',
            ],
            [
                'slug' => 'introduction',
                'number' => '01',
                'title' => 'Introduction',
                'group' => 'Getting Started',
                'icon' => 'info',
                'roles' => $both,
                'summary' => 'Purpose of KYAMCH TQMS, role responsibilities, login-free kiosks, and end-to-end patient flow.',
                'keywords' => ['introduction', 'purpose', 'architecture', 'administrator', 'counter operator', 'kiosk'],
                'related' => ['home', 'login-navigation', 'self-service-kiosk', 'counter-operations'],
                'view' => 'manual.chapters.01-introduction',
            ],
            [
                'slug' => 'login-navigation',
                'number' => '02',
                'title' => 'Login and Navigation',
                'group' => 'Getting Started',
                'icon' => 'key',
                'roles' => $both,
                'summary' => 'Signing in, sidebar expand/collapse, menu groups, account dropdown, changing passwords, and signing out.',
                'keywords' => ['login', 'password', 'sidebar', 'navigation', 'sign out', 'account'],
                'related' => ['introduction', 'dashboard', 'counter-operations'],
                'view' => 'manual.chapters.02-login-navigation',
            ],
            [
                'slug' => 'dashboard',
                'number' => '03',
                'title' => 'Dashboard',
                'group' => 'Getting Started',
                'icon' => 'dashboard',
                'roles' => $adminOnly,
                'summary' => 'Understanding token statistics, advance-issued tokens, service date filtering, and live open counters.',
                'keywords' => ['dashboard', 'statistics', 'waiting', 'called', 'completed', 'skipped', 'cancelled', 'advance'],
                'related' => ['reports', 'working-hours-service-date'],
                'view' => 'manual.chapters.03-dashboard',
            ],
            [
                'slug' => 'service-categories',
                'number' => '04',
                'title' => 'Service Categories',
                'group' => 'Master Setup',
                'icon' => 'categories',
                'roles' => $adminOnly,
                'summary' => 'Creating, ordering, and activating hospital service departments such as OPD, IPD, and Imaging.',
                'keywords' => ['category', 'categories', 'department', 'display order', 'deactivate'],
                'related' => ['services', 'token-issuers'],
                'view' => 'manual.chapters.04-service-categories',
            ],
            [
                'slug' => 'services',
                'number' => '05',
                'title' => 'Services',
                'group' => 'Master Setup',
                'icon' => 'services',
                'roles' => $adminOnly,
                'summary' => 'Configuring hospital services, unique token prefixes, medical icons, and issuer/counter mappings.',
                'keywords' => ['services', 'prefix', 'icon', 'ultrasound', 'ecg', 'endoscopy', 'numbering'],
                'related' => ['service-categories', 'token-issuers', 'service-counters'],
                'view' => 'manual.chapters.05-services',
            ],
            [
                'slug' => 'token-issuers',
                'number' => '06',
                'title' => 'Token Issuers',
                'group' => 'Master Setup',
                'icon' => 'issuers',
                'roles' => $adminOnly,
                'summary' => 'Managing self-service kiosk issuing points, service assignments, persistent kiosk URLs, and status.',
                'keywords' => ['token issuer', 'kiosk url', 'slug', 'copy url', 'open kiosk', 'mapping'],
                'related' => ['working-hours-service-date', 'self-service-kiosk', 'services'],
                'view' => 'manual.chapters.06-token-issuers',
            ],
            [
                'slug' => 'working-hours-service-date',
                'number' => '07',
                'title' => 'Working Hours and Token Service Date',
                'group' => 'Master Setup',
                'icon' => 'calendar',
                'roles' => $adminOnly,
                'summary' => 'Opening/closing hours, overnight schedules, 24-hour mode, 06:00 AM cutoff, and advance token dates.',
                'keywords' => ['working hours', 'cutoff', 'advance token', 'service date', 'asia/dhaka', 'overnight', '24 hours'],
                'related' => ['token-issuers', 'self-service-kiosk', 'reports'],
                'view' => 'manual.chapters.07-working-hours-service-date',
            ],
            [
                'slug' => 'service-counters',
                'number' => '08',
                'title' => 'Service Counters',
                'group' => 'Master Setup',
                'icon' => 'counters',
                'roles' => $adminOnly,
                'summary' => 'Setting up service counters, multi-service assignments, operational status, and TV display URL builder.',
                'keywords' => ['counter', 'service counter', 'display url', 'force release', 'multi-service'],
                'related' => ['user-management', 'counter-operations', 'queue-display'],
                'view' => 'manual.chapters.08-service-counters',
            ],
            [
                'slug' => 'user-management',
                'number' => '09',
                'title' => 'User Management',
                'group' => 'Master Setup',
                'icon' => 'users',
                'roles' => $adminOnly,
                'summary' => 'Creating Administrator and Counter Operator accounts, assigning counters, password resets, and deactivation.',
                'keywords' => ['users', 'administrator', 'counter operator', 'password reset', 'deactivate'],
                'related' => ['login-navigation', 'service-counters'],
                'view' => 'manual.chapters.09-user-management',
            ],
            [
                'slug' => 'self-service-kiosk',
                'number' => '10',
                'title' => 'Self-Service Kiosk Operation',
                'group' => 'Kiosk & Printing',
                'icon' => 'issuers',
                'roles' => $both,
                'summary' => 'Patient self-service workflow, displayed service date, single-tap printing, closed screen, and hidden logo exit.',
                'keywords' => ['kiosk', 'self-service', 'single tap', 'silent print', 'double tap', 'exit'],
                'related' => ['token-issuers', 'pos-printer-chrome-setup', 'working-hours-service-date'],
                'view' => 'manual.chapters.10-self-service-kiosk',
            ],
            [
                'slug' => 'pos-printer-chrome-setup',
                'number' => '11',
                'title' => 'POS Printer and Chrome Kiosk Setup',
                'group' => 'Kiosk & Printing',
                'icon' => 'token-print',
                'roles' => $adminOnly,
                'summary' => 'Windows thermal printer setup, 80mm paper, Chrome --kiosk-printing shortcut, MV3 exit extension, and startup.',
                'keywords' => ['pos printer', '80mm', 'chrome kiosk', 'silent printing', 'shortcut', 'extension', 'startup'],
                'related' => ['self-service-kiosk', 'token-print-settings', 'troubleshooting'],
                'view' => 'manual.chapters.11-pos-printer-chrome-setup',
            ],
            [
                'slug' => 'counter-operations',
                'number' => '12',
                'title' => 'Counter Operations',
                'group' => 'Counter & Display',
                'icon' => 'counters',
                'roles' => $both,
                'summary' => 'Opening counters, FIFO Call Next, Recall, Complete, Complete & Call Next, Skip, Requeue, and closing.',
                'keywords' => ['call next', 'recall', 'complete', 'skip', 'requeue', 'fifo', 'open counter', 'close counter'],
                'related' => ['queue-display', 'service-counters', 'troubleshooting'],
                'view' => 'manual.chapters.12-counter-operations',
            ],
            [
                'slug' => 'queue-display',
                'number' => '13',
                'title' => 'Live Patient Queue Display',
                'group' => 'Counter & Display',
                'icon' => 'voice',
                'roles' => $both,
                'summary' => 'Scoped TV display URLs, live connection badge, Enable Sound, voice announcements, and full-screen mode.',
                'keywords' => ['display', 'tv', 'enable sound', 'live', 'offline', 'announcement', 'counter scope'],
                'related' => ['counter-operations', 'voice-settings', 'advertisement-media'],
                'view' => 'manual.chapters.13-queue-display',
            ],
            [
                'slug' => 'advertisement-media',
                'number' => '14',
                'title' => 'Advertisement and Media Management',
                'group' => 'Settings',
                'icon' => 'counters',
                'roles' => $adminOnly,
                'summary' => 'Split-screen queue display ads, uploading JPG/PNG/WebP/MP4/WebM media, scheduling, counter scope, and audio priority.',
                'keywords' => ['advertisement', 'media', 'video', 'image', 'playlist', 'split-screen', 'audio priority'],
                'related' => ['queue-display', 'voice-settings'],
                'view' => 'manual.chapters.14-advertisement-media',
            ],
            [
                'slug' => 'organization-settings',
                'number' => '15',
                'title' => 'Organization Settings',
                'group' => 'Settings',
                'icon' => 'organization',
                'roles' => $adminOnly,
                'summary' => 'Configuring dynamic organization name, logo, subtitle, address, phone, and website across the entire system.',
                'keywords' => ['organization', 'branding', 'logo', 'subtitle', 'address', 'phone', 'website'],
                'related' => ['token-print-settings', 'self-service-kiosk'],
                'view' => 'manual.chapters.15-organization-settings',
            ],
            [
                'slug' => 'token-print-settings',
                'number' => '16',
                'title' => 'Token Print Settings',
                'group' => 'Settings',
                'icon' => 'token-print',
                'roles' => $adminOnly,
                'summary' => '80mm thermal receipt visual designer: paper dimensions, typography, borders, ordering, Bangla instructions, and Test Print.',
                'keywords' => ['print settings', '80mm', 'thermal', 'margins', 'font', 'borders', 'separators', 'test print'],
                'related' => ['organization-settings', 'pos-printer-chrome-setup', 'working-hours-service-date'],
                'view' => 'manual.chapters.16-token-print-settings',
            ],
            [
                'slug' => 'voice-settings',
                'number' => '17',
                'title' => 'Voice Announcement Settings',
                'group' => 'Settings',
                'icon' => 'voice',
                'roles' => $adminOnly,
                'summary' => 'English voice selection, speed, pitch, volume, repetition, and "[Prefix], counter number [N]" format.',
                'keywords' => ['voice', 'announcement', 'speech', 'speed', 'pitch', 'volume', 'repeat'],
                'related' => ['queue-display', 'advertisement-media'],
                'view' => 'manual.chapters.17-voice-settings',
            ],
            [
                'slug' => 'reports',
                'number' => '18',
                'title' => 'Reports',
                'group' => 'Reports & Recovery',
                'icon' => 'daily-summary',
                'roles' => $adminOnly,
                'summary' => 'Daily Token Summary, Token Details & Recovery, Counter Performance, filters, wait/service timings, and CSV exports.',
                'keywords' => ['reports', 'daily summary', 'token details', 'counter performance', 'csv', 'export', 'timings'],
                'related' => ['dashboard', 'recovery-and-reset'],
                'view' => 'manual.chapters.18-reports',
            ],
            [
                'slug' => 'recovery-and-reset',
                'number' => '19',
                'title' => 'Token Recovery and Service Token Reset',
                'group' => 'Reports & Recovery',
                'icon' => 'token-details',
                'roles' => $adminOnly,
                'summary' => 'Resolving prior-day or stranded CALLED tokens, cancelling waiting tokens, resetting waiting queues, and sequence resets.',
                'keywords' => ['recovery', 'reset', 'prior day', 'stranded', 'waiting queue', 'token sequence', 'audit'],
                'related' => ['reports', 'counter-operations'],
                'view' => 'manual.chapters.19-recovery-and-reset',
            ],
            [
                'slug' => 'troubleshooting',
                'number' => '20',
                'title' => 'Troubleshooting and FAQ',
                'group' => 'Support',
                'icon' => 'alert',
                'roles' => $both,
                'summary' => 'Solutions for login, kiosk availability, cutoff dates, thermal printing, Bangla fonts, queue calls, sound, and ads.',
                'keywords' => ['troubleshooting', 'faq', 'help', 'error', 'printer', 'sound', 'offline', 'bangla'],
                'related' => ['counter-operations', 'self-service-kiosk', 'queue-display'],
                'view' => 'manual.chapters.20-troubleshooting',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function chaptersForUser(?User $user): array
    {
        if (! $user || ! ($user->role instanceof UserRole)) {
            return [];
        }

        $roleValue = $user->role->value;

        return array_values(array_filter(
            self::allChapters(),
            fn (array $ch): bool => in_array($roleValue, $ch['roles'], true)
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findForUser(?User $user, string $slug): ?array
    {
        foreach (self::chaptersForUser($user) as $chapter) {
            if ($chapter['slug'] === $slug) {
                return $chapter;
            }
        }

        return null;
    }

    /**
     * @return array{prev: array<string, mixed>|null, next: array<string, mixed>|null}
     */
    public static function previousAndNext(?User $user, string $slug): array
    {
        $chapters = self::chaptersForUser($user);
        foreach ($chapters as $idx => $ch) {
            if ($ch['slug'] === $slug) {
                return [
                    'prev' => $idx > 0 ? $chapters[$idx - 1] : null,
                    'next' => $idx + 1 < count($chapters) ? $chapters[$idx + 1] : null,
                ];
            }
        }

        return ['prev' => null, 'next' => null];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function searchForUser(?User $user, string $query): array
    {
        $needle = mb_strtolower(trim($query));
        $chapters = self::chaptersForUser($user);

        if ($needle === '') {
            return $chapters;
        }

        $results = [];
        foreach ($chapters as $ch) {
            $haystack = mb_strtolower(implode(' ', [
                $ch['number'],
                $ch['title'],
                $ch['group'],
                $ch['summary'],
                implode(' ', $ch['keywords']),
            ]));

            if (str_contains($haystack, $needle)) {
                $results[] = $ch;

                continue;
            }

            if (view()->exists($ch['view'])) {
                $rendered = mb_strtolower(strip_tags(view($ch['view'], [
                    'chapters' => $chapters,
                    'org' => [],
                ])->render()));
                if (str_contains($rendered, $needle)) {
                    $results[] = $ch;
                }
            }
        }

        return $results;
    }
}

<?php

namespace App\Livewire\Manual;

use App\Enums\UserRole;
use App\Support\UserManual;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class HelpCenter extends Component
{
    public string $chapter = 'home';

    public string $search = '';

    public function mount(?string $chapter = null): void
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active && ($user->role instanceof UserRole), 403);

        $slug = $chapter !== null && $chapter !== '' ? $chapter : 'home';

        $existsInCatalog = collect(UserManual::allChapters())->contains(fn (array $ch) => $ch['slug'] === $slug);
        if (! $existsInCatalog) {
            abort(404);
        }

        $authorizedChapter = UserManual::findForUser($user, $slug);
        abort_unless($authorizedChapter !== null, 403, 'You are not authorized to view this manual chapter.');

        $this->chapter = $slug;
    }

    public function render()
    {
        $user = auth()->user();
        $allAuthorized = UserManual::chaptersForUser($user);
        $filteredChapters = UserManual::searchForUser($user, $this->search);
        $currentChapter = UserManual::findForUser($user, $this->chapter) ?? ($allAuthorized[0] ?? null);
        $nav = $currentChapter ? UserManual::previousAndNext($user, $currentChapter['slug']) : ['prev' => null, 'next' => null];

        $grouped = collect($filteredChapters)->groupBy('group');

        $relatedChapters = [];
        if ($currentChapter && ! empty($currentChapter['related'])) {
            foreach ($currentChapter['related'] as $relSlug) {
                $rel = UserManual::findForUser($user, $relSlug);
                if ($rel) {
                    $relatedChapters[] = $rel;
                }
            }
        }

        return view('livewire.manual.help-center', [
            'chapters' => $allAuthorized,
            'groupedChapters' => $grouped,
            'currentChapter' => $currentChapter,
            'prevChapter' => $nav['prev'],
            'nextChapter' => $nav['next'],
            'relatedChapters' => $relatedChapters,
        ])->title(($currentChapter['title'] ?? 'User Manual').' - User Manual');
    }
}

<?php

namespace App\Services;

use App\Models\Issue;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Feature 3: finds approved issues that look like a piece of text, by shared keywords.
 * Used for the student's "is it one of these?" panel and the admin's "possibly similar" list.
 */
class SimilarIssueFinder
{
    /** Two issues need at least this many keywords in common (fewer if the new text is very short). */
    private const MIN_SHARED = 2;

    /** The shared keywords must also be at least this share of the shorter post (0 to 1). */
    private const MIN_OVERLAP = 0.4;

    /** Or the titles alone are this alike (share this fraction of the shorter title's keywords). */
    private const MIN_TITLE_OVERLAP = 0.6;

    private const MAX_RESULTS = 5;

    /** Only the newest issues are compared, which keeps this fast. */
    private const POOL_SIZE = 300;

    private const STOP_WORDS = [
        'the', 'and', 'for', 'are', 'was', 'were', 'with', 'this', 'that', 'these', 'those', 'has', 'have',
        'had', 'from', 'into', 'its', 'but', 'you', 'your', 'our', 'there', 'their', 'they', 'them', 'been',
        'being', 'can', 'will', 'would', 'should', 'could', 'does', 'did', 'not', 'all', 'any', 'very', 'too',
        'also', 'just', 'when', 'where', 'what', 'which', 'who', 'how', 'why', 'than', 'then', 'out', 'off',
        'over', 'under', 'about', 'after', 'before', 'since', 'still', 'again', 'always', 'never', 'some',
        'more', 'most', 'much', 'many', 'one', 'two', 'few', 'here', 'cant', 'cannot', 'dont', 'doesnt',
        'isnt', 'wont', 'get', 'got', 'gets', 'because', 'while', 'every', 'each', 'other', 'another', 'only',
        'even', 'like', 'issue', 'problem', 'please', 'help', 'need', 'needs', 'campus', 'university',
    ];

    /**
     * Approved issues that share keywords with the given text, best match first.
     * Each result carries shared_keywords (array) and votes_count.
     *
     * @return Collection<int, Issue>
     */
    public function find(
        string $title,
        string $description,
        ?string $category = null,
        bool $includeResolved = false,
        ?int $exceptId = null,
        bool $includeUnapproved = false,
    ): Collection {
        $wanted = $this->keywords($title, $description, (string) $category);

        if ($wanted === []) {
            return collect();
        }

        $wantedTitle = $this->keywords($title);
        $needed = min(self::MIN_SHARED, count($wanted));

        return Issue::query()
            ->whereNull('hidden_at')
            ->when(! $includeUnapproved, fn ($query) => $query->where('approval_status', Issue::APPROVAL_APPROVED))
            ->withCount('votes')
            ->when(! $includeResolved, fn ($query) => $query->where('status', '!=', Issue::STATUS_RESOLVED))
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->latest('id')
            ->limit(self::POOL_SIZE)
            ->get()
            ->map(function (Issue $issue) use ($wanted, $wantedTitle) {
                $theirs = $this->keywords($issue->title, $issue->description, (string) $issue->category_text);
                $shared = array_values(array_intersect($wanted, $theirs));
                $smaller = max(1, min(count($wanted), count($theirs)));

                $theirTitle = $this->keywords($issue->title);
                $sharedTitle = array_intersect($wantedTitle, $theirTitle);
                $smallerTitle = max(1, min(count($wantedTitle), count($theirTitle)));

                $issue->setAttribute('shared_keywords', $shared);
                $issue->setAttribute('overlap', count($shared) / $smaller);
                $issue->setAttribute('title_overlap', count($sharedTitle) / $smallerTitle);

                return $issue;
            })
            ->filter(fn (Issue $issue) => $issue->title_overlap >= self::MIN_TITLE_OVERLAP
                || (count($issue->shared_keywords) >= $needed && $issue->overlap >= self::MIN_OVERLAP))
            ->sort(fn (Issue $a, Issue $b) => [count($b->shared_keywords), $b->title_overlap, $b->overlap, $b->votes_count]
                <=> [count($a->shared_keywords), $a->title_overlap, $a->overlap, $a->votes_count])
            ->take(self::MAX_RESULTS)
            ->values();
    }

    /** The distinct keywords of some text: lowercase, no filler words, plurals and -ing/-ed trimmed. */
    public function keywords(string ...$texts): array
    {
        // "Wi-Fi" becomes "wifi" and "isn't" becomes "isnt" before the text is split into words.
        $text = Str::lower(str_replace(['-', "'", '’'], '', implode(' ', $texts)));

        $keywords = [];

        foreach (preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (mb_strlen($word) < 3 || in_array($word, self::STOP_WORDS, true)) {
                continue;
            }

            $keywords[] = $this->stem($word);
        }

        return array_values(array_unique($keywords));
    }

    /** A very light stemmer, so "lights", "light" and "flickering", "flickers" can match. */
    private function stem(string $word): string
    {
        $length = mb_strlen($word);

        if ($length > 4 && Str::endsWith($word, 'ies')) {
            return mb_substr($word, 0, -3).'y';
        }

        if ($length > 5 && Str::endsWith($word, 'ing')) {
            return mb_substr($word, 0, -3);
        }

        if ($length > 4 && Str::endsWith($word, 'ed')) {
            return mb_substr($word, 0, -2);
        }

        if ($length > 3 && Str::endsWith($word, 's') && ! Str::endsWith($word, 'ss')) {
            return mb_substr($word, 0, -1);
        }

        return $word;
    }
}
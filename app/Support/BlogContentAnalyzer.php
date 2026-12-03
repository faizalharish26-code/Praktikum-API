<?php

namespace App\Support;

use InvalidArgumentException;

class BlogContentAnalyzer
{
    /**
     * Count words in a blog content string.
     */
    public function wordCount(string $content): int
    {
        $plainText = trim(preg_replace('/\s+/', ' ', strip_tags($content)) ?? '');

        if ($plainText === '') {
            return 0;
        }

        return count(explode(' ', $plainText));
    }

    /**
     * Estimate reading duration in minutes based on word count.
     */
    public function estimatedReadingMinutes(string $content, int $wordsPerMinute = 200): int
    {
        if ($wordsPerMinute <= 0) {
            throw new InvalidArgumentException('Kecepatan baca harus lebih dari 0 kata per menit.');
        }

        $words = $this->wordCount($content);

        if ($words === 0) {
            return 0;
        }

        return max(1, (int) ceil($words / $wordsPerMinute));
    }

    /**
     * Generate a normalized single-line excerpt with ellipsis if truncated.
     */
    public function excerpt(string $content, int $maxLength = 120): string
    {
        if ($maxLength < 1) {
            throw new InvalidArgumentException('Panjang ringkasan minimal 1 karakter.');
        }

        $normalized = trim(preg_replace('/\s+/', ' ', strip_tags($content)) ?? '');

        if ($normalized === '' || mb_strlen($normalized) <= $maxLength) {
            return $normalized;
        }

        return rtrim(mb_substr($normalized, 0, $maxLength)).'...';
    }
}

<?php

use App\Support\BlogContentAnalyzer;

it('counts words while ignoring extra whitespace and HTML tags', function () {
    $analyzer = new BlogContentAnalyzer;

    expect($analyzer->wordCount(''))->toBe(0)
        ->and($analyzer->wordCount("   \n\t  "))->toBe(0)
        ->and($analyzer->wordCount('<p>Belajar <strong>REST API</strong> dengan Laravel</p>'))->toBe(5);
});

it('calculates estimated reading time in minutes', function () {
    $analyzer = new BlogContentAnalyzer;
    $twoHundredFiftyWords = implode(' ', array_fill(0, 250, 'laravel'));

    expect($analyzer->estimatedReadingMinutes(''))->toBe(0)
        ->and($analyzer->estimatedReadingMinutes('Artikel singkat saja.'))->toBe(1)
        ->and($analyzer->estimatedReadingMinutes($twoHundredFiftyWords, 200))->toBe(2);
});

it('throws an exception when reading speed is not positive', function () {
    $analyzer = new BlogContentAnalyzer;

    expect(fn () => $analyzer->estimatedReadingMinutes('Halo dunia', 0))
        ->toThrow(InvalidArgumentException::class);
});

it('builds normalized excerpts with ellipsis only when truncated', function () {
    $analyzer = new BlogContentAnalyzer;

    expect($analyzer->excerpt("  Halo\n\n  dunia  ", 50))->toBe('Halo dunia')
        ->and($analyzer->excerpt('Pemrograman API menggunakan Laravel Sanctum sangat menyenangkan', 20))
        ->toBe('Pemrograman API meng...');
});

it('throws an exception when excerpt max length is less than one', function () {
    $analyzer = new BlogContentAnalyzer;

    expect(fn () => $analyzer->excerpt('Konten', 0))
        ->toThrow(InvalidArgumentException::class);
});

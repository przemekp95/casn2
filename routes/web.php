<?php

use App\Services\AuthorService;
use Illuminate\Support\Facades\Route;

$authorService = app(AuthorService::class);

$staticPages = [
    '/' => 'index',
    '/kontakt' => 'contact-us',
    '/zbiory' => 'cases',
];

foreach ($staticPages as $path => $view) {
    Route::view($path, $view);
}

Route::permanentRedirect('/team-details', '/autorzy');
Route::permanentRedirect('/blog-list', '/zbiory');
Route::permanentRedirect('/blog-details', '/zbiory');

Route::get('/autorzy', function () use ($authorService) {
    return view('team', ['authors' => $authorService->getAllAuthors()]);
});

foreach ($authorService->getAllArticles() as $article) {
    Route::get($article['path'], static function () use ($article) {
        return view($article['view'], [
            'pageTitle' => $article['title'],
        ]);
    });
}

Route::get('/sitemap.xml', function () use ($authorService, $staticPages) {
    $urls = [];

    foreach (array_keys($staticPages) as $path) {
        $urls[] = [
            'loc' => url($path),
            'lastmod' => now()->toAtomString(),
        ];
    }

    $urls[] = [
        'loc' => url('/autorzy'),
        'lastmod' => now()->toAtomString(),
    ];

    foreach ($authorService->getAllAuthors() as $author) {
        $urls[] = [
            'loc' => url('/'.$author['slug']),
            'lastmod' => now()->toAtomString(),
        ];

        foreach ($author['articles'] as $article) {
            $urls[] = [
                'loc' => url($article['path']),
                'lastmod' => now()->toAtomString(),
            ];
        }
    }

    return response()
        ->view('sitemap', ['urls' => $urls])
        ->header('Content-Type', 'application/xml');
});

Route::get('/{surname}', function (string $surname) use ($authorService) {
    $author = $authorService->findBySlug($surname);

    abort_if($author === null, 404);

    return view('author', $author);
});

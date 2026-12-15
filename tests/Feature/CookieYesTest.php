<?php

declare(strict_types=1);

use Yard\Brave\Hooks\CookieYes;

it('blocks a cookieyes script and hides its src from cookieyes', function () {
	$attrs = (new CookieYes())->blockScript(['src' => 'https://example.nl/a.js', 'async' => true, 'data-cookieyes' => 'cookieyes-analytics']);

	expect($attrs)->toBe([
		'async' => true,
		'data-cookieyes' => 'cookieyes-analytics',
		'type' => 'text/plain',
		'data-src' => 'https://example.nl/a.js',
	]);
});

it('leaves other scripts alone', function () {
	expect((new CookieYes())->blockScript(['src' => 'https://example.nl/a.js']))->toBe(['src' => 'https://example.nl/a.js']);
});

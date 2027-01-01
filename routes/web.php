<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

Route::get('/yard/brave-hooks/assets/markerclusterer/js', function () {
	return new BinaryFileResponse(__DIR__ . '/../public/markerclusterer.min.js', 200, [
		'Content-Type' => 'application/javascript',
		'Cache-Control' => 'public, max-age=31536000, immutable',
	]);
});

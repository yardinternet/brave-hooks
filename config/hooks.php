<?php

declare(strict_types=1);

return [
	'acf' => Yard\Brave\Hooks\ACF::class,
	'admin' => Yard\Brave\Hooks\Admin::class,
	'authorization' => Yard\Brave\Hooks\Authorization::class,
	'block-components' => Yard\Brave\Hooks\BlockComponents::class,
	'cookie-yes' => Yard\Brave\Hooks\CookieYes::class,
	'duplicate-post' => Yard\Brave\Hooks\DuplicatePost::class,
	'elasticsearch' => Yard\Brave\Hooks\Elasticsearch::class,
	'error-handling' => Yard\Brave\Hooks\ErrorHandling::class,
	'external-scripts' => Yard\Brave\Hooks\ExternalScripts::class,
	'crosspost' => Yard\Brave\Hooks\SimpleWPCrosspost::class,
	'facetwp' => Yard\Brave\Hooks\FacetWP::class,
	'gravityforms' => Yard\Brave\Hooks\GravityForms::class,
	'gutenberg' => Yard\Brave\Hooks\Gutenberg::class,
	'imagify' => Yard\Brave\Hooks\Imagify::class,
	'kcc' => Yard\Brave\Hooks\Kcc::class,
	'onelogin' => Yard\Brave\Hooks\OneloginSSO::class,
	'openid-connect' => Yard\Brave\Hooks\OpenIDConnect::class,
	'searchwp' => Yard\Brave\Hooks\SearchWP::class,
	'security' => Yard\Brave\Hooks\Security::class,
	'seopress' => Yard\Brave\Hooks\SEOPress::class,
	'simple-history' => Yard\Brave\Hooks\SimpleHistory::class,
	'simple-multisite-crosspost' => Yard\Brave\Hooks\SimpleMultisiteCrosspost::class,
	'user' => Yard\Brave\Hooks\User::class,
	'warden' => Yard\Brave\Hooks\Warden::class,
	'weglot' => Yard\Brave\Hooks\Weglot::class,
	'page-guard' => Yard\Brave\Hooks\PageGuard::class,
];

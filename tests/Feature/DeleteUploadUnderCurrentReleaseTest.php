<?php

declare(strict_types=1);

use Yard\Brave\Hooks\GravityForms;

if (! class_exists('GFFormsModel')) {
	class GFFormsModel
	{
		public static function get_upload_root(): string
		{
			return '/data/www/site/releases/40/htdocs/wp-content/uploads/gravity_forms/';
		}

		public static function get_upload_url_root(): string
		{
			return 'https://example.nl/wp-content/uploads/gravity_forms/';
		}
	}
}

it('deletes an upload stored under an older release from the current one', function () {
	expect((new GravityForms())->deleteUploadUnderCurrentRelease(
		'/data/www/site/releases/31/htdocs/wp-content/uploads/gravity_forms/1-abc/2026/11/cv.pdf',
		'https://example.nl/wp-content/uploads/gravity_forms/1-abc/2026/11/cv.pdf'
	))->toBe('/data/www/site/releases/40/htdocs/wp-content/uploads/gravity_forms/1-abc/2026/11/cv.pdf');
});

it('keeps the path of a url outside the uploads', function () {
	expect((new GravityForms())->deleteUploadUnderCurrentRelease(
		'/elsewhere/cv.pdf',
		'https://other.nl/wp-content/uploads/gravity_forms/1-abc/2026/11/cv.pdf'
	))->toBe('/elsewhere/cv.pdf');
});

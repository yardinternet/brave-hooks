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
	}
}

it('deletes an upload stored under an older release from the current one', function () {
	expect((new GravityForms())->deleteUploadUnderCurrentRelease(
		'/data/www/site/releases/31/htdocs/wp-content/uploads/gravity_forms/1-abc/2026/11/cv.pdf'
	))->toBe('/data/www/site/releases/40/htdocs/wp-content/uploads/gravity_forms/1-abc/2026/11/cv.pdf');
});

it('moves the encrypted file gravityforms-encryption points to', function () {
	expect((new GravityForms())->deleteUploadUnderCurrentRelease(
		'/data/www/site/releases/31/htdocs/wp-content/uploads/gravity_forms/1-abc/2026/11/6f1c0e9a2b7d'
	))->toBe('/data/www/site/releases/40/htdocs/wp-content/uploads/gravity_forms/1-abc/2026/11/6f1c0e9a2b7d');
});

it('keeps a path outside the uploads', function () {
	expect((new GravityForms())->deleteUploadUnderCurrentRelease('/elsewhere/cv.pdf'))->toBe('/elsewhere/cv.pdf');
});

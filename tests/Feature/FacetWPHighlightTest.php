<?php

declare(strict_types=1);

namespace SearchWP {
	class Highlighter
	{
		public static function apply(string $haystack, string $needle): string
		{
			return (string) preg_replace('/' . str_replace(' ', '|', $needle) . '/i', '<mark>$0</mark>', $haystack);
		}
	}
}

namespace {
	use Yard\Brave\Hooks\FacetWP;

	beforeEach(function () {
		WP_Mock::setUp();
		WP_Mock::userFunction('sanitize_text_field', ['return_arg' => 0]);
	});

	afterEach(function () {
		unset($_GET['_zoeken']);
		WP_Mock::tearDown();
	});

	it('keeps html entities intact when highlighting', function (string $entity) {
		$_GET['_zoeken'] = 'beeld & video';

		$output = (new FacetWP())->setHighlightSearchTerm(['template' => "<h3>Beeld {$entity} Video</h3>"]);

		expect($output['template'])->toBe("<h3><mark>Beeld</mark> {$entity} <mark>Video</mark></h3>");
	})->with(['&#038;', '&amp;', '&#x26;']);

	it('does not highlight inside html tags or entity names', function () {
		$_GET['_zoeken'] = 'amp';

		$output = (new FacetWP())->setHighlightSearchTerm(['template' => '<a href="/amp">Amp &amp; volt</a>']);

		expect($output['template'])->toBe('<a href="/amp"><mark>Amp</mark> &amp; volt</a>');
	});
}

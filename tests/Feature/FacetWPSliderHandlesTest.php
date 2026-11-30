<?php

declare(strict_types=1);

use Yard\Brave\Hooks\FacetWP;

beforeEach(function () {
	$helper = new class() {
		public function get_facet_by_name(string $name): array|false
		{
			return 'prijs' === $name ? ['label' => 'Prijs'] : false;
		}
	};

	$GLOBALS['fwpStub'] = (object) ['helper' => $helper];

	if (! function_exists('FWP')) {
		function FWP(): object
		{
			return $GLOBALS['fwpStub'];
		}
	}
});

it('names slider handles after the facet label', function () {
	$output = (new FacetWP())->nameSliderHandles([
		'settings' => ['prijs' => ['handle_attributes' => [['aria-label' => 'lower'], ['aria-label' => 'upper']]]],
	]);

	expect($output['settings']['prijs']['handle_attributes'])->toBe([
		['aria-label' => 'Minimumprijs'],
		['aria-label' => 'Maximumprijs'],
	]);
});

it('leaves facets without slider handles alone', function () {
	$settings = ['categorie' => ['show_expanded' => 'no'], 'pager' => 'not-an-array'];

	expect((new FacetWP())->nameSliderHandles(['settings' => $settings])['settings'])->toBe($settings);
});

it('returns output without settings unchanged', function () {
	expect((new FacetWP())->nameSliderHandles(['template' => '<div></div>']))->toBe(['template' => '<div></div>']);
});

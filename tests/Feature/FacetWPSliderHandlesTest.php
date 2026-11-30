<?php

declare(strict_types=1);

use Yard\Brave\Hooks\FacetWP;

it('names slider handles after the facet label', function () {
	$output = (new FacetWP())->nameSliderHandles([
		'settings' => [
			'labels' => ['prijs' => 'Prijs in BTW'],
			'prijs' => ['handle_attributes' => [['aria-label' => 'lower'], ['aria-label' => 'upper']]],
		],
	]);

	expect($output['settings']['prijs']['handle_attributes'])->toBe([
		['aria-label' => 'Minimum Prijs in BTW'],
		['aria-label' => 'Maximum Prijs in BTW'],
	]);
});

it('leaves facets without slider handles alone', function () {
	$settings = ['labels' => ['categorie' => 'Categorie'], 'categorie' => ['show_expanded' => 'no'], 'pager' => 'not-an-array'];

	expect((new FacetWP())->nameSliderHandles(['settings' => $settings])['settings'])->toBe($settings);
});

it('returns output without settings unchanged', function () {
	expect((new FacetWP())->nameSliderHandles(['template' => '<div></div>']))->toBe(['template' => '<div></div>']);
});

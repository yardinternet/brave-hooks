<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use WP_HTML_Tag_Processor;
use Yard\Hook\Action;
use Yard\Hook\Filter;

#[Plugin('advanced-custom-fields-pro/acf.php')]
class ACF
{
	private bool $bufferingAutocomplete = false;

	#[Filter('acf/settings/enable_post_types')]
	public function enablePostTypes(): bool
	{
		return false;
	}

	/**
	 * @param array<string, mixed> $api
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('acf/fields/google_map/api')]
	public function my_acf_google_map_api(array $api): array
	{
		$api['key'] = env('GOOGLE_MAPS_API_KEY', '');

		return $api;
	}

	/**
	 * @param array<int, string> $paths
	 *
	 * @return array<int, string>
	 */
	#[Filter('acf/settings/load_json')]
	public function loadJson(array $paths): array
	{
		$paths[] = get_template_directory() . '/acf-json';

		return $paths;
	}

	#[Filter('acf/settings/save_json')]
	public function saveJson(string $path): string
	{
		return get_template_directory() . '/acf-json';
	}

	/**
	 * A11y: add the field's `autocomplete` setting to text, email and url inputs.
	 * ACF has no filter for these attributes, so its render (priority 9) is buffered.
	 *
	 * @param array<string, mixed> $field
	 *
	 * @since 3.6.0
	 */
	#[Action('acf/render_field/type=text', 8)]
	#[Action('acf/render_field/type=email', 8)]
	#[Action('acf/render_field/type=url', 8)]
	public function startAutocompleteBuffer(array $field): void
	{
		$autocomplete = $field['autocomplete'] ?? null;

		if (! is_string($autocomplete) || '' === $autocomplete) {
			return;
		}

		$this->bufferingAutocomplete = ob_start(function (string $buffer) use ($autocomplete): string {
			$html = new WP_HTML_Tag_Processor($buffer);

			if ($html->next_tag(['tag_name' => 'INPUT'])) {
				$html->set_attribute('autocomplete', $autocomplete);
			}

			return $html->get_updated_html();
		});
	}

	/**
	 * @since 3.6.0
	 */
	#[Action('acf/render_field/type=text', 10)]
	#[Action('acf/render_field/type=email', 10)]
	#[Action('acf/render_field/type=url', 10)]
	public function endAutocompleteBuffer(): void
	{
		if (! $this->bufferingAutocomplete) {
			return;
		}

		$this->bufferingAutocomplete = false;
		ob_end_flush();
	}
}

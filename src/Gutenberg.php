<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Hook\Action;
use Yard\Hook\Filter;

#[Plugin('yard-gutenberg/yard-gutenberg.php')]
class Gutenberg
{
	/**
	 * @return array<mixed>
	 */
	#[Filter('yard::gutenberg/allowed-blocks')]
	public function registerYardGutenbergBlocks(): array
	{
		return config_array('gutenberg.allowedBlocks');
	}

	/**
	 * @param array<int, string> $initialAllowedBlocks
	 *
	 * @return array<int, mixed>
	 */
	#[Filter('yard::gutenberg/allowed-core-blocks')]
	public function registerCoreBlocks(array $initialAllowedBlocks): array
	{
		$additionalBlocks = collect(config_array('gutenberg.allowedCoreBlocks'));

		$excludeBlocks = collect(config_array('gutenberg.excludedCoreBlocks'));

		return collect($initialAllowedBlocks)
			->merge($additionalBlocks)
			->reject(fn ($block) => $excludeBlocks->contains($block))
			->values()
			->all();
	}

	/**
	 * @param array<int, string> $initialWhitelistedPrefixes
	 *
	 * @return array<mixed>
	 */
	#[Filter('yard::gutenberg/allowed-blocks-whitelisted-prefixes')]
	public function registerBlocksWhitelistedPrefixes(array $initialWhitelistedPrefixes): array
	{
		$allowedBlocksWhitelistedPrefixes = config_array('gutenberg.allowedBlocksWhitelistedPrefixes');

		return array_merge($initialWhitelistedPrefixes, $allowedBlocksWhitelistedPrefixes);
	}

	/**
	 * Restrict blocks for post types through the gutenberg.php config file.
	 *
	 * @param bool|array<int, string> $allowedBlockTypes
	 *
	 * @return bool|array<int, string>
	 */
	#[Filter('allowed_block_types_all')]
	public function restrictBlocksForPostTypes(bool|array $allowedBlockTypes, \WP_Block_Editor_Context $editorContext): bool|array
	{
		$postType = $editorContext->post?->post_type;

		if (! $postType) {
			return $allowedBlockTypes;
		}

		$restriction = config("gutenberg.postTypeBlockRestrictions.{$postType}", []);

		if (! is_array($restriction) || [] === $restriction) {
			return $allowedBlockTypes;
		}

		$blockSet = isset($restriction['blockSet']) ? trim((string) $restriction['blockSet']) : null;

		if (! is_string($blockSet) || '' === $blockSet) {
			return $allowedBlockTypes;
		}

		$baseBlocks = config("gutenberg.blockSets.{$blockSet}", []);

		if (! is_array($baseBlocks)) {
			return $allowedBlockTypes;
		}

		$add = isset($restriction['add']) && is_array($restriction['add']) ? $restriction['add'] : [];
		$remove = isset($restriction['remove']) && is_array($restriction['remove']) ? $restriction['remove'] : [];

		$finalAllowedBlocks = array_values(array_unique(
			array_diff([...$baseBlocks, ...$add], $remove)
		));

		if ([] === $finalAllowedBlocks) {
			return $allowedBlockTypes;
		}

		// If previous filters have already restricted blocks via an array, intersect with our allowed set
		// so we don't re-allow blocks they intentionally disallowed.
		if (is_array($allowedBlockTypes)) {
			$intersected = array_values(array_intersect($allowedBlockTypes, $finalAllowedBlocks));

			return [] !== $intersected ? $intersected : $allowedBlockTypes;
		}

		return $allowedBlockTypes;
	}

	/**
	 * Adds wp-block-group-column-count-<columnCount> class to wp-block-group grid for more styling options.
	 *
	 * @param array<string, mixed> $block
	 */
	#[Filter('render_block_core/group')]
	public function addGroupColumnCountClass(string $blockContent, array $block): string
	{
		$columnCount = $block['attrs']['layout']['columnCount'] ?? null;
		$columnCount = filter_var($columnCount, FILTER_VALIDATE_INT);

		if (false === $columnCount || 1 > $columnCount) {
			return $blockContent;
		}

		$className = sprintf('wp-block-group-column-count-%d', $columnCount);

		if (str_contains($blockContent, $className)) {
			return $blockContent;
		}

		$processor = new \WP_HTML_Tag_Processor($blockContent);

		if (! $processor->next_tag(['class_name' => 'wp-block-group'])) {
			return $blockContent;
		}

		$processor->add_class($className);

		return $processor->get_updated_html() ?: $blockContent;
	}

	/**
	 * Adds a descriptive title to embed iframes for accessibility - "YouTube video: ..."
	 * Embeds that render no iframe (Twitter, Instagram, ...) are skipped.
	 *
	 * @param array<string, mixed> $block
	 */
	#[Filter('render_block_core/embed')]
	public function addEmbedIframeTitle(string $blockContent, array $block): string
	{
		$providerSlug = $block['attrs']['providerNameSlug'] ?? '';

		if (! is_string($providerSlug) || '' === $providerSlug) {
			return $blockContent;
		}

		$label = $this->embedProviderLabel($providerSlug);

		$type = $block['attrs']['type'] ?? '';
		if (is_string($type) && in_array($type, ['video', 'audio'], true)) {
			$label = sprintf('%s %s', $label, $type);
		}

		$processor = new \WP_HTML_Tag_Processor($blockContent);

		$updated = false;
		while ($processor->next_tag(['tag_name' => 'iframe'])) {
			$existingTitle = $processor->get_attribute('title');
			$existingTitle = is_string($existingTitle) ? trim($existingTitle) : '';

			// Skip if label is already applied
			if ('' !== $existingTitle && str_starts_with($existingTitle, $label)) {
				continue;
			}

			$title = '' !== $existingTitle
				? sprintf('%s: %s', $label, $existingTitle)
				: $label;

			$processor->set_attribute('title', $title);
			$updated = true;
		}

		if (! $updated) {
			return $blockContent;
		}

		return $processor->get_updated_html() ?: $blockContent;
	}

	private function embedProviderLabel(string $slug): string
	{
		$names = [
			'youtube' => 'YouTube',
			'vimeo' => 'Vimeo',
			'dailymotion' => 'Dailymotion',
			'ted' => 'TED',
			'videopress' => 'VideoPress',
			'wordpress-tv' => 'WordPress.tv',
			'soundcloud' => 'SoundCloud',
			'spotify' => 'Spotify',
			'flickr' => 'Flickr',
			'animoto' => 'Animoto',
			'kickstarter' => 'Kickstarter',
		];

		return $names[$slug] ?? ucwords(str_replace('-', ' ', $slug));
	}

	/**
	 * WordPress 7.0 enables content-only locking for patterns by default.
	 *
	 * We want this behavior, but it currently also locks creation patterns for non-page post types.
	 * Until core supports enabling/disabling this per pattern, we disable it globally.
	 *
	 * https://make.wordpress.org/core/2026/03/15/pattern-editing-in-wordpress-7-0/
	 *
	 * @param array<string, mixed> $settings
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('block_editor_settings_all')]
	public function disableContentOnlyForUnsyncedPatterns(array $settings): array
	{
		$settings['disableContentOnlyForUnsyncedPatterns'] = true;

		return $settings;
	}

	/**
	 * Disable the inline PDF preview on core/file blocks by default.
	 *
	 * @param array<string, mixed> $metadata
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('block_type_metadata')]
	public function disableFilePreviewByDefault(array $metadata): array
	{
		if ('core/file' === ($metadata['name'] ?? null) && isset($metadata['attributes']['displayPreview'])) {
			$metadata['attributes']['displayPreview']['default'] = false;
		}

		return $metadata;
	}

	/**
	 * Filter theme.json to remove the "textIndent" and "textShadow" (WP 7.2) controls
	 */
	#[Filter('wp_theme_json_data_theme')]
	public function disableTypographyControls(\WP_Theme_JSON_Data $themeJson): \WP_Theme_JSON_Data
	{
		return $themeJson->update_with([
			'version' => 3,
			'settings' => [
				'typography' => [
					'textIndent' => false,
					'textShadow' => false,
				],
			],
		]);
	}

	/**
	 * Remove fitText block supports from all blocks (core/heading and core/paragraph in WP 7.1)
	 *
	 * @param array<string, mixed> $metadata
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('block_type_metadata')]
	public function disableFitText(array $metadata): array
	{
		// Plugin blocks can declare typography support as a bool (WooCommerce's category-title: `"typography": true`)
		if (is_array($metadata['supports']['typography'] ?? null)) {
			unset($metadata['supports']['typography']['fitText']);
		}

		return $metadata;
	}

	/**
	 * Hides the block bindings "Attributen" panel in the editor.
	 *
	 * Also disables pattern overrides and editor-side resolving of bindings, which we don't use.
	 *
	 * @param array<string, mixed> $settings
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('block_editor_settings_all')]
	public function disableBlockBindingsPanel(array $settings): array
	{
		$settings['__experimentalBlockBindingsSupportedAttributes'] = [];

		return $settings;
	}

	/**
	 * Remove the "Set as homepage" and "Set as posts page" actions from the page actions menu (WP 7.2).
	 */
	#[Action('wp_entity_actions_api_init')]
	public function removeFrontPageActions(): void
	{
		wp_unregister_entity_actions('postType', 'page', ['set-as-homepage', 'set-as-posts-page']);
	}

	/**
	 * A11y: remove empty headings since they pollute the document and fail WCAG 1.3.1.
	 */
	#[Filter('render_block_core/heading')]
	public function removeEmptyHeadings(string $blockContent): string
	{
		$text = html_entity_decode(wp_strip_all_tags($blockContent), ENT_QUOTES, 'UTF-8');

		if ('' === trim($text, " \t\n\r\0\x0B\u{00A0}")) {
			return '';
		}

		return $blockContent;
	}
}

<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Rudr_Simple_Multisite_Crosspost;
use Yard\Hook\Action;

#[Plugin('rudr-simple-multisite-crosspost/rudr-simple-multisite-crosspost.php')]
class SimpleMultisiteCrosspost
{
	#[Action('acf/save_post', 40)]
	public function crosspostEventInstances(int|string $postId): void
	{
		if (! is_numeric($postId) || get_post_type((int) $postId) !== 'yard-event-schedule') {
			return;
		}

		$postId = (int) $postId;

		if (! is_multisite() || ! class_exists(Rudr_Simple_Multisite_Crosspost::class)) {
			return;
		}

		$crossposted = get_post_meta($postId, Rudr_Simple_Multisite_Crosspost::META_KEY . 'data', true);
		$blogIds = is_array($crossposted)
			? array_values(array_diff(array_keys($crossposted), [get_current_blog_id()]))
			: [];

		if ([] === $blogIds) {
			return;
		}

		$children = get_children([
			'post_parent' => $postId,
			'post_type' => 'yard-event',
			'post_status' => 'any',
		]);

		$crosspost = $this->crosspostPlugin();

		foreach ($children as $child) {
			$crosspost->crosspost($child, $blogIds);
			foreach ($blogIds as $blogId) {
				Rudr_Simple_Multisite_Crosspost::connect($child->ID, $blogId);
			}
		}
	}

	/**
	 * The crosspost plugin's delete_post() unhooks itself from the current action
	 * (to avoid recursing when it deletes the copies on other sites) and never
	 * re-hooks. So when EventInstanceService deletes or trashes several event
	 * instances in one request, only the first one is synced.
	 *
	 * Call delete_post() ourselves for every event instance instead. It runs
	 * inside the same action, so it still knows whether to trash or delete
	 * permanently. For the first instance in a request the plugin's own
	 * priority 99 handler runs as well and finds the copies already gone,
	 * which WordPress ignores.
	 */
	#[Action('before_delete_post', 98)]
	#[Action('wp_trash_post', 98)]
	public function syncEventInstanceDeletion(int $postId): void
	{
		// Skip the nested deletes the plugin itself does on the other sites;
		// those must not trigger it again.
		if (! is_multisite() || ms_is_switched() || ! class_exists(Rudr_Simple_Multisite_Crosspost::class)) {
			return;
		}

		if (get_post_type($postId) !== 'yard-event') {
			return;
		}

		$this->crosspostPlugin()->delete_post($postId);
	}

	/**
	 * The plugin instantiates itself without keeping a reference, and its
	 * constructor registers all of its hooks, so `new` would add a second set.
	 * Create an instance without running the constructor and fill the only
	 * state init() would set. get_blogs() excludes the current site, so build
	 * it per call: the current site can change between calls.
	 */
	private function crosspostPlugin(): Rudr_Simple_Multisite_Crosspost
	{
		$plugin = (new \ReflectionClass(Rudr_Simple_Multisite_Crosspost::class))->newInstanceWithoutConstructor();
		$plugin->blogs = Rudr_Simple_Multisite_Crosspost::get_blogs();

		return $plugin;
	}
}

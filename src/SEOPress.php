<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Brave\Hooks\Traits\ParentPage;
use Yard\Hook\Action;
use Yard\Hook\Filter;

#[Plugin('wp-seopress-pro/seopress-pro.php')]
class SEOPress
{
	use ParentPage;

	public const BROKEN_LINKS_HOOK = 'brave_seopress_broken_links_batch';
	public const BROKEN_LINKS_GROUP = 'seopress-broken-links';

	/**
	 * @param array<int, array<int, mixed>> $breadcrumbs
	 *
	 * @return array<int, array<int, mixed>>
	 */
	#[Filter('seopress_pro_breadcrumbs_crumbs')]
	public function addBreadcrumb(array $breadcrumbs): array
	{
		$postId = get_the_ID();

		if (false === $postId || is_search()) {
			return $breadcrumbs;
		}

		$parentIds = $this->getParentPagesIds($postId);
		if (empty($parentIds)) {
			return $breadcrumbs;
		}

		$parentBreadcrumbs = array_map(
			fn (int $id): array => [get_the_title($id), get_the_permalink($id)],
			array_reverse($parentIds)
		);
		array_splice(
			$breadcrumbs,
			1,
			0,
			$parentBreadcrumbs
		);

		return $breadcrumbs;
	}

	#[Filter('seopress_capability', 10000)]
	public function dashboardOptions(string $cap, ?string $context = null): string
	{
		if ('menu' === $context || 'bot' === $context) {
			$cap = 'edit_posts';
		}

		return $cap;
	}

	/**
	 * Default meta templates when no template is set in SEOPress.
	 * Archives and taxonomies are always noindex and nofollow and taxonomies hide the SEO metabox, overriding SEOPress settings.
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('option_seopress_titles_option_name')]
	public function defaultMetaTemplates(mixed $options): array
	{
		$options = is_array($options) ? $options : [];
		$postTypes = get_post_types(['public' => true, '_builtin' => false]);
		$taxonomies = get_taxonomies(['public' => true]);

		$options = $this->applyTemplates(
			$options,
			'seopress_titles_single_titles',
			$postTypes,
			[
				'title' => '%%post_title%% %%sep%% %%sitetitle%%',
				'description' => '%%post_excerpt%%',
			]
		);

		$options = $this->applyTemplates(
			$options,
			'seopress_titles_archive_titles',
			$postTypes,
			['title' => '%%cpt_plural%% %%sep%% %%sitetitle%%'],
			['noindex' => '1', 'nofollow' => '1']
		);

		$options = $this->applyTemplates(
			$options,
			'seopress_titles_tax_titles',
			$taxonomies,
			[
				'title' => '%%term_title%% %%sep%% %%sitetitle%%',
				'description' => '%%term_description%%',
			],
			['noindex' => '1', 'nofollow' => '1', 'enable' => '1']
		);

		return $options;
	}

	/**
	 * @param array<string, mixed> $options
	 * @param array<string> $objects
	 * @param array<string, string> $defaults
	 * @param array<string, string> $forced
	 *
	 * @return array<string, mixed>
	 */
	private function applyTemplates(array $options, string $group, array $objects, array $defaults, array $forced = []): array
	{
		foreach ($objects as $object) {
			$settings = $options[$group][$object] ?? [];
			$settings = $this->fillDefaults($settings, $defaults);
			$options[$group][$object] = $this->forceValues($settings, $forced);
		}

		return $options;
	}

	/**
	 * @param array<string, mixed> $settings
	 * @param array<string, string> $defaults
	 *
	 * @return array<string, mixed>
	 */
	private function fillDefaults(array $settings, array $defaults): array
	{
		foreach ($defaults as $key => $value) {
			if ('' === ($settings[$key] ?? '')) {
				$settings[$key] = $value;
			}
		}

		return $settings;
	}

	/**
	 * @param array<string, mixed> $settings
	 * @param array<string, string> $forced
	 *
	 * @return array<string, mixed>
	 */
	private function forceValues(array $settings, array $forced): array
	{
		foreach ($forced as $key => $value) {
			$settings[$key] = $value;
		}

		return $settings;
	}

	/**
	 * The batch is enqueued as due now rather than at SEOPress' `time() + 5`: a future action is not due
	 * when the runner looks for more work, so each batch would wait for the next cron pass.
	 */
	#[Filter('pre_schedule_event')]
	public function queueBrokenLinksBatch(mixed $pre, object $event): mixed
	{
		if (! is_null($pre) || 'seopress_broken_links_run_task_cron' !== ($event->hook ?? null) || ! function_exists('as_enqueue_async_action')) {
			return $pre;
		}

		$args = [(int) ($event->args[0] ?? 0)];

		if (as_has_scheduled_action(self::BROKEN_LINKS_HOOK, $args, self::BROKEN_LINKS_GROUP)) {
			return true;
		}

		if (0 === as_enqueue_async_action(self::BROKEN_LINKS_HOOK, $args, self::BROKEN_LINKS_GROUP)) {
			return $pre;
		}

		return true;
	}

	/**
	 * SEOPress' cancel only removes WP-Cron events and its batch function does not check whether the scan still runs.
	 * The offset check skips batches the watchdog or a restarted scan already moved past.
	 * One runner works through several actions in a single request, so its options cache can predate a cancel.
	 */
	#[Action(self::BROKEN_LINKS_HOOK)]
	public function runBrokenLinksBatch(int $offset = 0): void
	{
		if (! function_exists('seopress_broken_links_run_task_fn')) {
			return;
		}

		wp_cache_delete('seopress_pro_broken_links_running', 'options');
		wp_cache_delete('seopress_pro_broken_links_offset', 'options');

		if (1 !== (int) get_option('seopress_pro_broken_links_running', 0) || (int) get_option('seopress_pro_broken_links_offset', 0) !== $offset) {
			return;
		}

		seopress_broken_links_run_task_fn($offset);
	}

	/**
	 * Between system cron passes the heartbeat is always stale, and the watchdog would start a batch next to the Action Scheduler chain.
	 */
	#[Filter('seopress_broken_links_watchdog_stale_seconds')]
	public function brokenLinksWatchdogStaleSeconds(int $seconds): int
	{
		if (! function_exists('as_has_scheduled_action') || ! as_has_scheduled_action(self::BROKEN_LINKS_HOOK, null, self::BROKEN_LINKS_GROUP)) {
			return $seconds;
		}

		return max($seconds, 15 * MINUTE_IN_SECONDS);
	}

	/**
	 * Lets one cron or CLI runner pass work through several batches while a scan runs, instead of stopping after 30 seconds.
	 * Async runners run inside admin requests, where a longer limit could hit proxy timeouts.
	 */
	#[Filter('action_scheduler_queue_runner_time_limit')]
	public function actionSchedulerTimeLimit(int $seconds): int
	{
		if (wp_doing_ajax() || 1 !== (int) get_option('seopress_pro_broken_links_running', 0)) {
			return $seconds;
		}

		return max($seconds, 120);
	}
}

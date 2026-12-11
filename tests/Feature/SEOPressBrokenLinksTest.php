<?php

declare(strict_types=1);

use Yard\Brave\Hooks\SEOPress;

beforeEach(function () {
	WP_Mock::setUp();

	if (! defined('MINUTE_IN_SECONDS')) {
		define('MINUTE_IN_SECONDS', 60);
	}
});

afterEach(function () {
	WP_Mock::tearDown();
});

function batchEvent(string $hook = 'seopress_broken_links_run_task_cron'): object
{
	return (object) ['hook' => $hook, 'timestamp' => time() + 5, 'schedule' => false, 'args' => [5]];
}

it('leaves other cron events to WP-Cron', function () {
	WP_Mock::userFunction('as_enqueue_async_action', ['times' => 0]);

	expect((new SEOPress())->queueBrokenLinksBatch(null, batchEvent('some_other_hook')))->toBeNull();
});

it('respects a filter that already short-circuited scheduling', function () {
	WP_Mock::userFunction('as_enqueue_async_action', ['times' => 0]);

	expect((new SEOPress())->queueBrokenLinksBatch(false, batchEvent()))->toBeFalse();
});

it('queues the next broken-links batch in Action Scheduler', function () {
	WP_Mock::userFunction('as_get_scheduled_actions', ['return' => []]);
	WP_Mock::userFunction('as_enqueue_async_action', [
		'times' => 1,
		'args' => [SEOPress::BROKEN_LINKS_HOOK, [], SEOPress::BROKEN_LINKS_GROUP],
	]);

	expect((new SEOPress())->queueBrokenLinksBatch(null, batchEvent()))->toBeTrue();
});

it('does not queue a second batch while one is pending', function () {
	WP_Mock::userFunction('as_get_scheduled_actions', ['return' => [123]]);
	WP_Mock::userFunction('as_enqueue_async_action', ['times' => 0]);

	expect((new SEOPress())->queueBrokenLinksBatch(null, batchEvent()))->toBeTrue();
});

it('runs the next batch from the saved offset while the scan runs', function () {
	WP_Mock::userFunction('get_option', [
		'return' => fn (string $option) => match ($option) {
			'seopress_pro_broken_links_running' => '1',
			'seopress_pro_broken_links_offset' => '25',
		},
	]);
	WP_Mock::userFunction('seopress_broken_links_run_task_fn', ['times' => 1, 'args' => [25]]);

	(new SEOPress())->runBrokenLinksBatch();
});

it('does not run a batch after the scan was cancelled', function () {
	WP_Mock::userFunction('get_option', ['return' => '0']);
	WP_Mock::userFunction('seopress_broken_links_run_task_fn', ['times' => 0]);

	(new SEOPress())->runBrokenLinksBatch();
});

it('keeps the watchdog from interfering between system cron passes', function () {
	WP_Mock::userFunction('as_enqueue_async_action', ['times' => 0]);

	expect((new SEOPress())->brokenLinksWatchdogStaleSeconds(180))->toBe(900)
		->and((new SEOPress())->brokenLinksWatchdogStaleSeconds(1800))->toBe(1800);
});

it('raises the Action Scheduler time limit without lowering a higher one', function () {
	expect((new SEOPress())->actionSchedulerTimeLimit(30))->toBe(120)
		->and((new SEOPress())->actionSchedulerTimeLimit(300))->toBe(300);
});

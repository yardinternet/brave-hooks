# Brave Hooks

[![Code Style](https://github.com/yardinternet/brave-hooks/actions/workflows/format-php.yml/badge.svg?no-cache)](https://github.com/yardinternet/brave-hooks/actions/workflows/format-php.yml)
![Packagist Dependency Version](https://img.shields.io/packagist/dependency-v/yard/brave-hooks/php)
![Packagist Dependency Version](https://img.shields.io/packagist/dependency-v/yard/brave-hooks/roots%2Facorn)

## Features

- [x] Register Hooks using php attributes
- [x] Configure Hook registration using a config file
- [x] Load plugin-specific hooks only when the plugin is active

## Installation
   
1. Install this package with Composer:

    ```sh
    composer require yard/brave-hooks
    ```

2. Run the Acorn WP-CLI command to discover this package:

    ```shell
    wp acorn package:discover
    ```

3. Publish the config file with:

   ```shell
   wp acorn vendor:publish --provider="Yard\Brave\Hooks\HookServiceProvider"
   ```

5. Register all your project hooks in the published configuration file `config/hooks.php`.

## Usage

Add your custom hook classes to the [hooks configuration file](./config/hooks.php). Any hooks defined within these
classes will be automatically registered with WordPress.

This plugin leverages [wp-hook-registrar](https://github.com/yardinternet/wp-hook-registrar) for hook registration. For
detailed information about the hook registration process, please refer to that package's documentation.

### Plugin-specific Hooks

Some classes contain hooks that should only be active when a specific WordPress plugin is active.
To achieve this, add the `#[Plugin]` attribute to the class containing hooks and provide the plugin's file path:

The plugin path should match the format required by the WordPress function [is_plugin_active()](https://developer.wordpress.org/reference/functions/is_plugin_active/)

```php
#[Plugin('advanced-custom-fields-pro/acf.php')]
class ACF
{
    ...
}
```

The attribute is repeatable: with several `#[Plugin]` attributes the hooks are registered when any of the plugins is active.

### External scripts

`ExternalScripts` prints analytics scripts in `wp_footer` from the theme config `config/external-scripts.php`. A script prints when `enabled` is truthy and `id` is a non-empty string or number, on every environment, or only on the `environments` it lists (matched against `wp_get_environment_type()`). We recommend `'environments' => ['production']` for analytics, so test visits on staging do not end up in the client's statistics.

```php
<?php

return [
    'siteimprove' => ['enabled' => true, 'id' => '1234567', 'environments' => ['production']],
    'clarity'     => ['enabled' => false, 'id' => ''],
    'silktide'    => ['enabled' => false, 'id' => ''],
    'monsido'     => ['enabled' => false, 'id' => ''],
    // gtag.js, a G- measurement id
    'gtm'         => ['enabled' => true, 'id' => 'G-XXXXXXXXXX', 'environments' => ['production']],
    // Google Tag Manager container
    'tagmanager'  => ['enabled' => false, 'id' => 'GTM-XXXXXXX'],
    // id is the site id, url the Matomo base URL (https only)
    'matomo'      => ['enabled' => false, 'id' => '1', 'url' => 'https://example.matomo.cloud/'],
    'hotjar'      => ['enabled' => false, 'id' => '1234567'],
    'meta-pixel'  => ['enabled' => false, 'id' => '123456789012345'],
    // LinkedIn Insight Tag, a partner id
    'linkedin'    => ['enabled' => false, 'id' => '1234567'],
];
```

Every script loads only after CookieYes consent, Monsido too although it is cookieless. Each script is created by a small inline loader with `data-cookieyes="cookieyes-<category>"`, so the browser cannot fetch it before CookieYes runs, and it loads on every page view once consent is given. Inline config stubs that make no request print without consent. Matomo is skipped when `url` is missing or not an https URL.

An entry may set `category` to load behind another CookieYes category, by its slug (`analytics`, `advertisement`, `functional`, `performance` or one added in CookieYes). Meta Pixel and LinkedIn default to `advertisement`, the rest to `analytics`. A category the site's CookieYes does not have (or CookieYes is not active) loads nothing; the page prints a `console.warn` naming the script and the category instead.

A site with a Content Security Policy has to allow the script hosts in its `config/csp.php`, otherwise the browser blocks them after consent.

## About us

[![banner](https://raw.githubusercontent.com/yardinternet/.github/refs/heads/main/profile/assets/small-banner-github.svg)](https://www.yard.nl/werken-bij/)

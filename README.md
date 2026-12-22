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

Analytics and other third-party scripts, configured in the project's own `config/external-scripts.php` and printed in `wp_footer`.

```php
return [
    'gtm'        => ['enabled' => 'production' === wp_get_environment_type(), 'id' => 'G-XXXXXXXXXX'],
    'matomo'     => ['enabled' => true, 'id' => '1', 'url' => 'https://example.matomo.cloud'],
    'meta-pixel' => ['enabled' => true, 'id' => '123456789012345'],
];
```

- Keys: `siteimprove`, `clarity`, `silktide`, `monsido`, `gtm` (gtag), `tagmanager`, `matomo` (also needs an `https` `url`), `hotjar`, `meta-pixel`, `linkedin`.
- A script is printed only when `enabled` is `true` and an `id` is set.
- The CookieYes category is fixed per script: `advertisement` for Meta Pixel and LinkedIn, `analytics` for the rest.

#### With CookieYes

- The external script tags get `type="text/plain"`, with their `src` moved to `data-src`, so the browser does not run them.
- On every page, and again when consent changes (`cookieyes_consent_update`), a footer script reads the `cookieyes-consent` cookie and swaps each blocked script for a runnable copy once its category has consent.
- The small inline setup snippets (`dataLayer`, `_paq`, `fbq` queue, …) always run; they only queue calls and set no cookies until the external script loads.
- A category CookieYes does not know is not loaded and logs a `console.warn`.

#### Without CookieYes

- The scripts are normal `<script>` tags that load straight away. Test that the site's own cookie banner blocks them.

#### Safety region widget

The alert widget of a safety region (veiligheidsregio), such as Brabant Alert, Zeeland Veilig, Fryslân Veilig or Hollands Midden Veilig. It is enqueued on `wp_enqueue_scripts`, not printed in `wp_footer`, and is not blocked by CookieYes.

```php
return [
    'safety-region' => [
        'enabled' => true,
        'id'      => 'widget-id',
        'url'     => 'https://meldingen.brabantalert.nl',
        'style'   => true,
    ],
];
```

- Loaded only when `enabled` is `true` and both an `id` and an `https` `url` are set.
- Loads `{url}/public/widget/{id}.js`. Outside production the `id` is replaced by `test`.
- With `style` set to `true` it also loads `{url}/theme/widget.css`. Leave it out for regions without a stylesheet, such as Fryslân Veilig.

Do not forget to add the script hosts to the site's CSP (`config/csp.php`).

## About us

[![banner](https://raw.githubusercontent.com/yardinternet/.github/refs/heads/main/profile/assets/small-banner-github.svg)](https://www.yard.nl/werken-bij/)

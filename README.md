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

Analytics and other third-party scripts from `config/external-scripts.php`, loaded only after consent when CookieYes is active.

```php
return [
    'gtm'        => ['enabled' => 'production' === wp_get_environment_type(), 'id' => 'G-XXXXXXXXXX'],
    'meta-pixel' => ['enabled' => true, 'id' => '123456789012345', 'category' => 'advertisement'],
];
```

- Keys: `siteimprove`, `clarity`, `silktide`, `monsido`, `gtm` (gtag), `tagmanager`, `matomo` (plus `url`), `hotjar`, `meta-pixel`, `linkedin`.
- Without CookieYes the scripts are normal `<script>` tags. Test that the site's own cookie banner blocks them.
- `category` is a CookieYes slug, default `analytics` (`advertisement` for Meta Pixel and LinkedIn). An unknown category loads nothing and logs a `console.warn`.
- Do not forget to add the script hosts to the site's CSP (`config/csp.php`).

## About us

[![banner](https://raw.githubusercontent.com/yardinternet/.github/refs/heads/main/profile/assets/small-banner-github.svg)](https://www.yard.nl/werken-bij/)

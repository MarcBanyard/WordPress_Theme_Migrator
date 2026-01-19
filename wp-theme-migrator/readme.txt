=== WP Theme Migrator ===
Contributors: Marc Banyard
Tags: theme, customizer, migration, export, import, backup
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.0
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Preserve theme customizations when moving WordPress sites between servers or domains. Works with any WordPress theme that uses the Customizer.

== Description ==

WP Theme Migrator helps you preserve your theme customizations when moving WordPress sites between servers, domains, or environments (staging to production, etc.).

**Key Features:**

* **Universal Compatibility** - Works with ANY WordPress theme that uses the Customizer
* **Export Theme Customizations** - Save your theme settings to a JSON file
* **Import Theme Customizations** - Restore theme settings from a JSON file
* **Automatic URL Replacement** - Automatically updates URLs when importing from different domains
* **Manual Migration** - Migrate customizations between themes on the same site
* **Status Checker** - Check what theme customizations exist in your database

**Perfect for:**

* Moving sites from staging to production
* Changing domains or URLs
* Migrating between servers
* Backing up theme customizations
* Transferring settings between sites

**How It Works:**

WordPress stores theme customizations in the database under `theme_mods_{theme-name}`. This plugin allows you to export these settings, move them to a new site, and import them with automatic URL updates.

== Installation ==

1. Upload the `wp-theme-migrator` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Tools > Theme Migrator to use the plugin

== Frequently Asked Questions ==

= Does this work with all themes? =

Yes! This plugin works with any WordPress theme that uses the standard WordPress Customizer. It uses the universal `theme_mods_{theme-name}` storage system.

= Will this work when moving from staging to production? =

Yes! The plugin automatically detects and replaces URLs when importing, so your staging URLs will be updated to production URLs automatically.

= Does this backup my entire site? =

No, this only backs up theme customizations (colors, fonts, layouts, etc.). You'll still need to backup your database and files separately.

= Is it safe to use? =

Yes, but always backup your database before using this tool. The plugin modifies your theme customizations directly in the database.

== Screenshots ==

1. Main interface showing current theme information
2. Export/Import functionality
3. Status checker showing what customizations exist
4. Automatic URL replacement during import

== Changelog ==

= 1.0.0 =
* Initial release
* Export theme customizations to JSON
* Import theme customizations from JSON
* Automatic URL detection and replacement
* Manual migration between themes
* Status checker for existing customizations

== Upgrade Notice ==

= 1.0.0 =
Initial release of WP Theme Migrator.

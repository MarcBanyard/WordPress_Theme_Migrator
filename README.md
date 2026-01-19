# WP Theme Migrator

A WordPress plugin to preserve theme customizations when moving WordPress sites between servers or domains.

## Features

- **Universal Compatibility** - Works with ANY WordPress theme that uses the Customizer
- **Export Theme Customizations** - Save your theme settings to a JSON file
- **Import Theme Customizations** - Restore theme settings from a JSON file
- **Automatic URL Replacement** - Automatically updates URLs when importing from different domains
- **Manual Migration** - Migrate customizations between themes on the same site
- **Status Checker** - Check what theme customizations exist in your database

## Installation

1. Upload the `wp-theme-migrator` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to **Tools > Theme Migrator** to use the plugin

## Usage

### Exporting Theme Customizations

1. Go to **Tools > Theme Migrator**
2. Click **Export Customizations**
3. A JSON file will be downloaded containing all your theme customizations

### Importing Theme Customizations

1. Go to **Tools > Theme Migrator**
2. Click **Choose File** and select your exported JSON file
3. Click **Import Customizations**
4. The plugin will automatically detect and replace URLs if importing from a different domain

### Checking Status

1. Go to **Tools > Theme Migrator**
2. Click **Check Current Status**
3. View what theme customizations exist in your database

## How It Works

WordPress stores theme customizations in the database under `theme_mods_{theme-name}`. This plugin allows you to:

- Export these settings to a JSON file
- Import them on a new site
- Automatically update URLs when moving between domains
- Migrate settings between themes

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher

## License

GPL v2 or later

## Support

For issues, questions, or contributions, please visit the plugin repository.

<?php
/**
 * Plugin Name: WP Theme Migrator
 * Plugin URI: https://github.com/MarcBanyard/WordPress_Theme_Migrator
 * Description: Preserve theme customizations when moving WordPress sites between servers or domains. Works with any WordPress theme that uses the Customizer.
 * Version: 1.0.0
 * Author: Marc Banyard
 * Author URI: https://banyard.me.uk
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: wp-theme-migrator
 * Requires at least: 5.0
 * Requires PHP: 7.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'WPTM_VERSION', '1.0.0' );
define( 'WPTM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPTM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class
 */
class WP_Theme_Migrator {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Get instance of this class
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        // Add admin menu
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        
        // Handle AJAX requests if needed
        add_action( 'admin_init', array( $this, 'handle_export_request' ) );
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            __( 'Theme Migrator', 'wp-theme-migrator' ),
            __( 'Theme Migrator', 'wp-theme-migrator' ),
            'manage_options',
            'wp-theme-migrator',
            array( $this, 'render_admin_page' )
        );
    }
    
    /**
     * Handle export request before any output
     */
    public function handle_export_request() {
        // Only process on our admin page
        if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'wp-theme-migrator' ) {
            return;
        }
        
        // Handle export action BEFORE any HTML output
        if ( isset( $_POST['action'] ) && $_POST['action'] === 'export' ) {
            $this->process_export();
        }
    }
    
    /**
     * Process export
     */
    private function process_export() {
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have permission to access this page.', 'wp-theme-migrator' ) );
        }
        
        // If this is a POST request with action=export, ignore GET preview parameter
        // Only treat as preview if explicitly set in POST or if it's a GET request only
        $is_preview = false;
        if ( isset( $_POST['action'] ) && $_POST['action'] === 'export' ) {
            // POST request - only check POST preview, ignore GET
            $is_preview = ( isset( $_POST['preview'] ) && $_POST['preview'] === '1' );
        } else {
            // GET request - check GET preview
            $is_preview = ( isset( $_GET['preview'] ) && $_GET['preview'] === '1' );
        }
        
        // Preview mode will be handled in the page render
        if ( $is_preview ) {
            return;
        }
        
        $current_theme = wp_get_theme();
        $stylesheet = get_option( 'stylesheet' );
        $theme_mods_key = 'theme_mods_' . $stylesheet;
        $theme_mods = get_option( $theme_mods_key, false );
        $evl_options = get_option( 'evl_options', false );
        
        // Convert false to empty array for proper JSON encoding
        if ( $theme_mods === false || ! is_array( $theme_mods ) ) {
            $theme_mods = array();
        }
        
        if ( $evl_options === false || ! is_array( $evl_options ) ) {
            $evl_options = array();
        }
        
        $export_data = array(
            'version' => '1.0',
            'stylesheet' => $stylesheet,
            'theme_name' => $current_theme->get( 'Name' ),
            'export_date' => current_time( 'mysql' ),
            'theme_mods' => $theme_mods,
        );
        
        // Only include evl_options if it has data
        if ( ! empty( $evl_options ) ) {
            $export_data['evl_options'] = $evl_options;
        }
        
        // Clean the data - remove any non-serializable objects
        $export_data = $this->clean_export_data( $export_data );
        
        // Encode with proper flags to handle all data types
        $json_output = json_encode( $export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        
        // Check for JSON encoding errors
        if ( $json_output === false ) {
            // If encoding fails, we'll show error in HTML
            return;
        }
        
        // Clear any output buffers to ensure clean JSON
        while ( ob_get_level() ) {
            ob_end_clean();
        }
        
        // Send clean JSON output with no HTML
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="theme-customizations-' . date( 'Y-m-d' ) . '.json"' );
        header( 'Content-Length: ' . strlen( $json_output ) );
        echo $json_output;
        exit;
    }
    
    /**
     * Render admin page
     */
    public function render_admin_page() {
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have permission to access this page.', 'wp-theme-migrator' ) );
        }
        
        // Get current theme info
        $current_theme = wp_get_theme();
        $stylesheet = get_option( 'stylesheet' );
        $template = get_option( 'template' );
        
        // Handle form submissions
        $this->handle_form_submissions();
        
        // Include the admin page template
        include WPTM_PLUGIN_DIR . 'includes/admin-page.php';
    }
    
    /**
     * Handle form submissions
     */
    private function handle_form_submissions() {
        if ( ! isset( $_POST['action'] ) || $_POST['action'] === 'export' ) {
            return; // Export is handled separately
        }
        
        // Verify nonce
        if ( ! isset( $_POST['wp_theme_migrator_nonce'] ) || ! wp_verify_nonce( $_POST['wp_theme_migrator_nonce'], 'wp_theme_migrator_action' ) ) {
            add_settings_error(
                'wp_theme_migrator',
                'nonce_failed',
                __( 'Security check failed. Please try again.', 'wp-theme-migrator' ),
                'error'
            );
            return;
        }
        
        $action = sanitize_text_field( $_POST['action'] );
        
        if ( $action === 'check' ) {
            // Status check is handled in the template
            return;
        } elseif ( $action === 'migrate' && isset( $_POST['source_theme'] ) ) {
            $this->handle_migration();
        } elseif ( $action === 'import' && isset( $_FILES['import_file'] ) ) {
            $this->handle_import();
        }
    }
    
    /**
     * Handle migration
     */
    private function handle_migration() {
        $stylesheet = get_option( 'stylesheet' );
        $source_theme = sanitize_text_field( $_POST['source_theme'] );
        $source_mods_key = 'theme_mods_' . $source_theme;
        $source_mods = get_option( $source_mods_key, false );
        
        if ( $source_mods === false ) {
            add_settings_error(
                'wp_theme_migrator',
                'migration_failed',
                sprintf( __( 'No customizations found for source theme: %s', 'wp-theme-migrator' ), '<code>' . esc_html( $source_theme ) . '</code>' ),
                'error'
            );
        } else {
            $target_mods_key = 'theme_mods_' . $stylesheet;
            $result = update_option( $target_mods_key, $source_mods );
            
            if ( $result ) {
                add_settings_error(
                    'wp_theme_migrator',
                    'migration_success',
                    sprintf( __( 'Success! Customizations migrated from %s to %s', 'wp-theme-migrator' ), '<code>' . esc_html( $source_mods_key ) . '</code>', '<code>' . esc_html( $target_mods_key ) . '</code>' ),
                    'success'
                );
            } else {
                add_settings_error(
                    'wp_theme_migrator',
                    'migration_failed',
                    __( 'Failed to migrate customizations.', 'wp-theme-migrator' ),
                    'error'
                );
            }
        }
    }
    
    /**
     * Handle import
     */
    private function handle_import() {
        $file = $_FILES['import_file'];
        $stylesheet = get_option( 'stylesheet' );
        $theme_mods_key = 'theme_mods_' . $stylesheet;
        
        if ( $file['error'] !== UPLOAD_ERR_OK ) {
            add_settings_error(
                'wp_theme_migrator',
                'import_failed',
                __( 'File upload failed.', 'wp-theme-migrator' ) . ' Error code: ' . $file['error'],
                'error'
            );
            return;
        }
        
        $content = file_get_contents( $file['tmp_name'] );
        
        if ( $content === false || empty( $content ) ) {
            add_settings_error(
                'wp_theme_migrator',
                'import_failed',
                __( 'Could not read file contents.', 'wp-theme-migrator' ),
                'error'
            );
            return;
        }
        
        $import_data = json_decode( $content, true );
        $json_error = json_last_error();
        
        if ( $json_error !== JSON_ERROR_NONE ) {
            add_settings_error(
                'wp_theme_migrator',
                'import_failed',
                __( 'Invalid JSON format:', 'wp-theme-migrator' ) . ' ' . json_last_error_msg(),
                'error'
            );
            return;
        }
        
        if ( ! is_array( $import_data ) || ! isset( $import_data['theme_mods'] ) ) {
            // Try alternative format
            if ( isset( $import_data[0] ) || ( is_array( $import_data ) && ! empty( $import_data ) && ! isset( $import_data['stylesheet'] ) && ! isset( $import_data['theme_name'] ) ) ) {
                $import_data = array( 'theme_mods' => $import_data );
            } else {
                add_settings_error(
                    'wp_theme_migrator',
                    'import_failed',
                    __( 'Import file is missing required "theme_mods" field.', 'wp-theme-migrator' ),
                    'error'
                );
                return;
            }
        }
        
        $theme_mods_to_import = $import_data['theme_mods'];
        if ( $theme_mods_to_import === false || $theme_mods_to_import === null ) {
            $theme_mods_to_import = array();
        }
        
        // Get current site URL for auto-replacement
        $current_site_url = home_url();
        $current_site_url_parsed = parse_url( $current_site_url );
        $current_base_url = $current_site_url_parsed['scheme'] . '://' . $current_site_url_parsed['host'];
        
        // Extract URLs from imported data
        $imported_urls = array();
        $this->extract_urls_from_data( $import_data, $imported_urls );
        
        // Find the most common URL (likely the source site URL)
        $url_counts = array();
        foreach ( $imported_urls as $url ) {
            if ( ! isset( $url_counts[ $url ] ) ) {
                $url_counts[ $url ] = 0;
            }
            $url_counts[ $url ]++;
        }
        
        // Sort by count and get the most common URL
        arsort( $url_counts );
        $source_url = ! empty( $url_counts ) ? key( $url_counts ) : null;
        
        // Auto-replace URLs if source URL is different from current site
        $urls_replaced = false;
        $replacement_count = 0;
        if ( $source_url && $source_url !== $current_base_url ) {
            // Replace URLs in theme_mods
            $serialized_before = serialize( $theme_mods_to_import );
            $theme_mods_to_import = $this->replace_urls_in_data( $theme_mods_to_import, $source_url, $current_base_url );
            $serialized_after = serialize( $theme_mods_to_import );
            $replacement_count = substr_count( $serialized_before, $source_url ) - substr_count( $serialized_after, $source_url );
            
            // Also replace in evl_options if present
            if ( isset( $import_data['evl_options'] ) && $import_data['evl_options'] !== false ) {
                $evl_options_to_import = $import_data['evl_options'];
                $evl_serialized_before = serialize( $evl_options_to_import );
                $evl_options_to_import = $this->replace_urls_in_data( $evl_options_to_import, $source_url, $current_base_url );
                $evl_serialized_after = serialize( $evl_options_to_import );
                $evl_replacement_count = substr_count( $evl_serialized_before, $source_url ) - substr_count( $evl_serialized_after, $source_url );
                $replacement_count += $evl_replacement_count;
                $import_data['evl_options'] = $evl_options_to_import;
            }
            
            if ( $replacement_count > 0 ) {
                $urls_replaced = true;
            }
        }
        
        $result = update_option( $theme_mods_key, $theme_mods_to_import );
        
        if ( isset( $import_data['evl_options'] ) && $import_data['evl_options'] !== false ) {
            update_option( 'evl_options', $import_data['evl_options'] );
        }
        
        if ( $result !== false ) {
            $message = __( 'Success! Customizations imported successfully.', 'wp-theme-migrator' );
            if ( is_array( $theme_mods_to_import ) ) {
                $message .= ' ' . sprintf( __( 'Imported %d theme modification(s).', 'wp-theme-migrator' ), count( $theme_mods_to_import ) );
            }
            if ( isset( $import_data['evl_options'] ) && $import_data['evl_options'] !== false ) {
                $message .= ' ' . __( 'Also imported evl_options (theme-specific legacy storage).', 'wp-theme-migrator' );
            }
            if ( $urls_replaced ) {
                $message .= ' ' . sprintf( __( 'Automatically replaced %d occurrence(s) of %s with %s.', 'wp-theme-migrator' ), $replacement_count, '<code>' . esc_html( $source_url ) . '</code>', '<code>' . esc_html( $current_base_url ) . '</code>' );
            }
            
            add_settings_error(
                'wp_theme_migrator',
                'import_success',
                $message,
                'success'
            );
        } else {
            add_settings_error(
                'wp_theme_migrator',
                'import_failed',
                __( 'Failed to import customizations. The data may be identical to existing data.', 'wp-theme-migrator' ),
                'error'
            );
        }
    }
    
    /**
     * Clean export data to ensure it's JSON-serializable
     */
    private function clean_export_data( $data ) {
        if ( is_array( $data ) ) {
            $cleaned = array();
            foreach ( $data as $key => $value ) {
                $cleaned[ $key ] = $this->clean_export_data( $value );
            }
            return $cleaned;
        } elseif ( is_object( $data ) ) {
            return $this->clean_export_data( (array) $data );
        } elseif ( is_resource( $data ) ) {
            return null;
        } else {
            return $data;
        }
    }
    
    /**
     * Recursively replace URLs in data structure
     */
    private function replace_urls_in_data( $data, $old_url, $new_url ) {
        if ( is_string( $data ) ) {
            $old_url_http = str_replace( 'https://', 'http://', $old_url );
            $old_url_https = str_replace( 'http://', 'https://', $old_url );
            $new_url_http = str_replace( 'https://', 'http://', $new_url );
            $new_url_https = str_replace( 'http://', 'https://', $new_url );
            
            $data = str_replace( $old_url, $new_url, $data );
            $data = str_replace( $old_url_http, $new_url_http, $data );
            $data = str_replace( $old_url_https, $new_url_https, $data );
            
            $old_url_no_slash = rtrim( $old_url, '/' );
            $new_url_no_slash = rtrim( $new_url, '/' );
            if ( $old_url_no_slash !== $old_url ) {
                $data = str_replace( $old_url_no_slash, $new_url_no_slash, $data );
            }
            
            return $data;
        } elseif ( is_array( $data ) ) {
            $replaced = array();
            foreach ( $data as $key => $value ) {
                $replaced[ $key ] = $this->replace_urls_in_data( $value, $old_url, $new_url );
            }
            return $replaced;
        } elseif ( is_object( $data ) ) {
            $array_data = (array) $data;
            $replaced = $this->replace_urls_in_data( $array_data, $old_url, $new_url );
            if ( $data instanceof stdClass ) {
                return (object) $replaced;
            }
            return $replaced;
        } else {
            return $data;
        }
    }
    
    /**
     * Extract URLs from data structure
     */
    private function extract_urls_from_data( $data, &$urls = array() ) {
        if ( is_string( $data ) ) {
            preg_match_all( '#https?://[^\s"\'<>]+#i', $data, $matches );
            if ( ! empty( $matches[0] ) ) {
                foreach ( $matches[0] as $url ) {
                    $url = rtrim( $url, '.,;:!?)' );
                    $parsed = parse_url( $url );
                    if ( $parsed && isset( $parsed['scheme'] ) && isset( $parsed['host'] ) ) {
                        $base_url = $parsed['scheme'] . '://' . $parsed['host'];
                        if ( ! in_array( $base_url, $urls ) ) {
                            $urls[] = $base_url;
                        }
                    }
                }
            }
        } elseif ( is_array( $data ) ) {
            foreach ( $data as $value ) {
                $this->extract_urls_from_data( $value, $urls );
            }
        } elseif ( is_object( $data ) ) {
            foreach ( (array) $data as $value ) {
                $this->extract_urls_from_data( $value, $urls );
            }
        }
        return $urls;
    }
}

// Initialize the plugin
function wp_theme_migrator_init() {
    return WP_Theme_Migrator::get_instance();
}
add_action( 'plugins_loaded', 'wp_theme_migrator_init' );

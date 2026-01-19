<?php
/**
 * Admin page template for WP Theme Migrator
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get current theme info
$current_theme = wp_get_theme();
$stylesheet = get_option( 'stylesheet' );
$template = get_option( 'template' );

// Handle preview mode
$is_preview = ( isset( $_GET['preview'] ) && $_GET['preview'] === '1' );
$theme_mods_key = 'theme_mods_' . $stylesheet;
$theme_mods = get_option( $theme_mods_key, false );
$evl_options = get_option( 'evl_options', false );

// Handle direct migration link
if ( isset( $_GET['migrate_from'] ) ) {
    $source_mods_key = sanitize_text_field( $_GET['migrate_from'] );
    $source_mods = get_option( $source_mods_key, false );
    
    if ( $source_mods !== false ) {
        $target_mods_key = 'theme_mods_' . $stylesheet;
        $result = update_option( $target_mods_key, $source_mods );
        
        if ( $result ) {
            add_settings_error(
                'wp_theme_migrator',
                'migration_success',
                sprintf( __( 'Success! Customizations migrated from %s to %s', 'wp-theme-migrator' ), '<code>' . esc_html( $source_mods_key ) . '</code>', '<code>' . esc_html( $target_mods_key ) . '</code>' ),
                'success'
            );
        }
    }
}

// Display settings errors
settings_errors( 'wp_theme_migrator' );
?>

<div class="wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
    
    <div class="wp-theme-migrator-info-box" style="background: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px; margin: 20px 0;">
        <strong><?php _e( 'Current Theme Information:', 'wp-theme-migrator' ); ?></strong><br>
        <?php _e( 'Theme Name:', 'wp-theme-migrator' ); ?> <strong><?php echo esc_html( $current_theme->get( 'Name' ) ); ?></strong><br>
        <?php _e( 'Theme Directory (Stylesheet):', 'wp-theme-migrator' ); ?> <strong><?php echo esc_html( $stylesheet ); ?></strong><br>
        <?php _e( 'Template Directory:', 'wp-theme-migrator' ); ?> <strong><?php echo esc_html( $template ); ?></strong>
    </div>

    <?php
    // Handle check action
    if ( isset( $_POST['action'] ) && $_POST['action'] === 'check' ) {
        echo '<div class="wp-theme-migrator-info-box" style="background: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px; margin: 20px 0;">';
        echo '<h2>' . __( 'Current Status', 'wp-theme-migrator' ) . '</h2>';
        echo '<table class="widefat">';
        echo '<thead><tr><th>' . __( 'Option Name', 'wp-theme-migrator' ) . '</th><th>' . __( 'Exists', 'wp-theme-migrator' ) . '</th><th>' . __( 'Data Size', 'wp-theme-migrator' ) . '</th></tr></thead>';
        echo '<tbody>';
        
        // Check theme_mods
        if ( $theme_mods !== false ) {
            $size = strlen( serialize( $theme_mods ) );
            echo '<tr><td><code>' . esc_html( $theme_mods_key ) . '</code></td><td>✅ ' . __( 'Yes', 'wp-theme-migrator' ) . '</td><td>' . size_format( $size ) . '</td></tr>';
        } else {
            echo '<tr><td><code>' . esc_html( $theme_mods_key ) . '</code></td><td>❌ ' . __( 'No', 'wp-theme-migrator' ) . '</td><td>-</td></tr>';
        }
        
        // Check evl_options
        if ( $evl_options !== false ) {
            $size = strlen( serialize( $evl_options ) );
            echo '<tr><td><code>evl_options</code> <small>(' . __( 'optional, theme-specific', 'wp-theme-migrator' ) . ')</small></td><td>✅ ' . __( 'Yes', 'wp-theme-migrator' ) . '</td><td>' . size_format( $size ) . '</td></tr>';
        } else {
            echo '<tr><td><code>evl_options</code> <small>(' . __( 'optional, theme-specific', 'wp-theme-migrator' ) . ')</small></td><td>❌ ' . __( 'No', 'wp-theme-migrator' ) . '</td><td>-</td></tr>';
        }
        
        echo '</tbody></table>';
        echo '</div>';
        
        // Check for other theme_mods entries
        global $wpdb;
        $all_theme_mods = $wpdb->get_results( 
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'theme_mods_%'",
            ARRAY_A
        );
        
        if ( count( $all_theme_mods ) > 1 || ( count( $all_theme_mods ) === 1 && $theme_mods === false ) ) {
            echo '<div class="wp-theme-migrator-warning-box" style="background: #fff3e0; border-left: 4px solid #FF9800; padding: 15px; margin: 20px 0;">';
            echo '<h3>' . __( 'Other Theme Mods Found:', 'wp-theme-migrator' ) . '</h3>';
            echo '<ul>';
            foreach ( $all_theme_mods as $mod ) {
                $mod_name = $mod['option_name'];
                echo '<li><code>' . esc_html( $mod_name ) . '</code>';
                if ( $mod_name === $theme_mods_key ) {
                    echo ' (' . __( 'Current', 'wp-theme-migrator' ) . ')';
                } else {
                    $migrate_url = add_query_arg( array(
                        'page' => 'wp-theme-migrator',
                        'migrate_from' => urlencode( $mod_name )
                    ), admin_url( 'tools.php' ) );
                    echo ' - <a href="' . esc_url( $migrate_url ) . '">' . __( 'Migrate from this', 'wp-theme-migrator' ) . '</a>';
                }
                echo '</li>';
            }
            echo '</ul>';
            echo '</div>';
        }
    }
    
    // Handle export preview
    if ( $is_preview ) {
        echo '<div class="wp-theme-migrator-info-box" style="background: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px; margin: 20px 0;">';
        echo '<h2>' . __( 'Export Preview', 'wp-theme-migrator' ) . '</h2>';
        echo '<p><strong>' . __( 'Theme Mods Key:', 'wp-theme-migrator' ) . '</strong> <code>' . esc_html( $theme_mods_key ) . '</code></p>';
        echo '<p><strong>' . __( 'Theme Mods Exists:', 'wp-theme-migrator' ) . '</strong> ' . ( $theme_mods !== false ? '✅ ' . __( 'Yes', 'wp-theme-migrator' ) : '❌ ' . __( 'No', 'wp-theme-migrator' ) ) . '</p>';
        if ( $theme_mods !== false ) {
            echo '<p><strong>' . __( 'Theme Mods Count:', 'wp-theme-migrator' ) . '</strong> ' . ( is_array( $theme_mods ) ? count( $theme_mods ) : __( 'Not an array', 'wp-theme-migrator' ) ) . '</p>';
            echo '<p><strong>' . __( 'Theme Mods Size:', 'wp-theme-migrator' ) . '</strong> ' . size_format( strlen( serialize( $theme_mods ) ) ) . '</p>';
        }
        echo '<p><strong>evl_options ' . __( 'Exists:', 'wp-theme-migrator' ) . '</strong> ' . ( $evl_options !== false ? '✅ ' . __( 'Yes', 'wp-theme-migrator' ) : '❌ ' . __( 'No', 'wp-theme-migrator' ) ) . ' <small>(' . __( 'optional, theme-specific', 'wp-theme-migrator' ) . ')</small></p>';
        if ( $evl_options !== false && is_array( $evl_options ) ) {
            echo '<p><strong>evl_options ' . __( 'Count:', 'wp-theme-migrator' ) . '</strong> ' . count( $evl_options ) . '</p>';
        }
        echo '</div>';
    }
    ?>

    <h2><?php _e( 'Actions', 'wp-theme-migrator' ); ?></h2>
    
    <form method="post" style="margin: 20px 0;">
        <?php wp_nonce_field( 'wp_theme_migrator_action', 'wp_theme_migrator_nonce' ); ?>
        <input type="hidden" name="action" value="check">
        <?php submit_button( __( 'Check Current Status', 'wp-theme-migrator' ), 'primary', 'submit', false ); ?>
    </form>
    
    <form method="post" action="<?php echo esc_url( remove_query_arg( 'preview' ) ); ?>" style="margin: 20px 0;">
        <?php wp_nonce_field( 'wp_theme_migrator_action', 'wp_theme_migrator_nonce' ); ?>
        <input type="hidden" name="action" value="export">
        <?php submit_button( __( 'Export Customizations', 'wp-theme-migrator' ), 'primary', 'submit', false ); ?>
        <?php
        $preview_url = add_query_arg( array(
            'page' => 'wp-theme-migrator',
            'preview' => '1'
        ), admin_url( 'tools.php' ) );
        ?>
        <a href="<?php echo esc_url( $preview_url ); ?>" class="button" style="margin-left: 10px;"><?php _e( 'Preview Export Data', 'wp-theme-migrator' ); ?></a>
    </form>
    
    <form method="post" enctype="multipart/form-data" style="margin: 20px 0;">
        <?php wp_nonce_field( 'wp_theme_migrator_action', 'wp_theme_migrator_nonce' ); ?>
        <input type="hidden" name="action" value="import">
        <label><?php _e( 'Import Customizations (JSON file):', 'wp-theme-migrator' ); ?></label><br>
        <input type="file" name="import_file" accept=".json" required style="margin: 10px 0; padding: 5px;">
        <br>
        <?php submit_button( __( 'Import Customizations', 'wp-theme-migrator' ), 'primary', 'submit', false ); ?>
    </form>
    
    <h2><?php _e( 'Manual Migration', 'wp-theme-migrator' ); ?></h2>
    <p><?php _e( 'If you know the source theme directory name, you can migrate directly:', 'wp-theme-migrator' ); ?></p>
    <form method="post" style="margin: 20px 0;">
        <?php wp_nonce_field( 'wp_theme_migrator_action', 'wp_theme_migrator_nonce' ); ?>
        <input type="hidden" name="action" value="migrate">
        <label><?php _e( 'Source Theme Directory Name:', 'wp-theme-migrator' ); ?></label><br>
        <input type="text" name="source_theme" placeholder="evolve" required style="padding: 8px; width: 200px; margin: 10px 0;">
        <br>
        <?php submit_button( __( 'Migrate from Source Theme', 'wp-theme-migrator' ), 'primary', 'submit', false ); ?>
    </form>
    
    <div class="wp-theme-migrator-warning-box" style="background: #fff3e0; border-left: 4px solid #FF9800; padding: 15px; margin: 20px 0;">
        <strong>⚠️ <?php _e( 'Important:', 'wp-theme-migrator' ); ?></strong><br>
        <?php _e( 'Always backup your database before using this tool. This plugin modifies your theme customizations directly in the database.', 'wp-theme-migrator' ); ?>
    </div>
    
    <h2><?php _e( 'SQL Queries for Manual Database Check', 'wp-theme-migrator' ); ?></h2>
    <p><?php _e( 'You can also run these SQL queries directly in phpMyAdmin or your database tool:', 'wp-theme-migrator' ); ?></p>
    <pre style="background: #f5f5f5; padding: 15px; overflow-x: auto;">
-- <?php _e( 'Check current theme settings', 'wp-theme-migrator' ); ?>
SELECT option_name, option_value 
FROM <?php echo $GLOBALS['wpdb']->options; ?> 
WHERE option_name IN ('stylesheet', 'template', 'current_theme');

-- <?php _e( 'Check all theme_mods entries', 'wp-theme-migrator' ); ?>
SELECT option_name, LENGTH(option_value) as size_bytes
FROM <?php echo $GLOBALS['wpdb']->options; ?> 
WHERE option_name LIKE 'theme_mods_%';

-- <?php _e( 'Check evl_options', 'wp-theme-migrator' ); ?>
SELECT option_name, LENGTH(option_value) as size_bytes
FROM <?php echo $GLOBALS['wpdb']->options; ?> 
WHERE option_name = 'evl_options';

-- <?php _e( 'If you need to copy theme_mods from one theme to another:', 'wp-theme-migrator' ); ?>
-- <?php _e( '(Replace old-theme-name and new-theme-name with actual values)', 'wp-theme-migrator' ); ?>
-- INSERT INTO <?php echo $GLOBALS['wpdb']->options; ?> (option_name, option_value, autoload)
-- SELECT 'theme_mods_new-theme-name', option_value, autoload
-- FROM <?php echo $GLOBALS['wpdb']->options; ?>
-- WHERE option_name = 'theme_mods_old-theme-name';
    </pre>
    
</div>

<style>
.wp-theme-migrator-info-box,
.wp-theme-migrator-success-box,
.wp-theme-migrator-warning-box,
.wp-theme-migrator-error-box {
    padding: 15px;
    margin: 20px 0;
}
.wp-theme-migrator-info-box {
    background: #e7f3ff;
    border-left: 4px solid #2196F3;
}
.wp-theme-migrator-success-box {
    background: #e8f5e9;
    border-left: 4px solid #4CAF50;
}
.wp-theme-migrator-warning-box {
    background: #fff3e0;
    border-left: 4px solid #FF9800;
}
.wp-theme-migrator-error-box {
    background: #ffebee;
    border-left: 4px solid #f44336;
}
</style>

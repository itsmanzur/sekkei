<?php
/**
 * Gutenberg (Block Editor) integration.
 *
 * @package Sekkei
 */

if ( ! defined( 'ABSPATH' ) ) {
    die();
}

/**
 * Class ITSPC_Gutenberg
 *
 * Registers a PluginSidebar in the block editor that loads the Sekkei tool iframe.
 */
class ITSPC_Gutenberg {

    /**
     * Cached settings array.
     *
     * @var array|null
     */
    private $settings = null;

    /**
     * Constructor - register block editor asset hooks.
     */
    public function __construct() {
        add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Get plugin settings (cached).
     *
     * @return array
     */
    private function get_settings() {
        if ( null === $this->settings ) {
            $this->settings = get_option( 'itspc_settings', array() );
        }
        return $this->settings;
    }

    /**
     * Get asset version string - filemtime in debug mode, plugin version in production.
     *
     * @param string $relative_path Relative path from plugin dir.
     * @return string|int
     */
    private function get_asset_version( $relative_path ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            return filemtime( ITSPC_PLUGIN_DIR . $relative_path );
        }
        return ITSPC_VERSION;
    }

    /**
     * Enqueue Gutenberg sidebar script and styles.
     */
    public function enqueue_assets() {
        // Post/page block editor only; skip the widgets and site editors.
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'post' !== $screen->base ) {
            return;
        }

        $settings = $this->get_settings();

        $show = isset( $settings['show_in_editor'] ) ? $settings['show_in_editor'] : true;
        if ( ! $show ) {
            return;
        }

        $debug  = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;
        $suffix = $debug ? '' : '.min';

        wp_enqueue_script(
            'itspc-gutenberg',
            ITSPC_PLUGIN_URI . '/assets/js/itspc-gutenberg' . $suffix . '.js',
            array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-i18n' ),
            $this->get_asset_version( 'assets/js/itspc-gutenberg' . $suffix . '.js' ),
            true
        );

        $display_settings = array(
            'plannerShowHealth' => isset( $settings['planner_show_health'] ) ? (bool) $settings['planner_show_health'] : true,
            'plannerShowNotes'  => isset( $settings['planner_show_notes'] ) ? (bool) $settings['planner_show_notes'] : true,
            'plannerShowCss'    => isset( $settings['planner_show_css'] ) ? (bool) $settings['planner_show_css'] : true,
            'plannerShowBadges' => isset( $settings['planner_show_badges'] ) ? (bool) $settings['planner_show_badges'] : true,
        );

        $tool_args = array(
            'v'       => ITSPC_VERSION,
            'display' => rawurlencode( wp_json_encode( $display_settings ) ),
        );

        if ( $debug ) {
            $tool_args['debug'] = '1';
        }

        wp_localize_script( 'itspc-gutenberg', 'itspcGutenberg', array(
            'toolUrl'   => add_query_arg(
                $tool_args,
                ITSPC_PLUGIN_URI . '/assets/tool/index.html'
            ),
            'pluginUrl' => ITSPC_PLUGIN_URI,
            'version'   => ITSPC_VERSION,
            'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'itspc-ajax-nonce' ),
        ) );

        wp_enqueue_style(
            'itspc-gutenberg',
            ITSPC_PLUGIN_URI . '/assets/css/itspc-gutenberg' . $suffix . '.css',
            array(),
            $this->get_asset_version( 'assets/css/itspc-gutenberg' . $suffix . '.css' )
        );
    }
}

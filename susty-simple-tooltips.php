<?php
/**
 * Plugin Name: Simple Tooltips
 * Plugin URI:  https://github.com/the-sustainabledev/simple-tooltips
 * Description: Simple, lightweight text-only tooltips via shortcode. Uses CSS Anchor Positioning with graceful fallback.
 * Version:     1.0.2
 * Author:      Nick Lewis
 * Author URI:  https://nicklewis.dev
 * License:     GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: susty-simple-tooltips
 *
 * @package SustySimpleTooltips
 */

if (! defined('ABSPATH')) {
    exit; // Prevent direct file access.
}

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------

define('SUSTY_ST_VERSION', '1.0.2');
define('SUSTY_ST_DIR', plugin_dir_path(__FILE__));
define('SUSTY_ST_URL', plugin_dir_url(__FILE__));

// ---------------------------------------------------------------------------
// Shortcode registration
// ---------------------------------------------------------------------------

/**
 * Registers the [simple_tooltip] shortcode on init.
 */
function susty_simple_tooltips_register_shortcode() : void
{
    add_shortcode('simple_tooltip', 'susty_simple_tooltips_render');
}
add_action('init', 'susty_simple_tooltips_register_shortcode');

// ---------------------------------------------------------------------------
// Shortcode renderer
// ---------------------------------------------------------------------------

/**
 * Instance counter — gives every tooltip on a page a unique anchor name.
 *
 * @var int
 */
$susty_simple_tooltips_instance = 0;

/**
 * Renders the [simple_tooltip] shortcode.
 *
 * Usage: [simple_tooltip content="Tooltip text"]Trigger text[/simple_tooltip]
 *
 * @param array<string,string>|string $atts    Shortcode attributes.
 * @param string|null                 $content The inner content (trigger text).
 * @return string Sanitised HTML output.
 */
function susty_simple_tooltips_render($atts, ?string $content = null) : string
{
    global $susty_simple_tooltips_instance;

    // Sanitise & validate attributes.
    $atts = shortcode_atts(
        array('content' => ''),
        $atts,
        'simple_tooltip'
    );

    $tooltip_text = sanitize_text_field($atts['content']);
    $trigger_text = wp_kses_post($content ?? '');

    // Both parts are required — bail gracefully if either is missing.
    if ('' === $tooltip_text || '' === $trigger_text) {
        return '';
    }

    ++$susty_simple_tooltips_instance;
    $uid         = absint($susty_simple_tooltips_instance);
    $anchor_name = 'sst-anchor-' . $uid;   // CSS anchor-name value (no leading --)
    $tooltip_id  = 'sst-tooltip-' . $uid;  // aria-describedby target

    /*
     * Inline style sets the unique anchor-name per trigger.
     * The double-dash prefix required by CSS is added here in PHP so that
     * the value never touches user input.
     */
    $inline_anchor = 'anchor-name:--' . esc_attr($anchor_name) . ';';

    $html  = '<span class="sst-trigger"';
    $html .= ' style="' . $inline_anchor . '"';
    $html .= ' tabindex="0"';
    $html .= ' role="button"';
    $html .= ' aria-describedby="' . esc_attr($tooltip_id) . '"';
    $html .= '>';
    $html .= $trigger_text;
    $html .= '<span class="sst-tooltip"';
    $html .= ' id="' . esc_attr($tooltip_id) . '"';
    $html .= ' role="tooltip"';
    $html .= ' style="position-anchor:--' . esc_attr($anchor_name) . ';"';
    $html .= ' aria-hidden="true"';
    $html .= '>';
    $html .= esc_html($tooltip_text);
    $html .= '</span>';
    $html .= '</span>';

    return $html;
}

// ---------------------------------------------------------------------------
// Conditional asset enqueue — only when the shortcode appears in content
// ---------------------------------------------------------------------------

/**
 * Enqueues the plugin's CSS and JS only on singular posts/pages that contain
 * the [simple_tooltip] shortcode, keeping all other pages completely untouched.
 */
function susty_simple_tooltips_enqueue_assets() : void
{
    if (! is_singular()) {
        return;
    }

    $post = get_post();

    if (! $post instanceof WP_Post) {
        return;
    }

    if (! has_shortcode($post->post_content, 'simple_tooltip')) {
        return;
    }

    wp_enqueue_style(
        'susty-simple-tooltips',
        SUSTY_ST_URL . 'assets/tooltip.min.css',
        array(),
        SUSTY_ST_VERSION
    );

    wp_enqueue_script(
        'susty-simple-tooltips',
        SUSTY_ST_URL . 'assets/tooltip.min.js',
        array(),       // No dependencies.
        SUSTY_ST_VERSION,
        array(
            'strategy'  => 'defer',  // Non-blocking; safe because DOMContentLoaded is used inside.
            'in_footer' => true,
        )
    );
}
add_action('wp_enqueue_scripts', 'susty_simple_tooltips_enqueue_assets');

// ---------------------------------------------------------------------------
// TinyMCE editor integration — Classic Editor / WYSIWYG toolbar button
// ---------------------------------------------------------------------------

/**
 * Gates all TinyMCE customisations behind a capability and context check.
 * Hooks are only registered when we are in the admin and the current user
 * can edit posts.
 */
function susty_simple_tooltips_admin_init() : void
{
    if (! is_admin()) {
        return;
    }

    if (! current_user_can('edit_posts') && ! current_user_can('edit_pages')) {
        return;
    }

    // TinyMCE only loads its plugin JS when the visual tab is active.
    if ('true' !== get_user_option('rich_editing')) {
        return;
    }

    add_filter('mce_external_plugins', 'susty_simple_tooltips_mce_plugin');
    add_filter('mce_buttons', 'susty_simple_tooltips_mce_button');
}
add_action('admin_init', 'susty_simple_tooltips_admin_init');

/**
 * Registers the TinyMCE plugin JS file.
 *
 * @param array<string,string> $plugins Existing TinyMCE external plugins.
 * @return array<string,string>
 */
function susty_simple_tooltips_mce_plugin(array $plugins) : array
{
    $plugins['susty_simple_tooltips'] = SUSTY_ST_URL . 'assets/editor-plugin.js';
    return $plugins;
}

/**
 * Appends the Tooltip button to the first TinyMCE toolbar row.
 *
 * @param array<int,string> $buttons Existing toolbar buttons.
 * @return array<int,string>
 */
function susty_simple_tooltips_mce_button(array $buttons) : array
{
    $buttons[] = 'susty_simple_tooltips';
    return $buttons;
}

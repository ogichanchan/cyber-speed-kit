<?php
/**
 * Plugin Name: Cyber Speed Kit
 * Plugin URI: https://github.com/ogichanchan/cyber-speed-kit
 * Description: A unique PHP-only WordPress utility. A cyber style speed plugin acting as a kit. Focused on simplicity and efficiency.
 * Version: 1.0.0
 * Author: ogichanchan
 * Author URI: https://github.com/ogichanchan
 * License: GPLv2 or later
 * Text Domain: cyber-speed-kit
 */

// Prevent direct access to the file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cyber_Speed_Kit_Plugin class.
 *
 * Manages all plugin functionality, including settings and optimizations.
 * All CSS and JavaScript are inline, adhering to the "PHP ONLY" rule.
 */
class Cyber_Speed_Kit_Plugin {

	/**
	 * Plugin options.
	 *
	 * @var array
	 */
	private $options;

	/**
	 * Constructor.
	 * Initializes the plugin by setting up hooks and loading options.
	 */
	public function __construct() {
		// Load plugin options.
		$this->options = get_option( 'cyber_speed_kit_options', array() );

		// Admin menu and settings.
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_head', array( $this, 'admin_inline_styles' ) ); // For admin page specific styling.

		// Apply optimizations based on settings immediately.
		$this->apply_optimizations();
	}

	/**
	 * Retrieve a specific option value.
	 *
	 * @param string $key The option key.
	 * @param mixed  $default Optional. The default value if the key does not exist.
	 * @return bool The option value cast to boolean or default.
	 */
	private function get_option( $key, $default = false ) {
		return isset( $this->options[ $key ] ) ? (bool) $this->options[ $key ] : (bool) $default;
	}

	/**
	 * Add plugin page to the WordPress admin menu under 'Settings'.
	 */
	public function add_admin_menu() {
		add_options_page(
			esc_html__( 'Cyber Speed Kit Settings', 'cyber-speed-kit' ), // Page title.
			esc_html__( 'Cyber Speed Kit', 'cyber-speed-kit' ),         // Menu title.
			'manage_options',                                           // Capability required to access.
			'cyber-speed-kit',                                          // Menu slug.
			array( $this, 'settings_page_html' )                        // Callback function to render the page.
		);
	}

	/**
	 * Register plugin settings fields and sections.
	 */
	public function register_settings() {
		register_setting(
			'cyber_speed_kit_settings_group', // Option group name.
			'cyber_speed_kit_options',        // Option name (stored in wp_options table).
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'cyber_speed_kit_optimization_section',                     // ID.
			esc_html__( 'Performance Optimizations', 'cyber-speed-kit' ), // Title.
			array( $this, 'optimization_section_callback' ),         // Callback to render section intro.
			'cyber-speed-kit'                                         // Page slug.
		);

		// Define optimization settings fields.
		$optimization_fields = array(
			'disable_emojis'      => esc_html__( 'Disable Emojis', 'cyber-speed-kit' ) . ': ' . esc_html__( 'Removes WordPress emoji scripts and styles.', 'cyber-speed-kit' ),
			'disable_embeds'      => esc_html__( 'Disable Embeds', 'cyber-speed-kit' ) . ': ' . esc_html__( 'Removes WordPress embed scripts and styles.', 'cyber-speed-kit' ),
			'remove_rsd_link'     => esc_html__( 'Remove RSD Link', 'cyber-speed-kit' ) . ': ' . esc_html__( 'Removes the Really Simple Discovery (RSD) link from the header.', 'cyber-speed-kit' ),
			'remove_wp_generator' => esc_html__( 'Remove WP Generator', 'cyber-speed-kit' ) . ': ' . esc_html__( 'Removes the WordPress version meta tag.', 'cyber-speed-kit' ),
			'remove_shortlink'    => esc_html__( 'Remove Shortlink', 'cyber-speed-kit' ) . ': ' . esc_html__( 'Removes the shortlink meta tag from the header.', 'cyber-speed-kit' ),
			'remove_wp_api_link'  => esc_html__( 'Remove WP API Link', 'cyber-speed-kit' ) . ': ' . esc_html__( 'Removes the WP REST API link from the header.', 'cyber-speed-kit' ),
			'disable_xml_rpc'     => esc_html__( 'Disable XML-RPC', 'cyber-speed-kit' ) . ': ' . esc_html__( 'Disables XML-RPC functionality. Improves security.', 'cyber-speed-kit' ),
		);

		foreach ( $optimization_fields as $field_id => $field_description ) {
			add_settings_field(
				$field_id,                                              // ID.
				explode( ':', $field_description )[0],                  // Title (before the colon).
				array( $this, 'checkbox_callback' ),                    // Callback to render the checkbox.
				'cyber-speed-kit',                                      // Page slug.
				'cyber_speed_kit_optimization_section',                 // Section ID.
				array(
					'label_for' => $field_id,
					'name'      => $field_id,
					'description' => explode( ':', $field_description, 2 )[1], // Description (after the colon).
				)
			);
		}
	}

	/**
	 * Sanitize plugin options.
	 *
	 * @param array $input The input options from the settings page.
	 * @return array Sanitized options.
	 */
	public function sanitize_options( $input ) {
		$sanitized_input = array();
		$allowed_options = array(
			'disable_emojis',
			'disable_embeds',
			'remove_rsd_link',
			'remove_wp_generator',
			'remove_shortlink',
			'remove_wp_api_link',
			'disable_xml_rpc',
		);

		foreach ( $allowed_options as $option_key ) {
			$sanitized_input[ $option_key ] = isset( $input[ $option_key ] ) ? (bool) $input[ $option_key ] : false;
		}

		return $sanitized_input;
	}

	/**
	 * Callback for the optimization settings section.
	 * Outputs introductory text for the section.
	 */
	public function optimization_section_callback() {
		echo '<p>' . esc_html__( 'Select the optimizations you want to apply:', 'cyber-speed-kit' ) . '</p>';
	}

	/**
	 * Callback for rendering a checkbox setting field.
	 *
	 * @param array $args Array of arguments for the field, including 'name' and 'description'.
	 */
	public function checkbox_callback( $args ) {
		$option_name = $args['name'];
		$description = isset( $args['description'] ) ? $args['description'] : '';
		?>
		<label for="<?php echo esc_attr( $option_name ); ?>">
			<input type="checkbox"
				id="<?php echo esc_attr( $option_name ); ?>"
				name="cyber_speed_kit_options[<?php echo esc_attr( $option_name ); ?>]"
				value="1"
				<?php checked( $this->get_option( $option_name ), true ); ?>
			/>
			<?php echo esc_html( $description ); ?>
		</label>
		<?php
	}

	/**
	 * Displays the plugin settings page HTML.
	 */
	public function settings_page_html() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap cyber-speed-kit-admin">
			<h1><?php esc_html_e( 'Cyber Speed Kit Settings', 'cyber-speed-kit' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				// Output security fields and settings sections.
				settings_fields( 'cyber_speed_kit_settings_group' );
				do_settings_sections( 'cyber-speed-kit' );
				submit_button( esc_html__( 'Save Changes', 'cyber-speed-kit' ) );
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Apply selected optimizations by adding/removing WordPress hooks.
	 * This method is called in the constructor to ensure immediate effect.
	 */
	private function apply_optimizations() {
		if ( $this->get_option( 'disable_emojis' ) ) {
			add_action( 'init', array( $this, 'disable_emojis' ) );
		}
		if ( $this->get_option( 'disable_embeds' ) ) {
			add_action( 'init', array( $this, 'disable_embeds' ), 9999 );
		}
		if ( $this->get_option( 'remove_rsd_link' ) ) {
			remove_action( 'wp_head', 'rsd_link' );
		}
		if ( $this->get_option( 'remove_wp_generator' ) ) {
			remove_action( 'wp_head', 'wp_generator' );
		}
		if ( $this->get_option( 'remove_shortlink' ) ) {
			remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		}
		if ( $this->get_option( 'remove_wp_api_link' ) ) {
			remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		}
		if ( $this->get_option( 'disable_xml_rpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			remove_action( 'wp_head', 'wp_dlmp_edit_post_link', 10 ); // Removes a specific XML-RPC link if present.
		}
	}

	/**
	 * Disables WordPress Emojis functionality.
	 */
	public function disable_emojis() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'tiny_mce_plugins', array( $this, 'disable_emojis_tinymce' ) );
		add_filter( 'wp_resource_hints', array( $this, 'disable_emojis_remove_dns_prefetch' ), 10, 2 );
	}

	/**
	 * Filters TinyMCE plugins to remove the 'wpemoji' plugin.
	 *
	 * @param array $plugins An array of TinyMCE plugin file names.
	 * @return array The filtered array.
	 */
	public function disable_emojis_tinymce( $plugins ) {
		if ( is_array( $plugins ) ) {
			return array_diff( $plugins, array( 'wpemoji' ) );
		}
		return array();
	}

	/**
	 * Removes emoji CDN hostname from DNS prefetching hints.
	 *
	 * @param array  $urls          URLs to print for resource hints.
	 * @param string $relation_type The relation type the URLs are printed for, e.g. 'dns-prefetch'.
	 * @return array                 Filtered URLs.
	 */
	public function disable_emojis_remove_dns_prefetch( $urls, $relation_type ) {
		if ( 'dns-prefetch' === $relation_type ) {
			// Strip out any URLs with 's.w.org' from the list, specifically for emoji assets.
			$emoji_svg_url_find = 'https://s.w.org/images/core/emoji/';
			foreach ( $urls as $key => $url ) {
				if ( strpos( $url, $emoji_svg_url_find ) !== false ) {
					unset( $urls[ $key ] );
				}
			}
		}
		return $urls;
	}

	/**
	 * Disables WordPress Embeds functionality.
	 */
	public function disable_embeds() {
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' ); // This loads the JavaScript for embeds.
		remove_action( 'rest_api_init', 'wp_oembed_register_route' );
		remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );
		remove_action( 'wp_enqueue_scripts', 'wp_oembed_register_scripts', 10 ); // This is specific for embed scripts.
		add_filter( 'embed_oembed_discover', '__return_false' );
		add_filter( 'tiny_mce_plugins', array( $this, 'disable_embeds_tinymce' ) );
		add_filter( 'rewrite_rules_array', array( $this, 'disable_embeds_rewrites' ) );
		add_filter( 'query_vars', array( $this, 'disable_embeds_query_vars' ) );
	}

	/**
	 * Filters TinyMCE plugins to remove the 'wpembed' plugin.
	 *
	 * @param array $plugins An array of TinyMCE plugin file names.
	 * @return array The filtered array.
	 */
	public function disable_embeds_tinymce( $plugins ) {
		if ( is_array( $plugins ) ) {
			return array_diff( $plugins, array( 'wpembed' ) );
		}
		return array();
	}

	/**
	 * Removes the 'embed' query variable from public query variables.
	 *
	 * @param array $public_query_vars The public query variables.
	 * @return array The filtered public query variables.
	 */
	public function disable_embeds_query_vars( $public_query_vars ) {
		return array_diff( $public_query_vars, array( 'embed' ) );
	}

	/**
	 * Removes all rewrite rules related to embeds.
	 *
	 * @param array $rules WordPress rewrite rules.
	 * @return array Filtered rewrite rules.
	 */
	public function disable_embeds_rewrites( $rules ) {
		foreach ( $rules as $rule => $rewrite ) {
			if ( false !== strpos( $rewrite, 'embed=true' ) ) {
				unset( $rules[ $rule ] );
			}
		}
		return $rules;
	}

	/**
	 * Adds inline styles for the admin page to give it a "cyber" look.
	 * This adheres strictly to the "PHP ONLY" and "NO EXTERNAL FILES" rules.
	 */
	public function admin_inline_styles() {
		// Only apply on our plugin's settings page.
		if ( isset( $_GET['page'] ) && 'cyber-speed-kit' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<style type="text/css">
				.cyber-speed-kit-admin {
					font-family: 'Courier New', Courier, monospace;
					background-color: #0d1117; /* Dark background */
					color: #00ff00; /* Green text, cyber style */
					border: 1px solid #00ff00;
					padding: 20px;
					max-width: 800px;
					margin-top: 20px;
				}
				.cyber-speed-kit-admin h1 {
					color: #00ff00;
					text-shadow: 0 0 5px #00ff00;
					border-bottom: 2px dashed #00ff00;
					padding-bottom: 10px;
					margin-bottom: 20px;
					font-size: 2em;
				}
				.cyber-speed-kit-admin h2.title {
					color: #00cc00;
					margin-bottom: 15px;
					font-size: 1.5em;
				}
				.cyber-speed-kit-admin p {
					color: #00cc00;
				}
				.cyber-speed-kit-admin form {
					padding: 10px;
					border: 1px dotted #008800;
				}
				.cyber-speed-kit-admin .form-table th,
				.cyber-speed-kit-admin .form-table td {
					padding: 15px 10px;
					border-top: 1px dotted #008800;
					vertical-align: middle;
				}
				.cyber-speed-kit-admin .form-table th {
					color: #00ff00;
					font-weight: normal;
					width: 250px;
				}
				.cyber-speed-kit-admin .form-table td {
					color: #00cc00;
				}
				.cyber-speed-kit-admin .form-table tr:first-child th,
				.cyber-speed-kit-admin .form-table tr:first-child td {
					border-top: none;
				}
				.cyber-speed-kit-admin input[type="checkbox"] {
					transform: scale(1.5); /* Make checkboxes larger */
					margin-right: 10px;
					vertical-align: middle;
					accent-color: #00ff00; /* Green checkbox check */
				}
				.cyber-speed-kit-admin input[type="text"],
				.cyber-speed-kit-admin textarea {
					background-color: #1a1a1d;
					border: 1px solid #00ff00;
					color: #00ff00;
					padding: 5px;
				}
				.cyber-speed-kit-admin .button-primary {
					background: #00ff00;
					border-color: #00ff00;
					box-shadow: 0 0 5px #00ff00;
					color: #0d1117;
					text-shadow: none;
					transition: all 0.2s ease-in-out;
					font-family: 'Courier New', Courier, monospace;
					text-transform: uppercase;
					font-weight: bold;
					padding: 8px 20px;
					height: auto;
				}
				.cyber-speed-kit-admin .button-primary:hover,
				.cyber-speed-kit-admin .button-primary:focus {
					background: #00cc00;
					border-color: #00cc00;
					box-shadow: 0 0 10px #00cc00;
					color: #0d1117;
				}
				.cyber-speed-kit-admin .submit {
					padding-top: 20px;
					border-top: 1px dotted #008800;
					margin-top: 20px;
				}
				.cyber-speed-kit-admin label {
					display: inline-block;
					cursor: pointer;
					color: #00cc00;
					vertical-align: middle;
				}
				.cyber-speed-kit-admin label input[type="checkbox"] + span {
					vertical-align: middle;
				}
			</style>
			<?php
		}
	}

} // End of class Cyber_Speed_Kit_Plugin

// Initialize the plugin.
// Ensures the plugin is instantiated only once and after WordPress is fully loaded.
if ( ! function_exists( 'cyber_speed_kit_run' ) ) {
	/**
	 * Initializes the Cyber_Speed_Kit_Plugin.
	 *
	 * @return Cyber_Speed_Kit_Plugin The single instance of the plugin.
	 */
	function cyber_speed_kit_run() {
		static $plugin = null;
		if ( null === $plugin ) {
			$plugin = new Cyber_Speed_Kit_Plugin();
		}
		return $plugin;
	}

	add_action( 'plugins_loaded', 'cyber_speed_kit_run' );
}
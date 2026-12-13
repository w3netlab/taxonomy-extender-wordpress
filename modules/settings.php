<?php
/**
 * Plugin settings.
 *
 * @package TaxonomyExtender
 */

namespace TaxonomyExtender\Modules\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the default feature settings.
 *
 * Defaults preserve the behavior of versions prior to 1.2.0.
 *
 * @return array<string,int>
 */
function get_defaults() {
	return array(
		'enable_page_categories'          => 1,
		'enable_page_tags'                => 1,
		'include_pages_category_archives' => 1,
		'include_pages_tag_archives'      => 1,
		'enable_categories_widget'        => 1,
		'enable_tag_cloud_widget'         => 1,
		'enable_categories_block'         => 1,
		'enable_tag_cloud_block'          => 1,
	);
}

/**
 * Returns all plugin settings with defaults applied.
 *
 * @return array<string,int>
 */
function get_feature_settings() {
	$settings = get_option( 'taxext_settings', array() );

	if ( ! is_array( $settings ) ) {
		$settings = array();
	}

	return wp_parse_args( $settings, get_defaults() );
}

/**
 * Determines whether a feature is enabled.
 *
 * @param string $key Setting key.
 * @return bool
 */
function is_enabled( $key ) {
	$settings = get_feature_settings();
	$enabled  = ! empty( $settings[ $key ] );

	return (bool) apply_filters( 'taxext_feature_enabled', $enabled, $key, $settings );
}

/**
 * Sanitizes the settings array.
 *
 * WordPress runs this twice when the option is saved for the first time, so a
 * stored 0 has to stay 0.
 *
 * @param mixed $input Submitted value.
 * @return array<string,int>
 */
function sanitize_settings( $input ) {
	$input     = is_array( $input ) ? $input : array();
	$sanitized = array();

	foreach ( array_keys( get_defaults() ) as $key ) {
		$sanitized[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}

	return $sanitized;
}

/**
 * Registers the settings and fields.
 *
 * @return void
 */
function register_settings() {
	register_setting(
		'taxext_settings_group',
		'taxext_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => __NAMESPACE__ . '\\sanitize_settings',
			'default'           => get_defaults(),
		)
	);

	add_settings_section(
		'taxext_page_taxonomies',
		__( 'Page Taxonomies', 'taxonomy-extender' ),
		'__return_false',
		'taxonomy-extender'
	);

	add_settings_section(
		'taxext_classic_widgets',
		__( 'Classic Widgets', 'taxonomy-extender' ),
		'__return_false',
		'taxonomy-extender'
	);

	add_settings_section(
		'taxext_blocks',
		__( 'Blocks', 'taxonomy-extender' ),
		'__return_false',
		'taxonomy-extender'
	);

	$fields = array(
		'enable_page_categories'          => array( __( 'Categories for pages', 'taxonomy-extender' ), __( 'Enable the Categories taxonomy on pages.', 'taxonomy-extender' ), 'taxext_page_taxonomies' ),
		'enable_page_tags'                => array( __( 'Tags for pages', 'taxonomy-extender' ), __( 'Enable the Tags taxonomy on pages.', 'taxonomy-extender' ), 'taxext_page_taxonomies' ),
		'include_pages_category_archives' => array( __( 'Category archives', 'taxonomy-extender' ), __( 'Include pages in matching category archive results.', 'taxonomy-extender' ), 'taxext_page_taxonomies' ),
		'include_pages_tag_archives'      => array( __( 'Tag archives', 'taxonomy-extender' ), __( 'Include pages in matching tag archive results.', 'taxonomy-extender' ), 'taxext_page_taxonomies' ),
		'enable_categories_widget'        => array( __( 'Enhanced Categories widget', 'taxonomy-extender' ), __( 'Register the enhanced classic Categories widget without removing the WordPress widget.', 'taxonomy-extender' ), 'taxext_classic_widgets' ),
		'enable_tag_cloud_widget'         => array( __( 'Enhanced Tag Cloud widget', 'taxonomy-extender' ), __( 'Register the enhanced classic Tag Cloud widget without removing the WordPress widget.', 'taxonomy-extender' ), 'taxext_classic_widgets' ),
		'enable_categories_block'         => array( __( 'Enhanced Categories block', 'taxonomy-extender' ), __( 'Register the server-rendered Enhanced Categories block.', 'taxonomy-extender' ), 'taxext_blocks' ),
		'enable_tag_cloud_block'          => array( __( 'Enhanced Tag Cloud block', 'taxonomy-extender' ), __( 'Register the server-rendered Enhanced Tag Cloud block.', 'taxonomy-extender' ), 'taxext_blocks' ),
	);

	foreach ( $fields as $key => $field ) {
		add_settings_field(
			$key,
			$field[0],
			__NAMESPACE__ . '\\render_checkbox_field',
			'taxonomy-extender',
			$field[2],
			array(
				'key'         => $key,
				'description' => $field[1],
			)
		);
	}
}
add_action( 'admin_init', __NAMESPACE__ . '\\register_settings' );

/**
 * Adds the settings page.
 *
 * @return void
 */
function add_settings_page() {
	add_options_page(
		__( 'Taxonomy Extender', 'taxonomy-extender' ),
		__( 'Taxonomy Extender', 'taxonomy-extender' ),
		'manage_options',
		'taxonomy-extender',
		__NAMESPACE__ . '\\render_settings_page'
	);
}
add_action( 'admin_menu', __NAMESPACE__ . '\\add_settings_page' );

/**
 * Adds a Settings link on the Plugins screen.
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function add_plugin_action_link( $links ) {
	$settings_link = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url( admin_url( 'options-general.php?page=taxonomy-extender' ) ),
		esc_html__( 'Settings', 'taxonomy-extender' )
	);

	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( TAXEXT_FILE ), __NAMESPACE__ . '\\add_plugin_action_link' );

/**
 * Renders a checkbox setting.
 *
 * @param array<string,string> $args Field arguments.
 * @return void
 */
function render_checkbox_field( $args ) {
	$settings = get_feature_settings();
	$key      = $args['key'];
	?>
	<label for="taxext-<?php echo esc_attr( $key ); ?>">
		<input
			type="checkbox"
			id="taxext-<?php echo esc_attr( $key ); ?>"
			name="taxext_settings[<?php echo esc_attr( $key ); ?>]"
			value="1"
			<?php checked( ! empty( $settings[ $key ] ) ); ?>
		/>
		<?php echo esc_html( $args['description'] ); ?>
	</label>
	<?php
}

/**
 * Renders the settings page.
 *
 * @return void
 */
function render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap taxext-settings-wrap">
		<h1><?php esc_html_e( 'Taxonomy Extender', 'taxonomy-extender' ); ?></h1>
		<p><?php esc_html_e( 'Choose which taxonomy, archive, widget, and block features are active. Existing installations keep all current features enabled by default.', 'taxonomy-extender' ); ?></p>
		<form action="options.php" method="post">
			<?php
			settings_fields( 'taxext_settings_group' );
			do_settings_sections( 'taxonomy-extender' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

/**
 * Enqueues the styles and the search script of the exclusion list.
 *
 * Used in the Customizer, and in the Elementor editor, which shows the same
 * widget forms.
 *
 * @return void
 */
function enqueue_selector_assets() {
	wp_enqueue_style( 'taxext-admin', TAXEXT_URL . 'assets/css/admin.css', array(), TAXEXT_VERSION );
	wp_enqueue_script( 'taxext-admin-term-selector', TAXEXT_URL . 'assets/js/admin-term-selector.js', array(), TAXEXT_VERSION, true );
}
add_action( 'customize_controls_enqueue_scripts', __NAMESPACE__ . '\\enqueue_selector_assets' );
add_action( 'elementor/editor/after_enqueue_scripts', __NAMESPACE__ . '\\enqueue_selector_assets' );

/**
 * Enqueues the assets on the settings page and the Widgets screen.
 *
 * @param string $hook_suffix Current admin screen hook.
 * @return void
 */
function enqueue_admin_assets( $hook_suffix ) {
	if ( in_array( $hook_suffix, array( 'settings_page_taxonomy-extender', 'widgets.php' ), true ) ) {
		enqueue_selector_assets();
	}
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_admin_assets' );

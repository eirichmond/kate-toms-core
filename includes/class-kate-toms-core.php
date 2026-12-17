<?php

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://elliottrichmond.co.uk
 * @since      1.0.0
 *
 * @package    Kate_Toms_Core
 * @subpackage Kate_Toms_Core/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Kate_Toms_Core
 * @subpackage Kate_Toms_Core/includes
 * @author     Elliott Richmond <elliott@squareonemd.co.uk>
 */
class Kate_Toms_Core {

	/**
	 * In-page anchors inherited from the legacy theme that used to open a form modal.
	 *
	 * The old site rendered `<div id="getintouch">` / `<div id="enquire">` modals in the
	 * footer, so content authored back then links to those hashes. Nothing on the block
	 * site renders elements with those IDs, which leaves the links inert. Buttons using
	 * them are treated as form triggers so migrated content keeps working without the
	 * `showForm` attribute being set on every one of them.
	 *
	 * @since    1.0.0
	 * @var      array<string, string>    Anchor (lowercase, including '#') => form type.
	 */
	const LEGACY_FORM_ANCHORS = array(
		'#getintouch' => 'contact',
		'#enquire'    => 'contact',
	);

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Kate_Toms_Core_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'KATE_TOMS_CORE_VERSION' ) ) {
			$this->version = KATE_TOMS_CORE_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'kate-toms-core';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();

		// Add button block filter
		add_filter( 'render_block', array( $this, 'modify_button_block_html' ), 10, 2 );
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Kate_Toms_Core_Loader. Orchestrates the hooks of the plugin.
	 * - Kate_Toms_Core_i18n. Defines internationalization functionality.
	 * - Kate_Toms_Core_Admin. Defines all hooks for the admin area.
	 * - Kate_Toms_Core_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-core-loader.php';

		/**
		 * Region section configuration helper (shared by the houses archive /
		 * taxonomy templates and the taxonomy term-sections block).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/region-sections.php';

		/**
		 * Yoast SEO sitemap tweaks (enables Yoast's built-in sitemap cache).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/yoast-sitemaps.php';

		/**
		 * Repairs the logo on Yoast's Organization schema node.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/yoast-organization-logo.php';

		/**
		 * Address, alternate names and contact details on the Organization node.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/yoast-organization-details.php';

		/**
		 * Product / LodgingBusiness / VideoObject structured data for the
		 * top-level house pages.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-house-schema.php';

		/**
		 * FAQPage structured data built from the FAQ accordion block.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-faq-schema.php';

		/**
		 * Reads publishable figures out of the Trustpilot API payload.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-trustpilot-rating.php';

		/**
		 * Brand-level Trustpilot AggregateRating on the Organization node.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-trustpilot-schema.php';

		/**
		 * `wp kt-trustpilot refresh` — warm the rating cache on demand.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-trustpilot-cli.php';

		/**
		 * Feed request handling (301s feed URLs to their parent, removes
		 * feed links from page heads - crawl bloat prevention).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/feed-redirects.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-core-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-kate-toms-core-admin.php';

		/**
		 * The Settings → House Caches screen.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-kate-toms-core-cache-admin.php';

		/**
		 * Cloudflare cache purge, used by the House Caches screen (#505).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-cloudflare.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'public/class-kate-toms-core-public.php';

		/**
		 * Builds the location clauses shared by the landing page block render
		 * and the paginated houses-load endpoint.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/houses-filter/class-kate-toms-location-tax-query.php';

		/**
		 * Assembles the whole section tax_query, including the per-taxonomy
		 * AND / OR relation. Shared by the same two callers.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/houses-filter/class-kate-toms-house-tax-query.php';

		/**
		 * The class responsible for the Houses Filter API functionality
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/houses-filter/class-houses-filter-api.php';

		/**
		 * Precomputed house lists for the seasonal / availability landing pages.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/seasonal/class-kate-toms-seasonal-results-cache.php';

		/**
		 * The bookable stays a house has inside a seasonal date range.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/seasonal/class-kate-toms-seasonal-stays.php';

		/**
		 * Recomputes the seasonal / availability landing page house lists.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/seasonal/class-kate-toms-seasonal-cache-warmer.php';

		/**
		 * Background cache refreshes queued from Settings → House Caches (#505).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-cache-manager.php';

		/**
		 * The class responsible for the House Availability API functionality
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-houses-calendar-availability-api.php';

		/**
		 * The class responsible for the Autocomplete Search API functionality
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-autocomplete-search-api.php';

		/**
		 * The class responsible for the Related Houses API functionality
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-related-houses-api.php';

		/**
		 * The class responsible for custom block bindings
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-custom-block-bindings.php';

		/**
		 * Pure ordering/filtering logic for the Special Offers Grid block.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/special-offers/class-special-offers-grid.php';

		/**
		 * One-off migration of legacy flat special-offer layouts to the grid.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/special-offers/class-special-offers-migration.php';

		/**
		 * Booked-out detection for special offers (cached verdict map).
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/special-offers/class-kate-toms-special-offer-availability.php';

		/**
		 * REST endpoint serving the booked map to the block editor.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/special-offers/class-kate-toms-special-offer-availability-api.php';

		/**
		 * The CRM API client used by the Blueprint onboarding feature.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-blueprint-crm-api.php';

		/**
		 * Blueprint page content, built from Fern's MASTER synced patterns.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-blueprint-templates.php';

		/**
		 * Blueprint SEO metadata — titles, descriptions, canonicals and robots.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-blueprint-seo.php';

		/**
		 * Blueprint parent-to-child inheritance — fader images, related houses, visibility.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-blueprint-inheritance.php';

		/**
		 * The Blueprint onboarding feature — admin page, REST endpoints, page creation.
		 */
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-kate-toms-blueprint.php';

		$this->loader = new Kate_Toms_Core_Loader();

		// Runs cache refreshes queued from the admin.
		Kate_Toms_Cache_Manager::register();

		// Initialize the APIs
		new Houses_Filter_API();
		new House_Calendar_Manager();
		new Autocomplete_Search_API();
		new Related_Houses_API();
		new Kate_Toms_Blueprint();
		new Kate_Toms_Blueprint_Inheritance();

		// FAQPage structured data for pages using the FAQ accordion block.
		new Kate_Toms_FAQ_Schema();

		// Initialize custom block bindings
		$custom_bindings = new Kate_Toms_Custom_Block_Bindings();
		$custom_bindings->register_bindings();

		// Register the one-off special offers migration action.
		new Kate_Toms_Special_Offers_Migration();

		// Serves the booked-offer map to the block editor.
		new Kate_Toms_Special_Offer_Availability_API();

		// Structured data for the top-level house pages.
		new Kate_Toms_House_Schema();

		// Brand-level Trustpilot rating on the sitewide Organization node.
		new Kate_Toms_Trustpilot_Schema();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Kate_Toms_Core_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {

		$plugin_i18n = new Kate_Toms_Core_i18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$plugin_admin = new Kate_Toms_Core_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );

		$this->loader->add_action( 'init', $plugin_admin, 'register_kateandtoms_core_blocks' );
		$this->loader->add_action( 'init', $plugin_admin, 'custom_post_types_taxonomies_callback' );
		$this->loader->add_action( 'init', $plugin_admin, 'custom_meta_houses_callback' );
		$this->loader->add_action( 'init', $plugin_admin, 'custom_meta_seasonal_callback' );
		$this->loader->add_action( 'init', $plugin_admin, 'custom_meta_availability_callback' );
		$this->loader->add_action( 'init', $plugin_admin, 'kate_toms_core_register_pattern_categories' );
		$this->loader->add_action( 'init', $plugin_admin, 'kate_toms_core_register_patterns' );
		$this->loader->add_action( 'init', $plugin_admin, 'remove_core_patterns' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'add_adverts_admin_menu' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'add_house_settings_menu' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'register_house_settings' );
		$this->loader->add_action( 'admin_post_' . Kate_Toms_Core_Cache_Admin::ACTION, 'Kate_Toms_Core_Cache_Admin', 'handle_refresh' );
		$this->loader->add_action( 'admin_post_' . Kate_Toms_Core_Cache_Admin::PURGE_ACTION, 'Kate_Toms_Core_Cache_Admin', 'handle_cloudflare_purge' );
		$this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'add_houses_meta_box' );
		$this->loader->add_action( 'save_post_houses', $plugin_admin, 'save_houses_meta_box' );
		$this->loader->add_filter( 'render_block', $plugin_admin, 'add_signature_collection_badge', 10, 2 );
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$plugin_public = new Kate_Toms_Core_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );

		$this->loader->add_action( 'wp_head', $plugin_public, 'bugherd_script' ); // TODO: Remove this after development is complete

		// to handle all third party scripts that need to be loaded in the head
		$this->loader->add_action( 'wp_head', $plugin_public, 'trustpilot_script' );
		$this->loader->add_action( 'wp_head', $plugin_public, 'tiktoc_script' );
		$this->loader->add_action( 'wp_head', $plugin_public, 'kt_facebook_pixel_header_code' );
		$this->loader->add_action( 'wp_head', $plugin_public, 'kt_hive_code_header_code' );
		$this->loader->add_action( 'wp_head', $plugin_public, 'google_header_tag_manager_script' );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'google_footer_tag_manager_script' );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'linkedin_script' );

		// $this->loader->add_filter( 'wp_calculate_image_srcset', $plugin_public, 'kate_toms_replace_image_srcset_url', 10, 5 );
		$this->loader->add_filter( 'get_terms', $plugin_public, 'filter_bedroom_terms', 10, 3 );

		// Mobile Nav Drilldown enhancement — register assets on init, then
		// enqueue only on pages that actually render a core/navigation block.
		$plugin_mobile_nav = new Kate_Toms_Core_Mobile_Nav();
		$this->loader->add_action( 'init', $plugin_mobile_nav, 'register_assets' );
		$this->loader->add_filter( 'render_block_core/navigation', $plugin_mobile_nav, 'enqueue_on_navigation' );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Kate_Toms_Core_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

	/**
	 * Add custom attributes to button block HTML
	 *
	 * @param  string $block_content The rendered block markup.
	 * @param  array  $block         The parsed block.
	 * @return string                The block markup, flagged for the form handler where relevant.
	 */
	public function modify_button_block_html( $block_content, $block ) {
		if ( 'core/button' !== ( $block['blockName'] ?? '' ) ) {
			return $block_content;
		}

		$form_type = $this->get_button_form_type( $block, $block_content );
		if ( null === $form_type ) {
			return $block_content;
		}

		$tags = new WP_HTML_Tag_Processor( $block_content );
		if ( ! $tags->next_tag( array( 'class_name' => 'wp-block-button' ) ) ) {
			return $block_content;
		}

		$tags->set_attribute( 'data-show-form', 'true' );
		$tags->set_attribute( 'data-form-type', $form_type );

		return $tags->get_updated_html();
	}

	/**
	 * Work out which form, if any, a button block should open.
	 *
	 * @param  array  $block         The parsed block.
	 * @param  string $block_content The rendered block markup.
	 * @return string|null           The form type, or null when the button is not a form trigger.
	 */
	private function get_button_form_type( $block, $block_content ) {
		if ( ! empty( $block['attrs']['showForm'] ) ) {
			return $block['attrs']['formType'] ?? 'contact';
		}

		// Core stores the button URL in the markup rather than the block comment,
		// so the legacy anchors have to be read back off the rendered link.
		if ( false === strpos( $block_content, '#' ) ) {
			return null;
		}

		$anchor = strtolower( trim( $this->get_button_href( $block_content ) ) );

		return self::LEGACY_FORM_ANCHORS[ $anchor ] ?? null;
	}

	/**
	 * Read the href off the first link in a rendered button block.
	 *
	 * @param  string $block_content The rendered block markup.
	 * @return string                The href, or an empty string when the button is not a link.
	 */
	private function get_button_href( $block_content ) {
		$tags = new WP_HTML_Tag_Processor( $block_content );

		if ( ! $tags->next_tag( 'A' ) ) {
			return '';
		}

		$href = $tags->get_attribute( 'href' );

		return is_string( $href ) ? $href : '';
	}
}

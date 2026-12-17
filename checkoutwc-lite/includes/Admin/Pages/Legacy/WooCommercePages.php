<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages\Legacy;

use Objectiv\Plugins\Checkout\Admin\Pages\AdminPagesRegistry;
use Objectiv\Plugins\Checkout\Admin\Pages\Traits\TabbedAdminPageTrait;
use Objectiv\Plugins\Checkout\Admin\TabNavigation;
use Objectiv\Plugins\Checkout\Managers\SettingsManager;
use Objectiv\Plugins\Checkout\WooFieldVisibility;

/**
 * The Pages page as it was before 11.6.0: Checkout, Thank You and Global Options settings forms.
 *
 * @link checkoutwc.com
 * @since 11.6.0
 * @package Objectiv\Plugins\Checkout\Admin\Pages\Legacy
 */
class WooCommercePages extends LegacyPageAbstract {
	use TabbedAdminPageTrait;

	/**
	 * The Checkout Editor section matching each tab.
	 *
	 * @var array<string, string>
	 */
	private const EDITOR_SECTIONS = [
		'checkout'      => '',
		'thankyou'      => 'thank_you',
		'globaloptions' => 'policies',
	];

	/**
	 * Constructor.
	 *
	 * @since 11.6.0
	 */
	public function __construct() {
		parent::__construct( __( 'Pages', 'checkout-wc' ), 'cfw_manage_pages', 'checkout' );
	}

	/**
	 * Registers the page and its tabs.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function init() {
		parent::init();

		add_action( 'admin_enqueue_scripts', [ $this, 'add_admin_js_object' ], 1002 );

		$this->set_tabbed_navigation( new TabNavigation( 'checkout' ) );

		$this->get_tabbed_navigation()->add_tab( __( 'Checkout', 'checkout-wc' ), add_query_arg( [ 'subpage' => 'checkout' ], $this->get_url() ), 'checkout' );
		$this->get_tabbed_navigation()->add_tab( __( 'Thank You', 'checkout-wc' ), add_query_arg( [ 'subpage' => 'thankyou' ], $this->get_url() ), 'thankyou' );
		$this->get_tabbed_navigation()->add_tab( __( 'Global Options', 'checkout-wc' ), add_query_arg( [ 'subpage' => 'globaloptions' ], $this->get_url() ), 'globaloptions' );
	}

	/**
	 * Adds the Integrations link the address autocomplete setting points to.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function add_admin_js_object() {
		if ( ! $this->is_current_page() ) {
			return;
		}

		wp_localize_script(
			'cfw-admin-settings',
			'cfw_google_address_autocomplete',
			[
				'google_api_key_settings_page_url' => AdminPagesRegistry::get( 'integrations' )->get_url(),
			]
		);
	}

	/**
	 * Outputs the current tab.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function output() {
		$current_tab = $this->get_tabbed_navigation()->get_current_tab();

		$this->output_checkout_editor_notice( self::EDITOR_SECTIONS[ $current_tab ] ?? '' );

		$this->get_tabbed_navigation()->display_tabs();

		$callable = [ $this, $current_tab . '_tab' ];

		if ( is_callable( $callable ) ) {
			call_user_func( $callable );
		}
	}

	/**
	 * Outputs the Checkout form's mount point.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function checkout_tab() {
		?>
		<div id="cfw-admin-pages-checkout"></div>
		<?php
	}

	/**
	 * Outputs the Thank You form's mount point.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function thankyou_tab() {
		?>
		<div id="cfw-admin-pages-thank-you"></div>
		<?php
	}

	/**
	 * Outputs the Global Options form's mount point.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function globaloptions_tab() {
		?>
		<div id="cfw-admin-pages-global-options"></div>
		<?php
	}

	/**
	 * Sets the forms' script data.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function maybe_set_script_data() {
		if ( ! $this->is_current_page() ) {
			return;
		}

		$settings_manager = SettingsManager::instance();
		$store_policies   = cfw_get_setting( 'store_policies', null, [] );

		// Seed store policies with internal ID that won't change
		foreach ( $store_policies as $index => $policy ) {
			// Some stores have policies saved as an array whose 0 element is false.
			if ( ! $policy ) {
				continue;
			}

			// This is a failsafe - we have seen some stores where policies weren't updated to array format
			if ( is_object( $policy ) ) {
				$policy = (array) $policy;
			}

			$policy['id']             = 'policy-' . $index;
			$store_policies[ $index ] = $policy;
		}

		$countries = WC()->countries->countries;
		asort( $countries );

		$yes = static function ( string $setting ) use ( $settings_manager ): bool {
			return $settings_manager->get_setting( $setting ) === 'yes';
		};

		$this->set_script_data(
			[
				'settings'             => [
					// Checkout settings
					'skip_cart_step'                             => $yes( 'skip_cart_step' ),
					'skip_shipping_step'                         => $yes( 'skip_shipping_step' ),
					'enable_order_review_step'                   => $yes( 'enable_order_review_step' ),
					'enable_one_page_checkout'                   => $yes( 'enable_one_page_checkout' ),
					'registration_style'                         => $settings_manager->get_setting( 'registration_style' ),
					'user_matching'                              => $settings_manager->get_setting( 'user_matching' ),
					'disable_auto_open_login_modal'              => $yes( 'disable_auto_open_login_modal' ),
					'enable_order_notes'                         => $yes( 'enable_order_notes' ),
					'enable_coupon_code_link'                    => $yes( 'enable_coupon_code_link' ),
					'enable_discreet_address_1_fields'           => $yes( 'enable_discreet_address_1_fields' ),
					'discreet_address_1_fields_order'            => $settings_manager->get_setting( 'discreet_address_1_fields_order' ),
					'enable_highlighted_countries'               => $yes( 'enable_highlighted_countries' ),
					'highlighted_countries'                      => $settings_manager->get_setting( 'highlighted_countries' ),
					'enable_international_phone_field'           => $yes( 'enable_international_phone_field' ),
					'international_phone_field_standard'         => $settings_manager->get_setting( 'international_phone_field_standard' ),
					'force_different_billing_address'            => $yes( 'force_different_billing_address' ),
					'enabled_billing_address_fields'             => $settings_manager->get_setting( 'enabled_billing_address_fields' ),
					'hide_billing_address_for_free_orders'       => $yes( 'hide_billing_address_for_free_orders' ),
					'enable_address_autocomplete'                => $yes( 'enable_address_autocomplete' ),
					'enable_fetchify_address_autocomplete'       => $yes( 'enable_fetchify_address_autocomplete' ),
					'fetchify_access_token'                      => $settings_manager->get_setting( 'fetchify_access_token' ),
					'enable_mobile_cart_summary'                 => $yes( 'enable_mobile_cart_summary' ),
					'enable_mobile_totals'                       => $yes( 'enable_mobile_totals' ),
					'show_mobile_coupon_field'                   => $yes( 'show_mobile_coupon_field' ),
					'show_logos_mobile'                          => $yes( 'show_logos_mobile' ),
					'cart_summary_mobile_label'                  => $settings_manager->get_setting( 'cart_summary_mobile_label' ),
					'enable_order_pay'                           => $yes( 'enable_order_pay' ),
					'enable_smartystreets_integration'           => $yes( 'enable_smartystreets_integration' ),
					'smartystreets_auth_id'                      => $settings_manager->get_setting( 'smartystreets_auth_id' ),
					'smartystreets_auth_token'                   => $settings_manager->get_setting( 'smartystreets_auth_token' ),
					'disable_domain_autocomplete'                => $yes( 'disable_domain_autocomplete' ),
					'auto_select_free_shipping_method'           => $yes( 'auto_select_free_shipping_method' ),
					'enable_cart_editing'                        => $yes( 'enable_cart_editing' ),
					'allow_checkout_cart_item_variation_changes' => $yes( 'allow_checkout_cart_item_variation_changes' ),
					'show_item_remove_button'                    => $yes( 'show_item_remove_button' ),
					'cart_edit_empty_cart_redirect'              => $settings_manager->get_setting( 'cart_edit_empty_cart_redirect' ),
					'hide_optional_address_fields_behind_link'   => $yes( 'hide_optional_address_fields_behind_link' ),
					'enable_sticky_cart_summary'                 => $yes( 'enable_sticky_cart_summary' ),
					// Thank You settings
					'enable_thank_you_page'                      => $yes( 'enable_thank_you_page' ),
					'thank_you_order_statuses'                   => cfw_get_setting( 'thank_you_order_statuses', null, [] ),
					'enable_map_embed'                           => $yes( 'enable_map_embed' ),
					'override_view_order_template'               => $yes( 'override_view_order_template' ),
					// Global Options settings
					'show_cart_item_discount'                    => $yes( 'show_cart_item_discount' ),
					'cart_item_link'                             => $settings_manager->get_setting( 'cart_item_link' ),
					'cart_item_link_target_new_window'           => $yes( 'cart_item_link_target_new_window' ),
					'cart_item_data_display'                     => $settings_manager->get_setting( 'cart_item_data_display' ),
					'store_policies'                             => array_values( $store_policies ),
					'wp_option/woocommerce_checkout_phone_field' => WooFieldVisibility::get( WooFieldVisibility::PHONE ),
				],
				'woocommerce_settings' => [
					'countries'                => $countries,
					'thank_you_order_statuses' => wc_get_order_statuses(),
				],
				'conditional_settings' => [
					'order_notes_enable' => ! has_filter( 'woocommerce_enable_order_notes_field' ) || ( $yes( 'enable_order_notes' ) && 1 === cfw_count_filters( 'woocommerce_enable_order_notes_field' ) ),
				],
				'plan'                 => $this->get_plan_data(),
			]
		);
	}
}

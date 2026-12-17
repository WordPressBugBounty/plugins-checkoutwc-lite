<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages;

/**
 * The old Pages address. Its settings are in the Checkout Editor now, and the address service keys are in Integrations.
 *
 * Still registered as `woocommerce_pages` so code that links to it lands in the editor.
 *
 * @link checkoutwc.com
 * @since 5.0.0
 * @package Objectiv\Plugins\Checkout\Admin\Pages
 */
class WooCommercePages extends PageAbstract {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct( __( 'Pages', 'checkout-wc' ), 'cfw_manage_pages', 'checkout' );
	}

	/**
	 * Redirects the old address instead of adding a menu item.
	 *
	 * Without a menu item WordPress denies the page in wp-admin/menu.php, before admin_init, so the redirect runs on
	 * the access denied action instead.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_page_access_denied', [ $this, 'maybe_redirect' ] );
		// WordPress 7.2+ ends an unregistered admin page as not found, before access denied.
		add_action( 'wp_admin_page_not_found', [ $this, 'maybe_redirect' ] );
	}

	/**
	 * Sends a visit to the old address to the Checkout Editor, opening the section its tab's settings moved to.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function maybe_redirect() {
		if ( ! $this->is_current_page() ) {
			return;
		}

		$url = $this->get_redirect_url();

		if ( 'thankyou' === sanitize_key( wp_unslash( $_GET['subpage'] ?? '' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$url = add_query_arg( 'section', 'thank_you', $url );
		}

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Returns the Checkout Editor.
	 *
	 * @since 11.6.0
	 *
	 * @return string
	 */
	public function get_url(): string {
		return esc_url( $this->get_redirect_url() );
	}

	/**
	 * Returns the unescaped URL of the Checkout Editor.
	 *
	 * @since 11.6.0
	 *
	 * @return string
	 */
	public function get_redirect_url(): string {
		return add_query_arg( 'page', self::$parent_slug . '-checkout-editor', admin_url( 'admin.php' ) );
	}

	/**
	 * Not a page any more: visits redirect before it would render.
	 *
	 * @return void
	 */
	public function output() {}
}

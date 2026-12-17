<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages;

/**
 * The old Trust Badges address. Trust badges are managed in the Checkout Editor now.
 *
 * Still registered as `trust_badges` so code that links to it lands in the editor.
 *
 * @link checkoutwc.com
 * @since 11.6.0
 * @package Objectiv\Plugins\Checkout\Admin\Pages
 */
class TrustBadges extends PageAbstract {

	/**
	 * Constructor.
	 *
	 * @since 11.6.0
	 */
	public function __construct() {
		parent::__construct( __( 'Trust Badges', 'checkout-wc' ), 'cfw_manage_trust_badges', 'trust-badges' );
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
	 * Sends a visit to the old address to the Checkout Editor.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function maybe_redirect() {
		if ( ! $this->is_current_page() ) {
			return;
		}

		wp_safe_redirect( $this->get_redirect_url() );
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
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function output() {}
}

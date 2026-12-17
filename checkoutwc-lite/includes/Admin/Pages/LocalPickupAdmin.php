<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages;

use Objectiv\Plugins\Checkout\Features\LocalPickup;

/**
 * The old Local Pickup address. Its settings and pickup locations are in the Checkout Editor now.
 *
 * Still registered as `local_pickup` so code that links to it lands in the editor.
 *
 * @link checkoutwc.com
 * @since 11.6.0
 * @package Objectiv\Plugins\Checkout\Admin\Pages
 */
class LocalPickupAdmin extends PageAbstract {

	/**
	 * Constructor.
	 *
	 * @since 11.6.0
	 */
	public function __construct() {
		parent::__construct( __( 'Local Pickup', 'checkout-wc' ), 'cfw_manage_local_pickup', 'local-pickup' );
	}

	/**
	 * Redirects the old addresses instead of adding a menu item.
	 *
	 * Without a menu item WordPress denies the page in wp-admin/menu.php, before admin_init, so that redirect runs on
	 * the access denied action. The pickup location screens are denied later, so theirs runs on admin_init.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_page_access_denied', [ $this, 'maybe_redirect' ] );
		// WordPress 7.2+ ends an unregistered admin page as not found, before access denied.
		add_action( 'wp_admin_page_not_found', [ $this, 'maybe_redirect' ] );
		add_action( 'admin_init', [ $this, 'maybe_redirect_location_screens' ] );
	}

	/**
	 * Sends a visit to the old address to the Checkout Editor's Local Pickup section.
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
	 * Sends a visit to the old pickup location list or edit screens to the Checkout Editor's Local Pickup section.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function maybe_redirect_location_screens() {
		global $pagenow;

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$post_type = sanitize_key( wp_unslash( $_GET['post_type'] ?? '' ) );

		if ( 'post.php' === $pagenow && isset( $_GET['post'] ) ) {
			$post_type = get_post_type( absint( $_GET['post'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// The Lite build has no LocalPickup class, nor its post type.
		if ( ! class_exists( LocalPickup::class ) || ! in_array( $pagenow, [ 'edit.php', 'post-new.php', 'post.php' ], true ) || LocalPickup::get_post_type() !== $post_type ) {
			return;
		}

		wp_safe_redirect( $this->get_redirect_url() );
		exit;
	}

	/**
	 * Returns the Checkout Editor's Local Pickup section.
	 *
	 * @since 11.6.0
	 *
	 * @return string
	 */
	public function get_url(): string {
		return esc_url( $this->get_redirect_url() );
	}

	/**
	 * Returns the unescaped URL of the Checkout Editor's Local Pickup section.
	 *
	 * @since 11.6.0
	 *
	 * @return string
	 */
	public function get_redirect_url(): string {
		return add_query_arg(
			[
				'page'    => self::$parent_slug . '-checkout-editor',
				'section' => 'local_pickup',
			],
			admin_url( 'admin.php' )
		);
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

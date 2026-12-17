<?php

declare( strict_types = 1 );

namespace Objectiv\Plugins\Checkout\Admin\Notices;

/**
 * Tells merchants upgrading to 11.6.0 where the retired admin pages went.
 *
 * Shown on CheckoutWC admin pages for 30 days after the upgrade, until dismissed. Lite isn't told: its old links never worked.
 *
 * @since 11.6.0
 */
final class MenuMovedNotice extends NoticeAbstract {

	/**
	 * Transient that DatabaseUpdatesManager::update_1160() sets on upgrade.
	 *
	 * @since 11.6.0
	 *
	 * @var string
	 */
	public const TRANSIENT = 'cfw_menu_moved_notice';

	/**
	 * Notice ID, which Pressmodo records the dismissal under.
	 *
	 * @since 11.6.0
	 *
	 * @var string
	 */
	private const NOTICE_ID = 'cfw_menu_moved_1160';

	/**
	 * Adds the notice when it applies.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function add(): void {
		$message = __( 'Appearance, Pages, Trust Badges and Local Pickup are now sections of the Checkout Editor, and your license and support are on the Dashboard. Your settings haven\'t changed, and old links still open the right place.', 'checkout-wc' );

		$message .= sprintf(
			' <a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=cfw-settings-checkout-editor' ) ),
			esc_html__( 'Open the Checkout Editor', 'checkout-wc' )
		);

		$this->maybe_add(
			self::NOTICE_ID,
			__( 'CheckoutWC\'s menu has changed', 'checkout-wc' ),
			$message,
			[
				'type'        => 'info',
				'dismissible' => true,
			]
		);
	}

	/**
	 * Shows on CheckoutWC admin pages, to people who can manage them, while the upgrade transient lasts.
	 *
	 * @since 11.6.0
	 *
	 * @return bool
	 */
	protected function should_add(): bool {
		if ( ! get_transient( self::TRANSIENT ) || ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		// The dismiss request has no page, but needs the notice to dismiss it.
		if ( $this->is_dismiss_request( self::NOTICE_ID ) ) {
			return true;
		}

		$current_page = sanitize_text_field( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return 0 === strpos( $current_page, 'cfw-settings' );
	}
}

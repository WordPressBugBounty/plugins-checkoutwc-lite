<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages\Legacy;

use Objectiv\Plugins\Checkout\Admin\Pages\AdminPagesRegistry;
use Objectiv\Plugins\Checkout\Admin\Pages\PageAbstract;

/**
 * An admin page retired in 11.6.0, brought back by the `cfw_restore_legacy_admin_pages` filter.
 *
 * These pages keep their old JavaScript extension points for add-ons that may still use them. They will be removed in
 * a later release.
 *
 * @link checkoutwc.com
 * @since 11.6.0
 * @package Objectiv\Plugins\Checkout\Admin\Pages\Legacy
 */
abstract class LegacyPageAbstract extends PageAbstract {

	/**
	 * Returns whether the retired admin pages are brought back.
	 *
	 * @since 11.6.0
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		/**
		 * Filters whether to bring back the admin pages retired in 11.6.0: Appearance, Pages, Trust Badges and Local Pickup.
		 *
		 * Their settings are in the Checkout Editor. This is for add-ons that still use those pages' JavaScript
		 * extension points, and will be removed in a later release.
		 *
		 * @since 11.6.0
		 *
		 * @param bool $restore whether to bring back the retired admin pages
		 */
		return (bool) apply_filters( 'cfw_restore_legacy_admin_pages', false );
	}

	/**
	 * Outputs a card pointing to the Checkout Editor section with the same settings.
	 *
	 * CheckoutWC screens hide WordPress .notice boxes, so this is a card like the Express Checkout one.
	 *
	 * @since 11.6.0
	 *
	 * @param string $section the Checkout Editor section to open, or empty for the editor itself
	 * @return void
	 */
	protected function output_checkout_editor_notice( string $section = '' ) {
		$editor = AdminPagesRegistry::get_optional( 'checkout_editor' );

		if ( ! $editor ) {
			return;
		}

		$url = $section ? add_query_arg( 'section', $section, $editor->get_url() ) : $editor->get_url();
		?>
		<div class="cfw-tw">
			<div class="cfw-legacy-page-editor-notice mb-6 p-4 bg-white shadow rounded-md border-l-4 border-blue-600 flex items-center gap-4">
				<p class="text-sm text-gray-700 m-0 flex-1"><?php esc_html_e( 'These settings are also in the Checkout Editor. This page will be removed in a future release.', 'checkout-wc' ); ?></p>
				<a href="<?php echo esc_url( $url ); ?>" class="whitespace-nowrap inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-500 hover:text-white"><?php esc_html_e( 'Open Checkout Editor', 'checkout-wc' ); ?></a>
			</div>
		</div>
		<?php
	}
}

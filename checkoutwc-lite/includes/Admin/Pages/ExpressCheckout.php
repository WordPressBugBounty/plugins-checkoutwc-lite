<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages;

use Objectiv\Plugins\Checkout\Managers\SettingsManager;

/**
 * Express Checkout admin options.
 *
 * The setting and the detected gateways are also in the Checkout Editor. This page is kept for now and will be
 * removed again later.
 *
 * @link checkoutwc.com
 * @since 9.0.0
 * @package Objectiv\Plugins\Checkout\Admin\Pages
 */
class ExpressCheckout extends PageAbstract {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct( __( 'Express Checkout', 'checkout-wc' ), 'cfw_manage_express_checkout', 'express-checkout' );
	}

	/**
	 * Outputs the page.
	 *
	 * @return void
	 */
	public function output() {
		$this->output_checkout_editor_notice();
		?>
		<div id="cfw-admin-pages-express-checkout"></div>
		<?php
	}

	/**
	 * Outputs the card pointing to the Checkout Editor, which has the same setting and lists the detected gateways.
	 *
	 * CheckoutWC screens hide WordPress .notice boxes, so this is a card like the Order Bumps one.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	private function output_checkout_editor_notice() {
		$editor = AdminPagesRegistry::get_optional( 'checkout_editor' );

		if ( ! $editor ) {
			return;
		}
		?>
		<div class="cfw-tw">
			<div id="cfw-express-checkout-editor-notice" class="mb-6 p-4 bg-white shadow rounded-md border-l-4 border-blue-600 flex items-center gap-4">
				<p class="text-sm text-gray-700 m-0 flex-1"><?php esc_html_e( 'You can also change this setting and see the detected gateways in the Express Checkout section of the Checkout Editor.', 'checkout-wc' ); ?></p>
				<a href="<?php echo esc_url( add_query_arg( 'section', 'express_checkout', $editor->get_url() ) ); ?>" class="whitespace-nowrap inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-500 hover:text-white"><?php esc_html_e( 'Open Checkout Editor', 'checkout-wc' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * Sets the page's script data.
	 *
	 * @return void
	 */
	public function maybe_set_script_data() {
		if ( ! $this->is_current_page() ) {
			return;
		}

		$this->set_script_data(
			[
				'settings'             => [
					'disable_express_checkout' => SettingsManager::instance()->get_setting( 'disable_express_checkout' ) === 'yes',
				],
				'woocommerce_settings' => [],
				'params'               => [
					/** This filter is documented in includes/Admin/Pages/CheckoutEditor.php */
					'gateways' => apply_filters( 'cfw_detected_gateways', [] ),
				],
				'plan'                 => $this->get_plan_data(),
			]
		);
	}
}

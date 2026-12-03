<?php
/**
 * Process One-Click Upsell Offer Payment
 *
 * AJAX handler for processing post-purchase bump payments after checkout completion.
 *
 * @package Objectiv\Plugins\Checkout\Action
 */

namespace Objectiv\Plugins\Checkout\Action;

use Objectiv\Plugins\Checkout\Features\OneClick\GatewayInterface;
use Objectiv\Plugins\Checkout\Features\OneClick\GatewayRegistry;
use Objectiv\Plugins\Checkout\Features\OneClick\OfferOrderManager;
use Objectiv\Plugins\Checkout\Features\OneClick\OrderStatusManager;
use Objectiv\Plugins\Checkout\Features\OrderBumps;
use Objectiv\Plugins\Checkout\Interfaces\BumpInterface;
use WC_Order;
use WC_Product;

/**
 * Process Offer Payment Action
 *
 * @since 10.4.0
 */
class ProcessOfferPaymentAction extends CFWAction {
	private $order_bumps_feature;

	/**
	 * Constructor
	 *
	 * @param OrderBumps $order_bumps_feature The order bumps feature class.
	 * @since 10.4.0
	 */
	public function __construct( OrderBumps $order_bumps_feature ) {
		$this->order_bumps_feature = $order_bumps_feature;
		parent::__construct( 'cfw_process_offer_payment' );
	}

	/**
	 * Execute action
	 *
	 * Processes one-click upsell payment via registered gateway.
	 *
	 * @since 10.4.0
	 * @return void
	 */
	public function action() {
		// Get and sanitize POST data
		$order_id     = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$order_key    = isset( $_POST['order_key'] ) ? sanitize_text_field( wp_unslash( $_POST['order_key'] ) ) : '';
		$bump_id      = isset( $_POST['bump_id'] ) ? absint( $_POST['bump_id'] ) : 0;
		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$qty          = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 1;
		$nonce        = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		// Verify nonce
		if ( ! wp_verify_nonce( $nonce, 'cfw_process_offer_' . $bump_id ) ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'Security verification failed.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Validate order
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'Invalid order.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Verify order key
		if ( $order->get_order_key() !== $order_key ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'Invalid order key.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Check order status - prevent processing on invalid statuses
		if ( in_array( $order->get_status(), OrderBumps::OFFER_BLOCKED_STATUSES, true ) ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'This order cannot accept offers.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Get payment method
		$payment_method = $order->get_payment_method();
		if ( empty( $payment_method ) ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'No payment method found.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Check if gateway supported
		$registry = GatewayRegistry::instance();
		if ( ! $registry->is_gateway_supported( $payment_method ) ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'Payment gateway does not support one-click upsells.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Load gateway
		$gateway = $registry->load_gateway( $payment_method );
		if ( ! $gateway ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'Failed to load payment gateway.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Get product
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'Invalid product.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Get the bump to calculate the correct offer price
		$bump = \Objectiv\Plugins\Checkout\Factories\BumpFactory::get( $bump_id );
		if ( ! $bump ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'Invalid bump offer.', 'checkout-wc' ),
				]
			);
			return;
		}

		if ( ! $this->is_offer_request_valid( $bump, $order_id, $product_id, $variation_id, $qty ) ) {
			$this->out(
				[
					'success' => false,
					'message' => __( 'Invalid bump offer.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Use bump's existing price calculation method
		// Using 'view' context to ensure sale prices are applied before bump discount
		$offer_price = $bump->get_price( 'view', $variation_id );

		// Handle tax calculations
		$tax_enabled = get_option( 'woocommerce_calc_taxes' );

		// Default prices (no tax scenario)
		$price_for_gateway = $offer_price;
		$price_for_args    = $offer_price;

		if ( 'yes' === $tax_enabled && $product ) {
			if ( wc_prices_include_tax() ) {
				// Prices INCLUDE tax in store settings
				// $offer_price already includes tax (e.g., $3.00 with tax included)
				$price_excluding_tax = wc_get_price_excluding_tax( $product, [ 'price' => $offer_price ] );

				// For gateway: charge full amount with tax included
				$price_for_gateway = $offer_price; // e.g., $3.00 (tax included)

				// For order args: use tax-exclusive price so WC can calculate tax
				$price_for_args = $price_excluding_tax; // e.g., ~$2.61

			} else {
				// Prices EXCLUDE tax in store settings
				// $offer_price doesn't include tax (e.g., $3.00 without tax)
				$price_including_tax = wc_get_price_including_tax( $product, [ 'price' => $offer_price ] );

				// For gateway: charge amount including tax
				$price_for_gateway = $price_including_tax; // e.g., $3.15 ($3.00 + tax)

				// For order args: use tax-exclusive price
				$price_for_args = $offer_price; // e.g., $3.00
			}
		}

		// Build product data array (CartFlows format)
		$product_data = [
			'id'           => $product_id,
			'variation_id' => $variation_id,
			'qty'          => $qty,
			'price'        => $price_for_gateway, // Tax-inclusive price for payment gateway
			'name'         => $product->get_name(),
			'step_id'      => $bump_id,
			'bump_id'      => $bump_id, // woo-stripe-payment gateway expects this key
			'action'       => 'cfw_offer_accepted',
			'shipping_fee' => 0,
			'args'         => [
				'subtotal' => $price_for_args * $qty, // Tax-exclusive for order line item
				'total'    => $price_for_args * $qty, // Tax-exclusive for order line item
			],
		];

		// Debug logging for tax calculations
		cfw_debug_log( 'Offer Tax Calculation:' );
		cfw_debug_log( '- Base offer price: ' . $offer_price );
		cfw_debug_log( '- Tax enabled: ' . $tax_enabled );
		cfw_debug_log( '- Prices include tax: ' . ( wc_prices_include_tax() ? 'yes' : 'no' ) );
		cfw_debug_log( '- Gateway price (tax-inclusive): ' . $price_for_gateway );
		cfw_debug_log( '- Order args price (tax-exclusive): ' . $price_for_args );
		cfw_debug_log( '- Product data: ' . var_export( $product_data, true ) );

		/**
		 * Filter offer product data before payment processing
		 *
		 * @since 10.4.0
		 *
		 * @param array     $product_data Product data array.
		 * @param WC_Order $order Parent order.
		 */
		$product_data = apply_filters( 'cfw_offer_product_data', $product_data, $order );

		// Process payment via gateway
		$is_successful = $gateway->process_offer_payment( $order, $product_data );

		// Handle payment failure early
		if ( ! $is_successful ) {
			/**
			 * Fires when offer payment failed
			 *
			 * @since 10.4.0
			 *
			 * @param WC_Order                                             $order Parent order.
			 * @param array                                                 $product_data Product data.
			 * @param GatewayInterface $gateway Gateway instance.
			 */
			do_action( 'cfw_offer_payment_failed', $order, $product_data, $gateway );

			$this->out(
				[
					'success' => false,
					'message' => __( 'Payment failed. Please try again.', 'checkout-wc' ),
				]
			);
			return;
		}

		// Payment successful - Add offer to order
		$result = OfferOrderManager::instance()->add_offer_to_order( $order, $product_data );

		if ( false === $result ) {
			/**
			 * Fires when offer payment succeeded but order update failed
			 *
			 * @since 10.4.0
			 *
			 * @param WC_Order $order Parent order.
			 * @param array     $product_data Product data.
			 */
			do_action( 'cfw_offer_payment_succeeded_order_update_failed', $order, $product_data );

			$this->out(
				[
					'success' => false,
					'message' => __( 'Payment successful but failed to update order.', 'checkout-wc' ),
				]
			);
			return;
		}

		/**
		 * Fires after successful offer acceptance
		 *
		 * @since 10.4.0
		 *
		 * @param WC_Order $order Parent order.
		 * @param array     $product_data Product data.
		 */
		do_action( 'cfw_offer_accepted', $order, $product_data );

		// Mark bump as accepted using the OrderBumps method
		$this->order_bumps_feature->mark_bump_handled( $bump_id, 'accepted' );

		// Re-evaluate bumps
		$this->order_bumps_feature->update_pending_bumps( $order );

		// Complete the offer session if no more offers remain
		$next_bump = $this->order_bumps_feature->get_next_pending_bump();

		if ( ! $next_bump && $order && $order->get_status() === 'cfw-pending-offer' ) {
			OrderStatusManager::instance()->complete_offer_session( $order_id );
		}

		$this->out(
			[
				'success' => true,
				'message' => __( 'Offer accepted successfully.', 'checkout-wc' ),
				'reload'  => true, // Signal page reload to show next bump or updated order
			]
		);
	}

	/**
	 * Whether the request is for the offer this bump showed the order, so nothing else gets the offer price.
	 *
	 * @since 11.5.2
	 *
	 * @param BumpInterface $bump The bump being accepted.
	 * @param int           $order_id The order the offer was shown on.
	 * @param int           $product_id The requested product ID.
	 * @param int           $variation_id The requested variation ID.
	 * @param int           $qty The requested quantity.
	 * @return bool
	 */
	private function is_offer_request_valid( BumpInterface $bump, int $order_id, int $product_id, int $variation_id, int $qty ): bool {
		if ( ! $bump->is_published() || ! $this->is_pending_offer( $bump->get_id(), $order_id ) ) {
			return false;
		}

		$offer_product = $bump->get_offer_product();

		if ( ! $offer_product instanceof WC_Product ) {
			return false;
		}

		$offer_id = $offer_product->get_id();

		if ( $bump->offers_fixed_variation() ) {
			// The offer form posts the variation as the product; also accept it split into parent and variation.
			$purchased_product = $offer_product;
			$is_offer_product  = ( $offer_id === $product_id && 0 === $variation_id ) || ( $offer_product->get_parent_id() === $product_id && $offer_id === $variation_id );
		} elseif ( $offer_product->is_type( 'variable' ) ) {
			$purchased_product = $variation_id > 0 ? wc_get_product( $variation_id ) : null;
			$is_offer_product  = $offer_id === $product_id && $purchased_product instanceof WC_Product && $purchased_product->get_parent_id() === $offer_id;
		} else {
			$purchased_product = $offer_product;
			$is_offer_product  = $offer_id === $product_id && 0 === $variation_id;
		}

		if ( ! $is_offer_product ) {
			return false;
		}

		$max_qty = $purchased_product->get_max_purchase_quantity();

		return $qty >= 1 && ( $max_qty < 0 || $qty <= $max_qty );
	}

	/**
	 * Whether the bump is still pending in this order's post-purchase session.
	 *
	 * @since 11.5.2
	 *
	 * @param int $bump_id The bump ID.
	 * @param int $order_id The order ID.
	 * @return bool
	 */
	private function is_pending_offer( int $bump_id, int $order_id ): bool {
		$session_data = isset( WC()->session ) ? WC()->session->get( 'cfw_post_purchase_data' ) : null;

		if ( empty( $session_data['pending_bumps'] ) || (int) ( $session_data['order_id'] ?? 0 ) !== $order_id ) {
			return false;
		}

		return in_array( $bump_id, array_map( 'intval', $session_data['pending_bumps'] ), true ) && ! isset( $session_data['handled_bumps'][ $bump_id ] );
	}
}

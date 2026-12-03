<?php

namespace Objectiv\Plugins\Checkout\Compatibility\Plugins;

use Objectiv\Plugins\Checkout\Compatibility\CompatibilityAbstract;
use Objectiv\Plugins\Checkout\Managers\SettingsManager;

class WooCommerceSubscriptions extends CompatibilityAbstract {
	public function is_available(): bool {
		return class_exists( '\\WC_Subscriptions_Cart' );
	}

	public function pre_init() {
		add_filter( 'cfw_is_checkout_pay_page', [ $this, 'disable_cfw_for_change_payment_request' ], 10, 1 );
		add_filter( 'cfw_is_checkout_pay_page', [ $this, 'disable_cfw_for_renewal_payment' ], 10, 1 );
		add_filter( 'cfw_available_variations', [ $this, 'allow_variation_changes_for_subscription_limits' ], 10, 3 );
	}

	public function run_immediately() {
		add_filter( 'cfw_show_shipping_tab', [ $this, 'maybe_hide_shipping_tab' ] );
	}

	public function run() {
		add_filter( 'woocommerce_checkout_registration_required', [ $this, 'override_registration_required' ], 10, 1 );
	}

	/**
	 * Runs on wp_loaded, before WooCommerce handles an add to cart.
	 *
	 * @since 11.5.0
	 *
	 * @return void
	 */
	public function run_on_wp_loaded() {
		$this->maybe_copy_switch_fields_to_query();
	}

	/**
	 * Keep a subscription switch when the product form is added to cart over AJAX.
	 *
	 * Subscriptions posts the switch details as hidden form fields, but some of its checks (such as the
	 * subscription limit) only read them from the URL. Our AJAX add to cart posts the form to
	 * ?wc-ajax=cfw_add_to_cart, so copy them over before WooCommerce handles the add to cart.
	 *
	 * @since 11.5.0
	 *
	 * @return void
	 */
	public function maybe_copy_switch_fields_to_query() {
		// phpcs:disable WordPress.Security.NonceVerification -- Subscriptions verifies _wcsnonce itself.
		if ( 'cfw_add_to_cart' !== sanitize_text_field( wp_unslash( $_GET['wc-ajax'] ?? '' ) ) || empty( $_POST['switch-subscription'] ) ) {
			return;
		}

		foreach ( [ 'switch-subscription', 'item', '_wcsnonce' ] as $key ) {
			if ( isset( $_POST[ $key ] ) && ! isset( $_GET[ $key ] ) ) {
				$_GET[ $key ] = wc_clean( wp_unslash( $_POST[ $key ] ) );
			}
		}
		// phpcs:enable
	}

	public function maybe_hide_shipping_tab( $show_shipping_tab ) {
		if ( ! $show_shipping_tab ) {
			return $show_shipping_tab;
		}

		$cart_contents = WC()->cart->get_cart_contents();

		// Remove any items from the cart array that are non-qualifying subscriptions
		foreach ( $cart_contents as $i => $cart_item ) {
			if ( \WC_Subscriptions_Product::get_trial_length( $cart_item['data'] ) > 0 ) {
				unset( $cart_contents[ $i ] );
			}
		}

		// If the cart is now empty, we should hide the shipping tab
		if ( count( $cart_contents ) === 0 ) {
			return false;
		}

		return $show_shipping_tab;
	}

	public function disable_cfw_for_change_payment_request( $result ) {
		if ( ! empty( $_GET['change_payment_method'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}

		return $result;
	}

	/**
	 * Leave pending and failed renewal order payments to Subscriptions.
	 *
	 * Subscriptions turns these pay links into a renewal cart on template_redirect, which our Order Pay page would preempt.
	 * Mirrors the order checks in WCS_Cart_Renewal::maybe_setup_cart().
	 *
	 * @internal
	 *
	 * @since 11.5.2
	 *
	 * @param bool $result Whether this is a CheckoutWC Order Pay page.
	 * @return bool
	 */
	public function disable_cfw_for_renewal_payment( $result ) {
		if ( false === $result || ! function_exists( 'wcs_order_contains_renewal' ) ) {
			return $result;
		}

		$order_id = absint( get_query_var( 'order-pay' ) );
		$order    = $order_id ? wc_get_order( $order_id ) : false;

		if ( $order instanceof \WC_Order && $order->has_status( [ 'pending', 'failed' ] ) && wcs_order_contains_renewal( $order ) ) {
			return false;
		}

		return $result;
	}

	public function override_registration_required( $result ) {
		if ( \WC_Subscriptions_Cart::cart_contains_subscription() && ! is_user_logged_in() ) {
			$result = true;
		}

		return $result;
	}

	/**
	 * Allow changes when editing variable subscription cart items, even when subscription limits would normally prevent it.
	 *
	 * For subscription products with "Limit subscription" set to "Limit to one active subscription"
	 * or "Limit to one of any status", WooCommerce Subscriptions marks variations as not purchasable
	 * when there's already a subscription product in the cart for the same parent product. This
	 * prevents customers from adding multiple subscriptions, which is correct behavior.
	 *
	 * However, when editing an existing cart item variation, we're not adding a new subscription -
	 * we're changing which variation of the existing subscription cart item should be used. In this
	 * context, the subscription limit check incorrectly blocks valid variation changes.
	 *
	 * This fix only applies to subscription products with subscription limits set (not "no").
	 * It overrides the purchasable status for all variations to allow variation changes when
	 * editing existing cart items. Other restrictions (out of stock, etc.) are still enforced
	 * by WooCommerce's validation.
	 *
	 * @param array $available_variations Array of available variations.
	 * @param \WC_Product_Variable $variable_product The variable product object.
	 * @param array $cart_item The cart item being edited, if any. Empty array if not editing.
	 * @return array Modified array of available variations.
	 */
	public function allow_variation_changes_for_subscription_limits( $available_variations, $variable_product, $cart_item ) {
		// Only filter if cart editing and variation changes are enabled in CheckoutWC settings.
		if ( SettingsManager::instance()->get_setting( 'enable_cart_editing' ) !== 'yes'
			|| SettingsManager::instance()->get_setting( 'allow_checkout_cart_item_variation_changes' ) !== 'yes' ) {
			return $available_variations;
		}

		// Check cart item has required data set.
		if ( ! isset( $_GET['key'] ) || empty( $cart_item ) || ! is_array( $cart_item ) || ! isset( $cart_item['variation_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $available_variations;
		}

		// Check if this is a subscription product with subscription limits set.
		$has_subscription_limits = false;
		if ( class_exists( '\WC_Subscriptions_Product' ) && \WC_Subscriptions_Product::is_subscription( $variable_product ) ) {
			$subscription_limit = $variable_product->get_meta( '_subscription_limit' );
			// Only apply if subscription limit is set (not "no" or empty).
			$has_subscription_limits = ! empty( $subscription_limit ) && 'no' !== $subscription_limit;
		}

		// Only override purchasable status for subscription products with limits set.
		if ( ! $has_subscription_limits ) {
			return $available_variations;
		}

		// Override purchasable status for all variations to allow variation changes.
		// This fixes the issue where subscription limits incorrectly block valid variation changes
		// when editing existing cart items. Other restrictions (out of stock, etc.) are still
		// enforced by WooCommerce's validation. If the customer has an existing subscription for this
		// product, they can't add it to cart before getting to checkout for this override to take effect.
		foreach ( $available_variations as $key => $variation ) {
			$available_variations[ $key ]['is_purchasable'] = true;
			$available_variations[ $key ]['purchasable']    = true;
		}

		return $available_variations;
	}
}

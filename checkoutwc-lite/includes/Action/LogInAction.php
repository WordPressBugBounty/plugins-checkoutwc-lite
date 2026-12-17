<?php

namespace Objectiv\Plugins\Checkout\Action;

/**
 * Class LogInAction
 *
 * @link checkoutwc.com
 * @since 1.0.0
 * @package Objectiv\Plugins\Checkout\Action
 */
class LogInAction extends CFWAction {
	/**
	 * Registers the login request.
	 */
	public function __construct() {
		parent::__construct( 'login' );
	}

	/**
	 * Checks login-protection plugins, then signs the shopper in.
	 *
	 * @return void
	 */
	public function action() {
		// The password stays slashed, as wp_signon() and WooCommerce's login pass it: stored hashes match the slashed value, and sanitizing would alter characters such as %41.
		$info                  = [];
		$info['user_login']    = trim( sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$info['user_password'] = $_POST['password'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		$info['remember']      = true;

		$alt_message = __( 'There was an error logging in. Please check your credentials and try again.', 'checkout-wc' );

		$validation_error = new \WP_Error();

		/**
		 * Filters validation error (empty by default)
		 *
		 * Runs before signing in, as in WooCommerce's own login, so a login-protection plugin can reject the attempt before any auth cookie is set.
		 *
		 * @since 3.0.0
		 *
		 * @param \WP_Error The error object
		 * @param string $user_login User login
		 * @param string $user_password User password
		 */
		$validation_error = cfw_apply_filters( 'woocommerce_process_login_errors', $validation_error, $info['user_login'], $info['user_password'] );

		$out = [];

		if ( $validation_error->get_error_code() ) {
			$out['logged_in'] = false;

			/**
			 * Filters failed login error message
			 *
			 * @since 3.0.0
			 *
			 * @param string $error The error message
			 */
			$out['message'] = apply_filters( 'cfw_failed_login_error_message', $validation_error->get_error_message() );

			$this->out( $out );
			return;
		}

		$user = wp_signon( $info, is_ssl() );

		if ( is_wp_error( $user ) ) {
			$out['logged_in'] = false;

			/**
			 * Filters failed login error message
			 *
			 * @since 3.0.0
			 *
			 * @param string $error The error message
			 */
			$out['message'] = apply_filters( 'cfw_failed_login_error_message', ( $user->get_error_message() ) ? $user->get_error_message() : $alt_message );
		} else {
			$out['logged_in'] = true;
			$out['message']   = 'Login successful';
		}

		$this->out( $out );
	}
}

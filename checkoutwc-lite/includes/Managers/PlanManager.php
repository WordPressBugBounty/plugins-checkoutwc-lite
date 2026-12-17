<?php

namespace Objectiv\Plugins\Checkout\Managers;

use Objectiv\Plugins\Checkout\Admin\UpgradeUrl;

/**
 * Determine whether the user has the right plan for a feature
 *
 * @link checkoutwc.com
 * @since 5.0.0
 * @package Objectiv\Plugins\Checkout\Managers
 */
class PlanManager {
	const PLAN_HIERARCHY = [
		'basic'  => 1,
		'plus'   => 2,
		'pro'    => 3,
		'agency' => 4,
	];

	/** @var string lock audience: CheckoutWC Lite */
	private const LOCK_AUDIENCE_LITE = 'lite';

	/** @var string lock audience: the paid build without a working license */
	private const LOCK_AUDIENCE_LICENSE = 'license';

	/** @var string lock audience: a legacy Basic or Plus license */
	private const LOCK_AUDIENCE_LEGACY = 'legacy';

	protected static $plan_lookup = [];

	/**
	 * Does the user have the required plan?
	 *
	 * @param string $required_plan The required plan. Defaults to 'basic'.
	 *
	 * @return bool
	 */
	public static function has_premium_plan_or_higher( string $required_plan = 'basic' ): bool {
		$minimum_required_plan_level = self::PLAN_HIERARCHY[ $required_plan ];
		$user_plan_level             = self::get_user_plan_level();

		if ( $user_plan_level < $minimum_required_plan_level ) {
			return false;
		}

		return true;
	}

	/**
	 * Determines whether the license unlocks the given plan on admin screens.
	 *
	 * Use for admin locks and upsells only, never to gate storefront features.
	 *
	 * @since 11.4.1
	 *
	 * @param string $required_plan The required plan.
	 * @return bool
	 */
	public static function has_admin_plan_or_higher( string $required_plan = 'basic' ): bool {
		return self::get_admin_plan_level() >= self::PLAN_HIERARCHY[ $required_plan ];
	}

	/**
	 * Returns an English formatted list of plans
	 *
	 * Examples:
	 * - X or Y
	 * - X, Y, or Z
	 *
	 * @param array $array_of_strings Array of strings to join.
	 * @return string
	 */
	public static function get_formatted_english_list( array $array_of_strings ): string {
		if ( count( $array_of_strings ) <= 2 ) {
			return join( ' or ', $array_of_strings );
		}

		return implode( ', ', array_slice( $array_of_strings, 0, -1 ) ) . ', or ' . end( $array_of_strings );
	}

	/**
	 * Returns the locked-feature message for a feature that needs the given plan, or an empty string if the license already unlocks it.
	 *
	 * The message never names a plan: checkoutwc.com sells one plan with every feature, so plan levels are only used for gating.
	 *
	 * @since 11.5.0
	 *
	 * @param string $minimum_plan
	 *
	 * @return string
	 */
	public static function get_required_plan_message_html( string $minimum_plan = 'basic' ): string {
		$minimum_level = self::PLAN_HIERARCHY[ $minimum_plan ] ?? 0;

		if ( ! $minimum_level || self::get_admin_plan_level() >= $minimum_level ) {
			return '';
		}

		switch ( self::get_lock_audience() ) {
			case self::LOCK_AUDIENCE_LICENSE:
				return __( 'Enter or renew your license key to turn this on.', 'checkout-wc' );
			case self::LOCK_AUDIENCE_LEGACY:
				return __( 'Available on current CheckoutWC plans.', 'checkout-wc' );
			default:
				return __( 'Available with CheckoutWC Premium.', 'checkout-wc' );
		}
	}

	/**
	 * Returns the short label for a locked feature, such as "Premium Required".
	 *
	 * @since 11.6.0
	 *
	 * @return string
	 */
	public static function get_lock_label(): string {
		switch ( self::get_lock_audience() ) {
			case self::LOCK_AUDIENCE_LICENSE:
				return __( 'License Required', 'checkout-wc' );
			case self::LOCK_AUDIENCE_LEGACY:
				return __( 'Upgrade Required', 'checkout-wc' );
			default:
				return __( 'Premium Required', 'checkout-wc' );
		}
	}

	/**
	 * Returns the button for a locked feature: where it leads, and whether it opens checkoutwc.com in a new tab.
	 *
	 * @since 11.6.0
	 *
	 * @param string $placement where the button sits, for the UTM tag
	 *
	 * @return array{label: string, url: string, new_tab: bool}
	 */
	public static function get_lock_action( string $placement ): array {
		switch ( self::get_lock_audience() ) {
			case self::LOCK_AUDIENCE_LICENSE:
				return [
					'label'   => __( 'Manage License', 'checkout-wc' ),
					'url'     => self::get_license_url(),
					'new_tab' => false,
				];
			case self::LOCK_AUDIENCE_LEGACY:
				return [
					'label'   => __( 'Upgrade Your Plan', 'checkout-wc' ),
					'url'     => UpgradeUrl::get( $placement, UpgradeUrl::ACCOUNT_URL ),
					'new_tab' => true,
				];
			default:
				return [
					'label'   => __( 'Upgrade to Premium', 'checkout-wc' ),
					'url'     => UpgradeUrl::get( $placement ),
					'new_tab' => true,
				];
		}
	}

	/**
	 * Determines whether a paid build is missing a working license, so locks point to the license instead of an upgrade.
	 *
	 * @since 11.6.0
	 *
	 * @return bool
	 */
	public static function is_license_needed(): bool {
		return self::LOCK_AUDIENCE_LICENSE === self::get_lock_audience();
	}

	/**
	 * Returns the URL of the Dashboard's Your plan card, where the license key is managed.
	 *
	 * @since 11.6.0
	 *
	 * @return string
	 */
	public static function get_license_url(): string {
		return admin_url( 'admin.php?page=cfw-settings#license' );
	}

	/**
	 * Returns who a lock speaks to: Lite, a paid build without a working license, or a legacy plan below the feature's level.
	 *
	 * @return string one of the LOCK_AUDIENCE_* constants
	 */
	private static function get_lock_audience(): string {
		if ( 0 < self::get_admin_plan_level() ) {
			return self::LOCK_AUDIENCE_LEGACY;
		}

		return UpgradeUrl::is_paid_build() ? self::LOCK_AUDIENCE_LICENSE : self::LOCK_AUDIENCE_LITE;
	}

	/**
	 * Get English list of required plans
	 *
	 * @deprecated 11.5.0 Use get_required_plan_message_html(), which doesn't name plans.
	 *
	 * @param string $minimum_plan The minimum plan required.
	 *
	 * @return string
	 */
	public static function get_english_list_of_required_plans_html( string $minimum_plan = 'basic' ): string {
		// Get the hierarchy and starting level
		$minimum_level   = self::PLAN_HIERARCHY[ $minimum_plan ] ?? 0;
		$user_plan_level = self::get_admin_plan_level();

		if ( $user_plan_level > $minimum_level ) {
			return '';
		}

		if ( ! $minimum_level ) {
			return '';
		}

		// Filter plans to include only the required and higher levels
		$filtered_plans = array_filter(
			self::PLAN_HIERARCHY,
			function ( $level ) use ( $minimum_level, $user_plan_level ) {
				return $level >= $minimum_level && $user_plan_level <= $level;
			}
		);

		// Get the plan names, ucfirst each, and format as <strong>
		$plans = array_map(
			function ( $plan ) {
				return '<strong>' . ucfirst( $plan ) . '</strong>';
			},
			array_keys( $filtered_plans )
		);

		// Return formatted English list
		return self::get_formatted_english_list( $plans );
	}

	/**
	 * Gets the plan level that gates features, which requires a license activated on this site.
	 *
	 * @return int
	 */
	public static function get_user_plan_level(): int {
		if ( ! UpdatesManager::instance()->is_license_valid() ) {
			return 0;
		}

		return self::get_license_plan_level();
	}

	/**
	 * Gets the plan level for admin screens.
	 *
	 * A real license that isn't activated on this site still unlocks settings, so merchants can configure before activating.
	 *
	 * @since 11.4.1
	 *
	 * @return int
	 */
	public static function get_admin_plan_level(): int {
		if ( ! UpdatesManager::instance()->is_license_good() ) {
			return 0;
		}

		return self::get_license_plan_level();
	}

	/**
	 * Can access feature?
	 *
	 * @param string $setting_key The setting key to check.
	 * @param string $required_plan The minimum plan required.
	 *
	 * @return bool
	 */
	public static function can_access_feature( string $setting_key, string $required_plan = 'basic' ): bool {
		if ( ! self::has_premium_plan_or_higher( $required_plan ) ) {
			return false;
		}

		$value = SettingsManager::instance()->get_setting( $setting_key );

		return 'yes' === $value || 'enabled' === $value;
	}

	public static function get_plan_lookup(): array {
		if ( ! empty( self::$plan_lookup ) ) {
			return self::$plan_lookup;
		}

		$plan_ids = defined( 'CFW_PREMIUM_PLAN_IDS' ) ? CFW_PREMIUM_PLAN_IDS : [];

		foreach ( $plan_ids as $plan => $ids ) {
			foreach ( $ids as $id ) {
				self::$plan_lookup[ $id ] = $plan;
			}
		}

		return self::$plan_lookup;
	}

	/**
	 * Gets the plan level of the license's price ID.
	 *
	 * @since 11.4.1
	 *
	 * @return int
	 */
	private static function get_license_plan_level(): int {
		$plan_lookup = self::get_plan_lookup();
		$price_id    = UpdatesManager::instance()->get_license_price_id();

		return isset( $plan_lookup[ $price_id ] ) ? self::PLAN_HIERARCHY[ $plan_lookup[ $price_id ] ] : 0;
	}
}

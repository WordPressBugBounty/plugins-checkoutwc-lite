<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages;

use Objectiv\Plugins\Checkout\Admin\DesignSettings;

/**
 * The old Appearance address. Its settings are in the Checkout Editor now.
 *
 * Still registered as `appearance` so code that links to it lands in the editor.
 *
 * @link checkoutwc.com
 * @since 5.0.0
 * @package Objectiv\Plugins\Checkout\Admin\Pages
 */
class Appearance extends PageAbstract {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct( __( 'Appearance', 'checkout-wc' ), 'cfw_manage_appearance', 'appearance' );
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
	 * Sends a visit to the old address, from either tab, to the Checkout Editor.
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
	 * @return void
	 */
	public function output() {}

	/**
	 * Returns the colour settings for a template.
	 *
	 * @deprecated 11.6.0 Use DesignSettings::get_theme_color_settings().
	 *
	 * @param string|null $template_slug the template whose supports to use, or null for the active template
	 *
	 * @return array
	 */
	public static function get_theme_color_settings( $template_slug = null ): array {
		_deprecated_function( __METHOD__, '11.6.0', DesignSettings::class . '::get_theme_color_settings()' );

		return DesignSettings::get_theme_color_settings( $template_slug );
	}

	/**
	 * Returns each colour setting's default for a template.
	 *
	 * @deprecated 11.6.0 Use DesignSettings::get_theme_color_settings_defaults().
	 *
	 * @param string|null $template_slug the template whose defaults to use, or null for the active template
	 *
	 * @return array
	 */
	public static function get_theme_color_settings_defaults( $template_slug = null ): array {
		_deprecated_function( __METHOD__, '11.6.0', DesignSettings::class . '::get_theme_color_settings_defaults()' );

		return DesignSettings::get_theme_color_settings_defaults( $template_slug );
	}

	/**
	 * Returns the font options.
	 *
	 * @deprecated 11.6.0 Use DesignSettings::get_font_settings().
	 *
	 * @return array
	 */
	public function get_font_settings(): array {
		_deprecated_function( __METHOD__, '11.6.0', DesignSettings::class . '::get_font_settings()' );

		return DesignSettings::get_font_settings();
	}
}

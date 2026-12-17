<?php

declare( strict_types = 1 );

namespace Objectiv\Plugins\Checkout\Admin;

use Objectiv\Plugins\Checkout\Model\Template;

/**
 * The template colour and font options the Checkout Editor offers. They moved here from the retired Appearance page.
 *
 * @since 11.6.0
 */
final class DesignSettings {

	/**
	 * Returns the colour settings for a template, grouped by section.
	 *
	 * @since 11.6.0
	 *
	 * @param string|null $template_slug the template whose supports to use, or null for the active template
	 *
	 * @return array<string, array{title: string, settings: array<string, string>}>
	 */
	public static function get_theme_color_settings( ?string $template_slug = null ): array {
		$active_template = null !== $template_slug ? new Template( $template_slug ) : cfw_get_active_template( true );
		$color_settings  = [];

		// Body
		$color_settings['body'] = [
			'title'    => __( 'Body', 'checkout-wc' ),
			'settings' => [],
		];

		$color_settings['body']['settings']['body_background_color'] = __( 'Background', 'checkout-wc' );
		$color_settings['body']['settings']['body_text_color']       = __( 'Text', 'checkout-wc' );
		$color_settings['body']['settings']['link_color']            = __( 'Link', 'checkout-wc' );

		// Header
		$color_settings['header'] = [
			'title'    => __( 'Header', 'checkout-wc' ),
			'settings' => [],
		];

		if ( $active_template->supports( 'header-background' ) ) {
			$color_settings['header']['settings']['header_background_color'] = __( 'Background', 'checkout-wc' );
		}

		$color_settings['header']['settings']['header_text_color'] = __( 'Text', 'checkout-wc' );

		// Footer
		$color_settings['footer'] = [
			'title'    => __( 'Footer', 'checkout-wc' ),
			'settings' => [],
		];

		if ( $active_template->supports( 'footer-background' ) ) {
			$color_settings['footer']['settings']['footer_background_color'] = __( 'Background', 'checkout-wc' );
		}

		$color_settings['footer']['settings']['footer_color'] = __( 'Text', 'checkout-wc' );

		// Cart Summary
		$color_settings['cart_summary'] = [
			'title'    => __( 'Cart Summary', 'checkout-wc' ),
			'settings' => [],
		];

		if ( $active_template->supports( 'summary-background' ) ) {
			$color_settings['cart_summary']['settings']['summary_background_color'] = __( 'Background', 'checkout-wc' );
			$color_settings['cart_summary']['settings']['summary_text_color']       = __( 'Text', 'checkout-wc' );
		}

		$color_settings['cart_summary']['settings']['summary_link_color'] = __( 'Link', 'checkout-wc' );

		$color_settings['cart_summary']['settings']['summary_mobile_background_color'] = __( 'Mobile Background', 'checkout-wc' );

		$color_settings['cart_summary']['settings']['cart_item_quantity_color']      = __( 'Quantity Bubble Background', 'checkout-wc' );
		$color_settings['cart_summary']['settings']['cart_item_quantity_text_color'] = __( 'Quantity Bubble Text', 'checkout-wc' );

		// Breadcrumbs
		$color_settings['breadcrumbs'] = [
			'title'    => __( 'Breadcrumbs', 'checkout-wc' ),
			'settings' => [],
		];

		if ( $active_template->supports( 'breadcrumb-colors' ) ) {
			$color_settings['breadcrumbs']['settings']['breadcrumb_completed_text_color']   = __( 'Completed Text', 'checkout-wc' );
			$color_settings['breadcrumbs']['settings']['breadcrumb_current_text_color']     = __( 'Current Text', 'checkout-wc' );
			$color_settings['breadcrumbs']['settings']['breadcrumb_next_text_color']        = __( 'Next Text', 'checkout-wc' );
			$color_settings['breadcrumbs']['settings']['breadcrumb_completed_accent_color'] = __( 'Completed Accent', 'checkout-wc' );
			$color_settings['breadcrumbs']['settings']['breadcrumb_current_accent_color']   = __( 'Current Accent', 'checkout-wc' );
			$color_settings['breadcrumbs']['settings']['breadcrumb_next_accent_color']      = __( 'Next Accent', 'checkout-wc' );
		}

		$color_settings['buttons'] = [
			'title'    => __( 'Buttons', 'checkout-wc' ),
			'settings' => [],
		];

		// Buttons
		$color_settings['buttons']['settings']['button_color']                 = __( 'Primary Background', 'checkout-wc' );
		$color_settings['buttons']['settings']['button_text_color']            = __( 'Primary Text', 'checkout-wc' );
		$color_settings['buttons']['settings']['button_hover_color']           = __( 'Primary Background Hover', 'checkout-wc' );
		$color_settings['buttons']['settings']['button_text_hover_color']      = __( 'Primary Text Hover', 'checkout-wc' );
		$color_settings['buttons']['settings']['secondary_button_color']       = __( 'Secondary Background', 'checkout-wc' );
		$color_settings['buttons']['settings']['secondary_button_text_color']  = __( 'Secondary Text', 'checkout-wc' );
		$color_settings['buttons']['settings']['secondary_button_hover_color'] = __( 'Secondary Background Hover', 'checkout-wc' );
		$color_settings['buttons']['settings']['secondary_button_text_hover_color'] = __( 'Secondary Text Hover', 'checkout-wc' );

		// Theme Specific Colors
		$color_settings['active_theme_colors'] = [
			'title'    => __( 'Theme Specific Colors', 'checkout-wc' ),
			/**
			 * Filters the active theme colors settings.
			 *
			 * @param array    $color_settings The active theme colors settings.
			 * @param Template $active_template The template these settings are being built for.
			 * @since 5.1.0
			 * @since 11.2.0 Added the $active_template parameter so callbacks can scope settings to their own template.
			 */
			'settings' => apply_filters( 'cfw_active_theme_color_settings', [], $active_template ),
		];

		/**
		 * Filters the theme color settings.
		 *
		 * @param array $color_settings The theme color settings.
		 * @since 5.1.0
		 */
		return apply_filters( 'cfw_theme_color_settings', $color_settings );
	}

	/**
	 * Returns each colour setting's default for a template.
	 *
	 * @since 11.6.0
	 *
	 * @param string|null $template_slug the template whose defaults to use, or null for the active template
	 *
	 * @return array<string, mixed> defaults keyed by setting
	 */
	public static function get_theme_color_settings_defaults( ?string $template_slug = null ): array {
		$template = null !== $template_slug ? new Template( $template_slug ) : cfw_get_active_template( true );
		$defaults = [];

		foreach ( self::get_theme_color_settings( $template_slug ) as $color_setting_section ) {
			foreach ( $color_setting_section['settings'] as $key => $label ) {
				$defaults[ $key ] = $template->get_default_setting( $key );
			}
		}

		return $defaults;
	}

	/**
	 * Returns the font options: Inter, the system font stack, then Google Fonts by popularity.
	 *
	 * @since 11.6.0
	 *
	 * @return array<string, string> labels keyed by font family
	 */
	public static function get_font_settings(): array {
		$font_settings['inter-cfw']         = __( 'Inter (default)', 'checkout-wc' );
		$font_settings['System Font Stack'] = __( 'System Font Stack (fastest)', 'checkout-wc' );

		foreach ( self::get_fonts_list() as $font ) {
			$font_settings[ $font->family ] = $font->family;
		}

		return $font_settings;
	}

	/**
	 * Returns the Google Fonts list, cached for 30 days, without Inter (it's bundled).
	 *
	 * @since 11.6.0
	 *
	 * @return array<int, object> font objects with a `family` property
	 */
	private static function get_fonts_list(): array {
		$cfw_google_fonts_list = get_transient( 'cfw_google_font_list' );

		if ( empty( $cfw_google_fonts_list ) ) {
			$cfw_google_fonts_list = wp_remote_get( 'https://www.googleapis.com/webfonts/v1/webfonts?key=AIzaSyAkSLrj88M_Y-rFfjRI2vgIzjIZ0N1fynE&sort=popularity' );
			$cfw_google_fonts_list = json_decode( wp_remote_retrieve_body( $cfw_google_fonts_list ) );

			set_transient( 'cfw_google_font_list', $cfw_google_fonts_list, 30 * DAY_IN_SECONDS );
		}

		if ( ! is_object( $cfw_google_fonts_list ) || ! isset( $cfw_google_fonts_list->items ) || ! is_array( $cfw_google_fonts_list->items ) ) {
			return [];
		}

		// Remove inter
		foreach ( $cfw_google_fonts_list->items as $key => $font ) {
			if ( 'Inter' === $font->family ) {
				unset( $cfw_google_fonts_list->items[ $key ] );
			}
		}

		return $cfw_google_fonts_list->items;
	}
}

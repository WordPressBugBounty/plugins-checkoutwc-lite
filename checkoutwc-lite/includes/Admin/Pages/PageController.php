<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages;

use Objectiv\Plugins\Checkout\Managers\NoticesManager;
use function WordpressEnqueueChunksPlugin\get as cfwChunkedScriptsConfigGet;

class PageController {

	/** @var string the CheckoutWC Lite review form on WordPress.org */
	public const REVIEW_URL = 'https://wordpress.org/support/plugin/checkoutwc-lite/reviews/#new-post';

	protected $pages = [];

	public function __construct( array $pages ) {
		$this->pages = $pages;
	}

	public function init() {
		add_action( 'admin_head', [ $this, 'custom_css' ] );
		add_action( 'admin_footer', [ $this, 'open_upgrade_link_in_new_tab' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ], 1000 );
		add_filter( 'admin_footer_text', [ $this, 'maybe_replace_footer_text' ] );
		add_filter( 'update_footer', [ $this, 'maybe_replace_footer_version' ], 11 );

		$this->maybe_add_body_class();

		foreach ( $this->pages as $page ) {
			$page->init();
		}
	}

	public function custom_css() {
		$custom_css = '#adminmenu a[href*="lite-upgrade"], #adminmenu a[href$="page=cfw-settings#license"] { background-color: #00a32a !important; color: #fff !important; font-weight: 600 !important;}';

		// Menu icon as a mask in the menu's text colour, so it follows hover, current and colour scheme from the first paint.
		$icon        = 'url("data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( CFW_PATH . '/assets/images/cfw-menu-icon.svg' ) ) . '") center / 20px 20px no-repeat'; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		$custom_css .= '#adminmenu #toplevel_page_cfw-settings div.wp-menu-image::before { content: ""; background-color: currentColor; -webkit-mask: ' . $icon . '; mask: ' . $icon . '; }';

		echo "<style>$custom_css</style>"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Opens the upgrade menu link in a new tab. Submenu links have no target attribute of their own.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function open_upgrade_link_in_new_tab() {
		?>
		<script>
			document.querySelectorAll( '#adminmenu a[href*="lite-upgrade"]' ).forEach( function ( link ) {
				link.target = '_blank';
				link.rel = 'noopener';
			} );
		</script>
		<?php
	}

	/**
	 * Asks for a review in the admin footer on CheckoutWC screens.
	 *
	 * @since 11.6.0
	 *
	 * @param string|mixed $text the footer text
	 *
	 * @return string|mixed
	 */
	public function maybe_replace_footer_text( $text ) {
		if ( ! $this->is_cfw_admin_page() ) {
			return $text;
		}

		return sprintf(
			/* translators: 1: opening link tag, 2: closing link tag */
			__( 'Enjoying CheckoutWC? Please %1$sleave us a ★★★★★ review%2$s.', 'checkout-wc' ),
			'<a href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener">',
			'</a>'
		);
	}

	/**
	 * Shows the CheckoutWC version instead of the WordPress version in the admin footer on CheckoutWC screens.
	 *
	 * @since 11.6.0
	 *
	 * @param string|mixed $content the footer version text
	 *
	 * @return string|mixed
	 */
	public function maybe_replace_footer_version( $content ) {
		if ( ! $this->is_cfw_admin_page() ) {
			return $content;
		}

		/* translators: %s: CheckoutWC version number */
		return esc_html( sprintf( __( 'CheckoutWC %s', 'checkout-wc' ), CFW_VERSION ) );
	}

	public function is_cfw_admin_page(): bool {
		foreach ( $this->pages as $page ) {
			if ( $page->is_current_page() ) {
				return true;
			}
		}

		return false;
	}

	public function enqueue_scripts() {
		$front    = CFW_PATH_ASSETS;
		$manifest = cfwChunkedScriptsConfigGet( 'manifest' );

		// PHP 8.1+ Fix
		foreach ( $manifest['chunks'] as $chunk_name => $chunk ) {
			add_filter(
				"wpecp/register/{$chunk_name}",
				function ( $args ) use ( $chunk_name ) {
					if ( ! in_array( $chunk_name, [ 'admin', 'admin-acr-reports', 'admin-settings' ], true ) ) {
						return $args;
					}

					array_push( $args['deps'], 'wp-color-picker', 'wc-enhanced-select', 'jquery-blockui', 'wp-api' );

					return $args;
				}
			);
		}

		// Admin global styles
		if ( isset( $manifest['chunks']['admin-global-styles']['file'] ) ) {
			wp_enqueue_style( 'objectiv-cfw-admin-global-styles', "{$front}/{$manifest['chunks']['admin-global-styles']['file']}", [], $manifest['chunks']['admin-global-styles']['hash'] );
		}

		// Only load on our pages past here.
		if ( ! $this->is_cfw_admin_page() ) {
			return;
		}

		if ( isset( $manifest['chunks']['admin-styles']['file'] ) ) {
			wp_enqueue_style( 'objectiv-cfw-admin-styles', "{$front}/{$manifest['chunks']['admin-styles']['file']}", [ 'wc-components', 'wp-components' ], $manifest['chunks']['admin-styles']['hash'] );
		}

		wp_enqueue_style( 'woocommerce_admin_styles' );
		cfw_register_scripts( [ 'admin' ] );

		wp_enqueue_code_editor( [ 'type' => 'text/html' ] );
		wp_enqueue_script( 'cfw-admin' );

		$settings_array = [
			'i18n_nav_warning' => __( 'The changes you made will be lost if you navigate away from this page.', 'woocommerce' ),
			'ajax_url'         => admin_url( 'admin-ajax.php' ),
			'nonce'            => wp_create_nonce( 'objectiv-cfw-admin-save' ),
			'deferred_notices' => $this->get_deferred_notices(),
		];
		wp_localize_script( 'cfw-admin', 'objectiv_cfw_admin', $settings_array );
	}

	protected function maybe_add_body_class() {
		if ( ! $this->is_cfw_admin_page() ) {
			return;
		}

		add_filter(
			'admin_body_class',
			function ( $classes ) {
				return $classes . ' cfw-admin-page';
			},
			10000
		);
	}

	protected function get_deferred_notices(): array {
		$raw_notices = NoticesManager::instance()->get_deferred_notices();
		$notices     = [];

		foreach ( $raw_notices as $notice ) {
			if ( ! $notice->show() ) {
				continue;
			}

			ob_start();
			$notice->the_notice();

			$notices[] = ob_get_clean();
		}

		return $notices;
	}
}

<?php

namespace Objectiv\Plugins\Checkout\Admin\Pages\Legacy;

use Objectiv\Plugins\Checkout\Admin\DesignSettings;
use Objectiv\Plugins\Checkout\Admin\Pages\Traits\TabbedAdminPageTrait;
use Objectiv\Plugins\Checkout\Admin\TabNavigation;
use Objectiv\Plugins\Checkout\Admin\UpgradeUrl;
use Objectiv\Plugins\Checkout\Managers\PlanManager;
use Objectiv\Plugins\Checkout\Managers\SettingsManager;
use Objectiv\Plugins\Checkout\Model\Template;

/**
 * The Appearance page as it was before 11.6.0: templates, and the design settings form.
 *
 * @link checkoutwc.com
 * @since 11.6.0
 * @package Objectiv\Plugins\Checkout\Admin\Pages\Legacy
 */
class Appearance extends LegacyPageAbstract {
	use TabbedAdminPageTrait;

	/**
	 * Constructor.
	 *
	 * @since 11.6.0
	 */
	public function __construct() {
		parent::__construct( __( 'Appearance', 'checkout-wc' ), 'cfw_manage_appearance', 'appearance' );
	}

	/**
	 * Registers the page, its tabs and the template activation.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ], 1000 );
		add_action( SettingsManager::instance()->prefix . '_settings_saved', [ $this, 'maybe_activate_theme' ] );

		$this->set_tabbed_navigation( new TabNavigation( 'templates' ) );
		$this->get_tabbed_navigation()->add_tab( __( 'Template', 'checkout-wc' ), add_query_arg( [ 'subpage' => 'templates' ], $this->get_url() ), 'templates' );
		$this->get_tabbed_navigation()->add_tab( __( 'Design', 'checkout-wc' ), add_query_arg( [ 'subpage' => 'design' ], $this->get_url() ), 'design' );

		parent::init();
	}

	/**
	 * Sets up a template activated from the Template tab.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function maybe_activate_theme() {
		$prefix = SettingsManager::instance()->prefix;

		$new_settings = wc_clean( wp_unslash( $_REQUEST[ "{$prefix}_setting" ] ?? [] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( empty( $new_settings['active_template'] ) ) {
			return;
		}

		$active_template = new Template( SettingsManager::instance()->get_setting( 'active_template' ) );
		$active_template->init();
	}

	/**
	 * Enqueues the media library for the logo field.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->is_current_page() ) {
			return;
		}

		wp_enqueue_media();
	}

	/**
	 * Outputs the page.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function output() {
		$this->output_checkout_editor_notice( $this->get_tabbed_navigation()->get_current_tab() === 'design' ? 'colors' : 'template' );

		$this->get_tabbed_navigation()->display_tabs();

		if ( $this->get_tabbed_navigation()->get_current_tab() === 'templates' ) {
			$this->templates_tab();
		}

		if ( $this->get_tabbed_navigation()->get_current_tab() === 'design' ) {
			$this->design_tab();
		}
	}

	/**
	 * Outputs the template cards, each with its own Activate form.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function templates_tab() {
		$settings        = SettingsManager::instance();
		$templates       = Template::get_all_available();
		$active_template = cfw_get_active_template( true )->get_slug();

		// Move active template to the top
		if ( isset( $templates[ $active_template ] ) ) {
			$templates = array_merge( [ $active_template => $templates[ $active_template ] ], $templates );
		}
		?>
		<div class="cfw-theme-browser">
			<div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-3 gap-6">
				<?php
				foreach ( $templates as $template ) :
					$screenshot = $template->get_template_uri() . '/screenshot.png';

					$active      = $active_template === $template->get_slug();
					$locked      = ! $active && ! PlanManager::has_admin_plan_or_higher();
					$preview_url = wc_get_checkout_url();
					$products    = wc_get_products(
						[
							'limit'  => 1,
							'status' => 'publish',
							'type'   => [ 'simple' ],
						]
					);

					if ( empty( $products ) ) {
						$products = wc_get_products(
							[
								'parent_exclude' => 0,
								'limit'          => 1,
								'status'         => 'publish',
								'type'           => [ 'variable' ],
							]
						);
					}

					// Get any simple or variable woocommerce product
					if ( ! empty( $products ) ) {
						$product = $products[0];

						$preview_url = add_query_arg( [ 'add-to-cart' => $product->get_id() ], $preview_url );
					}

					$preview_url = add_query_arg( [ 'cfw-preview' => $template->get_slug() ], $preview_url );
					?>
					<div class="theme max-w-full shadow-lg <?php echo $active ? 'active' : ''; ?> <?php echo $locked ? 'locked' : ''; ?>">
						<div class="theme-screenshot">
							<img src="<?php echo esc_attr( $screenshot ); ?>" class="w-full"/>
						</div>
						<div
							class="flex flex-row justify-between items-center px-4 py-2 <?php echo $active ? 'bg-black text-white' : 'bg-gray-50'; ?> min-h-[50px] border-gray-200">

							<div class="text-base" id="<?php echo esc_attr( $template->get_slug() ); ?>-name">
								<strong>
									<?php echo $active ? esc_html( __( 'Active: ', 'checkout-wc' ) ) : ''; ?>
								</strong>
								<?php echo esc_html( $template->get_name() ); ?>
								<a class="<?php echo $active || $locked ? 'invisible' : ''; ?> block text-sm text-blue-600"
									target="_blank" href="<?php echo esc_attr( $preview_url ); ?>"><?php esc_html_e( 'Preview', 'checkout-wc' ); ?></a>
							</div>

							<?php if ( $locked ) : ?>
								<div class="flex items-center">
									<a href="<?php echo esc_url( UpgradeUrl::get( 'appearance-templates' ) ); ?>" target="_blank" class="button button-primary">
										<?php echo esc_html( __( 'Upgrade to Premium to Unlock', 'checkout-wc' ) ); ?>
									</a>
								</div>
							<?php else : ?>
								<form name="settings" action="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) ); ?>" method="post">
									<input type="hidden"
											name="<?php echo esc_attr( $settings->get_field_name( 'active_template' ) ); ?>"
											value="<?php echo esc_attr( $template->get_slug() ); ?>"/>
									<?php $settings->the_nonce(); ?>
									<?php submit_button( __( 'Activate', 'checkout-wc' ), 'button-secondary', 'submit', false ); ?>
								</form>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Outputs the design settings form's mount point.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function design_tab() {
		?>
		<div id="cfw-admin-pages-appearance-design"></div>
		<?php
	}

	/**
	 * Hides the save button on the Template tab, where each template has its own Activate button.
	 *
	 * @since 11.6.0
	 *
	 * @return bool
	 */
	protected function hides_save_button(): bool {
		return $this->get_tabbed_navigation()->get_current_tab() === 'templates';
	}

	/**
	 * Sets the design form's script data.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function maybe_set_script_data() {
		if ( ! $this->is_current_page() ) {
			return;
		}

		$settings_manager = SettingsManager::instance();

		// The logo ID is cast because an unset logo reads as false, which the save formatter turns
		// into the string 'no' - see CheckoutEditor::maybe_set_script_data().
		$template_slug      = cfw_get_active_template( true )->get_slug();
		$logo_attachment_id = (int) $settings_manager->get_setting( 'logo_attachment_id', [ $template_slug ] );
		$settings           = [
			$settings_manager->add_suffix( 'logo_attachment_id', [ $template_slug ] ) => $logo_attachment_id > 0 ? (string) $logo_attachment_id : '',
			$settings_manager->add_suffix( 'logo_size', [ $template_slug ] )          => $settings_manager->get_setting( 'logo_size', [ $template_slug ] ) ?: '',
			$settings_manager->add_suffix( 'logo_margin', [ $template_slug ] )        => $settings_manager->get_setting( 'logo_margin', [ $template_slug ] ) ?: '',
			$settings_manager->add_suffix( 'label_style', [ $template_slug ] )        => $settings_manager->get_setting( 'label_style', [ $template_slug ] ),
			$settings_manager->add_suffix( 'footer_text', [ $template_slug ] )        => $settings_manager->get_setting( 'footer_text', [ $template_slug ] ),
			$settings_manager->add_suffix( 'custom_css', [ $template_slug ] )         => $settings_manager->get_setting( 'custom_css', [ $template_slug ] ),
			'footer_text_editor_mode'                                                  => $settings_manager->get_setting( 'footer_text_editor_mode' ),
		];
		$raw_color_settings = DesignSettings::get_theme_color_settings();

		foreach ( $raw_color_settings as $color_setting_section ) {
			foreach ( $color_setting_section['settings'] as $key => $label ) {
				$settings[ $settings_manager->add_suffix( $key, [ $template_slug ] ) ] = $settings_manager->get_setting( $key, [ $template_slug ] );
			}
		}

		$settings[ $settings_manager->add_suffix( 'body_font', [ $template_slug ] ) ]    = $settings_manager->get_setting( 'body_font', [ $template_slug ] );
		$settings[ $settings_manager->add_suffix( 'heading_font', [ $template_slug ] ) ] = $settings_manager->get_setting( 'heading_font', [ $template_slug ] );

		$this->set_script_data(
			[
				'settings' => $settings,
				'params'   => [
					'font_options'            => DesignSettings::get_font_settings(),
					'template_path'           => $template_slug,
					'color_settings'          => $raw_color_settings,
					'color_settings_defaults' => DesignSettings::get_theme_color_settings_defaults(),
					'logo_preview_url'        => wp_get_attachment_url( $logo_attachment_id ),
				],
				'plan'     => $this->get_plan_data(),
			]
		);
	}
}

<?php

namespace Objectiv\Plugins\Checkout\API;

use Objectiv\Plugins\Checkout\Features\LocalPickup;
use WP_Error;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Saves pickup locations from the Checkout Editor.
 *
 * Locations stay `cfw_pickup_location` posts: orders store the location's post ID, so existing posts are updated in
 * place and deleted ones are trashed, never erased.
 *
 * @link checkoutwc.com
 * @since 11.6.0
 * @package Objectiv\Plugins\Checkout\API
 */
class PickupLocationsEditorAPI {

	/**
	 * Post statuses the editor lists. Anything but publish shows as hidden.
	 *
	 * @var string[]
	 */
	private const STATUSES = [ 'publish', 'draft', 'pending', 'private', 'future' ];

	/**
	 * Constructor.
	 *
	 * @since 11.6.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	/**
	 * Registers POST /checkoutwc/v1/pickup-locations.
	 *
	 * @since 11.6.0
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'checkoutwc/v1',
			'pickup-locations',
			[
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => [ $this, 'save_locations' ],
				'permission_callback' => [ $this, 'can_manage' ],
				'args'                => [
					'locations' => [
						'type'     => 'array',
						'required' => true,
					],
					'removed'   => [
						'type'    => 'array',
						'items'   => [ 'type' => 'integer' ],
						'default' => [],
					],
				],
			]
		);
	}

	/**
	 * Whether the current user can manage pickup locations.
	 *
	 * @since 11.6.0
	 *
	 * @return bool
	 */
	public function can_manage(): bool {
		return current_user_can( 'cfw_manage_local_pickup' );
	}

	/**
	 * Returns the pickup locations in checkout order, shaped for the editor.
	 *
	 * @since 11.6.0
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_locations(): array {
		// The Lite build has no LocalPickup class, nor its post type.
		if ( ! class_exists( LocalPickup::class ) || ! post_type_exists( LocalPickup::get_post_type() ) ) {
			return [];
		}

		$posts = get_posts(
			[
				'post_type'      => LocalPickup::get_post_type(),
				'post_status'    => self::STATUSES,
				'posts_per_page' => -1,
				// The same order as checkout.
				'orderby'        => [
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				],
			]
		);

		return array_map(
			function ( WP_Post $post ): array {
				return [
					'id'             => (string) $post->ID,
					'title'          => $post->post_title,
					'address'        => (string) get_post_meta( $post->ID, 'cfw_pl_address', true ),
					'estimated_time' => (string) get_post_meta( $post->ID, 'cfw_pl_estimated_time', true ),
					'instructions'   => (string) get_post_meta( $post->ID, 'cfw_pl_instructions', true ),
					'visible'        => 'publish' === $post->post_status,
				];
			},
			$posts
		);
	}

	/**
	 * POST /checkoutwc/v1/pickup-locations
	 *
	 * Saves the list in the order given: updates known locations, adds new ones and trashes the removed ones.
	 *
	 * Only locations the editor says it removed are trashed, so a location added elsewhere since the editor loaded survives.
	 *
	 * @since 11.6.0
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error The saved locations, with real IDs for new ones.
	 */
	public function save_locations( WP_REST_Request $request ) {
		$incoming = (array) $request->get_param( 'locations' );
		$existing = [];

		foreach ( self::get_locations() as $location ) {
			$existing[ (int) $location['id'] ] = get_post_status( (int) $location['id'] );
		}

		$times = array_keys( LocalPickup::get_pickup_times() );

		foreach ( array_values( $incoming ) as $order => $location ) {
			if ( ! is_array( $location ) ) {
				continue;
			}

			$id      = absint( $location['id'] ?? 0 );
			$visible = ! empty( $location['visible'] );
			$status  = $existing[ $id ] ?? 'draft';
			$time    = sanitize_text_field( (string) ( $location['estimated_time'] ?? '' ) );

			$post = [
				'post_type'   => LocalPickup::get_post_type(),
				'post_title'  => sanitize_text_field( (string) ( $location['title'] ?? '' ) ),
				// Hiding keeps a draft, scheduled or private location as it was.
				'post_status' => $visible ? 'publish' : ( 'publish' === $status ? 'draft' : $status ),
				'menu_order'  => $order,
			];

			if ( isset( $existing[ $id ] ) ) {
				$post['ID'] = $id;
				$result     = wp_update_post( $post, true );
			} else {
				$result = wp_insert_post( $post, true );
			}

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			update_post_meta( $result, 'cfw_pl_address', sanitize_textarea_field( (string) ( $location['address'] ?? '' ) ) );
			update_post_meta( $result, 'cfw_pl_instructions', sanitize_textarea_field( (string) ( $location['instructions'] ?? '' ) ) );
			update_post_meta( $result, 'cfw_pl_estimated_time', in_array( $time, $times, true ) ? $time : '' );
		}

		// Trashed, not deleted: past orders still show the location's name and address.
		foreach ( array_map( 'absint', (array) $request->get_param( 'removed' ) ) as $removed ) {
			if ( isset( $existing[ $removed ] ) ) {
				wp_trash_post( $removed );
			}
		}

		return rest_ensure_response( [ 'locations' => self::get_locations() ] );
	}
}

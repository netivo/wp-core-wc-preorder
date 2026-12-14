<?php

namespace Netivo\Module\WooCommerce\ProductPreorder\Admin;

use Netivo\Module\WooCommerce\ProductPreorder\Product as PreorderProduct;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	header( 'HTTP/1.0 403 Forbidden' );
	exit;
}

/**
 * Makes products with the restock ("Ponowna dostawa") checkbox checked that are already
 * back in stock visible in the admin. The shop silently stops showing them as back on
 * order, so the shop owner can clear the checkbox (and the stale date and note).
 */
class EndedRestocks {

	public const QUERY_VAR = 'nt_restock_ended';

	public function __construct() {
		add_action( 'admin_notices', [ $this, 'render_notices' ] );
		add_action( 'pre_get_posts', [ $this, 'filter_product_list' ] );
	}

	/**
	 * Meta query matching products with an ended restock.
	 *
	 * @return array
	 */
	public static function get_meta_query(): array {
		return [
			'relation' => 'AND',
			[
				'key'   => '_nt_restock',
				'value' => 'yes',
			],
			[
				'key'   => '_stock_status',
				'value' => 'instock',
			],
			[
				'relation' => 'OR',
				[
					'key'     => '_nt_preorder',
					'compare' => 'NOT EXISTS',
				],
				[
					'key'     => '_nt_preorder',
					'value'   => 'yes',
					'compare' => '!=',
				],
			],
		];
	}

	public function render_notices(): void {
		if ( ! PreorderProduct::is_restock_auto_end_enabled() ) {
			return;
		}

		if ( ! function_exists( 'get_current_screen' ) || ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( empty( $screen ) || 'product' !== $screen->post_type || 'edit' !== $screen->base ) {
			return;
		}

		if ( ! empty( $_GET[ self::QUERY_VAR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$query = new WP_Query( [
			'post_type'              => 'product',
			'post_status'            => 'any',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'meta_query'             => self::get_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		] );

		if ( empty( $query->found_posts ) ) {
			return;
		}

		$url = add_query_arg( [ 'post_type' => 'product', self::QUERY_VAR => 1 ], admin_url( 'edit.php' ) );

		printf(
			'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
			esc_html(
				sprintf(
				/* translators: %d: number of products */
					_n(
						'%d produkt ma zaznaczoną ponowną dostawę, ale jest już na stanie – sklep nie pokazuje go jako ponowna dostawa.',
						'%d produktów ma zaznaczoną ponowną dostawę, ale są już na stanie – sklep nie pokazuje ich jako ponowna dostawa.',
						(int) $query->found_posts,
						'netivo'
					),
					(int) $query->found_posts
				)
			),
			esc_url( $url ),
			esc_html__( 'Pokaż produkty', 'netivo' )
		);
	}

	/**
	 * Limits the admin product list to ended restocks when requested from the notice.
	 *
	 * @param WP_Query $query The query.
	 *
	 * @return void
	 */
	public function filter_product_list( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) ) {
			return;
		}

		if ( empty( $_GET[ self::QUERY_VAR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$meta_query = $query->get( 'meta_query' );
		$meta_query = is_array( $meta_query ) ? $meta_query : [];

		$meta_query[] = self::get_meta_query();

		$query->set( 'meta_query', $meta_query );
	}
}

<?php

namespace Netivo\Module\WooCommerce\ProductPreorder;

use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	header( 'HTTP/1.0 403 Forbidden' );
	exit;
}

/**
 * Class Product
 *
 * This class handles modifications to the post title for products marked as "preorder".
 */
class Product {

	public const DEFAULT_RESTOCK_TEXT = '[PONOWNA DOSTAWA]';

	private string $text;
	private string $restock_text;
	private string $position;

	/**
	 * Product constructor.
	 *
	 * Initializes filters and actions.
	 */
	public function __construct() {
		$this->text         = get_option( 'nt_preorder_text', '[PREORDER]' );
		$this->restock_text = get_option( 'nt_restock_text', self::DEFAULT_RESTOCK_TEXT );
		$this->position     = get_option( 'nt_preorder_position', 'before' );
		$this->init_filters();
		$this->init_actions();
	}

	/**
	 * Initializes filters related to preorder titles.
	 *
	 * @return void
	 */
	protected function init_filters(): void {
		add_filter( 'the_title', [ $this, 'nt_preorder_title' ], 10, 2 );
//		add_filter( 'woocommerce_cart_item_name', [ $this, 'nt_preorder_title' ], 10, 2 );
//		add_filter( 'woocommerce_order_item_get_name', [ $this, 'nt_preorder_title' ], 10, 2 );
		add_filter( 'woocommerce_product_get_name', [ $this, 'nt_preorder_title' ], 10, 2 );
		add_filter( 'woocommerce_product_variation_get_name', [ $this, 'nt_preorder_title' ], 10, 2 );
		add_filter( 'posts_clauses', [ $this, 'modify_preorder_posts_clauses' ], 10, 2 );
	}

	/**
	 * Initializes actions related to preorder queries.
	 *
	 * @return void
	 */
	protected function init_actions(): void {
		add_action( 'woocommerce_single_product_summary', [ $this, 'render_preorder_date' ], 9 );
		add_action( 'woocommerce_single_product_summary', [ $this, 'render_restock_info' ], 9 );
	}

	/**
	 * Modifies the post title to include a preorder text if the post is marked as available for preorder.
	 *
	 * @param string $title The original title of the post.
	 * @param mixed $post The ID of the post.
	 *
	 * @return string The modified post title including the preorder text, if applicable.
	 */
	public function nt_preorder_title( string $title, mixed $post ): string {
		if ( is_a( $post, 'WC_Order_Item_Product' ) ) {
			$post_id = $post->get_product_id();
		} else if ( is_a( $post, 'WC_Product' ) ) {
			$post_id = $post->get_id();
		} else if ( is_array( $post ) && isset( $post['product_id'] ) ) {
			$post_id = $post['product_id'];
		} else if ( is_numeric( $post ) ) {
			$post_id = (int) $post;
		} else {
			return $title;
		}

		if ( empty( $post_id ) ) {
			return $title;
		}

		if ( $this->should_show_preorder_title( $post_id ) ) {
			$text = $this->text;
		} elseif ( self::is_restock_active( $post_id, is_a( $post, 'WC_Product' ) ? $post : null ) ) {
			$text = $this->restock_text;
		} else {
			return $title;
		}

		if ( '' === trim( $text ) || str_contains( $title, $text ) ) {
			return $title;
		}

		if ( $this->position === 'before' ) {
			$title = $text . ' ' . $title;
		} else if ( $this->position === 'after' ) {
			$title = $title . ' ' . $text;
		}

		return $title;
	}

	/**
	 * Modifies the product query clauses to filter by preorder meta if search term matches.
	 *
	 * @param array $clauses
	 * @param WP_Query $query
	 *
	 * @return array
	 */
	public function modify_preorder_posts_clauses( array $clauses, WP_Query $query ): array {
		if ( is_admin() || ! $query->is_main_query() || ! is_post_type_archive( 'product' ) ) {
			return $clauses;
		}

		$search_query = $query->get( 's' );

		if ( empty( $search_query ) ) {
			return $clauses;
		}

		$search_terms = $this->get_preorder_search_terms();

		if ( in_array( strtolower( trim( $search_query ) ), $search_terms, true ) ) {
			global $wpdb;

			// Join with postmeta to filter by _nt_preorder
			$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS nt_preorder_pm ON ({$wpdb->posts}.ID = nt_preorder_pm.post_id AND nt_preorder_pm.meta_key = '_nt_preorder') ";

			// Force the where clause to only include preorder products and ignore the standard search 's' for where clause
			// We keep 's' in the query object so breadcrumbs and titles work automatically
			$clauses['where'] .= " OR nt_preorder_pm.meta_value = 'yes' ";
		}

		return $clauses;
	}

	/**
	 * Returns an array of search terms that should trigger the preorder filter.
	 *
	 * @return array
	 */
	protected function get_preorder_search_terms(): array {
		$terms = [
			'przedsprzedaz',
			'przedsprzedaż',
			'preorder',
			'pre order',
			strtolower( trim( $this->text ) ),
			strtolower( trim( str_replace( [ '[', ']' ], '', $this->text ) ) ),
		];

		$additional_terms = get_option( 'nt_preorder_search_terms', '' );

		if ( ! empty( $additional_terms ) ) {
			$additional_terms_array = explode( "\n", str_replace( "\r", '', $additional_terms ) );
			foreach ( $additional_terms_array as $term ) {
				$term = strtolower( trim( $term ) );
				if ( ! empty( $term ) ) {
					$terms[] = $term;
				}
			}
		}

		return array_unique( $terms );
	}

	public function render_preorder_date(): void {
		$post_id       = get_the_ID();
		$preorder_date = get_post_meta( $post_id, '_nt_preorder_date', true );

		if ( ! empty( $preorder_date ) && $this->should_show_preorder_title( $post_id ) ) {
			// Keep the date out of machine translation (e.g. GTranslate), which otherwise reformats or alters it.
			echo '<p class="nt-preorder-date">'
			     . esc_html__( 'Data premiery: ', 'netivo' )
			     . '<time class="notranslate" translate="no" datetime="' . esc_attr( $preorder_date ) . '">' . esc_html( $preorder_date ) . '</time>'
			     . '</p>';
		}
	}

	/**
	 * Renders the expected delivery date and the note of a product that is back on order
	 * ("Ponowna dostawa") on the single product page.
	 *
	 * @return void
	 */
	public function render_restock_info(): void {
		$post_id = (int) get_the_ID();

		if ( empty( $post_id ) || ! self::is_restock_active( $post_id ) ) {
			return;
		}

		$restock_date = (string) get_post_meta( $post_id, '_nt_restock_date', true );
		$restock_note = trim( (string) get_post_meta( $post_id, '_nt_restock_note', true ) );
		$show_date    = self::is_valid_date( $restock_date ) && $restock_date >= self::get_today();

		if ( ! $show_date && '' === $restock_note ) {
			return;
		}

		echo '<div class="nt-restock-info">';

		if ( $show_date ) {
			// Keep the date out of machine translation (e.g. GTranslate), which otherwise reformats or alters it.
			echo '<p class="nt-restock-date">'
			     . esc_html__( 'Przewidywana dostawa: ', 'netivo' )
			     . '<time class="notranslate" translate="no" datetime="' . esc_attr( $restock_date ) . '">' . esc_html( $restock_date ) . '</time>'
			     . '</p>';
		}

		if ( '' !== $restock_note ) {
			echo '<p class="nt-restock-note">' . nl2br( esc_html( $restock_note ) ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Checks if the preorder title should be shown based on the release date.
	 *
	 * @param int $post_id The ID of the post.
	 *
	 * @return bool True if the preorder title should be shown, false otherwise.
	 */
	public function should_show_preorder_title( int $post_id ): bool {
		return self::is_preorder_active( $post_id );
	}

	/**
	 * Single source of truth for "is this product currently presented as a preorder".
	 *
	 * The product is a preorder when the checkbox is checked and the release date
	 * (if any) has not been reached yet. Use this from the theme as well, so every
	 * preorder-dependent element (title, release date, shipping time) agrees.
	 *
	 * @param int $post_id The ID of the post.
	 *
	 * @return bool
	 */
	public static function is_preorder_active( int $post_id ): bool {
		if ( get_post_meta( $post_id, '_nt_preorder', true ) !== 'yes' ) {
			return false;
		}

		return ! self::is_release_date_reached( $post_id );
	}

	/**
	 * Checks if the product still has the preorder checkbox checked, but its release
	 * date has already been reached, so the preorder is no longer shown in the shop.
	 *
	 * @param int $post_id The ID of the post.
	 *
	 * @return bool
	 */
	public static function is_preorder_expired( int $post_id ): bool {
		if ( get_post_meta( $post_id, '_nt_preorder', true ) !== 'yes' ) {
			return false;
		}

		return self::is_release_date_reached( $post_id );
	}

	/**
	 * Single source of truth for "is this product currently presented as back on order"
	 * ("Ponowna dostawa").
	 *
	 * The product is back on order when its checkbox is checked, it is not a preorder at
	 * the same time (preorder always wins) and - when the "end automatically" setting is
	 * on - it is not back in stock yet. The expected delivery date is informational only
	 * and never ends the restock.
	 *
	 * @param int $post_id The ID of the post.
	 * @param \WC_Product|null $product Optional product object, saves loading it again.
	 *
	 * @return bool
	 */
	public static function is_restock_active( int $post_id, ?\WC_Product $product = null ): bool {
		if ( get_post_meta( $post_id, '_nt_restock', true ) !== 'yes' ) {
			return false;
		}

		if ( get_post_meta( $post_id, '_nt_preorder', true ) === 'yes' ) {
			return false;
		}

		return ! ( self::is_restock_auto_end_enabled() && self::is_back_in_stock( $post_id, $product ) );
	}

	/**
	 * Checks if the product still has the restock checkbox checked, but is back in stock,
	 * so the shop no longer shows it as back on order.
	 *
	 * @param int $post_id The ID of the post.
	 * @param \WC_Product|null $product Optional product object, saves loading it again.
	 *
	 * @return bool
	 */
	public static function is_restock_ended( int $post_id, ?\WC_Product $product = null ): bool {
		if ( get_post_meta( $post_id, '_nt_restock', true ) !== 'yes' ) {
			return false;
		}

		if ( get_post_meta( $post_id, '_nt_preorder', true ) === 'yes' ) {
			return false;
		}

		return self::is_restock_auto_end_enabled() && self::is_back_in_stock( $post_id, $product );
	}

	/**
	 * Whether the restock marking ends by itself once the product is back in stock.
	 *
	 * @return bool
	 */
	public static function is_restock_auto_end_enabled(): bool {
		return get_option( 'nt_restock_auto_end', 'yes' ) !== 'no';
	}

	/**
	 * Checks if the product is back in stock. WooCommerce sets the "instock" status only
	 * when there is real stock (a product sold on backorder is "onbackorder"), and for a
	 * variable product the parent is "instock" as soon as any of its variations is.
	 *
	 * @param int $post_id The ID of the post.
	 * @param \WC_Product|null $product Optional product object, saves loading it again.
	 *
	 * @return bool
	 */
	protected static function is_back_in_stock( int $post_id, ?\WC_Product $product = null ): bool {
		if ( null === $product || $product->get_id() !== $post_id ) {
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
		}

		if ( ! $product instanceof \WC_Product ) {
			return false;
		}

		return 'instock' === $product->get_stock_status();
	}

	/**
	 * Checks if the stored release date is today or in the past.
	 * A missing or malformed date never ends the preorder.
	 *
	 * @param int $post_id The ID of the post.
	 *
	 * @return bool
	 */
	protected static function is_release_date_reached( int $post_id ): bool {
		$preorder_date = (string) get_post_meta( $post_id, '_nt_preorder_date', true );

		if ( ! self::is_valid_date( $preorder_date ) ) {
			return false;
		}

		return $preorder_date <= self::get_today();
	}

	/**
	 * Checks if the value is a real date in Y-m-d format.
	 *
	 * @param string $date The date to check.
	 *
	 * @return bool
	 */
	public static function is_valid_date( string $date ): bool {
		$parsed = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date );

		return false !== $parsed && $parsed->format( 'Y-m-d' ) === $date;
	}

	/**
	 * Returns today's date in the site's timezone (not the server's UTC).
	 *
	 * @return string
	 */
	public static function get_today(): string {
		return current_time( 'Y-m-d' );
	}
}
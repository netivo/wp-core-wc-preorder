<?php

namespace Netivo\Module\WooCommerce\ProductPreorder\Test;

use Netivo\Module\WooCommerce\ProductPreorder\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WC_Product;

class BackorderTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['current_time_return'] = '2026-12-15';
	}

	protected function tearDown(): void {
		unset(
			$GLOBALS['post_meta_map'],
			$GLOBALS['post_meta_return'],
			$GLOBALS['current_time_return'],
			$GLOBALS['options_return'],
			$GLOBALS['wc_get_product_return'],
			$GLOBALS['is_admin_return'],
			$GLOBALS['wp_doing_ajax_return']
		);
	}

	private function meta( array $meta ): void {
		$GLOBALS['post_meta_map']    = array_merge(
			[ '_nt_preorder' => 'no', '_nt_preorder_date' => '', '_nt_restock' => 'no' ],
			$meta
		);
		$GLOBALS['post_meta_return'] = '';
	}

	public static function products(): array {
		// preorder, release date, restock, real stock status, sold on backorder
		return [
			'preorder, out of stock'          => [ 'yes', '', 'no', 'outofstock', true ],
			'preorder, in stock'              => [ 'yes', '2026-12-20', 'no', 'instock', true ],
			'preorder, release date reached'  => [ 'yes', '2026-12-15', 'no', 'outofstock', false ],
			'restock, out of stock'           => [ 'no', '', 'yes', 'outofstock', true ],
			'restock, in stock'               => [ 'no', '', 'yes', 'instock', true ],
			'neither'                         => [ 'no', '', 'no', 'outofstock', false ],
		];
	}

	#[DataProvider( 'products' )]
	public function test_filters( string $preorder, string $date, string $restock, string $status, bool $sold_on_backorder ): void {
		$this->meta( [ '_nt_preorder' => $preorder, '_nt_preorder_date' => $date, '_nt_restock' => $restock ] );
		$product = new WC_Product( 123, $status );
		$filters = new Product();

		$this->assertSame( $sold_on_backorder, Product::is_sold_on_backorder( $product ) );
		$this->assertSame( $sold_on_backorder ? 0 : 7, $filters->filter_stock_quantity( 7, $product ) );
		$this->assertSame( $sold_on_backorder ? 'yes' : 'no', $filters->filter_backorders( 'no', $product ) );
		$this->assertSame( $sold_on_backorder, $filters->filter_backorders_allowed( false, 123, $product ) );
		$this->assertSame( $sold_on_backorder ? 'onbackorder' : $status, $filters->filter_stock_status( $status, $product ) );
	}

	public function test_notify_is_kept(): void {
		$this->meta( [ '_nt_preorder' => 'yes' ] );

		$this->assertSame( 'notify', ( new Product() )->filter_backorders( 'notify', new WC_Product( 123, 'outofstock' ) ) );
	}

	public function test_backorders_allowed_kept_for_other_products(): void {
		$this->meta( [] );

		$this->assertTrue( ( new Product() )->filter_backorders_allowed( true, 123, new WC_Product( 123 ) ) );
	}

	public function test_variation_follows_parent(): void {
		$GLOBALS['post_meta_map']    = [ '_nt_preorder' => 'yes' ];
		$GLOBALS['post_meta_return'] = '';
		$variation                   = new WC_Product( 124, 'outofstock', 'variation', 123 );

		$this->assertTrue( Product::is_sold_on_backorder( $variation ) );
		$this->assertFalse( Product::is_sold_on_backorder( new WC_Product( 124, 'outofstock', 'variation', 0 ) ) );
	}

	public function test_not_in_admin(): void {
		$this->meta( [ '_nt_preorder' => 'yes' ] );
		$GLOBALS['is_admin_return'] = true;
		$product                    = new WC_Product( 123, 'outofstock' );

		$this->assertFalse( Product::is_sold_on_backorder( $product ) );

		$GLOBALS['wp_doing_ajax_return'] = true;
		$this->assertTrue( Product::is_sold_on_backorder( $product ) );
	}

	public function test_not_while_product_is_saved(): void {
		$this->meta( [ '_nt_preorder' => 'yes' ] );
		$product = new WC_Product( 123, 'outofstock' );
		$filters = new Product();

		$filters->start_product_save( $product );
		$this->assertSame( 1, $product->validated );
		$this->assertFalse( Product::is_sold_on_backorder( $product ) );
		$this->assertSame( 5, $filters->filter_stock_quantity( 5, $product ) );

		$filters->end_product_save();
		$this->assertTrue( Product::is_sold_on_backorder( $product ) );

		$filters->end_product_save();
		$this->assertTrue( Product::is_sold_on_backorder( $product ) );
	}

	public function test_not_for_non_product(): void {
		$this->assertFalse( Product::is_sold_on_backorder( null ) );
		$this->assertSame( 5, ( new Product() )->filter_stock_quantity( 5, null ) );
	}
}

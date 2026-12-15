<?php

namespace Netivo\Module\WooCommerce\ProductPreorder\Test;

use Netivo\Module\WooCommerce\ProductPreorder\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WC_Product;

class RestockTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['current_time_return'] = '2026-11-16';
	}

	protected function tearDown(): void {
		unset(
			$GLOBALS['post_meta_map'],
			$GLOBALS['post_meta_return'],
			$GLOBALS['current_time_return'],
			$GLOBALS['options_return'],
			$GLOBALS['wc_get_product_return']
		);
	}

	private function meta( array $meta ): void {
		$GLOBALS['post_meta_map']    = array_merge(
			[ '_nt_preorder' => 'no', '_nt_preorder_date' => '', '_nt_restock' => 'no', '_nt_restock_date' => '', '_nt_restock_note' => '' ],
			$meta
		);
		$GLOBALS['post_meta_return'] = '';
	}

	private function stock( string $status ): void {
		$GLOBALS['wc_get_product_return'] = new WC_Product( 123, $status );
	}

	public static function states(): array {
		// restock, preorder, stock status, expected active
		return [
			'restock, out of stock'               => [ 'yes', 'no', 'outofstock', true ],
			'restock, on backorder'               => [ 'yes', 'no', 'onbackorder', true ],
			'restock, in stock stays restock'     => [ 'yes', 'no', 'instock', true ],
			'restock and preorder, preorder wins' => [ 'yes', 'yes', 'onbackorder', false ],
			'not restock'                         => [ 'no', 'no', 'onbackorder', false ],
		];
	}

	#[DataProvider( 'states' )]
	public function test_restock_state( string $restock, string $preorder, string $stock_status, bool $active ): void {
		$this->meta( [ '_nt_restock' => $restock, '_nt_preorder' => $preorder ] );
		$this->stock( $stock_status );

		$this->assertSame( $active, Product::is_restock_active( 123 ) );
		$this->assertSame( $active, Product::is_restock_active( 123, new WC_Product( 123, $stock_status ) ) );
	}

	public function test_title_uses_restock_text(): void {
		$this->meta( [ '_nt_restock' => 'yes' ] );
		$this->stock( 'onbackorder' );
		$GLOBALS['options_return'] = [ 'nt_preorder_text' => '[PREORDER]', 'nt_restock_text' => '[PONOWNA DOSTAWA]', 'nt_preorder_position' => 'before' ];

		$this->assertSame( '[PONOWNA DOSTAWA] Sample Product', ( new Product() )->nt_preorder_title( 'Sample Product', 123 ) );
	}

	public function test_title_uses_default_restock_text_after_title(): void {
		$this->meta( [ '_nt_restock' => 'yes' ] );
		$this->stock( 'onbackorder' );
		$GLOBALS['options_return'] = [ 'nt_preorder_position' => 'after' ];

		$this->assertSame( 'Sample Product [PONOWNA DOSTAWA]', ( new Product() )->nt_preorder_title( 'Sample Product', 123 ) );
	}

	public function test_title_uses_restock_text_when_in_stock(): void {
		$this->meta( [ '_nt_restock' => 'yes' ] );
		$this->stock( 'instock' );
		$GLOBALS['options_return'] = [ 'nt_restock_text' => '[PONOWNA DOSTAWA]', 'nt_preorder_position' => 'before' ];

		$this->assertSame( '[PONOWNA DOSTAWA] Sample Product', ( new Product() )->nt_preorder_title( 'Sample Product', 123 ) );
	}

	public function test_title_prefers_preorder_text(): void {
		$this->meta( [ '_nt_restock' => 'yes', '_nt_preorder' => 'yes' ] );
		$this->stock( 'onbackorder' );
		$GLOBALS['options_return'] = [ 'nt_preorder_text' => '[PREORDER]', 'nt_preorder_position' => 'before' ];

		$this->assertSame( '[PREORDER] Sample Product', ( new Product() )->nt_preorder_title( 'Sample Product', 123 ) );
	}

	public function test_render_restock_info_with_date_and_note(): void {
		$this->meta( [ '_nt_restock' => 'yes', '_nt_restock_date' => '2026-12-07', '_nt_restock_note' => "Wraca <b>wkrótce</b>\nWysyłka po dostawie" ] );
		$this->stock( 'onbackorder' );

		ob_start();
		( new Product() )->render_restock_info();
		$html = ob_get_clean();

		$this->assertSame(
			'<div class="nt-restock-info">'
			. '<p class="nt-restock-date">Przewidywana dostawa: <time class="notranslate" translate="no" datetime="2026-12-07">2026-12-07</time></p>'
			. "<p class=\"nt-restock-note\">Wraca &lt;b&gt;wkrótce&lt;/b&gt;<br />\nWysyłka po dostawie</p>"
			. '</div>',
			$html
		);
	}

	public function test_render_restock_info_hides_past_date(): void {
		$this->meta( [ '_nt_restock' => 'yes', '_nt_restock_date' => '2026-11-15', '_nt_restock_note' => 'Notatka' ] );
		$this->stock( 'onbackorder' );

		ob_start();
		( new Product() )->render_restock_info();

		$this->assertSame( '<div class="nt-restock-info"><p class="nt-restock-note">Notatka</p></div>', ob_get_clean() );
	}

	public function test_render_restock_info_empty_without_date_and_note(): void {
		$this->meta( [ '_nt_restock' => 'yes' ] );
		$this->stock( 'onbackorder' );

		ob_start();
		( new Product() )->render_restock_info();

		$this->assertSame( '', ob_get_clean() );
	}

	public function test_render_restock_info_shown_when_in_stock(): void {
		$this->meta( [ '_nt_restock' => 'yes', '_nt_restock_note' => 'Notatka' ] );
		$this->stock( 'instock' );

		ob_start();
		( new Product() )->render_restock_info();

		$this->assertSame( '<div class="nt-restock-info"><p class="nt-restock-note">Notatka</p></div>', ob_get_clean() );
	}
}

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
		// restock, preorder, stock status, auto end, expected active, expected ended
		return [
			'restock, out of stock'               => [ 'yes', 'no', 'outofstock', 'yes', true, false ],
			'restock, on backorder'               => [ 'yes', 'no', 'onbackorder', 'yes', true, false ],
			'restock, back in stock'              => [ 'yes', 'no', 'instock', 'yes', false, true ],
			'restock, in stock, auto end off'     => [ 'yes', 'no', 'instock', 'no', true, false ],
			'restock and preorder, preorder wins' => [ 'yes', 'yes', 'onbackorder', 'yes', false, false ],
			'not restock'                         => [ 'no', 'no', 'onbackorder', 'yes', false, false ],
		];
	}

	#[DataProvider( 'states' )]
	public function test_restock_state( string $restock, string $preorder, string $stock_status, string $auto_end, bool $active, bool $ended ): void {
		$this->meta( [ '_nt_restock' => $restock, '_nt_preorder' => $preorder ] );
		$this->stock( $stock_status );
		$GLOBALS['options_return'] = [ 'nt_restock_auto_end' => $auto_end ];

		$this->assertSame( $active, Product::is_restock_active( 123 ) );
		$this->assertSame( $ended, Product::is_restock_ended( 123 ) );
	}

	public function test_restock_uses_given_product_object(): void {
		$this->meta( [ '_nt_restock' => 'yes' ] );
		$this->stock( 'instock' );

		$this->assertTrue( Product::is_restock_active( 123, new WC_Product( 123, 'onbackorder' ) ) );
	}

	public function test_restock_active_when_product_cannot_be_loaded(): void {
		$this->meta( [ '_nt_restock' => 'yes' ] );

		$this->assertTrue( Product::is_restock_active( 123 ) );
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

	public function test_title_not_changed_when_back_in_stock(): void {
		$this->meta( [ '_nt_restock' => 'yes' ] );
		$this->stock( 'instock' );

		$this->assertSame( 'Sample Product', ( new Product() )->nt_preorder_title( 'Sample Product', 123 ) );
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

	public function test_render_restock_info_hidden_when_back_in_stock(): void {
		$this->meta( [ '_nt_restock' => 'yes', '_nt_restock_date' => '2026-12-07', '_nt_restock_note' => 'Notatka' ] );
		$this->stock( 'instock' );

		ob_start();
		( new Product() )->render_restock_info();

		$this->assertSame( '', ob_get_clean() );
	}
}

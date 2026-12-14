<?php

namespace Netivo\Module\WooCommerce\ProductPreorder\Test\Admin;

use PHPUnit\Framework\TestCase;
use Netivo\Module\WooCommerce\ProductPreorder\Admin\Product;
use WC_Product;

class ProductTest extends TestCase {

	public function test_add_preorder_option() {
		$admin_product = new Product();
		$options       = [
			'virtual' => [ 'label' => 'Virtual' ]
		];

		$result = $admin_product->add_preorder_option( $options );

		$this->assertArrayHasKey( 'nt_preorder', $result );
		$this->assertEquals( '_nt_preorder', $result['nt_preorder']['id'] );
		$this->assertEquals( 'Przedsprzedaż', $result['nt_preorder']['label'] );
	}

	/**
	 * Runs save_product() with the given POST data and returns the meta updates and deletes.
	 */
	private function save( array $post ): array {
		/** @var WC_Product|\PHPUnit\Framework\MockObject\MockObject $product */
		$product = $this->createMock( WC_Product::class );

		$updates = [];
		$deletes = [];
		$product->method( 'update_meta_data' )->willReturnCallback( function ( $key, $value ) use ( &$updates ) {
			$updates[ $key ] = $value;
		} );
		$product->method( 'delete_meta_data' )->willReturnCallback( function ( $key ) use ( &$deletes ) {
			$deletes[] = $key;
		} );

		$_POST = $post;
		( new Product() )->save_product( $product );
		$_POST = [];

		return [ $updates, $deletes ];
	}

	public function test_save_product() {
		[ $updates ] = $this->save( [ '_nt_preorder' => 'yes' ] );

		$this->assertSame( [ '_nt_preorder' => 'yes', '_nt_restock' => 'no' ], $updates );
	}

	public function test_save_product_no_preorder() {
		[ $updates ] = $this->save( [] );

		$this->assertSame( [ '_nt_preorder' => 'no', '_nt_restock' => 'no' ], $updates );
	}

	public function test_add_restock_option() {
		$result = ( new Product() )->add_preorder_option( [] );

		$this->assertArrayHasKey( 'nt_restock', $result );
		$this->assertEquals( '_nt_restock', $result['nt_restock']['id'] );
		$this->assertEquals( 'Ponowna dostawa', $result['nt_restock']['label'] );
	}

	public function test_save_restock_with_date_and_note() {
		[ $updates, $deletes ] = $this->save( [
			'_nt_restock'      => 'yes',
			'_nt_restock_date' => '2026-12-30',
			'_nt_restock_note' => " Wraca w grudniu \n",
		] );

		$this->assertSame( [
			'_nt_preorder'     => 'no',
			'_nt_restock'      => 'yes',
			'_nt_restock_date' => '2026-12-30',
			'_nt_restock_note' => 'Wraca w grudniu',
		], $updates );
		$this->assertSame( [ '_nt_preorder_date' ], $deletes );
	}

	public function test_save_restock_clears_empty_date_and_note_and_ignores_malformed_date() {
		[ $updates, $deletes ] = $this->save( [ '_nt_restock' => 'yes', '_nt_restock_date' => '', '_nt_restock_note' => '' ] );

		$this->assertSame( [ '_nt_preorder' => 'no', '_nt_restock' => 'yes' ], $updates );
		$this->assertSame( [ '_nt_preorder_date', '_nt_restock_date', '_nt_restock_note' ], $deletes );

		[ $updates ] = $this->save( [ '_nt_restock' => 'yes', '_nt_restock_date' => '30.12.2026' ] );

		$this->assertArrayNotHasKey( '_nt_restock_date', $updates );
	}

	public function test_save_both_checked_keeps_preorder() {
		[ $updates ] = $this->save( [ '_nt_preorder' => 'yes', '_nt_restock' => 'yes' ] );

		$this->assertSame( 'yes', $updates['_nt_preorder'] );
		$this->assertSame( 'no', $updates['_nt_restock'] );
	}

	public function test_save_product_stores_valid_release_date() {
		$admin_product = new Product();

		/** @var WC_Product|\PHPUnit\Framework\MockObject\MockObject $product */
		$product = $this->createMock( WC_Product::class );

		$_POST['_nt_preorder']      = 'yes';
		$_POST['_nt_preorder_date'] = '2026-12-30';

		$calls = [];
		$product->expects( $this->exactly( 3 ) )
		        ->method( 'update_meta_data' )
		        ->willReturnCallback( function ( $key, $value ) use ( &$calls ) {
			        $calls[ $key ] = $value;
		        } );
		$product->expects( $this->never() )->method( 'delete_meta_data' );

		$admin_product->save_product( $product );

		$this->assertSame( [ '_nt_preorder' => 'yes', '_nt_preorder_date' => '2026-12-30', '_nt_restock' => 'no' ], $calls );

		unset( $_POST['_nt_preorder'], $_POST['_nt_preorder_date'] );
	}

	public function test_save_product_ignores_malformed_release_date() {
		$admin_product = new Product();

		/** @var WC_Product|\PHPUnit\Framework\MockObject\MockObject $product */
		$product = $this->createMock( WC_Product::class );

		$_POST['_nt_preorder']      = 'yes';
		$_POST['_nt_preorder_date'] = '30.12.2026';

		$product->expects( $this->exactly( 2 ) )
		        ->method( 'update_meta_data' )
		        ->willReturnCallback( function ( $key, $value ) {
			        $this->assertNotSame( '_nt_preorder_date', $key );
		        } );
		$product->expects( $this->never() )->method( 'delete_meta_data' );

		$admin_product->save_product( $product );

		unset( $_POST['_nt_preorder'], $_POST['_nt_preorder_date'] );
	}
}

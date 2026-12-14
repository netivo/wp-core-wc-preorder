<?php

namespace Netivo\Module\WooCommerce\ProductPreorder\Test\Admin;

use Netivo\Module\WooCommerce\ProductPreorder\Admin\Importer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WC_Product;

class ImporterTest extends TestCase {

	public static function rows(): array {
		// row data, expected meta updates
		return [
			'preorder only'               => [ [ 'nt_preorder' => 'tak' ], [ '_nt_preorder' => 'yes', '_nt_restock' => 'no' ] ],
			'restock only'                => [ [ 'nt_restock' => 'TAK' ], [ '_nt_preorder' => 'no', '_nt_restock' => 'yes' ] ],
			'both yes, preorder wins'     => [ [ 'nt_preorder' => 'yes', 'nt_restock' => 'yes' ], [ '_nt_preorder' => 'yes', '_nt_restock' => 'no' ] ],
			'restock off only'            => [ [ 'nt_restock' => 'nie' ], [ '_nt_restock' => 'no' ] ],
			'empty cells change nothing'  => [ [ 'nt_preorder' => '', 'nt_restock' => '' ], [] ],
			'unknown value is ignored'    => [ [ 'nt_preorder' => 'maybe' ], [] ],
		];
	}

	#[DataProvider( 'rows' )]
	public function test_process_import( array $data, array $expected ): void {
		/** @var WC_Product|\PHPUnit\Framework\MockObject\MockObject $product */
		$product = $this->createMock( WC_Product::class );

		$calls = [];
		$product->method( 'update_meta_data' )
		        ->willReturnCallback( function ( $key, $value ) use ( &$calls ) {
			        $calls[ $key ] = $value;
		        } );

		( new Importer() )->process_import( $product, $data );

		ksort( $calls );
		ksort( $expected );

		$this->assertSame( $expected, $calls );
	}

	public function test_columns_include_restock(): void {
		$importer = new Importer();

		$this->assertSame( 'Ponowna dostawa', $importer->add_column_to_importer( [] )['nt_restock'] );
		$this->assertSame( 'nt_restock', $importer->add_column_to_mapping_screen( [] )['Ponowna dostawa'] );
		$this->assertSame( 'Ponowna dostawa', $importer->add_export_column( [] )['nt_restock'] );
	}
}

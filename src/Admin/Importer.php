<?php

namespace Netivo\Module\WooCommerce\ProductPreorder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	header( 'HTTP/1.0 403 Forbidden' );
	exit;
}

class Importer {

	public function __construct() {
		add_filter( 'woocommerce_csv_product_import_mapping_options', [ $this, 'add_column_to_importer' ] );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', [
			$this,
			'add_column_to_mapping_screen'
		] );
		add_filter( 'woocommerce_product_import_pre_insert_product_object', [ $this, 'process_import' ], 10, 2 );

		add_filter( 'woocommerce_product_export_column_names', [ $this, 'add_export_column' ] );
		add_filter( 'woocommerce_product_export_product_default_columns', [ $this, 'add_export_column' ] );
		add_filter( 'woocommerce_product_export_product_column_nt_preorder', [ $this, 'add_export_data' ], 10, 2 );
		add_filter( 'woocommerce_product_export_product_column_nt_restock', [ $this, 'add_restock_export_data' ], 10, 2 );
	}

	public function add_column_to_importer( array $options ): array {
		$options['nt_preorder'] = 'Przedsprzedaż';
		$options['nt_restock']  = 'Ponowna dostawa';

		return $options;
	}

	public function add_column_to_mapping_screen( array $columns ): array {
		$columns['Przedsprzedaż']   = 'nt_preorder';
		$columns['Ponowna dostawa'] = 'nt_restock';

		return $columns;
	}

	public function process_import( $product, $data ) {
		$preorder = $this->normalize_yes_no( $data['nt_preorder'] ?? '' );
		$restock  = $this->normalize_yes_no( $data['nt_restock'] ?? '' );

		// Preorder and restock are mutually exclusive: setting one in the file clears the
		// other, and when the file sets both, preorder wins.
		if ( 'yes' === $preorder ) {
			$restock = 'no';
		} elseif ( 'yes' === $restock ) {
			$preorder = 'no';
		}

		if ( null !== $preorder ) {
			$product->update_meta_data( '_nt_preorder', $preorder );
		}

		if ( null !== $restock ) {
			$product->update_meta_data( '_nt_restock', $restock );
		}

		return $product;
	}

	/**
	 * Maps a yes/no cell from the import file to "yes"/"no", or null when it is empty or unknown.
	 *
	 * @param mixed $value The cell value.
	 *
	 * @return string|null
	 */
	protected function normalize_yes_no( mixed $value ): ?string {
		$value = strtolower( trim( (string) $value ) );

		if ( in_array( $value, [ 'yes', '1', 'true', 'tak' ], true ) ) {
			return 'yes';
		}

		if ( in_array( $value, [ 'no', '0', 'false', 'nie' ], true ) ) {
			return 'no';
		}

		return null;
	}

	public function add_export_column( array $columns ): array {
		$columns['nt_preorder'] = 'Przedsprzedaż';
		$columns['nt_restock']  = 'Ponowna dostawa';

		return $columns;
	}

	public function add_restock_export_data( $value, $product ): string {
		return (string) $product->get_meta( '_nt_restock', true, 'edit' );
	}

	public function add_export_data( $value, $product ): string {
		$value = $product->get_meta( '_nt_preorder', true, 'edit' );

		return $value;
	}
}
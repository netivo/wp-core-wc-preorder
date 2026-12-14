<?php

namespace Netivo\Module\WooCommerce\ProductPreorder\Admin;

use Netivo\Module\WooCommerce\ProductPreorder\Product as PreorderProduct;

if ( ! defined( 'ABSPATH' ) ) {
	header( 'HTTP/1.0 403 Forbidden' );
	exit;
}

/**
 * Class Product
 *
 * Handles the addition of a custom "preorder" option to WooCommerce products
 * and processes saving the associated meta data.
 */
class Product {

	public function __construct() {
		add_filter( 'product_type_options', [ $this, 'add_preorder_option' ], 10, 1 );

		add_action( 'woocommerce_admin_process_product_object', [ $this, 'save_product' ], 10, 1 );
		add_action( 'woocommerce_product_options_pricing', [ $this, 'render_preorder_date_input' ], 5 );
		add_action( 'woocommerce_product_options_general_product_data', [ $this, 'render_restock_inputs' ] );
		add_action( 'admin_footer', [ $this, 'render_exclusive_options_script' ] );
	}

	/**
	 * @param $options array Array of options.
	 *
	 * @return array Modified array of options with the preorder option included.
	 */
	public function add_preorder_option( array $options ): array {
		$options['nt_preorder'] = [
			'id'          => '_nt_preorder',
//			'wrapper_class' => 'show_if_simple show_if_variable show_if_package',
			'label'       => __( 'Przedsprzedaż', 'netivo' ),
			'description' => __( 'Dodaje do tytułu informację o preorderze oraz w opisie datę premiery. Od dnia premiery oznaczenie przestaje się wyświetlać, nawet jeśli opcja pozostaje zaznaczona.', 'netivo' ),
			'default'     => 'no',
		];

		$options['nt_restock'] = [
			'id'          => '_nt_restock',
			'label'       => __( 'Ponowna dostawa', 'netivo' ),
			'description' => __( 'Dla produktów, które były już w sprzedaży i wracają do oferty. Dodaje do tytułu informację o ponownej dostawie, a w opisie przewidywaną datę dostawy i notatkę. Nie można jej łączyć z przedsprzedażą.', 'netivo' ),
			'default'     => 'no',
		];

		return $options;
	}

	public function render_preorder_date_input(): void {
		$date_input_html_pattern = '[0-9]{4}-(0[1-9]|1[012])-(0[1-9]|1[0-9]|2[0-9]|3[01])';
		$post_id                 = (int) get_the_ID();
		$preorder_date           = get_post_meta( $post_id, '_nt_preorder_date', true );

		echo '<p class="form-field">
					<label for="_nt_preorder_date">' . esc_html__( 'Data premiery', 'netivo' ) . '</label>
					<input type="text" class="short" name="_nt_preorder_date" id="_nt_preorder_date" value="' . esc_attr( $preorder_date ) . '" placeholder="YYYY-MM-DD" maxlength="10" pattern="' . esc_attr( $date_input_html_pattern ) . '" />
					<span class="description">' . esc_html__( 'Przedsprzedaż jest oznaczana do dnia poprzedzającego datę premiery. Jeśli premiera się przesuwa, zaktualizuj datę.', 'netivo' ) . '</span>
				</p>';

		if ( PreorderProduct::is_preorder_expired( $post_id ) ) {
			echo '<p class="form-field nt-preorder-expired" style="color:#d63638;">'
			     . esc_html__( 'Data premiery minęła – sklep nie oznacza już tego produktu jako przedsprzedaż (brak dopisku w tytule i daty premiery), mimo że opcja „Przedsprzedaż” jest zaznaczona.', 'netivo' )
			     . '</p>';
		}
	}

	public function render_restock_inputs(): void {
		$date_input_html_pattern = '[0-9]{4}-(0[1-9]|1[012])-(0[1-9]|1[0-9]|2[0-9]|3[01])';
		$post_id                 = (int) get_the_ID();
		$restock_date            = (string) get_post_meta( $post_id, '_nt_restock_date', true );
		$restock_note            = (string) get_post_meta( $post_id, '_nt_restock_note', true );

		echo '<div class="options_group nt-restock-fields">
				<p class="form-field">
					<label for="_nt_restock_date">' . esc_html__( 'Przewidywana dostawa', 'netivo' ) . '</label>
					<input type="text" class="short" name="_nt_restock_date" id="_nt_restock_date" value="' . esc_attr( $restock_date ) . '" placeholder="YYYY-MM-DD" maxlength="10" pattern="' . esc_attr( $date_input_html_pattern ) . '" />
					<span class="description">' . esc_html__( 'Tylko informacja dla klienta – data nie kończy ponownej dostawy. Po jej upływie przestaje się wyświetlać.', 'netivo' ) . '</span>
				</p>
				<p class="form-field">
					<label for="_nt_restock_note">' . esc_html__( 'Notatka o ponownej dostawie', 'netivo' ) . '</label>
					<textarea class="short" name="_nt_restock_note" id="_nt_restock_note" rows="3" placeholder="' . esc_attr__( 'np. Produkt wraca do oferty, wysyłka zaraz po dostawie.', 'netivo' ) . '">' . esc_textarea( $restock_note ) . '</textarea>
				</p>';

		if ( PreorderProduct::is_restock_ended( $post_id ) ) {
			echo '<p class="form-field nt-restock-ended" style="color:#d63638;">'
			     . esc_html__( 'Produkt jest już na stanie – sklep nie oznacza go jako ponowna dostawa (brak dopisku w tytule, daty i notatki), mimo że opcja „Ponowna dostawa” jest zaznaczona.', 'netivo' )
			     . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Makes the "Przedsprzedaż" and "Ponowna dostawa" checkboxes mutually exclusive and
	 * shows the restock fields only when the restock checkbox is checked.
	 *
	 * @return void
	 */
	public function render_exclusive_options_script(): void {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( empty( $screen ) || 'product' !== $screen->id ) {
			return;
		}

		echo "<script>
			jQuery( function ( $ ) {
				var preorder = $( '#_nt_preorder' );
				var restock = $( '#_nt_restock' );
				var fields = $( '.nt-restock-fields' );

				function toggleFields() {
					fields.toggle( restock.is( ':checked' ) );
				}

				preorder.on( 'change', function () {
					if ( this.checked ) {
						restock.prop( 'checked', false );
						toggleFields();
					}
				} );

				restock.on( 'change', function () {
					if ( this.checked ) {
						preorder.prop( 'checked', false );
					}
					toggleFields();
				} );

				toggleFields();
			} );
		</script>";
	}

	/**
	 * Updates the product's preorder meta data based on the presence of a specific POST parameter.
	 *
	 * @param \WC_Product $product The WooCommerce product being updated.
	 *
	 * @return void
	 */
	public function save_product( \WC_Product $product ): void {
		$product->update_meta_data( '_nt_preorder', ( isset( $_POST['_nt_preorder'] ) ) ? 'yes' : 'no' );

		$preorder_date = isset( $_POST['_nt_preorder_date'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['_nt_preorder_date'] ) ) ) : '';

		if ( '' === $preorder_date ) {
			$product->delete_meta_data( '_nt_preorder_date' );
		} elseif ( PreorderProduct::is_valid_date( $preorder_date ) ) {
			$product->update_meta_data( '_nt_preorder_date', $preorder_date );
		}
		// A malformed date is ignored, so the previously saved date stays untouched.

		$this->save_restock( $product );
	}

	/**
	 * Saves the restock checkbox, expected delivery date and note. Preorder and restock
	 * are mutually exclusive: if both arrive checked (e.g. JavaScript disabled), preorder
	 * wins and the shop owner is told why.
	 *
	 * @param \WC_Product $product The WooCommerce product being updated.
	 *
	 * @return void
	 */
	protected function save_restock( \WC_Product $product ): void {
		$restock = isset( $_POST['_nt_restock'] );

		if ( $restock && isset( $_POST['_nt_preorder'] ) ) {
			$restock = false;

			if ( class_exists( 'WC_Admin_Meta_Boxes' ) ) {
				\WC_Admin_Meta_Boxes::add_error( __( 'Produkt nie może mieć jednocześnie przedsprzedaży i ponownej dostawy. Zapisano przedsprzedaż, a ponowną dostawę odznaczono.', 'netivo' ) );
			}
		}

		$product->update_meta_data( '_nt_restock', $restock ? 'yes' : 'no' );

		if ( isset( $_POST['_nt_restock_date'] ) ) {
			$restock_date = trim( sanitize_text_field( wp_unslash( $_POST['_nt_restock_date'] ) ) );

			if ( '' === $restock_date ) {
				$product->delete_meta_data( '_nt_restock_date' );
			} elseif ( PreorderProduct::is_valid_date( $restock_date ) ) {
				$product->update_meta_data( '_nt_restock_date', $restock_date );
			}
			// A malformed date is ignored, so the previously saved date stays untouched.
		}

		if ( isset( $_POST['_nt_restock_note'] ) ) {
			$restock_note = trim( sanitize_textarea_field( wp_unslash( $_POST['_nt_restock_note'] ) ) );

			if ( '' === $restock_note ) {
				$product->delete_meta_data( '_nt_restock_note' );
			} else {
				$product->update_meta_data( '_nt_restock_note', $restock_note );
			}
		}
	}
}

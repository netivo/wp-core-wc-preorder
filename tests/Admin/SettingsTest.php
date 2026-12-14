<?php

namespace Netivo\Module\WooCommerce\ProductPreorder\Test\Admin;

use PHPUnit\Framework\TestCase;
use Netivo\Module\WooCommerce\ProductPreorder\Admin\Settings;

class SettingsTest extends TestCase {

	public function test_filter_woocommerce_get_sections_products() {
		$settings = new Settings();
		$sections = [
			'general' => 'General'
		];

		$result = $settings->filter_woocommerce_get_sections_products( $sections );

		$this->assertArrayHasKey( '_nt_manage_preorder', $result );
		$this->assertEquals( 'Ustawienia Preorderu', $result['_nt_manage_preorder'] );
	}

	public function test_filter_woocommerce_get_settings_for_section_wrong_id() {
		$settings          = new Settings();
		$original_settings = [ 'existing' => 'setting' ];

		$result = $settings->filter_woocommerce_get_settings_for_section( $original_settings, 'wrong_section' );

		$this->assertEquals( $original_settings, $result );
	}

	public function test_filter_woocommerce_get_settings_for_section_correct_id() {
		$settings          = new Settings();
		$original_settings = [ 'existing' => 'setting' ];

		$result = $settings->filter_woocommerce_get_settings_for_section( $original_settings, '_nt_manage_preorder' );

		$this->assertNotEquals( $original_settings, $result );
		$this->assertCount( 9, $result );
		$this->assertEquals( 'nt_preorder_settings', $result[0]['id'] );
		$this->assertEquals( 'nt_preorder_text', $result[1]['id'] );
		$this->assertEquals( 'nt_preorder_position', $result[2]['id'] );
		$this->assertEquals( 'nt_preorder_search_terms', $result[3]['id'] );
		$this->assertEquals( 'nt_restock_settings', $result[5]['id'] );
		$this->assertEquals( 'nt_restock_text', $result[6]['id'] );
		$this->assertEquals( '[PONOWNA DOSTAWA]', $result[6]['default'] );
		$this->assertEquals( 'nt_restock_auto_end', $result[7]['id'] );
		$this->assertEquals( 'yes', $result[7]['default'] );
	}
}

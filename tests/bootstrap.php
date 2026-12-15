<?php

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() );
}

/**
 * Mocking WordPress and WooCommerce functions
 */
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		return true;
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = 'default' ) {
		return esc_html( __( $text, $domain ) );
	}
}

if ( ! function_exists( 'get_the_ID' ) ) {
	function get_the_ID() {
		return $GLOBALS['the_id_return'] ?? 123;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return $GLOBALS['is_admin_return'] ?? false;
	}
}

if ( ! function_exists( 'wp_doing_ajax' ) ) {
	function wp_doing_ajax() {
		return $GLOBALS['wp_doing_ajax_return'] ?? false;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value, ...$args ) {
		return $value;
	}
}

if ( ! function_exists( 'is_post_type_archive' ) ) {
	function is_post_type_archive( $post_type = '' ) {
		return $GLOBALS['is_post_type_archive_return'] ?? false;
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $key = '', $single = false ) {
		if ( isset( $GLOBALS['post_meta_map'][ $key ] ) ) {
			return $GLOBALS['post_meta_map'][ $key ];
		}

		return $GLOBALS['post_meta_return'] ?? '';
	}
}

if ( ! function_exists( 'current_time' ) ) {
	function current_time( $type, $gmt = 0 ) {
		return $GLOBALS['current_time_return'] ?? date( $type );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $option, $default = false ) {
		return $GLOBALS['options_return'][ $option ] ?? $default;
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text, $domain = 'default' ) {
		return esc_attr( __( $text, $domain ) );
	}
}

if ( ! function_exists( 'esc_textarea' ) ) {
	function esc_textarea( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'wc_get_product' ) ) {
	function wc_get_product( $product_id ) {
		return $GLOBALS['wc_get_product_return'] ?? false;
	}
}

if ( ! class_exists( 'WC_Product' ) ) {
	class WC_Product {
		public int $validated = 0;

		public function __construct( private int $id = 0, private string $stock_status = 'instock', private string $type = 'simple', private int $parent_id = 0 ) {
		}

		public function get_id() {
			return $this->id;
		}

		public function get_parent_id() {
			return $this->parent_id;
		}

		public function is_type( $type ) {
			return $this->type === $type;
		}

		public function get_stock_status( $context = 'view' ) {
			return $this->stock_status;
		}

		public function validate_props() {
			$this->validated ++;
		}

		public function update_meta_data( $key, $value ) {
		}

		public function delete_meta_data( $key ) {
		}

		public function get_meta( $key, $single = true, $context = 'view' ) {
			return '';
		}
	}
}

if ( ! class_exists( 'WP_Query' ) ) {
	class WP_Query {
		private array $query_vars;
		private bool $main_query;

		public function __construct( array $query_vars = [], bool $main_query = true ) {
			$this->query_vars = $query_vars;
			$this->main_query = $main_query;
		}

		public function is_main_query(): bool {
			return $this->main_query;
		}

		public function get( string $key ) {
			return $this->query_vars[ $key ] ?? null;
		}
	}
}

require_once __DIR__ . '/../vendor/autoload.php';

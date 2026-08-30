<?php
/**
 * Post query builder.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_Query
 */
class Ofnoa_Carousel_Query {

	/**
	 * Run a WP_Query from normalised carousel attributes and return the
	 * resulting posts as a plain array (never a WP_Query, so callers
	 * don't need to worry about resetting global post data).
	 *
	 * @param array $atts Normalised attributes (see Ofnoa_Carousel_Render).
	 * @return WP_Post[]
	 */
	public static function get_posts( $atts ) {
		$args = array(
			'post_type'           => ! empty( $atts['post_type'] ) ? $atts['post_type'] : 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, intval( $atts['posts_per_page'] ) ),
			'offset'              => max( 0, intval( $atts['offset'] ) ),
			'orderby'             => self::sanitize_orderby( $atts['orderby'] ),
			'order'               => 'ASC' === strtoupper( $atts['order'] ) ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		// Explicit post IDs take priority over taxonomy filters, but the
		// requested order (e.g. a hand-picked "featured" sequence) is honoured.
		if ( ! empty( $atts['post_ids'] ) ) {
			$ids = self::parse_ids( $atts['post_ids'] );
			if ( ! empty( $ids ) ) {
				$args['post__in'] = $ids;
				$args['orderby']  = 'post__in' === $atts['orderby'] || empty( $atts['orderby'] ) ? 'post__in' : $args['orderby'];
			}
		}

		if ( ! empty( $atts['exclude_ids'] ) ) {
			$args['post__not_in'] = self::parse_ids( $atts['exclude_ids'] );
		}

		if ( $atts['exclude_current'] && is_singular() ) {
			$current_id            = get_queried_object_id();
			$args['post__not_in']  = array_merge( isset( $args['post__not_in'] ) ? $args['post__not_in'] : array(), array( $current_id ) );
		}

		$tax_query = array();

		if ( ! empty( $atts['categories'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'category',
				'field'    => is_numeric( self::first( $atts['categories'] ) ) ? 'term_id' : 'slug',
				'terms'    => self::parse_list( $atts['categories'] ),
			);
		}

		if ( ! empty( $atts['exclude_categories'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'category',
				'field'    => is_numeric( self::first( $atts['exclude_categories'] ) ) ? 'term_id' : 'slug',
				'terms'    => self::parse_list( $atts['exclude_categories'] ),
				'operator' => 'NOT IN',
			);
		}

		if ( ! empty( $atts['tags'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'slug',
				'terms'    => self::parse_list( $atts['tags'] ),
			);
		}

		if ( count( $tax_query ) > 1 ) {
			$tax_query['relation'] = 'AND';
		}

		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		switch ( $atts['sticky'] ) {
			case 'exclude':
				$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? $args['post__not_in'] : array(), get_option( 'sticky_posts' ) );
				break;
			case 'only':
				$sticky = get_option( 'sticky_posts' );
				if ( empty( $sticky ) ) {
					return array();
				}
				$args['post__in'] = $sticky;
				break;
		}

		/**
		 * Filter the final WP_Query arguments before the carousel query runs.
		 *
		 * @param array $args WP_Query arguments.
		 * @param array $atts Normalised carousel attributes.
		 */
		$args = apply_filters( 'ofnoa_carousel_query_args', $args, $atts );

		$query = new WP_Query( $args );

		return $query->posts;
	}

	/**
	 * Whitelist + map the user-facing `orderby` value to a value WP_Query
	 * understands.
	 *
	 * @param string $orderby Raw orderby value.
	 * @return string
	 */
	private static function sanitize_orderby( $orderby ) {
		$allowed = array( 'date', 'title', 'rand', 'modified', 'comment_count', 'menu_order', 'post__in' );
		return in_array( $orderby, $allowed, true ) ? $orderby : 'date';
	}

	/**
	 * Parse a comma separated string into a trimmed array.
	 *
	 * @param string $value Comma separated values.
	 * @return array
	 */
	private static function parse_list( $value ) {
		return array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
	}

	/**
	 * Parse a comma separated string of IDs into an array of ints.
	 *
	 * @param string $value Comma separated IDs.
	 * @return int[]
	 */
	private static function parse_ids( $value ) {
		return array_filter( array_map( 'intval', explode( ',', (string) $value ) ) );
	}

	/**
	 * First item of a comma separated list, used to sniff whether the
	 * caller supplied term IDs or slugs.
	 *
	 * @param string $value Comma separated values.
	 * @return string
	 */
	private static function first( $value ) {
		$parts = self::parse_list( $value );
		return isset( $parts[0] ) ? $parts[0] : '';
	}
}

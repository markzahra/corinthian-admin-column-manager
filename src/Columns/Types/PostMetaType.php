<?php

namespace Corinthian\Columns\Types;

use Corinthian\Columns\AbstractType;
use Corinthian\Columns\Config;
use Corinthian\Columns\Sortable;
use Corinthian\Screens\Screen;

defined( 'ABSPATH' ) || exit;

/**
 * Any post meta key, shown as text, number, date, image, URL or yes/no.
 */
class PostMetaType extends AbstractType implements Sortable {

	public function key(): string {
		return 'post.meta';
	}

	public function label(): string {
		return __( 'Custom field', 'corinthian-admin-column-manager' );
	}

	public function group(): string {
		return __( 'Custom fields', 'corinthian-admin-column-manager' );
	}

	public function supports( Screen $screen ): bool {
		return 'post' === $screen->object_type();
	}

	public function settings_schema( Screen $screen ): array {
		return array(
			array(
				'name'    => 'meta_key',
				'type'    => 'meta_key',
				'label'   => __( 'Field', 'corinthian-admin-column-manager' ),
				'default' => '',
			),
			array(
				'name'    => 'display',
				'type'    => 'select',
				'label'   => __( 'Show as', 'corinthian-admin-column-manager' ),
				'default' => 'text',
				'options' => array(
					'text'    => __( 'Text', 'corinthian-admin-column-manager' ),
					'number'  => __( 'Number', 'corinthian-admin-column-manager' ),
					'date'    => __( 'Date', 'corinthian-admin-column-manager' ),
					'image'   => __( 'Image', 'corinthian-admin-column-manager' ),
					'url'     => __( 'Link', 'corinthian-admin-column-manager' ),
					'boolean' => __( 'Yes / No', 'corinthian-admin-column-manager' ),
				),
			),
		);
	}

	public function value( int $object_id, Config $config, Screen $screen ): mixed {
		$key = (string) $config->setting( 'meta_key', '' );
		if ( '' === $key ) {
			return null;
		}
		$values = get_post_meta( $object_id, $key, false );
		if ( ! $values ) {
			return null;
		}
		return 1 === count( $values ) ? $values[0] : $values;
	}

	public function render( int $object_id, Config $config, Screen $screen ): string {
		$value = $this->value( $object_id, $config, $screen );
		if ( null === $value || '' === $value ) {
			return parent::render( $object_id, $config, $screen );
		}
		if ( is_array( $value ) || is_object( $value ) ) {
			$flat = array_filter( (array) $value, 'is_scalar' );
			return $flat ? esc_html( implode( ', ', array_map( 'strval', $flat ) ) ) : '<code>' . esc_html__( '(complex value)', 'corinthian-admin-column-manager' ) . '</code>';
		}
		$value = (string) $value;

		switch ( $config->setting( 'display', 'text' ) ) {
			case 'number':
				return is_numeric( $value ) ? esc_html( number_format_i18n( (float) $value, (int) ( fmod( (float) $value, 1 ) ? 2 : 0 ) ) ) : esc_html( $value );
			case 'date':
				$ts = is_numeric( $value ) ? (int) $value : strtotime( $value );
				return $ts ? esc_html( wp_date( (string) get_option( 'date_format' ), $ts ) ) : esc_html( $value );
			case 'image':
				$img = is_numeric( $value ) ? wp_get_attachment_image( (int) $value, array( 60, 60 ) ) : '';
				if ( $img ) {
					return $img;
				}
				return wp_http_validate_url( $value ) ? '<img src="' . esc_url( $value ) . '" alt="" style="max-width:60px;max-height:60px">' : esc_html( $value );
			case 'url':
				return wp_http_validate_url( $value ) ? '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $value ) . '</a>' : esc_html( $value );
			case 'boolean':
				$on = ! in_array( strtolower( $value ), array( '', '0', 'false', 'no', 'off' ), true );
				return $on ? '<span class="dashicons dashicons-yes" aria-label="' . esc_attr__( 'Yes', 'corinthian-admin-column-manager' ) . '"></span>' : '<span class="dashicons dashicons-no-alt" aria-label="' . esc_attr__( 'No', 'corinthian-admin-column-manager' ) . '"></span>';
			default:
				return esc_html( wp_trim_words( $value, 30 ) );
		}
	}

	public function sort_clauses( array $clauses, Config $config, string $order, Screen $screen ): array {
		global $wpdb;
		$key   = (string) $config->setting( 'meta_key', '' );
		$alias = $this->alias( $config );
		if ( '' === $key ) {
			return $clauses;
		}

		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} AS {$alias} ON ({$alias}.post_id = {$wpdb->posts}.ID AND {$alias}.meta_key = %s)", $key ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$clauses['groupby'] = "{$wpdb->posts}.ID";

		$expr = match ( $config->setting( 'display', 'text' ) ) {
			'number'  => "MAX(CAST({$alias}.meta_value AS DECIMAL(30,6)))",
			'date'    => "MAX({$alias}.meta_value)",
			default   => "MAX({$alias}.meta_value)",
		};
		// Empty values always sort last.
		$clauses['orderby'] = "(MAX({$alias}.meta_value) IS NULL OR MAX({$alias}.meta_value) = '') ASC, {$expr} {$order}";
		return $clauses;
	}
}

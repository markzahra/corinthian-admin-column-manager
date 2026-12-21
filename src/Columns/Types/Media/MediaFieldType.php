<?php

namespace Corinthian\Columns\Types\Media;

use Corinthian\Columns\Config;
use Corinthian\Columns\Sortable;
use Corinthian\Screens\Screen;

defined( 'ABSPATH' ) || exit;

/**
 * Attachment columns that sort in SQL: file name, MIME type, alt text, parent and uploader.
 */
class MediaFieldType extends AbstractMediaType implements Sortable {

	public function label(): string {
		return match ( $this->field ) {
			'file_name'   => __( 'File name', 'corinthian-admin-column-manager' ),
			'mime_type'   => __( 'MIME type', 'corinthian-admin-column-manager' ),
			'alt'         => __( 'Alt text', 'corinthian-admin-column-manager' ),
			'attached_to' => __( 'Attached to', 'corinthian-admin-column-manager' ),
			default       => __( 'Uploaded by', 'corinthian-admin-column-manager' ),
		};
	}

	public function group(): string {
		return in_array( $this->field, array( 'file_name', 'mime_type' ), true ) ? __( 'File', 'corinthian-admin-column-manager' ) : parent::group();
	}

	public function value( int $object_id, Config $config, Screen $screen ): mixed {
		$post = get_post( $object_id );
		if ( ! $post ) {
			return null;
		}
		switch ( $this->field ) {
			case 'file_name':
				$file = wp_basename( (string) get_post_meta( $object_id, '_wp_attached_file', true ) );
				return '' !== $file ? $file : null;
			case 'mime_type':
				return $post->post_mime_type;
			case 'alt':
				return (string) get_post_meta( $object_id, '_wp_attachment_image_alt', true );
			case 'attached_to':
				if ( ! $post->post_parent || ! get_post( $post->post_parent ) ) {
					return null;
				}
				$title = get_the_title( $post->post_parent );
				return '' !== $title ? $title : '#' . $post->post_parent;
			default:
				$author = (int) $post->post_author ? get_userdata( (int) $post->post_author ) : false;
				return $author ? $author->display_name : null;
		}
	}

	protected function format( mixed $value, int $object_id, Config $config, Screen $screen ): string {
		$text = is_scalar( $value ) ? (string) $value : '';
		$post = get_post( $object_id );
		if ( 'attached_to' === $this->field && $post ) {
			$url = get_edit_post_link( $post->post_parent, 'raw' );
			return $url ? $this->link( $url, $text ) : esc_html( $text );
		}
		if ( 'uploaded_by' === $this->field && $post ) {
			return $this->link( get_edit_user_link( (int) $post->post_author ), $text );
		}
		return esc_html( $text );
	}

	public function sort_clauses( array $clauses, Config $config, string $order, Screen $screen ): array {
		global $wpdb;
		switch ( $this->field ) {
			case 'file_name':
				$sub  = $this->meta_subselect( $wpdb->postmeta, 'post_id', "{$wpdb->posts}.ID", '_wp_attached_file' );
				$expr = "SUBSTRING_INDEX({$sub}, '/', -1)";
				return $this->order_by( $clauses, $expr, $order, self::blank( $expr ) );
			case 'mime_type':
				$expr = "{$wpdb->posts}.post_mime_type";
				return $this->order_by( $clauses, $expr, $order, self::blank( $expr ) );
			case 'alt':
				$expr = $this->meta_subselect( $wpdb->postmeta, 'post_id', "{$wpdb->posts}.ID", '_wp_attachment_image_alt' );
				return $this->order_by( $clauses, $expr, $order, self::blank( $expr ) );
			case 'attached_to':
				$expr = "(SELECT par.post_title FROM {$wpdb->posts} par WHERE par.ID = {$wpdb->posts}.post_parent AND {$wpdb->posts}.post_parent > 0)";
				return $this->order_by( $clauses, $expr, $order, self::blank( $expr ) );
			default:
				$expr = "(SELECT usr.display_name FROM {$wpdb->users} usr WHERE usr.ID = {$wpdb->posts}.post_author)";
				return $this->order_by( $clauses, $expr, $order, self::blank( $expr ) );
		}
	}
}

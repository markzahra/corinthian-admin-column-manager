<?php

namespace Corinthian\Columns\Types;

use Corinthian\Columns\Config;
use Corinthian\Columns\Sortable;
use Corinthian\Screens\Screen;
use WP_Post;

defined( 'ABSPATH' ) || exit;

class ReadingTimeType extends AbstractPostType implements Sortable {

	public function key(): string {
		return 'post.reading_time';
	}

	public function label(): string {
		return __( 'Reading time', 'corinthian-admin-column-manager' );
	}

	protected function group_slug(): string {
		return 'content';
	}

	protected function supports_post_type( string $post_type ): bool {
		return post_type_supports( $post_type, 'editor' );
	}

	public function settings_schema( Screen $screen ): array {
		return array(
			array(
				'name'    => 'words_per_minute',
				'type'    => 'number',
				'label'   => __( 'Words per minute', 'corinthian-admin-column-manager' ),
				'default' => 200,
			),
		);
	}

	protected function post_value( WP_Post $post, Config $config, Screen $screen ): mixed {
		$words = WordCountMeta::get( $post->ID );
		if ( $words < 1 ) {
			return null;
		}
		$wpm = max( 1, (int) $config->setting( 'words_per_minute', 200 ) );
		return max( 1, (int) ceil( $words / $wpm ) );
	}

	protected function format( mixed $value, int $object_id, Config $config, Screen $screen ): string {
		/* translators: %d: minutes. */
		return esc_html( sprintf( __( '%d min read', 'corinthian-admin-column-manager' ), (int) $value ) );
	}

	public function sort_clauses( array $clauses, Config $config, string $order, Screen $screen ): array {
		$clauses = $this->join_meta( $clauses, $config, WordCountMeta::KEY );
		$expr    = 'MAX(CAST(' . $this->alias( $config ) . '.meta_value AS UNSIGNED))';
		return $this->order_by( $clauses, $expr, $order, "{$expr} IS NULL OR {$expr} = 0" );
	}
}

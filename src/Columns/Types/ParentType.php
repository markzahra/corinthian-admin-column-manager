<?php

namespace Corinthian\Columns\Types;

use Corinthian\Columns\Config;
use Corinthian\Columns\Sortable;
use Corinthian\Screens\Screen;
use WP_Post;

defined( 'ABSPATH' ) || exit;

class ParentType extends AbstractPostType implements Sortable {

	public function key(): string {
		return 'post.parent';
	}

	public function label(): string {
		return __( 'Parent', 'corinthian-admin-column-manager' );
	}

	protected function group_slug(): string {
		return 'hierarchy';
	}

	protected function supports_post_type( string $post_type ): bool {
		return is_post_type_hierarchical( $post_type );
	}

	protected function post_value( WP_Post $post, Config $config, Screen $screen ): mixed {
		return $post->post_parent ? (int) $post->post_parent : null;
	}

	protected function format( mixed $value, int $object_id, Config $config, Screen $screen ): string {
		$parent = (int) $value;
		$title  = esc_html( get_the_title( $parent ) );
		$url    = $this->edit_link( $parent );
		return $url ? '<a href="' . $url . '">' . $title . '</a>' : $title;
	}

	public function sort_clauses( array $clauses, Config $config, string $order, Screen $screen ): array {
		global $wpdb;
		$alias            = $this->alias( $config );
		$col              = "{$alias}.post_title";
		$clauses['join'] .= " LEFT JOIN {$wpdb->posts} AS {$alias} ON {$alias}.ID = {$wpdb->posts}.post_parent";
		return $this->order_by( $clauses, $col, $order, "{$col} IS NULL OR {$col} = ''" );
	}
}

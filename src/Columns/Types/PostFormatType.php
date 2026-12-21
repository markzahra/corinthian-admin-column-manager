<?php

namespace Corinthian\Columns\Types;

use Corinthian\Columns\Config;
use Corinthian\Columns\Sortable;
use Corinthian\Screens\Screen;
use WP_Post;

defined( 'ABSPATH' ) || exit;

class PostFormatType extends AbstractPostType implements Sortable {

	public function key(): string {
		return 'post.format';
	}

	public function label(): string {
		return __( 'Post format', 'corinthian-admin-column-manager' );
	}

	protected function supports_post_type( string $post_type ): bool {
		return post_type_supports( $post_type, 'post-formats' );
	}

	protected function post_value( WP_Post $post, Config $config, Screen $screen ): mixed {
		$format = get_post_format( $post );
		return get_post_format_string( $format ? $format : 'standard' );
	}

	public function sort_clauses( array $clauses, Config $config, string $order, Screen $screen ): array {
		return $this->sort_by_first_term( $clauses, $config, 'post_format', $order );
	}
}

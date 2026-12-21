<?php

namespace Corinthian\Columns\Types\Sites;

use Corinthian\Columns\Config;
use Corinthian\Screens\Screen;

defined( 'ABSPATH' ) || exit;

/**
 * The blogname option. It lives in each site's own options table, so the
 * filter joins a UNION of those tables, limited to the first SITE_CAP sites.
 */
class SiteNameType extends AbstractSiteType {

	public const SITE_CAP = 500;

	public function __construct() {
		parent::__construct( 'name' );
	}

	public function label(): string {
		return __( 'Site name', 'corinthian-admin-column-manager' );
	}

	public function value( int $object_id, Config $config, Screen $screen ): mixed {
		if ( ! $this->site( $object_id ) ) {
			return null;
		}
		return (string) get_blog_option( $object_id, 'blogname', '' );
	}

	protected function format( mixed $value, int $object_id, Config $config, Screen $screen ): string {
		return $this->admin_link( $object_id, is_scalar( $value ) ? (string) $value : '' );
	}
}

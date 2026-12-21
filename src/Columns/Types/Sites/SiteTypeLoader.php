<?php

namespace Corinthian\Columns\Types\Sites;

use Corinthian\Columns\Registry;
use Corinthian\Columns\TypeFactory;

defined( 'ABSPATH' ) || exit;

/**
 * Column types for the network admin sites screen.
 */
final class SiteTypeLoader {

	public static function register( Registry $registry ): void {
		$types = array( TypeFactory::make( SiteNameType::class ), TypeFactory::make( SiteMetaType::class ), TypeFactory::make( SitePostCountType::class ) );
		foreach ( array( 'id', 'domain', 'path' ) as $field ) {
			$types[] = TypeFactory::make( SiteFieldType::class, $field );
		}
		foreach ( array( 'registered', 'last_updated' ) as $field ) {
			$types[] = TypeFactory::make( SiteDateType::class, $field );
		}
		foreach ( SiteFlagType::FLAGS as $field ) {
			$types[] = TypeFactory::make( SiteFlagType::class, $field );
		}
		foreach ( array( 'language', 'admin_email' ) as $field ) {
			$types[] = TypeFactory::make( SiteOptionType::class, $field );
		}
		foreach ( $types as $type ) {
			$registry->add( $type );
		}
	}
}

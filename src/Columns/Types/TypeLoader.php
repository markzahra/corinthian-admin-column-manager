<?php

namespace Corinthian\Columns\Types;

use Corinthian\Columns\Registry;
use Corinthian\Columns\TypeFactory;

defined( 'ABSPATH' ) || exit;

final class TypeLoader {

	public static function register( Registry $registry ): void {
		$registry->add( TypeFactory::make( NativeType::class ) );
		$registry->add( TypeFactory::make( PostMetaType::class ) );

		foreach ( CoreFieldTypes::all() as $type ) {
			$registry->add( $type );
		}
		$registry->add( TypeFactory::make( DateType::class, 'date' ) );
		$registry->add( TypeFactory::make( DateType::class, 'modified' ) );
		$registry->add( TypeFactory::make( AuthorType::class ) );
		$registry->add( TypeFactory::make( TaxonomyType::class ) );
		$registry->add( TypeFactory::make( PostFormatType::class ) );
		$registry->add( TypeFactory::make( StickyType::class ) );
		$registry->add( TypeFactory::make( ParentType::class ) );
		$registry->add( TypeFactory::make( WordCountType::class ) );
		$registry->add( TypeFactory::make( ReadingTimeType::class ) );
		$registry->add( TypeFactory::make( ExcerptType::class ) );
		$registry->add( TypeFactory::make( PermalinkType::class ) );
		$registry->add( TypeFactory::make( LinksCountType::class ) );
		$registry->add( TypeFactory::make( FeaturedImageType::class ) );
		$registry->add( TypeFactory::make( HasFeaturedImageType::class ) );

		WordCountMeta::register();
	}
}

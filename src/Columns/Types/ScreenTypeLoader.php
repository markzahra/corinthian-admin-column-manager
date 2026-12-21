<?php

namespace Corinthian\Columns\Types;

use Corinthian\Columns\Registry;
use Corinthian\Columns\TypeFactory;
use Corinthian\Columns\Types\Comments\CommentDateType;
use Corinthian\Columns\Types\Comments\CommentFieldType;
use Corinthian\Columns\Types\Comments\CommentMetaType;
use Corinthian\Columns\Types\Comments\CommentPostTitleType;
use Corinthian\Columns\Types\Comments\CommentTextType;
use Corinthian\Columns\Types\Media\MediaDetailType;
use Corinthian\Columns\Types\Media\MediaExifType;
use Corinthian\Columns\Types\Media\MediaFieldType;
use Corinthian\Columns\Types\Media\MediaMeta;
use Corinthian\Columns\Types\Media\MediaMetricType;
use Corinthian\Columns\Types\Terms\TermFieldType;
use Corinthian\Columns\Types\Terms\TermMetaType;
use Corinthian\Columns\Types\Terms\TermTextType;
use Corinthian\Columns\Types\Users\UserAvatarType;
use Corinthian\Columns\Types\Users\UserCapabilitiesType;
use Corinthian\Columns\Types\Users\UserCommentCountType;
use Corinthian\Columns\Types\Users\UserDateType;
use Corinthian\Columns\Types\Users\UserFieldType;
use Corinthian\Columns\Types\Users\UserLastLoginType;
use Corinthian\Columns\Types\Users\UserMetaType;
use Corinthian\Columns\Types\Users\UserNameMetaType;
use Corinthian\Columns\Types\Users\UserPostCountType;
use Corinthian\Columns\Types\Users\UserProfileType;
use Corinthian\Columns\Types\Users\UserRolesType;

defined( 'ABSPATH' ) || exit;

/**
 * Column types for the users, media, comments and taxonomy term screens.
 */
final class ScreenTypeLoader {

	public static function register( Registry $registry ): void {
		$types = array(
			TypeFactory::make( UserDateType::class ),
			TypeFactory::make( UserRolesType::class ),
			TypeFactory::make( UserCapabilitiesType::class ),
			TypeFactory::make( UserAvatarType::class ),
			TypeFactory::make( UserPostCountType::class ),
			TypeFactory::make( UserCommentCountType::class ),
			TypeFactory::make( UserMetaType::class ),
			TypeFactory::make( UserLastLoginType::class ),
			TypeFactory::make( CommentDateType::class ),
			TypeFactory::make( CommentPostTitleType::class ),
			TypeFactory::make( CommentMetaType::class ),
			TypeFactory::make( TermMetaType::class ),
		);
		foreach ( array( 'id', 'username', 'display_name', 'email', 'website' ) as $field ) {
			$types[] = TypeFactory::make( UserFieldType::class, $field );
		}
		foreach ( array( 'nickname', 'description', 'rich_editing', 'admin_color', 'locale' ) as $field ) {
			$types[] = TypeFactory::make( UserProfileType::class, $field );
		}
		foreach ( array( 'first_name', 'last_name' ) as $field ) {
			$types[] = TypeFactory::make( UserNameMetaType::class, $field );
		}
		foreach ( array( 'id', 'author', 'author_email', 'author_ip', 'status', 'type' ) as $field ) {
			$types[] = TypeFactory::make( CommentFieldType::class, $field );
		}
		foreach ( array( 'parent', 'word_count' ) as $field ) {
			$types[] = TypeFactory::make( CommentTextType::class, $field );
		}
		foreach ( array( 'author_url', 'excerpt', 'user_agent' ) as $field ) {
			$types[] = TypeFactory::make( CommentTextType::class, $field );
		}
		foreach ( array( 'id', 'name', 'slug', 'post_count', 'parent' ) as $field ) {
			$types[] = TypeFactory::make( TermFieldType::class, $field );
		}
		foreach ( array( 'link', 'depth' ) as $field ) {
			$types[] = TypeFactory::make( TermTextType::class, $field );
		}
		$types[] = TypeFactory::make( TermTextType::class, 'description' );
		foreach ( array( 'file_name', 'mime_type', 'alt', 'attached_to', 'uploaded_by' ) as $field ) {
			$types[] = TypeFactory::make( MediaFieldType::class, $field );
		}
		foreach ( array( 'file_size', 'width', 'height' ) as $field ) {
			$types[] = TypeFactory::make( MediaMetricType::class, $field );
		}
		foreach ( array( 'dimensions', 'url', 'sizes' ) as $field ) {
			$types[] = TypeFactory::make( MediaDetailType::class, $field );
		}
		foreach ( array( 'caption', 'description', 'featured_count' ) as $field ) {
			$types[] = TypeFactory::make( MediaDetailType::class, $field );
		}
		foreach ( array( 'camera', 'aperture', 'iso', 'shutter', 'focal_length', 'created' ) as $field ) {
			$types[] = TypeFactory::make( MediaExifType::class, $field );
		}

		foreach ( $types as $type ) {
			$registry->add( $type );
		}

		add_filter( 'wp_update_attachment_metadata', array( MediaMeta::class, 'forget' ), 10, 2 );
	}
}

<?php

namespace Corinthian\Columns\Types\Users;

use Corinthian\Columns\Config;
use Corinthian\Screens\Screen;

defined( 'ABSPATH' ) || exit;

/**
 * Profile fields stored as user meta: names, biography and editing preferences.
 */
class UserProfileType extends AbstractUserType {

	public function label(): string {
		return match ( $this->field ) {
			'first_name'  => __( 'First name', 'corinthian-admin-column-manager' ),
			'last_name'   => __( 'Last name', 'corinthian-admin-column-manager' ),
			'nickname'    => __( 'Nickname', 'corinthian-admin-column-manager' ),
			'description' => __( 'Biography', 'corinthian-admin-column-manager' ),
			'rich_editing' => __( 'Visual editor', 'corinthian-admin-column-manager' ),
			'admin_color' => __( 'Admin color scheme', 'corinthian-admin-column-manager' ),
			default       => __( 'Language', 'corinthian-admin-column-manager' ),
		};
	}

	public function value( int $object_id, Config $config, Screen $screen ): mixed {
		$value = get_user_meta( $object_id, $this->field, true );
		if ( 'rich_editing' === $this->field ) {
			return 'false' === $value ? 'false' : 'true';
		}
		if ( 'admin_color' === $this->field && '' === $value ) {
			return 'fresh';
		}
		return is_scalar( $value ) ? (string) $value : null;
	}

	protected function format( mixed $value, int $object_id, Config $config, Screen $screen ): string {
		$text = is_scalar( $value ) ? (string) $value : '';
		return match ( $this->field ) {
			'description'  => esc_html( wp_trim_words( $text, 30 ) ),
			'rich_editing' => esc_html( 'true' === $text ? __( 'Yes', 'corinthian-admin-column-manager' ) : __( 'No', 'corinthian-admin-column-manager' ) ),
			default        => esc_html( $text ),
		};
	}
}

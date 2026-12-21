<?php

namespace Corinthian\Columns\Types\Users;

use Corinthian\Columns\Config;
use Corinthian\Screens\Screen;

defined( 'ABSPATH' ) || exit;

class UserRolesType extends AbstractUserType {

	public function __construct() {
		parent::__construct( 'roles' );
	}

	public function label(): string {
		return __( 'Role(s)', 'corinthian-admin-column-manager' );
	}

	public function value( int $object_id, Config $config, Screen $screen ): mixed {
		$user = get_userdata( $object_id );
		if ( ! $user ) {
			return null;
		}
		$names = wp_roles()->role_names;
		$out   = array();
		foreach ( $user->roles as $role ) {
			$out[] = isset( $names[ $role ] ) ? translate_user_role( $names[ $role ] ) : $role;
		}
		return $out;
	}
}

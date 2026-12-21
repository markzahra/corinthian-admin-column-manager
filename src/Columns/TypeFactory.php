<?php

namespace Corinthian\Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the built-in column types, letting an add-on swap in a subclass.
 */
final class TypeFactory {

	/**
	 * @template T of ColumnType
	 * @param class-string<T> $type_class
	 * @return T
	 */
	public static function make( string $type_class, mixed ...$args ): ColumnType {
		/**
		 * Filters the class a built-in column type is built from.
		 *
		 * The replacement must extend the original class and take the same
		 * constructor arguments. Anything else is ignored.
		 *
		 * @param string            $type_class Class name.
		 * @param array<int, mixed> $args       Constructor arguments.
		 */
		$use = apply_filters( 'corinthian_type_class', $type_class, $args );
		if ( ! is_string( $use ) || ! is_a( $use, $type_class, true ) ) {
			$use = $type_class;
		}
		return new $use( ...$args );
	}
}

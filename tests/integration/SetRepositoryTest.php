<?php

use Corinthian\Plugin;

final class SetRepositoryTest extends WP_UnitTestCase {

	public function test_free_form_settings_are_cleaned_as_text(): void {
		$set = Plugin::instance()->sets->save(
			array(
				'screen'   => 'post:post',
				'title'    => 'Clean',
				'columns'  => array(
					array(
						'id'       => 'meta',
						'type'     => 'post.meta',
						'settings' => array(
							'meta_key' => '<script>alert(1)</script>_price',
							'display'  => 'number',
							'nested'   => array(
								'size' => 3,
								'on'   => true,
							),
						),
					),
				),
				'settings' => array(
					'formatting' => array(
						array(
							'column' => 'meta',
							'value'  => '<img src=x onerror=alert(1)>Sale',
						),
					),
				),
			)
		);

		$column = $set->columns[0]->settings;
		$this->assertSame( '_price', $column['meta_key'] );
		$this->assertSame( 'number', $column['display'] );
		$this->assertSame(
			array(
				'size' => 3,
				'on'   => true,
			),
			$column['nested']
		);
		$this->assertSame( 'Sale', $set->settings['formatting'][0]['value'] );
		$this->assertSame( 'meta', $set->settings['formatting'][0]['column'] );
	}
}

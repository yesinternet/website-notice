<?php
/**
 * The message post type and its fields (PostType).
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice\Tests;

use WebsiteNotice\PostType;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Registration, meta, sanitising and labels.
 */
final class Post_Type_Test extends WP_UnitTestCase {

	/**
	 * The type and its fields, as `init` registers them: older versions of WordPress's test
	 * library unregister every meta key after each test.
	 */
	public function set_up(): void {
		parent::set_up();
		if ( ! registered_meta_key_exists( 'post', PostType::ACTIVE, PostType::NAME ) ) {
			PostType::register();
		}
	}

	/**
	 * Private (no front-end page), in the admin and the REST API, with an order field.
	 */
	public function test_registered_private_with_admin_and_rest(): void {
		$type = get_post_type_object( PostType::NAME );

		$this->assertNotNull( $type );
		$this->assertFalse( $type->public );
		$this->assertFalse( $type->publicly_queryable );
		$this->assertTrue( $type->exclude_from_search );
		$this->assertTrue( $type->show_ui );
		$this->assertTrue( $type->show_in_rest );
		$this->assertSame( PostType::NAME, $type->rest_base );
		$this->assertFalse( $type->has_archive );
		$this->assertFalse( $type->rewrite );
		$this->assertFalse( $type->query_var );
		$this->assertSame( 'dashicons-megaphone', $type->menu_icon );
		$this->assertSame( 'Website Notice', $type->labels->menu_name );
		foreach ( array( 'title', 'editor', 'page-attributes', 'custom-fields' ) as $feature ) {
			$this->assertTrue( post_type_supports( PostType::NAME, $feature ), $feature );
		}
	}

	/**
	 * The three fields, in the REST API.
	 */
	public function test_meta_registered_in_rest(): void {
		$keys = get_registered_meta_keys( 'post', PostType::NAME );

		$this->assertSame( 'boolean', $keys[ PostType::ACTIVE ]['type'] );
		$this->assertSame( 'string', $keys[ PostType::START ]['type'] );
		$this->assertSame( 'string', $keys[ PostType::END ]['type'] );
		foreach ( array( PostType::ACTIVE, PostType::START, PostType::END ) as $key ) {
			$this->assertTrue( (bool) $keys[ $key ]['show_in_rest'], $key );
			$this->assertTrue( $keys[ $key ]['single'], $key );
		}
	}

	/**
	 * Dates are stored as YYYY-MM-DD or not at all.
	 */
	public function test_dates_are_sanitised(): void {
		$this->assertSame( '2026-10-01', PostType::sanitize_date( '2026-10-01' ) );
		$this->assertSame( '2026-10-01', PostType::sanitize_date( ' 2026-10-01 ' ) );
		$this->assertSame( '', PostType::sanitize_date( '2026-02-30' ) );
		$this->assertSame( '', PostType::sanitize_date( 'tomorrow' ) );
		$this->assertSame( '', PostType::sanitize_date( '1/10/2026' ) );
		$this->assertSame( '', PostType::sanitize_date( array( '2026-10-01' ) ) );

		$id = self::factory()->post->create( array( 'post_type' => PostType::NAME ) );
		update_post_meta( $id, PostType::START, '2026-13-01' );
		$this->assertSame( '', get_post_meta( $id, PostType::START, true ) );
	}

	/**
	 * An editor saves the fields through the REST API; a subscriber can't.
	 */
	public function test_rest_saves_meta_for_editors_only(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$request = new WP_REST_Request( 'POST', '/wp/v2/' . PostType::NAME );
		$request->set_body_params(
			array(
				'title'   => 'Sale',
				'content' => 'Sale today',
				'status'  => 'publish',
				'meta'    => array(
					PostType::ACTIVE => true,
					PostType::START  => '2026-10-01',
				),
			)
		);
		$response = rest_do_request( $request );

		$this->assertSame( 201, $response->get_status() );
		$id = $response->get_data()['id'];
		$this->assertTrue( rest_sanitize_boolean( get_post_meta( $id, PostType::ACTIVE, true ) ) );
		$this->assertSame( '2026-10-01', get_post_meta( $id, PostType::START, true ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( 403, rest_do_request( $request )->get_status() );
	}

	/**
	 * A message shows on every page, so only Editors and Administrators manage them: Authors
	 * and Contributors can't create, edit, publish or read one, nor see the menu.
	 *
	 * @dataProvider roles
	 *
	 * @param string $role    The user's role.
	 * @param bool   $manages Whether that role manages messages.
	 */
	public function test_only_editors_and_up_manage_messages( string $role, bool $manages ): void {
		$id   = self::factory()->post->create(
			array(
				'post_type'   => PostType::NAME,
				'post_status' => 'publish',
			)
		);
		$user = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $user );
		$own = self::factory()->post->create(
			array(
				'post_type'   => PostType::NAME,
				'post_status' => 'draft',
				'post_author' => $user,
			)
		);
		$cap = get_post_type_object( PostType::NAME )->cap;

		$this->assertSame( $manages, current_user_can( $cap->edit_posts ), 'menu and new messages' );
		$this->assertSame( $manages, current_user_can( $cap->publish_posts ), 'publish' );
		$this->assertSame( $manages, current_user_can( 'edit_post', $id ), "another's message" );
		$this->assertSame( $manages, current_user_can( 'edit_post', $own ), 'own message' );
		$this->assertSame( $manages, current_user_can( 'delete_post', $own ), 'delete own message' );

		$request = new WP_REST_Request( 'POST', '/wp/v2/' . PostType::NAME );
		$request->set_body_params(
			array(
				'content' => 'Sale today',
				'status'  => 'publish',
				'meta'    => array( PostType::ACTIVE => true ),
			)
		);
		$this->assertSame( $manages ? 201 : 403, rest_do_request( $request )->get_status(), 'REST create' );
		$this->assertSame( $manages ? 200 : 403, rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/' . PostType::NAME ) )->get_status(), 'REST read' );
	}

	/**
	 * Roles and whether they manage messages.
	 *
	 * @return array<string, array{0: string, 1: bool}>
	 */
	public static function roles(): array {
		return array(
			'administrator' => array( 'administrator', true ),
			'editor'        => array( 'editor', true ),
			'author'        => array( 'author', false ),
			'contributor'   => array( 'contributor', false ),
		);
	}

	/**
	 * Messages are read through the REST API only by those who manage them: an anonymous
	 * visitor can't see upcoming or switched-off messages and their dates.
	 */
	public function test_rest_read_needs_managers(): void {
		self::factory()->post->create(
			array(
				'post_type'   => PostType::NAME,
				'post_status' => 'publish',
				'meta_input'  => array( PostType::START => '2030-11-28' ),
			)
		);
		$id = self::factory()->post->create(
			array(
				'post_type'   => PostType::NAME,
				'post_status' => 'publish',
			)
		);

		wp_set_current_user( 0 );
		$this->assertSame( 401, rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/' . PostType::NAME ) )->get_status() );
		$this->assertSame( 401, rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/' . PostType::NAME . '/' . $id ) )->get_status() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( 403, rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/' . PostType::NAME ) )->get_status() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$response = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/' . PostType::NAME ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertCount( 2, $response->get_data() );
	}

	/**
	 * The title is only a name for the admin list.
	 */
	public function test_title_placeholder(): void {
		$message = get_post( self::factory()->post->create( array( 'post_type' => PostType::NAME ) ) );
		$post    = get_post( self::factory()->post->create() );

		$this->assertSame( 'Name (only in this list)', apply_filters( 'enter_title_here', 'Add title', $message ) );
		$this->assertSame( 'Add title', apply_filters( 'enter_title_here', 'Add title', $post ) );
	}

	/**
	 * The edit screen's notices speak of messages and link to no front-end page.
	 */
	public function test_updated_messages(): void {
		$messages = apply_filters( 'post_updated_messages', array() );

		$this->assertSame( 'Message updated.', $messages[ PostType::NAME ][1] );
		$this->assertSame( 'Message published.', $messages[ PostType::NAME ][6] );
		foreach ( $messages[ PostType::NAME ] as $text ) {
			$this->assertStringNotContainsString( '<a ', (string) $text );
		}
	}
}

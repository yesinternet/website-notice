<?php
/**
 * The REST API's messages endpoint, for editors only.
 *
 * @package WebsiteNotice
 */

namespace WebsiteNotice;

use WP_Error;
use WP_REST_Posts_Controller;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Core lets anyone read a published post of a type in the REST API, even a private type. A
 * message with a future start date, or switched off, isn't meant to be seen yet: reading them
 * needs the type's edit capability (Editors and up). Visitors see messages only in the bar.
 */
final class RestController extends WP_REST_Posts_Controller {

	/**
	 * Listing messages.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		return self::can_read() ?? parent::get_items_permissions_check( $request );
	}

	/**
	 * Reading one message.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return true|WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		return self::can_read() ?? parent::get_item_permissions_check( $request );
	}

	/**
	 * An error for those who don't manage messages; null to let core decide the rest.
	 */
	private static function can_read(): ?WP_Error {
		if ( current_user_can( get_post_type_object( PostType::NAME )->cap->edit_posts ) ) {
			return null;
		}
		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to read messages.', 'website-notice' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
}

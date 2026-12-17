<?php
/**
 * Cloudflare cache purge (#505).
 *
 * Reads the API token and zone ID from wp-config.php constants, so neither
 * ever lands in the database or the repo:
 *
 *     define( 'KT_CLOUDFLARE_API_TOKEN', '...' ); // Zone → Cache Purge, kateandtoms.com only.
 *     define( 'KT_CLOUDFLARE_ZONE_ID', '...' );
 *
 * @package Kate_Toms_Core
 */

if ( ! class_exists( 'Kate_Toms_Cloudflare' ) ) {

	/**
	 * Purges the whole Cloudflare zone and remembers when it was last done.
	 */
	class Kate_Toms_Cloudflare {

		/**
		 * Option holding the last purge: { time, user, ok, message }.
		 *
		 * @var string
		 */
		public const LAST_OPTION = 'kt_cloudflare_last_purge';

		/**
		 * Cloudflare API base URL.
		 *
		 * @var string
		 */
		private const API = 'https://api.cloudflare.com/client/v4/zones/';

		/**
		 * Whether both constants are set.
		 *
		 * @return bool
		 */
		public static function is_configured() {
			return '' !== self::token() && '' !== self::zone_id();
		}

		/**
		 * Purge everything in the zone.
		 *
		 * @return true|WP_Error
		 */
		public static function purge_everything() {
			if ( ! self::is_configured() ) {
				return new WP_Error( 'kt_cloudflare_not_configured', __( 'Cloudflare is not configured.', 'kate-toms-core' ) );
			}

			$response = wp_remote_post(
				self::API . rawurlencode( self::zone_id() ) . '/purge_cache',
				array(
					'timeout' => 15,
					'headers' => array(
						'Authorization' => 'Bearer ' . self::token(),
						'Content-Type'  => 'application/json',
					),
					'body'    => wp_json_encode( array( 'purge_everything' => true ) ),
				)
			);

			$result = self::parse_response( $response );
			self::remember( $result );

			return $result;
		}

		/**
		 * The last purge, or null if none recorded.
		 *
		 * @return array|null
		 */
		public static function last_purge() {
			$last = get_option( self::LAST_OPTION );
			return is_array( $last ) ? $last : null;
		}

		/**
		 * Turn the HTTP response into true or a WP_Error with Cloudflare's message.
		 *
		 * @param array|WP_Error $response From wp_remote_post().
		 * @return true|WP_Error
		 */
		private static function parse_response( $response ) {
			if ( is_wp_error( $response ) ) {
				return new WP_Error( 'kt_cloudflare_http', $response->get_error_message() );
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( 200 === $code && is_array( $body ) && ! empty( $body['success'] ) ) {
				return true;
			}

			$message = '';
			if ( is_array( $body ) && ! empty( $body['errors'][0]['message'] ) ) {
				$message = (string) $body['errors'][0]['message'];
			}
			if ( '' === $message ) {
				/* translators: %d: HTTP status code. */
				$message = sprintf( __( 'Cloudflare returned HTTP %d.', 'kate-toms-core' ), $code );
			}

			return new WP_Error( 'kt_cloudflare_api', $message );
		}

		/**
		 * Store the outcome for the screen.
		 *
		 * @param true|WP_Error $result Purge result.
		 * @return void
		 */
		private static function remember( $result ) {
			$user = wp_get_current_user();
			update_option(
				self::LAST_OPTION,
				array(
					'time'    => time(),
					'user'    => $user->exists() ? $user->display_name : '',
					'ok'      => true === $result,
					'message' => is_wp_error( $result ) ? $result->get_error_message() : '',
				),
				false
			);
		}

		/**
		 * API token from wp-config.php.
		 *
		 * @return string
		 */
		private static function token() {
			return defined( 'KT_CLOUDFLARE_API_TOKEN' ) ? trim( (string) KT_CLOUDFLARE_API_TOKEN ) : '';
		}

		/**
		 * Zone ID from wp-config.php.
		 *
		 * @return string
		 */
		private static function zone_id() {
			return defined( 'KT_CLOUDFLARE_ZONE_ID' ) ? trim( (string) KT_CLOUDFLARE_ZONE_ID ) : '';
		}
	}
}

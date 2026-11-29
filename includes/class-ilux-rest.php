<?php
/**
 * REST API used by the app (namespace ilux/v1). Mirrors the document API the
 * app used in Claude: doc get/set/delete, collection listing, next invoice number.
 */

defined( 'ABSPATH' ) || exit;

final class ILUX_Rest {

	const NS        = 'ilux/v1';
	const MAX_BYTES = 8388608; // 8 MB per document

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function can() {
		return ILUX_Invoice_Plugin::user_can();
	}

	public static function routes() {
		$path_arg = array(
			'path' => array(
				'required' => true,
				'type'     => 'string',
			),
		);
		register_rest_route(
			self::NS,
			'/doc',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'get_doc' ),
					'permission_callback' => array( __CLASS__, 'can' ),
					'args'                => $path_arg,
				),
				array(
					'methods'             => 'PUT',
					'callback'            => array( __CLASS__, 'put_doc' ),
					'permission_callback' => array( __CLASS__, 'can' ),
					'args'                => $path_arg,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'delete_doc' ),
					'permission_callback' => array( __CLASS__, 'can' ),
					'args'                => $path_arg,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/docs',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'list_docs' ),
				'permission_callback' => array( __CLASS__, 'can' ),
				'args'                => array(
					'collection' => array(
						'required' => true,
						'type'     => 'string',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/next-number',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'next_number' ),
				'permission_callback' => array( __CLASS__, 'can' ),
			)
		);
	}

	private static function no_cache( $res ) {
		$res->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		return $res;
	}

	public static function get_doc( WP_REST_Request $req ) {
		$p = ILUX_Store::parse_path( $req->get_param( 'path' ) );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		return self::no_cache( new WP_REST_Response( array( 'data' => ILUX_Store::get( $p[0], $p[1] ) ) ) );
	}

	public static function put_doc( WP_REST_Request $req ) {
		$p = ILUX_Store::parse_path( $req->get_param( 'path' ) );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		$body = (string) $req->get_body();
		if ( strlen( $body ) > self::MAX_BYTES ) {
			return new WP_Error( 'ilux_too_large', 'Document is too large.', array( 'status' => 413 ) );
		}
		// Decode as objects (not arrays) so empty objects stay {} exactly as the app wrote them.
		$in = json_decode( $body );
		if ( ! is_object( $in ) || ! isset( $in->data ) || ! is_object( $in->data ) ) {
			return new WP_Error( 'ilux_bad_body', 'Expected {"data": {...}}.', array( 'status' => 400 ) );
		}
		$res = ILUX_Store::put( $p[0], $p[1], $in->data );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return self::no_cache( new WP_REST_Response( array( 'ok' => true ) ) );
	}

	public static function delete_doc( WP_REST_Request $req ) {
		$p = ILUX_Store::parse_path( $req->get_param( 'path' ) );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		ILUX_Store::delete( $p[0], $p[1] );
		return self::no_cache( new WP_REST_Response( array( 'ok' => true ) ) );
	}

	public static function list_docs( WP_REST_Request $req ) {
		$c = (string) $req->get_param( 'collection' );
		if ( ! ILUX_Store::valid_collection( $c ) ) {
			return new WP_Error( 'ilux_bad_collection', 'Unknown collection.', array( 'status' => 400 ) );
		}
		return self::no_cache( new WP_REST_Response( array( 'docs' => ILUX_Store::all( $c ) ) ) );
	}

	public static function next_number() {
		$n = ILUX_Store::take_number();
		if ( is_wp_error( $n ) ) {
			return $n;
		}
		return self::no_cache( new WP_REST_Response( array( 'number' => $n ) ) );
	}
}

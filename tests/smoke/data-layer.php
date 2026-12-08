<?php
/**
 * Smoke test for the v4 data layer, migrator, and REST permissions.
 *
 * Runs without WordPress: core functions, posts/meta, and the 3.x tables are
 * faked in memory. Usage: php tests/smoke/data-layer.php <plugin-dir>
 *
 * Replaced by PHPUnit + wp-env integration tests during Phase 1/2.
 *
 * @package Pg360
 */

// phpcs:ignoreFile -- Test harness with intentionally compact fakes.
define( 'WPINC', 'wp-includes' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'DAY_IN_SECONDS', 86400 );
$plugin = $argv[1] ?? dirname( __DIR__, 2 );

class WP_Error { public $code; public $msg; public $data;
	function __construct( $c = '', $m = '', $d = null ) { $this->code = $c; $this->msg = $m; $this->data = $d; }
	function add_data( $d ) { $this->data = $d; } function get_error_message() { return $this->msg; } }
#[AllowDynamicProperties]
class WP_Post { function __construct( $a ) { foreach ( $a as $k => $v ) { $this->$k = $v; } } }
class WP_REST_Request implements ArrayAccess { private $p; private $m; private $r;
	function __construct( $p, $m = 'POST', $r = '' ) { $this->p = $p; $this->m = $m; $this->r = $r; }
	function get_method() { return $this->m; } function get_route() { return $this->r; }
	function offsetExists( $o ): bool { return isset( $this->p[ $o ] ); }
	function offsetGet( $o ): mixed { return $this->p[ $o ] ?? null; }
	function offsetSet( $o, $v ): void {} function offsetUnset( $o ): void {} }
class WP_REST_Server { const READABLE = 'GET'; const CREATABLE = 'POST'; const EDITABLE = 'POST'; const DELETABLE = 'DELETE'; }
class Pg360_Post_Type { const POST_TYPE = 'pg360_project'; }

$GLOBALS['posts'] = array(); $GLOBALS['meta'] = array(); $GLOBALS['next_post'] = 5000;
$GLOBALS['caps'] = array(); $GLOBALS['uid'] = 0; $GLOBALS['deleted_atts'] = array(); $GLOBALS['att_owner'] = array();
$GLOBALS['options'] = array(); $GLOBALS['uuid'] = 0;

function is_wp_error( $x ) { return $x instanceof WP_Error; }
function __( $s ) { return $s; }
function absint( $v ) { return abs( (int) $v ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return (string) $s; }
function sanitize_key( $s ) { return strtolower( (string) $s ); }
function sanitize_title( $s ) { return strtolower( preg_replace( '/[^a-z0-9]+/i', '-', trim( (string) $s ) ) ); }
function esc_url_raw( $u, $protocols = null ) { $scheme = strtolower( (string) parse_url( (string) $u, PHP_URL_SCHEME ) ); return ( $protocols && $scheme && ! in_array( $scheme, $protocols, true ) ) ? '' : (string) $u; }
function current_time() { return '2026-12-08 00:00:00'; }
function get_option( $k, $d = false ) { return $GLOBALS['options'][ $k ] ?? $d; }
function update_option( $k, $v ) { $GLOBALS['options'][ $k ] = $v; return true; }
function sanitize_hex_color( $c ) { return preg_match( '/^#([0-9a-f]{3}){1,2}$/i', (string) $c ) ? $c : null; }
function add_action( ...$a ) {}
function add_filter( ...$a ) {}
function add_shortcode( $tag, $cb ) { $GLOBALS['shortcodes'][ $tag ] = $cb; }
function shortcode_exists( $tag ) { return isset( $GLOBALS['shortcodes'][ $tag ] ); }
function wp_basename( $p ) { return basename( (string) $p ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function get_transient() { return false; } function set_transient() {} function delete_transient() {}
function wp_generate_uuid4() { return 'k' . ( ++$GLOBALS['uuid'] ); }
function wp_attachment_is_image( $id ) { return $id > 0 && $id < 900; }
function wp_get_attachment_url( $id ) { return $id > 0 && $id < 900 ? "https://x/img-$id.jpg" : false; }
function wp_get_attachment_metadata( $id ) {
	if ( 30 === $id ) { return array( 'width' => 4000, 'height' => 1000 ); }
	if ( 50 === $id ) {
		return array( 'width' => 3000, 'height' => 2000, 'sizes' => array(
			'thumbnail'    => array( 'file' => 'shoe-150x150.jpg', 'width' => 150, 'height' => 150 ),
			'medium_large' => array( 'file' => 'shoe-768x512.jpg', 'width' => 768, 'height' => 512 ),
			'large'        => array( 'file' => 'shoe-1024x683.jpg', 'width' => 1024, 'height' => 683 ),
			'1536x1536'    => array( 'file' => 'shoe-1536x1024.jpg', 'width' => 1536, 'height' => 1024 ),
			'2048x2048'    => array( 'file' => 'shoe-2048x1365.jpg', 'width' => 2048, 'height' => 1365 ),
		) );
	}
	return array( 'width' => 1600, 'height' => 900 );
}
function wp_list_pluck( $list, $field ) { return array_map( fn( $i ) => $i[ $field ], $list ); }
function update_postmeta_cache( $ids ) {}
function trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }
function attachment_url_to_postid( $url ) { return preg_match( '/img-(\d+)\.jpg$/', $url, $m ) ? (int) $m[1] : 0; }
function get_current_user_id() { return $GLOBALS['uid']; }
function current_user_can( $cap, $id = null ) {
	$caps = $GLOBALS['caps'];
	if ( in_array( $cap, array( 'edit_post', 'delete_post' ), true ) ) {
		if ( isset( $GLOBALS['posts'][ $id ] ) ) {
			return in_array( 'edit_others_posts', $caps, true ) || ( (int) $GLOBALS['posts'][ $id ]['post_author'] === $GLOBALS['uid'] && in_array( 'upload_files', $caps, true ) );
		}
		return in_array( 'edit_others_posts', $caps, true ) || ( $GLOBALS['att_owner'][ $id ] ?? -1 ) === $GLOBALS['uid'];
	}
	return in_array( $cap, $caps, true ); }
function wp_delete_attachment( $id ) { $GLOBALS['deleted_atts'][] = $id; }
function rest_authorization_required_code() { return 403; }
function rest_ensure_response( $r ) { return $r; }
// Posts.
function wp_insert_post( $a, $err = false ) {
	$id = ++$GLOBALS['next_post'];
	$GLOBALS['posts'][ $id ] = array( 'ID' => $id, 'post_type' => $a['post_type'], 'post_status' => $a['post_status'], 'post_title' => $a['post_title'], 'post_name' => sanitize_title( $a['post_title'] ), 'post_author' => $a['post_author'] ?? 0, 'post_date' => $a['post_date'] ?? '2026-12-08 00:00:00' );
	foreach ( $a['meta_input'] ?? array() as $k => $v ) { update_post_meta( $id, $k, $v ); }
	return $id; }
function wp_update_post( $a ) { $GLOBALS['posts'][ $a['ID'] ] = array_merge( $GLOBALS['posts'][ $a['ID'] ], $a ); return $a['ID']; }
function wp_delete_post( $id ) { unset( $GLOBALS['posts'][ $id ], $GLOBALS['meta'][ $id ] ); return true; }
function get_post( $id ) { return isset( $GLOBALS['posts'][ $id ] ) ? new WP_Post( $GLOBALS['posts'][ $id ] ) : null; }
function get_post_type( $id ) { return $GLOBALS['posts'][ $id ]['post_type'] ?? false; }
function get_post_meta( $id, $k, $single = true ) { return $GLOBALS['meta'][ $id ][ $k ] ?? ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; return true; }
function get_posts( $q ) {
	$out = array();
	foreach ( array_reverse( $GLOBALS['posts'], true ) as $id => $p ) {
		if ( $p['post_type'] !== $q['post_type'] ) continue;
		if ( 'any' !== $q['post_status'] && $p['post_status'] !== $q['post_status'] ) continue;
		if ( isset( $q['meta_key'] ) && (string) ( $GLOBALS['meta'][ $id ][ $q['meta_key'] ] ?? '' ) !== (string) $q['meta_value'] ) continue;
		if ( isset( $q['title'] ) && $p['post_title'] !== $q['title'] ) continue;
		if ( isset( $q['name'] ) && $p['post_name'] !== $q['name'] ) continue;
		$out[] = ( ( $q['fields'] ?? '' ) === 'ids' ) ? $id : new WP_Post( $p );
	}
	return -1 === ( $q['posts_per_page'] ?? -1 ) ? $out : array_slice( $out, 0, $q['posts_per_page'] );
}

// Legacy tables (3.x schema with AuthorID; one project from 2.x without SortOrder rows' AttachmentID).
class FakeDB {
	public $prefix = 'wp_'; public $postmeta = 'wp_postmeta'; public $posts = 'wp_posts';
	public $t;
	function __construct() {
		$this->t = array(
			'wp_pg360_project_details'    => array(
				12 => array( 'ID' => 12, 'ProjectName' => 'Shoe', 'ShortCode' => 'prodgraphy-Shoe', 'AuthorID' => 7, 'CreationTime' => '2025-01-01 10:00:00', 'NoOfLayer' => 1, 'Speed' => 0, 'DisplayControlBtn' => "\x01", 'EnableZoom' => "\x00", 'saleText' => 'SALE', 'FilterSettings' => '{"brightness":120}', '360Type' => 'non-loop' ),
				13 => array( 'ID' => 13, 'ProjectName' => 'Empty', 'ShortCode' => 'prodgraphy-Empty', 'AuthorID' => 0 ),
				14 => array( 'ID' => 14, 'ProjectName' => 'Pano', 'ShortCode' => 'prodgraphy-Pano', 'AuthorID' => 0 ),
			),
			'wp_pg360_images_details'     => array(
				1 => array( 'ImageID' => 1, 'ProjectID' => 12, 'AttachmentID' => 0, 'ImageURL' => 'https://x/img-21.jpg', 'Width' => 1600, 'Height' => 900, 'SortOrder' => 1 ),
				2 => array( 'ImageID' => 2, 'ProjectID' => 12, 'AttachmentID' => 22, 'ImageURL' => 'https://x/img-22.jpg', 'Width' => 1600, 'Height' => 900, 'SortOrder' => 0 ),
				3 => array( 'ImageID' => 3, 'ProjectID' => 12, 'AttachmentID' => 0, 'ImageURL' => 'https://old.cdn/frame.jpg', 'Width' => 1600, 'Height' => 900, 'SortOrder' => 2 ),
				4 => array( 'ImageID' => 4, 'ProjectID' => 14, 'AttachmentID' => 30, 'ImageURL' => 'https://x/img-30.jpg', 'Width' => 4000, 'Height' => 1000, 'SortOrder' => 0 ),
			),
			'wp_pg360_annotation_details' => array(
				1 => array( 'AnnotationID' => 1, 'Project360ID' => 12, 'AnnotationTitle' => 'Sole', 'PosX' => 50.0, 'PosY' => 50.0, 'XArray' => '', 'YArray' => '', 'FrameIndex' => 2, 'AnnotationView' => 0, 'AnnotationDisplay' => 1 ),
				2 => array( 'AnnotationID' => 2, 'Project360ID' => 12, 'AnnotationTitle' => 'Old v2', 'PosX' => 50.0, 'PosY' => 50.0, 'XArray' => '10,20', 'YArray' => '5,6', 'FrameIndex' => 0 ),
				3 => array( 'AnnotationID' => 3, 'Project360ID' => 12, 'AnnotationTitle' => 'Corner', 'PosX' => 0.0, 'PosY' => 12.5, 'XArray' => '', 'FrameIndex' => 0 ),
				4 => array( 'AnnotationID' => 4, 'Project360ID' => 14, 'AnnotationTitle' => 'Pano pin', 'PosX' => 30.0, 'PosY' => 40.0, 'XArray' => '', 'AnnotationDisplay' => 0 ),
			),
		);
	}
	function prepare( $q, ...$a ) { foreach ( $a as $v ) { $q = preg_replace_callback( '/%[dsi]/', fn( $m ) => '%i' === $m[0] ? '`' . $v . '`' : ( '%d' === $m[0] ? (string) (int) $v : "'" . $v . "'" ), $q, 1 ); } return $q; }
	function esc_like( $s ) { return $s; }
	function get_var( $q ) { if ( preg_match( "/SHOW TABLES LIKE '(\w+)'/", $q, $m ) ) return isset( $this->t[ $m[1] ] ) ? $m[1] : null; return null; }
	function get_col( $q ) {
		if ( preg_match( '/SHOW COLUMNS FROM `(\w+)`/', $q, $m ) ) { $cols = array(); foreach ( $this->t[ $m[1] ] as $r ) { $cols += array_flip( array_keys( $r ) ); } return array_keys( $cols ); }
		if ( preg_match( '/SELECT ID FROM `(\w+)`/', $q, $m ) ) return array_keys( $this->t[ $m[1] ] );
		return array(); }
	function get_row( $q, $o ) { preg_match( '/WHERE ID > (\d+)/', $q, $m ); foreach ( $this->t['wp_pg360_project_details'] as $id => $r ) { if ( $id > (int) $m[1] ) return $r; } return null; }
	function get_results( $q, $o = null ) {
		if ( str_contains( $q, 'wp_postmeta' ) ) { $out = array(); foreach ( $GLOBALS['meta'] as $pid => $m ) { if ( ! empty( $m['_pg360_legacy_tag'] ) && 'publish' === ( $GLOBALS['posts'][ $pid ]['post_status'] ?? '' ) ) $out[] = (object) array( 'post_id' => $pid, 'meta_value' => $m['_pg360_legacy_tag'] ); } return $out; }
		preg_match( '/FROM `(\w+)` WHERE (\w+) = (\d+)/', $q, $m );
		$rows = array_values( array_filter( $this->t[ $m[1] ], fn( $r ) => (int) ( $r[ $m[2] ] ?? 0 ) === (int) $m[3] ) );
		if ( str_contains( $q, 'SortOrder ASC' ) ) usort( $rows, fn( $a, $b ) => $a['SortOrder'] <=> $b['SortOrder'] );
		return $rows; }
}
$GLOBALS['wpdb'] = new FakeDB();

require $plugin . '/includes/class-pg360-settings.php';
require $plugin . '/includes/class-pg360-db.php';
require $plugin . '/includes/class-pg360-rest.php';
require $plugin . '/includes/class-pg360-migrator.php';
require $plugin . '/includes/class-pg360-renderer.php';
require $plugin . '/includes/class-pg360-shortcode-button.php';
require $plugin . '/includes/class-pg360-woocommerce.php';

$fails = 0;
function check( $label, $cond ) { global $fails; echo ( $cond ? 'PASS ' : 'FAIL ' ) . $label . "\n"; if ( ! $cond ) $fails++; }

// ---------- Migration ----------
// ---------- Settings: 3.x options -> pg360_settings ----------
$GLOBALS['options'] += array( 'pg360_watermark' => 'Old WM', 'pg360_preloader_color' => '#00aa55', 'pg360_rotation_speed' => '0', 'pg360_enable_zoom' => '0', 'pg360_ctl_btn_color' => 'not-a-color' );
check( 'settings migrated from 3.x options', 'Old WM' === Pg360_Settings::get( 'watermarkText' ) && '#00aa55' === Pg360_Settings::get( 'accentColor' ) && 0 === Pg360_Settings::get( 'speed' ) && false === Pg360_Settings::get( 'zoom' ) );
check( 'invalid legacy value falls back to default', '#1e293b' === Pg360_Settings::get( 'controlsColor' ) && is_array( get_option( 'pg360_settings' ) ) );
check( 'legacy names still readable (bools as 1/0)', '0' === Pg360_DB::get_option( 'pg360_enable_zoom' ) && 'Old WM' === Pg360_DB::get_option( 'pg360_watermark' ) );
$clean = Pg360_Settings::sanitize( array( 'width' => 500, 'loopType' => 'evil', 'watermarkOpacity' => '0.3', 'unknown' => 1, 'interactive' => 'off' ) );
check( 'sanitize clamps, validates enums, drops unknown keys', 100 === $clean['width'] && 'loops' === $clean['loopType'] && 0.3 === $clean['watermarkOpacity'] && ! isset( $clean['unknown'] ) && false === $clean['interactive'] );
Pg360_Settings::override( array( 'saleColor' => '#123456' ) );
check( 'preview override applies until cleared', '#123456' === Pg360_Settings::get( 'saleColor' ) );
Pg360_Settings::clear_overrides();
check( 'override cleared', '#ef4444' === Pg360_Settings::get( 'saleColor' ) );

Pg360_Migrator::schedule();
check( 'schedule marks pending when legacy tables exist', 'pending' === get_option( 'pg360_migration' )['state'] );
$state = Pg360_Migrator::run_batch();
$r = $state['report'];
check( 'migration finishes', 'done' === $state['state'] );
check( 'two projects migrated, empty one reported', 2 === $r['migrated'] && 1 === $r['empty'] && 1 === count( array_filter( $r['notes'], fn( $n ) => str_contains( $n, 'no frames' ) ) ) );

$shoe_id = Pg360_DB::resolve_project_id( 12 );
check( 'legacy ID 12 resolves to new post', $shoe_id > 5000 );
$p = Pg360_DB::get_project( $shoe_id );
check( 'title, owner, date carried over', 'Shoe' === $p['ProjectName'] && 7 === $p['AuthorID'] && '2025-01-01 10:00:00' === $p['CreationTime'] );
check( 'frames keep SortOrder order', array( 'https://x/img-22.jpg', 'https://x/img-21.jpg', 'https://old.cdn/frame.jpg' ) === array_column( $p['images'], 'ImageURL' ) );
check( 'url-only frame linked to its attachment', 21 === $p['images'][1]['AttachmentID'] && 1 === $r['frames_linked'] );
check( 'unmatched legacy frame kept with url + size', 0 === $p['images'][2]['AttachmentID'] && 1600 === $p['images'][2]['Width'] && 1 === $r['frames_unlinked'] );
check( 'bit(1) booleans converted', 1 === $p['DisplayControlBtn'] && 0 === $p['EnableZoom'] );
check( 'settings carried over', 'SALE' === $p['saleText'] && 0 === $p['Speed'] && 'non-loop' === $p['360Type'] && 120 === $p['FilterSettings']['brightness'] );
check( 'legacy tag + LegacyID exposed', 'prodgraphy-Shoe' === $p['ShortCode'] && 12 === $p['LegacyID'] );
check( 'legacy shortcode map', array( 'prodgraphy-Shoe', 'prodgraphy-Pano' ) === array_keys( Pg360_DB::get_shortcode_map() ) );
check( 'lookup by legacy tag / bare name / title', Pg360_DB::get_project_by_identifier( 'prodgraphy-Shoe' )['ID'] === $shoe_id && Pg360_DB::get_project_by_identifier( 'Shoe' )['ID'] === $shoe_id );

$by_title = array_column( $p['annotations'], null, 'AnnotationTitle' );
// 16:9 frame letterboxed in 4:3 studio: image spans y 12.5%..87.5% of studio, full width.
check( 'centre hotspot stays centred in image space', 50.0 == $by_title['Sole']['PosX'] && 50.0 == $by_title['Sole']['PosY'] && 2 === $by_title['Sole']['FrameIndex'] );
check( 'studio y=12.5% (top edge of image) maps to image y=0', 0.0 == $by_title['Corner']['PosX'] && 0.0 == $by_title['Corner']['PosY'] );
check( 'v2 hotspot flagged for review', 1 === $r['hotspots_review'] && ! empty( $GLOBALS['meta'][ $shoe_id ]['_pg360_hotspots'][1]['needs_review'] ) );
$pano = Pg360_DB::get_project( Pg360_DB::resolve_project_id( 14 ) );
// 4:1 strip in a 16:9 viewport: viewport x=30% is 30 * (16/9) / 4 = 13.33% of the image.
check( 'panorama hotspot converted to image %', 13.33 == $pano['annotations'][0]['PosX'] && 40.0 == $pano['annotations'][0]['PosY'] );
check( '3.x hotspot saved with AnnotationDisplay=0 stays visible', 1 === $pano['annotations'][0]['AnnotationDisplay'] );
check( 'panorama x wraps around the strip', array( 0.0, 100.0 ) === Pg360_Migrator::panorama_to_image( 225, 120, 4000, 1000 ) );

// ---------- Viewer mode + responsive sources ----------
check( 'auto mode: one image = panorama, several = spin', 'panorama' === Pg360_Renderer::resolve_mode( $pano ) && 'spin' === Pg360_Renderer::resolve_mode( $p ) );
Pg360_DB::update_project( $pano['ID'], array( 'Mode' => 'sphere' ) );
check( 'mode saved and validated', 'sphere' === Pg360_DB::get_project( $pano['ID'] )['Mode'] && ! is_wp_error( Pg360_DB::update_project( $pano['ID'], array( 'Mode' => 'evil' ) ) ) && 'auto' === Pg360_DB::get_project( $pano['ID'] )['Mode'] );
check( 'spin with one frame falls back to still', 'still' === Pg360_Renderer::resolve_mode( array( 'Mode' => 'spin', 'images' => array( 1 ) ) ) );
$fs = Pg360_Renderer::frame_sources( array( array( 'AttachmentID' => 50, 'ImageURL' => 'https://x/up/shoe.jpg', 'Width' => 3000, 'Height' => 2000 ), array( 'AttachmentID' => 0, 'ImageURL' => 'https://cdn/a.jpg', 'Width' => 0, 'Height' => 0 ) ) );
check( 'sources: core sizes smallest first, no crops, original last', array( 768, 1024, 1536, 2048, 3000 ) === array_column( $fs[0]['set'], 1 ) && 'https://x/up/shoe-768x512.jpg' === $fs[0]['set'][0][0] && 'https://x/up/shoe.jpg' === $fs[0]['set'][4][0] );
check( 'sources: url-only frame has just the original', array( array( 'https://cdn/a.jpg', 0 ) ) === $fs[1]['set'] );
check( 'pick_source picks smallest sharp enough', 'https://x/up/shoe-1536x1024.jpg' === Pg360_Renderer::pick_source( $fs[0], 1100 ) && 'https://x/up/shoe.jpg' === Pg360_Renderer::pick_source( $fs[0], 5000 ) );

$posts_before = count( $GLOBALS['posts'] );
update_option( 'pg360_migration', array( 'state' => 'pending', 'last_id' => 0 ) );
Pg360_Migrator::run_batch();
check( 'running again does not duplicate projects', count( $GLOBALS['posts'] ) === $posts_before );

// ---------- Data layer ----------
$GLOBALS['uid'] = 7; $GLOBALS['caps'] = array( 'upload_files' );
$new = Pg360_DB::create_project( 'Red shoe – side', array( 11, 12, 950 ), array( 'Speed' => 55, 'NoOfLayer' => 1 ) );
$np  = Pg360_DB::get_project( $new );
check( 'create: free-text title, owner, non-images dropped', 'Red shoe – side' === $np['ProjectName'] && 7 === $np['AuthorID'] && 2 === count( $np['images'] ) );
check( 'create: overrides applied, defaults for the rest', 55 === $np['Speed'] && 1 === $np['DisplayControlBtn'] && 0 === $np['EnableZoom'] );

// ---------- v4 editor payloads ----------
Pg360_DB::update_project( $new, array( 'hotspots' => array(
	array( 'AnnotationID' => 5, 'AnnotationTitle' => 'Kept', 'PosX' => 10, 'PosY' => 20, 'FrameIndex' => 2, 'FrameEnd' => 6 ),
	array( 'AnnotationID' => 5, 'AnnotationTitle' => 'Dupe id', 'AnnotationUrl' => 'javascript:alert(1)' ),
	array( 'AnnotationTitle' => 'New', 'FrameIndex' => 4, 'FrameEnd' => 1 ),
) ) );
$hs = Pg360_DB::get_project( $new )['annotations'];
check( 'hotspots replaced: ids kept / reassigned', array( 5, 6, 7 ) === array_column( $hs, 'AnnotationID' ) );
check( 'frame range kept; inverted range dropped', 6 === $hs[0]['FrameEnd'] && null === $hs[2]['FrameEnd'] );
check( 'unsafe hotspot URL removed', '' === $hs[1]['AnnotationUrl'] );
$prev = Pg360_DB::preview_project( array( 'ProjectName' => 'Draft', 'saleText' => 'NEW', 'frames' => array( array( 'attachment_id' => 11 ) ), 'hotspots' => array() ), $new );
check( 'preview builds an unsaved project', 'Draft' === $prev['ProjectName'] && 'NEW' === $prev['saleText'] && 1 === count( $prev['images'] ) && 'Red shoe – side' === Pg360_DB::get_project( $new )['ProjectName'] );
check( 'preview without frames is null', null === Pg360_DB::preview_project( array( 'frames' => array() ) ) );
$dup = Pg360_DB::duplicate_project( $new );
$dp  = Pg360_DB::get_project( $dup );
check( 'duplicate copies frames, settings, hotspots', 'Red shoe – side (copy)' === $dp['ProjectName'] && 2 === count( $dp['images'] ) && 3 === count( $dp['annotations'] ) && 55 === $dp['Speed'] );
check( 'thumbnail and filename exposed', '' !== $dp['Thumbnail'] && 'img-11.jpg' === $dp['images'][0]['Filename'] );
Pg360_DB::delete_project( $dup );

Pg360_DB::update_project( $shoe_id, array( 'frames' => array( array( 'image_id' => $p['images'][2]['ImageID'] ), array( 'attachment_id' => 40 ), array( 'image_id' => 'bogus' ) ) ) );
$p2 = Pg360_DB::get_project( $shoe_id );
check( 'frames-only update keeps settings', 'SALE' === $p2['saleText'] && 1 === $p2['DisplayControlBtn'] && 'Shoe' === $p2['ProjectName'] );
check( 'frames-only update keeps legacy frame, adds new, drops removed', array( 'https://old.cdn/frame.jpg', 'https://x/img-40.jpg' ) === array_column( $p2['images'], 'ImageURL' ) );
check( 'empty frame list rejected', is_wp_error( Pg360_DB::update_project( $shoe_id, array( 'frames' => array( array( 'image_id' => 'nope' ) ) ) ) ) );

$aid = Pg360_DB::add_annotation( $shoe_id, array( 'AnnotationTitle' => 'Lace', 'PosX' => 140, 'PosY' => 10, 'AnnotationIcon' => 'evil' ) );
$p3  = Pg360_DB::get_project( $shoe_id );
$lace = array_column( $p3['annotations'], null, 'AnnotationTitle' )['Lace'];
check( 'hotspot add: new id, clamped, icon allow-listed', 4 === $aid && 100.0 == $lace['PosX'] && 'pin' === $lace['AnnotationIcon'] );
check( 'hotspot delete by id', Pg360_DB::delete_annotation( $shoe_id, $aid ) && ! Pg360_DB::delete_annotation( $shoe_id, 999 ) );

// ---------- Permissions ----------
$rest = new Pg360_REST();
$GLOBALS['uid'] = 7; $GLOBALS['caps'] = array( 'upload_files' );
check( 'owner can edit migrated project', true === $rest->can_edit_project( new WP_REST_Request( array( 'id' => $shoe_id ) ) ) );
$GLOBALS['uid'] = 8;
check( 'other author forbidden', 403 === $rest->can_edit_project( new WP_REST_Request( array( 'id' => $shoe_id ) ) )->data['status'] );
check( 'ownerless (pre-3.0.1) project forbidden for author', is_wp_error( $rest->can_edit_project( new WP_REST_Request( array( 'id' => $pano['ID'] ) ) ) ) );
$GLOBALS['caps'] = array( 'upload_files', 'edit_others_posts' );
check( 'editor can edit any', true === $rest->can_edit_project( new WP_REST_Request( array( 'id' => $pano['ID'] ) ) ) );
check( 'non-project ID is 404', 404 === $rest->can_edit_project( new WP_REST_Request( array( 'id' => 12 ) ) )->data['status'] );

$GLOBALS['uid'] = 7; $GLOBALS['caps'] = array( 'upload_files' ); $GLOBALS['att_owner'] = array( 11 => 7, 12 => 5 );
Pg360_DB::delete_project( $new, true );
check( 'delete: only own media removed, project gone', array( 11 ) === $GLOBALS['deleted_atts'] && null === Pg360_DB::get_project( $new ) );

// ---------- Phase 4: shortcodes, block options, WooCommerce ----------
$GLOBALS['shortcodes'] = array();
check( 'legacy tags found on demand', array( 'prodgraphy-Shoe' ) === pg360_gallery_shortcode_button::find_legacy_tags( 'Hi [prodgraphy-Shoe] [prodgraphy-Nope] [pg360 id="1"] [prodgraphy-Shoe]' ) );
check( 'no brackets, no lookup', array() === pg360_gallery_shortcode_button::find_legacy_tags( 'plain text' ) );
$sc = new pg360_gallery_shortcode_button();
$sc->prepare_legacy_shortcodes( '<p>[prodgraphy-Pano]</p>' );
check( 'only legacy tags used in the content get registered', array( 'prodgraphy-Pano' ) === array_keys( $GLOBALS['shortcodes'] ) );
check( 'aspect ratio sanitised', '16 / 9' === Pg360_Renderer::sanitize_ratio( '16/9' ) && '4 / 3' === Pg360_Renderer::sanitize_ratio( '4:3' ) && '' === Pg360_Renderer::sanitize_ratio( '0/3' ) && '' === Pg360_Renderer::sanitize_ratio( '1/1;}body{' ) && '' === Pg360_Renderer::sanitize_ratio( array() ) );
check( 'WooCommerce display mode allow-listed', 'button' === Pg360_WooCommerce::sanitize_display( 'button' ) && 'gallery' === Pg360_WooCommerce::sanitize_display( 'evil' ) );

echo $fails ? "\n$fails FAILED\n" : "\nALL PASSED\n";
exit( $fails ? 1 : 0 );

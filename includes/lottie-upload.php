<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Allow Lottie animation uploads (.json) in the Media Library, for administrators.
 *
 * WordPress does not accept .json uploads at all, so a Lottie logo (the Preloader's animated logo,
 * the Lottie element) could only be given as a URL. Same two steps as the .riv upload (riv-upload.php),
 * but narrower, because JSON is a general format:
 *  - only users who can manage options get the type;
 *  - the file must parse as JSON and look like a Lottie animation (`v`, `layers`, `w`, `h`), so other
 *    JSON files keep WordPress's normal refusal;
 *  - at most 8 MB.
 * Filterable off via `fw_lottie_allow_uploads`.
 */

if ( ! function_exists( 'upw_lottie_content_ok' ) ) {
	/** True when the file is a Lottie animation: a JSON object with the version, layers and size keys. */
	function upw_lottie_content_ok( $file ) {
		if ( ! is_string( $file ) || ! is_readable( $file ) ) { return false; }
		$size = filesize( $file );
		if ( ! $size || $size > 8 * 1024 * 1024 ) { return false; }
		$j = json_decode( (string) file_get_contents( $file ), true );
		return is_array( $j ) && isset( $j['v'], $j['layers'], $j['w'], $j['h'] ) && is_array( $j['layers'] );
	}
}

if ( ! function_exists( 'upw_lottie_upload_allowed' ) ) {
	/** Whether the current user may upload Lottie JSON. */
	function upw_lottie_upload_allowed() {
		return apply_filters( 'fw_lottie_allow_uploads', true ) && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
	}
}

add_filter( 'upload_mimes', function ( $mimes ) {
	if ( upw_lottie_upload_allowed() ) { $mimes['json'] = 'application/json'; }
	return $mimes;
} );

// The media frame's type filter and the upload field read the global map (see riv-upload.php).
add_filter( 'mime_types', function ( $mimes ) {
	if ( ! isset( $mimes['json'] ) && upw_lottie_upload_allowed() ) { $mimes['json'] = 'application/json'; }
	return $mimes;
} );

add_filter( 'wp_check_filetype_and_ext', function ( $data, $file, $filename ) {
	if ( ! preg_match( '/\.json$/i', (string) $filename ) ) { return $data; }
	if ( ! upw_lottie_upload_allowed() ) { return $data; } // our allowance is not in play: WordPress decides
	if ( ! upw_lottie_content_ok( $file ) ) {
		// An administrator's .json that is not a Lottie animation: refuse it, so the allowance stays narrow.
		$data['ext'] = false; $data['type'] = false;
		return $data;
	}
	$data['ext']  = 'json';
	$data['type'] = 'application/json';
	return $data;
}, 10, 3 );

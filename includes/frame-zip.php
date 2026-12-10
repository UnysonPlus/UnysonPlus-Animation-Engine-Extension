<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Frame zips — a whole image sequence uploaded as ONE .zip attachment.
 *
 * The zip stays a single Media Library item; its pictures are unpacked once, in order, into
 * uploads/unysonplus/sequences/<attachment id>/ (never as attachments) and listed in frames.json.
 * The list remembers the zip's size and date, so replacing the file unpacks it again, and deleting
 * the attachment deletes its frames.
 *
 * Only real raster pictures come out: names inside the zip are never used as paths (frames are
 * renumbered), every file is checked by content, and the count and sizes are capped.
 */

if ( ! function_exists( 'upw_frame_zip_dir' ) ) {
	/** array( path, url ) of one zip's unpacked frames. */
	function upw_frame_zip_dir( $attachment_id ) {
		$dir = fw_upw_uploads_dir( 'sequences/' . (int) $attachment_id );
		return $dir;
	}
}

if ( ! function_exists( 'upw_frame_zip_limits' ) ) {
	/** Filterable caps: frames per zip, MB per frame, MB in all (unpacked). */
	function upw_frame_zip_limits() {
		return apply_filters( 'upw_frame_zip_limits', array( 'frames' => 600, 'frame_mb' => 8, 'total_mb' => 250 ) );
	}
}

if ( ! function_exists( 'upw_frame_zip_frames' ) ) {
	/**
	 * The ordered frame URLs of a zip attachment, unpacking it the first time.
	 *
	 * @return string[]|WP_Error
	 */
	function upw_frame_zip_frames( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$file          = $attachment_id ? get_attached_file( $attachment_id ) : '';
		if ( ! $file || strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) !== 'zip' || ! is_readable( $file ) ) {
			return new WP_Error( 'no_zip', __( 'The frames zip could not be read. Upload it again.', 'fw' ) );
		}
		$dir   = upw_frame_zip_dir( $attachment_id );
		$stamp = filesize( $file ) . '-' . filemtime( $file );
		$read  = function () use ( $dir, $stamp ) {
			$json = $dir['path'] . '/frames.json';
			$list = is_file( $json ) ? json_decode( (string) file_get_contents( $json ), true ) : null;
			return is_array( $list ) && isset( $list['stamp'] ) && $list['stamp'] === $stamp ? $list : null;
		};

		$list = $read();
		if ( ! $list ) {
			// One visitor at a time unpacks; anyone else in those seconds sees no frames yet.
			$lock = 'upw_frame_zip_' . $attachment_id;
			if ( get_transient( $lock ) ) {
				return new WP_Error( 'busy', __( 'The frames are being unpacked. Reload in a moment.', 'fw' ) );
			}
			set_transient( $lock, 1, 2 * MINUTE_IN_SECONDS );
			$names = upw_frame_zip_unpack( $file, $dir['path'] );
			$list  = array( 'stamp' => $stamp );
			if ( is_wp_error( $names ) ) {
				$list['error'] = $names->get_error_message();
			} else {
				$list['frames'] = $names;
			}
			// A failure is remembered too, so a bad zip is not opened again on every page view.
			if ( wp_mkdir_p( $dir['path'] ) ) {
				file_put_contents( $dir['path'] . '/frames.json', wp_json_encode( $list ) );
			}
			delete_transient( $lock );
		}
		if ( ! empty( $list['error'] ) ) {
			return new WP_Error( 'unpack', $list['error'] );
		}
		$v    = substr( md5( $stamp ), 0, 6 ); // replaced zip = fresh URLs past any cache
		$urls = array();
		foreach ( (array) ( isset( $list['frames'] ) ? $list['frames'] : array() ) as $name ) {
			$urls[] = $dir['url'] . '/' . $name . '?v=' . $v;
		}
		return $urls;
	}
}

if ( ! function_exists( 'upw_frame_zip_unpack' ) ) {
	/**
	 * Unpacks a zip's pictures as 0001.webp, 0002.webp… in natural order of their names in the zip.
	 *
	 * @return string[]|WP_Error the written file names, in order.
	 */
	function upw_frame_zip_unpack( $zip_path, $dest ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'no_ziparchive', __( 'This server cannot open zip files (the PHP zip extension is off).', 'fw' ) );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $zip_path ) ) {
			return new WP_Error( 'bad_zip', __( 'The zip could not be opened.', 'fw' ) );
		}
		$limits  = upw_frame_zip_limits();
		$entries = array();
		$total   = 0;
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$st = $zip->statIndex( $i );
			if ( ! $st ) { continue; }
			$base = basename( str_replace( '\\', '/', $st['name'] ) );
			// Folders, hidden files and the copies a Mac adds (__MACOSX/._frame.png) are not frames.
			if ( $base === '' || $base[0] === '.' || strpos( $st['name'], '__MACOSX' ) === 0 ) { continue; }
			if ( ! preg_match( '/\.(webp|jpe?g|png|avif)$/i', $base ) ) { continue; }
			if ( $st['size'] > $limits['frame_mb'] * MB_IN_BYTES ) {
				$zip->close();
				/* translators: 1: file name, 2: megabytes */
				return new WP_Error( 'big_frame', sprintf( __( '%1$s in the zip is larger than %2$d MB. Make the frames smaller.', 'fw' ), $base, $limits['frame_mb'] ) );
			}
			$total             += $st['size'];
			$entries[ $i ]      = $st['name'];
		}
		if ( ! $entries ) {
			$zip->close();
			return new WP_Error( 'empty', __( 'No pictures were found in the zip (WebP, JPG, PNG or AVIF).', 'fw' ) );
		}
		if ( count( $entries ) > $limits['frames'] || $total > $limits['total_mb'] * MB_IN_BYTES ) {
			$zip->close();
			/* translators: 1: number of frames, 2: megabytes */
			return new WP_Error( 'too_many', sprintf( __( 'The zip is too large: up to %1$d frames and %2$d MB unpacked.', 'fw' ), $limits['frames'], $limits['total_mb'] ) );
		}
		natcasesort( $entries );

		upw_frame_zip_clear( $dest );
		if ( ! wp_mkdir_p( $dest ) ) {
			$zip->close();
			return new WP_Error( 'mkdir', __( 'The frames folder could not be created in uploads.', 'fw' ) );
		}
		$types = array( 'image/webp' => 'webp', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/avif' => 'avif' );
		$names = array();
		foreach ( array_keys( $entries ) as $i ) {
			$bytes = $zip->getFromIndex( $i );
			if ( ! is_string( $bytes ) || $bytes === '' ) { continue; }
			// Named by what the file IS, not by what it says it is.
			$mime = '';
			if ( substr( $bytes, 4, 8 ) === 'ftypavif' ) {
				$mime = 'image/avif'; // getimagesize only knows AVIF from PHP 8.1
			} else {
				$info = @getimagesizefromstring( $bytes );
				$mime = $info ? $info['mime'] : '';
			}
			if ( ! isset( $types[ $mime ] ) ) { continue; }
			$name = sprintf( '%04d.%s', count( $names ) + 1, $types[ $mime ] );
			if ( false !== file_put_contents( $dest . '/' . $name, $bytes ) ) { $names[] = $name; }
		}
		$zip->close();
		return $names ? $names : new WP_Error( 'empty', __( 'No pictures were found in the zip (WebP, JPG, PNG or AVIF).', 'fw' ) );
	}
}

if ( ! function_exists( 'upw_frame_zip_clear' ) ) {
	/** Removes one zip's unpacked frames (only the files this code writes). */
	function upw_frame_zip_clear( $dir ) {
		if ( ! is_dir( $dir ) ) { return; }
		foreach ( (array) scandir( $dir ) as $f ) {
			if ( $f === 'frames.json' || preg_match( '/^\d{4}\.(webp|jpg|png|avif)$/', $f ) ) { wp_delete_file( $dir . '/' . $f ); }
		}
		@rmdir( $dir );
	}
}

add_action( 'delete_attachment', function ( $id ) {
	if ( 'application/zip' === get_post_mime_type( $id ) ) {
		$dir = upw_frame_zip_dir( $id );
		upw_frame_zip_clear( $dir['path'] );
	}
} );

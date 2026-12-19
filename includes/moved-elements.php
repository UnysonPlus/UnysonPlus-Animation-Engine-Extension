<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Elements that moved out of this extension into the Shortcodes Library.
 *
 * Since 1.6.24 the elements most sites use once, or never, are downloaded from the Shortcodes Library. A site
 * that already uses one must not lose it with the update, so this extension carries each of them packed in
 * moved-elements/<slug>.pack (a zip), and the first request after the update unpacks the ones the site uses
 * into the shortcodes folder, beside the Library's own downloads. From then on they are ordinary downloads:
 * backed up, put back after an update, updated and deleted from the Library. It needs no connection, and it
 * works however the files got here (the Extensions manager, an upload, FTP).
 */

if ( ! function_exists( 'upw_anim_element_uri' ) ) {
	/**
	 * The address of an element's folder, wherever it is installed (static.php runs without the shortcode object).
	 *
	 * @param string $dir the element's folder
	 * @return string no trailing slash
	 */
	function upw_anim_element_uri( $dir ) {
		$sc = fw_ext( 'shortcodes' )->get_shortcode( str_replace( '-', '_', basename( $dir ) ) );
		return $sc ? $sc->get_declared_URI() : untrailingslashit( plugins_url( '', $dir . '/static.php' ) );
	}
}

if ( ! function_exists( 'upw_anim_moved_elements_used' ) ) {
	/**
	 * Which of these shortcode tags appear anywhere on this site: pages, templates, menus, widgets, settings.
	 * It looks for the bare tag, so it can only find too many, never too few. One pass over each table.
	 *
	 * @param string[] $tags
	 * @return string[]
	 */
	function upw_anim_moved_elements_used( $tags ) {
		global $wpdb;
		$found  = array();
		$tables = array(
			array( $wpdb->posts, 'post_content', "post_type <> 'revision' AND post_status <> 'auto-draft'" ),
			array( $wpdb->postmeta, 'meta_value', '1=1' ),
			// Lists of every element there is, and copies of the Library's own catalogue, say nothing about use.
			array( $wpdb->options, 'option_value', "option_name NOT LIKE '%transient%' AND option_name NOT IN ( 'fw_ext_settings_options:shortcodes', 'upw_sc_addons' )" ),
			array( $wpdb->termmeta, 'meta_value', '1=1' ),
		);
		foreach ( $tables as $t ) {
			$left = array_values( array_diff( $tags, $found ) );
			if ( ! $left ) {
				break;
			}
			$cols = array();
			foreach ( $left as $i => $tag ) {
				$cols[] = $wpdb->prepare( 'MAX( ' . $t[1] . ' LIKE %s ) AS t' . $i, '%' . $wpdb->esc_like( $tag ) . '%' ); // phpcs:ignore WordPress.DB
			}
			$row = $wpdb->get_row( 'SELECT ' . implode( ', ', $cols ) . ' FROM ' . $t[0] . ' WHERE ' . $t[2], ARRAY_A ); // phpcs:ignore WordPress.DB
			if ( null === $row && $wpdb->last_error ) {
				return $tags; // the question failed: keep them all
			}
			foreach ( $left as $i => $tag ) {
				if ( ! empty( $row[ 't' . $i ] ) ) {
					$found[] = $tag;
				}
			}
		}
		return $found;
	}
}

if ( ! function_exists( 'upw_anim_hand_over_elements' ) ) {
	/**
	 * Once per site (and per new batch of packs): unpack the moved elements this site uses. Runs while the
	 * extensions start, before any shortcode loads, so not even the first visitor sees a gap.
	 */
	function upw_anim_hand_over_elements() {
		$home  = dirname( __DIR__ );
		$packs = (array) glob( $home . '/moved-elements/*.pack' );
		$batch = count( $packs );
		if ( ! $batch || (int) get_option( 'upw_anim_moved_elements' ) >= $batch || get_transient( 'upw_anim_moving_elements' ) ) {
			return;
		}

		$slugs = array();
		foreach ( $packs as $p ) {
			$slugs[ str_replace( '-', '_', basename( $p, '.pack' ) ) ] = basename( $p, '.pack' );
		}
		$used = array_intersect_key( $slugs, array_flip( upw_anim_moved_elements_used( array_keys( $slugs ) ) ) );
		if ( isset( $used['hanging_passes'], $slugs['hanging_badge'] ) ) {
			$used['hanging_badge'] = $slugs['hanging_badge']; // the strap moves by the badge's script
		}

		$ok = true;
		foreach ( $used as $slug ) {
			$ok = upw_anim_unpack_element( $slug, $home ) && $ok;
		}
		if ( $ok ) {
			update_option( 'upw_anim_moved_elements', $batch, true );
		} else {
			set_transient( 'upw_anim_moving_elements', 1, 5 * MINUTE_IN_SECONDS ); // the folders could not be written to: try again later
		}
	}

	/** @return bool the element is in place */
	function upw_anim_unpack_element( $slug, $home ) {
		$pack = $home . '/moved-elements/' . $slug . '.pack';

		if ( class_exists( 'FW_Shortcodes_Addons' ) ) {
			$dir    = FW_Shortcodes_Addons::dir();
			$legacy = FW_Shortcodes_Addons::legacy_dir();
			$is_in  = function ( $at ) use ( $slug ) {
				return is_file( $at . '/' . $slug . '/config.php' );
			};
			if ( $is_in( $dir ) || FW_Shortcodes_Addons::unzip_tree( $pack, $slug, $dir, 'config.php' ) || $is_in( $dir ) ) {
				FW_Shortcodes_Addons::register( $slug );
				return true;
			}
			// A plugin folder that cannot be written to: uploads still loads.
			if ( $legacy && ( $is_in( $legacy['path'] ) || FW_Shortcodes_Addons::unzip_tree( $pack, $slug, $legacy['path'], 'config.php' ) || $is_in( $legacy['path'] ) ) ) {
				delete_option( FW_Shortcodes_Addons::MIGRATED ); // moved into the plugin folder once it can be
				return true;
			}
		}

		// An older Shortcodes extension: back where it used to be.
		if ( is_file( $home . '/shortcodes/' . $slug . '/config.php' ) ) {
			return true;
		}
		if ( ! class_exists( 'ZipArchive' ) ) {
			return false;
		}
		$z = new ZipArchive();
		return true === $z->open( $pack ) && $z->extractTo( $home . '/shortcodes' ) && $z->close();
	}
}

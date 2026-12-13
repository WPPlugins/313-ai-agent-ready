<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Robots {

	public static function init() {
		add_filter( 'robots_txt', array( __CLASS__, 'filter' ), 100000, 2 );
	}

	public static function physical_file_exists() {
		return AAR313_Settings::root_file_exists( 'robots.txt' );
	}

	public static function filter( $output, $public ) {
		if ( ! AAR313_Settings::active() || ! AAR313_Settings::get( 'robots' ) ) {
			return $output;
		}
		return self::compose( (string) $output );
	}

	private static function star_rules( $lines ) {
		$rules   = array();
		$in_star = false;
		foreach ( $lines as $line ) {
			$clean = trim( $line );
			if ( preg_match( '/^user-agent:\s*(.+)$/i', $clean, $m ) ) {
				$in_star = '*' === trim( $m[1] );
				continue;
			}
			if ( $in_star && preg_match( '/^(allow|disallow):/i', $clean ) ) {
				$rules[] = $clean;
			}
		}
		return array_values( array_unique( $rules ) );
	}

	private static function named_agents( $lines ) {
		$names = array();
		foreach ( $lines as $line ) {
			if ( preg_match( '/^\s*user-agent:\s*(.+)$/i', $line, $m ) ) {
				$names[ strtolower( trim( $m[1] ) ) ] = true;
			}
		}
		return $names;
	}

	private static function block_all( $rules ) {
		foreach ( $rules as $rule ) {
			if ( preg_match( '#^disallow:\s*/\s*$#i', $rule ) ) {
				return true;
			}
		}
		return false;
	}

	private static function group( $label, $agents, $allowed, $rules, $named ) {
		$fresh = array();
		foreach ( $agents as $agent ) {
			if ( ! isset( $named[ strtolower( $agent ) ] ) ) {
				$fresh[] = $agent;
			}
		}
		if ( ! $fresh ) {
			return '';
		}
		$lines = array( '# ' . $label );
		foreach ( $fresh as $agent ) {
			$lines[] = 'User-agent: ' . $agent;
		}
		$lines[] = 'Content-Signal: ' . AAR313_Settings::content_signal();
		if ( ! $allowed ) {
			$lines[] = 'Disallow: /';
		} else {
			if ( ! self::block_all( $rules ) ) {
				$lines[] = 'Allow: /';
			}
			$lines = array_merge( $lines, $rules );
		}
		return implode( "\n", $lines );
	}

	public static function additions( $lines = array() ) {
		$rules  = self::star_rules( $lines );
		$named  = self::named_agents( $lines );
		$groups = AAR313_Crawlers::groups();
		$out    = array(
			self::group( 'AI search crawlers', $groups['search'], (bool) AAR313_Settings::get( 'allow_search' ), $rules, $named ),
			self::group( 'AI assistants opening a page for a person', $groups['assistants'], (bool) AAR313_Settings::get( 'allow_assistants' ), $rules, $named ),
			self::group( 'AI training crawlers', $groups['training'], (bool) AAR313_Settings::get( 'allow_training' ), $rules, $named ),
		);
		if ( AAR313_Settings::get( 'ai_catalog' ) && AAR313_Settings::pretty_permalinks() && AAR313_Settings::well_known_ok() ) {
			$out[] = 'Agentmap: ' . AAR313_Discovery::url( AAR313_Discovery::AI_CATALOG_PATH );
		}
		return implode( "\n\n", array_filter( $out ) );
	}

	public static function compose( $output ) {
		$lines  = preg_split( '/\r\n|\r|\n/', rtrim( $output ) );
		$signal = 'Content-Signal: ' . AAR313_Settings::content_signal();
		$placed = false;
		foreach ( $lines as $line ) {
			if ( 0 === stripos( ltrim( $line ), 'content-signal:' ) ) {
				$placed = true;
				break;
			}
		}
		if ( ! $placed ) {
			foreach ( $lines as $i => $line ) {
				if ( preg_match( '/^\s*user-agent:\s*\*\s*$/i', $line ) ) {
					array_splice( $lines, $i + 1, 0, array( $signal ) );
					$placed = true;
					break;
				}
			}
		}
		if ( ! $placed ) {
			array_unshift( $lines, 'User-agent: *', $signal, 'Allow: /', '' );
		}
		return rtrim( implode( "\n", $lines ) ) . "\n\n" . self::additions( $lines ) . "\n";
	}

	public static function paste_block() {
		return 'User-agent: *' . "\n" . 'Content-Signal: ' . AAR313_Settings::content_signal() . "\n\n" . self::additions( array( 'User-agent: *', 'Disallow: /wp-admin/', 'Allow: /wp-admin/admin-ajax.php' ) );
	}
}

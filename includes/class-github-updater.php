<?php
/**
 * Lightweight GitHub-based update checker.
 *
 * Mirrors the mechanism already used by the ofnoa-cards / ofnoa-forms
 * plugins: a `plugin-updates.json` file at the repository root is polled
 * once an hour via raw.githubusercontent.com. When its `version` is newer
 * than the installed one, WordPress is told a real update is available
 * (it shows up on Plugins > Updates like any other plugin) and the ZIP
 * built by the repository's GitHub Action is offered as the package.
 *
 * @package Ofnoa_Carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Ofnoa_Carousel_GitHub_Updater
 */
class Ofnoa_Carousel_GitHub_Updater {

	/**
	 * Absolute path to the main plugin file.
	 *
	 * @var string
	 */
	private $plugin_file;

	/**
	 * "owner/repo" on GitHub.
	 *
	 * @var string
	 */
	private $repo;

	/**
	 * Currently installed version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Plugin basename, e.g. ofnoa-carousel/ofnoa-carousel.php.
	 *
	 * @var string
	 */
	private $basename;

	/**
	 * Cache key for the remote manifest.
	 *
	 * @var string
	 */
	private $cache_key = 'ofnoa_carousel_update_manifest';

	/**
	 * Constructor.
	 *
	 * @param string $plugin_file Absolute path to the main plugin file.
	 * @param string $repo        "owner/repo" on GitHub.
	 * @param string $version     Currently installed version.
	 */
	public function __construct( $plugin_file, $repo, $version ) {
		$this->plugin_file = $plugin_file;
		$this->repo        = $repo;
		$this->version     = $version;
		$this->basename    = plugin_basename( $plugin_file );

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_source_dir' ), 10, 4 );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	/**
	 * Fetch (and cache) the remote plugin-updates.json manifest.
	 *
	 * @return array|null
	 */
	private function get_manifest() {
		$cached = get_transient( $this->cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		$url      = sprintf( 'https://raw.githubusercontent.com/%s/main/plugin-updates.json', $this->repo );
		$response = wp_remote_get( $url, array( 'timeout' => 10 ) );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			set_transient( $this->cache_key, array(), HOUR_IN_SECONDS );
			return array();
		}

		$manifest = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $manifest ) ) {
			$manifest = array();
		}

		set_transient( $this->cache_key, $manifest, HOUR_IN_SECONDS );

		return $manifest;
	}

	/**
	 * Hook into WordPress' update-plugins transient.
	 *
	 * @param object $transient Update transient.
	 * @return object
	 */
	public function check_for_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$manifest = $this->get_manifest();

		if ( empty( $manifest['version'] ) || empty( $manifest['download_url'] ) ) {
			return $transient;
		}

		if ( version_compare( $manifest['version'], $this->version, '>' ) ) {
			$item = (object) array(
				'id'            => 'github.com/' . $this->repo,
				'slug'          => dirname( $this->basename ),
				'plugin'        => $this->basename,
				'new_version'   => $manifest['version'],
				'url'           => isset( $manifest['homepage'] ) ? $manifest['homepage'] : 'https://github.com/' . $this->repo,
				'package'       => $manifest['download_url'],
				'tested'        => isset( $manifest['tested'] ) ? $manifest['tested'] : '',
				'requires_php'  => isset( $manifest['requires_php'] ) ? $manifest['requires_php'] : '',
				'icons'         => array(),
				'banners'       => array(),
			);

			$transient->response[ $this->basename ] = $item;
		} else {
			unset( $transient->response[ $this->basename ] );
		}

		return $transient;
	}

	/**
	 * Feed the "View details" popup on the Plugins screen.
	 *
	 * @param false|object|array $result Existing result.
	 * @param string             $action Requested action.
	 * @param object             $args   Plugin API arguments.
	 * @return false|object
	 */
	public function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || $args->slug !== dirname( $this->basename ) ) {
			return $result;
		}

		$manifest = $this->get_manifest();
		if ( empty( $manifest ) ) {
			return $result;
		}

		return (object) array(
			'name'          => isset( $manifest['name'] ) ? $manifest['name'] : 'Ofnoa Carousel',
			'slug'          => dirname( $this->basename ),
			'version'       => isset( $manifest['version'] ) ? $manifest['version'] : $this->version,
			'author'        => '<a href="https://github.com/lirish1973">Ofnoa</a>',
			'homepage'      => isset( $manifest['homepage'] ) ? $manifest['homepage'] : 'https://github.com/' . $this->repo,
			'sections'      => array(
				'description' => isset( $manifest['description'] ) ? wp_kses_post( $manifest['description'] ) : '',
				'changelog'   => isset( $manifest['changelog'] ) ? wp_kses_post( $manifest['changelog'] ) : '',
			),
			'download_link' => isset( $manifest['download_url'] ) ? $manifest['download_url'] : '',
		);
	}

	/**
	 * GitHub-built ZIPs extract into a folder named after the release
	 * (e.g. ofnoa-carousel-1.2.0); rename it back to the plugin's own
	 * folder name so WordPress overwrites the existing installation
	 * instead of creating a duplicate.
	 *
	 * @param string      $source        Path to the extracted package.
	 * @param string      $remote_source Path to the remote source.
	 * @param \WP_Upgrader $upgrader     Upgrader instance.
	 * @param array       $hook_extra    Extra arguments.
	 * @return string|WP_Error
	 */
	public function fix_source_dir( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( empty( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->basename ) {
			return $source;
		}

		$target_dir = dirname( $source ) . '/' . dirname( $this->basename ) . '/';

		if ( trailingslashit( $source ) === trailingslashit( $target_dir ) ) {
			return $source;
		}

		if ( $wp_filesystem->move( $source, $target_dir ) ) {
			return $target_dir;
		}

		return $source;
	}

	/**
	 * Add a "View on GitHub" link to the plugin row.
	 *
	 * @param array  $links Existing row meta.
	 * @param string $file  Plugin basename being processed.
	 * @return array
	 */
	public function row_meta( $links, $file ) {
		if ( $file === $this->basename ) {
			$links[] = '<a href="https://github.com/' . esc_attr( $this->repo ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'צפייה ב-GitHub', 'ofnoa-carousel' ) . '</a>';
		}
		return $links;
	}
}

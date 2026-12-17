<?php
/**
 * Class Viewer
 *
 * Gère l'enregistrement du bloc Gutenberg Visionneuse de Galerie et sa façade publique.
 *
 * @package EG_MEDIA\Blocks
 */

declare(strict_types=1);

namespace EG_MEDIA\Blocks;

use EG_MEDIA\Services\AlbumService;
use EG_MEDIA\Services\Piwigo;
use WP_Block_Type_Registry;

/**
 * Classe Viewer pour le bloc Gutenberg et les hooks de façade publique.
 */
class Viewer {

	/**
	 * Enregistre les actions et filtres WordPress de façade publique.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', [ $this, 'register_block' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue_viewer_assets' ] );

		add_filter( 'eg_media_is_piwigo_ready', [ $this, 'filter_is_piwigo_ready' ] );
		add_filter( 'eg_media_get_piwigo_albums', [ $this, 'filter_get_piwigo_albums' ], 10, 2 );
		add_filter( 'eg_media_get_album_summary', [ $this, 'filter_get_album_summary' ], 10, 3 );
		add_filter( 'eg_media_render_viewer', [ $this, 'filter_render_viewer' ], 10, 2 );
		add_filter( 'eg_media_create_piwigo_album', [ $this, 'filter_create_piwigo_album' ], 10, 3 );

		add_action( 'eg_media_clear_album_cache', [ $this, 'handle_clear_album_cache' ] );
		add_action( 'eg_media_attach_piwigo_to_album', [ $this, 'handle_attach_piwigo_to_album' ], 10, 4 );
	}

	/**
	 * Enregistre le bloc Gutenberg 'eg-media/viewer'.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$block_dir = EG_MEDIA_DIR . 'build/blocks/viewer';

		if ( file_exists( $block_dir . '/block.json' ) ) {
			register_block_type( $block_dir );
		}
	}

	/**
	 * Précharge les styles et script modules de la visionneuse hors Gutenberg si demandé par filtre.
	 *
	 * @return void
	 */
	public function maybe_enqueue_viewer_assets(): void {
		if ( ! apply_filters( 'eg_media_should_enqueue_viewer', false ) ) {
			return;
		}

		$block_type = WP_Block_Type_Registry::get_instance()->get_registered( 'eg-media/viewer' );
		if ( ! $block_type ) {
			return;
		}

		foreach ( $block_type->style_handles as $style_handle ) {
			wp_enqueue_style( $style_handle );
		}

		if ( function_exists( 'wp_enqueue_script_module' ) ) {
			foreach ( $block_type->view_script_module_ids as $module_id ) {
				wp_enqueue_script_module( $module_id );
			}
		}
	}

	/**
	 * Rend le bloc eg-media/viewer de façon programmatique en initialisant le contexte bloc.
	 *
	 * @param array<string, mixed> $attributes Attributs du bloc viewer.
	 * @return string HTML rendu.
	 */
	public static function render_programmatic( array $attributes ): string {
		if ( empty( $attributes['galleryId'] ) ) {
			return '';
		}

		$normalized = [
			'galleryId'     => (int) $attributes['galleryId'],
			'gallerySource' => in_array( $attributes['gallerySource'] ?? '', [ 'local', 'piwigo' ], true ) ? (string) $attributes['gallerySource'] : 'piwigo',
			'resolution'    => in_array( $attributes['resolution'] ?? '', [ 'thumbnail', 'medium', 'large', 'full' ], true ) ? (string) $attributes['resolution'] : 'full',
			'sortBy'        => in_array( $attributes['sortBy'] ?? '', [ 'date', 'name' ], true ) ? (string) $attributes['sortBy'] : 'date',
			'sortOrder'     => 'DESC' === strtoupper( (string) ( $attributes['sortOrder'] ?? 'ASC' ) ) ? 'DESC' : 'ASC',
			'slideshow'     => ! empty( $attributes['slideshow'] ),
			'tempo'         => max( 500, min( 30000, (int) ( $attributes['tempo'] ?? 3000 ) ) ),
			'layout'        => in_array( $attributes['layout'] ?? '', [ 'viewer', 'justified' ], true ) ? (string) $attributes['layout'] : 'justified',
			'imagesPerPage' => max( 1, min( 200, (int) ( $attributes['imagesPerPage'] ?? 30 ) ) ),
		];

		if ( ! function_exists( 'render_block' ) ) {
			return '';
		}

		return (string) render_block(
			[
				'blockName'    => 'eg-media/viewer',
				'attrs'        => $normalized,
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			]
		);
	}

	/**
	 * Filtre façade : indique si Piwigo est configuré.
	 *
	 * @param bool $ready État initial.
	 * @return bool
	 */
	public function filter_is_piwigo_ready( bool $ready ): bool {
		return ( new Piwigo() )->is_ready() || $ready;
	}

	/**
	 * Filtre façade : retourne la liste des albums Piwigo.
	 *
	 * @param array<int, array<string, mixed>> $albums        Valeur initiale.
	 * @param bool                             $force_refresh Forcer le rafraîchissement.
	 * @return array<int, array<string, mixed>>
	 */
	public function filter_get_piwigo_albums( array $albums, bool $force_refresh = false ): array {
		unset( $albums );
		return ( new Piwigo() )->get_albums( $force_refresh );
	}

	/**
	 * Filtre façade : retourne le résumé d'un album Piwigo.
	 *
	 * @param array<string, mixed>|null $summary       Valeur initiale.
	 * @param int                       $album_id      ID de l'album Piwigo.
	 * @param bool                      $force_refresh Forcer le rafraîchissement.
	 * @return array{id: int, name: string, nb_images: int, cover_url: string, status: string}|null
	 */
	public function filter_get_album_summary( ?array $summary, int $album_id, bool $force_refresh = false ): ?array {
		unset( $summary );
		return ( new Piwigo() )->get_album_summary( $album_id, $force_refresh );
	}

	/**
	 * Filtre façade : rend le bloc viewer de manière programmatique.
	 *
	 * @param string               $html       HTML initial.
	 * @param array<string, mixed> $attributes Attributs du bloc viewer.
	 * @return string
	 */
	public function filter_render_viewer( string $html, array $attributes ): string {
		$rendered = self::render_programmatic( $attributes );
		return '' !== $rendered ? $rendered : $html;
	}

	/**
	 * Filtre façade : crée un nouvel album Piwigo.
	 *
	 * @param int|\WP_Error $result    Valeur initiale.
	 * @param string        $name      Nom de l'album.
	 * @param int|null      $parent_id ID de l'album parent.
	 * @return int|\WP_Error
	 */
	public function filter_create_piwigo_album( int|\WP_Error $result, string $name, ?int $parent_id = null ): int|\WP_Error {
		unset( $result );
		return ( new Piwigo() )->create_album( $name, $parent_id );
	}

	/**
	 * Action façade : purge le cache d'un album Piwigo.
	 *
	 * @param int $album_id ID de l'album Piwigo.
	 * @return void
	 */
	public function handle_clear_album_cache( int $album_id ): void {
		( new Piwigo() )->clear_album_cache( $album_id );
	}

	/**
	 * Action façade : rattache une galerie Piwigo à un album WordPress eg_media_album.
	 *
	 * @param int    $eg_album_post_id ID du post eg_media_album.
	 * @param int    $piwigo_id        ID de l'album Piwigo.
	 * @param string $album_name       Nom de la galerie.
	 * @param string $image_sort       Ordre de tri.
	 * @return void
	 */
	public function handle_attach_piwigo_to_album(
		int $eg_album_post_id,
		int $piwigo_id,
		string $album_name = '',
		string $image_sort = 'date_asc'
	): void {
		( new AlbumService() )->attach_piwigo_gallery( $eg_album_post_id, $piwigo_id, $album_name, $image_sort );
	}
}

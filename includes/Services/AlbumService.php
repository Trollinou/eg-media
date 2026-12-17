<?php
/**
 * Class AlbumService
 *
 * Gère le rattachement programmatique et idempotent de galeries Piwigo aux CPT eg_media_album.
 *
 * @package EG_MEDIA\Services
 */

declare(strict_types=1);

namespace EG_MEDIA\Services;

/**
 * Service métier pour les albums WordPress eg_media_album.
 */
class AlbumService {

	/**
	 * Tris valides pour les éléments d'album.
	 *
	 * @var array<int, string>
	 */
	private const VALID_SORTS = [ 'date_asc', 'date_desc', 'name_asc', 'name_desc' ];

	/**
	 * Fusionne de façon idempotente une galerie Piwigo dans un tableau d'éléments d'album.
	 *
	 * @param array<int, array<string, mixed>> $existing_items Éléments existants de _eg_media_album_items.
	 * @param int                              $piwigo_id      ID de l'album Piwigo.
	 * @param string                           $album_name     Nom affiché de la galerie.
	 * @param string                           $image_sort     Ordre de tri ('date_asc', 'date_desc', 'name_asc', 'name_desc').
	 * @return array<int, array{type: string, id: int, name: string, image_sort: string}>
	 */
	public static function merge_piwigo_gallery_item(
		array $existing_items,
		int $piwigo_id,
		string $album_name,
		string $image_sort = 'date_asc'
	): array {
		$normalized = [];
		$exists     = false;

		foreach ( $existing_items as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['type'], $item['id'] ) ) {
				continue;
			}

			$item_type = (string) $item['type'];
			$item_id   = (int) $item['id'];
			$raw_sort  = (string) ( $item['image_sort'] ?? 'date_asc' );
			$item_sort = in_array( $raw_sort, self::VALID_SORTS, true ) ? $raw_sort : 'date_asc';

			if ( 'piwigo' === $item_type && $item_id === $piwigo_id ) {
				$exists = true;
			}

			$normalized[] = [
				'type'       => $item_type,
				'id'         => $item_id,
				'name'       => (string) ( $item['name'] ?? '' ),
				'image_sort' => $item_sort,
			];
		}

		if ( ! $exists && $piwigo_id > 0 ) {
			$valid_sort   = in_array( $image_sort, self::VALID_SORTS, true ) ? $image_sort : 'date_asc';
			$clean_name   = '' !== trim( $album_name ) ? trim( $album_name ) : sprintf( 'Album Piwigo #%d', $piwigo_id );
			$normalized[] = [
				'type'       => 'piwigo',
				'id'         => $piwigo_id,
				'name'       => $clean_name,
				'image_sort' => $valid_sort,
			];
		}

		return $normalized;
	}

	/**
	 * Rattache une galerie Piwigo à un CPT eg_media_album existant de manière idempotente.
	 *
	 * @param int    $eg_album_post_id ID du post eg_media_album.
	 * @param int    $piwigo_id        ID de l'album Piwigo.
	 * @param string $album_name       Nom de la galerie (résolu via Piwigo si vide).
	 * @param string $image_sort       Ordre de tri par défaut ('date_asc').
	 * @return bool True si rattaché ou déjà présent, false si paramètres invalides.
	 */
	public function attach_piwigo_gallery(
		int $eg_album_post_id,
		int $piwigo_id,
		string $album_name = '',
		string $image_sort = 'date_asc'
	): bool {
		if ( $eg_album_post_id <= 0 || $piwigo_id <= 0 ) {
			return false;
		}

		if ( 'eg_media_album' !== get_post_type( $eg_album_post_id ) ) {
			return false;
		}

		$resolved_name = sanitize_text_field( $album_name );
		if ( '' === $resolved_name ) {
			$summary       = ( new Piwigo() )->get_album_summary( $piwigo_id );
			$resolved_name = is_array( $summary ) ? sanitize_text_field( (string) $summary['name'] ) : '';
		}

		$raw_meta = get_post_meta( $eg_album_post_id, '_eg_media_album_items', true );
		$decoded  = is_string( $raw_meta ) && '' !== $raw_meta ? json_decode( $raw_meta, true ) : [];
		$existing = is_array( $decoded ) ? $decoded : [];

		$merged = self::merge_piwigo_gallery_item( $existing, $piwigo_id, $resolved_name, $image_sort );

		update_post_meta( $eg_album_post_id, '_eg_media_album_items', (string) wp_json_encode( $merged ) );

		return true;
	}
}

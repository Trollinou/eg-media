<?php
/**
 * Tests unitaires pour AlbumService.
 *
 * @package EG_MEDIA\Tests\Unit
 */

declare(strict_types=1);

namespace EG_MEDIA\Tests\Unit;

use EG_MEDIA\Services\AlbumService;
use PHPUnit\Framework\TestCase;

/**
 * Class AlbumServiceTest.
 */
final class AlbumServiceTest extends TestCase {

	/**
	 * Vérifie le rattachement idempotent d'une galerie Piwigo dans _eg_media_album_items.
	 */
	public function test_merge_piwigo_gallery_item_is_idempotent_and_preserves_schema(): void {
		$existing = [
			[
				'type'       => 'local',
				'id'         => 12,
				'name'       => 'Galerie Locale',
				'image_sort' => 'date_desc',
			],
		];

		$first = AlbumService::merge_piwigo_gallery_item( $existing, 45, 'Open du Jura 2026', 'date_asc' );
		$this->assertCount( 2, $first );
		$this->assertSame(
			[
				'type'       => 'piwigo',
				'id'         => 45,
				'name'       => 'Open du Jura 2026',
				'image_sort' => 'date_asc',
			],
			$first[1]
		);

		// Deuxième appel avec le même ID Piwigo : aucun doublon créé.
		$second = AlbumService::merge_piwigo_gallery_item( $first, 45, 'Open du Jura 2026', 'name_asc' );
		$this->assertCount( 2, $second );
		$this->assertSame( $first, $second );
	}

	/**
	 * Vérifie le repli de tri invalide et le nom par défaut.
	 */
	public function test_merge_piwigo_gallery_item_defaults(): void {
		$merged = AlbumService::merge_piwigo_gallery_item( [], 88, '', 'invalid_sort' );

		$this->assertCount( 1, $merged );
		$this->assertSame( 'Album Piwigo #88', $merged[0]['name'] );
		$this->assertSame( 'date_asc', $merged[0]['image_sort'] );
	}
}

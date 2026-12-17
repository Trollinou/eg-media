<?php
/**
 * Service pour l'intégration de Piwigo.
 *
 * @package    EG_MEDIA
 * @subpackage Services
 * @author     EG
 */

declare(strict_types=1);

namespace EG_MEDIA\Services;

use EG_MEDIA\Repositories\MediaRepository;
use EG_MEDIA\Utils\Logger;

/**
 * Classe Piwigo.
 * Gère les appels à l'API de Piwigo avec mise en cache par Transients.
 */
class Piwigo {

	/**
	 * Durée de vie du cache par défaut (1 heure).
	 */
	private const CACHE_TTL = 3600;

	/**
	 * Récupère l'URL de l'API de Piwigo nettoyée.
	 *
	 * @return string URL de l'API ws.php ou vide.
	 */
	public function get_api_url(): string {
		$url = (string) get_option( 'eg_media_piwigo_url', '' );
		if ( empty( $url ) ) {
			return '';
		}

		$validated = wp_http_validate_url( $url );
		if ( false === $validated ) {
			return '';
		}

		// S'assurer que l'URL se termine par ws.php.
		$url = rtrim( $validated, '/' );
		if ( ! str_ends_with( strtolower( $url ), 'ws.php' ) ) {
			$url .= '/ws.php';
		}

		return esc_url_raw( $url );
	}

	/**
	 * Récupère la clé API Piwigo.
	 *
	 * @return string Clé API.
	 */
	public function get_api_key(): string {
		return trim( (string) get_option( 'eg_media_piwigo_api_key', '' ) );
	}

	/**
	 * Effectue une requête HTTP POST vers l'API de Piwigo.
	 *
	 * @param string               $method Méthode API Piwigo (ex: pwg.categories.getList).
	 * @param array<string, mixed> $body_args Arguments du corps de la requête.
	 * @return array<string, mixed>|null Résultat de la requête décodé, ou null en cas d'erreur.
	 */
	private function make_request( string $method, array $body_args = [] ): ?array {
		$api_url = $this->get_api_url();
		$api_key = $this->get_api_key();

		if ( empty( $api_url ) ) {
			return null;
		}

		$api_url = add_query_arg( 'format', 'json', $api_url );

		$headers = [
			'Accept' => 'application/json',
		];

		$api_secret = trim( (string) get_option( 'eg_media_piwigo_api_secret', '' ) );

		if ( ! empty( $api_key ) && ! empty( $api_secret ) ) {
			$headers['X-PIWIGO-API'] = $api_key . ':' . $api_secret;
		} elseif ( ! empty( $api_key ) ) {
			$headers['X-PIWIGO-API'] = $api_key;
		}

		$body = array_merge(
			[
				'method' => $method,
				'format' => 'json',
			],
			$body_args
		);

		$args = [
			'body'      => $body,
			'headers'   => $headers,
			'timeout'   => 15,
			'sslverify' => true,
		];

		$response = wp_safe_remote_post( $api_url, $args );

		if ( is_wp_error( $response ) ) {
			Logger::error( 'Piwigo API Error: ' . $response->get_error_message() );
			return null;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $response_code ) {
			Logger::error( 'Piwigo API HTTP Error Code: ' . $response_code );
			return null;
		}

		$response_body = wp_remote_retrieve_body( $response );
		if ( empty( $response_body ) ) {
			Logger::error( 'Piwigo API Empty Response Body' );
			return null;
		}

		$data = json_decode( $response_body, true );
		if ( ! is_array( $data ) ) {
			Logger::error( 'Piwigo API JSON Decode Error. Response body: ' . substr( $response_body, 0, 1000 ) );
			return null;
		}

		if ( 'ok' !== ( $data['stat'] ?? '' ) ) {
			Logger::error( 'Piwigo API Error Response: ' . (string) wp_json_encode( $data ) );
			return null;
		}

		return $data;
	}

	/**
	 * Vérifie si la connexion Piwigo est configurée (URL et clé API renseignées).
	 *
	 * @return bool
	 */
	public function is_ready(): bool {
		return '' !== $this->get_api_url() && '' !== $this->get_api_key();
	}

	/**
	 * Récupère la liste des albums (categories) depuis Piwigo.
	 *
	 * @param bool $force_refresh Si vrai, force l'appel API en contournant le cache.
	 * @return array<int, array<string, mixed>> Liste des albums.
	 */
	public function get_albums( bool $force_refresh = false ): array {
		$cache_key = 'eg_media_piwigo_albums';

		if ( ! $force_refresh ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$data = $this->make_request( 'pwg.categories.getList' );
		if ( null === $data || ! isset( $data['result']['categories'] ) ) {
			return [];
		}

		$albums = [];
		foreach ( $data['result']['categories'] as $category ) {
			if ( isset( $category['id'], $category['name'] ) ) {
				$albums[] = [
					'id'        => (int) $category['id'],
					'name'      => (string) $category['name'],
					'nb_images' => (int) ( $category['nb_images'] ?? $category['total_nb_images'] ?? 0 ),
					'cover_url' => (string) ( $category['tn_url'] ?? '' ),
					'status'    => (string) ( $category['status'] ?? 'public' ),
				];
			}
		}

		set_transient( $cache_key, $albums, self::CACHE_TTL );

		return $albums;
	}

	/**
	 * Récupère le résumé d'un album Piwigo spécifique (titre, nombre de photos, couverture).
	 *
	 * @param int  $album_id      ID de l'album Piwigo.
	 * @param bool $force_refresh Force le rafraîchissement depuis l'API.
	 * @return array{id: int, name: string, nb_images: int, cover_url: string, status: string}|null
	 */
	public function get_album_summary( int $album_id, bool $force_refresh = false ): ?array {
		if ( $album_id <= 0 ) {
			return null;
		}

		$cache_key = 'eg_media_piwigo_album_summary_' . $album_id;
		if ( ! $force_refresh ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) && isset( $cached['id'] ) ) {
				return [
					'id'        => (int) $cached['id'],
					'name'      => (string) ( $cached['name'] ?? '' ),
					'nb_images' => (int) ( $cached['nb_images'] ?? 0 ),
					'cover_url' => (string) ( $cached['cover_url'] ?? '' ),
					'status'    => (string) ( $cached['status'] ?? 'public' ),
				];
			}
		}

		$albums  = $this->get_albums( $force_refresh );
		$matched = null;
		foreach ( $albums as $album ) {
			if ( (int) ( $album['id'] ?? 0 ) === $album_id ) {
				$matched = $album;
				break;
			}
		}

		if ( null === $matched ) {
			return null;
		}

		$nb_images = (int) ( $matched['nb_images'] ?? 0 );
		$cover_url = (string) ( $matched['cover_url'] ?? '' );

		if ( '' === $cover_url || 0 === $nb_images ) {
			$images = $this->get_album_images( $album_id, $force_refresh );
			if ( ! empty( $images ) ) {
				$nb_images = count( $images );
				if ( '' === $cover_url ) {
					$first_deriv = is_array( $images[0]['derivatives'] ?? null ) ? $images[0]['derivatives'] : [];
					$cover_url   = (string) ( $first_deriv['medium']['url'] ?? $first_deriv['thumb']['url'] ?? $images[0]['element_url'] ?? '' );
				}
			}
		}

		$summary = [
			'id'        => $album_id,
			'name'      => (string) ( $matched['name'] ?? '' ),
			'nb_images' => $nb_images,
			'cover_url' => $cover_url,
			'status'    => (string) ( $matched['status'] ?? 'public' ),
		];

		set_transient( $cache_key, $summary, self::CACHE_TTL );

		return $summary;
	}

	/**
	 * Crée un nouvel album (catégorie) sur Piwigo via pwg.categories.add.
	 *
	 * @param string   $name      Nom du nouvel album.
	 * @param int|null $parent_id ID de l'album parent optionnel.
	 * @return int|\WP_Error ID de l'album créé ou erreur WordPress.
	 */
	public function create_album( string $name, ?int $parent_id = null ): int|\WP_Error {
		$clean_name = sanitize_text_field( trim( $name ) );
		if ( '' === $clean_name ) {
			return new \WP_Error( 'eg_media_empty_album_name', __( 'Le nom de l\'album Piwigo ne peut pas être vide.', 'eg-media' ) );
		}

		if ( ! $this->is_ready() ) {
			return new \WP_Error( 'eg_media_piwigo_unconfigured', __( 'L\'API Piwigo n\'est pas configurée dans EG Media Manager.', 'eg-media' ) );
		}

		$args = [
			'name'   => $clean_name,
			'status' => 'public',
		];

		if ( null !== $parent_id && $parent_id > 0 ) {
			$args['parent'] = $parent_id;
		}

		$data = $this->make_request( 'pwg.categories.add', $args );
		if ( null === $data || empty( $data['result']['id'] ) ) {
			return new \WP_Error(
				'eg_media_piwigo_create_failed',
				__( 'Impossible de créer l\'album sur Piwigo (vérifiez la disponibilité de l\'API et les droits d\'écriture de la clé API).', 'eg-media' )
			);
		}

		delete_transient( 'eg_media_piwigo_albums' );

		return (int) $data['result']['id'];
	}

	/**
	 * Récupère la liste des images d'un album Piwigo.
	 *
	 * @param int  $album_id ID de l'album Piwigo.
	 * @param bool $force_refresh Si vrai, force l'appel API en contournant le cache.
	 * @return array<int, array<string, mixed>> Liste des images formatées.
	 */
	public function get_album_images( int $album_id, bool $force_refresh = false ): array {
		if ( $album_id <= 0 ) {
			return [];
		}

		$cache_key = 'eg_media_piwigo_album_imgs_v2_' . $album_id;

		if ( ! $force_refresh ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$data = $this->make_request(
			'pwg.categories.getImages',
			[
				'cat_id'   => $album_id,
				'per_page' => 500, // On récupère un maximum d'images de l'album.
			]
		);

		if ( null === $data || ! isset( $data['result']['images'] ) ) {
			return [];
		}

		$images = [];
		foreach ( $data['result']['images'] as $image ) {
			if ( ! isset( $image['id'] ) ) {
				continue;
			}

			$images[] = [
				'id'             => (int) $image['id'],
				'name'           => (string) ( $image['name'] ?? '' ),
				'file'           => (string) ( $image['file'] ?? '' ),
				'date_creation'  => (string) ( $image['date_creation'] ?? '' ),
				'date_available' => (string) ( $image['date_available'] ?? '' ),
				'element_url'    => (string) ( $image['element_url'] ?? '' ),
				'width'          => (int) ( $image['width'] ?? 150 ),
				'height'         => (int) ( $image['height'] ?? 150 ),
				'derivatives'    => $image['derivatives'] ?? [],
			];
		}

		set_transient( $cache_key, $images, self::CACHE_TTL );

		return $images;
	}

	/**
	 * Récupère les informations d'une image spécifique de Piwigo.
	 *
	 * @param int $image_id ID de l'image.
	 * @return array<string, mixed>|null Infos de l'image.
	 */
	public function get_image_info( int $image_id ): ?array {
		if ( $image_id <= 0 ) {
			return null;
		}

		$data = $this->make_request(
			'pwg.images.getInfo',
			[ 'image_id' => $image_id ]
		);

		if ( null === $data || ! isset( $data['result'] ) ) {
			return null;
		}

		return $data['result'];
	}

	/**
	 * Invalide le cache d'un album Piwigo spécifique.
	 *
	 * @param int $album_id ID de l'album Piwigo.
	 * @return void
	 */
	public function clear_album_cache( int $album_id ): void {
		if ( $album_id <= 0 ) {
			return;
		}
		delete_transient( 'eg_media_piwigo_album_imgs_v2_' . $album_id );
		delete_transient( 'eg_media_piwigo_album_summary_' . $album_id );
		delete_transient( 'eg_media_piwigo_public_album_' . $album_id );
		/**
		 * Déclenché lorsqu'un cache d'album Piwigo est invalidé.
		 *
		 * @param int $album_id ID de l'album.
		 */
		do_action( 'eg_media_piwigo_album_cache_cleared', $album_id );
	}

	/**
	 * Supprime tous les caches Transients liés à Piwigo.
	 *
	 * @return void
	 */
	public function clear_cache(): void {
		delete_transient( 'eg_media_piwigo_albums' );

		$repository = new MediaRepository();
		$repository->clear_piwigo_transients();

		/**
		 * Déclenché lorsque l'intégralité du cache Piwigo est nettoyé.
		 */
		do_action( 'eg_media_piwigo_cache_cleared' );
	}
}

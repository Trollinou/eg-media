<?php
/**
 * Album Metabox Admin Handler.
 *
 * @package EG_Media
 */

declare(strict_types=1);

namespace EG_MEDIA\Admin;

/**
 * Class AlbumMetabox
 *
 * Gère l'affichage et l'enregistrement de la Metabox pour la composition de l'album (CPT eg_media_album).
 *
 * @package EG_MEDIA\Admin
 */
class AlbumMetabox {

	/**
	 * Enregistre les actions WordPress.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes_eg_media_album', [ $this, 'add_album_meta_box' ] );
		add_action( 'save_post_eg_media_album', [ $this, 'save_album_meta_box' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
	}

	/**
	 * Charge les assets nécessaires dans l'administration (styles spécifiques à la metabox).
	 *
	 * @param string $hook La page courante de l'admin.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
			return;
		}

		global $post_type;
		if ( 'eg_media_album' !== $post_type ) {
			return;
		}

		wp_register_style(
			'eg-media-admin-album-metabox',
			EG_MEDIA_URL . 'assets/css/admin-album-metabox.css',
			[],
			EG_MEDIA_VERSION
		);

		wp_register_script(
			'eg-media-admin-album-metabox',
			EG_MEDIA_URL . 'assets/js/admin-album-metabox.js',
			[],
			EG_MEDIA_VERSION,
			[
				'strategy'  => 'defer',
				'in_footer' => true,
			]
		);

		wp_enqueue_style( 'eg-media-admin-album-metabox' );
		wp_enqueue_script( 'eg-media-admin-album-metabox' );
	}

	/**
	 * Ajoute la metabox sur l'écran d'édition de l'album.
	 *
	 * @return void
	 */
	public function add_album_meta_box(): void {
		add_meta_box(
			'eg_media_album_settings',
			"Contenu et Organisation de l'Album",
			[ $this, 'render_meta_box' ],
			'eg_media_album',
			'normal',
			'high'
		);
	}

	/**
	 * Rendu de la metabox.
	 *
	 * @param \WP_Post $post L'objet du post courant.
	 * @return void
	 */
	public function render_meta_box( \WP_Post $post ): void {
		wp_nonce_field( 'eg_media_save_album_meta', 'eg_media_album_nonce' );

		// Récupérer les valeurs existantes.
		$sort_mode = get_post_meta( $post->ID, '_eg_media_album_sort', true );
		if ( empty( $sort_mode ) ) {
			$sort_mode = 'manual';
		}

		$items_meta = get_post_meta( $post->ID, '_eg_media_album_items', true );
		$items      = ! empty( $items_meta ) ? json_decode( $items_meta, true ) : [];
		if ( ! is_array( $items ) ) {
			$items = [];
		}

		// Récupérer les galeries locales.
		$local_terms     = get_terms(
			[
				'taxonomy'   => 'eg_media_gallery',
				'hide_empty' => false,
			]
		);
		$local_galleries = is_array( $local_terms ) ? $local_terms : [];

		// Récupérer les albums Piwigo.
		$piwigo_service = new \EG_MEDIA\Services\Piwigo();
		$piwigo_albums  = $piwigo_service->get_albums();

		?>
		<div class="eg-album-metabox">
			<?php if ( 'publish' === $post->post_status || 'draft' === $post->post_status || 'pending' === $post->post_status ) : ?>
				<div class="eg-album-metabox__callout">
					<p>
						<strong>Code court à insérer dans votre page :</strong> 
						<code>[eg_media_album id="<?php echo esc_attr( (string) $post->ID ); ?>"]</code>
					</p>
				</div>
			<?php endif; ?>

			<div class="eg-album-metabox__row">
				<div class="eg-album-metabox__col">
					<label for="eg_media_album_sort">Mode de Tri des Galeries</label>
					<select name="eg_media_album_sort" id="eg_media_album_sort">
						<option value="manual" <?php selected( $sort_mode, 'manual' ); ?>>Tri manuel (Glisser-Déposer)</option>
						<option value="alphabetical" <?php selected( $sort_mode, 'alphabetical' ); ?>>Tri automatique par ordre alphabétique</option>
					</select>
				</div>
			</div>

			<hr class="eg-album-metabox__divider" />

			<div class="eg-album-metabox__row">
				<div class="eg-album-metabox__col eg-album-metabox__col--grow">
					<label for="eg_media_add_local_gallery">Ajouter une Galerie Locale</label>
					<select id="eg_media_add_local_gallery">
						<option value="">-- Sélectionner une galerie locale --</option>
						<?php foreach ( $local_galleries as $gallery ) : ?>
							<?php if ( $gallery instanceof \WP_Term ) : ?>
								<option value="<?php echo esc_attr( (string) $gallery->term_id ); ?>" data-name="<?php echo esc_attr( $gallery->name ); ?>">
									<?php echo esc_html( $gallery->name ); ?>
								</option>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="eg-album-metabox__col eg-album-metabox__col--auto">
					<button type="button" class="button button-secondary eg-album-metabox__btn" id="eg_media_btn_add_local">Ajouter</button>
				</div>
			</div>

			<div class="eg-album-metabox__row">
				<div class="eg-album-metabox__col eg-album-metabox__col--grow">
					<label for="eg_media_add_piwigo_album">Ajouter un Album Piwigo</label>
					<select id="eg_media_add_piwigo_album">
						<option value="">-- Sélectionner un album Piwigo --</option>
						<?php foreach ( $piwigo_albums as $p_album ) : ?>
							<option value="<?php echo esc_attr( (string) $p_album['id'] ); ?>" data-name="<?php echo esc_attr( $p_album['name'] ); ?>">
								<?php echo esc_html( $p_album['name'] ); ?> (Piwigo)
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="eg-album-metabox__col eg-album-metabox__col--auto">
					<button type="button" class="button button-secondary eg-album-metabox__btn" id="eg_media_btn_add_piwigo">Ajouter</button>
				</div>
			</div>

			<h3 class="eg-album-metabox__section-title">Galeries contenues dans l'Album</h3>
			<p class="description" id="eg_media_sort_desc">
				<?php echo 'manual' === $sort_mode ? esc_html__( "Faites glisser les éléments pour réorganiser l'ordre d'affichage.", 'eg-media' ) : esc_html__( "Le tri automatique est activé. L'ordre ci-dessous n'a pas d'influence.", 'eg-media' ); ?>
			</p>

			<div class="eg-album-metabox__items-list" id="eg_media_album_items_container">
				<!-- Généré par JS -->
			</div>

			<input type="hidden" name="eg_media_album_items" id="eg_media_album_items_input" value="<?php echo esc_attr( (string) $items_meta ); ?>" />
		</div>
		<?php
	}

	/**
	 * Enregistre les métadonnées lors de la sauvegarde du post.
	 *
	 * @param int $post_id ID de l'album en cours d'enregistrement.
	 * @return void
	 */
	public function save_album_meta_box( int $post_id ): void {
		// Ignorer les sauvegardes automatiques.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Ignorer les révisions de post.
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		// Vérification du nonce.
		$nonce = isset( $_POST['eg_media_album_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['eg_media_album_nonce'] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'eg_media_save_album_meta' ) ) {
			return;
		}

		// Vérification des droits.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Sauvegarde du mode de tri.
		if ( isset( $_POST['eg_media_album_sort'] ) ) {
			$sort_mode = sanitize_text_field( wp_unslash( (string) $_POST['eg_media_album_sort'] ) );
			update_post_meta( $post_id, '_eg_media_album_sort', $sort_mode );
		}

		// Sauvegarde des éléments.
		if ( isset( $_POST['eg_media_album_items'] ) ) {
			$items_raw     = sanitize_text_field( wp_unslash( (string) $_POST['eg_media_album_items'] ) );
			$items_decoded = json_decode( $items_raw, true );

			if ( is_array( $items_decoded ) ) {
				// Sanitization des entrées.
				$sanitized_items = [];
				$valid_sorts     = [ 'date_asc', 'date_desc', 'name_asc', 'name_desc' ];
				foreach ( $items_decoded as $item ) {
					if ( isset( $item['type'], $item['id'], $item['name'] ) ) {
						$raw_sort   = (string) ( $item['image_sort'] ?? $item['imageSort'] ?? 'date_asc' );
						$image_sort = in_array( $raw_sort, $valid_sorts, true ) ? $raw_sort : 'date_asc';

						$sanitized_items[] = [
							'type'       => sanitize_text_field( (string) $item['type'] ),
							'id'         => (int) $item['id'],
							'name'       => sanitize_text_field( (string) $item['name'] ),
							'image_sort' => $image_sort,
						];
					}
				}
				update_post_meta( $post_id, '_eg_media_album_items', wp_json_encode( $sanitized_items ) );
			} else {
				update_post_meta( $post_id, '_eg_media_album_items', wp_json_encode( [] ) );
			}
		}
	}
}

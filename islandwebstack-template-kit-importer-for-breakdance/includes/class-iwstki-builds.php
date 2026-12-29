<?php
/**
 * Custom builds.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom builds made on the library's "Build your own" page.
 *
 * A build is a kit with the customer's own choice of pages, sections, colours
 * and fonts. It imports exactly like a kit; its code (build-xxxxxxxxxx) is the
 * import slug.
 */
class IWSTKI_Builds {

	/**
	 * "Your custom builds" panel on the Kits screen.
	 *
	 * @param bool $force Skip the cached list.
	 */
	public static function panel( $force = false ) {
		$data   = IWSTKI_API::builds( $force );
		$builds = ( is_array( $data ) && ! empty( $data['builds'] ) ) ? (array) $data['builds'] : array();
		$done   = (array) get_option( 'iwstki_kits', array() );
		$ready  = IWSTKI_Breakdance::converter_available();
		?>
		<div class="iwstki-builds">
			<div class="iwstki-builds__head">
				<h2><?php esc_html_e( 'Your custom builds', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></h2>
				<a class="button" href="<?php echo esc_url( IWSTKI_API::store() . '/builder' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Build your own in the library', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a>
			</div>
			<?php if ( is_wp_error( $data ) ) : ?>
				<p class="description"><?php echo esc_html( $data->get_error_message() ); ?></p>
			<?php elseif ( $builds ) : ?>
				<ul class="iwstki-builds__list">
					<?php
					foreach ( $builds as $b ) :
						if ( ! is_array( $b ) ) {
							continue;
						}
						$slug = isset( $b['slug'] ) ? (string) $b['slug'] : '';
						if ( ! IWSTKI_API::is_build( $slug ) ) {
							continue;
						}
						$name     = sanitize_text_field( $b['name'] ?? $slug );
						$kit_name = sanitize_text_field( $b['kitName'] ?? ( $b['kit'] ?? '' ) );
						$owned    = ! empty( $b['free'] ) || IWSTKI_API::owns( (string) ( $b['kit'] ?? '' ) );
						$thumb    = IWSTKI_API::store_link( $b['thumb'] ?? '' );
						$edit     = IWSTKI_API::store_link( $b['edit'] ?? '' );
						?>
						<li class="iwstki-builds__item">
							<?php if ( $thumb ) : ?>
								<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
							<?php endif; ?>
							<div>
								<strong><?php echo esc_html( $name ); ?></strong>
								<span class="iwstki-meta">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: kit name. */
											__( 'Based on %s', 'islandwebstack-template-kit-importer-for-breakdance' ),
											$kit_name
										)
									);
									echo isset( $done[ $slug ] ) ? ' &middot; ' . esc_html__( 'Imported', 'islandwebstack-template-kit-importer-for-breakdance' ) : '';
									?>
								</span>
							</div>
							<span class="iwstki-builds__actions">
								<?php if ( $edit ) : ?>
									<a class="button" href="<?php echo esc_url( $edit ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Edit', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></a>
								<?php endif; ?>
								<?php if ( $owned ) : ?>
									<button type="button" class="button button-primary iwstki-import" data-slug="<?php echo esc_attr( $slug ); ?>" data-name="<?php echo esc_attr( $name ); ?>"<?php disabled( ! $ready ); ?>><?php echo isset( $done[ $slug ] ) ? esc_html__( 'Re-import', 'islandwebstack-template-kit-importer-for-breakdance' ) : esc_html__( 'Import', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
								<?php else : ?>
									<span class="description">
										<?php
										echo esc_html(
											sprintf(
												/* translators: %s: kit name. */
												__( 'Needs a license for %s', 'islandwebstack-template-kit-importer-for-breakdance' ),
												$kit_name
											)
										);
										?>
									</span>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( '' === IWSTKI_API::key() ) : ?>
				<p class="description"><?php esc_html_e( 'Save a license key under Settings to list the builds on your library account here. Builds of free kits can be imported with their build code below.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'No builds yet on the library account that holds your license key.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></p>
			<?php endif; ?>
			<p class="iwstki-builds__code">
				<label for="iwstki-build-code"><?php esc_html_e( 'Import a build by its code', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></label>
				<input type="text" id="iwstki-build-code" placeholder="build-xxxxxxxxxx" autocomplete="off" spellcheck="false">
				<button type="button" class="button" id="iwstki-build-go"<?php disabled( ! $ready ); ?>><?php esc_html_e( 'Import', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></button>
				<span class="description" id="iwstki-build-msg" hidden><?php esc_html_e( 'A build code looks like build- followed by 10 letters and numbers.', 'islandwebstack-template-kit-importer-for-breakdance' ); ?></span>
			</p>
		</div>
		<?php
	}
}

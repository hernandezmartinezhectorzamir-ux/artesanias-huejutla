<?php
/**
 * Rendimiento: compresión y caché del navegador en .htaccess, y limpieza del frente.
 *
 * Las reglas se escriben entre los marcadores "AH Rendimiento" del .htaccess de WordPress
 * (insert_with_markers) la primera vez que un administrador entra al panel, o con
 * `wp ah rendimiento`. Van dentro de <IfModule>: si el servidor no tiene el módulo, no hacen nada.
 *
 * @package AH_Gestion_TI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Optimización de entrega de recursos.
 */
final class AH_Rendimiento {

	/** Versión de las reglas: al cambiarla, se reescriben. */
	const VERSION = '2';

	/** Opción que guarda la versión aplicada. */
	const OPCION = 'ah_gti_htaccess_rendimiento';

	/** Marcador en el .htaccess. */
	const MARCADOR = 'AH Rendimiento';

	/**
	 * Registra hooks.
	 */
	public static function iniciar() {
		add_action( 'admin_init', array( __CLASS__, 'aplicar_si_hace_falta' ) );
		// Emojis del núcleo: un script y un estilo extra en cada página que el sitio no usa.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		// El latido (heartbeat) solo hace falta en el panel.
		add_action(
			'wp_enqueue_scripts',
			static function () {
				wp_deregister_script( 'heartbeat' );
			},
			100
		);
	}

	/**
	 * Reglas de compresión y caché del navegador.
	 *
	 * CSS y JS se cachean un año: el tema y el plugin los versionan por fecha de modificación,
	 * así que un cambio cambia la URL. Imágenes y videos, 30 días. El HTML nunca.
	 *
	 * @return string[]
	 */
	public static function reglas() {
		return array(
			// AddOutputFilterByType pertenece a mod_filter: sin ese módulo, Apache respondería error 500.
			'<IfModule mod_deflate.c>',
			'	<IfModule mod_filter.c>',
			'		AddOutputFilterByType DEFLATE text/html text/plain text/css text/xml text/javascript',
			'		AddOutputFilterByType DEFLATE application/javascript application/x-javascript application/json application/xml application/rss+xml',
			'		AddOutputFilterByType DEFLATE image/svg+xml font/ttf font/otf application/vnd.ms-fontobject',
			'	</IfModule>',
			'</IfModule>',
			'<IfModule mod_expires.c>',
			'	ExpiresActive On',
			'	ExpiresDefault "access plus 0 seconds"',
			'	ExpiresByType text/html "access plus 0 seconds"',
			'	ExpiresByType text/css "access plus 1 year"',
			'	ExpiresByType application/javascript "access plus 1 year"',
			'	ExpiresByType text/javascript "access plus 1 year"',
			'	ExpiresByType font/woff2 "access plus 1 year"',
			'	ExpiresByType font/woff "access plus 1 year"',
			'	ExpiresByType image/webp "access plus 30 days"',
			'	ExpiresByType image/jpeg "access plus 30 days"',
			'	ExpiresByType image/png "access plus 30 days"',
			'	ExpiresByType image/gif "access plus 30 days"',
			'	ExpiresByType image/svg+xml "access plus 30 days"',
			'	ExpiresByType image/x-icon "access plus 30 days"',
			'	ExpiresByType video/mp4 "access plus 30 days"',
			'</IfModule>',
			'<IfModule mod_headers.c>',
			'	<FilesMatch "\.(css|js|woff2?)$">',
			'		Header set Cache-Control "public, max-age=31536000, immutable"',
			'	</FilesMatch>',
			'	<FilesMatch "\.(webp|jpe?g|png|gif|svg|ico|mp4)$">',
			'		Header set Cache-Control "public, max-age=2592000"',
			'	</FilesMatch>',
			'</IfModule>',
		);
	}

	/**
	 * Escribe las reglas si la versión aplicada es otra.
	 */
	public static function aplicar_si_hace_falta() {
		if ( ! current_user_can( 'manage_options' ) || self::VERSION === get_option( self::OPCION ) ) {
			return;
		}
		self::aplicar();
	}

	/**
	 * Escribe las reglas en el .htaccess de WordPress.
	 *
	 * @return bool
	 */
	public static function aplicar() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		$archivo = get_home_path() . '.htaccess';
		if ( ! file_exists( $archivo ) || ! wp_is_writable( $archivo ) ) {
			return false;
		}
		$ok = insert_with_markers( $archivo, self::MARCADOR, self::reglas() );
		if ( $ok ) {
			update_option( self::OPCION, self::VERSION, false );
		}
		return $ok;
	}
}

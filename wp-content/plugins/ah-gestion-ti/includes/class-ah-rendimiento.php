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
		// Al vaciar la caché, WP Super Cache borra wp-content/cache/.htaccess. Sin ese archivo, en modo
		// Experto Apache entrega las páginas .html.gz como "application/x-gzip" y el navegador las DESCARGA.
		add_action( 'wp_cache_cleared', array( __CLASS__, 'asegurar_htaccess_cache' ) );
		add_action( 'init', array( __CLASS__, 'asegurar_htaccess_cache' ), 99 );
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
	 * Reglas de wp-content/cache/.htaccess: tipo y codificación de las páginas guardadas comprimidas.
	 * Son las mismas que genera WP Super Cache.
	 *
	 * @return string[]
	 */
	public static function reglas_cache() {
		return array(
			'<IfModule mod_mime.c>',
			'  <FilesMatch "\.html\.gz$">',
			'    ForceType text/html',
			'    FileETag None',
			'  </FilesMatch>',
			'  AddEncoding gzip .gz',
			'  AddType text/html .gz',
			'</IfModule>',
			'<IfModule mod_deflate.c>',
			'  SetEnvIfNoCase Request_URI \.gz$ no-gzip',
			'</IfModule>',
			'<IfModule mod_headers.c>',
			'  Header set Vary "Accept-Encoding, Cookie"',
			'  Header set Cache-Control "max-age=3, must-revalidate"',
			'</IfModule>',
			'<IfModule mod_expires.c>',
			'  ExpiresActive On',
			'  ExpiresByType text/html A3',
			'</IfModule>',
			'Options -Indexes',
		);
	}

	/**
	 * Si WP Super Cache está en modo Experto (mod_rewrite) y falta wp-content/cache/.htaccess, lo vuelve a crear.
	 * Solo revisa si el archivo existe (barato); escribe únicamente cuando falta.
	 */
	public static function asegurar_htaccess_cache() {
		global $wp_cache_mod_rewrite, $cache_path;
		if ( empty( $wp_cache_mod_rewrite ) ) {
			return;
		}
		$carpeta = ! empty( $cache_path ) ? trailingslashit( $cache_path ) : trailingslashit( WP_CONTENT_DIR ) . 'cache/';
		$archivo = $carpeta . '.htaccess';
		if ( file_exists( $archivo ) || ! is_dir( $carpeta ) || ! wp_is_writable( $carpeta ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		insert_with_markers( $archivo, 'supercache', self::reglas_cache() );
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

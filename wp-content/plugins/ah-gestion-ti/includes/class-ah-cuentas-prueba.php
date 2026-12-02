<?php
/**
 * Cuentas de prueba ligadas a un solo dispositivo.
 *
 * Pensadas para repartir entre compañeros o evaluadores: cada cuenta queda ligada al primer
 * teléfono, tableta o computadora donde se inicia sesión. En cualquier otro dispositivo el
 * inicio de sesión se rechaza hasta que el administrador la libere.
 *
 * Cómo se reconoce el dispositivo: al iniciar sesión por primera vez se guarda en el navegador
 * una cookie con un identificador aleatorio y en la base solo su HMAC. Funciona igual en Android,
 * iPhone, tabletas y computadoras. Límite honesto: si la persona borra los datos del navegador,
 * usa modo incógnito u otro navegador del mismo equipo, el sitio lo ve como otro dispositivo; en
 * ese caso el administrador la libera desde Gestión TI → Cuentas de prueba.
 *
 * Las cuentas que los clientes crean por su cuenta no se ven afectadas.
 *
 * @package AH_Gestion_TI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cuentas de prueba con un dispositivo.
 */
final class AH_Cuentas_Prueba {

	/** Meta que marca la cuenta como de prueba. */
	const META = '_ah_cuenta_prueba';

	/** Meta con el HMAC del identificador del dispositivo ligado. */
	const META_DISPOSITIVO = '_ah_dispositivo_hash';

	/** Meta con la descripción del dispositivo y la fecha en que se ligó. */
	const META_DETALLE = '_ah_dispositivo_detalle';

	/** Cookie del dispositivo. */
	const COOKIE = 'ah_dispositivo';

	/** Página de administración. */
	const PAGINA = 'ah-gti-cuentas-prueba';

	/** Prefijo del usuario: prueba01, prueba02… */
	const PREFIJO = 'prueba';

	/**
	 * Registra hooks.
	 */
	public static function iniciar() {
		add_filter( 'wp_authenticate_user', array( __CLASS__, 'comprobar_dispositivo' ), 30 );
		add_action( 'wp_login', array( __CLASS__, 'ligar_dispositivo' ), 10, 2 );
		add_filter( 'allow_password_reset', array( __CLASS__, 'sin_recuperar_contrasena' ), 10, 2 );
		add_action( 'woocommerce_save_account_details_errors', array( __CLASS__, 'sin_cambiar_datos' ), 10, 2 );
		add_action( 'woocommerce_before_edit_account_form', array( __CLASS__, 'aviso_mi_cuenta' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 32 );
		add_action( 'admin_post_ah_prueba_crear', array( __CLASS__, 'crear' ) );
		add_action( 'admin_post_ah_prueba_liberar', array( __CLASS__, 'liberar' ) );
		add_action( 'admin_post_ah_prueba_clave', array( __CLASS__, 'nueva_clave' ) );
	}

	/**
	 * ¿Es una cuenta de prueba?
	 *
	 * @param int $user_id Usuario.
	 * @return bool
	 */
	public static function es_prueba( $user_id ) {
		return '1' === get_user_meta( $user_id, self::META, true );
	}

	/**
	 * HMAC del identificador (en la base nunca se guarda el identificador en claro).
	 *
	 * @param string $token Identificador.
	 * @return string
	 */
	private static function hash( $token ) {
		return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
	}

	/**
	 * Identificador que trae el navegador, o cadena vacía.
	 *
	 * @return string
	 */
	private static function token_navegador() {
		$token = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		return preg_match( '/^[A-Za-z0-9]{40}$/', $token ) ? $token : '';
	}

	/**
	 * Guarda la cookie del dispositivo (400 días, el máximo que aceptan los navegadores).
	 *
	 * @param string $token Identificador.
	 */
	private static function guardar_cookie( $token ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			self::COOKIE,
			$token,
			array(
				'expires'  => time() + 400 * DAY_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		$_COOKIE[ self::COOKIE ] = $token;
	}

	/**
	 * Rechaza el inicio de sesión si la cuenta ya está ligada a otro dispositivo.
	 *
	 * @param WP_User|WP_Error $usuario Usuario autenticado hasta ahora.
	 * @return WP_User|WP_Error
	 */
	public static function comprobar_dispositivo( $usuario ) {
		if ( ! ( $usuario instanceof WP_User ) || ! self::es_prueba( $usuario->ID ) ) {
			return $usuario;
		}
		$ligado = (string) get_user_meta( $usuario->ID, self::META_DISPOSITIVO, true );
		if ( '' === $ligado ) {
			return $usuario;
		}
		$token = self::token_navegador();
		if ( '' !== $token && hash_equals( $ligado, self::hash( $token ) ) ) {
			return $usuario;
		}
		return new WP_Error(
			'ah_cuenta_otro_dispositivo',
			__( 'Esta cuenta de prueba ya se está usando en otro dispositivo. Cada cuenta de prueba funciona en un solo teléfono, tableta o computadora. Si necesitas cambiar de dispositivo, pide al administrador que la libere.', 'ah-gestion-ti' )
		);
	}

	/**
	 * Primer inicio de sesión: liga la cuenta a este dispositivo. Siguientes: renueva la cookie.
	 *
	 * @param string  $login   Usuario.
	 * @param WP_User $usuario Usuario.
	 */
	public static function ligar_dispositivo( $login, $usuario ) {
		if ( ! ( $usuario instanceof WP_User ) || ! self::es_prueba( $usuario->ID ) ) {
			return;
		}
		$token = self::token_navegador();
		if ( '' === $token ) {
			$token = wp_generate_password( 40, false );
		}
		self::guardar_cookie( $token );
		if ( '' !== (string) get_user_meta( $usuario->ID, self::META_DISPOSITIVO, true ) ) {
			return;
		}
		$agente = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		update_user_meta( $usuario->ID, self::META_DISPOSITIVO, self::hash( $token ) );
		update_user_meta(
			$usuario->ID,
			self::META_DETALLE,
			array(
				'dispositivo' => AH_Calculos::dispositivo_desde_agente( $agente ),
				'fecha'       => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Las cuentas de prueba no recuperan contraseña por correo (su correo no recibe mensajes).
	 *
	 * @param bool $permitir Valor original.
	 * @param int  $user_id  Usuario.
	 * @return bool
	 */
	public static function sin_recuperar_contrasena( $permitir, $user_id ) {
		return self::es_prueba( (int) $user_id ) ? false : $permitir;
	}

	/**
	 * En Mi cuenta, una cuenta de prueba no puede cambiar su correo ni su contraseña.
	 *
	 * @param WP_Error $errores Errores.
	 * @param stdClass $usuario Datos enviados.
	 */
	public static function sin_cambiar_datos( $errores, $usuario ) {
		$user_id = isset( $usuario->ID ) ? (int) $usuario->ID : get_current_user_id();
		if ( ! self::es_prueba( $user_id ) ) {
			return;
		}
		$actual = get_userdata( $user_id );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce ya verificó el nonce; solo se comprueba si viene vacía, una contraseña no se sanea.
		$clave_nueva = isset( $_POST['password_1'] ) ? (string) wp_unslash( $_POST['password_1'] ) : '';
		if ( '' !== $clave_nueva || ( $actual && isset( $usuario->user_email ) && $usuario->user_email !== $actual->user_email ) ) {
			$errores->add( 'ah_cuenta_prueba', __( 'Las cuentas de prueba no pueden cambiar su correo ni su contraseña.', 'ah-gestion-ti' ) );
		}
	}

	/**
	 * Aviso en "Detalles de la cuenta".
	 */
	public static function aviso_mi_cuenta() {
		if ( self::es_prueba( get_current_user_id() ) && function_exists( 'wc_print_notice' ) ) {
			wc_print_notice( esc_html__( 'Estás usando una cuenta de prueba: funciona solo en este dispositivo y su correo y contraseña no se pueden cambiar.', 'ah-gestion-ti' ), 'notice' );
		}
	}

	/* ---------------------------------------------------------------------
	 * Administración
	 * ------------------------------------------------------------------ */

	/**
	 * Submenú en Gestión TI.
	 */
	public static function menu() {
		add_submenu_page( AH_Tablero::PAGINA, __( 'Cuentas de prueba', 'ah-gestion-ti' ), __( 'Cuentas de prueba', 'ah-gestion-ti' ), 'create_users', self::PAGINA, array( __CLASS__, 'pagina' ) );
	}

	/**
	 * Cuentas de prueba existentes, ordenadas por usuario.
	 *
	 * @return WP_User[]
	 */
	public static function cuentas() {
		return get_users(
			array(
				'meta_key'   => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Pocas cuentas, solo en el panel.
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'orderby'    => 'login',
				'order'      => 'ASC',
			)
		);
	}

	/**
	 * Dominio para los correos de prueba (el del propio sitio, nunca uno ajeno).
	 *
	 * @return string
	 */
	private static function dominio() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return ( $host && false !== strpos( $host, '.' ) ) ? $host : 'example.com';
	}

	/**
	 * Contraseñas recién generadas para mostrarlas una sola vez al administrador.
	 *
	 * @param array<string,string> $claves usuario => contraseña.
	 */
	private static function recordar_claves( $claves ) {
		set_transient( 'ah_prueba_claves_' . get_current_user_id(), $claves, 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * Comprueba permisos y nonce de las acciones.
	 *
	 * @param string $accion Acción.
	 */
	private static function autorizar( $accion ) {
		check_admin_referer( $accion );
		if ( ! current_user_can( 'create_users' ) ) {
			wp_die( esc_html__( 'No tienes permiso.', 'ah-gestion-ti' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Vuelve a la página con un aviso.
	 *
	 * @param string $codigo Código del aviso.
	 */
	private static function volver( $codigo ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => self::PAGINA,
					'ah_aviso' => $codigo,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Crea N cuentas nuevas (prueba01, prueba02…) a continuación de las existentes.
	 */
	public static function crear() {
		self::autorizar( 'ah_prueba_crear' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- autorizar() ya verificó el nonce.
		$cantidad = isset( $_POST['cantidad'] ) ? min( 50, max( 1, absint( $_POST['cantidad'] ) ) ) : 10;
		$claves   = array();
		$numero   = 1;
		$creadas  = 0;
		while ( $creadas < $cantidad && $numero < 1000 ) {
			$login = self::PREFIJO . str_pad( (string) $numero, 2, '0', STR_PAD_LEFT );
			++$numero;
			if ( username_exists( $login ) ) {
				continue;
			}
			$correo = $login . '@' . self::dominio();
			if ( email_exists( $correo ) ) {
				continue;
			}
			$clave   = AH_Calculos::contrasena_legible( 10 );
			$user_id = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_pass'    => $clave,
					'user_email'   => $correo,
					'first_name'   => __( 'Prueba', 'ah-gestion-ti' ),
					'last_name'    => substr( $login, strlen( self::PREFIJO ) ),
					'display_name' => __( 'Prueba', 'ah-gestion-ti' ) . ' ' . substr( $login, strlen( self::PREFIJO ) ),
					'role'         => 'customer',
				)
			);
			if ( is_wp_error( $user_id ) ) {
				continue;
			}
			update_user_meta( $user_id, self::META, '1' );
			// El correo es del propio sitio y no recibe mensajes: se marca como confirmado.
			update_user_meta( $user_id, AH_Verificacion::META, '1' );
			$claves[ $login ] = $clave;
			++$creadas;
		}
		self::recordar_claves( $claves );
		self::volver( $claves ? 'creadas' : 'ninguna' );
	}

	/**
	 * Libera una cuenta (o todas) para que pueda usarse en otro dispositivo.
	 */
	public static function liberar() {
		self::autorizar( 'ah_prueba_liberar' );
		$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- autorizar() ya verificó el nonce.
		$ids     = $user_id ? array( $user_id ) : wp_list_pluck( self::cuentas(), 'ID' );
		foreach ( $ids as $id ) {
			if ( ! self::es_prueba( $id ) ) {
				continue;
			}
			delete_user_meta( $id, self::META_DISPOSITIVO );
			delete_user_meta( $id, self::META_DETALLE );
			// Cierra sus sesiones abiertas: el siguiente dispositivo que entre queda ligado.
			WP_Session_Tokens::get_instance( $id )->destroy_all();
		}
		self::volver( 'liberada' );
	}

	/**
	 * Genera una contraseña nueva para una cuenta de prueba.
	 */
	public static function nueva_clave() {
		self::autorizar( 'ah_prueba_clave' );
		$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- autorizar() ya verificó el nonce.
		$usuario = get_userdata( $user_id );
		if ( ! $usuario || ! self::es_prueba( $user_id ) ) {
			self::volver( 'ninguna' );
		}
		$clave = AH_Calculos::contrasena_legible( 10 );
		wp_set_password( $clave, $user_id );
		self::recordar_claves( array( $usuario->user_login => $clave ) );
		self::volver( 'clave' );
	}

	/**
	 * Página "Cuentas de prueba".
	 */
	public static function pagina() {
		if ( ! current_user_can( 'create_users' ) ) {
			return;
		}
		$cuentas = self::cuentas();
		$clave_t = 'ah_prueba_claves_' . get_current_user_id();
		$claves  = get_transient( $clave_t );
		if ( $claves ) {
			// Se muestran una sola vez.
			delete_transient( $clave_t );
		}
		$ligadas = 0;
		foreach ( $cuentas as $cuenta ) {
			if ( get_user_meta( $cuenta->ID, self::META_DISPOSITIVO, true ) ) {
				++$ligadas;
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo elige un mensaje fijo.
		$aviso     = isset( $_GET['ah_aviso'] ) ? sanitize_key( wp_unslash( $_GET['ah_aviso'] ) ) : '';
		$textos    = array(
			'creadas'  => __( 'Cuentas creadas. Copia las contraseñas ahora: por seguridad no se vuelven a mostrar.', 'ah-gestion-ti' ),
			'clave'    => __( 'Contraseña nueva generada. Cópiala ahora: no se vuelve a mostrar.', 'ah-gestion-ti' ),
			'liberada' => __( 'Listo: la cuenta puede usarse en un dispositivo nuevo. El siguiente dispositivo donde inicie sesión quedará ligado.', 'ah-gestion-ti' ),
			'ninguna'  => __( 'No se hizo ningún cambio.', 'ah-gestion-ti' ),
		);
		$mi_cuenta = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Cuentas de prueba', 'ah-gestion-ti' ); ?></h1>
			<p><?php esc_html_e( 'Cuentas para compartir con compañeros o evaluadores. Cada una funciona en un solo dispositivo (teléfono Android o iPhone, tableta o computadora): el primero donde inicia sesión. En otro dispositivo el acceso se rechaza hasta que la liberes aquí.', 'ah-gestion-ti' ); ?></p>
			<p class="description"><?php esc_html_e( 'El dispositivo se reconoce con una cookie del navegador. Si la persona borra los datos del navegador, usa modo incógnito u otro navegador, el sitio lo considera otro dispositivo: libera la cuenta para que vuelva a entrar.', 'ah-gestion-ti' ); ?></p>

			<?php if ( isset( $textos[ $aviso ] ) ) : ?>
				<div class="notice notice-<?php echo 'ninguna' === $aviso ? 'warning' : 'success'; ?>"><p><?php echo esc_html( $textos[ $aviso ] ); ?></p></div>
			<?php endif; ?>

			<?php if ( $claves ) : ?>
				<h2><?php esc_html_e( 'Datos de acceso (se muestran una sola vez)', 'ah-gestion-ti' ); ?></h2>
				<?php /* translators: %s: URL de Mi cuenta. */ ?>
				<p><?php echo esc_html( sprintf( __( 'Inician sesión en %s con el usuario o el correo y la contraseña.', 'ah-gestion-ti' ), $mi_cuenta ) ); ?></p>
				<table class="widefat striped" style="max-width:720px">
					<thead><tr><th><?php esc_html_e( 'Usuario', 'ah-gestion-ti' ); ?></th><th><?php esc_html_e( 'Correo', 'ah-gestion-ti' ); ?></th><th><?php esc_html_e( 'Contraseña', 'ah-gestion-ti' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $claves as $login => $clave ) : ?>
						<tr><td><code><?php echo esc_html( $login ); ?></code></td><td><code><?php echo esc_html( $login . '@' . self::dominio() ); ?></code></td><td><code><?php echo esc_html( $clave ); ?></code></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p><textarea readonly rows="<?php echo (int) min( 12, count( $claves ) + 1 ); ?>" style="width:100%;max-width:720px;font-family:monospace" onclick="this.select()">
				<?php
				foreach ( $claves as $login => $clave ) {
					echo esc_textarea( $login . '@' . self::dominio() . '  |  ' . $clave ) . "\n";
				}
				?>
				</textarea></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Crear cuentas', 'ah-gestion-ti' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'ah_prueba_crear' ); ?>
				<input type="hidden" name="action" value="ah_prueba_crear">
				<label for="ah-cantidad"><?php esc_html_e( 'Cantidad', 'ah-gestion-ti' ); ?></label>
				<input id="ah-cantidad" type="number" name="cantidad" min="1" max="50" value="10" class="small-text">
				<?php submit_button( __( 'Crear cuentas de prueba', 'ah-gestion-ti' ), 'primary', 'submit', false ); ?>
			</form>

			<?php /* translators: 1: total de cuentas, 2: cuentas ligadas. */ ?>
			<h2><?php echo esc_html( sprintf( __( 'Cuentas (%1$d en total, %2$d ya ligadas a un dispositivo)', 'ah-gestion-ti' ), count( $cuentas ), $ligadas ) ); ?></h2>
			<?php if ( ! $cuentas ) : ?>
				<p><?php esc_html_e( 'Todavía no hay cuentas de prueba.', 'ah-gestion-ti' ); ?></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:980px">
					<thead><tr>
						<th><?php esc_html_e( 'Usuario', 'ah-gestion-ti' ); ?></th>
						<th><?php esc_html_e( 'Correo', 'ah-gestion-ti' ); ?></th>
						<th><?php esc_html_e( 'Dispositivo', 'ah-gestion-ti' ); ?></th>
						<th><?php esc_html_e( 'Acciones', 'ah-gestion-ti' ); ?></th>
					</tr></thead>
					<tbody>
					<?php
					foreach ( $cuentas as $cuenta ) :
						$detalle = get_user_meta( $cuenta->ID, self::META_DETALLE, true );
						$ligada  = (bool) get_user_meta( $cuenta->ID, self::META_DISPOSITIVO, true );
						$liberar = wp_nonce_url( admin_url( 'admin-post.php?action=ah_prueba_liberar&user_id=' . $cuenta->ID ), 'ah_prueba_liberar' );
						$clave   = wp_nonce_url( admin_url( 'admin-post.php?action=ah_prueba_clave&user_id=' . $cuenta->ID ), 'ah_prueba_clave' );
						?>
						<tr>
							<td><code><?php echo esc_html( $cuenta->user_login ); ?></code></td>
							<td><?php echo esc_html( $cuenta->user_email ); ?></td>
							<td>
								<?php if ( $ligada ) : ?>
									<strong><?php echo esc_html( is_array( $detalle ) && ! empty( $detalle['dispositivo'] ) ? $detalle['dispositivo'] : __( 'Ligada', 'ah-gestion-ti' ) ); ?></strong>
									<?php if ( is_array( $detalle ) && ! empty( $detalle['fecha'] ) ) : ?>
										<br><span class="description"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $detalle['fecha'] ) ); ?></span>
									<?php endif; ?>
								<?php else : ?>
									<span style="color:#00a32a"><?php esc_html_e( 'Libre: se ligará al primer dispositivo que inicie sesión', 'ah-gestion-ti' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $ligada ) : ?>
									<a class="button" href="<?php echo esc_url( $liberar ); ?>"><?php esc_html_e( 'Liberar dispositivo', 'ah-gestion-ti' ); ?></a>
								<?php endif; ?>
								<a class="button" href="<?php echo esc_url( $clave ); ?>" onclick="return confirm('<?php echo esc_js( __( '¿Generar una contraseña nueva? La anterior dejará de funcionar.', 'ah-gestion-ti' ) ); ?>')"><?php esc_html_e( 'Nueva contraseña', 'ah-gestion-ti' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( $ligadas ) : ?>
					<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ah_prueba_liberar' ), 'ah_prueba_liberar' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( '¿Liberar todas las cuentas? Se cerrarán sus sesiones abiertas.', 'ah-gestion-ti' ) ); ?>')"><?php esc_html_e( 'Liberar todas', 'ah-gestion-ti' ); ?></a></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}

<?php
/**
 * Contenido SEO: artículos del blog, preguntas frecuentes y títulos/descripciones de búsqueda.
 *
 * Lo usan el comando `wp ah sembrar` y el botón *Gestión TI → Contenido SEO*, para poder
 * aplicarlo también en un hosting sin WP-CLI. Todo es idempotente: se puede repetir.
 *
 * @package AH_Gestion_TI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contenido y SEO de la tienda.
 */
final class AH_Contenido {

	/** Página de administración. */
	const PAGINA = 'ah-gti-contenido-seo';

	/** Largo máximo de un título de búsqueda antes de que Google lo corte. */
	const TITULO_MAX = 60;

	/** Sufijo de marca en los títulos de búsqueda. */
	const MARCA = ' | Artesanías Huejutla';

	/**
	 * Registra hooks.
	 */
	public static function iniciar() {
		add_action( 'woocommerce_after_shop_loop', array( __CLASS__, 'faq_categoria' ), 30 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 33 );
		add_action( 'admin_post_ah_contenido_aplicar', array( __CLASS__, 'aplicar_desde_panel' ) );
	}

	/* ---------------------------------------------------------------------
	 * Datos
	 * ------------------------------------------------------------------ */

	/**
	 * Datos de un archivo de datos-demo.
	 *
	 * @param string $nombre Nombre sin extensión.
	 * @return array
	 */
	public static function datos( $nombre ) {
		$archivo = AH_GTI_DIR . 'datos-demo/' . $nombre . '.php';
		return file_exists( $archivo ) ? (array) include $archivo : array();
	}

	/* ---------------------------------------------------------------------
	 * Reglas de títulos y descripciones
	 * ------------------------------------------------------------------ */

	/**
	 * Título de búsqueda: con la marca si cabe en 60 caracteres; si no, sin ella.
	 *
	 * @param string $titulo Título sin marca.
	 * @param string $sufijo Sufijo preferido.
	 * @return string
	 */
	public static function titulo_seo( $titulo, $sufijo = self::MARCA ) {
		$titulo = trim( (string) $titulo );
		if ( mb_strlen( $titulo . $sufijo ) <= self::TITULO_MAX ) {
			return $titulo . $sufijo;
		}
		if ( self::MARCA !== $sufijo && mb_strlen( $titulo . self::MARCA ) <= self::TITULO_MAX ) {
			return $titulo . self::MARCA;
		}
		return $titulo;
	}

	/**
	 * Título de búsqueda de un producto.
	 *
	 * @param string $nombre Nombre del producto.
	 * @return string
	 */
	public static function titulo_producto( $nombre ) {
		return self::titulo_seo( $nombre, ' | Artesanía hecha a mano en Huejutla' );
	}

	/**
	 * Descripción de búsqueda de un producto: 120 a 160 caracteres, cortada en una palabra.
	 *
	 * @param string $corta  Descripción corta.
	 * @param string $origen Lugar de elaboración.
	 * @return string
	 */
	public static function descripcion_producto( $corta, $origen ) {
		$texto = rtrim( trim( wp_strip_all_tags( (string) $corta ) ), '.' ) . '. Hecho a mano en ' . trim( (string) $origen ) . '. Envíos a todo México.';
		if ( mb_strlen( $texto ) < 120 ) {
			$texto .= ' Cada pieza es única.';
		}
		return self::recortar( $texto, 160 );
	}

	/**
	 * Recorta un texto sin partir palabras.
	 *
	 * @param string $texto Texto.
	 * @param int    $max   Máximo de caracteres.
	 * @return string
	 */
	public static function recortar( $texto, $max ) {
		if ( mb_strlen( $texto ) <= $max ) {
			return $texto;
		}
		$corte = mb_substr( $texto, 0, $max );
		$fin   = mb_strrpos( $corte, ' ' );
		return rtrim( false !== $fin ? mb_substr( $corte, 0, $fin ) : $corte, ' ,;:' );
	}

	/* ---------------------------------------------------------------------
	 * Utilidades de contenido (también las usa WP-CLI)
	 * ------------------------------------------------------------------ */

	/**
	 * Reemplaza marcadores de enlaces internos: {{producto:slug}}, {{categoria:slug}},
	 * {{pagina:slug}}, {{entrada:slug}} y {{tienda}}.
	 *
	 * @param string $html Contenido.
	 * @return string
	 */
	public static function enlaces( $html ) {
		return preg_replace_callback(
			'/\{\{(producto|categoria|pagina|entrada):([a-z0-9-]+)\}\}|\{\{tienda\}\}/',
			static function ( $m ) {
				if ( '{{tienda}}' === $m[0] ) {
					return wc_get_page_permalink( 'shop' );
				}
				if ( 'producto' === $m[1] ) {
					$post = get_page_by_path( $m[2], OBJECT, 'product' );
					return $post ? get_permalink( $post ) : home_url( '/' );
				}
				if ( 'categoria' === $m[1] ) {
					$termino = get_term_by( 'slug', $m[2], 'product_cat' );
					return $termino ? get_term_link( $termino ) : home_url( '/' );
				}
				if ( 'entrada' === $m[1] ) {
					$entrada = get_page_by_path( $m[2], OBJECT, 'post' );
					return $entrada ? get_permalink( $entrada ) : home_url( '/' . $m[2] . '/' );
				}
				$pagina = get_page_by_path( $m[2] );
				return $pagina ? get_permalink( $pagina ) : home_url( '/' . $m[2] . '/' );
			},
			$html
		);
	}

	/**
	 * Convierte HTML simple (un elemento por línea) a bloques de Gutenberg.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function bloques( $html ) {
		$lineas = preg_split( '/\n(?=<h2|<p|<ul|\[)/', trim( $html ) );
		$salida = '';
		foreach ( $lineas as $bloque ) {
			$bloque = trim( $bloque );
			if ( 0 === strpos( $bloque, '<h2' ) ) {
				$salida .= "<!-- wp:heading -->\n" . str_replace( '<h2>', '<h2 class="wp-block-heading">', $bloque ) . "\n<!-- /wp:heading -->\n\n";
			} elseif ( 0 === strpos( $bloque, '<ul' ) ) {
				$items   = preg_replace( '/<li>(.*?)<\/li>/s', "<!-- wp:list-item -->\n<li>$1</li>\n<!-- /wp:list-item -->", $bloque );
				$salida .= "<!-- wp:list -->\n" . str_replace( '<ul>', '<ul class="wp-block-list">', $items ) . "\n<!-- /wp:list -->\n\n";
			} elseif ( 0 === strpos( $bloque, '[' ) ) {
				$salida .= "<!-- wp:shortcode -->\n" . $bloque . "\n<!-- /wp:shortcode -->\n\n";
			} else {
				$salida .= "<!-- wp:paragraph -->\n" . $bloque . "\n<!-- /wp:paragraph -->\n\n";
			}
		}
		return $salida;
	}

	/**
	 * Crea o actualiza una entrada por slug.
	 *
	 * @param string $tipo  Tipo de contenido.
	 * @param string $slug  Slug.
	 * @param array  $datos Datos de wp_insert_post.
	 * @return int
	 */
	public static function guardar_entrada( $tipo, $slug, array $datos ) {
		$existente = get_page_by_path( $slug, OBJECT, $tipo );
		$autor     = get_user_by( 'login', 'admin_ah' );
		$datos     = array_merge(
			array(
				'post_type'   => $tipo,
				'post_name'   => $slug,
				'post_status' => 'publish',
				'post_author' => $autor ? (int) $autor->ID : 1,
			),
			$datos
		);
		if ( $existente ) {
			$datos['ID'] = $existente->ID;
			return (int) wp_update_post( $datos );
		}
		return (int) wp_insert_post( $datos );
	}

	/**
	 * Adjunto por nombre de archivo (el slug del adjunto es el nombre sin extensión).
	 *
	 * @param string $archivo Nombre de archivo.
	 * @return int
	 */
	public static function imagen( $archivo ) {
		$adjunto = get_page_by_path( sanitize_title( pathinfo( (string) $archivo, PATHINFO_FILENAME ) ), OBJECT, 'attachment' );
		return $adjunto ? (int) $adjunto->ID : 0;
	}

	/* ---------------------------------------------------------------------
	 * Aplicación
	 * ------------------------------------------------------------------ */

	/**
	 * Artículos del blog. Con $solo_nuevos no toca los que ya existen (conserva lo editado en el panel).
	 *
	 * @param array $articulos   Definición (datos-demo/paginas.php → blog).
	 * @param bool  $solo_nuevos Crear solo los que faltan.
	 * @return int Artículos creados o actualizados.
	 */
	public static function articulos( array $articulos, $solo_nuevos = false ) {
		$hechos = 0;
		$fecha  = strtotime( '-40 days' );
		foreach ( $articulos as $i => list( $titulo, $slug, $categoria, $imagen, $extracto, $contenido, $relacionados, $meta_titulo, $meta_desc, $clave ) ) {
			$existente = get_page_by_path( $slug, OBJECT, 'post' );
			if ( $solo_nuevos && $existente ) {
				continue;
			}
			$termino = term_exists( $categoria, 'category' );
			if ( ! $termino ) {
				$termino = wp_insert_term( $categoria, 'category' );
			}
			$datos = array(
				'post_title'    => $titulo,
				'post_excerpt'  => $extracto,
				'post_content'  => self::bloques( self::enlaces( $contenido ) ),
				'post_category' => array( (int) $termino['term_id'] ),
			);
			if ( ! $existente ) {
				// Los artículos de la definición original llevan fechas escalonadas; los nuevos, la de hoy.
				$datos['post_date'] = $i < 5 ? gmdate( 'Y-m-d 10:00:00', $fecha + $i * 7 * DAY_IN_SECONDS ) : current_time( 'mysql' );
			}
			$id = self::guardar_entrada( 'post', $slug, $datos );
			if ( ! $id ) {
				continue;
			}
			$imagen_id = self::imagen( $imagen );
			if ( $imagen_id ) {
				set_post_thumbnail( $id, $imagen_id );
			}
			$ids_rel = array();
			foreach ( $relacionados as $slug_producto ) {
				$producto_rel = get_page_by_path( $slug_producto, OBJECT, 'product' );
				if ( $producto_rel ) {
					$ids_rel[] = $producto_rel->ID;
				}
			}
			update_post_meta( $id, '_ah_productos_relacionados', $ids_rel );
			update_post_meta( $id, 'rank_math_title', self::titulo_seo( $meta_titulo ) );
			update_post_meta( $id, 'rank_math_description', $meta_desc );
			update_post_meta( $id, 'rank_math_focus_keyword', $clave );
			++$hechos;
		}
		return $hechos;
	}

	/**
	 * Título, descripción y palabra clave de búsqueda de las categorías de producto.
	 *
	 * @return int
	 */
	public static function seo_categorias() {
		$hechas = 0;
		foreach ( (array) ( self::datos( 'seo' )['categorias'] ?? array() ) as $slug => list( $titulo, $descripcion, $clave ) ) {
			$termino = get_term_by( 'slug', $slug, 'product_cat' );
			if ( ! $termino ) {
				continue;
			}
			update_term_meta( $termino->term_id, 'rank_math_title', $titulo );
			update_term_meta( $termino->term_id, 'rank_math_description', $descripcion );
			update_term_meta( $termino->term_id, 'rank_math_focus_keyword', $clave );
			++$hechas;
		}
		return $hechas;
	}

	/**
	 * Corrige títulos de búsqueda de producto de más de 60 caracteres y descripciones de menos de 120.
	 * Solo cambia los que no cumplen; los demás se respetan tal como están.
	 *
	 * @return int
	 */
	public static function seo_productos() {
		$hechos = 0;
		foreach ( get_posts(
			array(
				'post_type'   => 'product',
				'numberposts' => -1,
				'post_status' => 'publish',
			)
		) as $post ) {
			$producto = wc_get_product( $post->ID );
			if ( ! $producto ) {
				continue;
			}
			$titulo      = (string) get_post_meta( $post->ID, 'rank_math_title', true );
			$descripcion = (string) get_post_meta( $post->ID, 'rank_math_description', true );
			$cambio      = false;
			if ( '' === $titulo || mb_strlen( $titulo ) > self::TITULO_MAX ) {
				update_post_meta( $post->ID, 'rank_math_title', self::titulo_producto( $producto->get_name() ) );
				$cambio = true;
			}
			if ( '' === $descripcion || mb_strlen( $descripcion ) < 120 || mb_strlen( $descripcion ) > 160 ) {
				$origen = $producto->get_attribute( 'Lugar de elaboración' );
				update_post_meta( $post->ID, 'rank_math_description', self::descripcion_producto( $producto->get_short_description(), $origen ? $origen : 'Huejutla de Reyes, Hidalgo' ) );
				$cambio = true;
			}
			if ( $cambio ) {
				++$hechos;
			}
		}
		return $hechos;
	}

	/**
	 * Vuelve a escribir el contenido de la página de preguntas frecuentes desde su definición.
	 *
	 * @return bool
	 */
	public static function pagina_preguntas() {
		$paginas = self::datos( 'paginas' );
		$p       = $paginas['paginas']['preguntas-frecuentes'] ?? null;
		$pagina  = get_page_by_path( 'preguntas-frecuentes' );
		if ( ! $p || ! $pagina ) {
			return false;
		}
		return (bool) wp_update_post(
			array(
				'ID'           => $pagina->ID,
				'post_content' => self::bloques( self::enlaces( $p[1] ) ),
			)
		);
	}

	/**
	 * Aplica todo el contenido SEO.
	 *
	 * @return array<string,int|bool>
	 */
	public static function aplicar() {
		$paginas   = self::datos( 'paginas' );
		$resultado = array(
			'articulos'  => self::articulos( (array) ( $paginas['blog'] ?? array() ), true ),
			'preguntas'  => self::pagina_preguntas(),
			'categorias' => self::seo_categorias(),
			'productos'  => self::seo_productos(),
		);
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		update_option( 'ah_gti_contenido_seo', array_merge( $resultado, array( 'fecha' => current_time( 'mysql' ) ) ), false );
		return $resultado;
	}

	/* ---------------------------------------------------------------------
	 * Preguntas frecuentes por categoría
	 * ------------------------------------------------------------------ */

	/**
	 * Preguntas de la categoría actual, con datos estructurados FAQPage, solo en la primera página.
	 */
	public static function faq_categoria() {
		if ( ! is_product_category() || is_paged() ) {
			return;
		}
		$termino   = get_queried_object();
		$preguntas = self::datos( 'seo' )['faq'][ $termino->slug ?? '' ] ?? array();
		if ( ! $preguntas || ! class_exists( 'AH_SEO' ) ) {
			return;
		}
		$lineas = array();
		foreach ( $preguntas as list( $pregunta, $respuesta ) ) {
			$lineas[] = $pregunta . ' || ' . $respuesta;
		}
		/* translators: %s: nombre de la categoría. */
		echo '<section class="ah-faq-categoria" aria-labelledby="ah-faq-categoria-titulo"><h2 id="ah-faq-categoria-titulo">' . esc_html( sprintf( __( 'Preguntas frecuentes sobre %s', 'ah-gestion-ti' ), mb_strtolower( $termino->name ) ) ) . '</h2>';
		echo AH_SEO::shortcode_faq( array(), implode( "\n", $lineas ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en AH_SEO::shortcode_faq().
		echo '</section>';
	}

	/* ---------------------------------------------------------------------
	 * Administración
	 * ------------------------------------------------------------------ */

	/**
	 * Submenú en Gestión TI.
	 */
	public static function menu() {
		add_submenu_page( AH_Tablero::PAGINA, __( 'Contenido SEO', 'ah-gestion-ti' ), __( 'Contenido SEO', 'ah-gestion-ti' ), 'manage_options', self::PAGINA, array( __CLASS__, 'pagina' ) );
	}

	/**
	 * Botón "Aplicar contenido SEO".
	 */
	public static function aplicar_desde_panel() {
		check_admin_referer( 'ah_contenido_aplicar' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permiso.', 'ah-gestion-ti' ), '', array( 'response' => 403 ) );
		}
		self::aplicar();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => self::PAGINA,
					'ah_aviso' => 'aplicado',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Página "Contenido SEO".
	 */
	public static function pagina() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ultimo  = get_option( 'ah_gti_contenido_seo', array() );
		$paginas = self::datos( 'paginas' );
		$total   = count( (array) ( $paginas['blog'] ?? array() ) );
		$hay     = 0;
		foreach ( (array) ( $paginas['blog'] ?? array() ) as $a ) {
			if ( get_page_by_path( $a[1], OBJECT, 'post' ) ) {
				++$hay;
			}
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Contenido SEO', 'ah-gestion-ti' ); ?></h1>
			<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo muestra un aviso fijo. ?>
			<?php if ( isset( $_GET['ah_aviso'] ) ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Contenido SEO aplicado. La caché se vació para que los cambios se vean de inmediato.', 'ah-gestion-ti' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Aplica el contenido pensado para búsquedas concretas. Se puede repetir sin duplicar nada:', 'ah-gestion-ti' ); ?></p>
			<ul style="list-style:disc;padding-left:1.4em">
				<?php /* translators: 1: artículos publicados, 2: artículos definidos. */ ?>
				<li><?php echo esc_html( sprintf( __( 'Artículos del blog que faltan (publicados: %1$d de %2$d). Los que ya existen no se tocan, para conservar lo editado en el panel.', 'ah-gestion-ti' ), $hay, $total ) ); ?></li>
				<li><?php esc_html_e( 'Página de preguntas frecuentes con las respuestas actualizadas.', 'ah-gestion-ti' ); ?></li>
				<li><?php esc_html_e( 'Títulos y descripciones de búsqueda de las 6 categorías, y preguntas frecuentes propias en cada una.', 'ah-gestion-ti' ); ?></li>
				<li><?php esc_html_e( 'Títulos de producto de más de 60 caracteres y descripciones fuera de 120–160 caracteres; los demás se respetan.', 'ah-gestion-ti' ); ?></li>
			</ul>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'ah_contenido_aplicar' ); ?>
				<input type="hidden" name="action" value="ah_contenido_aplicar">
				<?php submit_button( __( 'Aplicar contenido SEO', 'ah-gestion-ti' ) ); ?>
			</form>
			<?php if ( $ultimo ) : ?>
				<?php /* translators: 1: fecha, 2: artículos, 3: categorías, 4: productos. */ ?>
				<p class="description"><?php echo esc_html( sprintf( __( 'Última aplicación: %1$s · artículos creados: %2$d · categorías: %3$d · productos corregidos: %4$d.', 'ah-gestion-ti' ), $ultimo['fecha'] ?? '—', (int) ( $ultimo['articulos'] ?? 0 ), (int) ( $ultimo['categorias'] ?? 0 ), (int) ( $ultimo['productos'] ?? 0 ) ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}

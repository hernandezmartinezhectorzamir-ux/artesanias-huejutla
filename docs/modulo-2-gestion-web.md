# Módulo 2 – Herramientas de productividad y gestión web

## 1. WordPress y WooCommerce

### 1.1 Configuración aplicada (`wp ah sembrar`)

| Área | Configuración |
|---|---|
| Sitio | Título *Artesanías Huejutla*, zona horaria America/Mexico_City, idioma es_MX, enlaces `/%postname%/` |
| Tienda | Moneda **MXN** ($, 2 decimales), ubicación Huejutla de Reyes, Hidalgo (C.P. 43000), venta solo en México, sin impuestos calculados (precios finales) |
| Inventario | Gestión de existencias activa, aviso de existencias bajas en 3 piezas; productos agotados visibles con insignia |
| Cuentas | Compra como invitado, registro en Mi cuenta y en el pago; contraseña elegida por el cliente (gestionada por WordPress) |
| Reseñas | Activas, **solo de compradores verificados** (no se cargaron reseñas ficticias) |
| URLs | Producto `/producto/…`, categoría `/categoria/…` |
| Páginas | Tienda, Carrito, Finalizar compra, Mi cuenta (shortcodes clásicos para integrar el tema y los eventos de GA4) |

### 1.2 Catálogo inicial

**Categorías:** Cestería de palma · Textiles bordados · Canastas artesanales · Decoración tradicional · Accesorios artesanales · Regalos mexicanos. Cada una tiene imagen, descripción y SEO propio.

**Productos de la especificación** (precios rebajados el 24/11/2026 a petición del equipo; la especificación original listaba tazón $150 antes $180, rebozo $850, cesta $120, canasta $250 antes $290, bolsa $320 y mantel $450 antes $520):

| SKU | Producto | Precio actual | Categoría |
|---|---|---|---|
| AH-001 | Tazón Huasteco Decorado | **$109** (antes $129) | Decoración tradicional |
| AH-002 | Rebozo Tenango Bordado | **$499** (antes $599) | Textiles bordados |
| AH-003 | Cesta de Palma con Tapa | **$89** | Cestería de palma |
| AH-004 | Canasta de Palma Tejida | **$189** (antes $219) | Canastas artesanales |
| AH-005 | Bolsa Artesanal de Palma | **$199** (antes $239) | Accesorios artesanales |
| AH-006 | Mantel Bordado a Mano | **$339** (antes $389) | Textiles bordados |

Además hay 21 productos complementarios (AH-007 a AH-027, de $59 a $549; 15 de los 27 productos tienen descuento) para que todas las categorías tengan varias piezas, incluido uno **agotado** para mostrar ese estado. Cada producto tiene descripción corta y larga, cuidados, atributos visibles (**Materiales, Lugar de elaboración, Medidas**), galería, existencias y SEO propio. El catálogo se sincroniza con `wp ah productos`, que crea los productos nuevos y actualiza precios y textos sin tocar las existencias.

### 1.3 Operación desde el administrador

| Tarea | Ruta en el administrador |
|---|---|
| Registrar / editar / eliminar producto | Productos → Añadir nuevo / editar / Papelera |
| Crear categorías | Productos → Categorías |
| Inventario | Productos → editar → pestaña *Inventario* (o edición rápida) |
| Precios y ofertas programadas | Productos → editar → *General* (precio rebajado y fechas) |
| Descuentos | Marketing → Cupones (`HUASTECA10` 10 %, `ENVIOGRATIS`, `ARTESANO50` $50 desde $500) |
| Pedidos y estados | WooCommerce → Pedidos (Pendiente, Procesando, En espera, Completado, Cancelado, Reembolsado) |
| Clientes | WooCommerce → Clientes |
| Envíos | WooCommerce → Ajustes → Envío → zona **México**: estándar $120 (3–7 días), express $220 (1–3 días), **gratis desde $299**, recoger en taller (sin costo) |
| Pagos | WooCommerce → Ajustes → Pagos |
| Cuentas de prueba (una por persona y dispositivo) | Gestión TI → Cuentas de prueba |

### 1.4 Métodos de pago

| Método | Estado | Comentario |
|---|---|---|
| Transferencia bancaria (SPEI) | Activo | No procesa dinero. **Pendiente:** capturar los datos bancarios reales del negocio. |
| Pago contra entrega | Activo | No procesa dinero. |
| Tarjeta (Mercado Pago / Stripe / PayPal) | **No activado, por decisión del equipo** | El sitio se comparte con compañeros y docentes y no debe pedir datos de tarjeta; al finalizar la compra se indica que no se solicitan. Para activarlo en un negocio real: instalar el plugin oficial, capturar las llaves **reales** del negocio, probar en modo *sandbox* y después pasar a producción. No se usaron credenciales ficticias. |

En entornos que no son de producción, el checkout muestra un aviso de que no se procesan cobros (`AH_Tienda::aviso_pago_demo`).

### 1.5 Integración visual

El tema `artesanias-huejutla` integra WooCommerce **solo con hooks**, sin copiar plantillas, para que las actualizaciones de WooCommerce no rompan el diseño:

- Contenedores propios y panel de filtros (búsqueda, categorías, rango de precio con `min_price`/`max_price` nativos).
- Tarjetas con categoría, insignia de descuento con porcentaje real, insignia de agotado y botón de favoritos.
- Ficha con "Pieza hecha a mano", favoritos, compartir e información de envío.
- Contador del carrito actualizado por AJAX (fragmentos de WooCommerce).

## 2. Blog

Entradas publicadas (todas con título, imagen destacada, contenido, categoría, fecha, autor, meta description, botones para compartir y productos relacionados):

| Artículo | Categoría | Palabra clave | Productos relacionados |
|---|---|---|---|
| Historia de las artesanías de Huejutla | Cultura huasteca | artesanías Huejutla | Canasta, tortillero, mantel |
| El proceso de elaboración de las canastas de palma | Guías | canasta de palma tejida | Canasta, cesta con tapa, tortillero |
| Tradiciones artesanales de la Huasteca Hidalguense | Cultura huasteca | artesanías de la Huasteca | Rebozo, blusa, sombrero |
| Importancia de apoyar a los artesanos locales | Comercio justo | artesanías mexicanas hechas a mano | Caja de regalo, bolsa, monedero |
| Cómo identificar una artesanía hecha a mano | Guías | artesanía hecha a mano | Mantel, servilletas, rebozo |

Los productos relacionados se guardan en el campo `_ah_productos_relacionados` de cada entrada.

## 3. Google Analytics 4

### 3.1 Activación

1. Crear una propiedad GA4 en [analytics.google.com](https://analytics.google.com) con un flujo web para el dominio real.
2. Copiar el **ID de medición** (`G-XXXXXXXXXX`).
3. Pegarlo en **Gestión TI → Ajustes → ID de medición GA4**. Opcionalmente, marcar "No medir a administradores" y "Modo depuración" (para usar *DebugView*).
4. Validar en GA4 → Administrar → DebugView mientras se navega el sitio.

Sin un ID válido **no se inserta ningún código de Google** y el tablero indica "Pendiente".

**Estado (30/11/2026): conectado** en el sitio publicado. Después de guardar el ID hay que pulsar *Borrar caché*, porque las páginas guardadas no llevan el código hasta regenerarse.

### 3.2 Eventos implementados (`class-ah-analitica.php`)

| Evento | Cuándo se envía | Parámetros |
|---|---|---|
| `page_view` | Cada página (automático de gtag) | — |
| `view_item_list` | Catálogo y categorías | `item_list_name`, `items[]` |
| `view_item` | Ficha de producto | `currency`, `value`, `items[]` |
| `add_to_cart` | Al agregar desde la ficha (servidor) o desde listados por AJAX (`ga4.js`), sin duplicar | `currency`, `value`, `items[]` |
| `view_cart` | Página del carrito | `currency`, `value`, `items[]` |
| `begin_checkout` | Finalizar compra | `currency`, `value`, `items[]` |
| `purchase` | Pedido recibido, **una sola vez por pedido** (meta `_ah_ga4_purchase`) | `transaction_id`, `value`, `shipping`, `tax`, `coupon`, `items[]` |

Cada `item` incluye `item_id` (SKU), `item_name`, `item_brand`, `item_category`, `price` y `quantity`. Los eventos también quedan en `window.dataLayer`, por lo que son compatibles con Google Tag Manager.

### 3.3 Métricas a consultar

Usuarios, sesiones, páginas vistas, tiempo de interacción, fuentes de tráfico, dispositivos, productos consultados, agregados al carrito y compras. El formato del reporte está en el [módulo 1, sección 3](modulo-1-marketing-seo-sem.md#3-métricas-de-google-analytics-4-formato-por-llenar).

## 4. Google Search Console

| Paso | Cómo |
|---|---|
| 1. Verificación de propiedad | **Dominio** (recomendado): registro TXT en el DNS. **Prefijo de URL**: pegar el valor `content` de la meta etiqueta en *Gestión TI → Ajustes → Search Console*; el plugin imprime `<meta name="google-site-verification">`. |
| 2. Envío del sitemap | Search Console → Sitemaps → `sitemap_index.xml` |
| 3. Inspección de URLs | Inspeccionar `/`, `/tienda/` y un producto, y solicitar indexación |
| 4. Estado de indexación | Indexación → Páginas: revisar "Excluidas" (deben ser carrito, pago, cuenta y búsquedas, por `noindex`) |
| 5. Rendimiento | Rendimiento → clics, impresiones, CTR y posición promedio por consulta y página |
| 6. Vincular con GA4 | GA4 → Administrar → Vínculos de Search Console |

La verificación **no se simuló**. **Estado (30/11/2026): verificado** con el método Google Analytics (propiedad *Prefijo de URL*; la opción *Dominio* requiere DNS, que no se controla en un subdominio gratuito) y sitemap enviado. La solicitud de indexación de la página principal se repite al día siguiente porque la propiedad nueva alcanzó su límite diario.

## 5. Redes sociales y conferencias web — implementado (requisito 2.3)

| Elemento | Implementación |
|---|---|
| Perfiles (Facebook, Instagram, TikTok) | URLs configurables en *Gestión TI → Ajustes*; los íconos del pie aparecen solo si hay URL |
| WhatsApp Business | Número configurable, con botón flotante, en la mesa de ayuda y en contacto (`wa.me` con mensaje predeterminado) |
| Compartir | Facebook, X, WhatsApp, Pinterest y copiar enlace, en productos y entradas (no requieren cuentas) |
| Conferencias web | URL de sala o agenda configurable, en Contacto y en la mesa de ayuda. El botón dice "Entrar a la videollamada" con una sala (Google Meet, Zoom, Teams) y "Agendar videollamada" con una agenda (Calendly, citas de Google Calendar). Configurado: sala de Google Meet (02/12/2026) |

**Estado: terminado.** Los botones para compartir están activos en productos y entradas, y los accesos a perfiles, WhatsApp y videollamada están integrados en el pie, en Contacto y en la mesa de ayuda; cada uno se muestra en cuanto se captura su enlace en *Gestión TI → Ajustes*. No se inventaron cuentas oficiales: el equipo decidió no crear perfiles para esta entrega.

## 6. Boletín de correo (`class-ah-boletin.php`)

| Paso | Implementación |
|---|---|
| Suscripción | Franja "Recibe novedades de la Huasteca" en el pie de todas las páginas, o shortcode `[ah_boletin]` en cualquier página |
| Consentimiento | Casilla obligatoria con enlace al aviso de privacidad. Se guardan la fecha del consentimiento y una huella HMAC de la IP (no la IP en claro) |
| Doble confirmación | Se envía un correo con un enlace único (token aleatorio de 32 caracteres). El correo queda *Pendiente* hasta que la persona lo abre |
| Baja | Cada correo incluye un enlace de baja de un clic. El administrador puede eliminar el registro definitivamente (derecho de cancelación) |
| Seguridad | Nonce, honeypot, límite de 5 intentos por IP cada 10 minutos, validación del destino de regreso (sin redirecciones abiertas) y el mismo mensaje exista o no el correo (no revela quién está suscrito) |
| Administración | *Gestión TI → Boletín*: conteos por estado, estado de envío del correo de confirmación, *Reenviar confirmación*, *Eliminar* y *Exportar CSV* (solo confirmados por defecto, con protección contra inyección de fórmulas) |

**Límites:** el módulo **no envía campañas masivas**. Para enviar un boletín, se exporta el CSV de confirmados y se importa en un servicio de correo (Brevo, Mailchimp, MailerLite), que gestiona la entrega, los rebotes y las estadísticas. Los correos de confirmación usan `wp_mail()`, así que el hosting necesita SMTP. En el entorno local (XAMPP sin SMTP) el panel muestra con honestidad "No se pudo enviar".

## 7. Cuentas de prueba de un solo dispositivo (`class-ah-cuentas-prueba.php`)

Para compartir la tienda con compañeros o evaluadores sin que una cuenta se use en varios equipos a la vez.

| Paso | Implementación |
|---|---|
| Creación | *Gestión TI → Cuentas de prueba → Crear cuentas de prueba* (10 por defecto). Usuarios `prueba01`…, correo `pruebaNN@<dominio del sitio>`, rol *Cliente*, correo marcado como confirmado. La contraseña aleatoria (sin caracteres confusos) se muestra una sola vez. |
| Ligado | El primer inicio de sesión guarda en el navegador una cookie `ah_dispositivo` (40 caracteres aleatorios, 400 días, `HttpOnly`, `SameSite=Lax`). En la base solo se guarda su HMAC y una descripción informativa (por ejemplo *Android · Chrome*) con la fecha. |
| Bloqueo | En otro dispositivo, `wp_authenticate_user` rechaza el acceso con un mensaje claro. Funciona igual en Android, iPhone, tabletas y computadoras porque depende del navegador, no del sistema. |
| Administración | La tabla muestra el dispositivo de cada cuenta, *Liberar dispositivo* (también cierra sus sesiones), *Liberar todas* y *Nueva contraseña*. |
| Restricciones | No pueden recuperar la contraseña por correo ni cambiar correo o contraseña en *Mi cuenta*. |

**Límite honesto:** el sitio reconoce el navegador, no el aparato. Borrar los datos del navegador, el modo incógnito o abrir otro navegador en el mismo equipo cuentan como un dispositivo nuevo; en ese caso el administrador libera la cuenta.

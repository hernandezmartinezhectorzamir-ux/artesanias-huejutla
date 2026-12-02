# Publicar Artesanías Huejutla en InfinityFree

Guía para pasar el sitio de XAMPP a un hosting gratuito con URL pública y HTTPS. Describe **el procedimiento que se usó el 30/11/2026** para publicar `https://tienda-huejutla.infinityfreeapp.com`, incluidos los problemas que aparecieron y cómo se resolvieron.

> En este documento los datos de la cuenta aparecen como `if0_XXXXXXXX` o `sqlNNN`. Los valores reales están en el panel de InfinityFree y **no se guardan en el repositorio**.

## Por qué no Supabase para la base de datos

Supabase ofrece **PostgreSQL**. WordPress y WooCommerce solo funcionan con **MySQL o MariaDB**: no hay soporte oficial para PostgreSQL y los complementos que lo intentan no son compatibles con WooCommerce. InfinityFree **incluye bases de datos MySQL gratis** en la misma cuenta, así que el sitio usa esa.

## Resumen: qué se sube y cómo

| Parte | Cómo llegó al hosting | Archivos |
|---|---|---|
| WordPress + WooCommerce + Rank Math + WP Super Cache | FTP desde la copia local (Softaculous falló, ver paso 3) | ≈ 10 400 |
| Tema `artesanias-huejutla` y plugin `ah-gestion-ti` | FTP la primera vez; después, GitHub Actions en cada cambio | ≈ 110 |
| Medios (`wp-content/uploads`) | FTP | ≈ 330 |
| `wp-config.php` | Generado a partir de `config/wp-config-infinityfree.example.php`, subido por FTP | 1 |
| Base de datos | `wp search-replace --export` + importación en phpMyAdmin | 1 archivo .sql (≈ 1.2 MB) |

## Pasos

### 1. Cuenta, subdominio y HTTPS

1. Crear la cuenta en [infinityfree.com](https://www.infinityfree.com/) y una **cuenta de hosting** con un subdominio gratuito. `artesaniashuejutla` ya estaba ocupado; se usó `tienda-huejutla.infinityfreeapp.com`.
2. **HTTPS:** los subdominios gratuitos ya están protegidos por un certificado automático de InfinityFree. El asistente *SSL Certificates* lo indica ("Los subdominios gratuitos ya no admiten certificados personalizados"). No hay que pedir nada.
3. En el panel, aceptar el aviso de permisos de correo del hosting (aparece al crear la base de datos).
4. La carpeta pública del sitio es `htdocs/`. Trae `index2.html` y un archivo de aviso vacío; se borran.

### 2. Base de datos

1. *Control Panel → MySQL Databases*: crear la base `artesanias`, que queda como `if0_XXXXXXXX_artesanias`.
2. Anotar el **servidor MySQL** (`sqlNNN.infinityfree.com`). El usuario es el de la cuenta (`if0_XXXXXXXX`) y la contraseña es la de la cuenta de hosting, la misma que la de FTP.

### 3. WordPress: por qué no Softaculous

Se intentó dos veces con *Softaculous → WordPress → Install*. Las dos veces la instalación se quedó en "Checking the submitted data (3–4 %)" y terminó con "Oops… the connection was lost", sin crear archivos. **Se descartó** y se subió la instalación local completa por FTP (paso 4). No hace falta instalar plugins desde el escritorio: ya van incluidos.

### 4. Archivos por FTP

Datos: servidor `ftpupload.net`, puerto 21, **FTP plano** (InfinityFree no acepta FTPS), usuario `if0_XXXXXXXX`.

Se preparó la carpeta `migracion/` (ignorada por Git) con:

- `plan-b-wordpress-completo/`: núcleo de WordPress, `wp-content/languages`, WooCommerce, Rank Math y WP Super Cache, y un `.htaccess` con las reglas estándar de WordPress (`RewriteBase /`). **Sin** `wp-config.php`, caché local ni registros.
- `subir/wp-content/`: tema, plugin propio y `uploads` (sin `wc-logs`).

Subida, en este orden:

1. Contenido de `plan-b-wordpress-completo/` → `htdocs/`.
2. `subir/wp-content/` → `htdocs/wp-content/` (sobrescribir).
3. `wp-config.php` → `htdocs/`. **Siempre al final:** mientras falte, WordPress redirige a su instalador (`setup-config.php`).

**Lecciones del 30/11:**

- InfinityFree limita la velocidad por conexión: **≈ 1 archivo por segundo**. Con una sola conexión, los 10 800 archivos habrían tardado unas 3 horas. Se repartió la subida en **6 conexiones paralelas** (con WinSCP por línea de comandos, una por carpeta grande: `wp-includes`, `wp-admin`, `woocommerce/assets`, `woocommerce/src`, el resto de WooCommerce y el resto de `wp-content`): ≈ 1 hora en total.
- **Pasada de verificación obligatoria:** un `synchronize remote -criteria=size` al final encontró y subió **≈ 1 100 archivos** que faltaban (sobre todo `woocommerce/vendor`). Mientras faltaban, el sitio mostraba "Ha habido un error crítico en esta web". Después de la verificación cargó sin errores. Un registro de errores activado temporalmente (`WP_DEBUG_LOG`) quedó vacío.
- Con FileZilla funciona igual: *Gestor de sitios → Configuración de transferencia → Limitar conexiones simultáneas*. Al terminar, revisar la pestaña *Transferencias fallidas*.

### 5. `wp-config.php`

A partir de `config/wp-config-infinityfree.example.php`:

- `DB_NAME`, `DB_USER`, `DB_HOST` del paso 2. `DB_PASSWORD` se escribe **solo en el servidor**.
- 8 claves y *salts* nuevas generadas al azar (no se reutilizan las locales).
- `$table_prefix = 'wp_';`, `WP_HOME`/`WP_SITEURL` con `https://`, `FORCE_SSL_ADMIN` en `true`, `WP_DEBUG` en `false`.
- **No** se define `AH_CORREO_LOCAL` (solo es para el equipo local).

### 6. Base de datos

1. Con MySQL local encendido, exportar con las direcciones cambiadas, sin modificar la base local:
   ```bash
   wp search-replace "http://localhost/artesanias-wp" "https://tienda-huejutla.infinityfreeapp.com" \
     --all-tables-with-prefix --precise --skip-columns=guid --export=migracion/bd.sql
   ```
   (`scripts/preparar-migracion.sh <url>` hace lo mismo y además comprime `uploads`).
2. Al final del `.sql` se agregaron dos `DELETE` para que no viajen datos que solo sirven en local:
   - `ah_gti_htaccess_rendimiento`: si viaja, el plugin cree que ya escribió las reglas de rendimiento en el `.htaccess` del servidor y no las escribe.
   - `ah_gti_correos_locales` (bandeja de correos de prueba) y `wpsupercache_gc_time`, además de los *transients*.
3. *phpMyAdmin* de la base → **Importar** → el `.sql`. Resultado: "Importación ejecutada exitosamente, 228 consultas ejecutadas".
4. Entrar a `/wp-admin` con el usuario administrador **local** (la base es la misma). "¿Olvidaste tu contraseña?" **no sirve** en InfinityFree gratis porque no envía correos. Si hace falta, se cambia la contraseña con un `UPDATE wp_users SET user_pass = MD5('…')` en phpMyAdmin, y WordPress la convierte a su formato seguro en el primer inicio de sesión.
5. *Ajustes → Enlaces permanentes → Guardar cambios*.

### 7. Ajustes después de publicar

| Ajuste | Dónde | Valor |
|---|---|---|
| Existencias | phpMyAdmin → Importar `migracion/existencias-50.sql` | 50 piezas por producto, sin la marca interna de *agotado* (`product_visibility`) y sin *transients* de WooCommerce. Se probó antes en la base local |
| Caché de página | *Ajustes → WP Super Cache* | Caché activado, entrega **Simple** (no Experto), comprimir páginas, no cachear a usuarios conocidos, reconstrucción de caché. **URL rechazadas:** `wp-.*\.php`, `index\.php`, `/carrito/`, `/finalizar-compra/`, `/mi-cuenta/`, `/mis-compras/`, `/rastrear-pedido/`, `/mesa-de-ayuda/`, `/favoritos/`, `/contacto/`, `/wp-json/`, `sitemap`, `robots`. **Cookies rechazadas:** `wordpress_logged_in`, `woocommerce_items_in_cart`, `wp_woocommerce_session`, `comment_author` |
| Reglas de rendimiento | Automático | El plugin escribe el bloque *AH Rendimiento* en `.htaccess` la primera vez que entra un administrador |
| Cuentas de prueba | *Gestión TI → Cuentas de prueba* | 10 cuentas `prueba01`…`prueba10`, una por persona y ligada a un dispositivo (ver módulo 2, sección 7) |
| Google Analytics 4 | *Gestión TI → Ajustes* | ID de medición de la propiedad real, con "No medir a administradores" |
| Ícono del sitio | Automático (tema) + `favicon.ico` en `htdocs/` | El tema publica el ícono con el rombo del logotipo; `assets/img/icono/favicon.ico` se copia a la raíz del sitio para que los buscadores no muestren el logotipo de WordPress |
| Search Console | search.google.com/search-console | Propiedad **Prefijo de URL**, verificada con el método **Google Analytics** (la opción *Dominio* necesita DNS, que no se controla en un subdominio gratuito) |

**Después de cada cambio de CSS o de plantillas: "Borrar caché"** en la barra superior del panel. Si no, las páginas guardadas siguen apuntando a la versión anterior de los estilos.

### 8. Search Console: resultados del 30/11/2026

| Prueba | Resultado |
|---|---|
| Verificación | Correcta (método Google Analytics) |
| Sitemap `sitemap_index.xml` | Enviado. El archivo es válido (6 sitemaps: entradas, páginas, productos, servicios, categorías y categorías de producto); Search Console mostraba "No se ha podido obtener" justo después del envío, estado habitual hasta la primera lectura |
| Prueba de URL publicada (`/`) | "La URL está disponible para Google", "La página se puede indexar", **3 videos válidos** detectados. El HTML obtenido es la página real (no la verificación por JavaScript del hosting) |
| Solicitar indexación | Límite diario alcanzado en la propiedad nueva; se repite al día siguiente |

### 9. Despliegue automático desde GitHub

En el repositorio: **Settings → Secrets and variables → Actions**.

| Tipo | Nombre | Valor |
|---|---|---|
| Secret | `FTP_SERVER` | `ftpupload.net` |
| Secret | `FTP_USERNAME` | usuario FTP (`if0_XXXXXXXX`) |
| Secret | `FTP_PASSWORD` | contraseña de la cuenta de hosting |
| Secret | `FTP_DIR` | `/htdocs/` |
| Variable | `SITE_URL` | `https://tienda-huejutla.infinityfreeapp.com` |

**Configurado el 02/12/2026.** El primer despliegue automático (versión 1.1.0) subió el tema y el plugin sin intervención. Si falla con `530 Login authentication failed`, la contraseña del secreto no coincide: cópiala de nuevo con el botón del panel de InfinityFree, sin espacios.

Con eso, cada cambio que pasa CI sube solo el tema y el plugin que cambiaron. Sin SSH no hay respaldo automático ni modo mantenimiento: haz un respaldo manual en phpMyAdmin (*Exportar*) antes de cambios grandes.

**Si se cambia la contraseña del hosting**, hay que actualizarla en dos lugares: `DB_PASSWORD` en `htdocs/wp-config.php` (con el *Online File Manager*) y el secreto `FTP_PASSWORD`.

## Limitaciones del plan gratuito

- **Sin SSH ni WP-CLI**: las tareas se hacen desde el escritorio de WordPress y phpMyAdmin.
- **Verificación por JavaScript para programas**: a `curl` y a los monitores externos el servidor les responde con una página `aes.js` y **código 200**. Eso no prueba que el sitio funcione, así que `monitoreo.yml` lo reporta como *No medible* en lugar de "disponible". Los navegadores reales y Googlebot sí reciben la página (confirmado con la prueba en vivo de Search Console).
- **Correo**: el plan gratuito no envía correos (recuperación de contraseña, confirmaciones). Para producción se usa SMTP externo (Brevo) con las constantes `AH_SMTP_*`.
- **Velocidad de FTP**: ≈ 1 archivo/s por conexión (ver paso 4).
- **Instalador Softaculous** inestable en este servidor (ver paso 3).
- **Pagos reales**: no se recomiendan aquí. Las notificaciones automáticas de las pasarelas también chocan con la verificación por JavaScript.

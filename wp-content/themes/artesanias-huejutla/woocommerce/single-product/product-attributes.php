<?php
/**
 * Datos de la pieza (materiales, lugar de elaboración, medidas) como tarjetas.
 *
 * Reemplaza la tabla de WooCommerce por una lista de definiciones: mismo contenido y mismas
 * clases de WooCommerce en cada elemento, con un ícono por dato.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package Artesanias_Huejutla
 * @version 9.3.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! $product_attributes ) {
	return;
}
?>
<dl class="woocommerce-product-attributes shop_attributes ah-datos-pieza" aria-label="<?php esc_attr_e( 'Materiales y medidas', 'artesanias-huejutla' ); ?>">
	<?php foreach ( $product_attributes as $product_attribute_key => $product_attribute ) : ?>
		<div class="ah-datos-pieza__item woocommerce-product-attributes-item woocommerce-product-attributes-item--<?php echo esc_attr( $product_attribute_key ); ?>">
			<span class="ah-datos-pieza__icono" aria-hidden="true"><?php echo ah_tema_icono( ah_tema_icono_atributo( $product_attribute_key, $product_attribute['label'] ), 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fijo del tema. ?></span>
			<dt class="ah-datos-pieza__etiqueta woocommerce-product-attributes-item__label"><?php echo wp_kses_post( $product_attribute['label'] ); ?></dt>
			<dd class="ah-datos-pieza__valor woocommerce-product-attributes-item__value"><?php echo wp_kses_post( $product_attribute['value'] ); ?></dd>
		</div>
	<?php endforeach; ?>
</dl>

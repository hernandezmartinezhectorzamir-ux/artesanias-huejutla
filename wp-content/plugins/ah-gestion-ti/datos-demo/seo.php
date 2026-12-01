<?php
/**
 * SEO por categoría y preguntas frecuentes propias de cada categoría.
 *
 * Títulos de 60 caracteres o menos (Google corta los más largos) y descripciones de 120 a 160.
 * Cada categoría tiene preguntas distintas: repetir las mismas preguntas en varias páginas
 * no ayuda en Google. Las respuestas solo afirman lo que la tienda ya publica (envíos,
 * pagos, contacto) o cuidados generales de los materiales.
 *
 * @package AH_Gestion_TI
 */

defined( 'ABSPATH' ) || exit;

return array(
	/* slug => [título SEO, descripción SEO, palabra clave] */
	'categorias' => array(
		'cesteria-de-palma'      => array( 'Cestería de palma tejida a mano | Artesanías Huejutla', 'Cestas, tortilleros, paneras y posavasos tejidos a mano con palma natural por artesanos de Huejutla, Hidalgo. Envío gratis desde $299 a todo México.', 'cestería de palma' ),
		'textiles-bordados'      => array( 'Textiles bordados a mano | Artesanías Huejutla', 'Rebozos, manteles, servilletas, cojines y blusas bordados a mano con flores y aves de la Huasteca Hidalguense. Envío gratis desde $299 a todo México.', 'textiles bordados a mano' ),
		'canastas-artesanales'   => array( 'Canastas artesanales de palma | Artesanías Huejutla', 'Canastas de palma tejida a mano para el mercado, la fruta o la ropa, hechas en Huejutla, Hidalgo. Elige por medidas y uso. Envío gratis desde $299.', 'canastas artesanales de palma' ),
		'decoracion-tradicional' => array( 'Decoración tradicional mexicana | Artesanías Huejutla', 'Piezas decorativas de palma hechas a mano en Huejutla: esferas, móviles de aves, petates y tazones que llevan el color de la Huasteca a tu casa.', 'decoración tradicional mexicana' ),
		'accesorios-artesanales' => array( 'Accesorios artesanales hechos a mano | Artesanías Huejutla', 'Bolsas de palma, morrales bordados, sombreros, aretes y joyería de semillas elaborados a mano en Huejutla, Hidalgo. Envío gratis desde $299 a todo México.', 'accesorios artesanales' ),
		'regalos-mexicanos'      => array( 'Regalos mexicanos artesanales | Artesanías Huejutla', 'Regalos con historia: cajas de palma, kits de recuerdo y monederos bordados hechos a mano en la Huasteca Hidalguense. Envío gratis desde $299.', 'regalos mexicanos artesanales' ),
	),

	/* Por categoría: lista de pares pregunta y respuesta. */
	'faq'        => array(
		'cesteria-de-palma'      => array(
			array( '¿Cómo se cuida una pieza de palma?', 'Guárdala en un lugar seco y ventilado y límpiala con un paño seco o un cepillo suave. Evita mojarla; si se humedece, déjala secar a la sombra.' ),
			array( '¿Puedo usar un tortillero o una panera de palma para alimentos?', 'Sí, son piezas pensadas para tortillas y pan. Coloca una servilleta de tela entre el alimento y la palma y no los laves con agua abundante.' ),
			array( '¿Cómo conservo los colores de la palma teñida?', 'Mantén la pieza lejos del sol directo y de la humedad; así los colores duran más.' ),
		),
		'textiles-bordados'      => array(
			array( '¿Cómo se lava una pieza bordada a mano?', 'A mano, con agua fría y jabón neutro, sin tallar el bordado. Sécala a la sombra y plánchala por el revés.' ),
			array( '¿Los bordados se hacen a mano o a máquina?', 'A mano, puntada a puntada. Por eso cada pieza tiene pequeñas variaciones y el reverso muestra los hilos del trabajo.' ),
			array( '¿Puedo pedir un bordado personalizado?', 'Escríbenos desde Contacto con el diseño, la cantidad y la fecha que necesitas, y te confirmamos si es posible y en cuánto tiempo.' ),
		),
		'canastas-artesanales'   => array(
			array( '¿Cómo elijo el tamaño de una canasta?', 'Revisa la pestaña Materiales y medidas de cada producto. Como se tejen a mano, las medidas pueden variar ligeramente entre una pieza y otra.' ),
			array( '¿Se pueden mojar las canastas de palma?', 'Es mejor evitarlo: la humedad deforma la palma y favorece los hongos. Si se moja, déjala secar a la sombra en un lugar ventilado.' ),
			array( '¿Cómo se limpia una canasta de palma?', 'Con un paño seco o un cepillo de cerdas suaves. Si tiene polvo entre el tejido, sacúdela con cuidado.' ),
		),
		'decoracion-tradicional' => array(
			array( '¿Las piezas decorativas se pueden poner en exterior?', 'Es mejor en interior: el sol directo y la lluvia deterioran la palma y apagan sus colores.' ),
			array( '¿Cómo quito el polvo de una pieza de palma?', 'Con un plumero, un pincel o un cepillo suave. No uses agua ni productos de limpieza.' ),
		),
		'accesorios-artesanales' => array(
			array( '¿Cómo cuido los aretes y collares de semillas?', 'Guárdalos secos y evita que se mojen o que tengan contacto con perfumes y cremas, que pueden manchar las semillas.' ),
			array( '¿Las bolsas de palma aguantan el uso diario?', 'Sí, la palma tejida es resistente. Para que dure más, no la mojes y guárdala vacía, sin aplastarla.' ),
		),
		'regalos-mexicanos'      => array(
			array( '¿Pueden enviar el regalo directo a otra persona?', 'Sí. Al finalizar la compra escribe la dirección de quien lo recibirá como dirección de envío.' ),
			array( '¿Cuánto tarda en llegar un regalo?', 'El envío estándar tarda de 3 a 7 días hábiles y es gratis desde $299. Si tienes prisa, elige el envío express, de 1 a 3 días hábiles.' ),
		),
	),
);

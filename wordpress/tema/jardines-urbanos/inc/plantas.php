<?php
/**
 * Catálogo de plantas: cada planta es una ficha del panel y alimenta a js/catalog.js,
 * que sigue haciendo los filtros y las tarjetas igual que en la versión HTML.
 */

defined( 'ABSPATH' ) || exit;

const JUSA_CATEGORIAS = array(
	'grama'  => 'Gramas',
	'planta' => 'Plantas',
	'arbol'  => 'Árboles',
	'palma'  => 'Palmas',
);

/** Datos de cada planta: meta => valor inicial. */
const JUSA_PLANTA_METAS = array(
	'_jusa_cientifico'      => '',
	'_jusa_categoria'       => 'planta',
	'_jusa_descripcion'     => '',
	'_jusa_caracteristicas' => '',
	'_jusa_sol'             => 'sol',
	'_jusa_salinidad'       => '',
	'_jusa_trafico'         => '',
	'_jusa_buscar'          => '',
	'_jusa_referencial'     => '',
	'_jusa_destacada'       => '',
	'_jusa_precio'          => '',
	'_jusa_foto_tema'       => '',
);

add_action( 'init', function () {
	register_post_type( 'planta', array(
		'labels'          => array(
			'name'               => 'Catálogo de plantas',
			'singular_name'      => 'Planta',
			'menu_name'          => 'Catálogo de plantas',
			'add_new'            => 'Agregar planta',
			'add_new_item'       => 'Agregar planta',
			'edit_item'          => 'Editar planta',
			'new_item'           => 'Planta nueva',
			'search_items'       => 'Buscar plantas',
			'not_found'          => 'No hay plantas.',
			'not_found_in_trash' => 'No hay plantas en la papelera.',
			'all_items'          => 'Todas las plantas',
		),
		'public'          => false, // Se ven en el catálogo; no tienen página propia, igual que en la HTML.
		'show_ui'         => true,
		'show_in_rest'    => false,
		'capability_type' => 'page',
		'map_meta_cap'    => true,
		'menu_icon'       => 'dashicons-palmtree',
		'menu_position'   => 4,
		'supports'        => array( 'title', 'revisions' ),
	) );
	foreach ( array_keys( JUSA_PLANTA_METAS ) as $meta ) {
		register_post_meta( 'planta', $meta, array(
			'type'              => 'string',
			'single'            => true,
			'revisions_enabled' => true,
			'show_in_rest'      => false,
		) );
	}
} );

/** Plantas publicadas, en el orden del catálogo. */
function jusa_plantas() {
	static $plantas = null;
	if ( null === $plantas ) {
		$plantas = get_posts( array(
			'post_type'      => 'planta',
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
			'no_found_rows'  => true,
		) );
	}
	return $plantas;
}

/** Identificador de la planta en js/catalog.js. */
function jusa_planta_clave( $id ) {
	return get_post_meta( $id, '_jusa_id', true ) ?: 'planta_' . $id;
}

function jusa_plantas_destacadas() {
	$salida = array();
	foreach ( jusa_plantas() as $p ) {
		if ( get_post_meta( $p->ID, '_jusa_destacada', true ) ) {
			$salida[] = jusa_planta_clave( $p->ID );
		}
	}
	return $salida;
}

/**
 * js/main.js arma la dirección de la foto como «carpeta del tema + foto», así que las fotos subidas
 * a la biblioteca se pasan como ruta relativa a esa carpeta (../../uploads/…).
 */
function jusa_ruta_desde_tema( $url ) {
	$tema   = wp_parse_url( trailingslashit( get_template_directory_uri() ), PHP_URL_PATH );
	$ruta   = wp_parse_url( $url, PHP_URL_PATH );
	$desde  = explode( '/', trim( $tema, '/' ) );
	$hasta  = explode( '/', trim( $ruta, '/' ) );
	while ( $desde && $hasta && $desde[0] === $hasta[0] ) {
		array_shift( $desde );
		array_shift( $hasta );
	}
	return str_repeat( '../', count( $desde ) ) . implode( '/', $hasta );
}

/** Foto de la planta: la subida desde el panel o, si no hay, la que trae el tema. */
function jusa_planta_foto( $id ) {
	$src = get_the_post_thumbnail_url( $id, 'jusa-tarjeta' );
	if ( $src ) {
		return jusa_ruta_desde_tema( $src );
	}
	return get_post_meta( $id, '_jusa_foto_tema', true ) ?: 'assets/img/brand/simbolo.svg';
}

/** js/catalog.js inserta estos textos como HTML: se quitan los signos que podrían romper la tarjeta. */
function jusa_texto_js( $texto ) {
	$texto = html_entity_decode( wp_strip_all_tags( (string) $texto ), ENT_QUOTES, 'UTF-8' );
	return trim( str_replace( array( '<', '>', '"' ), array( '‹', '›', '”' ), $texto ) );
}

function jusa_lineas( $texto ) {
	return array_values( array_filter( array_map( 'jusa_texto_js', preg_split( '/\R/', (string) $texto ) ), 'strlen' ) );
}

/** Reemplaza las plantas de js/catalog.js por las del panel. */
function jusa_script_plantas() {
	if ( ! get_option( 'jusa_carga_inicial' ) ) {
		return '';
	}
	$datos    = jusa_datos( 'catalogo' );
	$especies = array();
	foreach ( jusa_plantas() as $p ) {
		$m           = function ( $k ) use ( $p ) {
			return get_post_meta( $p->ID, '_jusa_' . $k, true );
		};
		$referencial = (bool) $m( 'referencial' );
		$especies[]  = array(
			'id'                       => jusa_planta_clave( $p->ID ),
			'name'                     => jusa_texto_js( $p->post_title ),
			'scientificName'           => jusa_texto_js( $m( 'cientifico' ) ),
			'category'                 => $m( 'categoria' ),
			'photoUrl'                 => jusa_planta_foto( $p->ID ),
			'isRealPhoto'              => ! $referencial,
			'isOfficial'               => ! $referencial,
			'isMockup'                 => $referencial,
			'sourceTag'                => $datos[ $referencial ? 'referencial' : 'oficial' ],
			'badge'                    => $referencial ? 'Variedad de finca • imagen referencial' : 'Foto oficial JUSA',
			'badgeClass'               => $referencial ? 'badge-mockup' : 'badge-official',
			'sunRequirement'           => $m( 'sol' ),
			'coastalSalinityTolerance' => (bool) $m( 'salinidad' ),
			'trafficTolerance'         => (bool) $m( 'trafico' ),
			'shortDescription'         => jusa_texto_js( $m( 'descripcion' ) ),
			'features'                 => jusa_lineas( $m( 'caracteristicas' ) ),
			'price'                    => 'Precio a cotizar', // Los precios no salen en el sitio.
			'tags'                     => jusa_lineas( str_replace( ',', "\n", $m( 'buscar' ) ) ),
		);
	}
	$categorias = array();
	foreach ( $datos['categorias'] as $c ) {
		$categorias[ $c['key'] ] = jusa_texto_js( jusa_valor( 'catalogo', 'categoria-' . $c['key'] ) );
	}
	$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
	return '<script>(function(c,p,t){if(!c)return;c.BOTANICAL_SPECIES.length=0;'
		. 'Array.prototype.push.apply(c.BOTANICAL_SPECIES,p);'
		. 'c.CATEGORIES.forEach(function(x){if(t[x.key])x.descripcion=t[x.key];});'
		. '})(window.JUSA_Catalog,' . wp_json_encode( $especies, $json ) . ',' . wp_json_encode( $categorias, $json ) . ");</script>\n";
}

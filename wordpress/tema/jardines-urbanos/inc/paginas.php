<?php
/**
 * Páginas del sitio: lee las plantillas de datos/ y pone encima lo que se haya editado en el panel.
 *
 * Cada página fija de WordPress lleva el meta _jusa_pagina (qué plantilla usa) y _jusa_campos
 * (solo los textos y fotos que cambiaron, en JSON). Lo que no se ha tocado sale de la plantilla.
 */

defined( 'ABSPATH' ) || exit;

const JUSA_META_PAGINA = '_jusa_pagina';
const JUSA_META_CAMPOS = '_jusa_campos';

add_action( 'init', function () {
	// Con revisiones: un cambio en textos o fotos se puede deshacer desde el panel.
	register_post_meta( 'page', JUSA_META_CAMPOS, array(
		'type'              => 'string',
		'single'            => true,
		'revisions_enabled' => true,
		'show_in_rest'      => false,
	) );
} );

/** Contenido de datos/{nombre}.json. */
function jusa_datos( $nombre ) {
	static $leidos = array();
	if ( ! isset( $leidos[ $nombre ] ) ) {
		$ruta              = get_template_directory() . '/datos/' . $nombre . '.json';
		$datos             = is_readable( $ruta ) ? json_decode( file_get_contents( $ruta ), true ) : null;
		$leidos[ $nombre ] = is_array( $datos ) ? $datos : array();
	}
	return $leidos[ $nombre ];
}

/** Plantilla de una página fija ("index", "grama"…) o de las partes comunes ("comunes"). */
function jusa_plantilla( $clave ) {
	return jusa_datos( 'comunes' === $clave ? 'comunes' : 'pagina-' . $clave );
}

/** Mapa clave => ID de las páginas fijas. */
function jusa_mapa_paginas( $refrescar = false ) {
	static $mapa = null;
	if ( null === $mapa || $refrescar ) {
		$mapa = array();
		$ids  = get_posts( array(
			'post_type'              => 'page',
			'post_status'            => array( 'publish', 'private', 'draft', 'pending', 'future' ),
			'meta_key'               => JUSA_META_PAGINA,
			'posts_per_page'         => 50,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		) );
		foreach ( $ids as $id ) {
			$clave = get_post_meta( $id, JUSA_META_PAGINA, true );
			if ( $clave && ! isset( $mapa[ $clave ] ) ) {
				$mapa[ $clave ] = $id;
			}
		}
	}
	return $mapa;
}

/** Qué página fija es este ID ("" si es una página normal). */
function jusa_clave_de( $id ) {
	$clave = $id ? get_post_meta( $id, JUSA_META_PAGINA, true ) : '';
	return $clave && jusa_plantilla( $clave ) ? $clave : '';
}

/** Dirección de una página fija. */
function jusa_url( $clave ) {
	if ( 'index' === $clave ) {
		return home_url( '/' );
	}
	$mapa = jusa_mapa_paginas();
	if ( isset( $mapa[ $clave ] ) && 'publish' === get_post_status( $mapa[ $clave ] ) ) {
		return get_permalink( $mapa[ $clave ] );
	}
	return home_url( '/' . $clave . '/' );
}

/** Fichas de rutas: {{T}} es la carpeta del tema y {{U:pagina}} el enlace a cada página. */
function jusa_fichas_rutas() {
	static $fichas = null;
	if ( null === $fichas ) {
		$fichas = array( '{{T}}' => trailingslashit( get_template_directory_uri() ) );
		foreach ( jusa_datos( 'sitio' )['paginas'] ?? array() as $p ) {
			$fichas[ '{{U:' . $p['clave'] . '}}' ] = jusa_url( $p['clave'] );
		}
	}
	return $fichas;
}

function jusa_resolver_rutas( $texto ) {
	return strtr( $texto, jusa_fichas_rutas() );
}

/** Al guardar: los enlaces al propio sitio se guardan como fichas, para que sobrevivan a un cambio de dominio. */
function jusa_guardar_rutas( $texto ) {
	$inverso = array_flip( jusa_fichas_rutas() );
	return strtr( $texto, $inverso ); // strtr usa primero la dirección más larga.
}

/** Lo editado en el panel para una página: clave de campo => valor. */
function jusa_editados( $clave ) {
	static $leidos = array();
	if ( ! isset( $leidos[ $clave ] ) ) {
		$mapa             = jusa_mapa_paginas();
		$leidos[ $clave ] = isset( $mapa[ $clave ] ) ? jusa_leer_campos( $mapa[ $clave ] ) : array();
	}
	return $leidos[ $clave ];
}

function jusa_leer_campos( $id ) {
	$datos = json_decode( (string) get_post_meta( $id, JUSA_META_CAMPOS, true ), true );
	return is_array( $datos ) ? $datos : array();
}

/** Campos de una plantilla, por clave. */
function jusa_campos( $clave ) {
	return array_column( jusa_plantilla( $clave )['campos'] ?? array(), null, 'clave' );
}

/** Valor actual de un campo de texto. */
function jusa_valor( $clave_pagina, $clave_campo ) {
	$editados = jusa_editados( $clave_pagina );
	if ( array_key_exists( $clave_campo, $editados ) && ! is_array( $editados[ $clave_campo ] ) ) {
		return $editados[ $clave_campo ];
	}
	return jusa_campos( $clave_pagina )[ $clave_campo ]['valor'] ?? '';
}

/** HTML de una foto cambiada desde el panel; conserva clases, estilos y tamaño de la original. */
function jusa_foto_html( $campo, $cambio ) {
	$id  = absint( $cambio['id'] ?? 0 );
	$alt = $cambio['alt'] ?? ( $campo['alt'] ?? '' );
	if ( ! $id ) { // Solo cambió la descripción.
		return preg_replace( '/\salt="[^"]*"/', ' alt="' . esc_attr( $alt ) . '"', $campo['original'], 1 );
	}
	$src = wp_get_attachment_image_src( $id, 'jusa-ancho' );
	if ( ! $src ) { // La foto se borró de la biblioteca: vuelve la original.
		return $campo['original'];
	}
	$tamanos = preg_match( '/\ssizes="([^"]*)"/', $campo['marca'], $m ) ? $m[1] : '(max-width: 768px) 100vw, 1000px';
	$srcset  = wp_get_attachment_image_srcset( $id, 'jusa-ancho' );
	$marca   = preg_replace( '/\s(?:src|srcset|sizes|alt)="[^"]*"/', '', $campo['marca'] );
	$nuevos  = ' src="' . esc_url( $src[0] ) . '"'
		. ( $srcset ? ' srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( $tamanos ) . '"' : '' )
		. ' alt="' . esc_attr( $alt ) . '"';
	return '<img' . $nuevos . substr( $marca, 4 );
}

function jusa_video_html( $campo, $cambio ) {
	$url = wp_get_attachment_url( absint( $cambio['id'] ?? 0 ) );
	if ( ! $url ) {
		return $campo['original'];
	}
	$marca = preg_replace( '/\s(?:src|poster)="[^"]*"/', '', $campo['marca'] );
	return '<video src="' . esc_url( $url ) . '"' . substr( $marca, 6 );
}

/** Llena una plantilla con los valores originales o editados. */
function jusa_pintar( $html, $clave ) {
	$editados = jusa_editados( $clave );
	$fichas   = array();
	foreach ( jusa_campos( $clave ) as $k => $campo ) {
		$cambio = $editados[ $k ] ?? null;
		switch ( $campo['tipo'] ) {
			case 'texto':
				$fichas[ "{{C:$k}}" ] = nl2br( esc_html( null === $cambio ? $campo['valor'] : $cambio ), false );
				$fichas[ "{{H:$k}}" ] = '' === $cambio ? ' hidden' : '';
				break;
			case 'rico':
			case 'documento':
				$fichas[ "{{C:$k}}" ] = null === $cambio ? $campo['valor'] : $cambio;
				$fichas[ "{{H:$k}}" ] = '' === $cambio ? ' hidden' : '';
				break;
			case 'foto':
				$fichas[ "{{I:$k}}" ] = is_array( $cambio ) ? jusa_foto_html( $campo, $cambio ) : ( $campo['original'] ?? '' );
				break;
			case 'video':
				$fichas[ "{{I:$k}}" ] = is_array( $cambio ) ? jusa_video_html( $campo, $cambio ) : $campo['original'];
				break;
			case 'url':
				$fichas[ '{{RED:' . substr( $k, 4 ) . '}}' ] = esc_url( null === $cambio ? $campo['valor'] : $cambio );
				break;
		}
	}
	return jusa_resolver_rutas( strtr( $html, $fichas ) );
}

/** Clave de la plantilla que se está mostrando ("" en blog, artículos y páginas normales). */
function jusa_pagina_actual() {
	return is_page() ? jusa_clave_de( get_queried_object_id() ) : '';
}

/** Para las pantallas que no existen en la HTML se usa el marco de una página interna sencilla. */
function jusa_plantilla_marco() {
	$clave = jusa_pagina_actual();
	return $clave && 'comunes' !== $clave ? $clave : 'contacto';
}

/** Enlace «Blog»: solo si está encendido en el panel y hay algo publicado. */
function jusa_blog_visible() {
	return '1' === jusa_valor( 'comunes', 'blog-menu' ) && jusa_hay_articulos();
}

function jusa_hay_articulos() {
	return (int) wp_count_posts( 'post' )->publish > 0;
}

function jusa_url_blog() {
	$id = (int) get_option( 'page_for_posts' );
	return $id ? get_permalink( $id ) : home_url( '/blog/' );
}

/** Encabezado o pie de página. */
function jusa_comun( $parte ) {
	$html   = jusa_plantilla( 'comunes' )[ $parte ] ?? '';
	$activa = jusa_pagina_actual();
	$blog   = is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_date();
	$fichas = array();
	foreach ( jusa_datos( 'sitio' )['paginas'] ?? array() as $p ) {
		$fichas[ '{{A:' . $p['clave'] . '}}' ] = $p['clave'] === $activa ? ' active' : '';
	}
	foreach ( array( 'nav-link', 'drawer-nav-link', 'footer-link' ) as $clase ) {
		$fichas[ '{{BLOG:' . $clase . '}}' ] = jusa_blog_visible()
			? '<li><a href="' . esc_url( jusa_url_blog() ) . '" class="' . $clase . ( $blog && 'footer-link' !== $clase ? ' active' : '' ) . '">Blog</a></li>'
			: '';
	}
	$marco                       = jusa_plantilla_marco();
	$fichas['{{HEADER_CTA}}'] = jusa_pintar( jusa_plantilla( $marco )['cta'] ?? '', $marco );
	return jusa_pintar( strtr( $html, $fichas ), 'comunes' );
}

/** Contenido de la página fija actual. */
function jusa_cuerpo( $clave ) {
	$html = jusa_pintar( jusa_plantilla( $clave )['cuerpo'], $clave );
	return str_replace( '{{DESTACADAS}}', esc_attr( implode( ',', jusa_plantas_destacadas() ) ), $html );
}

/** Barra fija del celular y scripts, después del pie. */
function jusa_cola() {
	$marco     = jusa_plantilla_marco();
	$plantilla = jusa_plantilla( $marco );
	$html      = "\n" . jusa_pintar( $plantilla['cola'], $marco ) . "\n";
	foreach ( $plantilla['scripts'] as $src ) {
		$html .= '<script src="' . esc_url( jusa_resolver_rutas( $src ) ) . "\"></script>\n";
		if ( false !== strpos( $src, 'js/catalog.js' ) ) {
			$html .= jusa_script_plantas();
		}
	}
	return $html;
}

/** Hojas de estilo, íconos, datos para buscadores y analítica de la página. */
function jusa_cabecera() {
	$plantilla = jusa_plantilla( jusa_plantilla_marco() );
	$propio    = get_template_directory() . '/css/wordpress.css';
	return '<script>window.JUSA_POLITICA=' . wp_json_encode( jusa_url( 'politica-de-datos' ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . ";</script>\n"
		. jusa_resolver_rutas( $plantilla['head'] ) . "\n"
		. '  <link rel="stylesheet" href="' . esc_url( get_template_directory_uri() . '/css/wordpress.css?ver=' . filemtime( $propio ) ) . "\">\n";
}

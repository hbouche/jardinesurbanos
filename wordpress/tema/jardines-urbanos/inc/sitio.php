<?php
/**
 * Comportamiento del sitio público: plantillas, redirecciones, buscadores y limpieza.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'editor-color-palette', array(
		array( 'name' => 'Bosque', 'slug' => 'bosque', 'color' => '#122B1D' ),
		array( 'name' => 'Clorofila', 'slug' => 'clorofila', 'color' => '#2E6F40' ),
		array( 'name' => 'Terracota', 'slug' => 'terracota', 'color' => '#B8560A' ),
		array( 'name' => 'Arena', 'slug' => 'arena', 'color' => '#F4F1EA' ),
		array( 'name' => 'Blanco', 'slug' => 'blanco', 'color' => '#FFFFFF' ),
	) );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'css/editor.css' );
	add_image_size( 'jusa-ancho', 1920, 0 );
	add_image_size( 'jusa-tarjeta', 800, 0 );
} );

// Las páginas fijas usan su plantilla sin importar cómo se llamen en WordPress.
add_filter( 'template_include', function ( $plantilla ) {
	return jusa_pagina_actual() ? get_template_directory() . '/pagina-fija.php' : $plantilla;
}, 999 ); // Después de los constructores visuales, por si la página existente se hizo con uno.

add_filter( 'language_attributes', function () {
	return 'lang="es-PA"';
} );

/* ---------------------------------------------------------------- Redirecciones */

add_action( 'template_redirect', function () {
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$ruta = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( 0 === strpos( $ruta, $base ) ) {
		$ruta = substr( $ruta, strlen( $base ) );
	}
	$ruta     = trim( rawurldecode( $ruta ), '/' );
	$destinos = jusa_datos( 'sitio' )['redirecciones'] ?? array();
	foreach ( jusa_datos( 'sitio' )['paginas'] ?? array() as $p ) {
		$destinos[ ltrim( $p['carpeta'] . '/index.html', '/' ) ] = $p['clave'];
	}
	if ( isset( $destinos[ $ruta ] ) ) {
		$consulta = (string) wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_QUERY );
		wp_safe_redirect( jusa_url( $destinos[ $ruta ] ) . ( $consulta ? '?' . $consulta : '' ), 301 );
		exit;
	}
	// Ni «Encabezado y pie» ni los listados por autor son páginas para el público.
	if ( 'comunes' === jusa_pagina_actual() || is_author() ) {
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
}, 1 );

/* ---------------------------------------------------------------- Buscadores y redes */

/** Un plugin de SEO, si se instala, se encarga de esto. */
function jusa_hay_plugin_seo() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

add_filter( 'pre_get_document_title', function ( $titulo ) {
	$clave = jusa_pagina_actual();
	return $clave && ! jusa_hay_plugin_seo() ? esc_html( jusa_valor( $clave, 'seo-titulo' ) ) : $titulo;
}, 20 );

add_filter( 'document_title_separator', function () {
	return '|';
} );
add_filter( 'document_title_parts', function ( $partes ) {
	unset( $partes['tagline'] );
	$partes['site'] = 'Jardines Urbanos, S.A.';
	if ( is_404() ) {
		$partes['title'] = 'Página no encontrada';
	}
	return $partes;
} );

add_action( 'wp_head', function () {
	if ( jusa_hay_plugin_seo() || is_404() ) {
		return;
	}
	$clave = jusa_pagina_actual();
	$og    = array( 'og:locale' => 'es_PA', 'og:site_name' => 'Jardines Urbanos, S.A.', 'og:type' => 'website' );
	if ( $clave ) {
		$descripcion          = jusa_valor( $clave, 'seo-descripcion' );
		$og['og:title']       = jusa_valor( $clave, 'seo-og-titulo' ) ?: jusa_valor( $clave, 'seo-titulo' );
		$og['og:description'] = jusa_valor( $clave, 'seo-og-descripcion' ) ?: $descripcion;
		$og['og:url']         = jusa_url( $clave );
		$foto                 = jusa_editados( $clave )['seo-og-imagen'] ?? null;
		$og['og:image']       = is_array( $foto ) && ! empty( $foto['id'] )
			? wp_get_attachment_image_url( $foto['id'], 'jusa-ancho' )
			: jusa_resolver_rutas( jusa_campos( $clave )['seo-og-imagen']['valor'] ?? '' );
	} elseif ( is_singular() ) {
		$descripcion          = wp_strip_all_tags( get_the_excerpt( get_queried_object_id() ) );
		$og['og:title']       = single_post_title( '', false );
		$og['og:description'] = $descripcion;
		$og['og:url']         = get_permalink();
		$og['og:image']       = get_the_post_thumbnail_url( null, 'jusa-ancho' );
		$og['og:type']        = is_singular( 'post' ) ? 'article' : 'website';
	} else {
		$descripcion    = is_home() ? 'Artículos de Jardines Urbanos, S.A. sobre grama, vivero e hidrosiembra en Panamá.' : '';
		$og['og:title'] = wp_get_document_title();
	}
	if ( $descripcion ) {
		echo '<meta name="description" content="' . esc_attr( $descripcion ) . "\">\n";
	}
	foreach ( array_filter( $og ) as $propiedad => $valor ) {
		echo '<meta property="' . esc_attr( $propiedad ) . '" content="' . esc_attr( $valor ) . "\">\n";
	}
}, 2 );

// El blog no se indexa mientras esté vacío.
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_home() && ! jusa_hay_articulos() ) {
		$robots['noindex'] = true;
	}
	return $robots;
} );

add_filter( 'wp_sitemaps_add_provider', function ( $proveedor, $nombre ) {
	return 'users' === $nombre ? false : $proveedor;
}, 10, 2 );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $tipo ) {
	if ( 'page' === $tipo && ! jusa_hay_articulos() && get_option( 'page_for_posts' ) ) {
		$args['post__not_in'] = array( (int) get_option( 'page_for_posts' ) );
	}
	return $args;
}, 10, 2 );

/* ---------------------------------------------------------------- Limpieza */

add_filter( 'comments_open', '__return_false' );
add_action( 'admin_bar_menu', function ( $barra ) {
	$barra->remove_node( 'comments' );
}, 999 );
add_filter( 'pings_open', '__return_false' );
foreach ( array( 'default_comment_status', 'default_ping_status' ) as $jusa_opcion ) {
	add_filter( 'pre_option_' . $jusa_opcion, function () {
		return 'closed';
	} );
}

add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
} );

// Las páginas fijas no usan bloques: sin sus estilos cargan más rápido y no se altera el diseño.
add_action( 'wp_enqueue_scripts', function () {
	if ( jusa_pagina_actual() ) {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles' ) as $h ) {
			wp_dequeue_style( $h );
		}
	}
}, 100 );

/** Fecha del artículo en español aunque WordPress esté en otro idioma. */
function jusa_fecha() {
	$meses = array( 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre' );
	return get_the_date( 'j' ) . ' de ' . $meses[ (int) get_the_date( 'n' ) - 1 ] . ' de ' . get_the_date( 'Y' );
}

// Resumen de los artículos en las tarjetas del blog.
add_filter( 'excerpt_length', function () {
	return 28;
} );
add_filter( 'excerpt_more', function () {
	return '…';
} );

/* ---------------------------------------------------------------- Entrada al panel */

// Al entrar, un Editor llega directo a «Mi sitio».
add_filter( 'login_redirect', function ( $destino, $pedido, $usuario ) {
	if ( $usuario instanceof WP_User && user_can( $usuario, 'edit_pages' ) && ! user_can( $usuario, 'manage_options' )
		&& ( ! $pedido || untrailingslashit( $pedido ) === untrailingslashit( admin_url() ) ) ) {
		return admin_url( 'admin.php?page=jusa' );
	}
	return $destino;
}, 10, 3 );

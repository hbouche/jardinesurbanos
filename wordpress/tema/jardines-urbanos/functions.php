<?php
/**
 * Tema Jardines Urbanos.
 *
 * Las carpetas css/, js/, assets/ y datos/ las genera scripts/armar_wordpress.py a partir de la
 * versión HTML del sitio. Este código solo sabe mostrarlas y dejar que se editen desde el panel.
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/inc/paginas.php';
require __DIR__ . '/inc/plantas.php';
require __DIR__ . '/inc/sitio.php';
require __DIR__ . '/inc/carga-inicial.php';

if ( is_admin() ) {
	require __DIR__ . '/inc/editor.php';
	require __DIR__ . '/inc/panel.php';
}

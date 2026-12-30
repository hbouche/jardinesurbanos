<?php
/** Las 9 páginas del sitio: el maquetado viene de datos/ y los textos y fotos, del panel. */
defined( 'ABSPATH' ) || exit;
get_header();
echo "\n" . jusa_cuerpo( jusa_pagina_actual() ) . "\n"; // phpcs:ignore -- escapado en jusa_pintar().
get_footer();

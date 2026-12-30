<?php
/** Páginas nuevas que se agreguen desde el panel. */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<main>
  <article class="section section-sand entrada">
    <div class="container entrada-ancho">
      <div class="section-header">
        <h1 class="section-title"><?php the_title(); ?></h1>
      </div>
      <div class="card entrada-contenido"><?php the_content(); ?></div>
    </div>
  </article>
</main>
<?php
get_footer();

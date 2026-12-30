# Versión WordPress del sitio

Es el mismo sitio de `site/`, convertido en un tema de WordPress llamado **Jardines Urbanos**. Se ve y funciona igual, y además se puede editar desde el panel: textos, fotos, catálogo de plantas y blog. No usa plugins ni constructores visuales.

La versión HTML sigue siendo la principal. Esta queda lista por si se decide usar WordPress.

## Armar el archivo de instalación

El .zip no está guardado en el repositorio. Se arma con este comando, desde la carpeta del proyecto:

```bash
python3 scripts/armar_wordpress.py
```

Queda en `wordpress/dist/jardines-urbanos.zip` y pesa unos 10 MB. El script copia los textos, estilos y fotos desde `site/`, sin modificar esa carpeta.

## Accesos que hacen falta

- **Un usuario Administrador de WordPress.** Con rol Editor no se puede instalar un tema. Tener el dominio tampoco basta.
- **El panel del hosting (cPanel o similar)**, para sacar una copia de seguridad antes y para subir el tema si WordPress rechaza el archivo por tamaño.
- El servidor necesita WordPress 6.4 o más nuevo y PHP 7.4 o más nuevo.

## Instalar

1. **Saca una copia de seguridad** completa si ese WordPress ya tiene un sitio. Lo mejor es probar primero en una copia o en un subdominio.
2. Entra a **Apariencia > Temas > Añadir > Subir tema**, elige el .zip, instálalo y actívalo.
   - Si dice que el archivo es muy grande, descomprímelo y sube la carpeta `jardines-urbanos` a `wp-content/themes/` desde el hosting.
3. Sale un aviso amarillo. Pulsa **Ir a Puesta en marcha** y luego **Crear páginas y catálogo**. Eso crea las 9 páginas, el blog vacío y las 28 plantas. Se puede repetir sin duplicar nada.
4. En **Ajustes > Generales**, pon el idioma en Español para que los botones de WordPress salgan en español.
5. En **Ajustes > Lectura**, deja marcada la opción de no aparecer en buscadores mientras sea una prueba. Quítala el día de la publicación.

Si ya existían páginas con la misma dirección (por ejemplo `/contacto/`), el tema las usa: el contenido viejo no se borra, pero deja de verse. Si ya había artículos publicados, conservan su dirección.

## Qué puede hacer cada quien

| | Editor | Administrador |
|---|---|---|
| Cambiar textos y fotos de las 9 páginas | Sí | Sí |
| Cambiar las fotos del antes y después | Sí | Sí |
| Cambiar los textos del menú y del pie, y los enlaces de redes | Sí | Sí |
| Agregar, editar o quitar plantas | Sí | Sí |
| Escribir, publicar y borrar artículos del blog | Sí | Sí |
| Ver y restaurar versiones anteriores | Sí | Sí |
| Borrar una de las páginas fijas | No | Sí |
| Instalar o actualizar el tema, plugins, usuarios y ajustes | No | Sí |

## Cómo editar

Al entrar, un Editor llega directo a **Mi sitio**, con un botón para cada cosa.

- **Textos y fotos:** pulsa **Editar** en la página, abre la sección, cambia lo que quieras y pulsa **Actualizar**. Lo que no toques queda igual. Un texto que se deja vacío se oculta.
- **Deshacer:** cada campo cambiado tiene **Volver al original**. Para volver a una fecha anterior, usa **Revisiones**, a la derecha.
- **Antes y después:** las fotos están en **Inicio** y en **Hidrosiembra**. La foto del talud sale en las dos páginas, así que hay que cambiarla en ambas.
- **Plantas:** pulsa **Agregar planta**. Si la foto no es de la finca, marca la casilla para que salga con la etiqueta «imagen referencial». El precio es de uso interno y no se muestra.
- **Blog:** pulsa **Escribir artículo**. Para que «Blog» salga en el menú, publica al menos un artículo y marca la casilla en **Encabezado y pie de página**.

## Qué no se edita desde el panel

Se cambia en `site/`, y luego se vuelve a armar e instalar el .zip:

- Teléfonos, correos y número de WhatsApp a los que llevan los botones.
- Fórmulas de la calculadora y opciones de los formularios.
- Códigos de Google Analytics y Meta (`site/js/analitica.js`).
- Diseño, orden de las secciones y opciones del menú.

## Pasar un cambio de la HTML a WordPress

1. Haz el cambio en `site/` como siempre.
2. Vuelve a correr `python3 scripts/armar_wordpress.py`.
3. Sube el .zip nuevo en **Apariencia > Temas** y acepta reemplazar el actual.

Lo editado desde el panel se conserva y tiene prioridad sobre la HTML. Si en la HTML cambió justo un texto que también se había editado en el panel, sale el texto nuevo de la HTML y la pantalla de edición de esa página lo avisa. Las plantas se cargan una sola vez: después de la instalación, el catálogo se maneja solo desde el panel.

## Direcciones

Son las mismas de la versión HTML: `/`, `/nosotros/`, `/grama/`, `/vivero/`, `/hidrosiembra/`, `/catalogo/`, `/calculadora/`, `/contacto/` y `/politica-de-datos/`, más `/blog/`. `/residencial/` lleva a `/grama/` y `/comercial/` lleva a `/vivero/`.

Las direcciones viejas del sitio que hoy está publicado no están redirigidas. Hay que sacar esa lista antes de reemplazarlo.

## Cuidado con

- **Plugins que juntan o retrasan el JavaScript** (algunos de caché). Pueden dañar el catálogo o la calculadora: si algo falla, apaga primero esa opción.
- **Plugins de SEO.** Si se instala Yoast, Rank Math, All in One SEO o SEOPress, el tema deja de poner sus títulos y descripciones y se encarga el plugin.

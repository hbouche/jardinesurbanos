# Plan de correcciones: revisión DMC (noviembre 2026)

Fuente: "Jardines Urbanos · Revisión del sitio web demo" (DMC, 28 láminas).
Base revisada: `origin/main` @ 6b6e398. El sitio está en `site/`: `index.html` y 7 páginas en `site/pages/`.

> El header, el cintillo, el menú móvil y el footer están **duplicados en los 8 HTML**, con un `<style>` inline repetido. Cualquier cambio global hay que hacerlo 8 veces.

---

## Estado verificado en el código

| Punto del PDF | Estado en el repo | Dónde |
|---|---|---|
| "B2B" en textos, URL y título | Sigue | Unas 120 apariciones; archivo `pages/b2b-hidrosiembra.html`; `<title>` "Jardines Urbanos B2B"; enlazado en los 8 menús |
| "Residencial / B2C" | Sigue | `index.html:1334`, `pages/calculadora.html:805`, `js/main.js:201` |
| "Km 168" en la franja de cifras | Sigue | `index.html:1033` (también en la dirección y el footer de varias páginas) |
| "Rio Grande" sin tilde | Sigue | Cintillo de `index`, `residencial` y `comercial` (`comercial.html:362` también en el footer) |
| "Desde nuestras fincas en el Fincas propias…" | Sigue | `index.html:1704` |
| "Robellini" | Sigue | `index.html:1189` |
| "Jardín / PH" y "2,000 m² (PH)" | Sigue | `index.html:1237, 1269`, `calculadora.html:726`; Comercial dice "Urbanismo / PH" |
| "Talud inclinado" en Residencial | Sigue | `residencial.html:901` |
| "Ver portal de ingeniería" | Sigue | `index.html` (hero) |
| "R.U.C.:" sin número | Sigue | `index.html:1775` |
| Redes a instagram.com, facebook.com… genéricos | Sigue | Cintillo y menú móvil de las 8 páginas; no hay redes en el footer |
| Valla, 1: Inicio sobre "Nosotros" | Sigue | `index.html:1679-1680`: decor `headerimage_jardinesurbanos.png` y `headerimage2_…png` |
| Valla, 2: video de producción | Sigue | `video_finca_dron_cocle.mp4` (`index.html:1132`, `nosotros.html:1156`) |
| Valla, 3: hero de Nosotros | Sigue | `nosotros.html:999`, `valla_oficial_dron_cocle.jpg` |
| Logo PNG de 290×82 | Sigue | `logo_white_290X82px.png` y `logo_290X82px.png`; sin SVG; **sin `<link rel="icon">`** aunque los íconos existen en `assets/img/decor/cropped-icon_*` |
| Fotos que no cargan | Causa encontrada | Los archivos existen; son JPG de unos 1 MB con `loading="lazy"` dentro de carruseles horizontales. En la prueba local: 0 rotas en desktop y 21 sin cargar en móvil. `assets/img` pesa 78 MB y `assets/video` 22 MB. |
| Mayúscula en cada palabra | Sigue | Todas las páginas menos Comercial (ver los h1/h2) |
| "&" en títulos | Sigue | Contacto ("Canales de Contacto & Fincas", "Formulario de Contacto & Cotización"), Catálogo ("Finca & Vivero"), etiquetas pequeñas ("TRADICIÓN FAMILIAR & ORGULLO…") |
| 5,000 frente a 3,500 m²/día | Sigue | `index.html:1037`, `b2b-hidrosiembra.html:7, 1016` frente a `:853` |
| 7 ha tecnificadas | Sigue | `index.html:975, 1118`, `nosotros.html:1072`, `js/catalog.js:868` |
| Adjetivos (majestuoso, monumental, insuperable) y "SAE" | Sigue | `index.html`, `js/catalog.js`, `assets/media_manifest.*` |
| "100% de arraigo", "98%", MiAmbiente, 24 h | Sigue | `nosotros.html:1075`, `b2b-hidrosiembra.html`, `js/calculator.js`, `js/catalog.js` |
| GA4 y píxel de Meta | No existen | No hay `gtag` ni `fbq` |
| Página de política de datos (Ley 81) | No existe | El aviso está en los formularios, pero no enlaza a ninguna página |
| URLs con ".html" | Sigue | Unos 250 enlaces internos |
| Largo de Inicio | Confirmado | 15.8 pantallas en desktop y 19.9 en móvil |
| 4 calculadoras | Confirmado | `index`, `residencial`, `comercial` y `calculadora` |

Material de Drive: es idéntico a `Originales Julio/` del repo (182 fotos y videos, 3 videos y `Logo/LOGOJUSA.ai`). El `.ai` es compatible con PDF, así que se pueden exportar SVG y PNG desde él.

---

## Fase 0: Preparación (base técnica). HECHA
1. ✅ **Header, cintillo, menú móvil y footer unificados** en `site/_partials/` e inyectados con `scripts/build_partials.py` (`npm run build` / `npm run check`). Ver `site/_partials/LEEME.md`.
   - Las 8 páginas usan ahora el footer de Inicio (4 columnas) y el menú móvil de Inicio (WhatsApp y teléfono).
   - El footer ya tiene redes. Las URLs están en un solo lugar (`paginas.json` > `redes`).
   - Se quitó del footer la etiqueta "R.U.C.:" sin número y el **RUC inventado** que mostraba Nosotros ("RUC 1421-23-45678 DV 90").
   - También salió la "fórmula de merma" en código que aparecía en el footer de Calculadora.
   - El `<style>` inline idéntico de 5 páginas pasó a `css/paginas-internas.css`. Inicio, Nosotros y Comercial conservan el suyo, que es distinto en cada una; se consolida en la Fase 3.
2. ✅ Capturas de referencia en `docs/qa/antes/` (desktop y móvil, las 8 páginas). Para repetirlas: `npm run capturas`.
3. ✅ **Logos** generados desde `LOGOJUSA.ai` con `scripts/generar_logos.py`, en `site/assets/img/brand/`:
   - Horizontal y apilado, en verde y en blanco (SVG).
   - Símbolo y favicons de 32, 180, 192 y 512 px.
   - El `.ai` solo trae la versión apilada; la horizontal se recompuso con sus vectores. **Conviene que el diseñador la valide.**
   - Ya se usan en el header, el menú móvil, el footer y el favicon. Las imágenes de logo dentro del contenido (por ejemplo, la tarjeta clara de Nosotros en Inicio) se cambian en la Fase 2.
4. ⏸ Limpieza del repo: `Originales Julio/` (unos 800 MB) y `scratch/` están en `.gitignore` pero commiteados. **Pendiente de decisión**, no se tocó.

Tests existentes: calculadora, catálogo y milestone3 (184 en total) pasan. `test_runtime_dom_sim.js`, `test_e2e_comprehensive.*` y `test_milestone1_verification.py` ya fallaban antes de los cambios porque usan rutas de Windows o Edge, o no tienen el DOM simulado.

## Fase 1: Texto y errores (no requiere decisiones del cliente). HECHA
Estado: aplicada en las 8 páginas, los parciales y el JS (calculadora, catálogo, main).
- Unos 300 textos pasaron a tipo oración.
- Las etiquetas en versalitas (insignias, "eyebrows", títulos del footer) siguen en mayúsculas porque así lo pone el CSS (`.badge`, `.section-eyebrow`, `.footer-heading`). El texto de origen ya está en tipo oración, así que pasarlas a minúsculas es quitar un `text-transform` del CSS.
- No queda ningún "&" en textos visibles, ni "B2B" o "B2C" visibles (la URL `/b2b-hidrosiembra` se cambia en la Fase 4).
- "Km 168" solo queda en direcciones. La franja de cifras ahora dice "Río Grande · Fincas propias en Coclé".
- Se quitó "Talud inclinado" de la calculadora de Residencial.
- Se corrigió que esa calculadora arrancaba con 180 m² pero mostraba el resultado de 250.
- Tests de calculadora, catálogo y milestone3 actualizados a los textos nuevos: todos pasan.

Pendiente para la Fase 5, porque requiere datos del cliente: las cifras "5,000 m²/día" y "100% adaptación genética" de la franja.

Detalle de lo que pedía la fase:
1. Tipo oración en títulos, subtítulos, botones, etiquetas y footer, con Comercial como modelo. Los nombres de variedad no cambian.
2. "&" por "y" en títulos y etiquetas pequeñas.
3. Correcciones puntuales: "Río Grande"; quitar "en el Fincas propias…"; "Roebelenii"; "Jardín / residencial" en lugar de "Jardín / PH" y "2,000 m² (PH)"; quitar "Talud inclinado" de Residencial; quitar "Ver portal de ingeniería".
4. Cifra "Km 168" de la franja cambiada por "Fincas propias Río Grande, Coclé". La dirección postal puede conservar el Km.
5. Quitar "B2B" y "B2C" de los textos visibles y los títulos. "Residencial / B2C" pasa a "Residencial".
6. Moderar los adjetivos y aclarar "SAE". Dejar la jerga (BoQ, MOP, slurry) solo en Hidrosiembra.

## Fase 2: Forma (contraste, valla, logos y fotos). HECHA
Estado:
- **Contraste:** `node scripts/contraste.js [desktop|movil]` → 0 textos por debajo de 4.5:1. Solo queda el separador decorativo "|" del cintillo.
  - Causa de los bloques negros de "Paso 1/2/3": el CSS usaba `--color-lime` y `--radius-full` sin definirlas.
  - Verde WhatsApp de los botones: `#15803D` (5:1). El oficial `#25D366` daba 2:1 con texto blanco.
  - Terracota: `#B8560A` (4.8:1). La original `#FA7D09` daba 2.6:1.
  - Insignias con fondo sólido.
  - En móvil, las descripciones de la calculadora y las marcas del deslizador usaban un color pensado para fondo oscuro.
  - En la tarjeta de resultado de Comercial había texto oscuro sobre fondo oscuro.
- **Valla:** eliminada de los 3 lugares de DMC y de un 4.º que apareció en la revisión.
  - Las imágenes decorativas sobre "Nosotros", en Inicio y en Nosotros.
  - El video `video_finca_dron_cocle.mp4`, recortado desde el segundo 3.5 y con portada nueva (pasó de 3.4 MB a 1.5 MB).
  - El hero de Nosotros, que ahora usa una foto de cosecha mecanizada tomada de `Originales Julio/Grama5.jpg`.
  - La tarjeta "Equipo agronómico" de Inicio, que usaba `Nosotros1.jpg` (también era la valla).
- **Logos:** las tarjetas claras de Inicio y Nosotros usan `logo-horizontal-verde.svg`. Ya no se usa ningún PNG de 290 px.
- **Fotos:** `scripts/optimizar_imagenes.py` convirtió 145 imágenes a WebP (de 92 MB a 15.6 MB). Inicio pasó de 34.6 MB a 5.4 MB de imágenes en desktop y de 17.6 MB a 2.8 MB en móvil (`node scripts/peso_paginas.js`). Las primeras 6 tarjetas del catálogo cargan de inmediato. 0 imágenes rotas.
- **Marca de agua** (opción A):
  - Logo y "© Imagen propiedad de Jardines Urbanos, S.A." dentro del archivo.
  - Se aplicó a las fotos propias de `scripts/fotos_propias.txt`, que son 47.
  - No se aplicó a las referenciales ni a las fotos que se usan como fondo de hero, donde quedaría recortada. En algunas propias que también son hero (por ejemplo `HIDROSIEMBRA-MAQUINA`, `clusia_rosea_vivero`) queda sin marca. **Conviene que el cliente confirme la lista de fotos propias.**
  - Se quitaron las etiquetas "[Foto oficial finca JUSA]" y "© Propiedad de…". La etiqueta de "imagen referencial" se mantiene.

Detalle de lo que pedía la fase:
1. Contraste de 4.5:1 como mínimo: "Foto oficial finca JUSA", "Paso 1/2/3" (hoy son bloques negros), insignia del resultado, descripciones grises de la calculadora en móvil y marcas del deslizador.
2. **Valla fuera** de los 3 lugares: quitar los decor de `index.html:1679-1680`; en el hero de Nosotros poner una foto de la finca o la cosecha (de `Originales Julio/`); en el video, cambiar el inicio o la portada (`poster`) o elegir otro video.
3. Logos SVG en el header, el footer y el menú móvil, más el favicon. Logo verde en las tarjetas claras.
4. Fotos: convertir a WebP de 200 KB como máximo y usar carga inmediata en las primeras tarjetas de cada carrusel. Objetivo: Inicio por debajo de unos 3 MB.
5. Marca de agua: preparar el script para exportar las fotos propias con el logo y "© Imagen propiedad de Jardines Urbanos, S.A." en la esquina. Reemplaza la etiqueta "Foto oficial finca JUSA".

## Fase 3: Colores y estructura. HECHA
Estado:
- **Inicio corto** en 8 bloques, en el orden de la lámina 16:
  1. Hero fijo con 3 botones de cotizar.
  2. Cifras en Salvia.
  3. Servicios: gramas, comercial, hidrosiembra y vivero.
  4. Antes y después, sin el video.
  5. 6 especies destacadas y botón al catálogo.
  6. Llamado a la calculadora, en Menta.
  7. Nosotros en un párrafo con galería.
  8. Contacto breve en Salvia: WhatsApp, teléfono y dirección.
- **Medidas de Inicio:** pasó de 15.8 a 7.5 pantallas en desktop y de 19.9 a 9.8 en móvil. Muestra 6 fichas en vez de 25 y no tiene formularios. Descarga 2.6 MB (al empezar eran 38 MB).
- **Qué salió de Inicio:** la calculadora completa, el formulario de contacto, la sección de constructoras y pliegos, "Infraestructura propia" y el video. Todo sigue en sus páginas.
- **Una sola calculadora** (`pages/calculadora.html`):
  - Residencial y Comercial ahora tienen un llamado que la abre preseleccionada (`?escenario=residencial|comercial|talud`, `&m2=`).
  - "Calculadora" salió del menú: quedan 7 opciones. Sigue en el footer y en la barra fija de móvil.
  - Se corrigió que mostraba 300 m² en el campo pero calculaba sobre 250.
- **Hero fijo** en todas las páginas: 1 foto y 1 mensaje, sin rotación ni barra de mensajes.
  - Inicio: foto de campo de grama de la finca.
  - Comercial: proyecto terminado con Zoysia Japónica, en lugar de la carretera.
  - En móvil, los 3 botones del hero de Inicio se ven en la primera pantalla.
- **Tonos claros:**
  - Cifras en Salvia con números en clorofila, en Inicio y en Nosotros.
  - Resultado de la calculadora en blanco con borde Hoja.
  - Directorio de contacto en Salvia.
  - Video de Nosotros sobre Arena, con borde.
  - Llamados finales de Catálogo e Hidrosiembra en Menta, con el botón terracota.
  - La tarjeta del hero quedó más transparente.
  - Header, cintillo y footer siguen oscuros.
- Contraste: 0 problemas en desktop y en móvil. Tests: 164 de 164 en milestone3 (actualizados a la estructura nueva), calculadora y catálogo al 100%.
- No hecho: consolidar el CSS inline propio de Inicio, Nosotros y Comercial. No afecta lo visible y queda como deuda técnica.

Detalle de lo que pedía la fase:
1. Tokens nuevos: Salvia `#E3EDDB`, Menta `#F0F6EB` y Hoja `#CFE3BF`. Aplicarlos según la lámina 14: cifras en Salvia, video en Arena, Constructoras en Menta con botón terracota, resultado de la calculadora en blanco con borde Hoja, directorio en Salvia. El header, el cintillo y el footer siguen oscuros. El hero, más transparente.
2. **Inicio corto** en 8 bloques: hero, cifras, servicios, antes/después, 6 especies con botón al catálogo, botón a la calculadora, Nosotros en un párrafo con galería y contacto breve. Las 25 fichas y los 2 formularios salen de Inicio.
3. **Una sola calculadora** en `/calculadora`, con preselección por tipo de proyecto desde Residencial, Comercial e Hidrosiembra. Sacar "Calculadora" del menú.
4. Hero con un mensaje fijo en lugar de 4 rotativos. En móvil, texto más corto para que los botones se vean de inmediato.
5. Cambiar la foto del hero de Comercial (sale una carretera).

## Fase 4: Técnico y publicación. HECHA
Estado:
- **URLs limpias por carpetas:** cada página vive en `site/<página>/index.html` y se accede como `/nosotros/`, `/residencial/`, `/comercial/`, `/hidrosiembra/`, `/catalogo/`, `/calculadora/`, `/contacto/` y `/politica-de-datos/`.
  - Funciona en cualquier hosting estático sin reglas de reescritura.
  - Para ver el sitio en local hay que usar un servidor: `npm run preview` (abre http://localhost:8080). Abriendo los archivos con doble clic, los enlaces a carpetas no funcionan.
- **`b2b-hidrosiembra` pasa a `hidrosiembra`:** sin "B2B" en la URL, el título ni el mensaje prellenado de WhatsApp.
  - Las direcciones viejas (`/pages/*.html`) quedan como redirecciones con `noindex` y `canonical`, así que los enlaces que ya circulan no dan 404.
- **`canonical` en cada página** (dominio en `paginas.json` > `dominio`), más `sitemap.xml` y `robots.txt`.
- **Caché:** se quitaron las metas que impedían cachear (`Cache-Control: no-cache`, `Pragma`, `Expires: 0`).
- **Medición:** `js/analitica.js` en todas las páginas.
  - Eventos: `cotizar_residencial`, `cotizar_comercial`, `cotizar_hidrosiembra`, `calculadora_abrir`, `calculadora_cotizacion` (con canal, escenario y m²), `whatsapp_click`, `llamada_click`, `correo_click` y `formulario_envio`.
  - Se registran en `dataLayer` y, cuando haya IDs, en GA4 y en Meta ("Lead" o "Contact", más el evento personalizado).
  - **Faltan los IDs** de GA4 y del píxel de Meta (`CONFIG` al inicio del archivo): sin ellos no se carga nada externo.
- **Ley 81:** página `/politica-de-datos/` (responsable, datos, finalidades, derechos ARCO y portabilidad, ANTAI).
  - Enlazada desde el footer, los formularios de Contacto e Hidrosiembra y la calculadora (que no tenía aviso).
  - **Es un borrador: conviene que lo revise el asesor legal del cliente.**
- **Redes en el footer:** listas desde la Fase 0. Las URLs reales se cargan en `paginas.json` > `redes` (Fase 5).
- **Verificación:** `npm run enlaces` (0 enlaces rotos en 9 páginas), `npm run contraste` y tests (milestone3 170/170, calculadora y catálogo al 100%).

Detalle de lo que pedía la fase:
1. `b2b-hidrosiembra.html` pasa a `hidrosiembra`, actualizando los enlaces de las 8 páginas, el sitemap y el schema.
2. URLs sin ".html": carpetas con `index.html` o reglas del hosting.
3. GA4 y píxel de Meta con eventos `cotizar_residencial`, `cotizar_comercial`, `cotizar_hidrosiembra`, `whatsapp_click` y `calculadora_enviar`. **Requiere los IDs.**
4. Página `politica-de-datos` (Ley 81), enlazada desde todos los formularios y el footer.
5. Redes en el footer, con las URLs listas para reemplazar.

## Fase 5: Decisiones del cliente (19-nov-2026)
| Tema | Decisión | Estado |
|---|---|---|
| Publicación | **No publicar todavía**: el sitio está en modo de prueba | Nada publicado |
| Aviso de cookies | Sí | ✅ Aviso en la primera visita (Aceptar / Rechazar), "Preferencias de cookies" en el footer y sección 8 en la política. GA4 y Meta solo se cargan si se acepta |
| Precios visibles | No | ✅ Ocultos en tarjetas, ficha del catálogo y calculadora. Interruptor `MOSTRAR_PRECIOS` en `js/catalog.js`; los precios se conservan en los datos |
| Sección de pliegos | Se le explicó qué es; **pendiente de respuesta** | Fuera de Inicio desde la Fase 3; sigue completa en `/hidrosiembra/` |
| Capacidad de hidrosiembra | "+5,000" | ✅ "+5,000 m²/día" en Inicio y en Hidrosiembra (se unificó el "hasta 3,500"). **Confirmar unidad:** el cliente dijo "hectáreas"; se interpretó m²/día |
| Promesas ("100% de arraigo", etc.) | Se mantienen | Sin cambios |
| Fotos reales de antes y después | Sí | **Pendiente:** hacen falta pares de fotos reales (mismo lugar, antes y después). Mientras tanto siguen las referenciales con su etiqueta |
| RUC | No se pone | ✅ El footer no muestra RUC |
| URLs de redes, IDs de GA4 y Meta | El cliente los pasa después | Pendiente: `site/_partials/paginas.json` > `redes` y `CONFIG` en `site/js/analitica.js` |

## Fase 6: Control de calidad
Capturas en desktop y móvil de cada página, comparadas con las de la Fase 0. Verificar el contraste (axe o Lighthouse), que todas las imágenes cargan haciendo scroll en móvil, el peso de Inicio y el número de pantallas. Búsqueda final sin "B2B", "B2C", "Km 168" (en cifras), "Rio Grande", "&" en títulos ni "instagram.com" genérico. Ejecutar los tests de `tests/`.

---

## Ronda 2: comentarios de Xavier en el sitio de revisión (19-dic-2026)
Fuente: https://ju-revision-web.netlify.app/ (35 comentarios; el número es el del pin en el sitio).

### Aplicados el 29 y 30-dic-2026 (29)
| Página | Comentarios | Cambio |
|---|---|---|
| Inicio | 1, 2, 3, 16, 22 | "Grama" y "finca" en singular; título, subtítulo y servicios como los redactó |
| Inicio | 4 | WhatsApp primero en cintillo, footer y Contacto; el fijo pasa a segundo plano |
| Inicio | 17 | Cifras: "50 ha de producción propia" y "+7 millones de m² revegetados con hidrosiembra" |
| Inicio | 18, 20, 21 | Fotos nuevas de grama, hidrosiembra y vivero (`site/assets/img/servicio_*.webp`) |
| Todo el sitio | 23 | Todas las gramas son de pleno sol. San Agustín ya no se ofrece para sombra y la calculadora no pregunta por el sol |
| Todo el sitio | 6, 7, 25, 31 | Sin merma ni 5%: se cotizan los m² que indica el cliente |
| Todo el sitio | 8 | Sin "rollos"; "cospe (alfombra)" solo donde hace falta explicarlo |
| Todo el sitio | 29 | Tarima de 50 m² exactos; sin pluma hidráulica |
| Nosotros | 27, 28 | 4 líneas (grama, vivero, hidrosiembra y pitahaya); "soluciones verdes" |
| Comercial | 30 | Sin "sistemas de riego" |
| Hidrosiembra | 11, 12, 14, 15 | Metraje solo en m², botón y texto de ayuda nuevos, "control de erosión en taludes" |
| Catálogo | 32, 33, 34 | Sin "botánico vivo"; "Plantas, palmas y árboles cultivados"; filtro "Árboles" |
| Calculadora | 10 | Sin la etiqueta "Cálculo agronómico" |
| Menú | 5 | Inicio, Sobre nosotros, **Grama** (Residencial y Comercial dentro), **Vivero** (`/catalogo/`), **Hidrosiembra**, Contacto. Aplicado el 30-dic-2026 |

### Pendientes de respuesta (5; el 24 se resolvió en la ronda 3)
| Comentario | Qué falta |
|---|---|
| 9 | Confirmar el cambio de la calculadora por descripción + m² + enlace de cómo medir |
| 13 | Lista correcta de servicios para el formulario de Hidrosiembra |
| 19 | Foto de un proyecto comercial real |
| 26 | Texto de Nosotros que escribirá Xavier (hoy sigue diciendo "más de 7 hectáreas") |
| 35 | Qué especies van en "sol" y cuáles en "interior" |

Por confirmar: ortografía de "cospe".

---

## Ronda 3: comentarios de DMC en el sitio de revisión (28-dic-2026)
31 comentarios (n.º 38 a 68; el 36 y el 37 no existen). Aplicados el 30-dic-2026. Los hicieron sobre la versión anterior, así que 39, 40, 41 y 51 ya estaban resueltos.

**Cambio de estructura:** Residencial pasa a ser **Grama** (`/grama/`, residencial, comercial e institucional) y Comercial pasa a ser **Vivero** (`/vivero/`). `/residencial/` y `/comercial/` redirigen a las nuevas. Menú: Inicio, Sobre nosotros, Grama, Vivero, Hidrosiembra, Contacto. El catálogo se abre desde Vivero, Inicio y el footer.

| Página | Comentarios | Cambio |
|---|---|---|
| Inicio | 38 | Un solo botón: "Cotiza tu proyecto aquí" (abre la calculadora) |
| Nosotros | 39, 40, 41 | Ya aplicados en la ronda 2 |
| Grama | 42 a 46, 54 | Título, etiquetas y llamado a la calculadora como los redactó DMC |
| Grama | 47 a 53 | Pasos Medición, Cosecha, Despacho e Instalación con sus textos |
| Grama | 61, 62 | "Respaldamos los cronogramas de entrega de tu obra" (venía de Comercial) reemplaza a "El proceso de suministro en 4 pasos" |
| Vivero | 55 a 60 | Título y texto nuevos, sin etiqueta, foto del vivero, botones "Ver el catálogo" y "Coordinar visita al vivero" (WhatsApp) |
| Hidrosiembra | 63, 64, 66 | Sin "Cargar pliego / BoQ" ni la tarjeta BoQ. También salió "Descargar especificación técnica", que descargaba ese texto |
| Hidrosiembra | 65 | Los 3 beneficios de jardinesurbanos.com reemplazan la matriz hidráulica |
| Catálogo | 67 | "Gramas, plantas, árboles y palmas", sin hidrosiembra |
| Catálogo | 68 | Parcial: textos de grama y de cada categoría tomados de jardinesurbanos.com |

De paso queda resuelto el comentario 24 de Xavier (textos de grama de la web actual) y "+5,000 m²/día" ya no aparece en el sitio (estaba en la matriz que DMC pidió reemplazar).

### Pendiente
- **68:** las descripciones por especie. El catálogo que enlaza la web actual (catalogodecultivosjusa.tiiny.site) da error 404. Hace falta el PDF del catálogo.
- De Xavier: 9, 13, 19, 26 y 35 (ver ronda 2).

## Antes y después del talud (30 dic 2026)

- La foto de "después" se había cambiado el 11 de noviembre (`2765dcf`) por la de otro talud. Se restauró la original, que hace pareja con la de "antes". Las dos son imágenes referenciales hechas con IA y conservan la etiqueta "imagen referencial".
- El deslizador encogía la foto de "antes" al moverlo. Ahora la destapa, y las dos fotos calzan en cualquier posición (Inicio e Hidrosiembra).
- Decisión de HB: se usan las fotos reales del cliente, del mismo talud (`talud_real_recien_aplicada` y `talud_real_con_grama`, de la web actual, `2020/05/PHOTO-2025-05-15-13-48-15.jpg`). El "antes" muestra la hidrosiembra recién aplicada. Se quitaron "día 1", "día 35" y "98% en 5 semanas" porque no hay fechas ni mediciones de esas fotos.

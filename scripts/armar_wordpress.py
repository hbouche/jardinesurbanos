#!/usr/bin/env python3
"""Arma el tema de WordPress (.zip) a partir de site/.

La versión HTML (site/) es la fuente del diseño. Este script no la modifica: la lee y genera
wordpress/dist/jardines-urbanos.zip, que se instala en WordPress > Apariencia > Temas.

Qué hace:
  1. Copia el código del tema (wordpress/tema/jardines-urbanos).
  2. Copia de site/ el CSS, el JS y solo las fotos y videos que las páginas usan de verdad.
  3. Convierte cada página en una plantilla con "campos": cada texto y cada foto queda con una
     clave y con el valor de la HTML como valor inicial. Eso es lo que se edita en el panel.
  4. Pasa el catálogo (site/js/catalog.js) a los datos iniciales de la carga de plantas.

La clave de cada campo sale de su texto original, no de su posición: si en la HTML se agrega un
párrafo, lo que ya se editó en WordPress no se corre de lugar.

Uso:
    python3 scripts/armar_wordpress.py             # genera el .zip
    python3 scripts/armar_wordpress.py --carpeta   # además deja la carpeta sin comprimir
"""
import hashlib
import html as htmllib
import json
import os
import re
import shutil
import subprocess
import sys
import zipfile
from html.parser import HTMLParser

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = os.path.join(RAIZ, 'site')
TEMA = os.path.join(RAIZ, 'wordpress', 'tema', 'jardines-urbanos')
DIST = os.path.join(RAIZ, 'wordpress', 'dist')
NOMBRE = 'jardines-urbanos'

# Cómo se llama cada página en el panel de WordPress
TITULOS = {
    'index': 'Inicio',
    'nosotros': 'Sobre nosotros',
    'grama': 'Grama',
    'vivero': 'Vivero',
    'hidrosiembra': 'Hidrosiembra',
    'catalogo': 'Catálogo',
    'calculadora': 'Calculadora',
    'contacto': 'Contacto',
    'politica-de-datos': 'Política de privacidad y datos personales',
}

# Bloques que se editan como un solo documento con formato, en vez de campo por campo
DOCUMENTOS = {'politica-datos-card'}
# Lo que reescribe el JavaScript: editarlo aquí no tendría efecto
SALTAR_ID = re.compile(r'^(catalog-grid|catalog-desc|calc-(?!install|client|location).*)$')
SALTAR_CLASE = {'ba-handle', 'menu-toggle', 'drawer-close-btn', 'top-bar-divider'}
SALTAR_TAG = {'script', 'style', 'svg', 'select', 'textarea', 'input', 'source'}

# Únicos cambios al JavaScript copiado (texto original, reemplazo). Si el original deja de
# aparecer exactamente una vez, el script se detiene para que alguien lo revise.
AJUSTES_JS = {
    'js/analitica.js': [(
        """<a href="' + prefix + 'politica-de-datos/#cookies">""",
        """<a href="' + (window.JUSA_POLITICA || prefix + 'politica-de-datos/') + '#cookies">""",
    )],
}

VACIOS = {'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'}
EN_LINEA = {'strong', 'b', 'em', 'i', 'br', 'a'}
SVG_VACIOS = {'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'}

TELEFONO_O_CORREO = re.compile(r'^[\s(+)\d\-–.]{7,}$|^\S+@\S+\.\S+$')
SIN_LETRAS = re.compile(r'^[^\w%]*$')


def salir(msg):
    raise SystemExit('ERROR: ' + msg)


def huella(texto, n=8):
    return hashlib.md5(texto.encode('utf-8')).hexdigest()[:n]


def colapsar(s):
    return re.sub(r'\s+', ' ', s).strip()


# ---------------------------------------------------------------- Árbol con posiciones
class Nodo:
    __slots__ = ('tag', 'attrs', 'ini', 'fin_ap', 'ini_ci', 'fin', 'hijos', 'padre')

    def __init__(self, tag, attrs, ini, fin_ap, padre):
        self.tag, self.attrs, self.ini, self.fin_ap, self.padre = tag, attrs, ini, fin_ap, padre
        self.ini_ci = self.fin = fin_ap
        self.hijos = []

    @property
    def clases(self):
        return (self.attrs.get('class') or '').split()


class Arbol(HTMLParser):
    """Árbol mínimo que recuerda en qué posición del texto empieza y termina cada elemento."""

    def __init__(self, texto, nombre):
        super().__init__(convert_charrefs=False)
        self.texto, self.nombre = texto, nombre
        self.lineas = [0]
        for m in re.finditer('\n', texto):
            self.lineas.append(m.end())
        self.raiz = Nodo('#raiz', {}, 0, 0, None)
        self.raiz.ini_ci = self.raiz.fin = len(texto)
        self.pila = [self.raiz]
        self.feed(texto)
        self.close()
        if len(self.pila) != 1:
            salir(f'{nombre}: etiqueta sin cerrar <{self.pila[-1].tag}>')

    def pos(self):
        ln, col = self.getpos()
        return self.lineas[ln - 1] + col

    def handle_starttag(self, tag, attrs):
        ini = self.pos()
        n = Nodo(tag, dict(attrs), ini, ini + len(self.get_starttag_text()), self.pila[-1])
        self.pila[-1].hijos.append(n)
        if tag not in VACIOS:
            self.pila.append(n)

    def handle_startendtag(self, tag, attrs):
        ini = self.pos()
        n = Nodo(tag, dict(attrs), ini, ini + len(self.get_starttag_text()), self.pila[-1])
        self.pila[-1].hijos.append(n)

    def handle_endtag(self, tag):
        if self.pila[-1].tag != tag:
            if tag in SVG_VACIOS:
                return
            salir(f'{self.nombre}: </{tag}> cierra a <{self.pila[-1].tag}> (línea {self.getpos()[0]})')
        n = self.pila.pop()
        n.ini_ci = self.pos()
        n.fin = self.texto.index('>', n.ini_ci) + 1

    def _texto(self, crudo):
        ini = self.pos()
        ult = self.pila[-1].hijos[-1] if self.pila[-1].hijos else None
        if ult is not None and ult.tag == '#texto' and ult.fin == ini:
            ult.fin = ult.fin_ap = ult.ini_ci = ini + len(crudo)
            return
        n = Nodo('#texto', {}, ini, ini + len(crudo), self.pila[-1])
        self.pila[-1].hijos.append(n)

    def handle_data(self, d):
        self._texto(d)

    def handle_entityref(self, name):
        self._texto('&' + name + ';')

    def handle_charref(self, name):
        self._texto('&#' + name + ';')


# ---------------------------------------------------------------- Rutas -> fichas
class Rutas:
    """Cambia rutas relativas por fichas: {{T}} (carpeta del tema) y {{U:pagina}} (enlace)."""

    def __init__(self, cfg):
        self.dominio = cfg['dominio'].rstrip('/')
        self.carpetas = {}
        for clave, p in cfg['paginas'].items():
            self.carpetas['' if p['archivo'] == 'index.html' else p['archivo'].rsplit('/', 1)[0]] = clave
        self.archivos = set()   # activos de site/ que hay que copiar
        self.faltan = set()

    def activo(self, ruta):
        limpia = re.sub(r'[?#].*$', '', ruta)
        origen = os.path.join(SITE, limpia)
        if not os.path.isfile(origen):
            self.faltan.add(limpia)
            return '{{T}}' + limpia
        self.archivos.add(limpia)
        version = ''
        if limpia.endswith(('.css', '.js')):
            with open(origen, 'rb') as fh:
                version = '?ver=' + hashlib.md5(fh.read()).hexdigest()[:8]
        return '{{T}}' + limpia + version

    def url(self, valor, en_carpeta):
        v = valor.strip()
        if v.startswith(self.dominio):
            v = v[len(self.dominio):].lstrip('/')
            base = v
        elif re.match(r'^(?:[a-z][a-z0-9+.-]*:|//|#|\{\{)', v, re.I) or v == '':
            return valor
        else:
            if en_carpeta:
                if not v.startswith('../'):
                    salir(f'ruta relativa inesperada en una página interna: {v}')
                base = v[3:]
            else:
                base = v[2:] if v.startswith('./') else v
        if base.startswith(('assets/', 'css/', 'js/')):
            return self.activo(base)
        m = re.match(r'^([\w-]*)/?((?:[?#].*)?)$', base)
        if not m or m.group(1) not in self.carpetas:
            salir(f'enlace a una página desconocida: {valor}')
        return '{{U:%s}}%s' % (self.carpetas[m.group(1)], m.group(2))

    def atributos(self, html, en_carpeta):
        """Reescribe href, src, poster, srcset y content de imágenes en un trozo de HTML."""
        def uno(m):
            return m.group(1) + self.url(m.group(2), en_carpeta) + '"'

        def conjunto(m):
            partes = []
            for p in m.group(2).split(','):
                trozo = p.strip().split(' ', 1)
                trozo[0] = self.url(trozo[0], en_carpeta)
                partes.append(' '.join(trozo))
            return m.group(1) + ', '.join(partes) + '"'

        html = re.sub(r'(\s(?:href|src|poster)=")([^"]*)"', uno, html)
        html = re.sub(r'(\ssrcset=")([^"]*)"', conjunto, html)
        return html


# ---------------------------------------------------------------- Extracción de campos
ETIQUETAS_CLASE = [
    ('hero-eyebrow', 'Texto pequeño de la portada'), ('section-eyebrow', 'Texto pequeño sobre el título'),
    ('hero-lead', 'Texto de la portada'), ('section-desc', 'Texto de introducción'),
    ('authority-number', 'Dato'), ('authority-label', 'Descripción del dato'),
    ('ba-badge-after', 'Etiqueta del DESPUÉS'), ('ba-badge-before', 'Etiqueta del ANTES'),
    ('badge', 'Etiqueta'), ('form-label', 'Nombre del campo del formulario'),
    ('calc-pill-title', 'Opción de la calculadora'), ('calc-pill-sub', 'Detalle de la opción'),
    ('nav-link', 'Menú'), ('drawer-nav-link', 'Menú'), ('footer-heading', 'Título de columna'),
    ('footer-link', 'Enlace'), ('btn', 'Botón'),
]
ETIQUETAS_TAG = {
    'h1': 'Título principal', 'h2': 'Título de la sección', 'h3': 'Subtítulo', 'h4': 'Subtítulo',
    'p': 'Texto', 'a': 'Enlace', 'button': 'Botón', 'li': 'Punto de la lista',
    'figcaption': 'Pie de foto', 'label': 'Texto del formulario',
}
NOMBRES_SECCION = {
    'authority-bar': 'Barra de datos', 'hero': 'Portada', 'mobile-sticky-bar': 'Botones fijos del celular',
    'top-bar': 'Franja superior', 'site-header': 'Menú', 'drawer-backdrop': 'Menú del celular',
    'site-footer': 'Pie de página',
}


class Extractor:
    def __init__(self, nombre, html, unir_iguales=False):
        self.nombre, self.html, self.unir = nombre, html, unir_iguales
        self.arbol = Arbol(html, nombre)
        self.cambios = []       # (inicio, fin, reemplazo)
        self.campos = []
        self.claves = {}
        self.seccion = ('general', 'General')

    # -- utilidades
    def fuente(self, a, b):
        return self.html[a:b]

    def visible(self, n):
        s = re.sub(r'<svg.*?</svg>', '', self.fuente(n.ini, n.fin), flags=re.S)
        return colapsar(htmllib.unescape(re.sub(r'<!--.*?-->|<[^>]+>', ' ', s, flags=re.S)))

    def clave(self, semilla):
        base = f'{self.seccion[0]}-{huella(semilla)}'
        self.claves[base] = self.claves.get(base, 0) + 1
        return base if self.claves[base] == 1 else f'{base}-{self.claves[base]}'

    def etiqueta(self, n):
        x = n
        for _ in range(3):
            if x is None or x.tag in ('section', 'main', '#raiz'):
                break
            for clase, nombre in ETIQUETAS_CLASE:
                if clase in x.clases:
                    return nombre
            if x.tag in ETIQUETAS_TAG:
                return ETIQUETAS_TAG[x.tag]
            x = x.padre
        return 'Texto'

    def simple(self, n):
        """¿Se puede editar dentro de un texto corrido? (negrita, cursiva, enlace, salto de línea)"""
        if n.tag == '#texto':
            return True
        if n.tag not in EN_LINEA:
            return False
        if n.tag != 'a' and n.attrs:
            return False
        return 'class' not in n.attrs and all(self.simple(h) for h in n.hijos)

    def blanco(self, n):
        return n.tag == '#texto' and not self.fuente(n.ini, n.fin).strip()

    def utiles(self, n):
        return [h for h in n.hijos if not self.blanco(h) and h.tag != 'svg']

    def saltar(self, n):
        return (n.tag in SALTAR_TAG or bool(SALTAR_CLASE & set(n.clases))
                or bool(SALTAR_ID.match(n.attrs.get('id') or '')))

    # -- recorrido
    def recorrer(self, n):
        if self.saltar(n):
            return
        if DOCUMENTOS & set(n.clases):
            self.documento(n)
            return
        if n.tag == 'img':
            self.imagen(n)
            return
        if n.tag == 'video':
            self.video(n)
            return
        tiene_texto = any(h.tag == '#texto' and self.fuente(h.ini, h.fin).strip() for h in n.hijos)
        if not tiene_texto:
            for h in n.hijos:
                if h.tag != '#texto':
                    self.recorrer(h)
            return
        tramo, tramos = [], []
        for h in n.hijos + [None]:
            if h is not None and self.simple(h):
                tramo.append(h)
                continue
            if any(x.tag == '#texto' and not self.blanco(x) for x in tramo):
                tramos.append(tramo)
            elif tramo:
                for x in tramo:
                    if x.tag not in ('#texto', 'br'):
                        self.recorrer(x)
            tramo = []
            if h is not None:
                self.recorrer(h)
        utiles = [h for h in self.utiles(n)]
        for t in tramos:
            solo = all(u in t for u in utiles)
            self.texto(n, t, solo)

    def texto(self, n, tramo, solo):
        while tramo[-1].tag == 'br' or self.blanco(tramo[-1]):   # un salto final es maquetado, no texto
            tramo = tramo[:-1]
        while tramo[0].tag == 'br' or self.blanco(tramo[0]):
            tramo = tramo[1:]
        a, b = tramo[0].ini, tramo[-1].fin
        crudo = self.fuente(a, b)
        a += len(crudo) - len(crudo.lstrip())
        b -= len(crudo) - len(crudo.rstrip())
        valor = colapsar(self.fuente(a, b))
        plano = colapsar(htmllib.unescape(re.sub(r'<[^>]+>', ' ', valor)))
        # Los teléfonos y correos llevan un enlace detrás: cambiar solo el texto los dejaría mal
        if '{{' in valor and not re.search(r'href="\{\{', valor):
            return
        if TELEFONO_O_CORREO.match(re.sub(r'^\+?507\s*', '', plano)) or SIN_LETRAS.match(plano):
            return
        padre_a = n if n.tag == 'a' else None
        if padre_a and re.match(r'(tel:|mailto:|https://wa\.me)', padre_a.attrs.get('href') or '') \
                and re.search(r'\d{3,}[-\s]?\d{4}', plano):
            return
        rico = '<' in valor
        if self.unir:
            clave = f'{self.seccion[0]}-{huella(valor)}'
            repetido = any(c['clave'] == clave for c in self.campos)
        else:
            clave, repetido = self.clave(n.tag + '|' + valor), False
        if not repetido:
            self.campos.append({
                'clave': clave,
                'tipo': 'rico' if rico else 'texto',
                'nombre': self.etiqueta(n),
                'seccion': self.seccion[0],
                'valor': valor if rico else htmllib.unescape(valor),
                'pos': a,
            })
        self.cambios.append((a, b, '{{C:%s}}' % clave))
        if solo:
            x = n
            while x.padre is not None and x.padre.tag not in ('#raiz', 'main', 'section', 'li', 'form') \
                    and 'container' not in x.padre.clases and self.utiles(x.padre) == [x] \
                    and not re.match(r'(card|.*-grid)$', ' '.join(x.padre.clases)):
                x = x.padre
            if x.tag != '#raiz':
                corte = x.ini + 1 + len(x.tag)
                self.cambios.append((corte, corte, '{{H:%s}}' % clave))
                if not repetido:
                    self.campos[-1]['ocultable'] = True

    def documento(self, n):
        valor = self.fuente(n.fin_ap, n.ini_ci).strip()
        valor = re.sub(r'\n\s+', '\n', valor)
        clave = self.clave('documento')
        self.campos.append({'clave': clave, 'tipo': 'documento', 'nombre': 'Contenido del documento',
                            'seccion': self.seccion[0], 'valor': valor, 'pos': n.fin_ap})
        self.cambios.append((n.fin_ap, n.ini_ci, '\n{{C:%s}}\n' % clave))

    def imagen(self, n):
        src = n.attrs.get('src') or ''
        if '/brand/' in src:
            return
        alt = htmllib.unescape(n.attrs.get('alt') or '')
        padres = ' '.join(' '.join(p.clases) for p in (n.padre, n.padre.padre) if p)
        nombre = 'Foto'
        if 'ba-before' in padres:
            nombre = 'Foto del ANTES'
        elif 'ba-after' in padres:
            nombre = 'Foto del DESPUÉS'
        elif 'hero-bg' in padres:
            nombre = 'Foto de la portada'
        clave = self.clave('img|' + os.path.basename(src))
        ini, fin = n.ini, n.fin_ap
        if n.padre.tag == 'picture':
            ini, fin = n.padre.ini, n.padre.fin
        self.campos.append({'clave': clave, 'tipo': 'foto', 'nombre': nombre, 'seccion': self.seccion[0],
                            'valor': src, 'alt': alt, 'marca': self.fuente(n.ini, n.fin_ap),
                            'original': self.fuente(ini, fin), 'pos': ini})
        self.cambios.append((ini, fin, '{{I:%s}}' % clave))

    def video(self, n):
        clave = self.clave('video')
        self.campos.append({'clave': clave, 'tipo': 'video', 'nombre': 'Video', 'seccion': self.seccion[0],
                            'valor': n.attrs.get('src') or '', 'poster': n.attrs.get('poster') or '',
                            'marca': self.fuente(n.ini, n.fin_ap), 'original': self.fuente(n.ini, n.fin_ap), 'pos': n.ini})
        self.cambios.append((n.ini, n.fin_ap, '{{I:%s}}' % clave))

    # -- secciones
    def nombre_seccion(self, n):
        for clase, nombre in NOMBRES_SECCION.items():
            if clase in n.clases:
                return clase, nombre
        titulo = None
        pila = [n]
        while pila:
            x = pila.pop(0)
            if x.tag in ('h1', 'h2'):
                titulo = self.visible(x)
                break
            pila = x.hijos + pila
        corto = n.attrs.get('id') or (n.clases[1] if len(n.clases) > 1 else (n.clases or ['general'])[0])
        return corto, titulo or corto.capitalize()

    def procesar(self, contenedores):
        """contenedores: nodos que forman cada grupo del panel, en orden."""
        usadas = {}
        for n in contenedores:
            corto, nombre = self.nombre_seccion(n)
            usadas[corto] = usadas.get(corto, 0) + 1
            if usadas[corto] > 1:
                corto = f'{corto}{usadas[corto]}'
            self.seccion = (corto, nombre)
            antes = len(self.campos)
            self.recorrer(n)
            for c in self.campos[antes:]:
                c['grupo'] = nombre
        # En el panel, los campos salen en el mismo orden en que se leen en la página
        self.campos.sort(key=lambda c: c.pop('pos'))
        salida, ultimo = [], 0
        for a, b, r in sorted(self.cambios, key=lambda c: (c[0], c[1])):
            if a < ultimo:
                salir(f'{self.nombre}: dos campos se enciman en la posición {a}')
            salida += [self.html[ultimo:a], r]
            ultimo = b
        salida.append(self.html[ultimo:])
        return ''.join(salida)


def buscar(n, tag, clase=None):
    for h in n.hijos:
        if h.tag == tag and (clase is None or clase in h.clases):
            yield h
        else:
            yield from buscar(h, tag, clase)


def leer(ruta):
    with open(ruta, encoding='utf-8') as fh:
        return fh.read()


# ---------------------------------------------------------------- Páginas
def meta(head, patron):
    m = re.search(patron, head)
    return htmllib.unescape(m.group(1)) if m else ''


def pagina(clave, cfg, rutas):
    archivo = cfg['paginas'][clave]['archivo']
    en_carpeta = archivo != 'index.html'
    html = leer(os.path.join(SITE, archivo))
    head = re.search(r'<head>(.*?)</head>', html, re.S).group(1)
    cuerpo = re.search(r'<body>(.*?)</body>', html, re.S).group(1)

    # Cabecera: WordPress pone título, descripción, canonical y robots; el resto va tal cual
    seo = {
        'titulo': meta(head, r'<title>(.*?)</title>'),
        'descripcion': meta(head, r'<meta name="description" content="([^"]*)"'),
        'og_titulo': meta(head, r'<meta property="og:title" content="([^"]*)"'),
        'og_descripcion': meta(head, r'<meta property="og:description" content="([^"]*)"'),
    }
    m = re.search(r'<meta property="og:image" content="([^"]*)"', head)
    seo['og_imagen'] = rutas.url(m.group(1), en_carpeta and not m.group(1).startswith('http')) if m else ''
    for quitar in (r'<meta charset[^>]*>', r'<meta name="viewport"[^>]*>', r'<title>.*?</title>',
                   r'<meta name="(?:description|robots)"[^>]*>', r'<meta property="og:[^>]*>',
                   r'<link rel="canonical"[^>]*>', r'<!--.*?-->'):
        head = re.sub(r'[ \t]*' + quitar + r'\n?', '', head, flags=re.S)
    head = rutas.atributos(head, en_carpeta)

    def datos_estructurados(m):
        bloque = m.group(0).replace(rutas.dominio + '/', '{{U:index}}').replace(rutas.dominio, '{{U:index}}')
        bloque = re.sub(r'"(?:\{\{U:index\}\})?(?:\.\./)?(assets/[^"]+)"',
                        lambda x: '"' + rutas.activo(x.group(1)) + '"', bloque)
        return bloque
    head = re.sub(r'<script type="application/ld\+json">.*?</script>', datos_estructurados, head, flags=re.S)
    head = re.sub(r'\n{2,}', '\n', head).strip('\n')

    # Cuerpo: main + barra fija + scripts (header y footer salen de los parciales)
    cuerpo = re.sub(r'<!-- @parcial:(\w+) -->.*?<!-- @fin:\1 -->', '', cuerpo, flags=re.S)
    scripts = re.findall(r'<script src="([^"]+)"></script>', cuerpo)
    cuerpo = re.sub(r'[ \t]*<script src="[^"]+"></script>\n?', '', cuerpo)
    if '<script' in cuerpo:
        salir(f'{clave}: hay un script en línea en el cuerpo; revisar cómo pasarlo a WordPress')
    cuerpo = rutas.atributos(cuerpo, en_carpeta)
    ini_main = cuerpo.index('<main')
    fin_main = cuerpo.index('</main>') + len('</main>')
    principal, cola = cuerpo[ini_main:fin_main], cuerpo[fin_main:]
    cola = re.sub(r'\n?[ \t]*<!--.*?-->', '', cola, flags=re.S).strip('\n')

    ex = Extractor(clave, principal)
    nodo_main = next(buscar(ex.arbol.raiz, 'main'))
    plantilla = ex.procesar([h for h in nodo_main.hijos if h.tag != '#texto'])
    campos = ex.campos

    exc = Extractor(clave, cola)
    cola = exc.procesar([h for h in exc.arbol.raiz.hijos if h.tag != '#texto'])
    campos += exc.campos

    cta = rutas.atributos(cfg['paginas'][clave]['cta_header'], en_carpeta)
    if cta:
        exh = Extractor(clave, cta)
        exh.seccion = ('cabecera', 'Botón de arriba (junto al menú)')
        for h in exh.arbol.raiz.hijos:
            exh.recorrer(h)
        for c in exh.campos:
            c['grupo'] = exh.seccion[1]
        cta = exh.procesar([])
        campos += exh.campos

    # Lo que muestran Google y las redes al compartir la página
    def seo_campo(k, nombre, valor, tipo='texto'):
        campos.append({'clave': 'seo-' + k, 'tipo': tipo, 'nombre': nombre, 'seccion': 'seo',
                       'grupo': 'Cómo se ve en Google y al compartir', 'valor': valor, 'alt': ''})
    seo_campo('titulo', 'Título en Google y en la pestaña del navegador', seo['titulo'])
    seo_campo('descripcion', 'Descripción en Google', seo['descripcion'])
    seo_campo('og-titulo', 'Título al compartir (vacío: usa el de Google)', seo['og_titulo'])
    seo_campo('og-descripcion', 'Descripción al compartir (vacía: usa la de Google)', seo['og_descripcion'])
    seo_campo('og-imagen', 'Foto al compartir por WhatsApp o redes', seo['og_imagen'], 'foto')

    if clave == 'index':
        if plantilla.count('data-destacadas="') != 1:
            salir('Inicio: no encuentro data-destacadas en el catálogo')
        plantilla = re.sub(r'data-destacadas="[^"]*"', 'data-destacadas="{{DESTACADAS}}"', plantilla)

    return {
        'clave': clave,
        'titulo': TITULOS[clave],
        'carpeta': '' if archivo == 'index.html' else archivo.rsplit('/', 1)[0],
        'head': head,
        'cta': cta,
        'cuerpo': plantilla,
        'cola': cola,
        'scripts': [rutas.url(s, en_carpeta) for s in scripts],
        'campos': campos,
    }


def comunes(cfg, rutas):
    """Encabezado y pie: un solo juego de textos para todas las páginas."""
    partes, campos = {}, []
    for nombre in ('header', 'footer'):
        t = leer(os.path.join(SITE, '_partials', nombre + '.html'))
        t = re.sub(r'\n?[ \t]*<!--.*?-->', '', t, flags=re.S)
        t = t.replace('{{ROOT}}', '').replace('{{HOME}}', './').replace('{{PAGES}}', '')
        # Lugar del enlace «Blog» (apagado hasta que haya artículos): siempre antes de Contacto
        t, n = re.subn(r'(<li><a href="contacto/" class="([\w-]+)(?:\{\{ACTIVE:contacto\}\})?">)', r'{{BLOG:\2}}\1', t)
        if n != {'header': 2, 'footer': 1}[nombre]:
            salir(f'{nombre}.html: no encuentro el enlace a Contacto para ubicar el del blog')
        t = re.sub(r'\{\{ACTIVE:([\w-]+)\}\}', r'{{A:\1}}', t)
        t = rutas.atributos(t, False)
        ex = Extractor(nombre, t, unir_iguales=True)
        ex.seccion = ('comun', '')
        grupos = [h for h in ex.arbol.raiz.hijos if h.tag != '#texto']
        for n in grupos:
            # El menú de computadora y el del celular comparten textos: una sola clave para ambos
            ex.seccion = ('menu' if nombre == 'header' else 'pie', '')
            antes = len(ex.campos)
            ex.recorrer(n)
            for c in ex.campos[antes:]:
                c['grupo'] = 'Menú y franja superior' if nombre == 'header' else 'Pie de página'
        partes[nombre] = ex.procesar([])
        campos += ex.campos
    redes = []
    for red, url in cfg['redes'].items():
        redes.append({'clave': 'red-' + red, 'tipo': 'url', 'nombre': {'linkedin': 'LinkedIn', 'youtube': 'YouTube'}.get(red, red.capitalize()),
                      'seccion': 'redes', 'grupo': 'Enlaces de las redes sociales', 'valor': url})
    blog = [{'clave': 'blog-menu', 'tipo': 'casilla', 'nombre': 'Mostrar «Blog» en el menú y en el pie de página',
             'seccion': 'blog', 'grupo': 'Blog', 'valor': ''}]
    return {'clave': 'comunes', 'titulo': 'Encabezado y pie de página', 'header': partes['header'],
            'footer': partes['footer'], 'campos': campos + blog + redes}


def catalogo():
    js = ("const c=require(process.argv[1]);"
          "process.stdout.write(JSON.stringify({especies:c.BOTANICAL_SPECIES,categorias:c.CATEGORIES,"
          "precios:c.MOSTRAR_PRECIOS,oficial:c.OFFICIAL_PHOTO_TAG,referencial:c.MOCKUP_PHOTO_TAG}))")
    datos = json.loads(subprocess.check_output(['node', '-e', js, os.path.join(SITE, 'js', 'catalog.js')]))
    if datos['precios']:
        salir('catalog.js tiene MOSTRAR_PRECIOS en true; el tema se armó con los precios ocultos')
    return datos


def redirecciones(rutas):
    salida = {}
    for base in ['residencial/index.html', 'comercial/index.html'] + \
            sorted('pages/' + f for f in os.listdir(os.path.join(SITE, 'pages')) if f.endswith('.html')):
        destino = re.search(r'<link rel="canonical" href="([^"]+)"', leer(os.path.join(SITE, base))).group(1)
        carpeta = destino[len(rutas.dominio):].strip('/')
        origen = base[:-len('/index.html')] if base.endswith('/index.html') else base
        salida[origen] = rutas.carpetas[carpeta]
    return salida


# ---------------------------------------------------------------- Armado
def main():
    cfg = json.loads(leer(os.path.join(SITE, '_partials', 'paginas.json')))
    subprocess.check_call([sys.executable, os.path.join(RAIZ, 'scripts', 'build_partials.py'), '--check'])
    if set(cfg['paginas']) != set(TITULOS):
        salir('las páginas de paginas.json no coinciden con TITULOS en este script')
    rutas = Rutas(cfg)

    paginas = {clave: pagina(clave, cfg, rutas) for clave in cfg['paginas']}
    comun = comunes(cfg, rutas)
    cat = catalogo()

    # La misma foto en dos páginas se cambia en cada una: avisarlo en el panel
    usos = {}
    for p in paginas.values():
        for c in p['campos']:
            if c['tipo'] == 'foto' and c['seccion'] != 'seo':
                usos.setdefault(c['valor'], set()).add(p['titulo'])
    for p in paginas.values():
        for c in p['campos']:
            otras = usos.get(c['valor'], set()) - {p['titulo']} if c['tipo'] == 'foto' and c['seccion'] != 'seo' else set()
            if otras:
                c['nota'] = 'Esta misma foto está también en: ' + ', '.join(sorted(otras)) + '. Cámbiala en las dos páginas.'
    for e in cat['especies']:
        rutas.activo(e['photoUrl'])
    destacadas = re.search(r'data-destacadas="([^"]*)"', leer(os.path.join(SITE, 'index.html'))).group(1).split(',')
    for c in cat['categorias']:
        paginas['catalogo']['campos'].append({
            'clave': 'categoria-' + c['key'], 'tipo': 'texto', 'nombre': f"Texto al elegir «{c['label']}»",
            'seccion': 'categorias', 'grupo': 'Textos de cada categoría', 'valor': c['descripcion']})
    rutas.activo('css/paginas-internas.css')

    trabajo = os.path.join(DIST, NOMBRE)
    shutil.rmtree(trabajo, ignore_errors=True)
    os.makedirs(DIST, exist_ok=True)
    shutil.copytree(TEMA, trabajo)

    for css in [a for a in rutas.archivos if a.endswith('.css')]:
        for u in re.findall(r'url\(\s*[\'"]?(?!https?:|data:|#)([^)\'"]+)', leer(os.path.join(SITE, css))):
            rutas.activo(os.path.normpath(os.path.join(os.path.dirname(css), u)))
    for rel in sorted(rutas.archivos):
        destino = os.path.join(trabajo, rel)
        os.makedirs(os.path.dirname(destino), exist_ok=True)
        if rel in AJUSTES_JS:
            t = leer(os.path.join(SITE, rel))
            for viejo, nuevo in AJUSTES_JS[rel]:
                if t.count(viejo) != 1:
                    salir(f'{rel}: ya no encuentro el texto que se ajusta para WordPress: {viejo}')
                t = t.replace(viejo, nuevo)
            with open(destino, 'w', encoding='utf-8') as fh:
                fh.write(t)
        else:
            shutil.copyfile(os.path.join(SITE, rel), destino)

    datos = os.path.join(trabajo, 'datos')
    os.makedirs(datos, exist_ok=True)

    def guardar(nombre, contenido):
        with open(os.path.join(datos, nombre + '.json'), 'w', encoding='utf-8') as fh:
            json.dump(contenido, fh, ensure_ascii=False, indent=1)

    for clave, p in paginas.items():
        guardar('pagina-' + clave, p)
    guardar('comunes', comun)
    guardar('catalogo', {'especies': cat['especies'], 'categorias': cat['categorias'], 'oficial': cat['oficial'],
                         'referencial': cat['referencial'], 'destacadas': [d.strip() for d in destacadas]})
    guardar('sitio', {
        'paginas': [{'clave': k, 'titulo': p['titulo'], 'carpeta': p['carpeta']} for k, p in paginas.items()],
        'redirecciones': redirecciones(rutas),
    })

    ruta_zip = os.path.join(DIST, NOMBRE + '.zip')
    if os.path.exists(ruta_zip):
        os.remove(ruta_zip)
    with zipfile.ZipFile(ruta_zip, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        for carpeta, subs, archivos in os.walk(trabajo):
            subs.sort()
            for a in sorted(archivos):
                completo = os.path.join(carpeta, a)
                z.write(completo, os.path.relpath(completo, DIST))
    if '--carpeta' not in sys.argv:
        shutil.rmtree(trabajo)

    for clave, p in paginas.items():
        tipos = [c['tipo'] for c in p['campos']]
        print(f"  {p['titulo']}: {len(tipos) - tipos.count('foto') - tipos.count('video')} textos, "
              f"{tipos.count('foto')} fotos, {tipos.count('video')} videos")
    print(f"  Encabezado y pie: {len(comun['campos'])} campos · Catálogo: {len(cat['especies'])} plantas")
    for f in sorted(rutas.faltan):
        print('  AVISO: site/ menciona un archivo que no existe:', f)
    print(f'Listo: {os.path.relpath(ruta_zip, RAIZ)} ({os.path.getsize(ruta_zip) / 1e6:.1f} MB)')


if __name__ == '__main__':
    main()

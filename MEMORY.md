# TulBrand CMS — Notas de desarrollo

## Estilos nativos de Gutenberg en addons

Usar siempre `supports` nativos en lugar de paneles de estilos personalizados. Los controles de Color, Tipografía, Espaciado y Borde los genera Gutenberg automáticamente en la pestaña **Styles**.

### PHP — `register_block_type` supports

```php
register_block_type('tulbrand/mi-bloque', array(
    'render_callback' => array($this, 'render_block'),
    'supports' => array(
        'html'     => false,
        'color'    => array(
            'text'       => true,
            'background' => true,
            'link'       => true,
            'gradients'  => false,
        ),
        'typography' => array(
            'fontSize'       => true,
            'lineHeight'     => true,
            'fontFamily'     => true,
            'fontWeight'     => true,
            'fontStyle'      => true,
            'letterSpacing'  => true,
            'textTransform'  => true,
            'textDecoration' => true,
            // Aliases para WP < 6.2:
            '__experimentalFontFamily'     => true,
            '__experimentalFontWeight'     => true,
            '__experimentalFontStyle'      => true,
            '__experimentalLetterSpacing'  => true,
            '__experimentalTextTransform'  => true,
            '__experimentalTextDecoration' => true,
        ),
        'spacing' => array(
            'margin'  => true,
            'padding' => true,
        ),
        // Registrar ambos por compatibilidad de versión WP:
        '__experimentalBorder' => array(
            'radius' => true,
            'width'  => true,
            'color'  => true,
            'style'  => true,
        ),
        'border' => array(
            'radius' => true,
            'width'  => true,
            'color'  => true,
            'style'  => true,
        ),
    ),
    'attributes' => array( /* solo atributos propios aquí */ ),
));
```

### PHP — render_block: fusionar estilos nativos con custom

Usar siempre `get_block_wrapper_attributes()` — fusiona clases/estilos generados por Gutenberg con los propios:

```php
public function render_block($attrs) {
    // Solo inyectar CSS vars propias — color/tipografía/espaciado los maneja WP
    $custom_style = '--mi-var: ' . esc_attr($valor) . ';';

    $wrapper_attrs = get_block_wrapper_attributes(array(
        'class'           => 'mi-wrapper mi-clase',
        'data-mi-config'  => wp_json_encode($config),
        'style'           => $custom_style,
    ));

    return '<div ' . $wrapper_attrs . '>' . $inner . '</div>';
}
```

### JS — registerBlockType supports (debe ser idéntico al PHP)

```js
registerBlockType('tulbrand/mi-bloque', {
    supports: {
        html:  false,
        color: { text: true, background: true, link: true, gradients: false },
        typography: {
            fontSize: true, lineHeight: true,
            fontFamily: true, fontWeight: true, fontStyle: true,
            letterSpacing: true, textTransform: true, textDecoration: true,
            __experimentalFontFamily: true, __experimentalFontWeight: true,
            __experimentalFontStyle: true, __experimentalLetterSpacing: true,
            __experimentalTextTransform: true, __experimentalTextDecoration: true,
        },
        spacing: { margin: true, padding: true },
        border: { radius: true, width: true, color: true, style: true },
        __experimentalBorder: { radius: true, width: true, color: true, style: true },
    },
    attributes: { /* solo attrs propios */ },
    edit: function(props) {
        // InspectorControls → solo pestaña Settings (configuración del bloque)
        // La pestaña Styles la genera automáticamente el supports declarado arriba
        return el(Fragment, null,
            el(InspectorControls, null, /* paneles de configuración */),
            /* preview del bloque */
        );
    },
    save: function() { return null; }, // render server-side en PHP
});
```

### CSS — solo estilos estructurales en el frontend

No poner colores, tipografía, padding ni bordes decorativos en el CSS del addon — esos los inyecta Gutenberg:

```css
.mi-wrapper {
    position: relative;
    overflow: hidden;
    /* color, fondo, tipografía, espaciado, borde → los gestiona Gutenberg */
}

.mi-texto {
    color: inherit; /* hereda el color del control nativo de Gutenberg */
}

.mi-link {
    color: inherit;
    text-decoration: none;
}
```

### Reglas clave

1. `supports` debe declararse **tanto en PHP como en JS** — deben coincidir exactamente.
2. Nunca usar `group: 'styles'` en `InspectorControls` — solo funciona en WP 6.2+ y genera confusión.
3. Nunca agregar atributos custom para estilos decorativos (`itemColor`, `itemPadding`, etc.).
4. `get_block_wrapper_attributes()` es obligatorio en `render_block()` — es el puente entre PHP y los estilos nativos.
5. CSS vars para lógica propia del bloque (ej. velocidad de animación) están bien; CSS vars para colores/fuentes no.

---

## Preview en el editor — canvas iframe (WP 6.3+)

En WP 6.3+, el canvas de Gutenberg es un **iframe separado**. Los estilos enqueued via `wp_enqueue_scripts` o `enqueue_block_editor_assets` solo llegan al frame exterior (admin), **no al canvas**.

### Hook correcto para CSS visible en el preview

Usar `enqueue_block_assets` — WordPress lo inyecta dentro del iframe del canvas Y también en el frontend:

```php
private function __construct() {
    add_action('init',                        array($this, 'register_block'));
    add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor_assets')); // solo JS + CSS del editor
    add_action('enqueue_block_assets',        array($this, 'enqueue_block_assets'));  // CSS canvas + frontend
}

// Solo JS del bloque (registerBlockType) y CSS de controles del editor
public function enqueue_editor_assets() {
    wp_enqueue_script('mi-bloque-editor', TULBRAND_PLUGIN_URL . 'assets/mi-bloque-editor.js', [...], TULBRAND_VERSION, true);
    wp_enqueue_style('mi-bloque-editor',  TULBRAND_PLUGIN_URL . 'assets/mi-bloque-editor.css', [], TULBRAND_VERSION);
}

// CSS que debe verse en el canvas del editor Y en el frontend (ej: Font Awesome, estilos del bloque)
public function enqueue_block_assets() {
    wp_enqueue_style('font-awesome',        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', [], '6.5.1');
    wp_enqueue_style('mi-bloque-frontend',  TULBRAND_PLUGIN_URL . 'assets/mi-bloque-frontend.css', [], TULBRAND_VERSION);
}
```

**Regla:** `enqueue_block_assets` → visual (frontend + canvas). `enqueue_block_editor_assets` → lógica del editor (JS + paneles).

### SVG inline en el preview para que el color nativo aplique

Para SVGs en el editor preview, usar `useState` + `useEffect` + `dangerouslySetInnerHTML`:

```js
var useState  = wp.element.useState;
var useEffect = wp.element.useEffect;

// En la función edit():
var svgState    = useState({ id: 0, html: '' });
var svgCache    = svgState[0];
var setSvgCache = svgState[1];

useEffect(function() {
    if (attrs.iconType !== 'svg' || !attrs.svgUrl) {
        setSvgCache({ id: 0, html: '' });
        return;
    }
    if (attrs.svgId === svgCache.id && svgCache.html) return; // ya cargado

    window.fetch(attrs.svgUrl)
        .then(function(r) { return r.text(); })
        .then(function(text) {
            var html = text
                .replace(/<\?xml[^>]*\?>/gi, '')
                .replace(/<!DOCTYPE[^>]*>/gi, '')
                .replace(/<script[\s\S]*?<\/script>/gi, '');
            setSvgCache({ id: attrs.svgId, html: html });
        });
}, [attrs.svgId, attrs.svgUrl, attrs.iconType]);

// En el preview:
var iconNode = svgCache.html
    ? el('span', {
        className: 'tbl-icon-svg-inline',
        dangerouslySetInnerHTML: { __html: svgCache.html },
        style: { display: 'block', width: attrs.iconSize + 'px', height: attrs.iconSize + 'px' },
      })
    : el('img', { src: attrs.svgUrl, style: { width: attrs.iconSize + 'px', height: attrs.iconSize + 'px' }, alt: '' });
```

CSS (en el editor CSS):
```css
.tbl-icon-svg-inline svg {
    width: 100%;
    height: 100%;
    fill: currentColor; /* hereda color nativo de Gutenberg */
    display: block;
}
```

Esto replica el PHP `render_block` en el editor, incluyendo la respuesta al color nativo.

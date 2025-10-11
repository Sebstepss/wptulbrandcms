# TulBrand CMS

Plugin de WordPress que personaliza completamente el panel de administración eliminando todas las referencias a WordPress y aplicando tu propia marca.

## Características

- ✨ Elimina todas las referencias a "WordPress" en el panel de administración
- 🎨 Personalización completa de colores (primario y secundario)
- 🖼️ Logos personalizados para login y admin bar
- 🚫 Elimina widgets del dashboard que mencionan WordPress
- 📝 Footer personalizado en el panel de administración
- 🎯 Página de login con diseño moderno y personalizable
- 🔄 Redirección automática del dashboard a la página que elijas
- 🎭 Iconos modernos con Heroicons (reemplaza Dashicons)
- ⚙️ Panel de configuración intuitivo

## Instalación

1. Sube la carpeta `tulbrandcms` al directorio `/wp-content/plugins/`
2. Activa el plugin desde el menú 'Plugins' en WordPress
3. Ve a 'Ajustes' > 'TulBrand CMS' para configurar el plugin

## Configuración

Después de activar el plugin, encontrarás las opciones de configuración en:
**Panel de Administración > Ajustes > TulBrand CMS**

### Opciones disponibles:

1. **Color Primario**: Define el color principal de la interfaz del admin
2. **Color Secundario**: Define el color secundario (usado en hover y estados activos)
3. **Logo de Login**: URL de la imagen que aparecerá en la página de login (recomendado: 320x80px)
4. **Logo del Admin Bar**: URL de la imagen pequeña para el admin bar (recomendado: 20x20px)
5. **Texto del Footer**: Texto personalizado que aparecerá en el footer del admin
6. **Redirección del Dashboard**: Selecciona a qué página redirigir cuando accedas a wp-admin (Páginas, Entradas, Medios, Usuarios, Plugins o Ajustes)

## Cambios que realiza el plugin

### Textos reemplazados:
- "WordPress" → "TulBrand CMS"
- "Thank you for creating with WordPress" → "Gracias por usar TulBrand CMS"
- "Powered by WordPress" → "Powered by TulBrand CMS"

### Elementos eliminados:
- Logo de WordPress en el admin bar
- Widget "WordPress Events and News"
- Widget "Site Health Status"
- Menciones de WordPress en el footer
- Versión de WordPress en el footer

### Elementos personalizados:
- Colores del admin bar
- Colores de botones primarios
- Colores del menú lateral
- Página de login con diseño moderno
- Widget de bienvenida personalizado
- Redirección automática del dashboard a tu página preferida
- Iconos modernos con Heroicons en todo el admin

## Personalización de logos

### Logo de Login
- **Tamaño recomendado**: 320x80 píxeles
- **Formato**: PNG, SVG, JPG
- **Ubicación por defecto**: `/wp-content/plugins/tulbrandcms/assets/logo.svg`

### Logo del Admin Bar
- **Tamaño recomendado**: 20x20 píxeles
- **Formato**: PNG, SVG, JPG
- **Ubicación por defecto**: `/wp-content/plugins/tulbrandcms/assets/logo-admin.svg`

## Estructura de archivos

```
tulbrandcms/
├── tulbrandcms.php          # Archivo principal del plugin
├── README.md                # Este archivo
├── index.php               # Archivo de seguridad
└── assets/
    ├── admin-style.css      # Estilos del panel de administración
    ├── login-style.css      # Estilos de la página de login
    ├── heroicons.css        # Estilos para Heroicons
    ├── heroicons.js         # Script para reemplazar iconos
    ├── logo.svg            # Logo para la página de login
    └── logo-admin.svg      # Logo para el admin bar
```

## Uso de logos personalizados

### Opción 1: Reemplazar archivos (recomendado)
Reemplaza los archivos `logo.svg` y `logo-admin.svg` en la carpeta `assets/` con tus propios logos.

### Opción 2: URLs personalizadas
En la página de configuración, ingresa las URLs completas de tus logos alojados en cualquier ubicación.

### Opción 3: Usar la biblioteca de medios
1. Sube tus logos a la biblioteca de medios de WordPress
2. Copia la URL del archivo
3. Pégala en la configuración del plugin

## Soporte de navegadores

- Chrome (últimas 2 versiones)
- Firefox (últimas 2 versiones)
- Safari (últimas 2 versiones)
- Edge (últimas 2 versiones)

## Requisitos

- WordPress 5.0 o superior
- PHP 7.0 o superior

## Preguntas frecuentes

### ¿El plugin afecta el frontend del sitio?
No, solo modifica el panel de administración y la página de login.

### ¿Puedo volver a la apariencia original?
Sí, simplemente desactiva el plugin y WordPress volverá a su apariencia normal.

### ¿Es compatible con otros plugins?
Sí, este plugin es compatible con la mayoría de plugins de WordPress ya que solo modifica la apariencia del admin.

### ¿Puedo usar mis propios colores?
Sí, en la página de configuración puedes elegir tus colores primario y secundario usando un selector de color.

### ¿Qué son Heroicons?
Heroicons es una biblioteca moderna de iconos SVG creada por los desarrolladores de Tailwind CSS. El plugin reemplaza automáticamente los iconos Dashicons de WordPress por estos iconos más modernos y elegantes.

## Changelog

### 1.0.0
- Versión inicial
- Eliminación de referencias a WordPress
- Personalización de colores
- Logos personalizables
- Redirección del dashboard personalizable
- Integración de Heroicons (iconos modernos)
- Panel de configuración

## Licencia

GPL v2 o posterior

## Créditos

Desarrollado por TulBrand

## Soporte

Para reportar bugs o solicitar nuevas características, contacta al desarrollador.

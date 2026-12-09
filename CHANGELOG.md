# Changelog

## 0.0.8

- El CAPTCHA de Google espera al token antes de enviar el formulario y conserva la alternativa local. La verificación comprueba la acción, el dominio y la puntuación. Los orígenes externos se habilitan con consentimiento vigente.

## 0.0.7

- La pestaña Privacidad utiliza las tarjetas, los pesos tipográficos y los campos de los pasos anteriores. En escritorio el plazo se alinea con cada tratamiento y en móvil queda debajo de su descripción.

## 0.0.6

- El asistente recupera la base aprovisionada y guarda en el servidor un borrador cifrado de las cuatro pestañas de configuración. Se puede consultar el progreso y reintentar un aprovisionamiento interrumpido.
- Privacidad propone los tratamientos de seguridad, contacto y operaciones con plazos editables de 30, 90 y 30 días. El asistente pide la contraseña al finalizar y enlaza los campos pendientes.

## 0.0.5

- El código de instalación permite recuperar una sesión interrumpida hasta completar el asistente. Al crear la cuenta administradora se retira el código.

- La migración de consentimientos declara las fechas de registro, revocación y caducidad como `DATETIME` para que MariaDB pueda crear la tabla con el modo estricto y los valores implícitos de `TIMESTAMP` activados.

## 0.0.4

- El asistente conserva el `SESSION_DRIVER` del proyecto al migrar. Las instalaciones nuevas preparadas con `cms:setup` utilizan sesiones de archivo.

## 0.0.3

- `appearance.html_class` escribe clases HTML del tema en secciones, columnas y bloques. Distinto de `appearance.classes` (presets tipados). Allowlist opcional en `cms.blocks.html_classes`. [Clases CSS del tema](docs/HOW_TO_THEME_HTML_CLASSES.md)

## 0.0.2

- `cms:setup --resolve-packages` devuelve la composición inicial a partir de las listas de paquetes que instala Composer. Valida sus tipos y elige los temas activos según el orden solicitado.

## 0.0.1

- Editor Rich Text compartido para bloques y campos traducibles de páginas Blade. El catálogo MCP expone los campos de cada plantilla. Véase [Páginas Blade](docs/EXTENSIONS.md#páginas-blade).
- `rich_text` identifica el bloque de texto enriquecido del constructor. [Composición](docs/EXTENSIONS.md#composición-y-payload-de-bloques)
- El catálogo MCP ofrece presets y edición por ID en colecciones que declara el esquema. [Autoría de bloques](docs/EXTENSIONS.md#composición-y-payload-de-bloques)
- La navegación pública compartida renderiza menús anidados y conserva el contexto de idioma y mercado.
- La gestión de idiomas y mercados conserva el código canónico de los idiomas con traducciones legales incluidas, como `zh-CN`.

- Tags independientes por paquete para la distribución con Composer.

- La vista previa editorial aísla la sesión y usa los recursos públicos compilados.

- Fuente de desarrollo y publicación independiente.
- Admin predeterminado y 28 bloques generales integrados en core.
- Integración de aplicaciones Laravel limpias mediante `cms:setup`.
- Aplicación de pruebas basada en Laravel oficial, fixtures públicos y calidad propia.
- Ciclos independientes de Core, módulos y temas.

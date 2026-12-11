# Arquitectura y Fuentes de Verdad: `flacso-uruguay-plugin`

## 1. Responsabilidad Principal
`flacso-uruguay-plugin` actúa como la frontera explícita entre WordPress, los paneles administrativos de WordPress, la web pública y los servicios de tracking.

## 2. Fuentes de Verdad Asignadas
- **Contenido Público y Publicación de WordPress**: `OfertaAcademica` y `Seminario` como raíces separadas, Novedades y Configuración de Portada (`main-page`).
- **Temporalidad académica**: `OfertaAcademica → Cohorte` y `Seminario → EdicionSeminario`.
- **Contratos REST API**: exposición del modelo final para la web pública y las superficies autorizadas.
- **Tracking Centralizado**: API JavaScript única (`flacsoMetaTrackCustom`) encargada de sincronizar identificadores (`event_id`) entre Pixel, CAPI y GA4.

## 3. Lo que NO debe hacer este repositorio
- **NO almacenar postulaciones**. WordPress publica catálogo, apertura y destino transitorio; las postulaciones viven exclusivamente fuera del plugin.
- **NO definir estilos de diseño detallados o layout visual propio del tema**.

## 4. Comunicación e Integraciones
- **Hacia los paneles de WordPress**: Provee pantallas y operaciones según los permisos del recurso. Los contratos REST vigentes se verifican en sus controladores.
- **Hacia el Tema (`kadence-child-flacso`)**: Provee datos, estructuras semánticas, shortcodes y API de tracking JS.
- **Hacia Preinscripciones**: publica cohortes y ediciones abiertas; sus URLs apuntan exclusivamente a `https://preinscripciones.flacso.edu.uy`.

Ver [modelo académico final](modelo-academico-final.md) para campos, relaciones e invariantes.

Para puntos de entrada y pruebas, consultá la [guía técnica del plugin](desarrollo/plugin.md).

## Medición (GA4 y Meta)
- Plan completo entre sistemas: `ops/medicion/plan-de-medicion.md` (raíz del workspace, fuera del repo).
- Este plugin es la única API de tracking de WordPress: `flacsoMetaTrackCustom`, `ga4-events.js`, CAPI y GA4 Measurement Protocol en servidor. GA4 lo carga Rank Math (G-38FYG8W6BQ); Site Kit está desactivado. Los eventos automáticos de Meta están apagados (`autoConfig` en falso).
- Parámetros que envía: `offer_code` (slug de Mautic, de `flacso_tracking_offer_code()`), `offer_type`, `cta_placement`, `section`, `lead_type` y `form_type`.
- Eventos solo GA4 (sin Meta): `info_request_start` (primer cambio en un campo del formulario de consulta, una vez por carga; `offer_code`, `offer_type`, `form_type`) y `offer_scroll` (en páginas de oferta y seminario, al 50 % y 90 % de scroll, una vez cada uno; `percent_scrolled`, `offer_code`, `offer_type`). Ambos toman `offer_code`/`offer_type` del mismo `view_item` (`window.__flacsoOfferCtx`). `percent_scrolled` es un parámetro nuevo: registrarlo en GA4 si se quiere en informes.
- Dimensiones personalizadas registradas en GA4 (propiedad 363767035, ámbito Evento, 2026-12-11): `offer_code` (Oferta), `offer_type` (Tipo de oferta), `cta_placement` (Ubicación del CTA), `section` (Sección), `error_code` (Código de error), `lead_type` (Tipo de consulta), `form_type` (Tipo de formulario).
- Regla: un parámetro nuevo que se quiera ver en informes o leer por la Data API (`customEvent:<param>`) debe registrarse en GA4 → Administrar → Definiciones personalizadas (cuenta web@flacso.edu.uy, rol Editor). El registro no es retroactivo. No registrar identificadores únicos por evento (`event_id`, `flacso_event_id`).

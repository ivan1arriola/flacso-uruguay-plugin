# Dominio académico: recorrido visual por niveles

**Estado:** documentación para revisión; no modifica reglas ni datos.  
**Base inspeccionada:** `056ea41d0457a9dd2a0c6f314e00b8b9c13923cb` (8/12/2026).

El objetivo es entender qué información administra FLACSO Uruguay y cómo se relaciona, sin necesitar conocimientos de WordPress. Cada nivel añade detalle al anterior; no son modelos diferentes.

| Nivel | Documento | Pregunta que responde |
|---|---|---|
| 0 | [Panorama institucional](00-panorama.md) | ¿Qué administra el sistema? |
| 1 | [Organización de la formación](01-organizacion.md) | ¿Cómo se organizan programas, ofertas y seminarios? |
| 2 | [Relaciones y responsabilidades](02-relaciones.md) | ¿De quién dependen los registros y dónde se modifica cada dato? |
| 3 | [Entidades y atributos](03-entidades.md) | ¿Qué información contiene cada entidad? |
| 4 | [Reglas y comportamiento](04-reglas.md) | ¿Cómo se eligen las cursadas y cómo se decide qué publicar? |
| Anexo | [Seminarios integrados vigentes](05-seminarios-integrados.md) | ¿Qué complejidad se quiere retirar? |
| Propuesta | [Modelo objetivo para discusión](06-modelo-objetivo.md) | ¿Cómo podría evolucionar el dominio? |

**Lectura recomendada:** personal académico y comunicación: niveles 0–2; gestión académica: niveles 0–4; equipo técnico: todos, incluido el anexo y la propuesta.

## Convenciones

- Los diagramas de flujo de los primeros niveles privilegian la comprensión; los diagramas de clases UML (Mermaid) de los siguientes muestran asociaciones y multiplicidades.
- Una línea continua representa pertenencia o una relación directa; una línea discontinua en los mapas conceptuales representa una relación opcional, de consulta o integración. Los diagramas UML usan su propia notación.
- Multiplicidades: `1` exactamente uno; `0..1` opcional; `0..*` ninguno o varios.
- Los ejemplos son ilustrativos, no registros extraídos de producción.
- Los niveles 0–4 describen el modelo vigente, simplificado en los primeros niveles. La composición recursiva vigente se explica por separado; el modelo objetivo no es un contrato aprobado.

## Fuentes y mantenimiento

- [Guía visual previa](../guia-visual-modelo-academico.md), [modelo académico documentado](../modelo-academico-final.md), [planes de articulación](../planes-articulacion-academica.md), [API](../../API.md).
- [Repositorio académico](../../modules/oferta-academica/includes/class-academic-repositories.php), [catálogo](../../modules/oferta-academica/includes/class-academic-catalog.php), [equipo académico](../../modules/oferta-academica/includes/class-academic-team-editor.php).
- Si una modificación cambia una relación, una regla o el dueño de un dato, actualizar primero los niveles afectados. No duplicar aquí un contrato de API exhaustivo.
- Las divergencias entre documentación y código se señalan explícitamente; las validaciones efectivas en producción no fueron comprobadas en esta revisión.

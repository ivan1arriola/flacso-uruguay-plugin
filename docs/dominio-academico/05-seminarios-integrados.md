# Anexo — Seminarios integrados en el modelo vigente

[Inicio](README.md) · [Modelo objetivo](06-modelo-objetivo.md)

Esta capacidad está implementada actualmente. Se documenta aparte porque introduce una excepción que complica el modelo base y cuya retirada se está considerando.

## Composición académica

~~~mermaid
flowchart TB
    S["Seminario integrado"]
    S --> A["Seminario A"]
    S --> B["Seminario B"]
    A --> CA["Créditos A"]
    B --> CB["Créditos B"]
    CA --> T["Créditos derivados"]
    CB --> T
~~~

El vínculo estable se almacena en `componentes`. Los créditos se derivan recursivamente. Los componentes pueden tener a su vez componentes.

## Composición temporal

~~~mermaid
flowchart TB
    S["Seminario integrado"] --> A["Seminario A"]
    S --> B["Seminario B"]
    S --> E["Edición integrada"]
    A --> EA["Edición A"]
    B --> EB["Edición B"]
    E -.->|selección explícita| EA
    E -.->|selección explícita| EB
    EA --> D["Unión de docentes y encuentros"]
    EB --> D
~~~

`ediciones_componentes` selecciona las ediciones reales; no debe sustituirse por la edición vigente de cada componente. Se admite como máximo una edición por componente directo. La resolución y las protecciones de escritura se distribuyen en varias clases y filtros de metadatos.

## Preguntas para retirar la capacidad

| Pregunta | Criterio antes de migrar |
|---|---|
| ¿Qué integrados existen? | Inventario de registros y relaciones, incluidas ediciones históricas |
| ¿Qué datos se calculan? | Comparar créditos, horas, docentes, encuentros y fechas efectivas |
| ¿Qué significado institucional tienen? | Validar si representan una cursada única o una agrupación curricular |
| ¿Qué depende de sus identificadores? | Revisar URLs, consultas, precios y preinscripciones |
| ¿Cómo preservar el historial? | Plan de migración y reversión verificado |

Fuentes: [reglas vigentes](../seminarios-integrados.md) y [clase de composición](../../modules/seminarios/includes/class-seminario-integrado.php). No se propone borrar datos directamente.

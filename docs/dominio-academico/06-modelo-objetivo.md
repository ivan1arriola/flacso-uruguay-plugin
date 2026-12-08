# Propuesta — Simplificación del dominio académico

[Inicio](README.md) · [Modelo vigente: nivel 1](01-organizacion.md)

**Estado: propuesta para revisión, no implementada ni aprobada.** Se diferencia deliberadamente de los niveles anteriores. La intención es conservar la distinción estable/temporal y estudiar la unificación conceptual de la formación bajo Posgrado, sin seminarios integrados recursivos.

## P0 — Lenguaje común

~~~mermaid
flowchart TB
    P["Programa académico"] --> F["Posgrados"]
    F --> C["Formaciones con cohortes"]
    F --> S["Seminarios con ediciones"]
    C --> T["Cohorte"]
    S --> E["Edición"]
~~~

Se propone usar Posgrado como término común de negocio. La denominación definitiva de la formación con cohortes, el alcance institucional de Posgrado y el tratamiento de doctorados deben validarse.

## P1 — Relaciones candidatas

~~~mermaid
classDiagram
    direction TB
    class ProgramaAcademico
    class Posgrado {
        <<abstract>>
        nombre
        presentacion
        correo
    }
    class FormacionConCohortes {
        tipo
    }
    class Seminario
    class Cohorte
    class Edicion
    class TablaPrecio
    class Persona
    ProgramaAcademico "1" -- "0..*" Posgrado
    Posgrado <|-- FormacionConCohortes
    Posgrado <|-- Seminario
    FormacionConCohortes "1" -- "0..*" Cohorte
    Seminario "1" -- "0..*" Edicion
    Cohorte "0..*" --> "0..1" TablaPrecio
    Edicion "0..*" --> "0..1" TablaPrecio
    Edicion "0..*" -- "0..*" Persona : docentes
    FormacionConCohortes "0..*" -- "0..*" Seminario : incluye en su plan
~~~

La herencia del diagrama es una alternativa conceptual, no una exigencia de implementación; se puede comparar con composición mediante políticas de temporalidad. La relación curricular entre una formación y seminarios se conserva; no se introduce composición recursiva entre seminarios. Equipos y articulaciones se mantienen como conceptos del nivel 2, aunque no se dibujan aquí.

## P2 — Cursadas sin composición recursiva

~~~mermaid
flowchart LR
    S["Seminario"] --> E["Edición concreta"]
    E --> D["Docentes asignados"]
    E --> H["Encuentros propios"]
    E --> F["Fechas"]
    E --> T["Tabla de precios opcional"]
~~~

Cada edición concentra sus propios datos temporales. Una agrupación curricular no debe implicar la modificación transitiva de otros registros. Si existe una necesidad de agrupación comercial o curricular distinta, debe modelarse explícitamente después de identificar sus casos de uso.

## P3 — Operaciones desde distintos canales

~~~mermaid
flowchart TB
    W["Administración WordPress"] --> A["Casos de uso académicos"]
    R["API REST"] --> A
    C["WP-CLI"] --> A
    M["MCP externo"] --> R
    A --> D["Reglas e invariantes del dominio"]
    A --> P["Puerto de persistencia"]
    P --> WP["Adaptador WordPress"]
~~~

Este es un diagrama de comportamiento arquitectónico propuesto, no un diagrama de clases. Los canales no duplican validaciones. El MCP se comunica por un contrato autorizado, no directamente con tablas o metadatos.

## Decisiones pendientes de validación

- Glosario, tipos de Posgrado y nombre de la variante con cohortes.
- Herencia frente a composición; límites de agregados y repositorios.
- Representación de personas con varios roles, equipos y datos históricos.
- Migración de integrados y relaciones curriculares.
- Política única para selección, cancelación, publicación y apertura de preinscripciones.
- Representación de precios textuales y monetarios.
- Casos de uso reales y permisos antes de diseñar el contrato definitivo de aplicación.

No se asume que el nuevo modelo requiera fusionar CPT, cambiar URLs ni migrar la base de datos de forma inmediata.

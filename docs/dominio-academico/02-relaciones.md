# Nivel 2 — Relaciones y responsabilidades

[Anterior: nivel 1](01-organizacion.md) · [Inicio](README.md) · [Siguiente: nivel 3](03-entidades.md)

## Núcleo académico: cantidades y pertenencia

~~~mermaid
classDiagram
    direction TB
    class ProgramaAcademico
    class OfertaAcademica
    class Seminario
    class Cohorte
    class Edicion
    class TablaPrecio
    class InclusionSeminario
    ProgramaAcademico "1" -- "0..*" OfertaAcademica : agrupa
    ProgramaAcademico "1" -- "0..*" Seminario : agrupa
    OfertaAcademica "1" -- "0..*" Cohorte : tiene
    Seminario "1" -- "0..*" Edicion : tiene
    OfertaAcademica "1" -- "0..*" InclusionSeminario : contiene
    Seminario "1" -- "0..*" InclusionSeminario : participa
    Cohorte "0..*" --> "0..1" TablaPrecio : usa
    Edicion "0..*" --> "0..1" TablaPrecio : usa
~~~

Cada cohorte tiene una única oferta padre y cada edición un único seminario padre. La tabla es reutilizable y no es propiedad exclusiva de una sola cursada. Inclusión de seminario representa una asociación conceptual con orden, carácter y créditos reconocidos; no es un CPT independiente.

La pertenencia a un programa es la regla documentada; la cobertura de validaciones y datos existentes requiere comprobación. El repositorio también conserva `oferta_academica_id` en seminarios; su coexistencia con `seminarios[]` debe reconciliarse antes de cualquier migración.

## Personas y equipos

~~~mermaid
flowchart LR
    P["Persona institucional"] --> D["Rol docente"]
    P --> A["Rol administrativo"]
    PR["Programa"] --> CO["Coordinación"]
    O["Oferta"] --> EQ["Equipo académico estable"]
    C["Cohorte"] --> EC["Equipos de la cursada"]
    E["Edición"] --> ED["Docentes de la edición"]
    CO -.-> P
    EQ -.-> P
    EC -.-> P
    ED -.-> D
~~~

La ficha de la persona puede reutilizarse. Su rol en un equipo o cursada no debe confundirse con su identidad. La persistencia de personas admite más de un rol; el modelo PHP independiente tiene subclases separadas, diferencia a resolver. Algunas referencias de coordinación históricas pueden ser textuales.

## Articulación entre ofertas

~~~mermaid
flowchart LR
    A["Plan de articulación"] --> C1["Ciclo 1: etapa"]
    A --> C2["Ciclo 2: etapa"]
    A --> C3["Ciclo 3: etapa"]
    C1 -->|precedencia| C2
    C2 -->|precedencia| C3
    C1 -.-> O1["Oferta A"]
    C2 -.-> O2["Oferta B"]
    C3 -.-> O3["Oferta C"]
~~~

Un plan puede tener ramificaciones y convergencias. Cada etapa referencia una oferta existente y opcionalmente una mención. Es una representación editorial de trayectos, no una matrícula ni un mecanismo de autorización de estudiantes. Ver [reglas de articulación](../planes-articulacion-academica.md).

## Responsables de los datos

| Entidad | Es responsable de |
|---|---|
| Programa | Agrupación y coordinación institucional |
| Oferta | Identidad estable, plan, títulos, equipos estables |
| Cohorte | Número, calendario, modalidad, preinscripción |
| Seminario | Identidad, contenido, horas, créditos |
| Edición | Período, modalidad, docentes, encuentros y disponibilidad |
| Persona | Identidad, biografía y roles |
| Tabla de precios | Filas, columnas, monedas y notas de aranceles |
| Plan de articulación | Etapas, precedencias y textos de continuidad |

La asociación recursiva de seminarios vigente se incorpora en el [anexo específico](05-seminarios-integrados.md), no en el núcleo de esta vista.

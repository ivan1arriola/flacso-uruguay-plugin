# Nivel 0 — ¿Qué administra FLACSO?

[Inicio](README.md) · [Siguiente: nivel 1](01-organizacion.md)

FLACSO organiza su formación, informa a las personas interesadas y las dirige al sistema de preinscripciones. Para publicar una actividad hace falta saber qué se enseña, cuándo se dicta, quién participa y cuáles son sus condiciones.

~~~mermaid
flowchart TB
    F["FLACSO Uruguay"] --> A["Formación académica"]
    A --> C["Qué se estudia"]
    A --> T["Cuándo se cursa"]
    A --> P["Quiénes enseñan o coordinan"]
    A --> R["Cuánto cuesta"]
    A --> I["Cómo solicitar información o preinscribirse"]
~~~

## Los límites del dominio

~~~mermaid
flowchart LR
    A["Equipo académico"] --> D["Catálogo académico"]
    D --> W["Web y cartas de información"]
    D --> Q["Consultas de personas interesadas"]
    D --> X["Portal de preinscripciones"]
    Q --> M["Comunicaciones"]
~~~

El catálogo administra la información académica; las consultas y las postulaciones son procesos distintos. Una consulta no equivale a una preinscripción. Las postulaciones se gestionan en el portal externo, no en el catálogo.

**Ejemplo ilustrativo:** un equipo académico actualiza la fecha de una cursada; esa información se usa en la web y la carta. El portal externo recibe la preinscripción cuando corresponda.

En este nivel no es necesario distinguir tablas, clases ni sistemas técnicos.

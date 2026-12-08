# Nivel 4 — Reglas y comportamiento

[Anterior: nivel 3](03-entidades.md) · [Inicio](README.md) · [Anexo: seminarios integrados](05-seminarios-integrados.md)

## 4.1 Tres dimensiones diferentes

~~~mermaid
flowchart TB
    C["Cohorte o edición"]
    C --> A["Estado académico"]
    C --> P["Estado de publicación"]
    C --> I["Disponibilidad de preinscripción"]
    A --> A1["Planificada / en curso / finalizada / cancelada"]
    P --> P1["Borrador / pendiente / publicada / privada"]
    I --> I1["Abierta o cerrada; pueden existir conflictos"]
~~~

Una cursada puede estar publicada y tener preinscripciones cerradas. Publicar no implica abrir preinscripciones. El portal externo es la autoridad sobre la recepción de postulaciones.

~~~mermaid
stateDiagram-v2
    state "Planificada" as P
    state "En curso" as E
    state "Finalizada" as F
    state "Cancelada" as C
    [*] --> P
    P --> E
    E --> F
    P --> C
    E --> C
~~~

Este diagrama expresa el ciclo de vida habitual, **no** una máquina de estados cuya transición esté impuesta por el código vigente. Las correcciones retrospectivas, reaperturas y transiciones excepcionales quedan pendientes de definición.

## 4.2 ¿Qué cohorte muestra el catálogo?

~~~mermaid
flowchart TD
    A["Cohortes de la oferta"] --> B["Conservar las publicadas"]
    B --> C{"¿Hay alguna?"}
    C -->|No| N["Sin cohorte pública"]
    C -->|Sí| D["Ordenar por número descendente"]
    D --> E["Elegir la de mayor número"]
    E --> F["Web, carta y consultas"]
    E --> G{"¿Preinscripción abierta y URL válida?"}
    G -->|Sí| H["Disponible en el catálogo de preinscripciones"]
    G -->|No| I["No ofrecer una cohorte anterior como sustituta"]
~~~

Es la regla del catálogo operativo, incluso si la anterior está en curso. No coincide con el selector del dominio independiente ni con la documentación histórica que prioriza la cohorte en curso. La publicación de cohortes canceladas merece una decisión expresa: el selector por número no las excluye por sí solo.

## 4.3 ¿Qué edición de seminario es elegible?

~~~mermaid
flowchart TD
    A["Edición"] --> B{"¿Publicada?"}
    B -->|No| X["No elegible"]
    B -->|Sí| C{"Estado académico"}
    C -->|Planificada| D{"¿Inicio informado y no pasado?"}
    C -->|En curso| E{"¿Fin informado y no pasado?"}
    C -->|Finalizada o cancelada| X
    D -->|Sí| Y["Candidata a edición vigente"]
    E -->|Sí| Y
    D -->|No| X
    E -->|No| X
    Y --> Z["Selector de edición vigente"]
~~~

Este flujo reproduce la elegibilidad del catálogo, no todos los filtros de cada página ni las condiciones adicionales de registro. La preinscripción de seminarios se evalúa aparte.

## 4.4 Integridad de relaciones

~~~mermaid
flowchart TD
    A["Cambiar un registro"] --> B{"¿Padre válido?"}
    B -->|No| R["Rechazar"]
    B -->|Sí| C{"¿Fechas y numeración válidas?"}
    C -->|No| R
    C -->|Sí| D{"¿Referencias válidas?"}
    D -->|No| R
    D -->|Sí| E["Guardar cambios"]
~~~

Este es el control conceptual esperado para una escritura, no la garantía de que todos los mecanismos actuales lo ejecuten. Reglas documentadas: una cohorte requiere una oferta y número único por oferta; una edición requiere un seminario; el fin no debe preceder al inicio; la tabla referenciada debe existir; la tabla en uso no se elimina; una URL de preinscripción apunta al portal autorizado.

Las ediciones tienen además año y semestre en el código operativo. La unicidad concreta del período y los casos sin semestre se deben verificar con pruebas y datos antes de migrar.

## 4.5 Articulación: precedencia

~~~mermaid
flowchart TD
    A["Etapa de ciclo N"] --> B{"¿Destino existe y pertenece al ciclo N+1?"}
    B -->|No| R["Configuración inválida"]
    B -->|Sí| C{"¿Mención condicionante válida si se indicó?"}
    C -->|No| R
    C -->|Sí| D["Transición editorial válida"]
~~~

Las etapas superiores requieren una transición entrante, y no se admiten aristas duplicadas. Estas reglas no validan el historial académico de estudiantes.

Fuentes: [catálogo](../../modules/oferta-academica/includes/class-academic-catalog.php), [repositorio](../../modules/oferta-academica/includes/class-academic-repositories.php), [edición](../../modules/seminarios/includes/class-edicion.php), [articulaciones](../planes-articulacion-academica.md).

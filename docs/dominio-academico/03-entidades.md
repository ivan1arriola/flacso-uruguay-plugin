# Nivel 3 — Entidades, atributos y estructuras internas

[Anterior: nivel 2](02-relaciones.md) · [Inicio](README.md) · [Siguiente: nivel 4](04-reglas.md)

Diagramas UML conceptuales del contenido actual. Los atributos son grupos representativos del modelo operativo, no firmas PHP ni un inventario exhaustivo de metadatos. Las fechas pueden estar incompletas; la obligatoriedad de los campos depende de las reglas aplicables.

## 3.1 Formación con cohortes

~~~mermaid
classDiagram
    direction TB
    class ProgramaAcademico {
        nombre
        correo
        coordinacion
        orden
    }
    class OfertaAcademica {
        nombre
        tipo
        abreviacion
        correo_oferta
        presentacion
        composicion_academica
        carga_horaria
        creditos
        malla_curricular
        menciones
        orientaciones
        titulos_intermedios
    }
    class Cohorte {
        numero
        fecha_inicio
        precision_fecha_inicio
        fecha_fin
        estado
        modalidad
        modalidad_descripcion
        calendario_academico
        instancias_presenciales
        preinscripcion_habilitada
    }
    ProgramaAcademico "1" -- "0..*" OfertaAcademica
    OfertaAcademica "1" -- "0..*" Cohorte
~~~

La etiqueta de cohorte es derivada de su número entero (por ejemplo, 7 → Cohorte VII). El tipo de oferta actual admite doctorado, maestría, especialización, diplomado y diploma. El correo de la oferta puede contener varios destinatarios de notificaciones.

## 3.2 Seminarios y ediciones

~~~mermaid
classDiagram
    direction TB
    class Seminario {
        nombre
        presentacion
        objetivos
        composicion_academica
        forma_aprobacion
        carga_horaria
        creditos
        correo_seminario
        acreditaciones
    }
    class Edicion {
        anio
        semestre
        fecha_inicio
        fecha_fin
        estado
        modalidad
        es_gratuito
        preinscripcion_habilitada
        mostrar_en_formulario
        link_preinscripcion
    }
    class EncuentroSincronico {
        fecha
        hora_inicio
        hora_fin
        zona_horaria
    }
    class Persona {
        nombre
        apellido
        titulo
        cv
        roles
    }
    Seminario "1" -- "0..*" Edicion
    Edicion "1" *-- "0..*" EncuentroSincronico
    Edicion "0..*" -- "0..*" Persona : docentes
~~~

La relación con docentes y encuentros corresponde a la edición concreta. Los seminarios integrados son la excepción vigente: esos datos pueden ser derivados.

## 3.3 Precios

~~~mermaid
classDiagram
    direction TB
    class TablaPrecio {
        nombre
        tipo
        ambito
        nota
        nota_letra_chica
        mostrar_precios_dolares
    }
    class FilaPrecio {
        concepto
        detalle
        uyu
        usd
        extras
        destacada
    }
    class ColumnaPrecio {
        id
        titulo
    }
    TablaPrecio "1" *-- "0..*" FilaPrecio
    TablaPrecio "1" *-- "0..*" ColumnaPrecio : columnas adicionales
~~~

Las celdas de precios actuales se normalizan como texto; no son necesariamente importes numéricos. Una futura representación monetaria tipada debe preservar condiciones, texto libre y columnas adicionales. Las filas y columnas no son CPT independientes.

## 3.4 Equipos

~~~mermaid
classDiagram
    direction TB
    class EquipoAcademico {
        tipo
        nombre
        descripcion
        importancia
    }
    class Integrante {
        rol
        referencia_persona
        contacto
    }
    class Persona {
        nombre
        apellido
        cv
        roles
    }
    class OfertaAcademica
    class Cohorte
    OfertaAcademica "1" -- "0..*" EquipoAcademico : grupos estables
    Cohorte "1" -- "0..*" EquipoAcademico : grupos temporales
    EquipoAcademico "1" *-- "0..*" Integrante
    Integrante "0..*" --> "0..1" Persona
~~~

Las asociaciones con oferta y cohorte representan dos ámbitos alternativos de equipo, no que cada equipo deba pertenecer a ambos. El normalizador de equipos estables establece una coordinación por oferta, aunque aún no tenga integrantes, y limita el contacto designado. Los registros históricos pueden carecer de una referencia a persona.

## 3.5 Articulación

~~~mermaid
classDiagram
    direction TB
    class PlanArticulacion
    class Etapa {
        clave
        ciclo
        nombre
        mencion
        descripcion
        calendario_url
    }
    class Transicion {
        origen
        destino
        mencion_condicionante
    }
    class OfertaAcademica
    PlanArticulacion "1" *-- "0..*" Etapa
    PlanArticulacion "1" *-- "0..*" Transicion
    Transicion "0..*" --> "1" Etapa : origen
    Transicion "0..*" --> "1" Etapa : destino
    Etapa "0..*" --> "1" OfertaAcademica
~~~

Ver [repositorio académico](../../modules/oferta-academica/includes/class-academic-repositories.php), [esquema de precios](../../modules/oferta-academica/includes/class-tabla-precio-schema.php), [equipos](../../modules/oferta-academica/includes/class-academic-team-editor.php) y [articulaciones](../../modules/oferta-academica/includes/class-academic-articulations.php) para detalles de implementación.

# Nivel 1 — Cómo se organiza la formación

[Anterior: nivel 0](00-panorama.md) · [Inicio](README.md) · [Siguiente: nivel 2](02-relaciones.md)

## Del programa a la cursada

~~~mermaid
flowchart TB
    P["Programa académico"]
    P --> O["Oferta académica"]
    P --> S["Seminario"]
    O --> C["Cohorte"]
    S --> E["Edición"]
    O -.->|puede incluir| S
    C -.-> R["Tabla de precios"]
    E -.-> R
    E -.-> D["Personas docentes"]
~~~

En el modelo vigente, oferta académica y seminario son entidades diferentes. Una oferta puede ser un doctorado, maestría, especialización, diplomado o diploma. El seminario es una unidad académica que también puede dictarse de forma independiente. Los seminarios integrados se omiten de esta vista para facilitar la lectura; aparecen en el [anexo](05-seminarios-integrados.md).

## Información estable y temporal

~~~mermaid
flowchart TB
    subgraph EST["Información que permanece"]
        O["Oferta: nombre, plan, créditos"]
        S["Seminario: contenido, objetivos, horas"]
    end
    subgraph TEM["Información de cada realización"]
        C1["Cohorte I"]
        C2["Cohorte II"]
        E1["Edición 2026"]
        E2["Edición 2027"]
    end
    O --> C1
    O --> C2
    S --> E1
    S --> E2
~~~

Los números y años del diagrama son ejemplos. No hay que duplicar una oferta para abrir una cohorte nueva, ni crear un seminario nuevo cada vez que se dicta.

| Si cambia… | Se modifica… |
|---|---|
| El nombre, los objetivos o la malla de la carrera | Oferta |
| La fecha o modalidad de una cursada de carrera | Cohorte |
| El contenido académico de un seminario | Seminario |
| Sus docentes, encuentros o fechas de una realización | Edición |
| Sus condiciones económicas | Tabla de precios de la cursada |
| La biografía de una persona | Su ficha institucional |

Una oferta puede contener seminarios; esto no significa que la oferta sea un seminario integrado.

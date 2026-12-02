---
name: ssmf-business-context
description: >-
  Contexto de negocio de SSMF · SFS (fundición): empresas SS Metal Foundry y Steel Fused Solutions, pedidos de
  fundición PF y de modelo PM, órdenes de trabajo internas OTI y externas OTE, folios, hornos, coladas parciales,
  avance, calidad, roles, reglas objetivo del Plan v3 (fusiones multi-horno/multi-OT, franjas Verde/Naranja/Roja,
  checklist de 13 etapas, almacén de modelos, PDF/DWG/Excel) y vocabulario. Usar antes de tocar reglas de
  pedidos, OTs, hornos, folios, calidad o al redactar textos de interfaz.
version: 1.1.0
---

# SSMF — Contexto de negocio

## 1. Quiénes y qué

- **Dos empresas comparten el sistema y los catálogos:** **SSMF** (SS Metal Foundry) y **SFS** (Steel Fused Solutions). La empresa del **pedido** sale de su **orden de compra**; la empresa del usuario es informativa (no aísla datos).
- Producto: piezas de **fundición** (por peso, kg) y **modelos** (por piezas; pueden pesar 0).
- Usuarios: todos los departamentos operan su parte del flujo, con foco principal en **Dirección (CEO)** y **Producción**; **Calidad**, **Almacén**, **Ingeniería**, **Ventas/Compras** y **Maquinados** tienen compuertas o bandejas dedicadas.

## 2. Entidades y cadena actual (se amplía en Fase 3 del Plan v3)

```mermaid
flowchart LR
  OC[Orden de compra] --> P[Pedido / partida]
  P --> OT[Orden de trabajo]
  OT --> H[Horno]
  OT --> E[Historial de avance]
  OT --> Q[Inspección de calidad]
```

| Entidad | Tabla actual | Reglas vigentes hoy |
|---|---|---|
| Compra | `ordenes_compra` | Empresa, cliente, nº interno y exterior, fechas de compra y **compromiso**. |
| Pedido | `pedidos` | Tipo `fundicion` o `modelo`; pendientes en kg o piezas; datos de partida inmutables si cambia catálogo. |
| OT | `ordenes_trabajo` | `interna` (OTI) o `externa` (OTE); estado `en_proceso` o `terminado`; avance 0–100. |
| Horno | `hornos` | `disponible`, `en_proceso`, `mantenimiento`; capacidad kg; temperatura **manual**. |
| Historial / Calidad / Bitácora | `historial_ordenes_trabajo`, `inspecciones_calidad`, `bitacora_sistema` | Avances manuales, C/Si/Mn/P/S/porosidad/dictamen y auditoría sin secretos. |

## 3. Folios (no se inventan ni se reutilizan)

| Documento | Formato | Ejemplo |
|---|---|---|
| Pedido de fundición / modelo | `<EMPRESA>-PF-<AÑO>-<00000>` / `PM` | `SSMF-PF-2026-00001` |
| OT interna / externa | `<EMPRESA>-OTI-<AÑO>-<00000>` / `OTE` | `SFS-OTE-2026-00001` |

- Serie por **empresa + serie + año**, generada **solo** con `DocumentCode::next()` en transacción con bloqueo.
- Al cambiar la empresa de una compra sin OTs se regeneran folios; con OTs conserva empresa y cliente.

## 4. Reglas vigentes del backend actual (no romper mientras se migra)

1. **Una OT activa por pedido y por horno** (hasta activar fusiones multi-horno en Fase 3/5).
2. **Colada parcial:** peso de OT ≤ pendiente y ≤ capacidad del horno. Fundición exige modelo recibido; modelo trabaja por piezas.
3. **Terminar (100 %)** en transacción única descuenta pendiente, libera horno y evalúa cumplimiento contra fecha compromiso.
4. **Programación semanal** por año y semana ISO; la UI muestra **fechas lunes–domingo** (`Format::isoWeek`), nunca selectores de número de semana.
5. **Temperaturas manuales:** sin PLC ni espectrómetro; no inventar recomendaciones metalúrgicas ni certificaciones.
6. FKs restrictivas (trazabilidad); sin borrado de catálogos desde la UI.

## 5. Reglas objetivo del Plan v3 (se implementan desde Fase 3)

### 5.1 Nacimiento del pedido y ciclo de vida (13 etapas por checklist)
1. **Alta unificada (Ventas y Compras en un solo punto) con dos ramas según "¿Necesitan fabricar el modelo?":**
   - **Sí — Fabricar modelo (`sin_modelo`):** pide dibujo, medidas o bosquejo (archivo o texto; estricto con excepción auditada) → **Fabricación de modelo** → **Liberación por Calidad**. Si Calidad no libera, genera un **CAR (`<EMPRESA>-CAR-<AÑO>-<00000>`)** y regresa a Fabricación hasta ser atendido y liberado. Al liberarse pasa a **Hoja de proceso**.
   - **No — Modelo existente (`con_modelo`):** pide acreditación visual del modelo (foto/archivo; estricto con excepción auditada) → **Liberación por Calidad** (inspección; si rechaza genera CAR y pasa a Fabricación) → converge al mismo punto de **Hoja de proceso**.
2. **Checklist de 13 etapas** (con responsable, fecha y check):
   `Alta de pedido y requisitos` → `Fabricación de modelo` → `Resguardo de modelo` (Almacén) → `Liberación de modelo` (Calidad + CAR si rechaza) → `Hoja de proceso` (Ingeniería: alimentación, camisa, simulación, planos) → `Moldeo` → `Preparado` → `Vaciado` → `Desmoldeo / Corte` → `Acabados` → `Maquinado` *(opcional, pregunta explícita)* → `Inspección final / Liberación` (Calidad) → `Logística y Envío`.

### 5.2 Armador de Fusiones, Agenda y Piso
- **4 datos clave por partida/OT:** Material, Cantidad de piezas, Peso por pieza, Peso total.
- **Fusiones multi-horno y multi-OT:** una fusión puede combinar **1 o varios hornos** (ej. 1,000 kg + 500 kg para vaciar 1,400 kg) y juntar piezas de **distintas OTs del mismo material**.
- **Reparto multi-día y multi-semana:** las piezas no programadas/vaciadas **siguen visibles en el backlog** hasta saldarse por completo.
- **Moldeo y Vaciado por tachado independiente:** se van tachando piezas hechas y sumando al avance del pedido.
- **Validaciones:**
  - Exceder capacidad combinada de hornos → **bloqueo duro**.
  - Subcarga de horno y **"no moldear hoy lo que se vacía hoy"** → **advertencia con confirmación obligatoria y motivo** (auditada en `bitacora_sistema`, solo para urgencias).
- **Semáforo de franjas horarias en agenda semanal:** **Verde** (libre) · **Naranja** (proceso del día no tan tardado) · **Roja** (proceso muy tardado/pesado).

### 5.3 Almacén, Documentación y Reportes
- **Almacén de Modelos:** código interno, propietario, estado, **ubicación física detallada** (estante, repisa, zona y descripción libre) y logística/embarque.
- **Archivos adjuntos:** carga de **PDF y DWG** (planos, programas, simulaciones) en almacenamiento privado autenticado.
- **Exportación:** reportes en **PDF** (DomPDF) y **Excel `.xlsx`**.

## 6. Perfiles y roles

- **Vigentes hoy:** `administrador`, `supervisor`, `operador`, `calidad`, `consulta` (ver `ssmf-backend-laravel` §7).
- **Objetivo Plan v3 (Fase 3, exclusivos por proceso + `master`):**
  `master` (acceso total absoluto) · `direccion` (CEO, lectura total + dashboard ejecutivo) · `ventas` · `compras` · `almacen` · `ingenieria` · `produccion` · `calidad` · `maquinados`.

## 7. Estados de proceso vigentes (`estados_proceso` en `DatabaseSeeder`)

| Código | Nombre visible | Icono |
|---|---|---|
| `pendiente` | Por fundir / pendiente | `phase.pending` |
| `modelo_pendiente` | Modelo faltante | `phase.model_missing` |
| `moldeo` | Modelado / moldeo | `phase.molding` |
| `programado` | Programado | `phase.scheduled` |
| `fusion` | Fundición en proceso | `phase.melting` |
| `tratamiento_termico` | Tratamiento térmico | `phase.heat_treatment` |
| `maquinado` | Maquinado | `phase.machining` |
| `acabados` | Acabados | `phase.finishing` |
| `calidad` | Inspección de calidad | `phase.quality` |
| `terminado` | Terminado | `phase.done` |

## 8. Vocabulario y reglas de datos

- **Backlog:** pedidos pendientes · **Fusión / colada:** carga programada por día/franja en uno o más hornos · **Tachado:** marcado de piezas hechas en moldeo o vaciado · **Compromiso:** fecha entrega de la compra · **Dictamen:** aprobado / rechazado.
- Tono: español neutro, directo, unidades `kg`, `pzas`, `°C`, `%`.
- **No inventar:** sin datos ficticios de producción/calidad; importación inicial usa SSMF hasta confirmar; niveles "Nivel 1 … Nivel 5" hasta confirmar nombres.
- **KPIs:** ver definiciones en `ssmf-pattern-data-views` y cálculos agregados con `Format`.

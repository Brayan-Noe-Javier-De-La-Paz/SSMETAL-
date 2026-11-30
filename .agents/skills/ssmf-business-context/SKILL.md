---
name: ssmf-business-context
description: >-
  Contexto de negocio de SSMF · SFS (fundición): empresas SS Metal Foundry y Steel Fused Solutions, pedidos de
  fundición PF y de modelo PM, órdenes de trabajo internas OTI y externas OTE, folios, hornos, coladas parciales,
  avance, calidad, roles y vocabulario. Usar antes de tocar reglas de pedidos, OTs, hornos, folios, calidad o
  al redactar textos de interfaz.
version: 1.0.0
---

# SSMF — Contexto de negocio

## 1. Quiénes y qué

- **Dos empresas comparten el sistema y los catálogos:** **SSMF** (SS Metal Foundry) y **SFS** (Steel Fused Solutions). La empresa del **pedido** sale de su **orden de compra**; la empresa del usuario es informativa (no aísla datos).
- Producto: piezas de **fundición** (por peso, kg) y **modelos** (por piezas; pueden pesar 0).
- Usuarios principales: **Dirección (CEO)** y **producción**; calidad y administración usan menos, pero son importantes (ver `ssmf-responsive-design` para dispositivos).

## 2. Entidades y cadena de trabajo

```mermaid
flowchart LR
  OC[Orden de compra] --> P[Pedido / partida]
  P --> OT[Orden de trabajo]
  OT --> H[Horno]
  OT --> E[Historial de avance]
  OT --> Q[Inspección de calidad]
```

| Entidad | Tabla | Reglas clave |
|---|---|---|
| Compra | `ordenes_compra` | Empresa, cliente, nº interno y exterior, fecha de compra y **compromiso**. Una compra tiene varias partidas. |
| Pedido (partida) | `pedidos` | Tipo `fundicion` o `modelo`; pendientes en kg o piezas; material, peso, maquinado y cantidades son **datos de la partida** (no cambian si cambia el catálogo). |
| OT | `ordenes_trabajo` | Tipo `interna` (OTI) o `externa` (OTE); estado `en_proceso` o `terminado`; avance 0–100. |
| Horno | `hornos` | `disponible`, `en_proceso`, `mantenimiento`; capacidad en kg; temperatura **capturada a mano**. |
| Historial | `historial_ordenes_trabajo` | Fecha, usuario, fase, avance y observaciones por cada avance. |
| Calidad | `inspecciones_calidad` | C, Si, Mn, P, S, porosidad, dictamen `aprobado`/`rechazado`, responsable. Varias por OT. |
| Bitácora | `bitacora_sistema` | Acciones administrativas y operativas sin secretos. |

## 3. Folios (no se inventan ni se reutilizan)

| Documento | Formato | Ejemplo |
|---|---|---|
| Pedido de fundición | `<EMPRESA>-PF-<AÑO>-<00000>` | `SSMF-PF-2026-00001` |
| Pedido de modelo | `<EMPRESA>-PM-<AÑO>-<00000>` | `SFS-PM-2026-00001` |
| OT interna | `<EMPRESA>-OTI-<AÑO>-<00000>` | `SSMF-OTI-2026-00001` |
| OT externa | `<EMPRESA>-OTE-<AÑO>-<00000>` | `SFS-OTE-2026-00001` |

- Serie independiente por **empresa + serie + año**. Se generan **solo** con `DocumentCode::next()` dentro de transacción con bloqueo.
- Si cambia la empresa de una compra sin OTs, se **regeneran** los folios de sus pedidos. Con OTs, la compra conserva empresa y cliente.

## 4. Reglas de producción (no negociables)

1. **Una OT activa por pedido y por horno.**
2. **Colada parcial:** el peso de una OT ≤ pendiente del pedido **y** ≤ capacidad del horno.
3. **Pedido de fundición** exige horno disponible y **modelo recibido**. **Pedido de modelo** no usa horno y trabaja por piezas (1 a pendientes).
4. **Avanzar** es manual y solo **aumenta** (≤ 100). Cada avance deja historial (fecha, usuario, fase, observación).
5. **Terminar (100 %)** en **una sola transacción:** descuenta peso o piezas, libera el horno, fija `terminado_en` y evalúa cumplimiento contra la **fecha de compromiso** (sin fecha → sin evaluar).
6. Tras terminar, el pedido pasa a `pendiente` (si queda peso), o a `maquinado`/`acabados` (según el pedido), o `terminado` (modelos). **No** se declara listo para entrega automáticamente.
7. **Fases de fundición por avance:** < 30 Carga · < 70 Fusión · < 90 Afino · ≥ 90 Vaciado. Modelos: "Fabricación de modelo".
8. **Programación manual** por **año y semana ISO** (opcionales, juntos). La interfaz muestra **fechas** de lunes a domingo (`Format::isoWeek`), **nunca** grupos ni selectores de número de semana.
9. **Temperaturas manuales.** No hay sensores, PLC ni espectrómetro; el sistema **no** genera recomendaciones metalúrgicas ni inventa resultados de calidad o certificaciones.
10. Las FKs de negocio **restringen borrado** (trazabilidad). No hay borrado de catálogos desde la interfaz.

## 5. Estados de proceso del pedido (`estados_proceso`)

Orden (columna `posicion`) y nombre visible, tal como los siembra `DatabaseSeeder`:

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

El nombre visible sale de la base (`estados_proceso.nombre`); no lo dupliques en vistas. Para pintar el icono por código, agrega un mapa `código → clave de icono` en un solo lugar (`Labels` o `config`) cuando se construya el tablero.

## 6. Roles (resumen)

| Rol | Hace |
|---|---|
| `administrador` | Todo, incluidos usuarios |
| `supervisor` | Catálogos, pedidos, programación, OTs, hornos, calidad |
| `operador` | Consultar, crear y avanzar OTs |
| `calidad` | Consultar e inspeccionar |
| `consulta` | Solo leer |
| `direccion` *(propuesto)* | Solo leer todo; dashboard ejecutivo y reportes |

Detalle de permisos y métodos: `ssmf-backend-laravel` §7.

## 7. Vocabulario (usar siempre estos términos en la interfaz)

| Término | Significado / no confundir con |
|---|---|
| **Backlog** | Lista de pedidos pendientes |
| **Pedido / partida** | Línea de una orden de compra (≠ la compra) |
| **OT** | Orden de trabajo; **OTI** interna, **OTE** externa |
| **Colada** | Una fundición; una OT es una colada (o un trabajo de modelo) |
| **Horno A/B/C** | Equipo de fusión con capacidad en kg |
| **Modelo** | Patrón para moldear (pedido tipo PM); "modelo recibido" habilita fundir |
| **Pendiente** | Kg o piezas aún por fundir/hacer |
| **Compromiso** | Fecha de entrega comprometida de la compra |
| **Cumplimiento** | A tiempo / con retraso / sin evaluar frente al compromiso |
| **Dictamen** | Resultado de calidad: aprobado o rechazado |

Tono: español neutro, directo, verbos de acción ("Registrar avance", "Generar OT"). Sin tecnicismos ni inglés en pantalla. Unidades: `kg`, `pzas`, `°C`, `%`.

## 8. Qué NO inventar

- No generes datos de producción, calidad o certificaciones de ejemplo en la base real.
- No asumas la empresa de una partida importada (la importación inicial usa SSMF y debe confirmarse).
- No asignes semanas ni niveles de fundición automáticamente.
- Los niveles se llaman "Nivel 1 … Nivel 5" hasta que el cliente confirme nombres.

## 9. Indicadores para dashboards (definiciones)

| KPI | Cálculo |
|---|---|
| Kg pendientes | `SUM(pedidos.peso_por_fundir_kg)` de pedidos de fundición no terminados |
| OTs en proceso | `COUNT(ordenes_trabajo)` con `estado = 'en_proceso'` |
| Cumplimiento a tiempo | `terminado_a_tiempo = 1` / OTs terminadas **con** compromiso, en el periodo |
| Compromisos en riesgo | Compras con compromiso próximo y pendiente > 0 sin OT activa |
| Uso de hornos | Hornos `en_proceso` / hornos no en mantenimiento |
| Sin programar | Pedidos con año y semana vacíos |
| Modelos faltantes | Pedidos de fundición con `modelo_recibido = 0` |

Formato en pantalla con `Format::kg`, `percent`, `isoWeek`. Detalle de vistas en `ssmf-pattern-data-views`.

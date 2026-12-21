---
name: ssmf-business-context
description: >-
  Contexto de negocio de SSMF · SFS (fundición): empresas SS Metal Foundry y Steel Fused Solutions, pedidos de
  fundición PF y de modelo PM, órdenes de trabajo internas OTI y externas OTE, folios, hornos, coladas parciales,
  avance, calidad, roles, reglas objetivo del Plan v3 (fusiones multi-horno/multi-OT, franjas Verde/Naranja/Roja,
  checklist de 13 etapas, almacén de modelos, PDF/DWG/Excel) y vocabulario. Usar antes de tocar reglas de
  pedidos, OTs, hornos, folios, calidad o al redactar textos de interfaz.
version: 1.4.0
---

# SSMF — Contexto de negocio

## 1. Quiénes y qué

- **Dos empresas comparten el sistema y los catálogos:** **SSMF** (SS Metal Foundry) y **SFS** (Steel Fused Solutions). La empresa del **pedido** sale de su **orden de compra**; la empresa del usuario es informativa (no aísla datos).
- **Regla de vocabulario obligatoria en UI:** en la operación actual **se trabajan "pedidos"** (nunca mostrar textos de *"órdenes de trabajo"*, *"levantamiento de OT"* ni *"órdenes"* sueltas en la interfaz de usuario; solo usar *"Orden de compra interna (OCI)"* cuando se trate del documento comercial).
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

### 5.1 Nacimiento del pedido y flujo secuencial certificado (13 etapas por checklist)
1. **Orden de Compra Interna obligatoria y única globalmente:** Nada sube al Backlog sin OC Interna (llave de control; rechaza duplicados en todo el sistema). La OC Externa (cliente) sí puede repetirse entre distintos clientes. Al crear el pedido se genera automáticamente el **PDF de OC Interna** (con nivel de fundición incluido) en la columna **Archivos** del Backlog.
2. **Backlogs separados:** El Backlog separa **Fundición (piezas)** de **Modelos** y muestra tablas separadas por empresa (**SS Metal Foundry** y **Steel Fused Solutions**), unificándose al llegar a Planeación.
3. **Flujo secuencial estricto sin excepciones y separado por vista:**
   - **En `Flujo de modelos` (`/modelos/flujo`):**
     - **Sin modelo (`sin_modelo`):** **Acreditación de Dibujo** (si no existe, se turna a Ingeniería en `/ingenieria`; regla: sin dibujo no se fabrica modelo) → **Fabricación de modelo** → envío a **Validación de Ingeniería (`/ingenieria/validacion`)**.
     - **Con modelo del cliente (`con_modelo`):** **Foto física de acreditación** → envío a **Validación de Ingeniería (`/ingenieria/validacion`)**.
     - Cuando una orden está en turno de Ingeniería o Calidad, `/modelos/flujo` solo muestra el estado y enlaza a la vista correspondiente (nunca permite ejecutar acciones de otro departamento).
   - **Doble validación secuencial obligatoria (Ingeniería → Calidad):**
     - **Todos los pedidos** pasan primero por **1ª Validación de Ingeniería** en `/ingenieria/validacion` y al aprobarse pasan automáticamente a **2ª Validación de Calidad** en `/calidad`.
     - **Proyecto nuevo o prototipo (`es_proyecto_nuevo = true`):** además exige adjuntar obligatoriamente el **Dibujo de modelo** (`dibujo_modelo`, con contracción y sobrematerial) antes de aprobar la 1ª validación.
   - **En `Validación de Ingeniería` (`/ingenieria/validacion`, `engineering.validation`):** apartado dedicado donde Ingeniería revisa planos, contracción, ángulos y cajas, confirma sus 3 puntos técnicos y envía el modelo a `Control de calidad`.
   - **En `Control de calidad` (`/calidad`, `quality.center`):** único lugar para dictaminar la **2ª validación y liberación definitiva de modelo** tras la 1ª validación de Ingeniería. Si rechaza, abre **CAR** con origen atómico `fabricacion_interna`, `dano_almacen` o `dano_cliente`, o **SCAR** de proveedor externo obligatorio (reiniciando la 1ª validación de Ingeniería), y regresa a corrección en `/modelos/flujo` en ciclo hasta liberar.
   - **En `Hoja de proceso` (`/ingenieria`):** único lugar donde Ingeniería atiende levantamientos de dibujo (`estado=drawing`) y carga/aprueba la **Hoja de Proceso**.
   - **Almacén de Modelos** está desacoplado del flujo principal y opera únicamente como catálogo e inventario físico aparte (`/almacen/modelos`).
   - **Candado de Planeación:** Ningún pedido de fundición puede programarse (semana, fusión ni OT) hasta que Ingeniería apruebe su **Hoja de Proceso**.
4. **Separación por material en Planeación:** Las cargas de fusión se separan en **Hierro gris** (`hierro_gris`) y **Acero** (`acero`), sin importar la aleación específica dentro de cada familia.
5. **Checklist de 13 etapas** (con responsable, fecha y check):
   `Alta de pedido y requisitos` → `Fabricación de modelo` → `Resguardo de modelo` (omitido al desacoplar Almacén) → `Liberación de modelo` (Calidad + CAR/SCAR si rechaza) → `Hoja de proceso` (Ingeniería: alimentación, camisa, simulación, planos) → `Moldeo` → `Preparado` → `Vaciado` → `Desmoldeo / Corte` → `Acabados` → `Maquinado` *(opcional, pregunta explícita)* → `Inspección final / Liberación` (Calidad) → `Logística y Envío`.

### 5.2 Armador de Fusiones, Agenda y Piso
- **4 datos clave por partida/OT:** Material, Cantidad de piezas, Peso por pieza, Peso total.
- **Fusiones multi-horno y multi-OT:** una fusión puede combinar **1 o varios hornos** (ej. 1,000 kg + 500 kg para vaciar 1,400 kg) y juntar piezas de **distintas OTs del mismo material**.
- **Reparto multi-día y multi-semana:** las piezas no programadas/vaciadas **siguen visibles en el backlog** hasta saldarse por completo.
- **Moldeo y Vaciado por tachado independiente:** se van tachando piezas hechas y sumando al avance del pedido.
- **Validaciones:**
  - Exceder capacidad combinada de hornos → **bloqueo duro**.
  - Subcarga de horno y **"no moldear hoy lo que se vacía hoy"** → **advertencia con confirmación obligatoria y motivo** (auditada en `bitacora_sistema`, solo para urgencias).
- **Semáforo de franjas horarias en agenda semanal:** **Verde** (libre) · **Naranja** (proceso del día no tan tardado) · **Roja** (proceso muy tardado/pesado).

### 5.3 Almacén, Documentación, Confidencialidad y Reportes
- **Clientes y carga masiva:** alta sin `Uso de CFDI` (se conserva RFC y Constancia Fiscal trimestral); plantillas e importación masiva `.xlsx` para **Clientes**, **Materiales** y **Productos**.
- **Confidencialidad financiera y notificaciones:** condiciones/montos de pago (`canViewFinancials()`) son exclusivos de **Ventas / Dirección / Master**, no aparecen en el PDF de OC Interna y generan un **PDF separado para Finanzas** (`/exportar/pdf/finanzas/{order}`). Los recordatorios de pago y de Constancia Fiscal (`foundry:internal-reminders`) son **100 % internos**; prohibido enviar notificaciones automáticas al cliente.
- **Almacén de Modelos:** código interno, propietario, estado, **ubicación física detallada** (estante, repisa, zona y descripción libre) y logística/embarque.
- **Archivos adjuntos:** carga de **PDF y DWG** (planos, dibujo de modelo, programas, simulaciones) en almacenamiento privado autenticado.
- **Exportación y cierre:** reportes en **PDF** (DomPDF, incluyendo **Expediente Completo de Trazabilidad** en `/exportar/pdf/expediente/{order}`) y **Excel `.xlsx`**.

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
- Tono: español neutro y directo de planta, unidades `kg`, `pzas`, `°C`, `%`. Sin jerga interna en la interfaz como "Compuerta 1/2" ni "G1", y sin paréntesis innecesarios en títulos, botones o etiquetas.
- **No inventar:** sin datos ficticios de producción/calidad; importación inicial usa SSMF hasta confirmar; niveles "Nivel 1 … Nivel 5" hasta confirmar nombres.
- **KPIs:** ver definiciones en `ssmf-pattern-data-views` y cálculos agregados con `Format`.

## Añadidos para cubrir huecos
- Usa un solo término por concepto en código, interfaz y reportes.
- Si falta una regla de negocio (quién aprueba, si una etapa se puede revertir, qué pasa con un rechazo), pregunta; no la inventes.
- Documenta los casos excepcionales: cancelación, retrabajo, colada parcial y reasignación de horno.

# AGENTS.md — SSMF · SFS (Control de producción)

Instrucciones para **cualquier agente de IA** (o persona) que toque este repositorio.

## Antes de escribir una sola línea

1. Lee [`.agents/skills/ssmf-master/SKILL.md`](.agents/skills/ssmf-master/SKILL.md). Es la skill de arranque y contiene el índice de todas las demás.
2. Lee la skill que corresponda a tu tarea (la tabla "Qué skill leer" del índice).
3. Aplica el patrón al 100 %. Si una skill y tu intuición chocan, gana la skill.

## Las 6 reglas que nunca se rompen

| # | Regla | Detalle |
|---|---|---|
| 1 | **Modular** | Un archivo = una responsabilidad. Una función = una tarea. Óptimo 50–300 líneas, dividir al llegar a 500, **tope absoluto 2 000** (hay un test que falla). |
| 2 | **Reutiliza antes de crear** | Revisa `app/Support/`, `resources/views/components/ui/` y `app/Livewire/` antes de escribir algo nuevo. Tablas, botones, badges, campos y formatos ya existen. |
| 3 | **Responsive real** | Mobile-first. Cero scroll horizontal de página, cero elementos ocultos o amontonados de 320 px a 4K. Ver `ssmf-responsive-design`. |
| 4 | **Cero cadenas mágicas** | Textos de estado, colores, nombres de iconos y reglas de negocio salen de `Labels`, `Presets`, `config/ui_icons.php` o constantes. |
| 5 | **Reglas de negocio intactas** | La lógica de OTs, folios y hornos vive en `app/Services`. Livewire, controladores y vistas **llaman** al servicio, nunca lo duplican. |
| 6 | **Verifica antes de entregar** | `php -l`, `artisan test`, `npm run build` (cuando exista). Ver `ssmf-verification-and-workflow`. |

## Entorno

- Windows + PowerShell. El PHP global puede ser 8.2; el proyecto exige 8.4+. **Siempre** corre PHP así:

```powershell
. .\tools\runtime.ps1
Invoke-ProjectPhp artisan test --compact
```

- Archivos en **UTF-8 sin BOM**. Nunca guardes con otra codificación (ya hubo texto con mojibake).
- Interfaz y mensajes en **español**. Identificadores SQL en español sin tildes. Clases y métodos PHP en inglés (convención actual).

## Documentos clave

- Plan de rediseño: `plan_rediseno_glass.md` (en los artefactos de la conversación) y fases en `ssmf-master`.
- Esquema de datos: [`database/SCHEMA.md`](database/SCHEMA.md).
- Guía de uso y arranque: [`README.md`](README.md).


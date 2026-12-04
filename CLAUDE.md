# Control de Gastos

App de control financiero del hogar para 2 personas fijas (sin autenticación). PWA instalable.

## Stack
- PHP ^8.2, Laravel 12, Livewire 4
- Tailwind CSS v4 + Vite 7 (`npm run build` para recompilar CSS tras agregar clases nuevas)
- Base de datos local: **SQLite** (`database/database.sqlite`). El `.env` local no tiene configuración de MySQL; el MySQL de XAMPP no tiene una base para esta app.
- Análisis IA con la API de Anthropic (`app/Services/AIAnalysisService.php`, clave en `config/services.php` → `anthropic.key` desde `ANTHROPIC_API_KEY`)

## Archivos clave
- `app/Livewire/Dashboard.php` — componente full-page principal (layout `layouts.app`): alta/edición/baja de movimientos, categorías, personas, exportes e importación
- `resources/views/livewire/dashboard.blade.php` — vista principal con zócalo fijo (bottom nav, `z-50`) y pestañas: `cargar`, `balance`, `estadisticas`, `config`, `datos`
- `resources/views/layouts/app.blade.php` — layout base (tema claro, PWA, banner de instalación) + lista de compras + peajes
- `app/Models/Movement.php` — scopes `forPeriod` / `forPerson` / `forCategory`
- `app/Models/Category.php`, `app/Models/Setting.php`
- `config/personas.php` — nombres desde `PERSONA_A_NAME` y `PERSONA_B_NAME`
- Colores por persona: persona A azul, persona B rosa (badges, cards, barras)

## Tablas
- `movements`: id, amount (decimal 10,2), type (enum gasto/ingreso), category, description (nullable), date, person (`persona_a` | `persona_b`), timestamps
- `categories`: name, type (enum), position
- `settings`: key, value
- `lista_compras`: id, nombre, comprado (boolean, default false), timestamps
- `peajes`: id, nombre, fecha (date), importe (decimal 10,2), timestamps

## Reglas de negocio
- **Gasto:** se divide 50/50 para calcular quién le debe a quién.
- **Ingreso:** 100% de quien lo registró; **no** afecta el balance compartido.
- **Balance:** `gastos_A - totalGastos/2` → positivo = B le debe a A; negativo = A le debe a B.
- Los filtros (período/persona/categoría) aplican al balance y al listado por igual.
- Export CSV: separador `;` y BOM UTF-8 (compatibilidad con Excel en español). Backup JSON: `{version:1, exported_at, movements:[...]}`.

## Lista de compras
Independiente de Livewire y de los movimientos (no genera gastos).
- Modelo `app/Models/ListaCompra.php`, controlador `app/Http/Controllers/ListaComprasController.php` (todo devuelve JSON).
- Rutas en `routes/web.php` (la de `limpiar-comprados` debe ir **antes** de `{listaCompra}`):
  - `GET /api/compras` · `POST /api/compras` · `PATCH /api/compras/{listaCompra}/toggle` · `DELETE /api/compras/limpiar-comprados` · `DELETE /api/compras/{listaCompra}`
- UI en `layouts/app.blade.php`, antes de `</body>`: FAB verde con badge de pendientes (subido a 80px para no tapar el zócalo), overlay y panel lateral, JS con `fetch` puro.
  - Las URLs usan `const BASE = '{{ url("/api/compras") }}'` (funciona aunque la app corra en una subcarpeta).
  - CSRF vía `@json(csrf_token())` dentro del script (el `<head>` no tiene meta `csrf-token`).
  - Estilo oscuro con variables y respaldo: `var(--bg2, #1f2937)`, etc. Las variables `--bg2/--bg3/--border/--text/--muted/--green/--red` no están definidas en la app; si se definen, el panel las toma.

## Peajes
Independiente de Livewire y de los movimientos (no genera gastos ni afecta el balance). Mismo patrón que la lista de compras.
- Modelo `app/Models/Peaje.php` (casts `fecha => date:Y-m-d`, `importe => decimal:2`), controlador `app/Http/Controllers/PeajesController.php` (todo devuelve JSON).
- Rutas en `routes/web.php`: `GET /api/peajes` (orden fecha DESC, id DESC) · `POST /api/peajes` · `DELETE /api/peajes/{peaje}`
- UI en `layouts/app.blade.php`, después del bloque de compras: FAB azul 🛣️ en la esquina inferior **izquierda** (`left:16px`, `bottom:80px`; el de compras queda a la derecha), overlay y panel lateral con prefijo `pj-`.
  - Formulario: nombre (texto libre), fecha (default hoy en hora local), importe. Lista con fecha `dd/mm/aaaa`, nombre, importe y 🗑️ (sin confirmación). Total al pie = suma de **todos** los peajes, sin filtro por período.
  - JS con `const BASE_PEAJES = '{{ url("/api/peajes") }}'` y CSRF igual que en compras. El `importe` llega como string en JSON: usar `parseFloat` antes de sumar.
- Producción (sin terminal): la tabla se crea a mano en phpMyAdmin y se registra la migración `2026_12_04_000000_create_peajes_table` en la tabla `migrations`.

## Convenciones de trabajo
- Commits directos en `main`, mensajes en español.
- Antes de modificar código: entender el alcance, leer los archivos involucrados y confirmar el plan.
- Nunca editar migraciones existentes; crear una nueva.
- No tocar el cálculo de balance/splitting salvo pedido explícito.
- No commitear `.claude/settings.local.json`.
- En PowerShell 5.1, las comillas dobles dentro de un mensaje de commit se pierden; evitarlas o usar comillas tipográficas.

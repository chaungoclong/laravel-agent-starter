# Architecture

The Laravel 12 / PHP 8.4 API uses Vertical Slice Architecture with separate commands and queries (CQRS).

- Keep feature-specific code in `app/Modules/<Module>/<Slice>/`.
- Name the handler class and file `<Slice>Handler` for both reads and writes.
- A read handler accepts a readonly `<Slice>Query` in `handle()` and returns data. See `Product/GetPricingSummary`.
- A write handler accepts a readonly `<Slice>Command` in `handle()`, changes state, and may return data. See `Product/CreateProduct`.
- Name response DTOs after the data they carry, for example `PricingSummaryData` or `ProductData`.
- Laravel validates query parameters and request bodies through a `FormRequest`. Controllers construct the command or query from validated input and call the handler directly. Response DTOs carry data back to the controller.
- Put Eloquent models in `app/Models/`. Query models from slices; add a focused interface only when a real boundary or testing seam warrants it.
- Prefer Laravel conventions and small classes; do not add generic repositories, buses or unnecessary layers.
- Register interface bindings in service providers. Do not put new business logic in legacy helpers.
- Keep module-specific invariants in module docs, routed via nested AGENTS.md.
- Root route file: `routes/api.php`; Laravel applies the /api prefix.
- Preserve endpoint payloads and error semantics unless the task explicitly changes them.

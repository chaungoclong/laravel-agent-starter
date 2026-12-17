# Architecture

Laravel 12, PHP 8.4; Vertical Slice Architecture. See the Product/GetPricingSummary slice for a working example.

- Keep feature-specific code in `app/Modules/<Module>/<Slice>/`.
- Reads use `<Slice>Query` and `<Slice>Data`; writes use `<Slice>Action`.
- Transport concerns stay in HTTP controllers/routes; use typed inputs into the application layer.
- Put Eloquent models in `app/Models/`. Query models from slices; add a focused interface only when a real boundary or testing seam warrants it.
- Prefer Laravel conventions and small classes; do not add generic repositories, buses or unnecessary layers.
- Register interface bindings in service providers. Do not put new business logic in legacy helpers.
- Keep module-specific invariants in module docs, routed via nested AGENTS.md.
- Root route file: `routes/api.php`; Laravel applies the /api prefix.
- Preserve endpoint payloads and error semantics unless the task explicitly changes them.

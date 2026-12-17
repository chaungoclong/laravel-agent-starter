---
name: laravel-dependency-injection
description: Use when implementing or refactoring Laravel application dependencies, contracts, or container bindings. Skip unrelated transport-only edits.
---

- Inject the narrowest suitable Laravel Contract or PSR interface via constructor promotion.
- Use Illuminate\Contracts\Cache\Repository and Psr\Log\LoggerInterface for caching and logging.
- Inject the relevant database connection/model or a focused domain port; do not add an interface merely for every class.
- Register custom interface bindings in a service provider.
- Keep Request, facade and helper calls out of application classes.
- Return typed DTOs; test with direct dependency mocks.

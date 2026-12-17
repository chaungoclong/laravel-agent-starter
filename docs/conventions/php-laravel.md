# PHP & Laravel

- Declare strict types in every new or changed PHP file; use explicit parameter, property and return types.
- Use final readonly application classes and DTOs where appropriate; use backed enums for finite domain values.
- Use constructor injection with Contracts/PSR interfaces. Do not use facades or global helpers in command or query handlers, services, jobs, or repositories.
- Keep Request and HTTP response objects out of application classes.
- Store timestamps in UTC; use CarbonImmutable for application date calculations.
- Treat money as decimal strings; never coerce prices to float.
- Follow Laravel/Pint style and PHPStan checks.
- For application DI, read `.agents/skills/laravel-dependency-injection/SKILL.md`.
- For concurrent caching, read `.agents/skills/laravel-prevent-cache-stampede/SKILL.md`.
- For transactional writes, read `.agents/skills/laravel-database-transactions/SKILL.md`.

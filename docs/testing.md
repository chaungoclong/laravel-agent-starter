# Testing & verification

- Run commands from repository root in Docker; see Makefile.
- Unit tests: mock Contracts/PSR interfaces or focused ports, not facades. Test observable outcomes and dependency calls.
- Feature tests: use Laravel TestCase and RefreshDatabase when persistence is needed. PHPUnit uses SQLite in memory and array cache.
- Cover failure paths, not just successful paths. Mocked locks and array cache do not prove cross-process Redis behavior.
- Before completion run all three gates: `make analyse`, `make lint`, `make test` (or `make check`, which stops on first failure). Report actual results; if a gate fails, still run the other two individually.
- Never fix unrelated files merely to make a check pass. Document unrelated failures and scope-limited checks separately.
- For concurrency changes, use `scripts/verify-cache-concurrency.sh` on the running development stack; this is a smoke check, not a load benchmark.

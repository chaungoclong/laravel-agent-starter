---
name: laravel-database-transactions
description: Use when a Laravel write spans multiple dependent database mutations or requires transaction and concurrency handling.
---

- Inject an appropriate database connection contract.
- Keep the transaction focused on atomic database changes.
- Use database constraints to enforce invariants; select locks or optimistic concurrency where justified.
- Avoid external network effects inside a transaction; dispatch after commit when needed.
- Test rollback and duplicate/concurrent writes when applicable.

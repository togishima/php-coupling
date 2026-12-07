# Scoring-phase memory optimization

## Problem

Collection was already streamed (ParallelOrchestrator workers → JSON lines →
SqliteRepository), but the **scoring** phase materialized everything in the
parent process:

- `SqliteRepository::getClassMap()` and `getDependencies()` used
  `fetchAll()`, building a full row array and then a full object array.
- `CouplingAnalyzer::analyze()` built the complete `$results` array
  (one 11-key row per dependency) before returning anything.
- `--disk` did not help: it only changes where rows sit *during collection*;
  scoring still pulled everything back into PHP arrays.

Measured on the BookStack target below, the original code dies with a
128 MB memory limit inside `getDependencies()`'s `fetchAll()`.

## Changes (2 commits)

1. **Repository layer** (`7040318`)
   - New `RepositoryInterface::iterateDependencies(): iterable`.
   - `SqliteRepository` implements it with a PDO fetch loop (one row in
     flight at a time, same SELECT, same row order). `getDependencies()`
     is kept for compatibility and delegates to the iterator.
   - `SqliteRepository::getClassMap()` also switched from `fetchAll()`
     to a fetch loop, so the intermediate row array no longer doubles
     the map's footprint.
   - `InMemoryRepository` (`yield from`) and `StreamRepository` (empty)
     implement the new interface method.

2. **Streaming scoring** (`fbf7ac3`)
   - `CouplingAnalyzer::analyze()` is now a `\Generator`: each dependency
     is scored and yielded immediately; neither the dependency list nor
     the result list is materialized.
   - `AnalysisService` consumes the stream exactly once, folding rows
     into the summary aggregates and retaining **only disturbing rows** —
     precisely what the presentation layer prints (grouped by component
     in `AnalyzeCliHandler`). Return shape, row shape, ordering, and all
     summary values are unchanged.

## Regression gates

- **PHPUnit**: 9/9 tests pass (`vendor/bin/phpunit`; the suite covers
  `CouplingScorer`).
- **Behavioral identity**: markdown output of original vs optimized is
  byte-identical (modulo the Duration / Peak Memory lines, which are
  inherently run-specific) on both targets:
  - php-coupling's own `src/`
  - BookStack `app/` + `routes/` (copied to a scratch dir):
    523 files, 501 classes, **390,889 dependencies**, 180,915 disturbing
    rows, 61,248 output lines.

## Memory evidence (BookStack target, static PHP 8.4.8)

| Version | Limit | Result | Zend peak | Parent RSS |
| --- | --- | --- | --- | --- |
| original | 128 MB | **Fatal** in `SqliteRepository.php:77` (`fetchAll`) | — | 221.6 MB |
| original | 256 MB | **Fatal** in `DomainFactory.php:16` (Dependency materialization) | — | — |
| original | unlimited | completes | 516.01 MB | 606.3 MB |
| optimized | 128 MB | **Fatal** in `CouplingAnalyzer` (disturbing-row retention, see below) | — | 220.3 MB |
| optimized | 192 MB | completes | 166.00 MB | — |
| optimized | unlimited | completes | 166.00 MB | 257.5 MB |

Peak Zend memory dropped **516 MB → 166 MB (3.1×)**; parent RSS
606 MB → 258 MB. The scoring phase no longer scales with the total
dependency count.

## Remaining memory factors

- **Disturbing-row retention is now the floor.** The presentation
  contract prints every disturbing row (grouped by component), so
  `AnalysisService` retains them: 180,915 rows ≈ the bulk of the
  optimized version's 166 MB peak. That is why 128 MB is still not
  enough for this target, even though the *scoring* itself is O(1).
  Eliminating this floor would require changing the service↔CLI
  contract (e.g. re-streaming per component group, or spooling scored
  rows back to SQLite and reading them with `ORDER BY`) — deliberately
  left out of this change to keep output identical.
- **Class map** is retained for random access by target name, as
  designed. `ClassInfo` is 3 strings; a synthetic 100k-class map
  measures **≈27 MB (~283 bytes/entry)**, linear in distinct classes.
- **SQLite storage itself**: without `--disk` the collected rows live
  in `sqlite::memory:` (C-side memory, counted in RSS but not in
  PHP's `memory_limit`). `--disk` moves that part to a file; it does
  not change the Zend-side numbers above.
- **GitVolatilityProvider**: checked — it does *not* load history into
  memory. It runs one `git log` per distinct target (cached per
  instance) and only holds that target's timestamp list. Note it is
  called with a *class name*, and `file_exists()` on a class name
  fails, so in practice it short-circuits to 0.0 without spawning git
  for most targets. That is a pre-existing correctness/perf quirk,
  not a memory factor, and was left untouched to keep output identical.

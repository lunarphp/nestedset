# Changelog

All notable changes to `lunarphp/nestedset` are documented here. The format is
based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Fixed

- `NestedSet::isNode()` always returned `false` for genuine nodes because it
  inspected object properties instead of used traits. It now uses
  `class_uses_recursive()`.

### Added

- Native PHP type declarations across the library (PHP 8.3+).
- Laravel Pint for code style.
- Larastan static analysis (level 5) with a baseline for pre-existing findings.
- Test suite now runs against SQLite, MySQL and PostgreSQL in CI, plus a code
  coverage job.
- `CONTRIBUTING.md` and this changelog.

### Changed

- Test suite migrated from a hand-rolled Capsule bootstrap to Orchestra
  Testbench, exercising the package through a real Laravel application
  (service provider registration and Blueprint macros are now covered).

## Fork

`lunarphp/nestedset` is a fork of
[`kalnoy/nestedset`](https://github.com/lazychaser/laravel-nestedset) by
Alexander Kalnoy, maintained for Lunar and kept current with modern Laravel
(12 and 13) and PHP 8.3+. For the history prior to the fork, see the upstream
project.

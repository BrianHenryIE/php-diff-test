# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**php-diff-test** is a CLI tool that enables developers to run only the tests that cover code changed in a git diff. It parses PHP code coverage files (`.cov`) and git diffs to determine which test cases are relevant to changed lines, dramatically speeding up TDD workflows.

The tool provides three main commands:
- `filter`: Generates a PHPUnit/Codeception filter to run only relevant tests
- `coverage`: Creates filtered `.cov` files containing only changed files for HTML reports
- `markdown-report`: Generates markdown coverage reports for GitHub PR comments

## Development Commands

### Testing
```bash
# Run all tests
vendor/bin/phpunit

# Run tests with coverage (requires XDEBUG_MODE=coverage)
XDEBUG_MODE=coverage composer test-coverage
# Then view: open ./tests/_reports/html/index.html

# Run a single test
vendor/bin/phpunit --filter="testMethodName"
vendor/bin/phpunit tests/Unit/DiffFilterTest.php
```

### Code Quality
```bash
# Run all quality checks
composer cs

# Fix code style issues
composer cs-fix

# Run PHPStan static analysis
composer analyze
phpstan analyse --memory-limit=-1

# Check only changed files
composer cs-changes
composer analyze-changes
```

### Building/Installing
```bash
# Install dependencies
composer install

# The CLI entry point is bin/php-diff-test
./bin/php-diff-test --help
```

## Architecture

### Core Components

The architecture follows a pipeline pattern where git diffs and code coverage files flow through several processing stages:

1. **DiffLines** (`src/DiffLines.php`): Uses gitonomy/gitlib to parse git diffs and extract changed line ranges per file. Returns format: `[filepath => [[start, end], ...]]`. Handles both tracked files (via git diff) and untracked files (via filesystem scan).

2. **DiffFilter** (`src/DiffFilter.php`): Matches changed lines against PHPUnit code coverage data to identify which test methods cover those lines. Uses PHP-Parser to extract test method names from test files. Supports two granularity modes:
   - `line`: Only tests covering the exact changed lines
   - `file`: All tests covering any line in changed files

3. **DiffCoverage** (`src/DiffCoverage.php`): Filters entire code coverage objects to include only files present in the diff. Uses PHPUnit's CodeCoverage classes to manipulate `.cov` files.

4. **MarkdownReport** (`src/MarkdownReport/`): Generates GitHub-flavored markdown reports from filtered coverage data. Based on PHPUnit's HTML report generation but outputs markdown tables.

### CLI Commands

Each CLI command (`*CLI.php`) is a Symfony Console Command that:
- Parses command-line arguments (input files, diff refs, granularity, output paths)
- Instantiates the appropriate core component
- Handles file I/O and error reporting
- Formats output for terminal or file writing

Entry point: `bin/php-diff-test` registers all commands with Symfony Console Application.

### Key Data Flow

```
Git Diff (main...HEAD) → DiffLines → Changed line ranges
                                          ↓
Coverage Files (*.cov) ─────────────→ DiffFilter → PHPUnit filter string
                                          ↓
                                      DiffCoverage → Filtered .cov file → HTML report
                                          ↓
                                    MarkdownReport → Markdown for PR comments
```

### Test Organization

- `tests/Unit/`: Unit tests for individual classes
- `tests/Integration/`: Integration tests that use real git repos and coverage files
- `tests/Fixtures/`: Sample coverage files and git repositories for testing
- `tests/IntegrationTestCase.php`: Base class providing setup for integration tests with temporary git repos

### Important Implementation Notes

- Coverage file parsing uses PHPUnit's `CodeCoverage` serialization format (`.cov` files)
- The tool searches for `.cov` files in: CWD, `tests/`, and immediate subdirectories of `tests/`
- Codeception detection: checks for `*.suite.y*ml` files and matches them to `.cov` files by name
- Test method extraction uses `nikic/php-parser` with a custom `TestMethodRecorderVisitor` NodeVisitor
- Granularity affects both filter generation and coverage filtering - `file` mode makes HTML reports more coherent but runs more tests

## PHP Version Support

Currently targeting PHP 8.1+. The goal is to support PHP 7.4 up.

## Configuration Files

- `phpunit.xml`: PHPUnit configuration, bootstrap is `tests/bootstrap.php`
- `phpcs.xml`: PSR-12 coding standard, excludes test fixtures and reports
- `phpstan.neon`: Level 8 static analysis on `src/` only
- `composer.json`: Platform set to PHP 8.1, includes extensive version ranges for dependencies

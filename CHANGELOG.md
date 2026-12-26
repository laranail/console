# Changelog

All notable changes to `laranail/console` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.10] - 2026-12-25

### Changed

- The package's author address is now the community inbox, `opensource@simtabi.com`.
- The issue form's security link now goes to `security@simtabi.com`, the disclosure address.

## [0.1.9] - 2026-12-10

### Fixed

- **Releases attach their SBOM again.** Immutable releases are on for this repository, and GitHub
  accepts no asset once a release is published, so publishing with the SBOM in one step would
  refuse the upload, as it did for `laranail/authkit`'s v0.2.0-rc.1. `release.yml` now creates the
  release as a draft with `console.cdx.json` attached and publishes it in a second step.
- **Prompter's `@method` docblocks now match laravel/prompts.** They restated the helpers'
  signatures by hand, and 17 of 30 had drifted: none listed `transform` or `info`, `number` put
  `min`/`max`/`step` before `required`, `autocomplete` documented a `scroll` it does not take, and
  `task`, `notify`, `datatable`, `grid` and `title` named parameters that no longer exist. Static
  analysis in every consumer trusted them, so a correct call such as
  `multiselect(..., info: '...')` was reported as an unknown argument. The lines on `Prompter` and
  `PrompterFacade` are now generated from laravel/prompts 0.3.29, and
  `PrompterDocblockTest` holds each one to the installed function.
- **The lint gate could not load its Rector config.** Rector 2.9 removed
  `SetList::EARLY_RETURN`, so `composer lint` aborted with `Undefined constant` before inspecting a
  single file and every pull request's `Pint - PHPStan - Rector` check failed. The family tracks no
  lockfile, so CI resolved the newer Rector while a local `vendor/` still held one that defined the
  constant: the gate was green locally and red on every pull request. No rules are lost -- upstream
  moved all early-return rules into `CODE_QUALITY`, which this config already enables.
- `phpunit.xml` no longer sets an `APP_KEY` literal; nothing read it.

- **Windows CI installs the current PHP patch.** setup-php reused the PHP the Windows image
  ships (8.5.11) after 8.5.12 fixed a security issue, so `roave/security-advisories` refused
  to install and the Windows leg failed on every pull request. The cross-platform job now
  sets setup-php's `update` (an environment variable) off Linux, so it upgrades to the latest patch.

## [0.1.8] - 2026-10-20

### Changed

- A guard now keeps literal credentials out of the tests, and every credential the tests generate is named with a single-word purpose, so secret scanning has nothing to report. `laranail/package-tools` in `require-dev` is now `^0.1.10`, the first release with the purpose check.

## [0.1.7] - 2026-10-13

### Added

- **`Prompter::canPrompt(?InputInterface $input = null)`** says whether a prompt asked now can
  reach a person: not under a non-interactive input, yes when prompts are answered through
  Laravel's question-helper fallback (Windows, the test harness), and otherwise only when stdin
  is a terminal. Without a terminal laravel/prompts returns each prompt's default instead of
  asking, so a prompt with no usable default fails with "Required."; a command can check first
  and name its non-interactive alternative. A package no longer has to reach into
  `Laravel\Prompts\SelectPrompt` to ask.
- **`InteractsWithConsole::withPromptFallback()`** turns on Laravel's fakeable prompt fallback,
  for a test that switches the app out of the `testing` environment and still answers a
  command's prompts with `expectsQuestion()`.

### Fixed

- **`Live` and `TaskProgress` never rendered live inside a command.** Both tested
  `$output instanceof ConsoleOutputInterface`, and `Illuminate\Console\Command::run()` hands
  `handle()` an `OutputStyle`, which is not one, so a command's spinners, animated bars and task
  trees always took the static path even on a terminal. They now resolve the console through the
  new internal `Tools\Support\LiveOutput`, which unwraps the style with
  `ErrorOutput::unwrap()` (the one implementation of the unwrap, now shared with
  `ErrorOutput::of()`).

### Changed

- **Live rendering now also requires a decorated output.** An undecorated console output
  (`--no-ansi`, `NO_COLOR` on a TTY) takes the static path instead of receiving cursor-control
  sequences, the same rule Symfony's `ProgressBar` applies before overwriting. A TTY is still
  required, as before, through `Capabilities::isInteractive()`.

## [0.1.6] - 2026-10-12

### Fixed

- **Deprecated-alias warnings went to stdout, not stderr.** `Illuminate\Console\Command::run()`
  wraps the terminal output in an `OutputStyle` before `initialize()` runs, and `OutputStyle` is
  not a `ConsoleOutputInterface`, so `WarnsOnDeprecatedAlias` never found the error stream and
  the warning became the first line of stdout. A script parsing a bare alias's output got an
  extra line. The warning now goes to stderr on a real terminal, as documented; under
  `Artisan::call()`, which has no separate error stream, it is still part of the captured
  output.
- **`ConsoleWriter` errors went to stdout inside a command**, for the same reason: `error()`,
  `danger()` and `toStderr()` are routed to stderr only when the writer can see a console
  output, and the writer `InteractsWithConsoleWriter` builds is handed the command's
  `OutputStyle`. Both now resolve the error stream through `Tools\Support\ErrorOutput`, which
  unwraps the style first.

## [0.1.5] - 2026-10-05

### Added

- **Deprecated command aliases.** A command lists old names in `$deprecatedCommandAliases`;
  they stay registered, and invoking the command by one prints a single line naming the
  canonical command before anything runs. The canonical name and `$commandAliases` entries
  print nothing. The base `Command` composes the new `WarnsOnDeprecatedAlias` trait, and a
  command on any other base can `use` it directly. This is the one sanctioned way for a bare
  name to stay registered beside a `laranail::<slug>.<command>` one. See
  `docs/tools/commands.md`.
- **`laranail/console::` is the canonical translation namespace**, the composer package name,
  and `vendor:publish --tag=laranail::console-lang` now publishes into
  `lang/vendor/laranail/console/`.

### Changed

- The package's own strings are looked up through `laranail/console::`. Overrides made
  against `laranail-console::` (files under the old `vendor/laranail-console/` directory, or
  `addLines()` on that namespace) still apply whenever the canonical namespace has no override
  for the same key.
- `composer.json` declares `illuminate/http`, which `Tools\Events\CommandEvents` imports, and
  excludes `laranail/*` from Packagist so the family resolves only through its VCS
  repositories.

### Deprecated

- **The `laranail-console::` translation namespace.** It is still registered over the same
  files, so existing `__('laranail-console::…')` calls resolve; use `laranail/console::`.
  Removal no earlier than the next minor after 0.1.

## [0.1.4] - 2026-09-27

### Added

- **A fluent API on `ConsoleUIFormatter`.** You can now build a whole style as one chain:

  ```php
  ConsoleUIFormatter::create()->txtColorRed()->bgColorWhite()->bold()
      ->message('✓ Deployed 🚀')->padding(2)->lineHeight(3)
      ->addSpaceBefore()->addSpaceAfter(1, ConsoleUIFormatter::TAB);
  ```

  - **Colours:** `txtColor<Name>()` and `bgColor<Name>()` for 38 named colours, each declared
    as an `@method`. `fg()` and `bg()` take any colour `Support\Color` parses.
  - **Text:** `message()` resolves emoji shortcodes through `Support\Emoji`, which uses
    `laranail/emojis` when it is installed. `icon()` adds an emoji in front of the message.
    Names resolve at render time, so `capabilities()` applies wherever it sits in the chain.
    `bold()`, `underline()`, `blink()`, `reverse()`, `conceal()` and `href()` set the style.
  - **Layout:** `padding()` adds space inside the background, and `lineHeight()` adds blank
    background lines above and below. `addSpaceBefore()` and `addSpaceAfter()` add spaces or
    tabs outside it; each count must be positive, and repeated calls add up.
  - **Output:** `write()` renders straight to an output, and `toAnsi()` returns raw ANSI.
  - **Control:** `markup()` lets tags inside the message act as markup, and `capabilities()`
    pins emoji and colour support.

  The existing methods are unchanged, and a plain message renders exactly as before. See
  `docs/tools/formatting.md` and `examples/tools/formatting.php`.

### Fixed

- **The 14 `BRIGHT_*` and `BG_BRIGHT_*` constants threw when written.** The colour sanitiser
  stripped the hyphen, so `bright-red` reached Symfony as `brightred`.
- **`colorize()` emitted no colour for the `BRIGHT_*` constants**, because it looked them up
  as `bright-red` in a map keyed `bright_red`.
- **Colour names that `Support\Color` accepts** (`orange`, `slate`, `crimson`, …) threw when
  written. They are now converted to hex when set. An unknown colour throws
  `InvalidColorException` at the call that sets it, not later when the string is written.
- **An unknown text style**, such as `italic`, which Symfony does not support, now throws when
  it is set rather than when the string is written.
- **A clickable text colour lost its colour.** The link path returned before adding `fg`/`bg`.

### Changed

- **Message text is escaped.** A message containing `</>` used to end the style early, and
  `<fg=red>` inside it took effect. Both now print literally. Call `markup()` to keep the old
  behaviour for trusted markup.

## [0.1.3] - 2026-09-26

### Added

- **`Gauge::color()` and `Gauge::status()`** colour the filled segment, so a progress bar can read
  the same as the `StatusBadge` beside it. Output stays plain text unless one of them is called,
  so existing callers that echo a gauge are unaffected.

## [0.1.2] - 2026-09-26

### Added

- **Optional `laranail/emojis` integration** (suggested, never required). When it is installed,
  `Console::emoji()` resolves every Unicode shortcode rather than only its built-in map, and an
  ASCII-mode `render()` converts literal emoji as well as `:shortcodes:`. Without the package
  nothing changes. Console's own map still wins for its names, since several differ from the
  catalogue's (`cross` is ❌ here, ✝️ there).

  The dependency points one way: console owns the new `Tools\Contracts\EmojiCatalogue` contract,
  `laranail/emojis` ships the implementation, and console discovers it by name. Console never
  references an emojis class.

### Fixed

- **`DisplayWidth` measured emoji sequences by their parts.** A ZWJ family counted as 8 columns and
  ℹ️ as 1, pushing every border after them out of line, and `truncate()`/`truncateAnsi()` could cut
  a sequence in half. Width is now measured per grapheme cluster, with any cluster carrying ZWJ,
  VS16, a keycap, regional indicators, a skin tone or tag characters counted as two columns —
  with or without `laranail/emojis`. Measured against all 3972 emoji in Unicode 18: 3956 agree
  without the package (Symfony's width alone: 1644), and all 3972 with it. Text without such
  characters takes the old path unchanged; the added byte scan costs about 0.03 µs per call, and
  `truncateAnsi()` is about 8% faster than before.

- **The docs named the pre-namespacing publish tags, config keys and paths** —
  `--tag=console-config`, `config('console.*')`, `config/console.php` — across eleven pages and the
  README, and `docs/i18n.md` told readers to put overrides in `lang/fr/console.php`, which the
  namespaced loader never reads. All now match what the provider registers, and
  `DocumentedNamesTest` checks every documented tag, key and path against the booted application.

## [0.1.1] - 2026-09-26

### Added

- **A shared status vocabulary, `Tools\Support\Status`.** It has nine cases (`Success`, `Failed`,
  `Warning`, `Pending`, `Running`, `Skipped`, `Active`, `Inactive`, `Unknown`). Each case carries its
  glyph (Unicode or ASCII, via `Symbols`), colour, palette role and a translated label under
  `laranail-console::console.status.*`. `TaskStatus::toStatus()` maps task states onto it.
- **`StatusBadge`**: an inline status label (`✓ Completed`) built from a `Status` or a boolean.
  `StatusBadge::fromMap()` maps a domain value onto the vocabulary, and an unmapped value renders as
  `Unknown` instead of throwing. Pass `valueAsLabel: true` to show the domain value itself
  (`✓ up-to-date`).
- **`CheckList`**: an aligned readiness checklist (`✓ Tables: OK`, `✗ Seeded: NOT READY`) with a
  `passes()` summary.
- **`MetricTable`**: the two-column `Metric | Value` table, with translated headers and grouped
  integers. `metrics()` also takes a list of `[label, value]` pairs, so two rows with identical
  labels are both kept.
- **`Support\ExceptionRenderer`**: prints the message always, the file and line from `-v`, and the
  stack trace only from `-vvv`.
- **`Commands\Concerns\ConfirmsDestructiveActions`**: `confirmDestructive()` answers yes under
  `--force` without prompting, and otherwise defaults to no. The yes and no labels can be
  overridden for each action. `cancelled()` reports the refusal and
  returns a success exit code.
- Facade accessors `Console::statusBadge()`, `Console::checkList()` and `Console::metricTable()`.

### Changed

- **`Table::render($output)` renders with the target output's decoration.** It used an
  undecorated buffer, so markup inside a cell (a coloured status badge) lost its colour even on a
  TTY. Piped output is still plain.
- **`handleException()` now delegates to `ExceptionRenderer`.** The verbosity policy is unchanged.
  Exception messages are now sanitised before they are written, so an escape sequence carried inside
  a message can no longer drive the terminal.
- **A command's `$commandAliases` is read defensively** by both the `Command` base and
  `SupportsNamespacedNames`, rather than being declared on the base. A consuming command can declare
  its own list without a composition fatal, and a command that declares none no longer throws
  `Undefined property` at construction.

## [0.1.0] - 2026-08-15

### Changed

- **The config key is `laranail.console`,** published to `config/laranail/console.php`. Every read
  moves with it — `config('console.theme.preset')` is now
  `config('laranail.console.theme.preset')`. Laravel's config repository is a flat map and `console`
  is a name an application could plausibly use for its own file.

- **Publish tags are vendor-scoped:** `console-config` → `laranail::console-config`, `console-lang`
  → `laranail::console-lang`.

### Fixed

- **Published translations went to the lang root** rather than to
  `lang/vendor/laranail-console`, which is where the namespaced loader looks — so every published
  override was silently ignored while the packaged default kept answering.

Initial public release.

[Unreleased]: https://github.com/laranail/console/compare/v0.1.10...HEAD
[0.1.10]: https://github.com/laranail/console/compare/v0.1.9...v0.1.10
[0.1.9]: https://github.com/laranail/console/compare/v0.1.8...v0.1.9
[0.1.8]: https://github.com/laranail/console/compare/v0.1.7...v0.1.8
[0.1.7]: https://github.com/laranail/console/compare/v0.1.6...v0.1.7
[0.1.6]: https://github.com/laranail/console/compare/v0.1.5...v0.1.6
[0.1.5]: https://github.com/laranail/console/compare/v0.1.4...v0.1.5
[0.1.4]: https://github.com/laranail/console/compare/v0.1.3...v0.1.4
[0.1.3]: https://github.com/laranail/console/compare/v0.1.2...v0.1.3
[0.1.2]: https://github.com/laranail/console/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/laranail/console/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/laranail/console/releases/tag/v0.1.0

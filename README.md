# PHPStan Baseline Triage

Tells you what to fix first in a PHPStan baseline.

It groups the errors by root cause, then ranks them by severity, number of occurrences and estimated effort.
It only reads the baseline: PHPStan does not run and your code is not analysed.

Here on the baseline of [zf1-future](https://github.com/Shardj/zf1-future):

```console
$ vendor/bin/phpstan-baseline-triage .phpstan.dist.baseline.php --limit=5
6132 errors in 1075 files, 3184 causes

# Priority Errors Files Severity Effort Fix    Identifier        Cause
1     58.7     66     2      4.0    4.5 single method.notFound   DOMElement::createElement()
2     55.5     37     1      3.0    2.0 single property.notFound Zend_Service_WindowsAzure_Diagnostics_ConfigurationInstance::$DataSources
3     27.6     38     6      5.0    6.9 single class.notFound    Zend_Queue_Adapter_Abstract
4     24.1     60    25      4.0   10.0 single method.notFound   Zend_View_Interface::escape()
5     24.0     16     1      3.0    2.0 single property.notFound Zend_Pdf_Trailer::$Root

Showing 5 of 3184 rows, covering 217 errors (4%). Use --limit=0 to see them all.
3 identifiers have no score and use the default one: assign.byRefForeachExpr, class.extendsInternalClass, instanceof.invalidExprType
```

## Installation

Requires PHP 8.1 or later.

```bash
composer require --dev mr-dlef/phpstan-baseline-triage
```

## Usage

```bash
vendor/bin/phpstan-baseline-triage [phpstan-baseline.neon]
```

| Option               | Effect                                                                         |
|----------------------|--------------------------------------------------------------------------------|
| `-g`, `--group-by`   | `cause` (default), `identifier` or `file`                                      |
| `-s`, `--sort`       | `priority` (default), `severity`, `occurrences` or `effort` (cheapest first)   |
| `-i`, `--identifier` | Only these identifiers, e.g. `"missingType.*"`                                 |
| `-p`, `--path`       | Only these files, e.g. `"src/Billing/*"`                                       |
| `-l`, `--limit`      | Number of rows, 20 by default, 0 for all                                       |
| `-f`, `--format`     | `table` (default) or `json`, which also lists the files of each row            |
| `-c`, `--config`     | Scoring configuration, `phpstan-baseline-triage.neon` by default if it exists  |

NEON and PHP baselines are supported, as well as baselines split over several files with `includes`.
PHP files are executed, as PHPStan does, including those a NEON baseline lists in its `includes`:
do not run the tool on a baseline you do not trust. See [SECURITY.md](SECURITY.md).

## How the ranking works

**Causes.** Forty calls to the same undefined method are one cause. "If condition is always true." in forty files
is forty causes: an error that names no known symbol is attached to its file.

**Severity and effort.** Each error identifier has both, from 1 to 5, in [`resources/defaults.neon`](resources/defaults.neon).
Effort then grows with the size of the cause:

| Fix              | Meaning                                            | Effort                              |
|------------------|----------------------------------------------------|-------------------------------------|
| `single`         | One change should clear every occurrence           | `effort × (1 + log2(files) / 2)`    |
| `per-occurrence` | Each occurrence needs a change                     | `effort × √occurrences`             |

**Priority.** `severity × occurrences / effort`, where occurrences in tests count for 0.3 and in `vendor` for 0.1.

These are heuristics to order the work, not measurements. A baseline holds no code, so the tool cannot tell a missing
method that crashes from a type declared too wide. Adjust the scores to your project.

## Configuration

Create `phpstan-baseline-triage.neon`. Its entries take precedence over the built-in ones, and `*` also matches `/`.

```neon
identifiers:
    argument.type: {severity: 4, effort: 2}
    'acme.*': {severity: 5, effort: 1}

# Multiplies the occurrences
paths:
    'src/Billing/*': 2
    'src/Legacy/*': 0.5

# Left out of the report
exclude:
    - 'library/ZendFramework/*'
```

Identifiers without a score get 3 and 3, and are listed under the report.

## Limitations

- Causes are read from PHPStan's English messages. A message the tool does not recognise is grouped by file.
- Baselines generated before PHPStan 1.11 have no identifiers, so every error gets the default score. Regenerate them first.
- Hand-written `ignoreErrors` items without a `message`, `count` and `path` are skipped, and counted under the report.

## See also

- [staabm/phpstan-baseline-analysis](https://github.com/staabm/phpstan-baseline-analysis) follows the trend of a baseline over time.
- [shipmonk/phpstan-baseline-per-identifier](https://github.com/shipmonk-rnd/phpstan-baseline-per-identifier) splits a baseline into one file per identifier.

## License

LGPL-3.0-or-later, see [LICENSE](LICENSE). The LGPL builds on the GPL, whose text is in [LICENSE.GPL](LICENSE.GPL).

You can use this tool on a closed-source project without that project becoming subject to the licence.
If you modify the tool itself and distribute it, those changes stay under the LGPL.

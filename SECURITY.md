# Security

## Reporting a vulnerability

**[Open a private advisory](https://github.com/mrDlef/phpstan-baseline-triage/security/advisories/new)**
through GitHub. It creates a private thread with the maintainer; nothing is
public until there is something to say.

Please do not open a public issue for a suspected vulnerability.

Expect a first reply within a week. If a fix is warranted it ships as a patch
release with a published advisory, credited to you unless you would rather not
be.

## Supported versions

| version              | supported |
|----------------------|-----------|
| latest minor release | yes       |
| everything older     | no        |

## What this tool does

It reads a baseline, the files that baseline includes and an optional scoring
configuration, then prints a report. It makes no network calls, starts no other
process and writes no files.

## Where the risk actually is

**A PHP baseline is code, and it is executed.** PHPStan does the same. This also
applies to a NEON baseline: a `.php` file listed in its `includes` is executed
too, wherever it is on the disk. Only run the tool on a baseline you would let
PHPStan load, and take care in CI on pull requests from forks.

The scoring configuration is always read as NEON and never executed.

**The report describes your code.** It contains class names, method names and
file paths. Treat the JSON output of a private project as you would its source.

## Out of scope

A PHP baseline running the code it contains is the documented behaviour above,
not a vulnerability.

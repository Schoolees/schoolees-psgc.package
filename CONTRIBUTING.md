# Contributing

## Local Development
Install dependencies:

```bash
composer install
```

## Run Tests
Run package tests during repository development:

```bash
composer test
```

## Dataset update prompt

For Claude Code or Codex, open the package repository and paste this prompt.

```text
Update the bundled PSGC data to the latest official release listed at
https://psa.gov.ph/classification/psgc. Compare its effective date with
the README. If the package is current, report that and leave it unchanged.

Use the PSA workbook or the official change notices covering every
intervening release. Record the sources used and flag any gaps. Preserve
the JSON schema and 10-digit string codes. Check for renamed, transferred,
merged and retired places, including changes to their parent codes.

Verify unique codes, parent relationships and PSA totals by region.
Update the README, upgrade notes for changed codes and the bundled data
test. Run composer test and verify a reseed in an isolated Laravel app.
Report the data changes, test results and any verification limits.
```

## Release & Versioning
Release automation and required secrets are documented in:

- `.github/RELEASING.md`


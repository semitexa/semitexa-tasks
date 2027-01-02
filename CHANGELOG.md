# Changelog

Changes to `semitexa/tasks` that a consuming application can notice. Sections are
`## <version> — <date>` (newest first); `## Unreleased` collects changes until the
next release tag. This file is machine-read by `update:changelog` and the OS
"What's new" surface — keep entries short and operator-facing.

It begins with 2026.12.30.0435; what earlier releases changed is in their tags and pull requests.

## 2027.01.02.0615 — 2027-01-02

### Changed
- The console's assistant asks before it adds a task (`create-task`) or marks one done (`complete-task`): the site has one list for whoever works on it. Reading the list (`list-tasks`) is marked as changing nothing, and no question is asked for it.

## 2026.12.30.0435 — 2026-12-30

### Changed
- Nothing an application notices: a test makes its tables from the models.

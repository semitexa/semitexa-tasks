# Changelog

Changes to `semitexa/tasks` that a consuming application can notice. Sections are
`## <version> — <date>` (newest first); `## Unreleased` collects changes until the
next release tag. This file is machine-read by `update:changelog` and the OS
"What's new" surface — keep entries short and operator-facing.

It begins with 2026.12.30.0435; what earlier releases changed is in their tags and pull requests.

## Unreleased

### Changed
- The assistant asks before it adds a task (`create-task`) or marks one done (`complete-task`): everybody of the site sees the list. Reading the list (`list-tasks`) is marked as a tool that changes nothing, so no question is asked for it, and an application connected over MCP is told the same.

## 2026.12.30.0435 — 2026-12-30

### Changed
- Nothing an application notices: a test makes its tables from the models.

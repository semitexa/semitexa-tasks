<?php

declare(strict_types=1);

namespace Semitexa\Tasks\Application\Service;

use Semitexa\Os\Application\Service\OsPreferences;
use Semitexa\Core\Tool\AsTool;
use Semitexa\Core\Tool\PartOfApp;
use Semitexa\Core\Tool\ToolConfirmation;
use Semitexa\Core\Tool\ToolInterface;
use Semitexa\Core\Tool\ToolCall;
use Semitexa\Core\Tool\ToolResult;

/**
 * Add a task by talking to the OS ("add a task to write the launch post",
 * "remind me to back up the project"). The planner extracts a short title and,
 * if the user asks for it to run on its own, sets `automated` + an `eta_seconds`
 * estimate — an automated task the background tick completes and the assistant
 * then reports proactively.
 */
#[PartOfApp(TasksSkill::class)]
#[AsTool(
    name: 'create-task',
    summary: 'Add a task to the task manager.',
    useWhen: 'The user wants to add / create a task, to-do or reminder (e.g. "add a task to X", "remind me to Y", "додай задачу Z"). Put a short imperative title in `title`. If they want it to run automatically, set `automated` to "1" and put an estimated duration in seconds in `eta_seconds`. Optionally a `deadline` as ABSOLUTE "YYYY-MM-DD HH:MM" (24h) resolved from the current date — never a relative word.',
    avoidWhen: 'The user wants to COMPLETE a task (use complete-task), LIST tasks (use list-tasks) or OPEN the task window (use Tasks).',
    destructive: false,
    confirmation: ToolConfirmation::WhenMutating,
    exposeArguments: ['title', 'automated', 'eta_seconds', 'deadline'],
    argumentHints: [
        'title' => 'Short imperative task title, max 8 words (e.g. "Buy groceries").',
        'automated' => '"1" if it should run and complete automatically; omit otherwise.',
        'eta_seconds' => 'Estimated duration in seconds (only with automated).',
        'deadline' => 'Optional ABSOLUTE "YYYY-MM-DD HH:MM" (24h) — never a relative word.',
    ],
    surfaces: ['web'],
)]
final class CreateTaskSkill implements ToolInterface
{
    public function call(array $arguments, ToolCall $call): ToolResult
    {
        // invoke() takes what the old skill executor let through: scalars and null.
        /** @var array<string, scalar|null> $scalars */
        $scalars = array_filter($arguments, static fn (mixed $value): bool => $value === null || is_scalar($value));

        return $this->run($scalars);
    }

    /** @param array<string, scalar|null> $arguments */
    public function invoke(array $arguments): string
    {
        return $this->run($arguments)->text;
    }

    /**
     * A task that cannot be made or found is an error the caller reads
     * (ToolResult::error), not a success with a sorry in it (CodeRabbit,
     * tasks#17). The old executor still gets the same words through invoke().
     *
     * @param array<string, scalar|null> $arguments
     */
    private function run(array $arguments): ToolResult
    {
        $title = trim((string) ($arguments['title'] ?? ''));
        if ($title === '') {
            return ToolResult::error('What should the task be?');
        }

        $automatedArg = strtolower(trim((string) ($arguments['automated'] ?? '')));
        $automated = in_array($automatedArg, ['1', 'true', 'yes'], true);
        $eta = (int) ($arguments['eta_seconds'] ?? 0);
        if ($automated && $eta <= 0) {
            $eta = 30;
        }

        $deadline = null;
        $deadlineArg = trim((string) ($arguments['deadline'] ?? ''));
        if ($deadlineArg !== '') {
            try {
                $deadline = self::toUtcInstant($deadlineArg, (new OsPreferences())->timezone());
            } catch (\Throwable) {
                $deadline = null;
            }
        }

        (new TaskStore())->create(
            title: $title,
            automated: $automated,
            etaSeconds: $automated ? $eta : null,
            deadline: $deadline,
            source: 'assistant',
        );

        if ($automated) {
            return ToolResult::text('Added "' . $title . '" and started it — I\'ll let you know here when it\'s done.');
        }

        return ToolResult::text('Added "' . $title . '" to your tasks.');
    }

    /**
     * Resolve the planner's LOCAL wall-clock deadline ("2026-07-06 18:00",
     * resolved from the current date) to a UTC instant. The user speaks in
     * their own zone, but task ETAs and the deadline are stored, compared and
     * displayed as UTC — a bare parse in the (UTC) server zone would land the
     * deadline offset hours off for a non-UTC user. An input carrying an
     * explicit offset/Z keeps that offset (PHP ignores $tz then); a bare
     * wall-clock is interpreted in the OS timezone. Mirrors
     * {@see \Semitexa\Os\Application\Service\CalendarCreateSkill}.
     */
    public static function toUtcInstant(string $wallClock, \DateTimeZone $tz): \DateTimeImmutable
    {
        return (new \DateTimeImmutable($wallClock, $tz))->setTimezone(new \DateTimeZone('UTC'));
    }
}

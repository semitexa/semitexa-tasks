<?php

declare(strict_types=1);

namespace Semitexa\Tasks\Application\Service;

use Semitexa\Tasks\Domain\Enum\TaskStatus;
use Semitexa\Tasks\Domain\Model\Task;
use Semitexa\Core\Tool\AsTool;
use Semitexa\Core\Tool\PartOfApp;
use Semitexa\Core\Tool\ToolConfirmation;
use Semitexa\Core\Tool\ToolInterface;
use Semitexa\Core\Tool\ToolCall;
use Semitexa\Core\Tool\ToolResult;

/**
 * Mark a task done by talking to the OS ("mark the launch post done", "I finished
 * the backup"). The planner passes the task's title (or a distinctive fragment);
 * this matches it against the open tasks and completes the match.
 */
#[PartOfApp(TasksSkill::class)]
#[AsTool(
    name: 'complete-task',
    summary: 'Mark a task as done.',
    useWhen: 'The user says a task is finished / done / complete (e.g. "mark X done", "I finished Y", "познач Z виконаною"). Put the task title or a distinctive fragment of it in `title`.',
    avoidWhen: 'The user wants to ADD a task (use create-task) or LIST tasks (use list-tasks).',
    destructive: false,
    confirmation: ToolConfirmation::WhenMutating,
    exposeArguments: ['title'],
    argumentHints: [
        'title' => 'The task title or a distinctive fragment of it.',
    ],
    surfaces: ['web'],
)]
final class CompleteTaskSkill implements ToolInterface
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
        $q = strtolower(trim((string) ($arguments['title'] ?? '')));
        if ($q === '') {
            return ToolResult::error('Which task should I mark done?');
        }

        $store = new TaskStore();
        $open = array_filter(
            $store->all(),
            static fn (Task $t): bool => $t->getStatus() !== TaskStatus::Done->value && $t->getStatus() !== TaskStatus::Cancelled->value,
        );

        $match = null;
        foreach ($open as $t) {
            if (str_contains(strtolower($t->getTitle()), $q)) {
                $match = $t;
                break;
            }
        }

        if ($match === null) {
            return ToolResult::error('I couldn\'t find an open task matching "' . trim((string) ($arguments['title'] ?? '')) . '".');
        }

        $store->complete($match->getId());

        return ToolResult::text('Marked done: "' . $match->getTitle() . '". Nice.');
    }
}

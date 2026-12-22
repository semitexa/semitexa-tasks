<?php

declare(strict_types=1);

namespace Semitexa\Tasks\Application\Service;

use Semitexa\Tasks\Domain\Enum\TaskStatus;
use Semitexa\Tasks\Domain\Model\Task;
use Semitexa\Core\Tool\AsTool;
use Semitexa\Core\Tool\PartOfApp;
use Semitexa\Core\Tool\ToolConfirmation;
use Semitexa\Core\Tool\ToolArgumentPolicy;
use Semitexa\Core\Tool\ToolInterface;
use Semitexa\Core\Tool\ToolCall;
use Semitexa\Core\Tool\ToolResult;

/**
 * Answer "what are my tasks?" in the chat — a short readout of the open tasks
 * (title, status, and progress for anything running).
 */
#[PartOfApp(TasksSkill::class)]
#[AsTool(
    name: 'list-tasks',
    summary: 'Tell the user their open tasks.',
    useWhen: 'The user asks what tasks / to-dos they have, what is left, or their task status (e.g. "what are my tasks", "what\'s on my list", "які в мене задачі") and wants the answer in chat rather than opening the window.',
    avoidWhen: 'The user wants to OPEN the task manager window (use Tasks), ADD (create-task) or COMPLETE (complete-task) a task.',
    destructive: false,
    confirmation: ToolConfirmation::Never,
    argumentPolicy: ToolArgumentPolicy::None,
    surfaces: ['web'],
)]
final class ListTasksSkill implements ToolInterface
{
    public function call(array $arguments, ToolCall $call): ToolResult
    {
        // invoke() takes what the old skill executor let through: scalars and null.
        /** @var array<string, scalar|null> $scalars */
        $scalars = array_filter($arguments, static fn (mixed $value): bool => $value === null || is_scalar($value));

        return ToolResult::text($this->invoke($scalars));
    }

    /** @param array<string, scalar|null> $arguments */
    public function invoke(array $arguments): string
    {
        $open = array_filter(
            (new TaskStore())->all(),
            static fn (Task $t): bool => $t->getStatus() !== TaskStatus::Done->value && $t->getStatus() !== TaskStatus::Cancelled->value,
        );

        if ($open === []) {
            return 'You have no open tasks — all clear.';
        }

        $lines = [];
        foreach ($open as $t) {
            $status = TaskStatus::tryFrom($t->getStatus()) ?? TaskStatus::Todo;
            $suffix = $status === TaskStatus::InProgress ? ' (' . $t->getProgress() . '%)' : '';
            $lines[] = '• ' . $t->getTitle() . ' — ' . strtolower($status->label()) . $suffix;
        }

        $n = count($lines);

        return 'You have ' . $n . ' open task' . ($n === 1 ? '' : 's') . ":\n" . implode("\n", $lines);
    }
}

<?php

declare(strict_types=1);

namespace Semitexa\Tasks\Application\Service;

use Semitexa\Core\Tool\AsApp;

/**
 * The Tasks UI-skill: opens the task manager as a dialog (entry route
 * `/os/app/tasks`) — a live list of tasks with status, progress, deadlines and
 * start times. The planner routes "open my tasks" / "show my task list" here.
 *
 * Creating/completing tasks by intent is handled by the console planner skills
 * (create-task / complete-task / list-tasks), so "add a task…" works without
 * the window even being open.
 */
#[AsApp(
    name: 'Tasks',
    title: 'Tasks',
    entry: '/os/app/tasks',
    icon: 'list-checks',
    summary: 'Open the task manager — your task list with status, progress and deadlines.',
    useWhen: 'The user wants to see/open their tasks, task list, to-dos or the task manager — e.g. "open my tasks", "show my to-do list", "відкрий мої задачі".',
    avoidWhen: 'The user just wants to ADD or COMPLETE a task by voice without opening anything (the create-task / complete-task skills handle that).',
)]
final class TasksSkill
{
}

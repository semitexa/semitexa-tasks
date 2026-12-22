<?php

declare(strict_types=1);

namespace Semitexa\Tasks\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Semitexa\Core\Tool\AppCatalog;
use Semitexa\Tasks\Application\Payload\Request\TasksMutatePayload;
use Semitexa\Tasks\Application\Service\CompleteTaskSkill;
use Semitexa\Tasks\Application\Service\CreateTaskSkill;
use Semitexa\Tasks\Application\Service\ListTasksSkill;
use Semitexa\Tasks\Application\Service\TasksSkill;

/**
 * What goes off with the Tasks app when a site turns it off (tk-apps-carry-their-app).
 */
final class TasksAppPartsTest extends TestCase
{
    #[Test]
    public function every_part_says_its_app(): void
    {
        $parts = [
            CompleteTaskSkill::class => [null, 'Tasks'],
            CreateTaskSkill::class => [null, 'Tasks'],
            ListTasksSkill::class => [null, 'Tasks'],
            TasksMutatePayload::class => ['/os/app/tasks/mutate', 'Tasks'],
        ];
        $catalog = new AppCatalog(classes: [TasksSkill::class, ...array_keys($parts)]);
        $owners = [];
        foreach ($parts as $class => [$path]) {
            $owners[$class] = $catalog->appOf($class, $path);
        }

        self::assertSame(array_map(static fn (array $part): ?string => $part[1], $parts), $owners);
        self::assertSame([], $catalog->problems());
    }
}

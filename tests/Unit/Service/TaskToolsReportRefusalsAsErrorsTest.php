<?php

declare(strict_types=1);

namespace Semitexa\Tasks\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Semitexa\Core\Tool\ToolCall;
use Semitexa\Tasks\Application\Service\CompleteTaskSkill;
use Semitexa\Tasks\Application\Service\CreateTaskSkill;

/**
 * A task tool that does nothing says so as an error the caller can read, not
 * as a success with an apology in it (CodeRabbit, tasks#17). The old
 * executor still gets the same words through invoke().
 */
final class TaskToolsReportRefusalsAsErrorsTest extends TestCase
{
    #[Test]
    public function create_task_with_no_title_is_an_error(): void
    {
        $result = (new CreateTaskSkill())->call(['title' => '  '], new ToolCall('mcp'));

        self::assertTrue($result->isError);
        self::assertSame('What should the task be?', $result->text);
        self::assertSame('What should the task be?', (new CreateTaskSkill())->invoke([]));
    }

    #[Test]
    public function complete_task_with_no_title_is_an_error(): void
    {
        $result = (new CompleteTaskSkill())->call([], new ToolCall('mcp'));

        self::assertTrue($result->isError);
        self::assertSame('Which task should I mark done?', $result->text);
        self::assertSame('Which task should I mark done?', (new CompleteTaskSkill())->invoke(['title' => '']));
    }
}

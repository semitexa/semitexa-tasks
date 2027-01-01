<?php

declare(strict_types=1);

namespace Semitexa\Tasks\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Semitexa\Core\Tool\AsTool;
use Semitexa\Core\Tool\ToolConfirmation;
use Semitexa\Tasks\Application\Service\CompleteTaskSkill;
use Semitexa\Tasks\Application\Service\CreateTaskSkill;
use Semitexa\Tasks\Application\Service\ListTasksSkill;

/** The list is the whole site's: whoever asks the assistant for a change says yes to it, and reading needs no yes. */
final class TaskSkillsSayWhatTheyChangeTest extends TestCase
{
    /** @return iterable<string, array{class-string, bool, ToolConfirmation}> */
    public static function skills(): iterable
    {
        yield 'reading the list' => [ListTasksSkill::class, true, ToolConfirmation::Never];
        yield 'adding to it' => [CreateTaskSkill::class, false, ToolConfirmation::WhenMutating];
        yield 'marking one done' => [CompleteTaskSkill::class, false, ToolConfirmation::WhenMutating];
    }

    /** @param class-string $skill */
    #[Test]
    #[DataProvider('skills')]
    public function a_change_waits_for_a_yes_and_reading_does_not(string $skill, bool $readOnly, ToolConfirmation $confirmation): void
    {
        $tool = (new \ReflectionClass($skill))->getAttributes(AsTool::class)[0]->newInstance();

        self::assertSame([$readOnly, $confirmation], [$tool->readOnly, $tool->resolvedConfirmation]);
    }
}

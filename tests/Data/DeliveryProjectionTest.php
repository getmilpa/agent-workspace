<?php

/**
 * This file is part of milpa/agent-workspace — the agent's workspace inside a Milpa app.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/agent-workspace
 */

declare(strict_types=1);

namespace Milpa\AgentWorkspace\Tests\Data;

use Milpa\Agent\EffectObservation;
use Milpa\Agent\SessionStore;
use Milpa\AgentWorkspace\Data\DeliveryEvidence;
use Milpa\AgentWorkspace\Data\DesktopData;
use Milpa\AppRuntime\Agent\DeliveryScope;
use Milpa\AppRuntime\Agent\ObservedExecutor;
use Milpa\AppRuntime\Web\ScreenDrafts;
use Milpa\AppRuntime\Web\ScreenStore;
use Milpa\Container\DIContainer;
use Milpa\EventStore\Event;
use Milpa\EventStore\EventStoreInterface;
use Milpa\EventStore\InMemoryEventStore;
use Milpa\EventStore\ProjectedReplayInterface;
use Milpa\Runtime\Kernel;
use PHPUnit\Framework\TestCase;

final class DeliveryProjectionTest extends TestCase
{
    private const STREAM = 'agent-session:local';

    public function testAnInjectedSinkProjectsTheNamedStreamWithoutAFullRead(): void
    {
        $container = new DIContainer();
        $log = $this->createMockForIntersectionOfInterfaces([EventStoreInterface::class, ProjectedReplayInterface::class]);
        $log->expects(self::never())->method('replay');
        $log->expects(self::once())->method('replayWithoutPayload')->with('session.model_called', self::STREAM)
            ->willReturn([self::STREAM => [
                new Event(self::STREAM, 'session.model_called', [], 1),
                new Event(self::STREAM, 'session.run_terminated', ['reason' => 'done'], 2),
            ]]);
        $container->registerService(EventStoreInterface::class, $log);
        $container->registerService(DesktopData::class, new DesktopData($container));
        $sample = (new DeliveryEvidence(sys_get_temp_dir(), $container))->read('local');

        self::assertSame(['reason' => 'done'], $sample['termination']);
        self::assertSame('scope_missing', $sample['state']);
        self::assertFalse($sample['canDeclareExpectation']);
    }

    public function testALegacySinkKeepsItsOwnStreamContract(): void
    {
        $container = new DIContainer();
        $log = $this->createMock(EventStoreInterface::class);
        $log->expects(self::once())->method('replay')->with(self::STREAM)->willReturn([]);
        $container->registerService(EventStoreInterface::class, $log);
        $sample = (new DeliveryEvidence(sys_get_temp_dir(), $container))->read('local');
        self::assertTrue($sample['canDeclareExpectation']);
    }

    public function testAnExplicitSessionStoreWinsOverAnUnrelatedProjectingSink(): void
    {
        $container = new DIContainer();
        $other = $this->createMockForIntersectionOfInterfaces([EventStoreInterface::class, ProjectedReplayInterface::class]);
        $other->expects(self::never())->method('replayWithoutPayload');
        $other->expects(self::never())->method('replay');
        $log = new InMemoryEventStore();
        $log->append(new Event(self::STREAM, 'session.run_terminated', ['reason' => 'declared'], 1));
        $container->registerService(EventStoreInterface::class, $other);
        $container->registerService(SessionStore::class, new SessionStore($log));

        $sample = (new DeliveryEvidence(sys_get_temp_dir(), $container))->read('local');
        self::assertSame(['reason' => 'declared'], $sample['termination']);
    }

    public function testAChangedScopeSampleIsRejectedBeforeTheSdkObservation(): void
    {
        [$events, $projected] = $this->declared();
        $events[] = new Event(self::STREAM, 'session.run_terminated', ['reason' => 'new'], 99);
        $log = $this->createMockForIntersectionOfInterfaces([EventStoreInterface::class, ProjectedReplayInterface::class]);
        $log->expects(self::once())->method('replayWithoutPayload')->willReturn([self::STREAM => $projected]);
        $log->expects(self::once())->method('replay')->willReturn($events);
        $container = new DIContainer();
        $container->registerService(EventStoreInterface::class, $log);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Session changed before evidence collection');
        (new DeliveryEvidence(sys_get_temp_dir(), $container))->read('local');
    }

    public function testOnlyAStableDeclaredSessionMayProduceAnObservation(): void
    {
        $sample = $this->observe(false);
        self::assertSame('observed', $sample['state']);
        self::assertSame('src/View.php', $sample['declaration']['scope']['artifactPath']);
        self::assertFalse($sample['report']['readyForHumanReview']);
    }

    public function testAChangeConfinedToModelInputStillInvalidatesAnObservation(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Session changed during evidence collection');
        $this->observe(true);
    }

    /** @return array<string, mixed> */
    private function observe(bool $change): array
    {
        $root = sys_get_temp_dir() . '/sample-' . bin2hex(random_bytes(8));
        mkdir($root, 0700);
        try {
            [$events, $projected] = $this->declared();
            $kernel = Kernel::boot(['root' => $root, 'plugins' => []]);
            $container = $kernel->container();
            $container->registerService(Kernel::class, $kernel);
            $drafts = new ScreenDrafts(new ScreenStore($root . '/screens.json'), $root . '/drafts', static fn () => null, static fn () => 'build');
            $container->registerService(ScreenDrafts::class, $drafts);
            $log = $this->createMockForIntersectionOfInterfaces([EventStoreInterface::class, ProjectedReplayInterface::class]);
            $log->method('replayWithoutPayload')->willReturn([self::STREAM => $projected]);
            $reads = 0;
            $log->method('replay')->willReturnCallback(static function () use ($events, $change, &$reads): array {
                if (++$reads > 1 && $change) {
                    $events[1] = new Event(self::STREAM, 'session.model_called', ['messages' => ['changed']], 2, null);
                }

                return $events;
            });
            $container->registerService(EventStoreInterface::class, $log);

            return (new DeliveryEvidence($root, $container))->read('local');
        } finally {
            rmdir($root);
        }
    }

    /** @return array{list<Event>, list<Event>} */
    private function declared(): array
    {
        $log = new InMemoryEventStore();
        $session = new SessionStore($log);
        $session->start('local', 'Read evidence');
        $log->append(new Event(self::STREAM, 'session.model_called', ['messages' => ['original']], 2, null));
        $workspace = 'w123456789abc';
        $path = 'src/View.php';
        DeliveryScope::record($log, 'local', [
            'workspace' => $workspace, 'artifactPath' => $path,
            'test' => ['path' => 'tests', 'filter' => ''], 'screen' => ['name' => 'focus', 'type' => 'counter'],
        ], ObservedExecutor::unknown());
        $args = ['plugin' => 'Local', 'class' => 'View'];
        $log->append(new Event(self::STREAM, 'session.trial_run_recorded', [
            'operation' => 'edit', 'workspace' => $workspace, 'exit' => 0,
            'report' => [$path => ['status' => 'modified', 'sha256' => hash('sha256', 'sample')]],
            'arguments_digest' => EffectObservation::argumentsDigest($args),
        ], 4));
        $result = json_encode([
            'workspace' => $workspace, 'ran_in_trial' => true, 'applied' => false,
            'output' => ['ok' => true, 'verified' => 'sample', 'file' => $path],
            'changed' => [$path => 'modified'], 'to_apply' => ['operation' => 'sandbox:promote', 'arguments' => ['workspace' => $workspace]],
        ], \JSON_THROW_ON_ERROR);
        $log->append(new Event(self::STREAM, 'session.tool_called', [
            'tool' => 'edit', 'arguments' => $args, 'ok' => true, 'result' => $result,
            'awaitingConfirmation' => false, 'resultChars' => mb_strlen($result),
        ], 5));
        $events = $projected = $session->stream('local');
        $projected[1] = new Event(self::STREAM, 'session.model_called', [], 2, null);

        return [$events, $projected];
    }
}

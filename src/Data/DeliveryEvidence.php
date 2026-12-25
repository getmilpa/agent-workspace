<?php

/**
 * This file is part of Milpa Agent Workspace.
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency
 *
 * @license Apache-2.0
 */

declare(strict_types=1);

namespace Milpa\AgentWorkspace\Data;

use Milpa\Agent\SessionStore;
use Milpa\EventStore\{Event,EventStoreInterface,ProjectedReplayInterface};
use Milpa\AppRuntime\Agent\{AcceptanceEvidence,DeliveryExpectation,DeliveryScope};
use Milpa\AppRuntime\Operations\AgentOperations;
use Milpa\AppRuntime\Web\{ScreenDrafts,ScreenDraftOperations};
use Milpa\Interfaces\Di\DIContainerInterface;

/** Read native delivery evidence on demand; never cache or mutate the session. @internal */
final readonly class DeliveryEvidence
{
    /** Bind to the app root and its native services; no reads happen at construction. */
    public function __construct(private string $root, private DIContainerInterface $container)
    {
    }

    /**
     * Sample one trusted server-selected session; callers supply their authenticated context.
     *
     * @return array<string, mixed>
     */
    public function read(string $session): array
    {
        $ops = class_exists(DeliveryScope::class) && class_exists(AcceptanceEvidence::class) && class_exists(SessionStore::class)
            ? new AgentOperations($this->container)
            : null;
        // Test for an explicit store before the container can autowire one from its sink.
        $declared = $ops !== null && $this->container->getContainer()->has(SessionStore::class);
        $store = $ops?->sessionStore();
        if ($store === null) {
            return ['session' => $session, 'termination' => null, 'meaning' => 'sampled_observation_not_a_lock_or_approval',
                'state' => 'unavailable', 'declaration' => null, 'report' => null];
        }
        $projected = $declared ? null : $this->projection($ops, $session);
        $events = $projected ?? $store->stream($session);
        $declaration = DeliveryScope::read($events, $session);
        $supportsExpectation = class_exists(DeliveryExpectation::class);
        $expectation = $supportsExpectation ? DeliveryExpectation::read($events, $session) : null;
        $ends = array_values(array_filter($events, static fn ($e) => $e->type === 'session.run_terminated'));
        $base = [
            'session' => $session,
            'termination' => $ends[\count($ends) - 1]->payload ?? null,
            'meaning' => 'sampled_observation_not_a_lock_or_approval',
            'expectation' => $expectation,
            // Offer the initial form conservatively. The SDK still adjudicates every submission.
            'canDeclareExpectation' => $supportsExpectation && $events === [],
            'candidateSelection' => $declaration === null && $expectation !== null ? $this->candidate($events, $session) : null,
        ];
        if ($declaration === null) {
            return $base + ['state' => $expectation === null ? 'scope_missing' : 'awaiting_candidate', 'declaration' => null, 'report' => null];
        }
        $events = $projected === null ? $events : self::confirmed($store->stream($session), $projected);
        $scope = $declaration['scope'];
        $read = fn (): array => ['ok' => true, 'session' => $session] + AcceptanceEvidence::read(
            $this->root,
            $projected === null ? $store->stream($session) : ($this->projection($ops, $session) ?? $store->stream($session)),
            $scope['workspace'],
            $scope['test'],
            $scope['screen'],
            $this->container->get(ScreenDrafts::class)
        );
        $before = $read();
        $result = self::invoke($ops->operations(), 'acceptance:evidence', [
            'session' => $session, 'workspace' => $scope['workspace'], 'test' => $scope['test'], 'screen' => $scope['screen'],
        ]);
        if ($before !== $result || ($before['candidate']['artifact']['path'] ?? null) !== $scope['artifactPath']) {
            throw new \DomainException('Declared artifact or SDK operation mismatch');
        }
        $review = isset($before['screen']['revision']) ? self::invoke(
            $this->container->get(ScreenDraftOperations::class)->operations(),
            'screen:review',
            ['revision' => $before['screen']['revision']],
        ) : null;
        $after = $read();
        if (serialize($events) !== serialize($store->stream($session))) {
            throw new \DomainException('Session changed during evidence collection');
        }
        return $base + ['state' => 'observed', 'declaration' => $declaration,
            'evidence' => $before, 'review' => $review,
            'report' => FactualReport::fromSamples($before, $review, $after)];
    }

    /**
     * @param list<\Milpa\Command\Operation> $operations
     * @param array<string, mixed>           $input
     *
     * @return array<string, mixed>
     */
    private static function invoke(array $operations, string $name, array $input): array
    {
        $operation = current(array_filter($operations, static fn ($op) => $op->name === $name))
            ?: throw new \DomainException('SDK evidence operation unavailable');
        if (!\is_callable($operation->handler)) {
            throw new \DomainException('SDK evidence operation unavailable');
        }

        return ($operation->handler)($input);
    }

    /**
     * The five delivery readers consume declarations, trials, members and
     * terminations, never model input. A registered sink takes precedence over
     * the kernel file. A legacy store has only its original stream contract.
     *
     * @phpstan-impure The underlying store may change between SDK samples.
     *
     * @return list<Event>|null
     */
    private function projection(object $ops, string $session): ?array
    {
        if (!method_exists($ops, 'sessionLog') || !($log = $ops->sessionLog()) instanceof ProjectedReplayInterface) {
            return null;
        }
        if (!$this->container->has(EventStoreInterface::class) && $this->container->getContainer()->has(DesktopData::class)) {
            $data = $this->container->get(DesktopData::class);
            if ($data instanceof DesktopData && ($events = $data->deliveryEvents($this->root, $session)) !== null) {
                return $events;
            }
        }

        $stream = SessionStore::PREFIX . $session;

        return $log->replayWithoutPayload('session.model_called', $stream)[$stream] ?? [];
    }

    /**
     * A declared scope enters an independent SDK observation. Confirm the
     * projection first, then compare complete streams across that observation
     * to detect changes even in the omitted model input.
     *
     * @param list<Event> $events
     * @param list<Event> $projected
     *
     * @return list<Event>
     */
    private static function confirmed(array $events, array $projected): array
    {
        $sample = array_map(static fn (Event $event): Event => $event->type === 'session.model_called'
            ? new Event($event->streamId, $event->type, [], $event->seq, $event->recordedAt)
            : $event, $events);
        if (serialize($sample) !== serialize($projected)) {
            throw new \DomainException('Session changed before evidence collection');
        }

        return $events;
    }

    /**
     * Offer only the latest native edit candidate. The SDK verifies its physical state.
     *
     * @param list<\Milpa\EventStore\Event> $events
     *
     * @return array<string, mixed>|null
     */
    private function candidate(array $events, string $session): ?array
    {
        foreach (array_reverse($events) as $event) {
            if ($event->type === 'session.trial_run_recorded' && ($event->payload['operation'] ?? null) === 'edit') {
                try {
                    return DeliveryScope::forCandidate($this->root, $events, $session, $event->payload['workspace']);
                } catch (\InvalidArgumentException) {
                    // A stale candidate must not make an earlier edit selectable.
                    return null;
                }
            }
        }

        return null;
    }
}

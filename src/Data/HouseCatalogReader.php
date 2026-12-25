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

namespace Milpa\AgentWorkspace\Data;

use Milpa\AgentWorkspace\Controllers\PanelDoorController;
use Milpa\AppRuntime\Config\AgentEndpoint;
use Milpa\Attributes\PluginMetadata;
use Milpa\Interfaces\Di\DIContainerInterface;
use Milpa\Runtime\Config;
use Milpa\Runtime\Kernel;

/**
 * Reads booted-house metadata, authority frontiers, declared sequences, skills, roles,
 * live screens, and model/window configuration on behalf of {@see DesktopData}.
 */
final readonly class HouseCatalogReader
{
    public function __construct(private DIContainerInterface $container)
    {
    }

    /** Look up the booted kernel only when the optional reader class is installed. */
    public function kernel(?string $reader = null): ?Kernel
    {
        if ($reader !== null && !class_exists($reader)) {
            return null;
        }
        $kernel = $this->container->has(Kernel::class) ? $this->container->get(Kernel::class) : null;

        return $kernel instanceof Kernel ? $kernel : null;
    }

    /** Use the agent's read policy where available; older installations expose only the event store. */
    public static function sessionsAt(?string $file): ?\Milpa\Agent\SessionStore
    {
        if ($file === null || !is_file($file)
            || !class_exists(\Milpa\Agent\SessionStore::class) || !class_exists(\Milpa\EventStore\FileEventStore::class)) {
            return null;
        }

        return new \Milpa\Agent\SessionStore(
            class_exists(\Milpa\Agent\SessionFile::class)
                ? \Milpa\Agent\SessionFile::open($file)
                : new \Milpa\EventStore\FileEventStore($file),
        );
    }

    /**
     * Installed capabilities: every booted plugin declaring `#[PluginMetadata]`.
     *
     * @return list<array{name: string, version: string, type: string, author: string}>
     */
    public function capabilities(): array
    {
        $out = [];
        foreach ($this->kernel()?->plugins() ?? [] as $plugin) {
            foreach ((new \ReflectionClass($plugin))->getAttributes(PluginMetadata::class) as $attribute) {
                $meta = $attribute->newInstance();
                $out[] = ['name' => $meta->name, 'version' => $meta->version, 'type' => $meta->type, 'author' => $meta->author];
            }
        }

        return $out;
    }

    /**
     * Decisions declared orchestrator graphs are waiting on, judged for the reader when available.
     *
     * @return list<array<string, mixed>>
     *
     * @codeCoverageIgnore reads through to GraphRuns; exercised on a booted app, not by the standalone suite
     */
    public function pendingGraphDecisions(string $principal = ''): array
    {
        if (!class_exists(\Milpa\Orchestrator\Declaration\GraphRuns::class)
            || !$this->container->getContainer()->has(\Milpa\Orchestrator\Declaration\GraphRuns::class)) {
            return [];
        }

        $runs = $this->container->get(\Milpa\Orchestrator\Declaration\GraphRuns::class);
        if (!$runs instanceof \Milpa\Orchestrator\Declaration\GraphRuns) {
            return [];
        }

        $holds = $this->scopesOf($principal);
        $viewer = $holds === null ? null : $this->viewer($principal, $holds);
        $door = $viewer === null ? null : $this->doorOf(PanelDoorController::DECIDE, $principal, $holds);
        $rows = [];

        foreach ($runs->pending($viewer) as $row) {
            /** @var list<string> $options */
            $options = \is_array($row['options'] ?? null) ? array_values(array_filter($row['options'], 'is_string')) : [];
            $judged = \is_array($row['viewer'] ?? null) && \is_array($row['choices'] ?? null);

            $rows[] = [
                'graph' => (string) ($row['graph'] ?? ''),
                'instance' => (string) ($row['instance_id'] ?? ''),
                'question' => (string) ($row['gate_id'] ?? ''),
                'options' => $options,
                'requester' => (string) ($row['requester'] ?? ''),
            ] + ($judged ? ['choices' => $row['choices'], 'viewer' => $row['viewer'], 'door' => $door] : []);
        }

        return $rows;
    }

    /**
     * What a person's own session was refused and nobody can grant, keyed by the refused call's seq.
     *
     * @param (\Closure(string): mixed)|null $override
     *
     * @return array<int, array{seq: int, tool: string, plugin: ?string, permission: string}>
     */
    public function refusedToAPerson(string $agentSid, ?string $ledgerFile, string $frontierClass, ?\Closure $override): array
    {
        try {
            $rows = $override !== null
                ? $override($agentSid)
                : $this->askTheHouseWhatAPersonWasRefused($agentSid, $ledgerFile, $frontierClass);
        } catch (\Throwable) {
            return [];
        }
        $bySeq = [];
        foreach (\is_array($rows) ? $rows : [] as $row) {
            if (\is_array($row) && \is_int($row['seq'] ?? null) && \is_string($row['tool'] ?? null) && $row['tool'] !== ''
                && \is_string($row['permission'] ?? null) && $row['permission'] !== '') {
                $bySeq[$row['seq']] = [
                    'seq' => $row['seq'],
                    'tool' => $row['tool'],
                    'plugin' => \is_string($row['plugin'] ?? null) ? $row['plugin'] : null,
                    'permission' => $row['permission'],
                ];
            }
        }

        return $bySeq;
    }

    /**
     * Sessions of the seats this principal answers for, each with its open refusals.
     *
     * @return list<array{session: string, goal: string, seat: string, refusals: list<array{seq: int, tool: string, plugin: ?string, permission: string}>}>
     */
    public function seatFrontier(string $principal, ?string $ledgerFile, string $frontierClass): array
    {
        return $principal === '' ? [] : ($this->frontier($ledgerFile, $frontierClass)?->sessionsFor($principal) ?? []);
    }

    /**
     * Seats this principal answers for, enriched with capability holdings when supported by the runtime.
     *
     * @return list<array<string, mixed>>
     */
    public function seats(string $principal): array
    {
        $class = 'Milpa\\AppRuntime\\Identity\\ResidentSeat';
        $kernel = $principal === '' ? null : $this->kernel($class);
        if ($kernel === null) {
            return [];
        }
        $built = self::built($kernel);
        if ($built !== null && (new \ReflectionClass($class))->hasMethod('holdings')) {
            return $class::holdings($kernel->root(), $principal, $built);
        }

        return $class::seatsFor($kernel->root(), $principal);
    }

    /**
     * Sequences declared in `config/sequences.php`, paired with any active session pause.
     *
     * @param array<string, \Milpa\Agent\Session> $kernelRecords
     *
     * @return list<array{name: string, steps: list<string>, session: string, paused: bool, pending_operation: string, pending_question_id: string}>
     */
    public function declaredSequences(array $kernelRecords): array
    {
        $kernel = $this->kernel(\Milpa\AppRuntime\Sequence\DeclaredSequences::class);

        return $kernel === null ? [] : PendingDecision::sequences(
            \Milpa\AppRuntime\Sequence\DeclaredSequences::underRoot($kernel->root()),
            $kernelRecords,
        );
    }

    /**
     * Skills registered by this app (`<root>/skills/*​/SKILL.md`).
     *
     * @return list<array{name: string, description: string, model_invocable: bool, user_invocable: bool}>
     *
     * @codeCoverageIgnore reads through to the app-runtime SkillRegistry; exercised on a booted app
     */
    public function skills(): array
    {
        $kernel = $this->kernel(\Milpa\AppRuntime\Agent\Skill\SkillRegistry::class);
        if ($kernel === null) {
            return [];
        }

        return array_map(
            static fn (\Milpa\AppRuntime\Agent\Skill\Skill $skill): array => [
                'name' => $skill->name,
                'description' => $skill->description,
                'model_invocable' => $skill->modelInvocable,
                'user_invocable' => $skill->userInvocable,
            ],
            (new \Milpa\AppRuntime\Agent\Skill\SkillRegistry($kernel->root()))->all(),
        );
    }

    /**
     * Specialist agent roles declared in `<root>/.milpa/agents/*.md`.
     *
     * @return list<array{name: string, produces: string, deny: list<string>, skills: list<string>}>
     *
     * @codeCoverageIgnore reads through to the app-runtime RoleRegistry; exercised on a booted app
     */
    public function roles(): array
    {
        $kernel = $this->kernel(\Milpa\AppRuntime\Agent\Role\RoleRegistry::class);
        if ($kernel === null) {
            return [];
        }

        $registry = new \Milpa\AppRuntime\Agent\Role\RoleRegistry();
        $registry->loadFrom($kernel->root() . '/.milpa/agents');

        $out = [];
        foreach ($registry->all() as $role) {
            $row = $role->toArray();
            $out[] = [
                'name' => \is_string($row['name'] ?? null) ? $row['name'] : '',
                'produces' => \is_string($row['produces'] ?? null) ? $row['produces'] : '',
                'deny' => array_values(array_filter(\is_array($row['deny'] ?? null) ? $row['deny'] : [], 'is_string')),
                'skills' => array_values(array_filter(\is_array($row['skills'] ?? null) ? $row['skills'] : [], 'is_string')),
            ];
        }

        return $out;
    }

    /**
     * Live screens declared by the app (`ScreenStore`).
     *
     * @return list<array{name: string, type: string, served_at: string}>
     *
     * @codeCoverageIgnore reads through to the app-runtime ScreenStore; exercised on a booted app
     */
    public function declaredScreens(): array
    {
        $kernel = $this->kernel(\Milpa\AppRuntime\Web\ScreenStore::class);
        if ($kernel === null) {
            return [];
        }

        return array_map(
            static fn (array $row): array => ['name' => $row['name'], 'type' => $row['type'], 'served_at' => $row['servedAt']],
            \Milpa\AppRuntime\Web\ScreenStore::fromConfig($this->liveConfig(), $kernel->root())->catalogue(),
        );
    }

    /** Screen draft review route when ScreenDrafts is registered in the container. */
    public function screenReviewRoute(): ?string
    {
        return $this->container->has('Milpa\\AppRuntime\\Web\\ScreenDrafts') ? $this->liveRoute() . '/review' : null;
    }

    /** Mounted live wire base route (`live.route`, default `/live`). */
    public function liveRoute(): string
    {
        $route = $this->liveConfig()['route'] ?? null;

        return \is_string($route) && $route !== '' ? $route : '/live';
    }

    /**
     * Declared model and endpoint metadata from `AgentEndpoint` without touching the wire.
     *
     * @return array{model: null|string, endpoint: null|string, model_from: string, endpoint_from: string}
     */
    public function model(): array
    {
        $config = $this->config();
        if (!class_exists(AgentEndpoint::class)) {
            return ['model' => null, 'endpoint' => null, 'model_from' => 'none', 'endpoint_from' => 'none'];
        }

        return [
            'model' => AgentEndpoint::model($config),
            'endpoint' => AgentEndpoint::baseUrl($config),
            'model_from' => AgentEndpoint::modelSource($config),
            'endpoint_from' => AgentEndpoint::baseUrlSource($config),
        ];
    }

    /** Declared context window from config or environment, or 0 when undeclared. */
    public function declaredWindow(): int
    {
        $declared = $this->config()?->get('agent.contextTokens');
        if ((\is_int($declared) || (\is_string($declared) && ctype_digit($declared))) && (int) $declared > 0) {
            return (int) $declared;
        }

        $environment = getenv('MILPA_AGENT_CONTEXT_TOKENS');

        return \is_string($environment) && ctype_digit($environment) ? (int) $environment : 0;
    }

    /** Whether a live process holds the run lease for session `$id`, or null when unavailable. */
    public function running(string $id, string $runLeaseClass): ?bool
    {
        $kernel = $this->kernel();
        $held = [$runLeaseClass, 'held'];
        if ($id === '' || $kernel === null || !\is_callable($held)) {
            return null;
        }

        return (bool) $held($kernel->root(), $id);
    }

    /**
     * @codeCoverageIgnore reads through to app-runtime's frontier; exercised on a booted app
     */
    private function askTheHouseWhatAPersonWasRefused(string $agentSid, ?string $ledgerFile, string $frontierClass): mixed
    {
        return method_exists($frontierClass, 'refusedToAPerson')
            ? $this->frontier($ledgerFile, $frontierClass)?->refusedToAPerson($agentSid) ?? []
            : [];
    }

    private function frontier(?string $ledgerFile, string $frontierClass): ?\Milpa\AppRuntime\Agent\SeatFrontier
    {
        $kernel = $this->kernel($frontierClass);
        $sessions = $kernel === null ? null : self::sessionsAt($ledgerFile);

        return $sessions !== null
            ? $frontierClass::forRoot($kernel->root(), $sessions, self::built($kernel))
            : null;
    }

    private static function built(Kernel $kernel): ?object
    {
        $class = 'Milpa\\AppRuntime\\Agent\\BuiltCapabilities';

        return class_exists($class) ? $class::of($kernel) : null;
    }

    /**
     * @return list<string>|null
     *
     * @codeCoverageIgnore reads through to app-runtime's enrollment ledger; exercised on a booted app
     */
    private function scopesOf(string $principal): ?array
    {
        $ledger = 'Milpa\\AppRuntime\\Identity\\FileEnrollmentStore';
        $line = 'Milpa\\AppRuntime\\Identity\\EnrollmentLine';
        $kernel = $this->kernel();
        if ($principal === '' || $kernel === null || !class_exists($ledger) || !class_exists($line)) {
            return null;
        }
        $key = $line::keyOf($principal);

        return $key === null ? null : (new $ledger(rtrim($kernel->root(), '/') . '/storage/identity/enrollments.json'))->scopesFor($key);
    }

    /**
     * @param list<string> $holds
     *
     * @codeCoverageIgnore builds milpa/orchestrator's Caller; exercised on a booted app
     */
    private function viewer(string $principal, array $holds): ?object
    {
        $caller = 'Milpa\\Orchestrator\\Declaration\\Caller';
        if (!class_exists($caller) || !class_exists(\Milpa\Command\InvocationContext::class) || !class_exists(\Milpa\ToolRuntime\Contracts\ToolContext::class)) {
            return null;
        }

        return new $caller(
            new \Milpa\Command\InvocationContext(actor: 'actor:' . $principal, verified: true, channel: 'web'),
            \Milpa\ToolRuntime\Contracts\ToolContext::web($principal, $holds),
        );
    }

    /**
     * @param list<string> $holds
     *
     * @return array{may: bool, needs: list<string>}|null
     *
     * @codeCoverageIgnore reads the app's own catalogue; exercised on a booted app
     */
    private function doorOf(string $operation, string $principal, array $holds): ?array
    {
        $offered = PanelDoorController::offered($this->container, $operation);

        return $offered === null ? null : [
            'may' => $offered->scopes === [] || \Milpa\ToolRuntime\Contracts\ToolContext::web($principal, $holds)->hasAnyScope($offered->scopes),
            'needs' => $offered->scopes,
        ];
    }

    /** @return array<string, mixed> */
    private function liveConfig(): array
    {
        $live = $this->config()?->get('live');

        return \is_array($live) ? $live : [];
    }

    private function config(): ?Config
    {
        $config = $this->container->has(Config::class) ? $this->container->get(Config::class) : null;

        return $config instanceof Config ? $config : null;
    }
}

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

use Milpa\AgentWorkspace\Live\ShellEventLog;
use Milpa\Interfaces\Di\DIContainerInterface;

/**
 * The Desktop's data seam — real data the screens consume from the booted house,
 * agent session ledger, on-disk session store, and shared {@see ShellEventLog}.
 *
 * @phpstan-import-type Summary from LedgerSession
 * @phpstan-import-type Verdict from LedgerSession
 */
final class DesktopData
{
    /** Named as a string: milpa/app-runtime owns the run's lease, and this package does not require it. */
    public const string RUN_LEASE = 'Milpa\\AppRuntime\\Agent\\RunLease';

    /** Who answers {@see running()} — the runtime's lease, or a test's stand-in with the same static `held()`. */
    private static string $runLease = self::RUN_LEASE;

    /** Named as a string: milpa/app-runtime owns the frontier, and this package does not require it. */
    public const string FRONTIER = 'Milpa\\AppRuntime\\Agent\\SeatFrontier';

    /** Class queried for personal refusals at runtime. */
    private static string $frontier = self::FRONTIER;

    /** @var (\Closure(string): mixed)|null */
    private static ?\Closure $personFrontier = null;

    /** The permission modes a turn carries. */
    private const array MODES = ['ask', 'acknowledge', 'auto'];

    private readonly HouseCatalogReader $house;

    /** @var array<string, DesktopLedger> */
    private array $readings = [];

    private ?string $selectedId = null;

    /** @var list<string>|null */
    private ?array $panelSessionIds = null;

    public function __construct(
        DIContainerInterface $container,
        private readonly ?ShellEventLog $log = null,
        private readonly string $sessionsPath = '',
        private readonly ?DesktopStore $store = null,
        private readonly ?string $ledgerPath = null,
    ) {
        $this->house = new HouseCatalogReader($container);
    }

    /**
     * Thread of one agent session replayed from the ledger, annotated with any personal refusals.
     *
     * @return list<array<string, mixed>>
     */
    public function transcript(string $agentSid): array
    {
        $file = $this->ledgerFile();
        if ($agentSid === '' || $file === null || !is_file($file)) {
            return [];
        }
        $rows = $this->reading($file)?->rows($agentSid) ?? LedgerRows::transcript($file, $agentSid);

        return LedgerTranscript::rows(
            $rows,
            $this->house->refusedToAPerson($agentSid, $file, self::$frontier, self::$personFrontier),
        );
    }

    /**
     * Name who answers what a person's own session was refused — null restores the house's frontier.
     *
     * @param (\Closure(string): mixed)|null $reader
     *
     * @internal
     */
    public static function usePersonFrontier(?\Closure $reader): void
    {
        self::$personFrontier = $reader;
    }

    /**
     * Share only the kernel's own ledger with its delivery reader.
     *
     * @internal
     *
     * @return list<\Milpa\EventStore\Event>|null
     */
    public function deliveryEvents(string $root, string $session): ?array
    {
        $file = $this->kernelLedger();

        return $file === $root . '/var/agent-sessions.jsonl' ? $this->reading($file)?->projected($session) : null;
    }

    /**
     * Every session the agent's ledger holds, folded by {@see LedgerSession}.
     *
     * @return array<string, Summary>
     */
    public function ledgerSessions(): array
    {
        $file = $this->ledgerFile() ?? '';

        return $this->reading($file)->summaries ?? LedgerSession::all($file);
    }

    /**
     * One agent session as the ledger tells it, or `null` when absent.
     *
     * @return Summary|null
     */
    public function session(string $id): ?array
    {
        return $this->ledgerSessions()[$id] ?? null;
    }

    /** Whether the current id names an existing session in the ledger or store. */
    public function hasSession(): bool
    {
        $id = $this->currentSessionId();

        return $id !== '' && ($this->session($id) !== null || $this->storeRecord($id) !== null);
    }

    /**
     * Persisted Desktop settings, or an empty array if none saved.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return $this->store?->settings() ?? [];
    }

    /**
     * Installed capabilities: every booted plugin declaring `#[PluginMetadata]`.
     *
     * @return list<array{name: string, version: string, type: string, author: string}>
     */
    public function capabilities(): array
    {
        return $this->house->capabilities();
    }

    /**
     * Decisions declared graphs are waiting on.
     *
     * @return list<array<string, mixed>>
     *
     * @codeCoverageIgnore reads through to GraphRuns; exercised on a booted app
     */
    public function pendingGraphDecisions(string $principal = ''): array
    {
        return $this->house->pendingGraphDecisions($principal);
    }

    /**
     * Decisions inbox: every session with a parked agent question across all sessions.
     *
     * @return list<array{session: string, goal: string, question: string, operation: string, reason: string, sequence: string, question_id: string, lands?: list<array{path: string, status: string}>, digest?: string}>
     */
    public function pendingDecisions(): array
    {
        return PendingDecision::inbox($this->kernelRecords());
    }

    /**
     * Sessions of the seats this principal answers for, each with its open refusals.
     *
     * @return list<array{session: string, goal: string, seat: string, refusals: list<array{seq: int, tool: string, plugin: ?string, permission: string}>}>
     */
    public function seatFrontier(string $principal): array
    {
        return $this->house->seatFrontier($principal, $this->ledgerFile(), self::$frontier);
    }

    /**
     * Seats this principal answers for, with capability holdings when supported.
     *
     * @return list<array<string, mixed>>
     */
    public function seats(string $principal): array
    {
        return $this->house->seats($principal);
    }

    /**
     * Session ids whose seat this principal answers for.
     *
     * @return list<string>
     */
    public function seatSessionIds(string $principal): array
    {
        return array_column($this->seatFrontier($principal), 'session');
    }

    /**
     * Sequences declared in `config/sequences.php`, paired with any active session pause.
     *
     * @return list<array{name: string, steps: list<string>, session: string, paused: bool, pending_operation: string, pending_question_id: string}>
     */
    public function declaredSequences(): array
    {
        return $this->house->declaredSequences($this->kernelRecords());
    }

    /**
     * Skills registered by this app.
     *
     * @return list<array{name: string, description: string, model_invocable: bool, user_invocable: bool}>
     *
     * @codeCoverageIgnore reads through to app-runtime SkillRegistry; exercised on a booted app
     */
    public function skills(): array
    {
        return $this->house->skills();
    }

    /**
     * Composer commands: house commands plus user-invocable skills.
     *
     * @return list<array{name: string, kind: string, description: string, usage: string, method: string}>
     */
    public function commands(): array
    {
        return self::commandsFor($this->skills());
    }

    /**
     * The house's own commands offered even without user-invocable skills.
     *
     * @return list<array{name: string, kind: string, description: string, usage: string, method: string}>
     */
    public static function houseCommands(): array
    {
        return [
            ['name' => 'goal', 'kind' => 'house', 'description' => "Set, show or clear the session's standing goal", 'usage' => '/goal <text> | /goal clear | /goal', 'method' => 'POST'],
            ['name' => 'mode', 'kind' => 'house', 'description' => 'Choose how much the agent asks', 'usage' => '/mode ask|acknowledge|auto', 'method' => 'POST'],
            ['name' => 'help', 'kind' => 'house', 'description' => 'List the commands this composer understands', 'usage' => '/help', 'method' => ''],
        ];
    }

    /**
     * House commands followed by one `/<name>` per valid user-invocable skill.
     *
     * @param list<array{name: string, description: string, model_invocable: bool, user_invocable: bool}> $skills
     *
     * @return list<array{name: string, kind: string, description: string, usage: string, method: string}>
     */
    public static function commandsFor(array $skills): array
    {
        $commands = array_column(self::houseCommands(), null, 'name');
        foreach ($skills as $skill) {
            if (!$skill['user_invocable'] || preg_match('/^[a-z0-9-]+$/', $skill['name']) !== 1 || isset($commands[$skill['name']])) {
                continue;
            }
            $commands[$skill['name']] = [
                'name' => $skill['name'],
                'kind' => 'skill',
                'description' => $skill['description'],
                'usage' => '/' . $skill['name'] . ' [args]',
                'method' => 'GET',
            ];
        }

        return array_values($commands);
    }

    /**
     * Specialist agent roles declared by this app.
     *
     * @return list<array{name: string, produces: string, deny: list<string>, skills: list<string>}>
     *
     * @codeCoverageIgnore reads through to app-runtime RoleRegistry; exercised on a booted app
     */
    public function roles(): array
    {
        return $this->house->roles();
    }

    /**
     * Live screens declared by this app.
     *
     * @return list<array{name: string, type: string, served_at: string}>
     *
     * @codeCoverageIgnore reads through to app-runtime ScreenStore; exercised on a booted app
     */
    public function declaredScreens(): array
    {
        return $this->house->declaredScreens();
    }

    /** Screen draft review route when ScreenDrafts is registered in the container. */
    public function screenReviewRoute(): ?string
    {
        return $this->house->screenReviewRoute();
    }

    /** Mounted live wire base route (`live.route`, default `/live`). */
    public function liveRoute(): string
    {
        return $this->house->liveRoute();
    }

    /**
     * Declared model and endpoint metadata from `AgentEndpoint` (greenhouse decisions/0266).
     *
     * This method never reads the nonexistent `agent.base_url` key, never falls back to a lab machine
     * address, and never hardcodes a default like `qwen3`: unresolved config stays `null`, and the
     * surface never asks the provider on the wire during paint.
     *
     * @return array{model: null|string, endpoint: null|string, model_from: string, endpoint_from: string}
     */
    public function model(): array
    {
        return $this->house->model();
    }

    /**
     * App sessions merged from ledger first, then on-disk session store.
     *
     * @return list<array{id: string, goal: string, state: string}>
     */
    public function sessions(): array
    {
        $out = array_map(static fn (array $record): array => [
            'id' => $record['id'],
            'goal' => $record['goal'] ?: '(no goal recorded)',
            'state' => $record['state'],
        ], $this->ledgerSessions());
        foreach ($this->sessionFiles() as $file) {
            $s = $this->readJson($file);
            $id = $this->str($s['id'] ?? null) ?: basename($file, '.json');
            $out[$id] ??= [
                'id' => $id,
                'goal' => $this->str($s['goal'] ?? $s['objective'] ?? $s['title'] ?? null) ?: '(no goal recorded)',
                'state' => $this->str($s['state'] ?? $s['status'] ?? null) ?: 'idle',
            ];
        }

        return array_values($this->panelSessionIds === null ? $out : array_intersect_key($out, array_flip($this->panelSessionIds)));
    }

    /** Select from authenticated server context and share that resolution with composed surfaces. */
    public function selectForPanel(\Milpa\Live\ValueObjects\ComponentContext $context): \Milpa\AgentWorkspace\Admin\PanelSession
    {
        $selection = \Milpa\AgentWorkspace\Admin\PanelSession::fromContext($context, $this->store, $this->seatSessionIds($context->principal ?? ''));
        $this->panelSessionIds = $selection->allowed;
        $this->selectedId = $selection->id ?? '';

        return $selection;
    }

    /** Select the active session by id when well-formed. */
    public function select(string $id): void
    {
        if (preg_match('/^[0-9A-Za-z][0-9A-Za-z_:.-]{0,63}$/', $id) === 1) {
            $this->selectedId = $id;
        }
    }

    /** Current session's addressable id: selected, first store file, last ledger stream, or ''. */
    public function currentSessionId(): string
    {
        if ($this->selectedId !== null) {
            return $this->selectedId;
        }
        $files = $this->sessionFiles();

        return $files === [] ? (string) array_key_last($this->ledgerSessions()) : basename($files[0], '.json');
    }

    /**
     * Current session's counters (`turns`, `steps`, `tokens`, `tool_calls`, `state`).
     *
     * @return array{turns: int, steps: int, tokens: int, tool_calls: int, state: string}
     */
    public function counters(): array
    {
        $id = $this->currentSessionId();
        $record = $this->session($id);
        if ($record !== null) {
            $state = (string) $record['state'];

            return [
                'turns' => (int) $record['turns'],
                'steps' => (int) $record['steps'],
                'tokens' => (int) $record['tokens'],
                'tool_calls' => (int) $record['tool_calls'],
                'state' => $state === 'working' && $this->running($id) === false ? 'interrupted' : $state,
            ];
        }
        $s = $this->currentSession();

        return [
            'turns' => $this->int($s['turns'] ?? null),
            'steps' => $this->int($s['steps'] ?? null) ?: \count($this->audit()),
            'tokens' => $this->int($s['tokens'] ?? null),
            'tool_calls' => $this->int($s['tool_calls'] ?? $s['toolCalls'] ?? null),
            'state' => $this->str($s['state'] ?? $s['status'] ?? null) ?: 'idle',
        ];
    }

    /** Whether a process currently holds the run lease for session `$id`, or null when unavailable. */
    public function running(string $id): ?bool
    {
        return $this->house->running($id, self::$runLease);
    }

    /**
     * Name the class that answers whether a session's run is alive — null restores the runtime's.
     *
     * @internal
     */
    public static function useRunLease(?string $class): void
    {
        self::$runLease = $class ?? self::RUN_LEASE;
    }

    /** Permission mode for the composer's next turn: recorded on session, else saved setting, else `ask`. */
    public function mode(): string
    {
        $recorded = $this->session($this->currentSessionId())['mode'] ?? '';
        if (\in_array($recorded, self::MODES, true)) {
            return $recorded;
        }
        $saved = $this->settings()['mode'] ?? null;

        return \in_array($saved, self::MODES, true) ? $saved : 'ask';
    }

    /**
     * Context window usage (`tokens`, `window`, `used_pct`, `free`).
     *
     * @return array{tokens: int, window: int, used_pct: int, free: int}
     */
    public function context(): array
    {
        $record = $this->session($this->currentSessionId());
        $tokens = $record['context_tokens'] ?? $this->counters()['tokens'];
        $window = $record['window'] ?? $this->house->declaredWindow();

        return [
            'tokens' => $tokens,
            'window' => $window,
            'used_pct' => $window > 0 ? min(100, (int) round($tokens / $window * 100)) : 0,
            'free' => max(0, $window - $tokens),
        ];
    }

    /**
     * House's closure verdict on the current session's last leg, or null.
     *
     * @return Verdict|null
     */
    public function closure(): ?array
    {
        return $this->session($this->currentSessionId())['closure'] ?? null;
    }

    /**
     * Current session's work board items.
     *
     * @return list<array{title: string, status: string, origin: string, draggable: bool}>
     */
    public function work(): array
    {
        $record = $this->session($this->currentSessionId());
        if ($record !== null) {
            return array_map(static fn (array $item): array => $item + ['draggable' => false], $record['work']);
        }
        $session = $this->currentSession();
        $items = $session['work'] ?? $session['todo'] ?? null;

        return !\is_array($items) ? [] : array_map(fn (array $item): array => [
            'title' => $this->str($item['title'] ?? $item['text'] ?? null) ?: '(untitled)',
            'status' => $this->str($item['status'] ?? null) ?: 'pending',
            'origin' => $this->str($item['origin'] ?? null) ?: 'planned',
            'draggable' => true,
        ], array_values(array_filter($items, 'is_array')));
    }

    /**
     * Audit facts — session ledger activity when available, else shell event log.
     *
     * @return list<array{seq: int, type: string, data: string}>
     */
    public function audit(): array
    {
        return $this->session($this->currentSessionId())['activity'] ?? array_map(static fn (array $entry): array => [
            'seq' => $entry['id'],
            'type' => $entry['event']->type,
            'data' => $entry['event']->toJson(),
        ], $this->log?->since(0) ?? []);
    }

    /**
     * Estimated token budget breakdown by window message class.
     *
     * @return list<array{class: string, messages: int, est_tokens: int}>
     */
    public function tokenBudget(string $agentSessionId = ''): array
    {
        $session = $agentSessionId === '' ? null : HouseCatalogReader::sessionsAt($this->kernelLedger())?->load($agentSessionId);
        $byClass = [];
        foreach ($session?->classifiedWindow() ?? [] as $message) {
            $class = $message['class'];
            $byClass[$class] ??= ['class' => $class, 'messages' => 0, 'est_tokens' => 0];
            ++$byClass[$class]['messages'];
            $byClass[$class]['est_tokens'] += (int) ceil(mb_strlen($message['content']) / 4);
        }

        return array_values($byClass);
    }

    /**
     * Whole snapshot read by the Desktop.
     *
     * @return array{
     *     capabilities: list<array{name: string, version: string, type: string, author: string}>,
     *     model: array{model: ?string, endpoint: ?string, model_from: string, endpoint_from: string},
     *     settings: array<string, mixed>,
     *     sessions: list<array{id: string, goal: string, state: string}>,
     *     counters: array{turns: int, steps: int, tokens: int, tool_calls: int, state: string},
     *     context: array{tokens: int, window: int, used_pct: int, free: int},
     *     work: list<array{title: string, status: string, origin: string, draggable: bool}>,
     *     audit: list<array{seq: int, type: string, data: string}>
     * }
     */
    public function toArray(): array
    {
        return [
            'capabilities' => $this->capabilities(),
            'model' => $this->model(),
            'settings' => $this->settings(),
            'sessions' => $this->sessions(),
            'counters' => $this->counters(),
            'context' => $this->context(),
            'work' => $this->work(),
            'audit' => $this->audit(),
        ];
    }

    /**
     * Files a promotion's claim says it lands and the digest its approval covers.
     *
     * @param array<mixed> $claim
     *
     * @return array{lands?: list<array{path: string, status: string}>, digest?: string}
     */
    public static function whatItLands(array $claim): array
    {
        if (!\is_array($claim['lands'] ?? null)) {
            return [];
        }
        $lands = [];
        foreach ($claim['lands'] as $file) {
            if (\is_array($file) && \is_string($file['path'] ?? null)) {
                $lands[] = ['path' => $file['path'], 'status' => \is_string($file['status'] ?? null) ? $file['status'] : ''];
            }
        }

        return ['lands' => $lands, 'digest' => \is_string($claim['digest'] ?? null) ? $claim['digest'] : ''];
    }

    private function reading(string $file): ?DesktopLedger
    {
        clearstatcache(true, $file);
        if ($file === '' || !class_exists(\Milpa\Agent\SessionFile::class) || ($stat = @stat($file)) === false) {
            return null;
        }
        $version = [$stat['dev'], $stat['ino'], $stat['size'], $stat['mtime'], $stat['ctime']];
        $previous = $this->readings[$file] ?? null;

        return $this->readings[$file] = $previous?->version === $version ? $previous : new DesktopLedger($file, $version);
    }

    /** @return array<string, \Milpa\Agent\Session> */
    private function kernelRecords(): array
    {
        $file = $this->kernelLedger() ?? '';

        return $this->reading($file)?->sessions() ?? HouseCatalogReader::sessionsAt($file)?->loadAll() ?? [];
    }

    private function ledgerFile(): ?string
    {
        return $this->ledgerPath ?? $this->kernelLedger();
    }

    private function kernelLedger(): ?string
    {
        $kernel = $this->house->kernel();

        return $kernel !== null ? $kernel->root() . '/var/agent-sessions.jsonl' : null;
    }

    /** @return list<string> */
    private function sessionFiles(): array
    {
        $files = is_dir($this->sessionsPath) ? (glob(rtrim($this->sessionsPath, '/') . '/*.json') ?: []) : [];
        sort($files);

        return $files;
    }

    /** @return array<string, mixed> */
    private function currentSession(): array
    {
        $id = $this->currentSessionId();

        return $id === '' ? [] : ($this->session($id) ?? $this->storeRecord($id) ?? []);
    }

    /** @return array<string, mixed>|null */
    private function storeRecord(string $id): ?array
    {
        $file = rtrim($this->sessionsPath, '/') . '/' . $id . '.json';

        return \in_array($file, $this->sessionFiles(), true) ? $this->readJson($file) : null;
    }

    /** @return array<string, mixed> */
    private function readJson(string $file): array
    {
        $raw = is_file($file) ? (string) file_get_contents($file) : '';
        $decoded = $raw === '' ? null : json_decode($raw, true);

        return \is_array($decoded) ? $decoded : [];
    }

    private function str(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}

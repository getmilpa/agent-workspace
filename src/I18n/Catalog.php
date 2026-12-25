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

namespace Milpa\AgentWorkspace\I18n;

/**
 * The Desktop's human-facing copy, by key, in English (default) and Spanish.
 *
 * The shell asks for a key and the catalog answers in the declared locale (`workspace.locale`), falling
 * back to English, and to the key itself when nobody wrote it.
 */
final class Catalog
{
    public const DEFAULT_LOCALE = 'en';

    /** @var array<string, array<string, string>> */
    private const MESSAGES = [
        'en' => EnglishMessages::MESSAGES + [
            'settings.write.no_policy_command' => 'php bin/coa capabilities:enable milpa/auth --sign',
            'conn.degraded.command' => 'php bin/coa stack',
        ],
        'es' => SpanishMessages::MESSAGES + [
            'settings.write.no_policy_command' => 'php bin/coa capabilities:enable milpa/auth --sign',
            'conn.degraded.command' => 'php bin/coa stack',
        ],
    ];

    private string $locale;

    public function __construct(string $locale = self::DEFAULT_LOCALE)
    {
        $this->locale = isset(self::MESSAGES[$locale]) ? $locale : self::DEFAULT_LOCALE;
    }

    /** The message for a key in the catalog's locale, with `sprintf` arguments applied; the key itself when unknown. */
    public function tr(string $key, string ...$args): string
    {
        $message = self::MESSAGES[$this->locale][$key] ?? self::MESSAGES[self::DEFAULT_LOCALE][$key] ?? $key;

        return $args === [] ? $message : vsprintf($message, $args);
    }

    /** True when the catalog knows the key in its locale or in English. */
    public function has(string $key): bool
    {
        return isset(self::MESSAGES[$this->locale][$key]) || isset(self::MESSAGES[self::DEFAULT_LOCALE][$key]);
    }

    /** The locale this catalog answers in. */
    public function locale(): string
    {
        return $this->locale;
    }

    /**
     * Every message of the catalog's locale, English filling the gaps.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        return self::MESSAGES[$this->locale] + self::MESSAGES[self::DEFAULT_LOCALE];
    }

    /**
     * The locales the catalog carries.
     *
     * @return list<string>
     */
    public static function locales(): array
    {
        return array_keys(self::MESSAGES);
    }
}

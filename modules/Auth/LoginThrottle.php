<?php
/**
 * Login throttle
 *
 * Counts failed sign-ins per visitor address and refuses further tries for a
 * while once there are too many: guessing a password by trial becomes slow.
 *
 * @package Lemur\Auth
 */

declare(strict_types=1);

namespace Lemur\Auth;

/**
 * Temporary lock-out after repeated failed sign-ins
 */
class LoginThrottle
{
    public const MAX_FAILURES = 5;
    public const LOCK_MINUTES = 15;

    private const TRANSIENT_PREFIX = 'lemur_login_failures_';

    public static function isLocked(): bool
    {
        return (int) get_transient(self::key()) >= self::MAX_FAILURES;
    }

    /**
     * Two tries at the same instant can count as one: the limit is then passed
     * by a try or two, never lifted.
     */
    public static function recordFailure(): void
    {
        set_transient(self::key(), (int) get_transient(self::key()) + 1, self::LOCK_MINUTES * MINUTE_IN_SECONDS);
    }

    public static function clear(): void
    {
        delete_transient(self::key());
    }

    /**
     * Keyed on the connecting address only: forwarding headers are set by the
     * visitor and would let anyone pick a fresh counter. Hashed, so that no
     * address is stored.
     */
    private static function key(): string
    {
        $address = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        return self::TRANSIENT_PREFIX . substr(hash_hmac('sha256', $address, wp_salt('nonce')), 0, 32);
    }
}

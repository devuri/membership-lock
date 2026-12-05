<?php

declare(strict_types=1);

/*
 * This file is part of the Membership Lock plugin.
 *
 * Minimum supported PHP version: 7.4 (also tested on 8.x).
 *
 * Design business logic to be testable without WordPress or WooCommerce.
 * WordPress-specific integration (hooks, options, meta) is tested separately.
 * Limit WordPress usage to thin integration layers tested separately.
 *
 * See the Coding Standards and Testing Guidelines
 * documentation in this repository for full details.
 */

namespace MembershipLock;

/** Owns the existing protection option keys and their storage contract. */
final class Settings
{
    public const LOCKDOWN = 'mlockdown_status';
    public const BASIC_AUTH = 'mlock_basic_auth';
    public const REST_API = 'mlockdown_rest_api';

    /**
     * @return list<string> Settings in their existing form submission order.
     */
    public static function keys(): array
    {
        return [self::LOCKDOWN, self::REST_API, self::BASIC_AUTH];
    }

    /**
     * Return the raw option value; legacy values are not normalized on read.
     */
    public static function read(mixed $key, mixed $default = false): mixed
    {
        // WordPress distinguishes an omitted default from an explicit false in filters.
        return 1 === \func_num_args() ? get_option($key) : get_option($key, $default);
    }

    /**
     * Read the effective on/off state, preserving historical truthiness.
     */
    public static function enabled(string $key): bool
    {
        return (bool) self::read($key, false);
    }

    /**
     * Validate a slashed WordPress form value; null denotes invalid input.
     */
    public static function parse_submitted_value(mixed $raw): ?int
    {
        if ( ! \is_string($raw)) {
            return null;
        }

        $value = wp_unslash($raw);
        if (sanitize_text_field($value) !== $value) {
            return null;
        }

        return self::binary_value($value);
    }

    /**
     * General Settings sends null for an unchecked checkbox. Invalid values
     * must not change the existing protection state.
     */
    public static function sanitize_basic_auth(mixed $value): mixed
    {
        if (null === $value) {
            return 0;
        }

        return self::binary_value($value) ?? self::read(self::BASIC_AUTH, 0);
    }

    /**
     * Write a validated protection setting using the existing option format.
     */
    public static function write(string $key, int $value): bool
    {
        return update_option($key, $value);
    }

    /**
     * Remove only the three owned options, in the historical uninstall order.
     */
    public static function delete_all(): void
    {
        delete_option(self::LOCKDOWN);
        delete_option(self::BASIC_AUTH);
        delete_option(self::REST_API);
    }

    /**
     * Accept only explicit binary values, including integers from the Settings API.
     */
    private static function binary_value(mixed $value): ?int
    {
        return \in_array($value, [0, 1, '0', '1'], true) ? (int) $value : null;
    }
}

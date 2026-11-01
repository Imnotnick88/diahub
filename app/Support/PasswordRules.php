<?php

namespace App\Support;

/**
 * DiaHub's password rules, kept in step with the Firebase password policy
 * and the checklist on the registration page.
 */
class PasswordRules
{
    public const MIN_LENGTH = 8;

    /** The symbols Firebase counts as non-alphanumeric. */
    public const SYMBOLS = '^$*.[]{}()?"!@#%&/\\,><\':;|_~`';

    /**
     * The rules a password still breaks, in plain words (empty when it passes).
     *
     * @return list<string>
     */
    public static function problems(string $password): array
    {
        $problems = [];

        if (mb_strlen($password) < self::MIN_LENGTH) {
            $problems[] = 'at least '.self::MIN_LENGTH.' characters';
        }

        if (! preg_match('/[A-Z]/', $password)) {
            $problems[] = 'a capital letter';
        }

        if (! preg_match('/[0-9]/', $password)) {
            $problems[] = 'a number';
        }

        if (strpbrk($password, self::SYMBOLS) === false) {
            $problems[] = 'a symbol such as ! @ # $ %';
        }

        return $problems;
    }

    /** One sentence describing what is missing, for error messages. */
    public static function message(string $password): ?string
    {
        $problems = self::problems($password);

        return $problems === [] ? null : 'The password needs '.implode(', ', $problems).'.';
    }

    /** The rules as one line, for prompts. */
    public static function summary(): string
    {
        return 'at least '.self::MIN_LENGTH.' characters, with a capital letter, a number and a symbol';
    }
}

<?php

namespace App\Support;

/** Works out a tutorial's skill level from its title and playlist name. */
class SkillLevelClassifier
{
    /**
     * Checked hardest first, so two-diabolo vertax counts as advanced.
     *
     * @var array<string, list<string>>
     */
    public const RULES = [
        'advanced' => [
            // Two or three diabolos, in both character sets.
            '雙鈴', '双铃', '双鈴', '雙铃',
            '三鈴', '三铃',
            '2 diabolo', '2diabolo', 'two diabolo', 'double diabolo',
            '3 diabolo', 'three diabolo', 'triple diabolo',
            // Shorthand used in slow-motion and clip titles: "2dia", "3Dia".
            '2dia', '2 dia', '3dia', '3 dia',
            // Explicit level wording.
            '高階', '高阶', '高級', '高级', '進階', '进阶',
            'advanced', 'expert', 'master',
            'level 3', 'lv3', 'lv.3',
        ],
        'intermediate' => [
            // Vertical axis, the usual step up from single-diabolo basics.
            '直立鈴', '直立铃', '直立',
            'vertax', 'vertical axis',
            // Shorthand for a vertical-axis clip: "VDia", "V Dia".
            'vdia', 'v dia',
            // Explicit level wording.
            '中階', '中阶', '中級', '中级',
            'intermediate',
            'level 2', 'lv2', 'lv.2',
        ],
        'beginner' => [
            // Single diabolo.
            '單鈴', '单铃', '单鈴', '單铃',
            '1 diabolo', 'single diabolo',
            // Shorthand for a single-diabolo clip: "1dia", "1Dia".
            '1dia', '1 dia',
            // Explicit level wording.
            '初階', '初阶', '初級', '初级',
            '入門', '入门', '基礎', '基础',
            'beginner', 'basics', 'basic', 'intro', 'starter', 'fundamental',
            'level 1', 'lv1', 'lv.1',
        ],
    ];

    /** The level indicated by the given text, or null when nothing matches. */
    public static function classify(string ...$texts): ?string
    {
        $haystack = mb_strtolower(implode(' ', $texts));

        if (trim($haystack) === '') {
            return null;
        }

        foreach (self::RULES as $level => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return $level;
                }
            }
        }

        return null;
    }

    /** Like classify(), but falls back to beginner. */
    public static function classifyOrDefault(string ...$texts): string
    {
        return self::classify(...$texts) ?? 'beginner';
    }
}

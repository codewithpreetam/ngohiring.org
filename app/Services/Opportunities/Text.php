<?php
declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Core\Sanitizer;

/** Small text helpers shared by the opportunity adapters. */
final class Text
{
    /** Safe HTML for a description. */
    public static function html(?string $s): string
    {
        $s = (string) $s;
        if ($s === '') {
            return '';
        }
        if (!preg_match('/<[a-z][^>]*>/i', $s)) {
            $s = '<p>' . nl2br(htmlspecialchars($s, ENT_QUOTES)) . '</p>';
        }
        return Sanitizer::html($s, false);
    }

    /** A plain one-paragraph summary of at most $max characters, cut at a sentence or word. */
    public static function summary(?string $s, int $max = 300): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#<(/?(?:p|h[1-6]|li|br|div|tr|td|ul|ol)\b)#i', ' <$1', (string) $s) ?? ''), ENT_QUOTES | ENT_HTML5)) ?? '');
        if (mb_strlen($t) <= $max) {
            return $t;
        }
        $cut = mb_substr($t, 0, $max);
        $dot = mb_strrpos($cut, '. ');
        if ($dot !== false && $dot > $max * 0.5) {
            return mb_substr($cut, 0, $dot + 1);
        }
        return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ',;:') . '…';
    }

    /** Social-sector subjects (English, French, Spanish, Portuguese), for sources that mix in other calls. */
    public const SOCIAL_RE = '/civil society|\bcsos?\b|\bngos?\b|non-?governmental|human rights|democra|freedom|independent media|refugee|migra|displac|asylum|women|girls|gender|youth|young people|child|education|school|skills|vocational|inclusi|poverty|health|nutrition|food security|hunger|peace|conflict|justice|dialogue|social|climate|resilien|water|sanitation|disab|cross-border|local (authorit|development|governance)|communit|\bcultur|livelihood|humanitarian|protection|violence|trafficking|labou?r rights|propuestas|sociedad civil|derechos|juventud|mujeres|société civile|droits|jeunesse|femmes|éducation|santé|sociedade civil|direitos/iu';

    /** Technical and institution-building calls that only mention a social word in passing. */
    public const NOT_SOCIAL_RE = '/\bbank\b|payment system|customs|taxation|statistic|carcass|phytosanitary|agricultural policy|maritime|\brail|counterfeit|paying agency|financial services|cyber|aviation|nuclear/i';

    public static function isSocial(string $text): bool
    {
        return (bool) preg_match(self::SOCIAL_RE, $text) && !preg_match(self::NOT_SOCIAL_RE, $text);
    }

    /** fellowship / scholarship / grant from the words in a title. */
    public static function fundingType(string $title, string $fallback = 'grant'): string
    {
        if (preg_match('/\bfellow(ship)?s?\b/i', $title)) {
            return 'fellowship';
        }
        if (preg_match('/\bscholarships?\b|\bstudentships?\b/i', $title)) {
            return 'scholarship';
        }
        return $fallback;
    }
}

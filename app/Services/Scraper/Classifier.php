<?php
declare(strict_types=1);

namespace App\Services\Scraper;

use App\Core\DB;

/**
 * Transparent rule-based classifier. Keywords are edited by admins in Admin > Categories.
 * Title matches weigh 3x description matches. Stores confidence + scores for troubleshooting.
 */
final class Classifier
{
    public const VERSION = 'rules-v2';
    private static ?array $cats = null;

    /** Built-in synonyms added to the admin keywords (includes common French/Hindi field terms used by international NGOs). */
    private const EXTRA = [
        'programme-management' => 'programme,program,programs,programmes,project,projects,field officer,field coordinator,field manager,implementation,state lead,district coordinator,block coordinator,chef de projet,responsable de programme',
        'monitoring-evaluation' => 'impact,impact manager,mel officer,evaluation specialist,learning manager,suivi evaluation,suivi et evaluation',
        'research-policy' => 'insights,evidence,policy officer,policy manager,recherche',
        'community-development' => 'agent terrain,agent de terrain,terrain,community health worker,animateur,mobilisation communautaire,field agent,enumerator,surveyor',
        'education' => 'academy,fellows program,fellowship program,tutor,instructor,education officer,formation,formateur,enseignant',
        'fundraising-partnerships' => 'grants,grant,grants manager,partnership,partner relations,donor relations,development manager',
        'finance-accounts' => 'investment,investments,investment manager,portfolio,finance manager,comptable,tresorerie,financier',
        'administration-operations' => 'driver,chauffeur,cook,cuisinier,cuisine,cleaner,entretien,housekeeping,security guard,sauvegarde,gardien,receptionist,office assistant,assistant,logisticien,logistique,fleet,storekeeper,magasinier',
        'social-entrepreneurship' => 'market expansion,market development,investor,venture,foundry,impact investment,enterprise development',
        'human-resources' => 'people,people partner,talent acquisition,ressources humaines',
        'communications-advocacy' => 'brand,branding,events,outreach manager',
        'it-data' => 'data analyst,m&e data,systems,salesforce,crm',
    ];

    /** Generic role words: used only when nothing else matched, so every scraped job gets a cause area. */
    private const FALLBACK = [
        'administration-operations' => ['driver', 'chauffeur', 'cook', 'cleaner', 'guard', 'assistant', 'agent d', 'office'],
        'programme-management' => ['manager', 'officer', 'coordinator', 'associate', 'lead', 'director', 'head', 'specialist', 'consultant', 'advisor', 'adviser', 'executive', 'intern', 'fellow', 'agent'],
    ];

    public static function categories(): array
    {
        if (self::$cats === null) {
            self::$cats = [];
            foreach (DB::all("SELECT id, slug, keywords FROM categories WHERE kind = 'job'") as $c) {
                $kw = array_values(array_unique(array_filter(array_map(static fn ($k) => mb_strtolower(trim($k)), explode(',', (string) $c['keywords'] . ',' . (self::EXTRA[$c['slug']] ?? ''))))));
                self::$cats[(int) $c['id']] = ['slug' => $c['slug'], 'keywords' => $kw];
            }
        }
        return self::$cats;
    }

    public static function reset(): void
    {
        self::$cats = null;
    }

    /** @return array{categories:array<int,float>, meta:array} */
    public static function classify(string $title, string $text): array
    {
        $t = ' ' . mb_strtolower(preg_replace('/[^\p{L}\p{N}&]+/u', ' ', $title) ?? '') . ' ';
        $d = ' ' . mb_strtolower(preg_replace('/[^\p{L}\p{N}&]+/u', ' ', mb_substr($text, 0, 8000)) ?? '') . ' ';
        $scores = [];
        foreach (self::categories() as $id => $c) {
            $s = 0;
            foreach ($c['keywords'] as $kw) {
                $k = ' ' . (preg_replace('/[^\p{L}\p{N}&]+/u', ' ', $kw) ?? $kw) . ' ';
                if (trim($k) === '') {
                    continue;
                }
                if (str_contains($t, $k)) {
                    $s += 4;
                }
                // Very short keywords (hr, m&e) only count in titles to avoid noise.
                if (mb_strlen(trim($k)) > 3) {
                    $s += min(2, substr_count($d, $k));
                }
            }
            if ($s > 0) {
                $scores[$id] = $s;
            }
        }
        arsort($scores);
        $chosen = [];
        $top = $scores ? max($scores) : 0;
        foreach (array_slice($scores, 0, 3, true) as $id => $s) {
            if ($s >= 4 && $s >= $top * 0.5) {
                $chosen[$id] = round(min(1.0, $s / 12), 2);
            }
        }
        // Weak evidence (e.g. two mentions in a short summary): keep the single best category.
        if (!$chosen && $top >= 2) {
            $chosen[array_key_first($scores)] = round(min(1.0, $top / 12), 2);
        }
        // Still nothing: fall back on the role words in the title so the job is never left uncategorised.
        if (!$chosen) {
            $bySlug = array_flip(array_map(static fn ($c) => $c['slug'], self::categories()));
            foreach (self::FALLBACK as $slug => $words) {
                foreach ($words as $w) {
                    if (isset($bySlug[$slug]) && str_contains($t, ' ' . $w)) {
                        $chosen[$bySlug[$slug]] = 0.2;
                        break 2;
                    }
                }
            }
        }
        return [
            'categories' => $chosen,
            'meta' => ['version' => self::VERSION, 'scores' => array_slice(array_map(static fn ($id, $s) => self::$cats[$id]['slug'] . ':' . $s, array_keys($scores), $scores), 0, 6)],
        ];
    }

    public static function apply(int $jobId, string $title, string $text): void
    {
        $r = self::classify($title, $text);
        DB::run('DELETE FROM job_categories WHERE job_id = ? AND is_manual = 0', [$jobId]);
        foreach ($r['categories'] as $catId => $conf) {
            DB::run('INSERT IGNORE INTO job_categories (job_id, category_id, confidence, is_manual) VALUES (?, ?, ?, 0)', [$jobId, $catId, $conf]);
        }
        DB::run('UPDATE jobs SET classification_meta = ? WHERE id = ?', [json_encode($r['meta']), $jobId]);
    }
}

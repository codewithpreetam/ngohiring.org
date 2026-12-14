<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DB;

/** Comma-separated tag input → content_tags / content_tag_relations. */
final class Tags
{
    public static function save(string $entityType, int $entityId, string $csv): void
    {
        DB::run('DELETE FROM content_tag_relations WHERE entity_type = ? AND entity_id = ?', [$entityType, $entityId]);
        $names = array_unique(array_filter(array_map(static fn ($t) => mb_substr(trim($t), 0, 60), explode(',', $csv))));
        foreach (array_slice($names, 0, 15) as $name) {
            $slug = slugify($name, 60);
            if ($slug === '') {
                continue;
            }
            $tagId = DB::val('SELECT id FROM content_tags WHERE slug = ?', [$slug]);
            if (!$tagId) {
                $tagId = DB::insert('content_tags', ['name' => $name, 'slug' => $slug]);
            }
            DB::run('INSERT IGNORE INTO content_tag_relations (tag_id, entity_type, entity_id) VALUES (?, ?, ?)', [(int) $tagId, $entityType, $entityId]);
        }
    }

    public static function get(string $entityType, int $entityId): string
    {
        return implode(', ', DB::col('SELECT t.name FROM content_tag_relations r JOIN content_tags t ON t.id = r.tag_id WHERE r.entity_type = ? AND r.entity_id = ?', [$entityType, $entityId]));
    }
}

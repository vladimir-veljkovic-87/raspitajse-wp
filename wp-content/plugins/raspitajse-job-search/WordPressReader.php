<?php
namespace Raspitajse\Search;

final class WordPressReader implements JobReader {
    public function __construct(private \wpdb $db) {}

    private function query(string $sql, ...$args): array {
        $rows = $this->db->get_results($this->db->prepare($sql, ...$args), ARRAY_A);
        if ($this->db->last_error || !is_array($rows)) {
            throw new \RuntimeException();
        }
        return $rows;
    }

    public function catalog(): array {
        if (!post_type_exists('job_listing') || !taxonomy_exists('job_listing_location')
            || !is_post_type_viewable('job_listing') || !class_exists('Raspitajse_Public_Jobs')) {
            throw new \RuntimeException();
        }
        $db = $this->db;
        return array_column($this->query("SELECT t.slug,t.name FROM $db->terms t
            JOIN $db->term_taxonomy x ON x.term_id=t.term_id
            WHERE x.taxonomy=%s ORDER BY t.name,t.term_id", 'job_listing_location'), 'name', 'slug');
    }

    public function find(Criteria $criteria, string $today): Page {
        return Page::collect($this->rows(), $criteria, $today);
    }

    // Keyset scan: never compare titles in an accent-insensitive SQL collation.
    // Three bounded queries per batch, no per-job WP object cache population.
    private function rows(): \Generator {
        $db = $this->db;
        $cursor = '';
        $values = [];
        do {
            $posts = $this->query("SELECT ID,post_date,post_title FROM $db->posts
                WHERE post_type=%s AND post_status=%s AND post_password='' $cursor
                ORDER BY post_date DESC,ID DESC LIMIT 32", 'job_listing', 'publish', ...$values);
            if (!$posts) {
                break;
            }
            $last = end($posts);
            $cursor = 'AND (post_date < %s OR (post_date = %s AND ID < %d))';
            $values = [$last['post_date'], $last['post_date'], $last['ID']];
            $batch = [];
            foreach ($posts as $post) {
                $id = (int)$post['ID'];
                $batch[$id] = [
                    'id'=>$id, 'reference'=>$id, 'publishedAt'=>$post['post_date'],
                    'title'=>$post['post_title'], 'published'=>true, 'protected'=>false,
                    'expiry'=>[], 'filled'=>false, 'locations'=>[],
                ];
            }
            $ids = array_keys($batch);
            $slots = implode(',', array_fill(0, count($ids), '%d'));
            foreach ($this->query("SELECT post_id,meta_key,meta_value FROM $db->postmeta
                WHERE meta_key IN (%s,%s) AND post_id IN ($slots)",
                '_job_filled', '_job_expiry_date', ...$ids) as $meta) {
                $id = $meta['post_id'];
                if ($meta['meta_key'] === '_job_expiry_date') {
                    $batch[$id]['expiry'][] = $meta['meta_value'];
                } elseif (!in_array($meta['meta_value'], ['','0'], true)) {
                    $batch[$id]['filled'] = true;
                }
            }
            foreach ($this->query("SELECT r.object_id,t.slug,t.name FROM $db->term_relationships r
                JOIN $db->term_taxonomy x ON r.term_taxonomy_id=x.term_taxonomy_id
                JOIN $db->terms t ON t.term_id=x.term_id
                WHERE x.taxonomy=%s AND r.object_id IN ($slots) ORDER BY t.name,t.term_id",
                'job_listing_location', ...$ids) as $term) {
                $batch[$term['object_id']]['locations'][$term['slug']] = $term['name'];
            }
            yield from $batch;
        } while (count($posts) === 32);
    }
}

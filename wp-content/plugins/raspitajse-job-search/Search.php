<?php
declare(strict_types=1);

namespace Raspitajse\Search;

use InvalidArgumentException;
use OutOfRangeException;

interface JobReader {
    public function find(Criteria $criteria, string $today): Page;
}

final class Criteria {
    public readonly string $title;
    public readonly string $location;
    public readonly int $page;

    public static function normalize(string $text): string {
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new InvalidArgumentException();
        }
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    public function __construct(mixed $title, mixed $location, mixed $page, array $catalog) {
        if (!is_string($title) || !is_string($location) || !is_string($page)
            || !preg_match('/^[1-9][0-9]{0,3}$/D', $page) || (int)$page > 1000
            || ($location !== '' && !in_array($location, $catalog, true))) {
            throw new InvalidArgumentException();
        }
        $this->title = self::normalize($title);
        if (mb_strlen($this->title, 'UTF-8') > 100) {
            throw new InvalidArgumentException();
        }
        $this->location = $location;
        $this->page = (int)$page;
    }

    public function accepts(array $row, string $today): bool {
        if (!$row['published'] || $row['protected'] || $row['filled']
            || ($this->location !== '' && !isset($row['locations'][$this->location]))) {
            return false;
        }
        $dates = array_unique($row['expiry'], SORT_STRING);
        $date = reset($dates);
        if (count($dates) > 1 || ($dates && $date !== '' &&
            (!is_string($date) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $m)
            || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || $date < $today))) {
            return false;
        }
        return mb_stripos(self::normalize($row['title']), $this->title, 0, 'UTF-8') !== false;
    }
}

final class Page {
    public const SIZE = 10;
    public readonly int $pages;

    private function __construct(public readonly array $items, public readonly int $total,
                                 public readonly int $number) {
        $this->pages = min(1000, (int)ceil($total / self::SIZE));
        if ($number > max(1, $this->pages)) {
            throw new OutOfRangeException();
        }
    }

    // Reader supplies unique rows ordered by publication and then ID, both descending.
    public static function collect(iterable $rows, Criteria $criteria, string $today): self {
        $items = [];
        $total = 0;
        $offset = ($criteria->page - 1) * self::SIZE;
        foreach ($rows as $row) {
            if (!$criteria->accepts($row, $today)) {
                continue;
            }
            if ($total++ >= $offset && count($items) < self::SIZE) {
                $items[] = [
                    'id' => $row['id'], 'title' => Criteria::normalize($row['title']),
                    'location' => implode(', ', $row['locations']),
                    'date' => substr($row['publishedAt'], 0, 10),
                    'reference' => $row['reference'],
                ];
            }
        }
        return new self($items, $total, $criteria->page);
    }
}

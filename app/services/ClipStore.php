<?php
/**
 * Zwischenablage für Positionen, die per Lesezeichen aus einer Webseite übernommen wurden.
 * Pro Benutzer eine kleine JSON-Datei in storage/clips (max. 15 Einträge, 7 Tage).
 */
declare(strict_types=1);

final class ClipStore
{
    private const MAX = 15;
    private const TTL = 7 * 86400;

    private static function file(int $userId): string
    {
        $dir = APP_ROOT . '/storage/clips';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
            @file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
        return $dir . '/user-' . $userId . '.json';
    }

    /** @return list<array> */
    public static function all(int $userId): array
    {
        $f = self::file($userId);
        $list = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        $now = time();
        return array_values(array_filter(is_array($list) ? $list : [], static fn($c) => is_array($c) && ($now - (int) ($c['time'] ?? 0)) < self::TTL));
    }

    public static function add(int $userId, array $item): string
    {
        $id = bin2hex(random_bytes(6));
        $list = self::all($userId);
        array_unshift($list, ['id' => $id, 'time' => time(), 'item' => $item]);
        file_put_contents(self::file($userId), json_encode(array_slice($list, 0, self::MAX), JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $id;
    }

    public static function remove(int $userId, string $id): void
    {
        $list = array_values(array_filter(self::all($userId), static fn($c) => $c['id'] !== $id));
        file_put_contents(self::file($userId), json_encode($list, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}

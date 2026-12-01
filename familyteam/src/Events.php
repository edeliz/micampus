<?php
declare(strict_types=1);

namespace App;

/** Validación y conversión entre filas de MySQL y el formato que usa la página. */
final class Events
{
    public const TYPES = ['vacation', 'office', 'special', 'consejo', 'holiday'];
    public const PEOPLE = ['yo', 'esposa', 'hijo', 'hija'];

    public static function fromRow(array $r): array
    {
        $ev = [
            'id' => (int) $r['id'],
            'title' => $r['title'],
            'type' => $r['type'],
            'people' => array_values(array_filter(explode(',', (string) $r['people']))),
            'start' => $r['start_date'],
            'end' => $r['end_date'],
            'note' => $r['note'],
        ];
        if ($r['start_time'] !== null) {
            $ev['time'] = substr((string) $r['start_time'], 0, 5);
            if ($r['end_time'] !== null) {
                $ev['endTime'] = substr((string) $r['end_time'], 0, 5);
            }
        }
        if ($r['weekdays'] !== null && $r['weekdays'] !== '') {
            $ev['weekdays'] = array_map('intval', explode(',', (string) $r['weekdays']));
            $ev['until'] = $r['until_date'];
        }
        return $ev;
    }

    private static function validDate(mixed $v): ?string
    {
        if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }

    private static function validTime(mixed $v): ?string
    {
        return (is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) ? $v : null;
    }

    /** @return array{0: ?array, 1: ?string} [datos listos para guardar, mensaje de error] */
    public static function validate(array $in): array
    {
        $type = $in['type'] ?? '';
        if (!in_array($type, self::TYPES, true)) {
            return [null, 'Tipo de evento inválido.'];
        }
        $people = $in['people'] ?? [];
        $people = is_array($people) ? array_values(array_unique(array_filter($people, fn($p) => in_array($p, self::PEOPLE, true)))) : [];
        if (!$people) {
            return [null, 'Elige al menos una persona.'];
        }
        $start = self::validDate($in['start'] ?? null);
        if (!$start) {
            return [null, 'Fecha de inicio inválida.'];
        }
        $title = trim((string) ($in['title'] ?? ''));
        if ($title === '') {
            return [null, 'Falta el título.'];
        }
        $row = [
            'title' => mb_substr($title, 0, 120),
            'type' => $type,
            'people' => implode(',', $people),
            'start_date' => $start,
            'end_date' => $start,
            'start_time' => null,
            'end_time' => null,
            'weekdays' => null,
            'until_date' => null,
            'note' => mb_substr(trim((string) ($in['note'] ?? '')), 0, 500),
        ];
        $wd = $in['weekdays'] ?? null;
        if (is_array($wd) && $wd) {
            $wd = array_values(array_unique(array_map('intval', $wd)));
            sort($wd);
            if (array_filter($wd, fn($d) => $d < 0 || $d > 6)) {
                return [null, 'Días de la semana inválidos.'];
            }
            $until = self::validDate($in['until'] ?? null);
            if (!$until || $until < $start) {
                return [null, 'La fecha final de la repetición debe ser posterior al inicio.'];
            }
            $row['weekdays'] = implode(',', $wd);
            $row['until_date'] = $until;
            $row['end_date'] = $until;
        } else {
            $end = self::validDate($in['end'] ?? $start);
            if (!$end || $end < $start) {
                return [null, 'La fecha final no puede ser anterior al inicio.'];
            }
            $row['end_date'] = $end;
        }
        $time = self::validTime($in['time'] ?? null);
        if ($time) {
            $row['start_time'] = $time . ':00';
            $end = self::validTime($in['endTime'] ?? null);
            if ($end && $end > $time) {
                $row['end_time'] = $end . ':00';
            }
        }
        return [$row, null];
    }

    public static function all(): array
    {
        $rows = Db::pdo()->query('SELECT * FROM events ORDER BY start_date, start_time, id')->fetchAll();
        return array_map([self::class, 'fromRow'], $rows);
    }

    public static function find(int $id): ?array
    {
        $st = Db::pdo()->prepare('SELECT * FROM events WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? self::fromRow($r) : null;
    }

    public static function insert(array $row, int $userId): int
    {
        $row['created_by'] = $userId;
        $cols = array_keys($row);
        $sql = 'INSERT INTO events (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        Db::pdo()->prepare($sql)->execute(array_values($row));
        return (int) Db::pdo()->lastInsertId();
    }

    public static function update(int $id, array $row): bool
    {
        $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($row)));
        $st = Db::pdo()->prepare("UPDATE events SET $set WHERE id = ?");
        $st->execute([...array_values($row), $id]);
        return self::find($id) !== null;
    }

    public static function delete(int $id): bool
    {
        $st = Db::pdo()->prepare('DELETE FROM events WHERE id = ?');
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }

    public static function names(): array
    {
        $defaults = ['yo' => 'Yo', 'esposa' => 'Esposa', 'hijo' => 'Hijo (prepa)', 'hija' => 'Hija (primaria)'];
        $st = Db::pdo()->prepare("SELECT v FROM settings WHERE k = 'people_names'");
        $st->execute();
        $saved = json_decode((string) $st->fetchColumn(), true);
        if (is_array($saved)) {
            foreach (self::PEOPLE as $p) {
                if (isset($saved[$p]) && is_string($saved[$p]) && trim($saved[$p]) !== '') {
                    $defaults[$p] = mb_substr(trim($saved[$p]), 0, 30);
                }
            }
        }
        return $defaults;
    }

    public static function saveNames(array $in): array
    {
        $names = self::names();
        foreach (self::PEOPLE as $p) {
            if (isset($in[$p]) && is_string($in[$p]) && trim($in[$p]) !== '') {
                $names[$p] = mb_substr(trim($in[$p]), 0, 30);
            }
        }
        Db::pdo()->prepare("REPLACE INTO settings (k, v) VALUES ('people_names', ?)")
            ->execute([json_encode($names, JSON_UNESCAPED_UNICODE)]);
        return $names;
    }
}

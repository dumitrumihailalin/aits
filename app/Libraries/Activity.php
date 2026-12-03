<?php

namespace App\Libraries;

/**
 * Who created / edited a product, invoice or ticket.
 * Each entry is a row in the member <-> record pivot (product_member, ...),
 * so a record can have many members and a member many records.
 */
class Activity
{
    /** Fields never shown in a diff. */
    private const IGNORED = ['updated_at', 'created_at', 'is_read', 'member_id', 'id'];

    public static function currentMemberId(): ?string
    {
        return session()->get('user_id') ?: null;
    }

    /**
     * @param string $subject product|invoice|ticket
     * @param array  $changes field => [old, new]  (or free-form details)
     */
    public static function log(string $subject, string $id, string $action, array $changes = []): void
    {
        $pivot = MemberSchema::PIVOTS[$subject][0] ?? null;
        if (! $pivot || $id === '') {
            return;
        }

        try {
            \Config\Database::connect()->table($pivot)->insert([
                "{$subject}_id" => $id,
                'member_id'     => self::currentMemberId(),
                'member_name'   => session()->get('name') ?: session()->get('admin_name'),
                'action'        => $action,
                'changes'       => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', "Activity::log({$subject}, {$id}, {$action}) failed: " . $e->getMessage());
        }
    }

    /** field => [old, new] for the values in $new that differ from $old. */
    public static function diff(array $old, array $new): array
    {
        $changes = [];
        foreach ($new as $field => $value) {
            if (in_array($field, self::IGNORED, true)) {
                continue;
            }
            $before = $old[$field] ?? null;
            if (self::normalize($before) !== self::normalize($value)) {
                $changes[$field] = [$before, $value];
            }
        }

        return $changes;
    }

    private static function normalize($value): string
    {
        if ($value === null) {
            return '';
        }
        $value = trim((string) $value);

        // 10 vs 10.00
        return is_numeric($value) ? (string) (float) $value : $value;
    }

    /** Newest first, with the member's current name when the account still exists. */
    public static function history(string $subject, string $id): array
    {
        $pivot = MemberSchema::PIVOTS[$subject][0] ?? null;
        $db    = \Config\Database::connect();
        if (! $pivot || ! $db->tableExists($pivot)) {
            return [];
        }

        $rows = $db->table("{$pivot} h")
            ->select('h.*, u.name as current_name, u.email as member_email')
            ->join('users u', 'u.id = h.member_id', 'left')
            ->where("h.{$subject}_id", $id)
            ->orderBy('h.created_at', 'DESC')
            ->orderBy('h.id', 'DESC')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['who']     = $row['current_name'] ?: ($row['member_name'] ?: 'Unknown');
            $row['changes'] = $row['changes'] ? (json_decode($row['changes'], true) ?: []) : [];
        }

        return $rows;
    }

    /** Distinct members who touched the record (the many-to-many side). */
    public static function members(array $history): array
    {
        $out = [];
        foreach ($history as $row) {
            $key = $row['member_id'] ?: $row['who'];
            $out[$key] ??= ['name' => $row['who'], 'actions' => 0, 'last' => $row['created_at']];
            $out[$key]['actions']++;
        }

        return array_values($out);
    }

    /** Creator name: the "created" entry, otherwise the record's member_id. */
    public static function creatorName(array $history, ?string $memberId): ?string
    {
        foreach ($history as $row) {
            if ($row['action'] === 'created') {
                return $row['who'];
            }
        }
        if ($memberId) {
            $user = \Config\Database::connect()->table('users')->select('name')->where('id', $memberId)->get()->getRow();

            return $user->name ?? null;
        }

        return null;
    }
}

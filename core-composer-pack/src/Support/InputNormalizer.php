<?php

namespace VoltRun\AuthClient\Support;

final class InputNormalizer
{
    public static function uuid(mixed $v): ?string
    {
        if (!$v) return null;
        $s = trim((string)$v);
        return $s === '' ? null : strtolower($s);
    }

    public static function string(mixed $v): ?string
    {
        if ($v === null) return null;
        $s = trim((string)$v);
        return $s === '' ? null : $s;
    }

    public static function int(mixed $v, ?int $min = null, ?int $max = null): ?int
    {
        if ($v === null || $v === '') return null;
        if (!is_numeric($v)) return null;
        $i = (int)$v;
        if ($min !== null && $i < $min) $i = $min;
        if ($max !== null && $i > $max) $i = $max;
        return $i;
    }

    public static function bool(mixed $v): ?bool
    {
        if (is_bool($v)) return $v;
        if ($v === null || $v === '') return null;
        return match (strtolower(trim((string)$v))) {
            '1','true','on','yes'  => true,
            '0','false','off','no' => false,
            default => null
        };
    }

    public static function array(mixed $v): ?array
    {
        if ($v === null) return null;
        if (is_array($v)) return $v;
        $s = trim((string)$v);
        if ($s === '') return null;
        $decoded = json_decode($s, true);
        return is_array($decoded) ? $decoded : null;
    }
}

<?php
namespace App\Core;

class View
{
    public static function e(?string $s): string
    {
        return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
    }

    public static function csrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['csrf'];
    }

    public static function fmtDt(?string $s): string
    {
        if (!$s) return '—';
        $t = strtotime($s);
        return $t ? date('d M Y H:i', $t) : self::e($s);
    }

    public static function fmtDate(?string $s): string
    {
        if (!$s) return '—';
        $t = strtotime($s);
        return $t ? date('d M Y', $t) : self::e($s);
    }

    public static function badge(string $status): string
    {
        $map = [
            'Pending Approval' => 'warning text-dark',
            'Approved'         => 'info',
            'Driver Assigned'  => 'primary',
            'In Progress'      => 'primary',
            'Completed'        => 'success',
            'Rejected'         => 'danger',
            'Cancelled'        => 'dark',
            'Available'        => 'success',
            'In Use'           => 'primary',
            'In Service'       => 'warning text-dark',
            'Out of Service'   => 'danger',
            'Due'              => 'danger',
            'Upcoming'         => 'info',
        ];
        $cls = $map[$status] ?? 'secondary';
        return '<span class="badge bg-' . $cls . '">' . self::e($status) . '</span>';
    }
}

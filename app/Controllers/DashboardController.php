<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Models\AssetModel;
use App\Models\SparepartModel;

/**
 * DashboardController — Modul 1 Dashboard & Peringatan Aktif.
 */
class DashboardController
{
    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $db         = Database::getInstance();
        $assetModel = new AssetModel();
        $spModel    = new SparepartModel();

        // 1. Ringkasan kondisi perangkat (status != 'dihapus')
        $summaryRaw = $assetModel->conditionSummary();
        $counts     = ['baik' => 0, 'rusak' => 0, 'diperbaiki' => 0];
        foreach ($summaryRaw as $row) {
            if (isset($counts[$row['condition']])) {
                $counts[$row['condition']] = (int)$row['total'];
            }
        }
        $totalAssets = $counts['baik'] + $counts['rusak'] + $counts['diperbaiki'];

        // 2. Jumlah laporan kerusakan belum selesai
        $openReportsCount = (int)$db->query(
            "SELECT COUNT(*) FROM damage_reports WHERE status IN ('menunggu', 'diproses')"
        )->fetchColumn();

        // 3. Jadwal pemeliharaan terdekat
        $upcomingSchedules = $db->query(
            "SELECT ms.*, r.code AS room_code, r.name AS room_name, u.name AS officer_name
             FROM maintenance_schedules ms
             LEFT JOIN rooms r ON r.id = ms.room_id
             LEFT JOIN users u ON u.id = ms.officer_id
             WHERE ms.status = 'terjadwal' AND ms.scheduled_at >= CURDATE()
             ORDER BY ms.scheduled_at ASC
             LIMIT 5"
        )->fetchAll();

        // 4. Data grafik kondisi perangkat per ruangan (Chart.js)
        $perRoomRaw = $assetModel->countByConditionPerRoom();
        $chartRooms = [];
        foreach ($perRoomRaw as $row) {
            $rm = $row['room_name'];
            if (!isset($chartRooms[$rm])) {
                $chartRooms[$rm] = ['baik' => 0, 'rusak' => 0, 'diperbaiki' => 0];
            }
            if (isset($chartRooms[$rm][$row['condition']])) {
                $chartRooms[$rm][$row['condition']] = (int)$row['total'];
            }
        }

        // 5. Peringatan aktif
        $expiringWarranties = $assetModel->expiringWarranty(30);
        $lowSpareparts      = $spModel->lowStock();

        $overdueSchedules = $db->query(
            "SELECT ms.*, r.code AS room_code, r.name AS room_name
             FROM maintenance_schedules ms
             LEFT JOIN rooms r ON r.id = ms.room_id
             WHERE ms.status = 'terlewat'
                OR (ms.status = 'terjadwal' AND ms.scheduled_at < CURDATE())
             ORDER BY ms.scheduled_at ASC"
        )->fetchAll();

        $criticalReports = $db->query(
            "SELECT dr.*, a.code AS asset_code, a.name AS asset_name
             FROM damage_reports dr
             JOIN assets a ON a.id = dr.asset_id
             WHERE dr.status IN ('menunggu', 'diproses')
               AND dr.priority IN ('tinggi', 'kritis')
             ORDER BY FIELD(dr.priority, 'kritis', 'tinggi'), dr.created_at ASC"
        )->fetchAll();

        View::render('dashboard/index', compact(
            'totalAssets',
            'counts',
            'openReportsCount',
            'upcomingSchedules',
            'chartRooms',
            'expiringWarranties',
            'lowSpareparts',
            'overdueSchedules',
            'criticalReports'
        ), 'Dashboard');
    }
}

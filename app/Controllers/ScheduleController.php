<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Validator;
use App\Core\View;
use App\Models\ActivityLogModel;
use App\Models\RoomModel;
use App\Models\ScheduleModel;
use App\Models\SoftwareModel;

/**
 * ScheduleController — Modul 10 Booking Lab & Jadwal Praktikum.
 */
class ScheduleController
{
    private ScheduleModel $model;
    private RoomModel $rooms;
    private SoftwareModel $software;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model    = new ScheduleModel();
        $this->rooms    = new RoomModel();
        $this->software = new SoftwareModel();
        $this->log      = new ActivityLogModel();
    }

    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $rooms     = $this->rooms->findAll(true);
        $roomId    = (int)($_GET['room_id'] ?? ($rooms[0]['id'] ?? 0)) ?: null;
        $yearMonth = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');

        $schedules = $this->model->findByRoomAndMonth($roomId, $yearMonth);
        $pending   = in_array(Auth::role(), ['admin', 'laboran'], true)
            ? $this->model->pendingBookings()
            : [];

        // Kelompokkan jadwal per tanggal untuk tampilan kalender
        $byDate = [];
        foreach ($schedules as $s) {
            $byDate[$s['schedule_date']][] = $s;
        }

        View::render('schedules/index', compact(
            'rooms', 'roomId', 'yearMonth', 'schedules', 'byDate', 'pending'
        ), 'Booking Lab & Jadwal Praktikum');
    }

    public function create(): void
    {
        Auth::require(['admin', 'laboran', 'dosen']);

        $isManager = in_array(Auth::role(), ['admin', 'laboran'], true);
        View::render('schedules/form', [
            'rooms'     => $this->rooms->findAll(true),
            'courses'   => $this->software->allCourses(),
            'isManager' => $isManager,
            'old'       => [
                'schedule_date' => $_GET['tanggal'] ?? date('Y-m-d'),
                'room_id'       => $_GET['room_id'] ?? '',
                'start_time'    => '08:00',
                'end_time'      => '10:00',
                'type'          => $isManager ? 'praktikum' : 'booking',
                'lecturer'      => Auth::role() === 'dosen' ? (Auth::user()['name'] ?? '') : '',
            ],
            'errors'    => [],
        ], $isManager ? 'Tambah Jadwal / Booking Lab' : 'Ajukan Booking Lab');
    }

    public function store(): void
    {
        Auth::require(['admin', 'laboran', 'dosen']);
        Csrf::requireValid();

        $isManager = in_array(Auth::role(), ['admin', 'laboran'], true);

        $v = new Validator($_POST);
        $v->required('room_id', 'Ruangan')
          ->integer('room_id', 'Ruangan')
          ->required('title', 'Judul Kegiatan / Praktikum')
          ->maxLength('title', 200, 'Judul Kegiatan')
          ->required('schedule_date', 'Tanggal')
          ->date('schedule_date', 'Tanggal')
          ->required('start_time', 'Jam Mulai')
          ->required('end_time', 'Jam Selesai');

        $errors = $v->errors();

        $startTime = $_POST['start_time'] ?? '';
        $endTime   = $_POST['end_time'] ?? '';
        if ($startTime !== '' && $endTime !== '' && $startTime >= $endTime) {
            $errors['end_time'][] = 'Jam selesai harus lebih besar dari jam mulai.';
        }

        $repeatWeekly = $isManager && !empty($_POST['repeat_weekly']);
        $repeatUntil  = $_POST['repeat_until'] ?? '';
        if ($repeatWeekly) {
            if ($repeatUntil === '' || $repeatUntil < ($_POST['schedule_date'] ?? '')) {
                $errors['repeat_until'][] = 'Tanggal akhir semester harus sama atau setelah tanggal mulai.';
            }
        }

        if (!empty($errors)) {
            View::render('schedules/form', [
                'rooms'     => $this->rooms->findAll(true),
                'courses'   => $this->software->allCourses(),
                'isManager' => $isManager,
                'old'       => $_POST,
                'errors'    => $errors,
            ], 'Tambah Jadwal / Booking Lab');
            return;
        }

        $type   = $isManager && in_array($_POST['type'] ?? '', ScheduleModel::TYPES, true)
            ? $_POST['type']
            : 'booking';
        $status = $isManager ? 'disetujui' : 'menunggu';

        try {
            $count = $this->model->createSchedules([
                'room_id'       => $_POST['room_id'],
                'course_id'     => $_POST['course_id'] ?? null,
                'title'         => $_POST['title'],
                'lecturer'      => $_POST['lecturer'] ?? '',
                'schedule_date' => $_POST['schedule_date'],
                'start_time'    => $startTime . (strlen($startTime) === 5 ? ':00' : ''),
                'end_time'      => $endTime . (strlen($endTime) === 5 ? ':00' : ''),
                'type'          => $type,
                'status'        => $status,
                'requested_by'  => Auth::id(),
                'approved_by'   => $isManager ? Auth::id() : null,
                'notes'         => $_POST['notes'] ?? '',
            ], $repeatWeekly, $repeatUntil ?: null);

            $this->log->log(Auth::id(), 'create_schedule', "Buat {$count} jadwal ({$type}) di ruang ID={$_POST['room_id']}", RateLimit::clientIp());

            $msg = $isManager
                ? "Berhasil menyimpan {$count} jadwal ke kalender."
                : 'Pengajuan booking lab berhasil dikirim dan menunggu persetujuan laboran/admin.';
            View::redirect('/jadwal?room_id=' . (int)$_POST['room_id'] . '&bulan=' . substr($_POST['schedule_date'], 0, 7), [
                'success' => $msg,
            ]);
        } catch (\RuntimeException $e) {
            View::render('schedules/form', [
                'rooms'     => $this->rooms->findAll(true),
                'courses'   => $this->software->allCourses(),
                'isManager' => $isManager,
                'old'       => $_POST,
                'errors'    => ['conflict' => [$e->getMessage()]],
            ], 'Tambah Jadwal / Booking Lab');
        }
    }

    public function approve(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id  = (int)($_POST['id'] ?? 0);
        $row = $this->model->findById($id);
        if (!$row) {
            View::redirect('/jadwal', ['error' => 'Jadwal tidak ditemukan.']);
            return;
        }

        // Cek ulang bentrok sebelum menyetujui (exclude diri sendiri)
        $conflict = $this->model->findConflict(
            (int)$row['room_id'],
            $row['schedule_date'],
            $row['start_time'],
            $row['end_time'],
            $id
        );
        if ($conflict) {
            View::redirect('/jadwal', ['error' => "Tidak dapat menyetujui karena bentrok dengan \"{$conflict['title']}\"."]);
            return;
        }

        $this->model->approve($id, (int)Auth::id());
        $this->log->log(Auth::id(), 'approve_booking', "Setujui booking ID={$id}", RateLimit::clientIp());
        View::redirect('/jadwal', ['success' => 'Booking lab berhasil disetujui.']);
    }

    public function reject(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id     = (int)($_POST['id'] ?? 0);
        $reason = trim($_POST['rejection_reason'] ?? '');
        if ($reason === '') {
            View::redirect('/jadwal', ['error' => 'Alasan penolakan wajib diisi.']);
            return;
        }

        $this->model->reject($id, (int)Auth::id(), $reason);
        $this->log->log(Auth::id(), 'reject_booking', "Tolak booking ID={$id}: {$reason}", RateLimit::clientIp());
        View::redirect('/jadwal', ['success' => 'Booking lab telah ditolak.']);
    }

    public function destroy(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);
        $this->model->delete($id);
        $this->log->log(Auth::id(), 'delete_schedule', "Hapus jadwal ID={$id}", RateLimit::clientIp());
        View::redirect('/jadwal', ['success' => 'Jadwal berhasil dihapus.']);
    }
}

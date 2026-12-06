<?php
/**
 * Module  : Shared business functions
 * Role    : System
 * Purpose : Active allocation, free beds, atomic approve-and-allocate, upload check, badges, damage totals
 * Input   : student or application id
 * Output  : arrays, [success, message]
 * Uses    : includes/auth.php
 */
require_once __DIR__ . '/auth.php';

/** Active (not checked-out) allocation of a student with building/room/bed details, or null. */
function active_allocation(int $studentId): ?array {
    $st = db()->prepare("SELECT a.*, b.bed_number, r.room_id, r.room_number, r.floor, bl.name AS building_name
        FROM allocations a JOIN beds b ON b.bed_id=a.bed_id JOIN rooms r ON r.room_id=b.room_id
        JOIN buildings bl ON bl.building_id=r.building_id
        WHERE a.student_id=? AND a.status IN ('Allocated','Checked-in') ORDER BY a.allocation_id DESC LIMIT 1");
    $st->execute([$studentId]);
    return $st->fetch() ?: null;
}

/** Free beds in buildings matching a gender (for manual selection). */
function free_beds(string $gender): array {
    $st = db()->prepare("SELECT b.bed_id, b.bed_number, r.room_number, bl.name AS building_name
        FROM beds b JOIN rooms r ON r.room_id=b.room_id JOIN buildings bl ON bl.building_id=r.building_id
        WHERE b.is_occupied=0 AND bl.gender_type=? ORDER BY bl.name, r.room_number, b.bed_number");
    $st->execute([$gender]);
    return $st->fetchAll();
}

/**
 * Approve an application and allocate a bed inside one transaction.
 * $bedId = null -> automatic: first free bed in a building of the same gender.
 * Returns [bool success, string message].
 */
function approve_and_allocate(int $appId, ?int $bedId, int $proctorId): array {
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT ap.*, s.gender FROM applications ap JOIN students s ON s.user_id=ap.student_id WHERE ap.application_id=? FOR UPDATE");
        $st->execute([$appId]);
        $app = $st->fetch();
        if (!$app || $app['status'] !== 'Pending') { $pdo->rollBack(); return [false, 'Application not found or already processed.']; }

        if ($bedId === null) {
            $q = $pdo->prepare("SELECT b.bed_id FROM beds b JOIN rooms r ON r.room_id=b.room_id JOIN buildings bl ON bl.building_id=r.building_id
                WHERE b.is_occupied=0 AND bl.gender_type=? ORDER BY bl.name, r.room_number, b.bed_number LIMIT 1 FOR UPDATE");
            $q->execute([$app['gender']]);
            $bedId = $q->fetchColumn();
            if (!$bedId) { $pdo->rollBack(); return [false, 'No free bed is available in a building for this gender.']; }
        } else {
            $q = $pdo->prepare("SELECT b.bed_id FROM beds b JOIN rooms r ON r.room_id=b.room_id JOIN buildings bl ON bl.building_id=r.building_id
                WHERE b.bed_id=? AND b.is_occupied=0 AND bl.gender_type=? FOR UPDATE");
            $q->execute([$bedId, $app['gender']]);
            if (!$q->fetchColumn()) { $pdo->rollBack(); return [false, 'Selected bed is not free or does not match the student gender.']; }
        }
        $pdo->prepare("UPDATE beds SET is_occupied=1 WHERE bed_id=?")->execute([$bedId]);
        $pdo->prepare("INSERT INTO allocations (application_id, student_id, bed_id) VALUES (?,?,?)")->execute([$appId, $app['student_id'], $bedId]);
        $pdo->prepare("UPDATE applications SET status='Approved', reviewed_by=?, reviewed_at=NOW() WHERE application_id=?")->execute([$proctorId, $appId]);
        $pdo->commit();
        return [true, 'Application approved and bed allocated.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [false, 'Could not allocate the bed. Please try again.'];
    }
}

/** Optional upload (PDF/JPG/PNG up to 2 MB). Returns [ok, storedName|null, error]. */
function handle_upload(string $field): array {
    if (empty($_FILES[$field]['name'])) return [true, null, ''];
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) return [false, null, 'File upload failed.'];
    if ($f['size'] > MAX_UPLOAD_BYTES) return [false, null, 'File is larger than 2 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if (!$ext) return [false, null, 'Only PDF, JPG or PNG files are allowed.'];
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) return [false, null, 'Could not save the file.'];
    return [true, $name, ''];
}

function badge(string $status): string {
    $map = ['Pending'=>'warn','Approved'=>'ok','Rejected'=>'bad','Cancelled'=>'muted','Allocated'=>'info','Checked-in'=>'ok','Checked-out'=>'muted',
            'Open'=>'warn','In Progress'=>'info','Resolved'=>'ok','Unpaid'=>'bad','Receipt Submitted'=>'info','Paid'=>'ok'];
    return '<span class="badge badge-' . ($map[$status] ?? 'muted') . '">' . h($status) . '</span>';
}
function latest_notices(int $limit = 5): array {
    $st = db()->query("SELECT n.*, u.full_name FROM notices n LEFT JOIN users u ON u.user_id=n.posted_by ORDER BY n.posted_at DESC LIMIT " . (int)$limit);
    return $st->fetchAll();
}

/** Unpaid or unverified damage charges of a student. */
function outstanding_damages(int $studentId): array {
    $st = db()->prepare("SELECT * FROM damage_reports WHERE student_id=? AND status<>'Paid' ORDER BY damage_id");
    $st->execute([$studentId]);
    return $st->fetchAll();
}
function outstanding_total(int $studentId): float {
    $st = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM damage_reports WHERE student_id=? AND status<>'Paid'");
    $st->execute([$studentId]);
    return (float)$st->fetchColumn();
}
function money($v): string { return number_format((float)$v, 2) . ' ETB'; }

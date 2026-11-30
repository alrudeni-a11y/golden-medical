<?php
declare(strict_types=1);

/**
 * محرك المواعيد: الأوقات المتاحة، والتحقق من الحجز، وحفظه.
 *
 * القواعد:
 * - الدوام من الإعدادات: السبت–الخميس، والجمعة بوقت مختلف.
 * - إذا اختار المريض طبيباً: لكل طبيب حجز واحد في كل وقت (في أي فرع).
 * - «أي طبيب متاح»: عدد الحجوزات في الوقت لا يتجاوز عدد أطباء التخصص المتاحين في ذلك اليوم.
 * - الأقسام بدون أطباء (المختبر، الأشعة...): سعة ثابتة لكل وقت في كل فرع من الإعدادات.
 */

const BOOKING_STATUSES = [
    'pending'   => 'بانتظار التأكيد',
    'confirmed' => 'مؤكد',
    'arrived'   => 'حضر',
    'done'      => 'مكتمل',
    'no_show'   => 'لم يحضر',
    'cancelled' => 'ملغى',
];
const ACTIVE_STATUSES = ['pending', 'confirmed', 'arrived', 'done'];

function hours_for(int $dow): array
{
    return $dow === 5
        ? [setting('hours_fri_open'), setting('hours_fri_close')]
        : [setting('hours_week_open'), setting('hours_week_close')];
}

function hm_to_min(string $hm): int { [$h, $m] = array_map('intval', explode(':', $hm . ':0')); return $h * 60 + $m; }
function min_to_hm(int $m): string { return sprintf('%02d:%02d', intdiv($m, 60), $m % 60); }

function booking_days(): array
{
    $out = [];
    $n = max(1, min(60, (int)setting('booking_days')));
    for ($i = 0; $i < $n; $i++) {
        $t = strtotime("today +$i day");
        $out[] = ['date' => date('Y-m-d', $t), 'dow' => (int)date('w', $t), 'day' => (int)date('j', $t),
            'month' => AR_MONTHS[(int)date('n', $t) - 1], 'label' => $i === 0 ? 'اليوم' : ($i === 1 ? 'غداً' : AR_DAYS[(int)date('w', $t)])];
    }
    return $out;
}

function doctors_for(int $specialtyId, int $branchId, int $dow): array
{
    return all('SELECT id FROM doctors WHERE active = 1 AND bookable = 1 AND specialty_id = ?
        AND (branch_id IS NULL OR branch_id = ?) AND days LIKE ?', [$specialtyId, $branchId, '%' . $dow . '%']);
}

/** يعيد الأوقات لليوم مع حالة كل وقت [time, label, available] */
function available_slots(int $branchId, int $specialtyId, ?int $doctorId, string $date): array
{
    $t = strtotime($date);
    if (!$t || $date < date('Y-m-d')) return [];
    $dow = (int)date('w', $t);
    [$open, $close] = hours_for($dow);
    $step = max(10, (int)setting('slot_minutes'));
    $from = hm_to_min($open);
    $to = hm_to_min($close);
    if ($to <= $from) return [];

    $minStart = -1;
    if ($date === date('Y-m-d')) $minStart = hm_to_min(date('H:i')) + max(0, (int)setting('booking_lead_min'));

    $taken = [];
    if ($doctorId) {
        $doc = one('SELECT days FROM doctors WHERE id = ? AND active = 1 AND bookable = 1', [$doctorId]);
        if (!$doc || !str_contains($doc['days'], (string)$dow)) return [];
        foreach (all('SELECT visit_time FROM bookings WHERE doctor_id = ? AND visit_date = ? AND status IN (' . status_in() . ')', [$doctorId, $date]) as $r) {
            $taken[$r['visit_time']] = 1;
        }
        $capacity = 1;
    } else {
        $docs = doctors_for($specialtyId, $branchId, $dow);
        if ($docs) {
            $capacity = count($docs);
            $rows = all('SELECT visit_time, COUNT(*) c FROM bookings WHERE specialty_id = ? AND visit_date = ? AND status IN (' . status_in() . ')
                AND (doctor_id IS NULL OR doctor_id IN (' . implode(',', array_map('intval', array_column($docs, 'id'))) . ')) GROUP BY visit_time',
                [$specialtyId, $date]);
        } else {
            $capacity = max(1, (int)setting('walkin_capacity') ?: 3);
            $rows = all('SELECT visit_time, COUNT(*) c FROM bookings WHERE specialty_id = ? AND branch_id = ? AND visit_date = ? AND status IN (' . status_in() . ') GROUP BY visit_time',
                [$specialtyId, $branchId, $date]);
        }
        foreach ($rows as $r) $taken[$r['visit_time']] = (int)$r['c'];
    }

    $slots = [];
    for ($m = $from; $m + $step <= $to; $m += $step) {
        $hm = min_to_hm($m);
        $slots[] = ['time' => $hm, 'label' => ar_time($hm), 'period' => $m < 720 ? 'am' : ($m < 960 ? 'noon' : 'pm'),
            'available' => $m >= $minStart && ($taken[$hm] ?? 0) < $capacity];
    }
    return $slots;
}

function status_in(): string { return "'" . implode("','", ACTIVE_STATUSES) . "'"; }

function new_ref(): string
{
    do {
        $ref = 'GMC-' . strtoupper(substr(base_convert(bin2hex(random_bytes(5)), 16, 36), 0, 6));
    } while (val('SELECT 1 FROM bookings WHERE ref = ?', [$ref]));
    return $ref;
}

function normalize_phone(string $p): string
{
    $p = strtr($p, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    $p = preg_replace('/\D/', '', $p);
    if (strlen($p) === 11 && str_starts_with($p, '968')) $p = substr($p, 3);
    return $p;
}

/**
 * يتحقق من الطلب ويحفظ الحجز. يعيد [booking, null] أو [null, errors].
 */
function create_booking(array $in): array
{
    $err = [];
    $branch = one('SELECT * FROM branches WHERE id = ? AND active = 1', [(int)($in['branch_id'] ?? 0)]);
    $spec = one('SELECT * FROM specialties WHERE id = ? AND active = 1 AND bookable = 1', [(int)($in['specialty_id'] ?? 0)]);
    $doctorId = (int)($in['doctor_id'] ?? 0) ?: null;
    $date = (string)($in['date'] ?? '');
    $time = (string)($in['time'] ?? '');
    $name = trim(preg_replace('/\s+/u', ' ', (string)($in['name'] ?? '')));
    $phone = normalize_phone((string)($in['phone'] ?? ''));
    $age = ($in['age'] ?? '') === '' ? null : (int)$in['age'];
    $gender = ($in['gender'] ?? 'M') === 'F' ? 'F' : 'M';
    $visit = ($in['visit_type'] ?? 'new') === 'followup' ? 'followup' : 'new';
    $notes = mb_substr(trim((string)($in['notes'] ?? '')), 0, 1000);

    if (!$branch) $err['branch'] = 'اختر الفرع';
    if (!$spec) $err['specialty'] = 'اختر التخصص';
    if ($doctorId && $spec && !val('SELECT 1 FROM doctors WHERE id = ? AND specialty_id = ? AND active = 1 AND bookable = 1', [$doctorId, $spec['id']])) {
        $err['doctor'] = 'الطبيب غير متاح في هذا التخصص';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $err['date'] = 'اختر اليوم';
    if (!preg_match('/^\d{2}:\d{2}$/', $time)) $err['time'] = 'اختر الوقت';
    if (count(preg_split('/\s+/u', $name)) < 2 || mb_strlen($name) > 120) $err['name'] = 'أدخل الاسم الثنائي على الأقل';
    if (!preg_match('/^[279]\d{7}$/', $phone)) $err['phone'] = 'رقم عُماني من 8 أرقام يبدأ بـ 9 أو 7 أو 2';
    if ($age !== null && ($age < 0 || $age > 120)) $err['age'] = 'العمر غير صحيح';
    if (empty($in['agree'])) $err['agree'] = 'يرجى الموافقة على التواصل لتأكيد الموعد';
    if ($err) return [null, $err];

    // حماية من الإغراق
    $ip = client_ip();
    if ((int)val('SELECT COUNT(*) FROM bookings WHERE ip = ? AND created_at > ?', [$ip, date('Y-m-d H:i:s', time() - 3600)]) >= 6
        || (int)val('SELECT COUNT(*) FROM bookings WHERE phone = ? AND visit_date = ? AND status IN (' . status_in() . ')', [$phone, $date]) >= 3) {
        return [null, ['form' => 'تم تجاوز عدد الحجوزات المسموح. يرجى الاتصال بنا مباشرة.']];
    }

    db()->beginTransaction();
    try {
        $slot = null;
        foreach (available_slots((int)$branch['id'], (int)$spec['id'], $doctorId, $date) as $s) {
            if ($s['time'] === $time) { $slot = $s; break; }
        }
        if (!$slot || !$slot['available']) {
            db()->rollBack();
            return [null, ['time' => 'هذا الوقت لم يعد متاحاً، اختر وقتاً آخر']];
        }
        $now = date('Y-m-d H:i:s');
        $id = insert('bookings', [
            'ref' => new_ref(), 'branch_id' => $branch['id'], 'specialty_id' => $spec['id'], 'doctor_id' => $doctorId,
            'visit_date' => $date, 'visit_time' => $time, 'visit_type' => $visit, 'patient_name' => $name, 'phone' => $phone,
            'age' => $age, 'gender' => $gender, 'notes' => $notes, 'status' => 'pending', 'ip' => $ip, 'created_at' => $now,
        ]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }

    $b = booking_full($id);
    notify_new_booking($b);
    return [$b, null];
}

function booking_full(int $id): ?array
{
    return one('SELECT b.*, br.name branch_name, br.whatsapp branch_whatsapp, br.phone branch_phone, s.name specialty_name, d.name doctor_name
        FROM bookings b LEFT JOIN branches br ON br.id = b.branch_id LEFT JOIN specialties s ON s.id = b.specialty_id
        LEFT JOIN doctors d ON d.id = b.doctor_id WHERE b.id = ?', [$id]);
}

function booking_text(array $b): string
{
    return "طلب حجز موعد – {$b['ref']}\n"
        . "التخصص: {$b['specialty_name']}\nالفرع: {$b['branch_name']}\n"
        . 'الطبيب: ' . ($b['doctor_name'] ?: 'أي طبيب متاح') . "\n"
        . 'التاريخ: ' . ar_date($b['visit_date']) . "\nالوقت: " . ar_time($b['visit_time']) . "\n"
        . 'نوع الزيارة: ' . ($b['visit_type'] === 'followup' ? 'متابعة' : 'زيارة جديدة') . "\n"
        . "الاسم: {$b['patient_name']}\nالهاتف: +968 {$b['phone']}"
        . ($b['age'] !== null ? "\nالعمر: {$b['age']}" : '') . "\nالجنس: " . ($b['gender'] === 'F' ? 'أنثى' : 'ذكر')
        . ($b['notes'] ? "\nسبب الزيارة: {$b['notes']}" : '');
}

/** إشعار بالبريد لفريق الاستقبال (إن ضُبط البريد في الإعدادات) */
function notify_new_booking(array $b): void
{
    $to = setting('notify_email');
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    $host = preg_replace('/^www\./', '', parse_url(base_url(), PHP_URL_HOST) ?: 'localhost');
    $subject = '=?UTF-8?B?' . base64_encode('حجز جديد ' . $b['ref'] . ' – ' . $b['specialty_name']) . '?=';
    $body = booking_text($b) . "\n\nإدارة الحجز: " . base_url() . '/admin/bookings/' . $b['id'];
    $headers = "From: no-reply@$host\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    try { @mail($to, $subject, $body, $headers); } catch (Throwable $e) { error_log('[GMC mail] ' . $e->getMessage()); }
}

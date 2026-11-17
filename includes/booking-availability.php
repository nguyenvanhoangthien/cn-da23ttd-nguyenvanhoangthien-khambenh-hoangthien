<?php

function medbookIsValidBookingDate(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();

    return $parsed !== false
        && $parsed->format('Y-m-d') === $date
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
}

function medbookBookingWeekdayKey(DateTimeImmutable $date): string
{
    $isoWeekday = (int)$date->format('N');

    return $isoWeekday === 7 ? 'CN' : (string)($isoWeekday + 1);
}

function medbookLoadAvailableBookingSlots(mysqli $conn, int $doctorId, string $date, string $visitType): array
{
    if (
        $doctorId <= 0
        || !medbookIsValidBookingDate($date)
        || $date < date('Y-m-d')
        || !in_array($visitType, ['tai_phong', 'truc_tuyen'], true)
    ) {
        return [];
    }

    $dateObject = new DateTimeImmutable($date);
    $weekday = medbookBookingWeekdayKey($dateObject);
    $scheduleStatement = mysqli_prepare(
        $conn,
        "SELECT gio_bat_dau, gio_ket_thuc, so_slot
         FROM khunggio
         WHERE id_bacsi = ? AND thu_trong_tuan = ? AND loai = ? AND trangthai = 1
         ORDER BY gio_bat_dau"
    );
    if (!$scheduleStatement) {
        throw new RuntimeException('Không thể tải khung giờ bác sĩ: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($scheduleStatement, 'iss', $doctorId, $weekday, $visitType);
    if (!mysqli_stmt_execute($scheduleStatement)) {
        $error = mysqli_stmt_error($scheduleStatement);
        mysqli_stmt_close($scheduleStatement);
        throw new RuntimeException('Không thể tải khung giờ bác sĩ: ' . $error);
    }

    mysqli_stmt_bind_result($scheduleStatement, $startTime, $endTime, $maxSlots);
    $scheduleRows = [];
    while (mysqli_stmt_fetch($scheduleStatement)) {
        $scheduleRows[] = [
            'start' => $startTime,
            'end' => $endTime,
            'capacity' => (int)$maxSlots,
        ];
    }
    mysqli_stmt_close($scheduleStatement);

    if ($scheduleRows === []) {
        return [];
    }

    $bookingStatement = mysqli_prepare(
        $conn,
        "SELECT TIME_FORMAT(gio_kham, '%H:%i'), COUNT(*)
         FROM lichhen
         WHERE id_bacsi = ? AND ngay_kham = ? AND trangthai <> 'da_huy'
         GROUP BY TIME(gio_kham)"
    );
    if (!$bookingStatement) {
        throw new RuntimeException('Không thể kiểm tra lịch đã đặt: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($bookingStatement, 'is', $doctorId, $date);
    if (!mysqli_stmt_execute($bookingStatement)) {
        $error = mysqli_stmt_error($bookingStatement);
        mysqli_stmt_close($bookingStatement);
        throw new RuntimeException('Không thể kiểm tra lịch đã đặt: ' . $error);
    }

    mysqli_stmt_bind_result($bookingStatement, $bookedTime, $bookedCount);
    $bookedCounts = [];
    while (mysqli_stmt_fetch($bookingStatement)) {
        $bookedCounts[$bookedTime] = (int)$bookedCount;
    }
    mysqli_stmt_close($bookingStatement);

    $currentMinutes = ((int)date('G') * 60) + (int)date('i');
    $shifts = [];

    foreach ($scheduleRows as $schedule) {
        $startMinutes = ((int)substr($schedule['start'], 0, 2) * 60) + (int)substr($schedule['start'], 3, 2);
        $endMinutes = ((int)substr($schedule['end'], 0, 2) * 60) + (int)substr($schedule['end'], 3, 2);
        if ($endMinutes <= $startMinutes) {
            continue;
        }

        $bookedInRange = 0;
        foreach ($bookedCounts as $time => $count) {
            $bookedMinutes = ((int)substr($time, 0, 2) * 60) + (int)substr($time, 3, 2);
            if ($bookedMinutes >= $startMinutes && $bookedMinutes < $endMinutes) {
                $bookedInRange += $count;
            }
        }
        $capacityReached = $bookedInRange >= max(1, $schedule['capacity']);
        $shiftSlots = [];

        for ($slotStart = $startMinutes; $slotStart + 60 <= $endMinutes; $slotStart += 60) {
            $timeKey = sprintf('%02d:%02d', intdiv($slotStart, 60), $slotStart % 60);
            $slotTime = $timeKey . ':00';
            $isPast = $date === date('Y-m-d') && $slotStart <= $currentMinutes;
            $isBooked = false;
            foreach ($bookedCounts as $time => $count) {
                $bookedMinutes = ((int)substr($time, 0, 2) * 60) + (int)substr($time, 3, 2);
                if ($count > 0 && $bookedMinutes < $slotStart + 60 && $bookedMinutes + 60 > $slotStart) {
                    $isBooked = true;
                    break;
                }
            }
            $available = !$capacityReached && !$isBooked && !$isPast;

            $shiftSlots[] = [
                'time' => $slotTime,
                'label' => $timeKey . ' - ' . sprintf('%02d:%02d', intdiv($slotStart + 60, 60), ($slotStart + 60) % 60),
                'available' => $available,
                'reason' => $available ? '' : ($isPast ? 'Đã qua' : ($capacityReached ? 'Đã đủ lượt' : 'Đã đặt')),
            ];
        }

        if ($shiftSlots !== []) {
            $shifts[] = [
                'start' => substr($schedule['start'], 0, 5),
                'end' => substr($schedule['end'], 0, 5),
                'slots' => $shiftSlots,
            ];
        }
    }

    return $shifts;
}

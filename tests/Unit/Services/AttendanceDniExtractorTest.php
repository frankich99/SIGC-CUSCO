<?php

use App\Services\AttendancePermanenceService;
use App\Services\AttendanceService;

it('extracts valid 8 digit dni from barcode scanner readings', function (string $raw, string $expected) {
    $service = new AttendancePermanenceService(new AttendanceService);

    expect($service->extractDni($raw))->toBe($expected);
})->with([
    'plain 8 digits' => ['70123456', '70123456'],
    'scanner newline suffix' => ["71234567\r\n", '71234567'],
    'prefixed with check digit' => ['DNI:45678901-7', '45678901'],
]);

it('returns null when reading does not contain 8 consecutive digits', function (string $raw) {
    $service = new AttendancePermanenceService(new AttendanceService);

    expect($service->extractDni($raw))->toBeNull();
})->with([
    'short digits' => ['1234567'],
    'letters only' => ['SIN-DNI'],
    'empty input' => [''],
]);

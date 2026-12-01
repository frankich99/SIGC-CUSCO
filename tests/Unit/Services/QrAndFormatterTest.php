<?php

use App\Services\QrSvgGenerator;
use App\Services\SpanishAcademicFormatter;

it('generates clean embeddable svg qr codes without xml declaration', function () {
    $generator = new QrSvgGenerator;

    $svg = $generator->generate('https://mdsj.gob.pe/certificates?code=CERT-2026-001', 220);

    expect($svg)->toContain('<svg')
        ->and($svg)->toContain('</svg>')
        ->and($svg)->not->toContain('<?xml');
});

it('formats spanish dates ranges and vigesimal grade descriptions consistently', function () {
    $formatter = new SpanishAcademicFormatter;

    expect($formatter->formatDate('2026-10-08'))->toBe('08 de octubre de 2026')
        ->and($formatter->formatDateRange('2026-03-01', '2026-03-31'))->toBe('del 01 al 31 de marzo de 2026')
        ->and($formatter->formatDateRange('2026-01-19', '2026-02-28'))->toBe('del 19 de enero al 28 de febrero de 2026')
        ->and($formatter->formatDateRange('2026-12-20', '2027-01-10'))->toBe('del 20 de diciembre de 2026 al 10 de enero de 2027')
        ->and($formatter->formatGradeText(20.0))->toBe('Veinte (20) - Sobresaliente con Excelencia')
        ->and($formatter->formatGradeText(11.0))->toBe('Once (11) - Regular')
        ->and($formatter->formatGradeText(null))->toBe('Acreditado por Participación');
});

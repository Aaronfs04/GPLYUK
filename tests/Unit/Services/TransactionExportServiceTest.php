<?php

namespace Tests\Unit\Services;

use App\Models\Donation;
use App\Models\Event;
use App\Models\User;
use App\Services\EventReportExportService;
use App\Services\TransactionExportService;
use Carbon\Carbon;
use Tests\TestCase;

class TransactionExportServiceTest extends TestCase
{
    private function makeService(): TransactionExportService
    {
        return new TransactionExportService(new EventReportExportService);
    }

    private function invokeProtected(TransactionExportService $service, string $method, array $args): mixed
    {
        $ref = (new \ReflectionClass($service))->getMethod($method);
        $ref->setAccessible(true);

        return $ref->invokeArgs($service, $args);
    }

    public function test_format_row_handles_ticket_label_anonymity_wib_and_formula_sanitization(): void
    {
        $service = $this->makeService();

        $event = new Event(['title' => '=SUM(A1:A2) Workshop']);
        $admin = new User(['name' => '@Admin']);

        $donation = new Donation([
            'trx_code' => 'TRX-20270101-TEST',
            'type' => 'event_ticket',
            'donor_name' => '+Siti',
            'donor_email' => '-siti@example.com',
            'donor_wa' => '6281234567890',
            'is_anonymous' => true,
            'amount' => 75000,
            'status' => 'verified',
            'admin_note' => "\t=cmd|' /C calc'!A0",
            'created_at' => Carbon::parse('2027-01-01 07:00:00', 'Asia/Jakarta'),
            'verified_at' => Carbon::parse('2027-01-01 09:30:15', 'Asia/Jakarta'),
        ]);
        $donation->setRelation('event', $event);
        $donation->setRelation('verifiedBy', $admin);

        $row = $this->invokeProtected($service, 'formatRow', [$donation]);

        $this->assertSame('TRX-20270101-TEST', $row[0]);
        $this->assertSame('2027-01-01 07:00:00 WIB', $row[1]);
        $this->assertSame('Tiket Kegiatan', $row[2]);
        $this->assertSame("'=SUM(A1:A2) Workshop", $row[3]);
        $this->assertSame("'+Siti (Anonim Publik)", $row[4]);
        $this->assertSame("'-siti@example.com", $row[5]);
        $this->assertSame('6281234567890', $row[6]);
        $this->assertSame('75000.00', $row[7]);
        $this->assertSame('Verified', $row[8]);
        $this->assertSame("'@Admin", $row[9]);
        $this->assertSame('2027-01-01 09:30:15 WIB', $row[10]);
        $this->assertSame("'\t=cmd|' /C calc'!A0", $row[11]);

        $generalDonation = new Donation([
            'type' => 'donation',
            'donor_name' => '  =leading',
            'is_anonymous' => false,
            'amount' => 15000,
            'status' => 'pending',
        ]);
        $generalDonation->id = 9;
        $generalDonation->setRelation('event', null);
        $generalDonation->setRelation('verifiedBy', null);

        $generalRow = $this->invokeProtected($service, 'formatRow', [$generalDonation]);

        $this->assertSame('#9', $generalRow[0]);
        $this->assertSame('-', $generalRow[1]);
        $this->assertSame('Donasi Program', $generalRow[2]);
        $this->assertSame('Umum', $generalRow[3]);
        $this->assertSame("'  =leading", $generalRow[4]);
        $this->assertSame('-', $generalRow[10]);
    }

    public function test_build_xml_row_strips_illegal_control_chars_and_escapes_xml(): void
    {
        $service = $this->makeService();
        $dirty = "A\x00B\x07C\x08D\x0BE\x0CF\x0EG\x1FH";
        $xmlEntities = "<tag attr=\"1\" alt='2'> & value";

        $rowXml = $this->invokeProtected($service, 'buildXmlRow', [2, [$dirty, $xmlEntities]]);
        $parsed = simplexml_load_string($rowXml);

        $this->assertNotFalse($parsed);
        $this->assertSame('ABCDEFGH', (string) $parsed->c[0]->is->t);
        $this->assertSame($xmlEntities, (string) $parsed->c[1]->is->t);
    }
}

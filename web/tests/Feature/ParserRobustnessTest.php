<?php

namespace Tests\Feature;

use App\Dmarc\AggregateReportParser;
use App\Dmarc\ReportParseException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Booted app, so PHP warnings become exceptions exactly as they do in the queue worker. */
class ParserRobustnessTest extends TestCase
{
    private function report(string $record, int|string $begin = 1731888000, int|string $end = 1731974399): string
    {
        return '<?xml version="1.0"?><feedback><report_metadata><org_name>a</org_name><report_id>1</report_id>'
            ."<date_range><begin>{$begin}</begin><end>{$end}</end></date_range></report_metadata>"
            ."<policy_published><domain>example.com</domain></policy_published>{$record}</feedback>";
    }

    private const ROW = '<row><source_ip>192.0.2.1</source_ip><count>3</count></row>';

    public function test_missing_optional_elements_do_not_fail_the_import(): void
    {
        $r = app(AggregateReportParser::class)->parse($this->report('<record>'.self::ROW.'</record>'));

        $rec = $r->records[0];
        $this->assertSame(3, $rec->count);
        $this->assertSame('none', $rec->disposition);
        $this->assertFalse($rec->dmarcPass());
        $this->assertSame([], $rec->dkimResults);
        $this->assertSame([], $rec->spfResults);
        $this->assertSame([], $rec->reasons);
        $this->assertSame('', $rec->headerFrom);
    }

    public function test_record_without_a_row_is_skipped(): void
    {
        $this->assertSame([], app(AggregateReportParser::class)->parse($this->report('<record/>'))->records);
    }

    public function test_missing_date_range_is_a_parse_error(): void
    {
        $xml = preg_replace('#<date_range>.*</date_range>#', '', $this->report(''));
        $this->expectException(ReportParseException::class);
        app(AggregateReportParser::class)->parse($xml);
    }

    public static function implausibleReports(): array
    {
        $row = fn (string $count) => "<record><row><source_ip>192.0.2.1</source_ip><count>{$count}</count></row></record>";

        return [
            'year 5138' => [$row('1'), '99999999999', '99999999999'],
            'before DMARC' => [$row('1'), '0', '86400'],
            'ends before it begins' => [$row('1'), '1731974399', '1731888000'],
            'huge count' => [$row('999999999999'), '1731888000', '1731974399'],
            'huge total' => [$row('600000000').$row('600000000'), '1731888000', '1731974399'],
        ];
    }

    #[DataProvider('implausibleReports')]
    public function test_rejects_implausible_values(string $records, string $begin, string $end): void
    {
        $this->expectException(ReportParseException::class);
        app(AggregateReportParser::class)->parse($this->report($records, $begin, $end));
    }
}

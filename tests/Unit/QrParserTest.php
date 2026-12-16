<?php

namespace Tests\Unit;

use App\Services\QrParser;
use PHPUnit\Framework\TestCase;

class QrParserTest extends TestCase
{
    public function test_it_parses_ekanban_qr(): void
    {
        $result = (new QrParser)->parseEkanban('m13-ste-10101-00#66130-bz010-00-kz#00020#001-001#0#20240127#F-12#3 ');

        $this->assertSame([
            'module_no' => 'M13-STE-10101',
            'part_no' => '66130-BZ010',
            'qty' => 20,
        ], $result);
    }

    public function test_it_returns_nulls_for_unknown_ekanban_format(): void
    {
        $this->assertSame(
            ['module_no' => null, 'part_no' => null, 'qty' => null],
            (new QrParser)->parseEkanban('RANDOMTEXT'),
        );
    }

    public function test_it_parses_export_child_kanban_qr(): void
    {
        $parser = new QrParser;

        $this->assertSame(
            '82715-0DM60',
            $parser->parseChildKanban('KBN1261447652      827150DM600000650001           807B938W827150DM6000A64789202612009170000056'),
        );
        $this->assertSame('47356-KK030', $parser->parseChildKanban('kbn1261447652      47356KK0300000650001'));
        $this->assertSame('82715-0K461', $parser->parseChildKanban('KBN1261447652827150K4610000650001'));
        $this->assertNull($parser->parseChildKanban('827150DM600052'));
        $this->assertNull($parser->parseChildKanban('KBN12345 827150DM60'));
    }

    public function test_it_parses_internal_label_qr(): void
    {
        $parser = new QrParser;

        $this->assertSame('66130-BZ010', $parser->parseLabel('T 12 L 23 A_4_66130-BZ010_1'));
        $this->assertSame('32113-BZ070', $parser->parseLabel('PR6 19 J 21 B_3_32113-BZ070_3'));
        $this->assertNull($parser->parseLabel('AB-123'));
    }
}

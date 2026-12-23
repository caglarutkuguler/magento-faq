<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Test\Unit\Model\Transfer;

use Megventure\Faq\Model\Transfer\CsvWriter;
use PHPUnit\Framework\TestCase;

/**
 * The exchange file: header, quoting, formula guard.
 */
class CsvWriterTest extends TestCase
{
    /**
     * Header first, every cell quoted, Excel's byte order mark in front.
     *
     * @return void
     */
    public function testFormat(): void
    {
        $csv = (new CsvWriter())->format([
            ['1', '0', 'Say "hi"?', '<p>Yes</p>', '0', '41|42', '10', '1'],
        ]);

        $this->assertStringStartsWith(
            "\xEF\xBB\xBF" . 'entry_id,store_id,question,answer,product_id,category_ids,position,is_active' . "\r\n",
            $csv
        );
        $this->assertStringContainsString('"1","0","Say ""hi""?","<p>Yes</p>","0","41|42","10","1"', $csv);
    }

    /**
     * Text a spreadsheet would run as a formula is neutralised and restored exactly.
     *
     * @return void
     */
    public function testFormulaGuardRoundTrip(): void
    {
        $writer = new CsvWriter();
        foreach (['=1+1', '+SUM(A1)', '-2', '@x', "'=kept", 'plain', '', "'"] as $text) {
            $this->assertSame($text, $writer->restore($writer->neutralise($text)), $text);
        }
        $this->assertSame("'=1+1", $writer->neutralise('=1+1'));
        $this->assertSame('plain', $writer->neutralise('plain'));
    }
}

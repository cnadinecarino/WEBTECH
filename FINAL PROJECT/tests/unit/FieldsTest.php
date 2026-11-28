<?php

use App\Libraries\Fields;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class FieldsTest extends CIUnitTestCase
{
    public function testMoneyUsesExactCents(): void
    {
        $this->assertSame(13010, Fields::cents('130.10'));
        $this->assertSame('390.30', Fields::decimal(Fields::cents('130.10') * 3));
    }
    public function testFractionalSaleQuantityIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Fields::integer('1.5', 'Quantity', 1);
    }
    public function testNegativeStockIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Fields::integer('-1', 'Stock');
    }
    public function testSubCentPriceIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Fields::cents('130.001');
    }
}

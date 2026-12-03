<?php

namespace IO\Tests\Unit\Constants;

use IO\Constants\ShippingCountry;
use IO\Tests\TestCase;

class ShippingCountryTest extends TestCase
{
    /**
     * @dataProvider dataProviderAddressFormat
     */
    public function testGetAddressFormat($countryId, string $expectedFormat)
    {
        $this->assertSame($expectedFormat, ShippingCountry::getAddressFormat($countryId));
    }

    public static function dataProviderAddressFormat(): array
    {
        return [
            'UK as int'                => [12, ShippingCountry::ADDRESS_FORMAT_EN],
            'UK as string (form data)' => ['12', ShippingCountry::ADDRESS_FORMAT_EN],
            'Germany as int'           => [1, ShippingCountry::ADDRESS_FORMAT_DE],
            'Germany as string'        => ['1', ShippingCountry::ADDRESS_FORMAT_DE],
            'null'                     => [null, ShippingCountry::ADDRESS_FORMAT_DE],
            'empty string'             => ['', ShippingCountry::ADDRESS_FORMAT_DE],
        ];
    }
}

<?php

namespace Tests\Unit;

use App\Services\Cfdi\CfdiCalculator;
use App\Services\Cfdi\CfdiXmlBuilder;
use Tests\TestCase;

class CfdiXmlBuilderTest extends TestCase
{
    public function test_it_builds_the_required_cfdi_nodes(): void
    {
        $document = $this->document();
        $xpath = $this->xpath($document);

        $this->assertSame(1, $xpath->query('/cfdi:Comprobante')->length);
        $this->assertSame(1, $xpath->query('/cfdi:Comprobante/cfdi:Emisor')->length);
        $this->assertSame(1, $xpath->query('/cfdi:Comprobante/cfdi:Receptor')->length);
        $this->assertSame(3, $xpath->query('/cfdi:Comprobante/cfdi:Conceptos/cfdi:Concepto')->length);
    }

    public function test_it_writes_calculated_totals_to_comprobante(): void
    {
        $root = $this->document()->documentElement;

        $this->assertSame('8026.46', $root->getAttribute('SubTotal'));
        $this->assertSame('9310.69', $root->getAttribute('Total'));
    }

    public function test_it_writes_concept_and_global_taxes(): void
    {
        $document = $this->document();
        $xpath = $this->xpath($document);

        $conceptTaxes = $xpath->query('/cfdi:Comprobante/cfdi:Conceptos/cfdi:Concepto/cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado');
        $globalTaxes = $xpath->query('/cfdi:Comprobante/cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado');

        $this->assertSame(3, $conceptTaxes->length);
        $this->assertSame('367.401600', $conceptTaxes->item(0)->getAttribute('Importe'));
        $this->assertSame(1, $globalTaxes->length);
        $this->assertSame('1284.23', $globalTaxes->item(0)->getAttribute('Importe'));
    }

    private function document(): \DOMDocument
    {
        $data = $this->input();
        $calculation = (new CfdiCalculator())->calculate($data);

        return (new CfdiXmlBuilder())->build($data, $calculation);
    }

    private function xpath(\DOMDocument $document): \DOMXPath
    {
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('cfdi', 'http://www.sat.gob.mx/cfd/4');

        return $xpath;
    }

    private function input(): array
    {
        return json_decode(file_get_contents(base_path('examples/input.json')), true, 512, JSON_THROW_ON_ERROR);
    }
}

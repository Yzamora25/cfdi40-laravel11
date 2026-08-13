<?php

namespace App\Services\Cfdi;

use DOMDocument;

class CfdiXmlBuilder
{
    private const CFDI_NS = 'http://www.sat.gob.mx/cfd/4';

    private const XSI_NS = 'http://www.w3.org/2001/XMLSchema-instance';

    public function build(array $data, array $calculation): DOMDocument
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->formatOutput = true;
        $document->preserveWhiteSpace = false;

        $comprobante = $document->createElementNS(self::CFDI_NS, 'cfdi:Comprobante');
        $document->appendChild($comprobante);

        $comprobante->setAttributeNS(
            self::XSI_NS,
            'xsi:schemaLocation',
            self::CFDI_NS . ' ' . config('cfdi.xsd_url')
        );

        $fecha = $data['comprobante']['fecha']
            ?? now(config('cfdi.timezone'))->format('Y-m-d\TH:i:s');

        $this->setAttributes($comprobante, [
            'Version' => $data['comprobante']['version'],
            'Serie' => $data['comprobante']['serie'],
            'Folio' => $data['comprobante']['folio'],
            'Fecha' => $fecha,
            'Sello' => config('cfdi.demo.sello'),
            'FormaPago' => $data['comprobante']['formaPago'],
            'NoCertificado' => config('cfdi.demo.no_certificado'),
            'Certificado' => config('cfdi.demo.certificado'),
            'SubTotal' => $calculation['subtotal'],
            'Moneda' => $data['comprobante']['moneda'],
            'TipoCambio' => $data['comprobante']['tipoCambio'],
            'Total' => $calculation['total'],
            'TipoDeComprobante' => $data['comprobante']['tipoDeComprobante'],
            'Exportacion' => $data['comprobante']['exportacion'],
            'MetodoPago' => $data['comprobante']['metodoPago'],
            'LugarExpedicion' => $data['comprobante']['lugarExpedicion'],
        ]);

        $emisor = $document->createElementNS(self::CFDI_NS, 'cfdi:Emisor');
        $this->setAttributes($emisor, [
            'Rfc' => $data['emisor']['rfc'],
            'Nombre' => $data['emisor']['nombre'],
            'RegimenFiscal' => $data['emisor']['regimenFiscal'],
        ]);
        $comprobante->appendChild($emisor);

        $receptor = $document->createElementNS(self::CFDI_NS, 'cfdi:Receptor');
        $this->setAttributes($receptor, [
            'Rfc' => $data['receptor']['rfc'],
            'Nombre' => $data['receptor']['nombre'],
            'DomicilioFiscalReceptor' => $data['receptor']['domicilioFiscalReceptor'],
            'RegimenFiscalReceptor' => $data['receptor']['regimenFiscalReceptor'],
            'UsoCFDI' => $data['receptor']['usoCFDI'],
        ]);
        $comprobante->appendChild($receptor);

        $conceptosNode = $document->createElementNS(self::CFDI_NS, 'cfdi:Conceptos');
        $comprobante->appendChild($conceptosNode);

        foreach ($calculation['conceptos'] as $concept) {
            $concepto = $document->createElementNS(self::CFDI_NS, 'cfdi:Concepto');

            $this->setAttributes($concepto, [
                'ClaveProdServ' => $concept['claveProdServ'],
                'Cantidad' => $concept['cantidad'],
                'ClaveUnidad' => $concept['claveUnidad'],
                'Unidad' => $concept['unidad'] ?? '',
                'Descripcion' => $concept['descripcion'],
                'ValorUnitario' => $concept['valorUnitario'],
                'Importe' => $concept['importeCalculado'],
                'ObjetoImp' => $concept['objetoImp'],
            ]);

            $impuestos = $document->createElementNS(self::CFDI_NS, 'cfdi:Impuestos');
            $traslados = $document->createElementNS(self::CFDI_NS, 'cfdi:Traslados');
            $traslado = $document->createElementNS(self::CFDI_NS, 'cfdi:Traslado');

            $this->setAttributes($traslado, [
                'Base' => $concept['baseCalculada'],
                'Impuesto' => '002',
                'TipoFactor' => 'Tasa',
                'TasaOCuota' => $concept['tasaIva'],
                'Importe' => $concept['ivaCalculado'],
            ]);

            $traslados->appendChild($traslado);
            $impuestos->appendChild($traslados);
            $concepto->appendChild($impuestos);
            $conceptosNode->appendChild($concepto);
        }

        $impuestosGlobales = $document->createElementNS(self::CFDI_NS, 'cfdi:Impuestos');
        $impuestosGlobales->setAttribute('TotalImpuestosTrasladados', $calculation['totalTaxes']);

        $trasladosGlobales = $document->createElementNS(self::CFDI_NS, 'cfdi:Traslados');
        $trasladoGlobal = $document->createElementNS(self::CFDI_NS, 'cfdi:Traslado');

        $this->setAttributes($trasladoGlobal, [
            'Base' => $calculation['subtotal'],
            'Impuesto' => '002',
            'TipoFactor' => 'Tasa',
            'TasaOCuota' => '0.160000',
            'Importe' => $calculation['totalTaxes'],
        ]);

        $trasladosGlobales->appendChild($trasladoGlobal);
        $impuestosGlobales->appendChild($trasladosGlobales);
        $comprobante->appendChild($impuestosGlobales);

        return $document;
    }

    private function setAttributes(\DOMElement $element, array $attributes): void
    {
        foreach ($attributes as $name => $value) {
            $element->setAttribute($name, (string) $value);
        }
    }
}

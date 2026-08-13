<?php

namespace App\Services\Cfdi;

use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class CfdiInputValidator
{
    public function validate(array $data): void
    {
        $validator = Validator::make($data, [
            'comprobante' => ['required', 'array'],
            'comprobante.version' => ['required', 'in:4.0'],
            'comprobante.tipoDeComprobante' => ['required', 'in:I'],
            'comprobante.exportacion' => ['required', 'string'],
            'comprobante.formaPago' => ['required', 'string'],
            'comprobante.metodoPago' => ['required', 'string'],
            'comprobante.tipoCambio' => ['required', 'numeric'],
            'comprobante.moneda' => ['required', 'string', 'size:3'],
            'comprobante.lugarExpedicion' => ['required', 'digits:5'],
            'comprobante.serie' => ['required', 'string'],
            'comprobante.folio' => ['required', 'string'],

            'emisor.rfc' => ['required', 'string'],
            'emisor.nombre' => ['required', 'string'],
            'emisor.regimenFiscal' => ['required', 'string'],

            'receptor.rfc' => ['required', 'string'],
            'receptor.nombre' => ['required', 'string'],
            'receptor.regimenFiscalReceptor' => ['required', 'string'],
            'receptor.domicilioFiscalReceptor' => ['required', 'digits:5'],
            'receptor.usoCFDI' => ['required', 'string'],

            'conceptos' => ['required', 'array', 'min:1'],
            'conceptos.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'conceptos.*.claveUnidad' => ['required', 'string'],
            'conceptos.*.unidad' => ['nullable', 'string'],
            'conceptos.*.valorUnitario' => ['required', 'numeric', 'gte:0'],
            'conceptos.*.claveProdServ' => ['required', 'string'],
            'conceptos.*.descripcion' => ['required', 'string'],
            'conceptos.*.objetoImp' => ['required', 'string'],
            'conceptos.*.iva' => ['required', 'numeric', 'gte:0'],
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException(
                $validator->errors()->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );
        }
    }
}

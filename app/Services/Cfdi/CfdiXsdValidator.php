<?php

namespace App\Services\Cfdi;

use DOMDocument;
use Illuminate\Support\Facades\File;

class CfdiXsdValidator
{
    public function validate(string $xmlPath): array
    {
        $xsdPath = $this->prepareLocalSchema();

        libxml_use_internal_errors(true);
        libxml_clear_errors();

        $document = new DOMDocument();
        $loaded = $document->load($xmlPath, LIBXML_NOBLANKS | LIBXML_NONET);

        if (! $loaded) {
            return [
                'valid' => false,
                'errors' => $this->collectErrors(),
            ];
        }

        $valid = $document->schemaValidate($xsdPath);
        $errors = $this->collectErrors();

        libxml_clear_errors();

        return [
            'valid' => $valid,
            'errors' => $errors,
        ];
    }

    private function prepareLocalSchema(): string
    {
        $source = resource_path('sat/xsd');
        $runtime = storage_path('app/cfdi/xsd-runtime');

        File::ensureDirectoryExists($runtime);

        $main = File::get("{$source}/cfdv40.xsd");
        $main = str_replace(
            [
                'http://www.sat.gob.mx/sitio_internet/cfd/catalogos/catCFDI.xsd',
                'https://www.sat.gob.mx/sitio_internet/cfd/catalogos/catCFDI.xsd',
            ],
            'catCFDI.xsd',
            $main
        );
        $main = str_replace(
            [
                'http://www.sat.gob.mx/sitio_internet/cfd/tipoDatos/tdCFDI/tdCFDI.xsd',
                'https://www.sat.gob.mx/sitio_internet/cfd/tipoDatos/tdCFDI/tdCFDI.xsd',
            ],
            'tdCFDI.xsd',
            $main
        );
        File::put("{$runtime}/cfdv40.xsd", $main);

        $catalog = File::get("{$source}/catCFDI.xsd");
        $catalog = str_replace(
            [
                'http://www.sat.gob.mx/sitio_internet/cfd/tipoDatos/tdCFDI/tdCFDI.xsd',
                'https://www.sat.gob.mx/sitio_internet/cfd/tipoDatos/tdCFDI/tdCFDI.xsd',
            ],
            'tdCFDI.xsd',
            $catalog
        );
        File::put("{$runtime}/catCFDI.xsd", $catalog);

        File::copy("{$source}/tdCFDI.xsd", "{$runtime}/tdCFDI.xsd");

        return "{$runtime}/cfdv40.xsd";
    }

    private function collectErrors(): array
    {
        return array_map(
            static fn ($error) => [
                'level' => match ($error->level) {
                    LIBXML_ERR_WARNING => 'warning',
                    LIBXML_ERR_ERROR => 'error',
                    LIBXML_ERR_FATAL => 'fatal',
                    default => 'unknown',
                },
                'code' => $error->code,
                'line' => $error->line,
                'column' => $error->column,
                'message' => trim($error->message),
            ],
            libxml_get_errors()
        );
    }
}

<?php

namespace App\Console\Commands;

use App\Services\Cfdi\CfdiCalculator;
use App\Services\Cfdi\CfdiInputValidator;
use App\Services\Cfdi\CfdiXmlBuilder;
use App\Services\Cfdi\CfdiXsdValidator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use JsonException;
use Throwable;

class GenerateCfdiCommand extends Command
{
    protected $signature = 'cfdi:generate {input : Ruta del archivo JSON} {--output= : Ruta donde se guardara el XML}';

    protected $description = 'Genera y valida un CFDI 4.0 de tipo ingreso';

    public function handle(
        CfdiInputValidator $inputValidator,
        CfdiCalculator $calculator,
        CfdiXmlBuilder $xmlBuilder,
        CfdiXsdValidator $xsdValidator
    ): int
    {
        try {
            $inputPath = base_path($this->argument('input'));

            if (! File::exists($inputPath)) {
                $this->error("No existe el archivo: {$inputPath}");

                return self::FAILURE;
            }

            $data = json_decode(File::get($inputPath), true, 512, JSON_THROW_ON_ERROR);

            $inputValidator->validate($data);

            $calculation = $calculator->calculate($data);
            $document = $xmlBuilder->build($data, $calculation);

            $fileName = sprintf(
                '%s-%s.xml',
                $data['comprobante']['serie'],
                $data['comprobante']['folio']
            );

            $relativeOutput = $this->resolveOutputPath(
                $this->option('output'),
                $fileName
            );

            $outputPath = base_path($relativeOutput);

            File::ensureDirectoryExists(dirname($outputPath));
            $document->save($outputPath);

            $validation = $xsdValidator->validate($outputPath);

            $this->newLine();
            $this->info('CFDI generado correctamente.');
            $this->newLine();

            $this->table(
                ['Concepto', 'Importe', 'IVA'],
                collect($calculation['conceptos'])
                    ->map(fn ($concept, $index) => [
                        'Concepto ' . ($index + 1),
                        $concept['importeCalculado'],
                        $concept['ivaCalculado'],
                    ])
                    ->all()
            );

            $this->table(
                ['Subtotal', 'Impuestos', 'Total'],
                [[
                    $calculation['subtotal'],
                    $calculation['totalTaxes'],
                    $calculation['total'],
                ]]
            );

            $this->line("XML: {$relativeOutput}");
            $this->newLine();

            if ($validation['valid']) {
                $this->info('XML valido contra SAT CFDI 4.0 XSD.');

                return self::SUCCESS;
            }

            $this->error('XML NO valido contra SAT CFDI 4.0 XSD.');
            $this->newLine();

            $this->table(
                ['Nivel', 'Codigo', 'Linea', 'Columna', 'Error'],
                collect($validation['errors'])
                    ->map(fn ($error) => [
                        $error['level'],
                        $error['code'],
                        $error['line'],
                        $error['column'],
                        $error['message'],
                    ])
                    ->all()
            );

            return self::FAILURE;
        } catch (JsonException $exception) {
            $this->error('El archivo JSON no es valido.');
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function resolveOutputPath(?string $output, string $fileName): string
    {
        if (! $output) {
            return "storage/app/cfdi/{$fileName}";
        }

        $normalized = str_replace('\\', '/', $output);

        if (str_ends_with($normalized, '/') || pathinfo($normalized, PATHINFO_EXTENSION) === '') {
            return rtrim($normalized, '/') . "/{$fileName}";
        }

        return $normalized;
    }
}

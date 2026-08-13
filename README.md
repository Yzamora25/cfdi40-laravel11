# CFDI 4.0

Proyecto en Laravel 11 para generar un XML CFDI 4.0 de tipo ingreso a partir de un archivo JSON.

El flujo que sigue el comando es:

```text
JSON -> validacion -> calculos -> XML -> validacion XSD
```

## Requisitos

- PHP 8.2 o superior
- Composer

## Instalacion

```bash
composer install
```

## Ejecutar la prueba

El JSON de entrada esta en `examples/input.json`.

Para generar el XML:

```bash
php artisan cfdi:generate examples/input.json --output=examples/output/
```

El archivo se genera en:

```text
examples/output/KUAF-7189.xml
```

Tambien se puede indicar la ruta completa del archivo:

```bash
php artisan cfdi:generate examples/input.json --output=examples/output/KUAF-7189.xml
```

Si no se manda `--output`, el XML se guarda en `storage/app/cfdi/`.

## Validacion

El mismo comando valida el XML contra el XSD de CFDI 4.0 del SAT.

Los XSD estan incluidos en:

```text
resources/sat/xsd/
```

Se dejaron locales para que la revision no dependa de descargar archivos del SAT al momento de ejecutar.

## Resultado esperado

Con el JSON de ejemplo, los importes calculados son:

```text
Concepto 1: 2296.260000 | IVA 367.401600
Concepto 2: 5567.400000 | IVA 890.784000
Concepto 3:  162.800000 | IVA  26.048000
```

Totales:

```text
Subtotal:              8026.46
Impuestos trasladados: 1284.23
Total:                 9310.69
```

## Estructura principal

```text
app/Services/Cfdi/CfdiInputValidator.php
app/Services/Cfdi/CfdiCalculator.php
app/Services/Cfdi/CfdiXmlBuilder.php
app/Services/Cfdi/CfdiXsdValidator.php
app/Console/Commands/GenerateCfdiCommand.php
```

`CfdiCalculator` hace los calculos con `brick/math` para evitar operaciones con float. `CfdiXmlBuilder` solo construye el XML con `DOMDocument`.

## Tests

```bash
php artisan test
```

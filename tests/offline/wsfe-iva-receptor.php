<?php
/**
 * Regresión de serialización WSFE. No autentica ni realiza solicitudes de red.
 * Ejecutar: php tests/offline/wsfe-iva-receptor.php
 */

declare(strict_types=1);

if (!extension_loaded('soap') || !extension_loaded('dom')) {
    fwrite(STDERR, "Se requieren las extensiones soap y dom.\n");
    exit(1);
}

$root = dirname(__DIR__, 2);
require_once $root . '/src/Multinexo/Afip/Traits/Logging.php';
require_once $root . '/src/Multinexo/Afip/WSFE/WsFuncionesInternas.php';
require_once $root . '/src/Multinexo/Afip/Constants/CondicionesIVA.php';

class OfflineWsfeSoapClient extends SoapClient
{
    public $requestXml = '';
    public $operation = '';

    // Interceptar el transporte impide enviar incluso las credenciales ficticias.
    public function __doRequest($request, $location, $action, $version, $oneWay = false): string
    {
        $this->requestXml = $request;

        return sprintf(
            '<soap:Envelope xmlns:soap="http://www.w3.org/2003/05/soap-envelope">'
            . '<soap:Body><%1$sResponse xmlns="http://ar.gov.afip.dif.FEV1/">'
            . '<%1$sResult/></%1$sResponse></soap:Body></soap:Envelope>',
            $this->operation
        );
    }
}

function verify($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$parser = new \Multinexo\Afip\WSFE\WsFuncionesInternas();
$auth = ['Token' => 'OFFLINE', 'Sign' => 'OFFLINE', 'Cuit' => 20000000000];
$cases = [
    ['FECAESolicitar', 6, \Multinexo\Afip\Constants\CondicionesIVA::CONSUMIDOR_FINAL],
    ['FECAESolicitar', 1, \Multinexo\Afip\Constants\CondicionesIVA::RESPONSABLE_INSCRIPTO],
    ['FECAEARegInformativo', 6, \Multinexo\Afip\Constants\CondicionesIVA::CONSUMIDOR_FINAL],
];

try {
    foreach ($cases as $case) {
        list($operation, $type, $condition) = $case;
        $invoice = (object) [
            'cantidadRegistros' => 1, 'puntoVenta' => 1, 'codigoComprobante' => $type,
            'codigoConcepto' => 1, 'codigoDocumento' => 99, 'numeroDocumento' => 0,
            'numeroComprobante' => 1, 'fechaEmision' => '20261202',
            'importeTotal' => 121, 'importeNoGravado' => 0, 'importeGravado' => 100,
            'importeExento' => 0, 'importeOtrosTributos' => 0, 'importeIVA' => 21,
            'codigoMoneda' => 'PES', 'cotizacionMoneda' => 1,
            'condicionIVAReceptorId' => $condition,
            'arraySubtotalesIVA' => (object) ['subtotalIVA' => [
                (object) ['codigoIva' => 5, 'baseImponible' => 100, 'importe' => 21],
            ]],
        ];
        $data = $parser->parseFacturaArray($invoice);
        $requestKey = 'FeCAEReq';
        $detailName = 'FECAEDetRequest';
        if ($operation === 'FECAEARegInformativo') {
            $detail = $data->FeDetReq->FECAEDetRequest;
            $detail->CAEA = '12345678901234';
            $data->FeDetReq = (object) ['FECAEADetRequest' => $detail];
            $requestKey = 'FeCAEARegInfReq';
            $detailName = 'FECAEADetRequest';
        }

        $client = new OfflineWsfeSoapClient($root . '/src/Multinexo/Afip/WSFE/wsfe.wsdl', [
            'soap_version' => SOAP_1_2, 'cache_wsdl' => WSDL_CACHE_NONE,
            'exceptions' => true, 'trace' => 1,
        ]);
        $client->operation = $operation;
        $client->__soapCall($operation, [['Auth' => $auth, $requestKey => $data]]);

        $xml = new DOMDocument();
        verify($xml->loadXML($client->requestXml), 'No se generó un XML válido.');
        $xpath = new DOMXPath($xml);
        $xpath->registerNamespace('fe', 'http://ar.gov.afip.dif.FEV1/');
        $path = '//fe:' . $detailName;
        $nodes = $xpath->query($path . '/fe:CondicionIVAReceptorId');
        verify($nodes->length === 1, $operation . ': falta CondicionIVAReceptorId en el XML SOAP.');
        verify($nodes->item(0)->textContent === (string) $condition, 'La condición IVA cambió.');
        verify($xpath->evaluate('string(' . $path . '/fe:MonId)') === 'PES', 'Se perdió MonId.');
        verify($xpath->evaluate('string(' . $path . '/fe:Iva/fe:AlicIva/fe:Importe)') === '21', 'Se perdió el importe IVA.');
        verify($xpath->query($path . '/fe:CondicionIVAReceptorId/preceding-sibling::*[1][self::fe:MonCotiz]')->length === 1, 'Orden incorrecto después de MonCotiz.');
        verify($xpath->query($path . '/fe:CondicionIVAReceptorId/following-sibling::fe:Iva')->length === 1, 'Orden incorrecto antes de Iva.');
        if ($operation === 'FECAEARegInformativo') {
            verify($xpath->evaluate('string(' . $path . '/fe:CAEA)') === '12345678901234', 'Se perdió CAEA.');
        }
        echo 'OK: ', $operation, ', condición IVA ', $condition, " presente en XML SOAP.\n";
    }
    echo "3 casos correctos; sin autenticación ni solicitudes de red.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}

<?php

include 'credentials.php';

$url = "https://api.meinverein.de/protected/mv365/club/" . $clubId . "/contribution/rates";


$data = [
    "name" => "Testkurs 2",
    "kind" => 0,
    "interval" => 4,
    "isNegative" => false,
    "taxCategory" => null,
    // "activatedAt" => "2026-04-23T17:36:39.028Z",
    "amountType" => 1,
    "unitType" => 0,
    "amount" => 40,
    "invoiceText" => "<BEZEICHNUNG> <ABRECHNUNGSZEITRAUM>",
    "billingPeriod" => "current",
    "vatPercent" => 0,
    "costCenterId" => null,
    "agedRates" => null
];


$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer $token",
        "Content-Type: application/json",
        "Accept: application/json"
    ],
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_error($ch)) {
    echo "cURL Fehler: " . curl_error($ch);
} else {
    echo "HTTP Status: " . $httpCode . "\n";

    echo "<pre>";
    print_r(json_decode($response, true));
    echo "</pre>";
}

curl_close($ch);



<?php

include 'credentials.php';

$memberId = 111111111;

$url = "https://api.meinverein.de/protected/mv365/clubs/" . $clubId . "/members/" . $memberId;


$data = [
    "firstName" => "Max",
    "lastName" => "Mustermann",
    "paymentType" => [
        "type" => 2,
        "sepaMandateReference" => null,
        "clubMemberId" => 111111111,
        "seperateRatesInInvoice" => null,
        "payerMemberId" => 222222222,
    ],
    // "clubMemberCompanyContacts" => [

    //     [
    //         "clubMemberId" => 21136747,

    //         // "firstName" => "b",
    //         // "lastName"  => "d",
    //         // "email"     => "max@example.com",

    //         // "salutation" => 807199,

    //         "isInvoiceRecipient" => true,
    //         "isCorrespondenceRecipient" => true,
    //         "isFavorite" => false,

    //         // "parentMemberType" => 0,
    //         // "parentMemberId" => null,

    //         "communicationChannel" => 1,
    //         "gender" => 2,

    //         // "letterSalutationType" => 1,

    //         // "address" => [
    //         //     "addressLine1" => "Musterstraße 1",
    //         //     "zip" => "12345",
    //         //     "city" => "Musterstadt",
    //         //     "countryId" => 2
    //         // ]
    //     ]

    // ]
];


$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => "PATCH",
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



<?php

include 'credentials.php';


$pdo = new PDO('mysql:host=localhost;dbname=linear', 'root', '');

$stmt = $pdo->prepare("select a.Vorname, a.Nachname, a.clubmemberid as clubmemberida, b.clubmemberid as clubmemberidb, b.Vorname as VornameB, b.Nachname as NachnameB from adresse as a inner join adresse as b on a.AdrNrKIH = b.AdrNr where a.clubmemberid is not null and a.AdrNrKIH is not null and a.clubmemberid = 21146107");

$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// print_r($results);

foreach ($results as $row) {


    $url = "https://api.meinverein.de/protected/mv365/clubs/" . $clubId . "/members/" . $row['clubmemberida'];

    $data = [
        "firstName" => $row['Vorname'],
        "lastName" => $row['Nachname'],
        "paymentType" => [
            "type" => 2,
            "sepaMandateReference" => null,
            "clubMemberId" => $row['clubmemberida'],
            "seperateRatesInInvoice" => null,
            "payerMemberId" => $row['clubmemberidb'],
        ],
        "clubMemberCompanyContacts" => [
            [
                // "id" => null,
                // "salutation" => 784479,
                // "formOfAddressLabel" => "keine Angabe",
                // "gender" => $payerData['gender'],
                // "title" => $payerData['title'],
                // "letterSalutationType" => 1,
                // "letterSalutationText" => "Sehr geehrte Damen und Herren,",
                "firstName" => $row['VornameB'],
                "lastName" => $row['NachnameB'],
                // "function" => null,
                // "phone" => $payerData['phone'],
                // "email" => $payerData['email'],
                "parentMemberId" => $row['clubmemberidb'],
                "isInvoiceRecipient" => true,
                "isCorrespondenceRecipient" => true,
                "communicationChannel" => 0,
                "fullName" => $row['VornameB'] . " " . $row['NachnameB'],
                // "address" => [
                //     "addressLine1" => $payerData['address']['addressLine1'],
                //     "addressLine2" => $payerData['address']['addressLine2'],
                //     "zip" => $payerData['address']['zip'],
                //     "city" => $payerData['address']['city'],
                //     "countryId" => $payerData['address']['countryId'],
                //     "usePOBox" => $payerData['address']['usePOBox']
                // ],
                // "formOfAddress" => [
                //     "id" => 784479,
                //     "clubId" => $clubid,
                //     "label" => "keine Angabe",
                //     "isDefault" => true,
                //     "gender" => $payerData['gender'],
                //     "address" => "",
                //     "personalLetterSalutation" => "Sehr geehrte Damen und Herren,",
                //     "formalLetterSalutation" => "Sehr geehrte Damen und Herren,"
                // ],
                "isFavorite" => true
            ],
        ]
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

        // echo "<pre>";
        // print_r(json_decode($response, true));
        // echo "</pre>";
    }

    curl_close($ch);



}
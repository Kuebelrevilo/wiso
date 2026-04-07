<?php

include 'credentials.php';

$pdo = new PDO('mysql:host=localhost;dbname=linear', 'root', '');

$stmt = $pdo->prepare("select * from adresse inner join sepamandate on adresse.AdrNr = sepamandate.AdrNr where adresse.clubmemberid is not null and adresse.AdrNrKIH is null and adresse.Zahlungsart = 'L'");

$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

//print_r($results);

foreach ($results as $row) {

    $url = "https://api.meinverein.de/protected/mv365/clubs/" . $clubId . "/members/" . $row['clubmemberid'];

    if ($row['AbwKontoInh'] != "") {
        $bankAccountHolder = $row['AbwKontoInh'];
    } else {
        $bankAccountHolder = $row['Vorname'] . " " . $row['Nachname'];
    }


    $data = [
        "firstName" => $row['Vorname'],
        "lastName" => $row['Nachname'],
        "clubMemberSepaMandates" => [
            [
                "clubMemberId" => $row['clubmemberid'],
                "clubId" => $clubId,
                "reference" => $row['MandatsNr'],
                "bankAccountHolder" => $bankAccountHolder,
                "iban" => $row['IBAN1'],
                "bic" => $row['BIC1'],
                "type" => 0,
                "state" => 0,
                "kind" => 1,
                // "nextCharge" => 1, //Folgelastschrift
                // "lastUseDate" => $row['LetzteVerwendung'] ? date('Y-m-d\TH:i:s.000\Z', strtotime($row['LetzteVerwendung'])) : null,
                "notifyCharge" => true,
                "sepaMandateExisting" => true,
                "createDate" => $row['AngelegtAm'] ? date('Y-m-d\TH:i:s.000\Z', strtotime($row['AngelegtAm'])) : null,
                // "endDate" => $row['GultigBis'] ? date('Y-m-d\TH:i:s.000\Z', strtotime($row['GultigBis'])) : null,
                "isFavorite" => true,
            ]
        ],
        "paymentType" => [
            // "id" => 20247826,
            "type" => 0,
            "sepaMandateReference" => $row['MandatsNr'],
            "clubMemberId" => $row['clubmemberid'],
            "seperateRatesInInvoice" => null,
        ],
    ];

    if ($row['Eintritt'] != "") {
        $membershipBeginAt = date('Y-m-d\TH:i:s.000\Z', strtotime($row['Eintritt']));
        $data['membershipBeginAt'] = $membershipBeginAt;
        $data['type'] = 1;
    } else {
        $data['type'] = 2;
    }

    if ($row['GultigBis'] != null) {
        $createDate = date('Y-m-d\TH:i:s.000\Z', strtotime($row['GultigBis']));
        $data['clubMemberSepaMandates'][0]['endDate'] = $createDate;
    } else {
        $createDate = new DateTime($row['AngelegtAm']);
        $createDate->modify('+3 years');
        $data['clubMemberSepaMandates'][0]['endDate'] = $createDate->format('Y-m-d\TH:i:s.000\Z');
    }

    if ($row['LetzteVerwendung'] != null) {
        $lastUseDate = date('Y-m-d\TH:i:s.000\Z', strtotime($row['LetzteVerwendung']));
        $data['clubMemberSepaMandates'][0]['lastUseDate'] = $lastUseDate;
        $data['clubMemberSepaMandates'][0]['nextCharge'] = 1;
    } else {
        $data['clubMemberSepaMandates'][0]['nextCharge'] = 0;
    }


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
        echo "HTTP Status: " . $httpCode . "<br>";

        if ($httpCode != 200) {
            echo "Fehler: " . $row['AdrNr'] . " - " . $row['Vorname'] . " " . $row['Nachname'] . "<br>";
            echo "<pre>";
            print_r(json_decode($response, true));
            echo "</pre>";
        }

        // echo "<pre>";
        // print_r(json_decode($response, true));
        // echo "</pre>";
    }

    curl_close($ch);


}
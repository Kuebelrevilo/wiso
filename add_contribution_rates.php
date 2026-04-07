<?php

include 'credentials.php';

$contributionrates = [
    "Erwachsene" => [
        "id" => 717751,
        "amount" => "108.00"
    ],
    "Familienbeitrag" => [
        "id" => 717755,
        "amount" => "198.00"
    ],
    "Zusatzbeitrag aktiver Fußballer Erwachsener" => [
        "id" => 717757,
        "amount" => "12.00"
    ],
    "Rentner" => [
        "id" => 717758,
        "amount" => "66.00"
    ],
    "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre" => [
        "id" => 717759,
        "amount" => "6.00"
    ],
    "Kinder/Jugendliche bis 17 Jahre" => [
        "id" => 717760,
        "amount" => "78.00"
    ],

];

$pdo = new PDO('mysql:host=localhost;dbname=linear', 'root', '');

$stmt = $pdo->prepare("select * from adresse where clubmemberid is not null");
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);


foreach ($results as $row) {

    $stmt = $pdo->prepare("select * from beitraege where AdrNr = :adrnr");
    $stmt->execute([':adrnr' => $row['AdrNr']]);

    $beitraege = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $clubMemberContributionRates = [];


    $nextDueDate = new DateTime('now');


    foreach ($beitraege as $beitrag) {
        $rateInfo = $contributionrates[$beitrag['Beitrag']];
        $clubMemberContributionRates[] = [
            "clubMemberId" => $row['clubmemberid'],
            "nextDueDate" => $nextDueDate->format('Y-m-d\TH:i:s.000\Z'),
            "clubMemberContributionRateItems" => [
                [
                    "amount" => $rateInfo['amount'],
                    "itemCount" => 1,
                    "clubContributionRateId" => $rateInfo['id']
                ]
            ]

        ];
    }




    $url = "https://api.meinverein.de/protected/mv365/clubs/" . $clubId . "/members/" . $row['clubmemberid'];


    $data = [
        "firstName" => $row['Vorname'],
        "lastName" => $row['Nachname'],
        "clubMemberContributionRates" => $clubMemberContributionRates

    ];

    if ($row['Eintritt'] != "") {
        $membershipBeginAt = date('Y-m-d\TH:i:s.000\Z', strtotime($row['Eintritt']));
        $data['membershipBeginAt'] = $membershipBeginAt;
        $data['type'] = 1;
    } else {
        $data['type'] = 2;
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
        echo "HTTP Status: " . $httpCode . "\n";

        echo "<pre>";
        print_r(json_decode($response, true));
        echo "</pre>";
    }

    curl_close($ch);
}
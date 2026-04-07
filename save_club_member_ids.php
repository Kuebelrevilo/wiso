<?php

include 'credentials.php';

$url = "https://api.meinverein.de/protected/club/" . $clubId . "/list/1338707";

$data = [];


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

    $members = json_decode($response, true)['data'] ?? [];
}

curl_close($ch);



$pdo = new PDO('mysql:host=localhost;dbname=linear', 'root', '');

$stmt = $pdo->prepare("UPDATE adresse SET clubmemberid = :clubmemberid WHERE AdrNr = :adrnr");

foreach ($members as $member) {
    $clubMemberId = $member['id'] ?? null;
    $adrNr = null;

    $individualFields = $member['memberIndividualFieldData'] ?? [];
    foreach ($individualFields as $field) {
        if ($field['individualFieldId'] == 244578) {
            $adrNr = $field['values'][0] ?? null;
            break;
        }
    }

    if ($clubMemberId && $adrNr) {
        $stmt->execute([':clubmemberid' => $clubMemberId, ':adrnr' => $adrNr]);

        echo "Rows affected: " . $stmt->rowCount() . "<br>";

        echo "Aktualisiert: AdrNr " . $adrNr . " mit ClubMemberId " . $clubMemberId . "<br>";
    } else {
        echo "Fehlende Daten für Mitglied: " . ($member['firstName'] ?? 'Unbekannt') . " " . ($member['lastName'] ?? 'Unbekannt') . "<br>";
    }
}
<?php

include 'credentials.php';

$listid = 1421362;

$url = "https://api.meinverein.de/protected/club/" . $clubId . "/list/assign-members/" . $listid;


$data = [
    "clubMemberIds" => [
        21183798,
        21183924
    ]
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



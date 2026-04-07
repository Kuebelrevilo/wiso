<?php

$pdo = new PDO('mysql:host=localhost;dbname=linear', 'root', '');

$stmt = $pdo->prepare("select * from mgvert inner join (select AdrNr, max(VertragNr) as maxVertragNr from mgvert group by AdrNr) m on mgvert.AdrNr = m.AdrNr and mgvert.VertragNr = m.maxVertragNr inner join adresse on mgvert.AdrNr = adresse.AdrNr where VertragEnde is null OR VertragEnde LIKE '2025-12%'");
$stmt->execute();
$contacts = $stmt->fetchAll();

$contacts1 = [];

foreach ($contacts as $contact) {
    if ($contact['AdrNrKIH'] != null) {
        $contacts1[] = $contact['AdrNrKIH'];
    }
}

$stmt = $pdo->prepare("select * from adresse where adresse.MitglNr is not null");
$stmt->execute();
$members = $stmt->fetchAll();

$i = 0;
$m = 0;

foreach ($members as $member) {
    if (!in_array($member['AdrNr'], array_column($contacts, 'AdrNr')) && !in_array($member['AdrNrKIH'], array_column($contacts, 'AdrNr')) && !in_array($member['AdrNr'], array_column($contacts, 'AdrNrKIH')) && !in_array($member['AdrNrKIH'], $contacts1) && !in_array($member['AdrNr'], array_column($contacts, 'AbwAdrNr'))) {
        if (!str_contains($member['memofText'], 'Mün')) {

            $stmt = $pdo->prepare("select * from sepamandate where AdrNr = :adrnr");
            $stmt->execute([':adrnr' => $member['AdrNr']]);
            $sepaMandat = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($sepaMandat) {
                // echo "<span style='color: red;'>Fehlender Beitrag:</span> AdrNr " . $member['AdrNr'] . " - " . $member['Vorname'] . " " . $member['Nachname'] . " Sepa Mandat: Angelegt am: " . $sepaMandat['AngelegtAm'] . " Letzte Verwendung: " . $sepaMandat['LetzteVerwendung'] . "<br>";
            } else {
                // echo "<span style='color: red;'>Fehlender Beitrag:</span> AdrNr " . $member['AdrNr'] . " - " . $member['Vorname'] . " " . $member['Nachname'] . "<br>";
            }

            $i++;
        } else {
            $m++;
            echo $member['Vorname'] . " " . $member['Nachname'] . " - AdrNr: " . $member['AdrNr'] . "<br>";
        }

    }
}

echo "Anzahl fehlender Beiträge: " . $i . "<br>";
echo "Anzahl mit Münsterlandkarte: " . $m . "<br>";


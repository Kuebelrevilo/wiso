<?php

function insertContributionRate($AdrNr, $contributionType)
{
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO beitraege (AdrNr, Beitrag) VALUES (:adrnr, :beitragstyp)");
    $stmt->execute([':adrnr' => $AdrNr, ':beitragstyp' => $contributionType]);
}



$stmt = $pdo->prepare("select * from mgvert inner join (select AdrNr, max(VertragNr) as maxVertragNr from mgvert group by AdrNr) m on mgvert.AdrNr = m.AdrNr and mgvert.VertragNr = m.maxVertragNr inner join adresse on mgvert.AdrNr = adresse.AdrNr where VertragEnde is null OR VertragEnde LIKE '2025-12%'");
$stmt->execute();
$contacts = $stmt->fetchAll();

$contacts1 = [];

foreach ($contacts as $contact) {
    if ($contact['AdrNrKIH'] != null) {
        $contacts1[] = $contact['AdrNrKIH'];
    }
}

$stmt = $pdo->prepare("select * from adresse where adresse.MitglNr is not null and clubmemberid is not null");
$stmt->execute();
$members = $stmt->fetchAll();

$i = 0;

foreach ($members as $member) {
    if (!in_array($member['AdrNr'], array_column($contacts, 'AdrNr')) && !in_array($member['AdrNrKIH'], array_column($contacts, 'AdrNr')) && !in_array($member['AdrNr'], array_column($contacts, 'AdrNrKIH')) && !in_array($member['AdrNrKIH'], $contacts1)) {
        if (!str_contains($member['memofText'], 'Mün')) {
            echo "Fehlender Kontakt: AdrNr " . $member['AdrNr'] . " - " . $member['Vorname'] . " " . $member['Nachname'] . "<br>";
            $i++;
        }

    }
}

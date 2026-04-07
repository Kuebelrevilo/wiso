<?php

function insertContributionRate($AdrNr, $contributionType)
{
    global $pdo;

    $stmt = $pdo->prepare("select * from beitraege where AdrNr = :adrnr and Beitrag = :beitragstyp");
    $stmt->execute([':adrnr' => $AdrNr, ':beitragstyp' => $contributionType]);

    if ($stmt->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO beitraege (AdrNr, Beitrag) VALUES (:adrnr, :beitragstyp)");
        $stmt->execute([':adrnr' => $AdrNr, ':beitragstyp' => $contributionType]);
    }

}

$pdo = new PDO('mysql:host=localhost;dbname=linear', 'root', '');

$stmt = $pdo->prepare("select * from mgvert inner join (select AdrNr, max(VertragNr) as maxVertragNr from mgvert group by AdrNr) m on mgvert.AdrNr = m.AdrNr and mgvert.VertragNr = m.maxVertragNr inner join adresse on mgvert.AdrNr = adresse.AdrNr where (VertragEnde is null OR VertragEnde LIKE '2025-12-31') ");

$stmt->execute();

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($results as $row) {
    // echo "AdrNr: " . $row['AdrNr'] . " - VertragNr: " . $row['VertragNr'] . " - Beitrag: " . $row['Artname'] . " - ClubMemberId: " . $row['clubmemberid'] . "<br>";

    if ($row['AdrNrKIH'] != null) {

        $stmt = $pdo->prepare("select * from adresse where AdrNr = :adrnr");
        $stmt->execute([':adrnr' => $row['AdrNrKIH']]);
        $payer = $stmt->fetch(PDO::FETCH_ASSOC);

    } else {
        $payer = $row;
    }

    // echo "Zahlungspflichtiger AdrNr: " . $payer['AdrNr'] . "<br>";


    $contactsarray = [];

    $stmt = $pdo->prepare("select b.* from adresse as a inner join adresse as b on a.AdrNr = b.AdrNrKIH where a.AdrNr = :adrnr");
    $stmt->execute([':adrnr' => $payer['AdrNr']]);
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);



    foreach ($contacts as $contact) {
        $stmt = $pdo->prepare("select * from abteilung where AdrNr = :adrnr");
        $stmt->execute([':adrnr' => $contact['AdrNr']]);
        $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // echo "Kontakt AdrNr: " . $contact['AdrNr'] . "<br>";

        $departmentsarray = [];

        foreach ($departments as $department) {
            array_push($departmentsarray, $department['Abteilung']);
        }

        array_push($contactsarray, [
            "AdrNr" => $contact['AdrNr'],
            "Departments" => $departmentsarray
        ]);
    }

    if ($payer['MitglNr'] != null) {
        $stmt = $pdo->prepare("select * from abteilung where AdrNr = :adrnr");
        $stmt->execute([':adrnr' => $payer['AdrNr']]);
        $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $departmentsarray = [];

        foreach ($departments as $department) {
            array_push($departmentsarray, $department['Abteilung']);
        }

        array_push($contactsarray, [
            "AdrNr" => $payer['AdrNr'],
            "Departments" => $departmentsarray
        ]);

        array_push($contacts, $payer);
    }

    // print_r($contactsarray);

    $art = $row['Artname'];

    $zugeordnet = 0;

    $now = new DateTime('now');

    $i = 0;
        $kind = 0;
        $erwachsener = 0;

    if ($art == "Einzelbeitrag (gemindert)") {
        $geburtstag = new DateTime($row['Geburtsdatum']);
        $age = $geburtstag->diff($now)->y;
        if ($age > 64) {
            insertContributionRate($row['AdrNr'], "Rentner");
        } else {
            insertContributionRate($row['AdrNr'], "Kinder/Jugendliche bis 17 Jahre");
        }
    } else if ($art == "Einzelbeitrag") {
        insertContributionRate($row['AdrNr'], "Erwachsene");

    } else if ($art == "Familienbeitrag") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");

    } else if ($art == "Einzel gem. + akt. Fußballer Kind") {
        insertContributionRate($row['AdrNr'], "Kinder/Jugendliche bis 17 Jahre");
        insertContributionRate($row['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");

    } else if ($art == "Einzel + akt. Fußballer Erw.") {
        insertContributionRate($row['AdrNr'], "Erwachsene");
        insertContributionRate($row['AdrNr'], "Zusatzbeitrag aktiver Fußballer Erwachsener");

    } else if ($art == "Fam. + 1 Erw. akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");

        foreach ($contacts as $contact) {
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age > 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Erwachsener");
                $zugeordnet++;
            }

            $i++;

        }

        if ($zugeordnet > 1) {
            echo "<span style='color: red'>Fehler</span>: Mehr als ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . "<br><br>";
        } else if ($zugeordnet == 0) {
            echo "<span style='color: red'>Fehler</span>: Kein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " zugeordnet: " . $zugeordnet . "<br><br>";
            // print_r($contactsarray);
        }

    } else if ($art == "Fam. + 1 Kind akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");

        foreach ($contacts as $contact) {
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age <= 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");
                $zugeordnet++;
            }

            $i++;

        }

        if ($zugeordnet > 1) {
            echo "<span style='color: red'>Fehler</span>: Mehr als ein aktiver Fußballer Kind/Jugendlicher in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Anzahl: " . $zugeordnet . "<br><br>";
        } else if ($zugeordnet == 0) {
            echo "<span style='color: red'>Fehler</span>: Kein aktiver Fußballer Kind/Jugendlicher in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Anzahl: " . $zugeordnet . "<br><br>";
        }

    } else if ($art == "Fam. + 2 Kinder akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");
        
        foreach ($contacts as $contact) {
            if ($contact['Geburtsdatum'] == null) {
                    echo "<span style='color: red'>Fehler</span>: Kontakt mit fehlendem Geburtsdatum in Familie mit AdrNr " . $row['AdrNr'] . " Kontakt AdrNr: " . $contact['AdrNr'] . "<br><br>";
                continue;
            }
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age <= 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");
                $zugeordnet++;
            }

            $i++;

        }

        if ($zugeordnet > 2) {
            echo "<span style='color: red'>Fehler</span>: Mehr als zwei aktive Fußballer Kind/Jugendliche in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Anzahl: "  . $zugeordnet . "<br><br>";
            // print_r($contactsarray);
        } else if ($zugeordnet < 2) {
            echo "<span style='color: red'>Fehler</span>: Weniger als zwei aktive Fußballer Kind/Jugendliche in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Anzahl: " . $zugeordnet . "<br><br>";
        }

    } else if ($art == "Fam. + 3 Kinder akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");

        
        foreach ($contacts as $contact) {
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age <= 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");
                $zugeordnet++;
            }

            $i++;

        }

        if ($zugeordnet > 3) {
            echo "<span style='color: red'>Fehler</span>: Mehr als drei aktive Fußballer Kind/Jugendliche in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Anzahl: " . $zugeordnet . "<br><br>";
        } else if ($zugeordnet < 3) {
            echo "<span style='color: red'>Fehler</span>: Weniger als drei aktive Fußballer Kind/Jugendliche in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Anzahl: " . $zugeordnet . "<br><br>";
        }

    } else if ($art == "Fam. + 1 Erw.+ 1 Kind akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");

        foreach ($contacts as $contact) {
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age <= 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");
                $zugeordnet++;
                $kind++;
            } else if ($age > 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Erwachsener");
                $zugeordnet++;
                $erwachsener++;
            }

            $i++;

        }

        if ($zugeordnet > 2) {
            echo "<span style='color: red'>Fehler</span>: Mehr als ein aktiver Fußballer Erwachsener oder Kind/Jugendlicher in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        } else if ($zugeordnet < 2) {
            echo "<span style='color: red'>Fehler</span>: Weniger als ein aktiver Fußballer Erwachsener oder Kind/Jugendlicher in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        }

    } else if ($art == "Fam. + 1 Erw. + 2 Kinder akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");


        foreach ($contacts as $contact) {
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age <= 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");
                $zugeordnet++;
                $kind++;

            } else if ($age > 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Erwachsener");
                $zugeordnet++;
                $erwachsener++;

            }

            $i++;

        }

        if ($zugeordnet > 3) {
            echo "<span style='color: red'>Fehler</span>: Mehr als zwei aktive Fußballer Kind/Jugendliche oder ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        } else if ($zugeordnet < 3) {
            echo "<span style='color: red'>Fehler</span>: Weniger als zwei aktive Fußballer Kind/Jugendliche oder ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        }

    } else if ($art == "Fam. + 1 Erw. + 3 Kinder akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");
       

        foreach ($contacts as $contact) {
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age <= 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");
                $zugeordnet++;
                $kind++;
            } else if ($age > 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Erwachsener");
                $zugeordnet++;
                $erwachsener++;
            }

            $i++;
        }

        if ($zugeordnet > 4) {
            echo "<span style='color: red'>Fehler</span>: Mehr als drei aktive Fußballer Kind/Jugendliche oder ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        } else if ($zugeordnet < 4) {
            echo "<span style='color: red'>Fehler</span>: Weniger als drei aktive Fußballer Kind/Jugendliche oder ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        }

    } else if ($art == "Fam.+ 1 Erw. + 4 Kinder akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");
       

        foreach ($contacts as $contact) {
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age <= 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");
                $zugeordnet++;
                $kind++;
            } else if ($age > 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Erwachsener");
                $zugeordnet++;
                $erwachsener++;
            }

            $i++;
        }

        if ($zugeordnet > 5) {
            echo "<span style='color: red'>Fehler</span>: Mehr als vier aktive Fußballer Kind/Jugendliche oder ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        } else if ($zugeordnet < 5) {
            echo "<span style='color: red'>Fehler</span>: Weniger als vier aktive Fußballer Kind/Jugendliche oder ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        }

    } else if ($art == "Fam.+ 1 Erw. + 5 Kinder akt. Fußballer") {
        insertContributionRate($payer['AdrNr'], "Familienbeitrag");

        
        foreach ($contacts as $contact) {
            $geburtstag = new DateTime($contact['Geburtsdatum']);
            $now = new DateTime('now');
            $age = $geburtstag->diff($now)->y;
            if ($age <= 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Kind/Jugendlicher bis 17 Jahre");
                $zugeordnet++;
                $kind++;
            } else if ($age > 18 && in_array("Fußball aktiv", $contactsarray[$i]['Departments'])) {
                insertContributionRate($contact['AdrNr'], "Zusatzbeitrag aktiver Fußballer Erwachsener");
                $zugeordnet++;
                $erwachsener++;
            }

            $i++;
        }

        if ($zugeordnet > 6) {
            echo "<span style='color: red'>Fehler</span>: Mehr als fünf aktive Fußballer Kind/Jugendliche oder ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        } else if ($zugeordnet < 6) {
            echo "<span style='color: red'>Fehler</span>: Weniger als fünf aktive Fußballer Kind/Jugendliche oder ein aktiver Fußballer Erwachsener in Familie mit AdrNr " . $row['AdrNr'] . " (". $row['Vorname'] . " ". $row['Nachname'] .")" . " Kinder: " . $kind . ", Erwachsene: " . $erwachsener . "<br><br>";
        }

    } else {
        echo "Unbekannter Beitragstyp: " . $art . "<br>";
    }




}
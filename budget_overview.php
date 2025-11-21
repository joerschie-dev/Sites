<?php

if ($_SERVER['HTTP_HOST'] != "vegz2") {
    header("Location: http://vegz2/myprojects/budget/");
    exit;
}

require_once '../jrlib/init.php';

$enableDebugOutput = true; // Schalter für Debug-Ausgaben (true = anzeigen, false = ausblenden)

$vergleichsArray = [
    0 => [
        'massnahme' => 'Maßnahmen § 45 SGB III Vergabe inkl. BAZ',
        'beschreibung' => 'Vergabe -  Vermittlung in eine versicherungspflichtige Beschäftigung § 45 Abs. 1 Nr. 3 SGB III [1012]',
        'kennziffer' => '1012',
        'haushaltsstelle' => '48300.78724'
    ],
    1 => [
        'massnahme' => 'Maßnahmen § 45 SGB III Vergabe inkl. BAZ',
        'beschreibung' => 'Vergabe - Heranführung an den Ausbildungs- und Arbeitsmarkt § 45 Abs. 1 Nr. 1 [1010]',
        'kennziffer' => '1010',
        'haushaltsstelle' => '48300.78724'
    ],
    2 => [
        'massnahme' => 'BaE',
        'beschreibung' => 'Berufsausbildung in außerbetrieblichen Einrichtungen - § 76 SGB III [311]',
        'kennziffer' => '311',
        'haushaltsstelle' => '48300.78717'
    ],
    3 => [
        'massnahme' => 'BaE',
        'beschreibung' => 'Berufsausbildung in außerbetrieblichen Einrichtungen - § 76 SGB III [311]',
        'kennziffer' => '311',
        'haushaltsstelle' => '48300.78718'
    ],
    4 => [
        'massnahme' => 'AsA',
        'beschreibung' => 'ausbildungsbegleitende Hilfen - § 75 SGB III [312]',
        'kennziffer' => '312',
        'haushaltsstelle' => '48300.78713'
    ],
    5 => [
        'massnahme' => 'AsA',
        'beschreibung' => 'assistierte Ausbildung - begleitende Phase - § 74 i.V.m. § 75 SGB III [363]',
        'kennziffer' => '363',
        'haushaltsstelle' => '48300.78713'
    ],
    6 => [
        'massnahme' => 'AGH gesamt',
        'beschreibung' => 'Mehraufwandsvariante [431]',
        'kennziffer' => '431',
        'haushaltsstelle' => '48300.78701'
    ],
    7 => [
        'massnahme' => 'AGH gesamt',
        'beschreibung' => 'Mehraufwandsvariante [431]',
        'kennziffer' => '431',
        'haushaltsstelle' => '48300.78702'
    ]
];

$sql = "SELECT " .
    "p.[NAME],  " .
    "a.[JOBTYPERW],  " .
    "a.[BERUFSBEZ],  " .
    "a.[AB] AS [MASSNAHMEAB],  " .
    "a.[BIS] AS [MASSNAHMEBIS], " .
    "b.[IKFBUCHDATUM] AS [BUCHDATUM], " .
    "mb.[KALENDERJAHR],  " .
    "a.[PERSONID],  " .
    "a.[ARBEITSSTELLE_ID] AS [ARBEITSSTELLEID],  " .
    "gb.[GLOBALEABRECHNUNG_ID] AS [GLOBALEABRECHNUNGID], " .
    "b.[BUCH_ID] AS [BUCHID],  " .
    "mb.[REGIEKOSTEN], " .
    "mb.[SACHKOSTEN], " .
    "mb.[FAHRTKOSTEN], " .
    "b.[VERWZW], " .
    "b.[BETR_KAS] AS [BUCHWERT] " .
    "FROM [MASSNAHME_BUDGET] AS mb " .
    "INNER JOIN [ARBEITSSTELLE] AS a ON a.[ARBEITSSTELLE_ID] = mb.[ARBEITSSTELLE_ID] AND a.[JOBTYP] = 'Maßnahme' AND a.[QUELLE] = 'Maßnahmeplanung' " .
    "LEFT JOIN [GLOBALEABRECHNUNG] AS gb ON gb.[ARBEITSSTELLE_ID] = a.[ARBEITSSTELLE_ID] AND YEAR(gb.[ABR_VON]) = mb.[KALENDERJAHR] " .
    "LEFT JOIN [GLOBALEABRECHNUNG_MA] AS ga ON ga.[GLOBALEABRECHNUNG_ID] = gb.[GLOBALEABRECHNUNG_ID] AND ga.[BUCH_ID] IS NOT NULL " .
    "LEFT JOIN [PERSON] AS p ON p.[PERSONID] = a.[PERSONID] " .
    "LEFT JOIN [BUCHUNG] AS b ON b.[BUCH_ID] = ga.[BUCH_ID] " .
    "WHERE mb.[KALENDERJAHR] >= '2024'";

$result = oDB::Query($sql);
$bd = oDB::GetResultArray($result);

$gruppiert = [];
$bereitsGezählt = [];

foreach ($bd as $eintrag) {
    $ikfDatum = $eintrag['BUCHDATUM'] ? date('Y-m-d', strtotime($eintrag['BUCHDATUM'])) : null;
    $jahr = $ikfDatum ? date('Y', strtotime($ikfDatum)) : $eintrag['KALENDERJAHR'];

    $name             = $eintrag['NAME'];
    $verwendungszweck = $eintrag['VERWZW'];
    $massnahmebez     = $eintrag['BERUFSBEZ'];
    $jobtyperw        = $eintrag['JOBTYPERW'];
    $arbeitsstellenId = $eintrag['ARBEITSSTELLEID'];
    $datumKomplett    = $ikfDatum ? date('d.m.Y', strtotime($ikfDatum)) : '-';
    $startDatum       = $eintrag['MASSNAHMEAB'] ? date('Y-m-d', strtotime($eintrag['MASSNAHMEAB'])) : null;
    $endeDatum        = $eintrag['MASSNAHMEBIS'] ? date('Y-m-d', strtotime($eintrag['MASSNAHMEBIS'])) : null;
    $laufzeit         = ($startDatum ? date('d.m.Y', strtotime($startDatum)) : '-') . ' - ' . ($endeDatum ? date('d.m.Y', strtotime($endeDatum)) : '-');
    $buchungWert      = $eintrag['BUCHWERT'] ?? 0;
    $globaleAbrechnungId = $eintrag['GLOBALEABRECHNUNGID'];
    $buchId           = $eintrag['BUCHID'];
    $regiekosten      = $eintrag['REGIEKOSTEN'];
    $sachkosten       = $eintrag['SACHKOSTEN'];
    $fahrtkosten      = $eintrag['FAHRTKOSTEN'];

    $massnahme = 'UNBEKANNT';
    foreach ($vergleichsArray as $vergleich) {
        if ($vergleich['beschreibung'] === $jobtyperw) {
            $massnahme = $vergleich['massnahme'];
            break;
        }
    }

    $hauptKey = $jahr . ' | ' . $massnahme;

    if (!isset($gruppiert[$hauptKey])) {
        $gruppiert[$hauptKey] = [
            'JAHR' => $jahr,
            'MASSNAHME' => $massnahme,
            'GESAMTZAHLUNG' => 0,
            'GESAMTBUDGET' => 0,
            'RESTBUDGET' => 0,
            'REGIEKOSTEN' => 0,
            'SACHKOSTEN' => 0,
            'FAHRTKOSTEN' => 0,
            'PERSONEN' => [],
        ];
    }

    $nebenKey = $name . ' | ' . $massnahmebez;

    if (!isset($gruppiert[$hauptKey]['PERSONEN'][$nebenKey])) {
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey] = [
            'NAME' => $name,
            'START' => $startDatum,
            'ENDE' => $endeDatum,
            'LAUFZEIT' => $laufzeit,
            'REGIEKOSTEN' => 0,
            'SACHKOSTEN' => 0,
            'FAHRTKOSTEN' => 0,
            'GESAMTBUDGET' => 0,
            'GESAMTZAHLUNG' => 0,
            'RESTBUDGET' => 0,
            'ZAHLUNGEN' => [],
            '_BUCHUNGS_CHECK' => []
        ];
    }

    if (!isset($gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['ZAHLUNGEN'][$globaleAbrechnungId])) {
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['ZAHLUNGEN'][$globaleAbrechnungId] = [
            'IKFBUCHDATUM' => $datumKomplett,
            'VERWZW' => $verwendungszweck,
            'BETRAGWERT' => 0,
            'GLOBALEABRECHNUNGID' => $globaleAbrechnungId,
            'BUCHUNGEN' => [],
        ];
    }

    $buchungsKey = $globaleAbrechnungId . '_' . $buchId;
    if ($buchId && !isset($gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['_BUCHUNGS_CHECK'][$buchungsKey])) {
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['ZAHLUNGEN'][$globaleAbrechnungId]['BUCHUNGEN'][] = [
            'BUCH_ID' => $buchId,
            'BETR_KAS' => $buchungWert,
        ];
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['ZAHLUNGEN'][$globaleAbrechnungId]['BETRAGWERT'] += $buchungWert;
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['GESAMTZAHLUNG'] += $buchungWert;
        $gruppiert[$hauptKey]['GESAMTZAHLUNG'] += $buchungWert;
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['_BUCHUNGS_CHECK'][$buchungsKey] = true;
    }

    $kostenKey = $jahr . ' | ' . $massnahme . ' | ' . $arbeitsstellenId . '|' . $name;
    if (!isset($bereitsGezählt[$kostenKey])) {
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['REGIEKOSTEN'] += $regiekosten;
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['SACHKOSTEN'] += $sachkosten;
        $gruppiert[$hauptKey]['PERSONEN'][$nebenKey]['FAHRTKOSTEN'] += $fahrtkosten;

        $gruppiert[$hauptKey]['REGIEKOSTEN'] += $regiekosten;
        $gruppiert[$hauptKey]['SACHKOSTEN'] += $sachkosten;
        $gruppiert[$hauptKey]['FAHRTKOSTEN'] += $fahrtkosten;

        $gruppiert[$hauptKey]['GESAMTBUDGET'] += $regiekosten + $sachkosten + $fahrtkosten;
        $bereitsGezählt[$kostenKey] = true;
    }
}

foreach ($gruppiert as &$massnahmeDaten) {
    $massnahmeDaten['RESTBUDGET'] = $massnahmeDaten['GESAMTBUDGET'] - $massnahmeDaten['GESAMTZAHLUNG'];

    foreach (['REGIEKOSTEN', 'SACHKOSTEN', 'FAHRTKOSTEN', 'GESAMTBUDGET', 'GESAMTZAHLUNG', 'RESTBUDGET'] as $feld) {
        $massnahmeDaten[$feld] = number_format($massnahmeDaten[$feld], 2, ',', '.');
    }

    foreach ($massnahmeDaten['PERSONEN'] as &$personDaten) {
        $gesamt = $personDaten['REGIEKOSTEN'] + $personDaten['SACHKOSTEN'] + $personDaten['FAHRTKOSTEN'];
        $personDaten['GESAMTBUDGET'] = $gesamt;
        $personDaten['RESTBUDGET'] = $gesamt - $personDaten['GESAMTZAHLUNG'];

        $zahlungen = array_values($personDaten['ZAHLUNGEN']);
        usort($zahlungen, function ($a, $b) {
            return strtotime(str_replace('.', '-', $a['IKFBUCHDATUM'])) - strtotime(str_replace('.', '-', $b['IKFBUCHDATUM']));
        });
        $personDaten['ZAHLUNGEN'] = $zahlungen;

        foreach (['REGIEKOSTEN', 'SACHKOSTEN', 'FAHRTKOSTEN', 'GESAMTBUDGET', 'GESAMTZAHLUNG', 'RESTBUDGET'] as $feld) {
            $personDaten[$feld] = number_format($personDaten[$feld], 2, ',', '.');
        }

        foreach ($personDaten['ZAHLUNGEN'] as &$zahlung) {
            $buchungenSumme = 0;
            foreach ($zahlung['BUCHUNGEN'] as &$buchung) {
                $buchungenSumme += $buchung['BETR_KAS'];
                $buchung['BETR_KAS'] = number_format($buchung['BETR_KAS'], 2, ',', '.');
            }
            unset($buchung);

            $zahlung['BUCHUNGEN_SUMME'] = number_format($buchungenSumme, 2, ',', '.');
            $zahlung['BETRAGWERT'] = number_format($zahlung['BETRAGWERT'], 2, ',', '.');
        }
        unset($zahlung);
    }
    unset($personDaten);
}
unset($massnahmeDaten);

$years = array_unique(array_map(function($key) {
    return explode(' | ', $key)[0];
}, array_keys($gruppiert)));

sort($years);
$selectedYear = $_POST['year'] ?? date('Y');
$debugEntries = [];

$filtered = array_filter($gruppiert, function($value, $key) use ($selectedYear) {
    return strpos($key, $selectedYear . ' | ') === 0;
}, ARRAY_FILTER_USE_BOTH);

$spaltennamen = [
    'Nr',
    'Teilbudgets',
    'Planbudget in EUR Stand 01.01.' . $selectedYear,
    'Planbudget in EUR',
    'VEs für ' . $selectedYear . ' aus Vorjahren in EUR Stand 01.01.' . $selectedYear,
    'VEs für ' . $selectedYear . ' aus Vorjahren in EUR',
    'Budget aktuell in EUR',
    'freie Mittel in EUR',
    '%-Auslastung',
    'VEs aus Vorjahren für ' . ($selectedYear + 1) . ' in EUR Stand 01.01.' . $selectedYear,
    'VEs neu aus ' . $selectedYear . ' für ' . ($selectedYear + 1) . ' in EUR',
    'VEs neu aus ' . $selectedYear . ' für ' . ($selectedYear + 2) . ' in EUR',
    'VEs neu aus ' . $selectedYear . ' für ' . ($selectedYear + 3) . ' in EUR'
];

$spaltenwerte = array_fill(0, count($spaltennamen), '');
$spaltenwerte[0] = 1;
$spaltenwerte[1] = 'Teambudget';

$excel = [];
$excel[0]['Headline'] = 'Jobcenter Budgetübersicht Eingliederung ' . $selectedYear .' (Stand ' . date('d.m.Y') . ')';

$excel[1] = array_combine($spaltennamen, $spaltennamen);
$excel[2] = array_combine($spaltennamen, $spaltenwerte);

$index = 3;

foreach($filtered as $daten) {
    $spaltenwerte = array_fill(0, count($spaltennamen), '');
    $zeile = array_combine($spaltennamen, $spaltenwerte);

    $zeile['Nr']                                                                                      = $index - 1;
    $zeile['Teilbudgets']                                                                             = $daten['MASSNAHME'];
    $zeile["VEs für {$selectedYear} aus Vorjahren in EUR"]                                            = "{$daten['GESAMTBUDGET']} &euro;";
    $zeile['Budget aktuell in EUR']                                                                   = "{$daten['GESAMTZAHLUNG']} &euro;";
    $zeile['freie Mittel in EUR']                                                                     = '=D' . ($index + 1) . '+F' . ($index + 1) . '-G' . ($index + 1);
    $zeile['%-Auslastung']                                                                            = '=G' . ($index + 1) . '/(D' . ($index + 1) . '+F' . ($index + 1) . ')';
    $zeile["VEs aus Vorjahren für " . ($selectedYear + 1) . " in EUR Stand 01.01.{$selectedYear}"]    = "";
    $zeile["VEs neu aus {$selectedYear} für " . ($selectedYear + 1) . " in EUR"]                      = isset($gruppiert[($selectedYear + 1) . ' | ' . $daten['MASSNAHME']]['GESAMTBUDGET']) ? $gruppiert[($selectedYear + 1) . ' | ' . $daten['MASSNAHME']]['GESAMTBUDGET'].' &euro;' : '0,00 &euro;';
    $zeile["VEs neu aus {$selectedYear} für " . ($selectedYear + 2) . " in EUR"]                      = isset($gruppiert[($selectedYear + 2) . ' | ' . $daten['MASSNAHME']]['GESAMTBUDGET']) ? $gruppiert[($selectedYear + 2) . ' | ' . $daten['MASSNAHME']]['GESAMTBUDGET'].' &euro;' : '0,00 &euro;';
    $zeile["VEs neu aus {$selectedYear} für " . ($selectedYear + 3) . " in EUR"]                      = isset($gruppiert[($selectedYear + 3) . ' | ' . $daten['MASSNAHME']]['GESAMTBUDGET']) ? $gruppiert[($selectedYear + 3) . ' | ' . $daten['MASSNAHME']]['GESAMTBUDGET'].' &euro;' : '0,00 &euro;';

    $excel[$index] = $zeile;
    $index++;
}

$zusatz = [
    '§ 16e SGB II',
    '§ 16i SGB II',
    '§ 16f SGB II',
    '§ 16k SGB II'
];

foreach ($zusatz as $titel) {
    $zeile = array_combine($spaltennamen, array_fill(0, count($spaltennamen), ''));
    $zeile['Nr'] = $index;
    $zeile['Teilbudgets'] = $titel;

    $excel[] = $zeile;
    $index++;
}

$Zelleigenschaften[1][1]['verbinden'] = 13;

for ($zeile = 0; $zeile < 12; $zeile++) {
    for ($spalte = 0; $spalte < 14; $spalte++) {
        $Zelleigenschaften[$zeile][$spalte]['umbruch'] = false;
        $Zelleigenschaften[$zeile][$spalte]['border'] = '1;1;1;1';
        $Zelleigenschaften[$zeile][$spalte]['font-size'] = '10px';
        $Zelleigenschaften[$zeile][$spalte]['height'] = '30';
        $Zelleigenschaften[$zeile][$spalte]['width'] = '25';
        $Zelleigenschaften[$zeile][$spalte]['vertical-align'] = 'center';

        if($zeile == 1) {
            $Zelleigenschaften[$zeile][$spalte]['font-size'] = '20px';
            $Zelleigenschaften[$zeile][$spalte]['font-style'] = 'bold';
            $Zelleigenschaften[$zeile][$spalte]['color'] = '#7ece99';
            $Zelleigenschaften[$zeile][$spalte]['background-color'] = '#FFFFFF';
            $Zelleigenschaften[$zeile][$spalte]['height'] = '50';
        }

        if($zeile == 2) {
            $Zelleigenschaften[$zeile][$spalte]['font-style'] = 'bold';
            $Zelleigenschaften[$zeile][$spalte]['text-align'] = 'center';
            $Zelleigenschaften[$zeile][$spalte]['background-color'] = '#7ece99';
            $Zelleigenschaften[$zeile][$spalte]['color'] = '#FFFFFF';
            $Zelleigenschaften[$zeile][$spalte]['umbruch'] = true;
            $Zelleigenschaften[$zeile][$spalte]['height'] = '40';
        }

        if($zeile == 2 &&($spalte == 5 || $spalte == 6 || $spalte == 10 || $spalte == 11 || $spalte == 12 || $spalte == 13)) {
            $Zelleigenschaften[$zeile][$spalte]['background-color'] = '#80bcf8';
        }

        if($spalte == 1) {
            $Zelleigenschaften[$zeile][$spalte]['font-style'] = 'bold';
            $Zelleigenschaften[$zeile][$spalte]['width'] = '5';
        }

        if($spalte == 2) {
            $Zelleigenschaften[$zeile][$spalte]['font-style'] = 'bold';
            $Zelleigenschaften[$zeile][$spalte]['width'] = '40';
        }

        if ($zeile >= 3 && ($spalte == 1 || $spalte == 2 || $spalte == 3 || $spalte == 5 || $spalte == 10)) {
            $Zelleigenschaften[$zeile][$spalte]['background-color'] = '#d4d4d4';
        }
        if($zeile >= 3 && $spalte == 8) {
            $Zelleigenschaften[$zeile][$spalte]['zahlformat'] = 'Zahl';
        }
        if($zeile >= 3 && $spalte == 9) {
            $Zelleigenschaften[$zeile][$spalte]['zahlformat'] = 'Prozent';
        }
    }
}

$summeVorjahrProMassnahme = [];
foreach ($filtered as $key => $daten) {
    $summeVJahr = 0;
    $vorjahr = (int)$selectedYear - 1;
    foreach ($daten['PERSONEN'] as $personKey => $person) {
        $startYear = !empty($person['START']) ? (int)date('Y', strtotime($person['START'])) : null;
        if ($startYear === $vorjahr) {
            $betragVorjahr = (float)str_replace(',', '.', str_replace('.', '', $person['GESAMTBUDGET']));
            if ($enableDebugOutput) {
                $berufsbezeichnung = explode(' | ', $personKey, 2)[1] ?? '';
                $debugEntries[] = [
                    'jahr' => $startYear,
                    'betrag' => $betragVorjahr,
                    'massnahme' => $daten['MASSNAHME'],
                    'berufsbezeichnung' => $berufsbezeichnung,
                ];
            }
            $summeVJahr += $betragVorjahr;
        }
    }
    $summeVorjahrProMassnahme[$key] = $summeVJahr;
}

if ($_POST['action'] === 'exportieren') {

    require_once '../../global_include/glo_excel_export.php';

    EXCEL_Export($excel, 'Jobcenter Budgetübersicht Eingliederung (Stand ' . date('d.m.Y') . ').xlsx', 'Jobcenter Budgetübersicht Eingliederung '.$selectedYear, false, false, $Zelleigenschaften,$WebVersion,$SaveToFile,$Multisheet,true,$Erfolgsmeldung);

}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Zahlungsübersicht</title>
    <link rel="stylesheet" href="css/styles.css">
    <script>
        function toggleDetails(id, iconElement) {
            const row = document.getElementById(id);
            const isVisible = row.style.display === "table-row";
            row.style.display = isVisible ? "none" : "table-row";
            iconElement.classList.toggle("open", !isVisible);
        }

        function toggleBuchungen(id, iconElement) {
            const section = document.getElementById(id);
            const isVisible = section.style.display === "block";
            section.style.display = isVisible ? "none" : "block";
            iconElement.classList.toggle("open", !isVisible);
        }
    </script>
    <style>
        .toggle-icon {
            cursor: pointer;
            display: inline-block;
            transition: transform 0.2s ease;
        }
        .toggle-icon.open {
            transform: rotate(90deg);
        }
        .buchungen-toggle {
            cursor: pointer;
            color: #007BFF;
            font-size: 0.9em;
        }
        .buchungen-section {
            display: none;
            margin-top: 5px;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .debug-output {
            margin: 20px 0;
            padding: 10px 15px;
            background: #fff7e6;
            border: 1px solid #f0c36d;
            border-radius: 4px;
            color: #7a4f00;
        }
        .debug-output h2 {
            margin: 0 0 8px 0;
            font-size: 1.1em;
        }
        .debug-output ul {
            margin: 0;
            padding-left: 18px;
        }
    </style>
</head>
<body>

<h1 class="headline">Jobcenter Budgetübersicht Eingliederung <?= $selectedYear ?></h1>

<form method="POST">
    <label for="year">Jahr auswählen:</label>
    <select name="year" id="year">
        <?php foreach ($years as $year): ?>
            <option value="<?= $year ?>" <?= $year === $selectedYear ? 'selected' : '' ?>>
                <?= $year ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtern</button>
    <button type="submit" name="action" value="exportieren" class="excel-button">Ex(cel)portieren</button>
</form>

<?php if ($enableDebugOutput && !empty($debugEntries)): ?>
    <div class="debug-output">
        <h2>Debug-Ausgabe Vorjahressummen</h2>
        <ul>
            <?php foreach ($debugEntries as $entry): ?>
                <li>
                    Jahr: <?= htmlspecialchars($entry['jahr']) ?> |
                    Betrag: <?= number_format($entry['betrag'], 2, ',', '.') ?> &euro; |
                    Maßnahme: <?= htmlspecialchars($entry['massnahme']) ?> |
                    Berufsbezeichnung: <?= htmlspecialchars($entry['berufsbezeichnung'] ?: '-') ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<table>
    <thead>
        <tr>
            <th>Nr</th>
            <th>Teilbudgets</th>
            <th class="betrag">VEs für <?= $selectedYear ?> aus Vorjahren in EUR</th>
            <th class="betrag">Budget aktuell in EUR</th>
            <th style="text-align: center;" colspan="2">%-Auslastung</th>
            <th class="betrag">VEs neu aus <?= $selectedYear ?> für <?= $selectedYear+1 ?> in EUR</th>
            <th class="betrag">VEs neu aus <?= $selectedYear ?> für <?= $selectedYear+2 ?> in EUR</th>
            <th class="betrag">VEs neu aus <?= $selectedYear ?> für <?= $selectedYear+3 ?> in EUR</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $nr = 1;
        foreach ($filtered as $key => $daten):
            $summeVJahr = $summeVorjahrProMassnahme[$key] ?? 0;
        ?>
            <tr>
                <td><?= $nr++ ?></td>
                <td><?= htmlspecialchars($daten['MASSNAHME']) ?></td>
                <td class="betrag"><?= number_format($summeVJahr, 2, ',', '.') ?> &euro;</td>
                <td class="betrag"><?= htmlspecialchars($daten['GESAMTZAHLUNG']) ?> &euro;</td>
                <td class="betrag" style="width: 100px;">
                    <?php
                    $gesamtbudget = str_replace(['.', ','], ['', '.'], $daten['GESAMTBUDGET']);
                    $gesamtzahlung = str_replace(['.', ','], ['', '.'], $daten['GESAMTZAHLUNG']);
                    $auslastung = ($gesamtbudget > 0) ? ($gesamtzahlung / $gesamtbudget) * 100 : 0;
                    echo number_format($auslastung, 0, ',', '.') . ' %';
                    ?>
                </td>
                <td style="width: 100px;">
                    <div style="background:#eee; width:120px; height:16px; border-radius:4px; overflow:hidden; border:1px solid #bbb;">
                        <div style="background:#7ece99; width:<?= min(100, max(0, round($auslastung))) ?>%; height:100%;"></div>
                    </div>
                </td>
                <td class="betrag">
                    <?php
                    $nextYear = $selectedYear + 1;
                    $key = $nextYear . ' | ' . $daten['MASSNAHME'];
                    echo isset($gruppiert[$key]['GESAMTBUDGET'])
                        ? htmlspecialchars($gruppiert[$key]['GESAMTBUDGET']) . ' &euro;'
                        : '0,00 &euro;';
                    ?>
                </td>
                <td class="betrag">
                    <?php
                    $nextYear2 = $selectedYear + 2;
                    $key2 = $nextYear2 . ' | ' . $daten['MASSNAHME'];
                    echo isset($gruppiert[$key2]['GESAMTBUDGET'])
                        ? htmlspecialchars($gruppiert[$key2]['GESAMTBUDGET']) . ' &euro;'
                        : '0,00 &euro;';
                    ?>
                </td>
                <td class="betrag">
                    <?php
                    $nextYear3 = $selectedYear + 3;
                    $key3 = $nextYear3 . ' | ' . $daten['MASSNAHME'];
                    echo isset($gruppiert[$key3]['GESAMTBUDGET'])
                        ? htmlspecialchars($gruppiert[$key3]['GESAMTBUDGET']) . ' &euro;'
                        : '0,00 &euro;';
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table>
    <thead>
    <tr>
        <th></th>
        <th>Maßnahme</th>
        <th class="betrag">Kalenderjahr</th>
        <th class="betrag">Regiekosten</th>
        <th class="betrag">Sachkosten</th>
        <th class="betrag">Fahrtkosten</th>
        <th class="betrag">Gesamtbudget</th>
        <th class="betrag">bisher ausgezahlt</th>
        <th class="betrag">Restbudget</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($filtered as $key => $daten):
        $detailId = 'details_' . md5($key);
    ?>
        <tr>
            <td class="toggle-btn" onclick="toggleDetails('<?= $detailId ?>', this.querySelector('.toggle-icon'))">
                <span class="toggle-icon">&#9654;</span>
            </td>
            <td><?= htmlspecialchars($daten['MASSNAHME']) ?></td>
            <td class="betrag"><?= htmlspecialchars($daten['JAHR'] ?: '2025') ?></td>
            <td class="betrag"><?= htmlspecialchars($daten['REGIEKOSTEN']) ?> &euro;</td>
            <td class="betrag"><?= htmlspecialchars($daten['SACHKOSTEN']) ?> &euro;</td>
            <td class="betrag"><?= htmlspecialchars($daten['FAHRTKOSTEN']) ?> &euro;</td>
            <td class="betrag"><?= htmlspecialchars($daten['GESAMTBUDGET']) ?> &euro;</td>
            <td class="betrag"><?= htmlspecialchars($daten['GESAMTZAHLUNG']) ?> &euro;</td>
            <td class="betrag"><strong><?= htmlspecialchars($daten['RESTBUDGET']) ?> &euro;</strong></td>
        </tr>
        <tr id="<?= $detailId ?>" class="details-row" style="display: none;">
            <td colspan="9" class="details-cell">
                <table style="margin-top: 20px; width: 100%;">
                    <tbody>
                    <?php foreach ($daten['PERSONEN'] as $name => $person): ?>
                        <tr>
                            <th>Name</th>
                            <th class="betrag">Regiekosten</th>
                            <th class="betrag">Sachkosten</th>
                            <th class="betrag">Fahrtkosten</th>
                            <th class="betrag">Gesamtbudget</th>
                        </tr>
                        <tr>
                            <td style="color:#007BFF;">
                                <strong><?= htmlspecialchars($name) ?></strong><br>
                                <span class="details-meta">
                                    <span class="label">Laufzeit:</span> <?= htmlspecialchars($person['LAUFZEIT']) ?>
                                </span>
                            </td>
                            <td class="betrag"><?= htmlspecialchars($person['REGIEKOSTEN']) ?> &euro;</td>
                            <td class="betrag"><?= htmlspecialchars($person['SACHKOSTEN']) ?> &euro;</td>
                            <td class="betrag"><?= htmlspecialchars($person['FAHRTKOSTEN']) ?> &euro;</td>
                            <td class="betrag"><?= htmlspecialchars($person['GESAMTBUDGET']) ?> &euro;</td>
                        </tr>

                        <tr>
                            <td colspan="5">
                                <table style="width: 100%; font-size: 0.95em; background-color: #fff; border-collapse: collapse;">
                                    <thead>
                                    <tr>
                                        <th style="width: 15%;">Buchungsdatum</th>
                                        <th style="width: 45%;">Verwendungszweck</th>
                                        <th style="width: 20%;" class="betrag">Gesamtbetrag</th>
                                        <th style="width: 20%;" class="betrag">Buchungen</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($person['ZAHLUNGEN'] as $index => $zahlung):
                                        $buchungenId = 'buchungen_' . md5($key . $name . $index);
                                    ?>
                                        <tr style="background:#f9f9f9;">
                                            <td><?= htmlspecialchars($zahlung['IKFBUCHDATUM']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($zahlung['VERWZW']) ?>
                                                <br>
                                                <small>GLOBALEABRECHNUNG_ID: <?= htmlspecialchars($zahlung['GLOBALEABRECHNUNGID']) ?></small>
                                            </td>
                                            <td class="betrag"><strong><?= htmlspecialchars($zahlung['BETRAGWERT']) ?> &euro;</strong></td>
                                            <td>
                                                <span class="buchungen-toggle" onclick="toggleBuchungen('<?= $buchungenId ?>', this)">
                                                    <span class="toggle-icon">&#9654;</span> Buchungen anzeigen (<?= htmlspecialchars($zahlung['BUCHUNGEN_SUMME']) ?> &euro;)
                                                </span>
                                                <div id="<?= $buchungenId ?>" class="buchungen-section">
                                                    <?php if (!empty($zahlung['BUCHUNGEN'])): ?>
                                                        <table style="width:100%; border-collapse: collapse;">
                                                            <?php foreach ($zahlung['BUCHUNGEN'] as $buchung): ?>
                                                                <tr>
                                                                    <td style="width:70%; padding-left:10px;">BUCH-ID: <?= htmlspecialchars($buchung['BUCH_ID']) ?></td>
                                                                    <td class="betrag" style="width:30%;">&euro; <?= htmlspecialchars($buchung['BETR_KAS']) ?></td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </table>
                                                    <?php else: ?>
                                                        <em>Keine Buchungen vorhanden</em>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <tr style="font-weight: bold;">
                                        <td colspan="2">Budget</td>
                                        <td class="betrag"><?= htmlspecialchars($person['GESAMTBUDGET']) ?> &euro;</td>
                                        <td></td>
                                    </tr>
                                    <tr style="font-weight: bold;">
                                        <td colspan="2">Summe Zahlungen</td>
                                        <td class="betrag"><?= htmlspecialchars($person['GESAMTZAHLUNG']) ?> &euro;</td>
                                        <td></td>
                                    </tr>
                                    <tr style="font-weight: bold;">
                                        <td colspan="2">Restbudget</td>
                                        <td class="betrag"><?= htmlspecialchars($person['RESTBUDGET']) ?> &euro;</td>
                                        <td></td>
                                    </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>

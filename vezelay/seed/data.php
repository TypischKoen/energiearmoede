<?php
// Beginwaarden. Na de eerste start staat alles in de database en pas je het aan in het beheer. Bedragen in centen.
$w = fn(string $from, array $eur) => array_combine(array_map(fn($i) => add_days($from, 7 * $i), array_keys($eur)), $eur);
return [
    'settings' => [
        'site_url' => 'https://vezelay.eu', 'live' => '0', 'email' => 'info@vezelay.eu', 'phone' => '+31 6 43019053', 'iban' => '', 'iban_name' => 'Koert van der Velde',
        'max_people' => 7, 'extra_adult' => 5000, 'extra_child' => 2500, 'dog' => 2500, 'cleaning' => 7400, 'tax' => 88, 'sheets_single' => 1000, 'sheets_double' => 2000, 'kitchen' => 700, 'towels' => 1000,
        'solo_price' => 35000, 'solo_max' => 39500, 'borg' => 10000, 'borg_heating' => 5000, 'heating_until' => '04-17', 'heating_from' => '09-18', 'kwh' => 28, 'down_pct' => 25, 'hold_hours' => 48,
        'cancel_published' => '0', 'wifi_name' => '', 'wifi_pass' => '', 'key_info' => '', 'password' => '',
    ],
    // Prijzen 2027 van vezelay.eu, alle weken zaterdag t/m zaterdag
    'prices' => $w('2027-01-02', [490, 395, 395, 395, 395, 395, 445, 445, 445, 445, 565, 565, 565, 565, 565, 585, 695, 585, 595, 595, 595, 595, 595, 595, 595, 665,
        895, 1025, 1145, 1150, 1150, 1150, 1150, 825, 595, 595, 595, 595, 565, 565, 565, 565, 565, 545, 395, 395, 395, 395, 395, 395, 565, 595, 565]),
    // Letterlijke fragmenten uit de Google-reviews op vezelay.eu
    'reviews' => [
        ['Martha S', '2023-06-03', "Het mooiste is : het plekje aan het water van de snelstromende rivier, heerlijk om daar 's morgens in de zon en 's middags in de schaduw te kunnen zitten en te genieten van de rust en de over het water scherende zwaluwen en kwikstaartjes."],
        ['Fedor Buitenhuis', '2025-08-01', "Tis 's nachts stil en donker. Alleen geluid van stromend water. Als je slaapt op de mooiste plek, onder het dakraam van de vide boven de grote woonkamer, is het wel een heel eind naar het toilet. Bijna een nacht wandeling."],
        ['Yoeri', '2024-08-08', 'In april een weekje in Het Vissershuis gezeten. Geweldig huisje, erg leuke sfeer en mooie omgeving met voldoende te doen. Het dorp Vezelay is echt het bezoeken waard. Verder moet je houden van de simpele stijl en oude meubels in het huisje.'],
        ['anne cox', '2024-08-08', "In november een weekje in het Rivierhuis verbleven. Wat een heerlijk huis, groot en heel schoon. Goede bedden. Direct aan de rivier gelegen. Kano's en fietsen beschikbaar. Gezellig de houtkachel gestookt. Met de eigenaar is contact op elk moment van de dag mogelijk."],
        ['Timo Huijser', '2025-07-25', 'Het is rustig gelegen in St Pere. Behalve het geluid van het riviertje hoor je niks. Bij helder weer kan je snachts de melkweg zien.'],
        ['Anda van Steinvoorn', '2023-06-01', 'Wat een paradijsje, zo dichtbij Vezelay. Rust en stilte, het enige wat we hoorden was het geluid van vogels en van water in de rivieren rond het huis.'],
    ],
    'photos' => [
        ['26', 'r-gevel', ['Het Rivierhuis vanaf de overkant van de Cure', 'The Riverhouse from across the Cure', 'Das Flusshaus vom anderen Ufer der Cure', 'La Maison de la Rivière depuis l’autre rive']],
        ['26', 'r-terras', ['Het terras boven het water', 'The terrace above the water', 'Die Terrasse über dem Wasser', 'La terrasse au-dessus de l’eau']],
        ['26', 'r-grange', ['De grote huiskamer met de slaapzolder', 'The large living room with the sleeping loft', 'Das große Wohnzimmer mit dem Schlafboden', 'Le grand salon et sa mezzanine']],
        ['26', 'r-keuken', ['De voorkeuken met houtkachel', 'The country kitchen with wood stove', 'Die Landküche mit Holzofen', 'La cuisine de campagne et son poêle']],
        ['26', 'r-woonkamer', ['Raam op de rivier', 'A window on the river', 'Fenster zum Fluss', 'Une fenêtre sur la rivière']],
        ['26', 'r-tafel', ['Tafel gedekt, kachel ernaast', 'Table set, stove beside it', 'Gedeckter Tisch, daneben der Ofen', 'Table mise, poêle à côté']],
        ['26', 'r-steeg', ['De steeg langs het huis naar de rivier', 'The lane beside the house, down to the river', 'Die Gasse am Haus hinunter zum Fluss', 'La ruelle qui descend à la rivière']],
        ['28', 'v-rivier', ['Het Vissershuis en zijn tuin aan de Cure', 'The Fisherhouse and its garden on the Cure', 'Das Fischerhaus mit Garten an der Cure', 'La Maison du Pêcheur et son jardin au bord de la Cure']],
        ['28', 'v-eettafel', ['Lange eettafel bij de kachel', 'Long dining table by the stove', 'Langer Esstisch am Ofen', 'Grande table près du poêle']],
        ['28', 'v-keuken', ['De eetkeuken, met deuren naar het erf', 'The kitchen, with doors to the courtyard', 'Wohnküche mit Türen zum Hof', 'La cuisine ouverte sur la cour']],
        ['28', 'v-tuin', ['De tuin loopt door tot aan het water', 'The garden runs down to the water', 'Der Garten reicht bis ans Wasser', 'Le jardin descend jusqu’à l’eau']],
        ['28', 'v-woonkamer', ['Huiskamer met oude schouw', 'Living room with old fireplace', 'Wohnzimmer mit altem Kamin', 'Salon avec cheminée ancienne']],
        ['28', 'v-slaapkamer', ['Slaapkamer met twee eenpersoonsbedden', 'Bedroom with two single beds', 'Schlafzimmer mit zwei Einzelbetten', 'Chambre avec deux lits simples']],
        ['28', 'v-erf', ['Het erf aan de straatkant', 'The courtyard on the street side', 'Der Hof zur Straße', 'La cour côté rue']],
    ],
];

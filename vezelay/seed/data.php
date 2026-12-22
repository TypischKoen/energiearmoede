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
        ['26', 'r-kamer', ['De grote huiskamer met uitzicht op de rivier', 'The large living room, looking out on the river', 'Das große Wohnzimmer mit Blick auf den Fluss', 'Le grand salon, avec vue sur la rivière']],
        ['26', 'r-grange', ['De grote huiskamer met de slaapzolder', 'The large living room with the sleeping loft', 'Das große Wohnzimmer mit dem Schlafboden', 'Le grand salon et sa mezzanine']],
        ['26', 'r-zomerkeuken', ['De keuken in de grange, met de deur naar het terras', 'The kitchen in the barn, with the door to the terrace', 'Die Küche in der Scheune, mit der Tür zur Terrasse', 'La cuisine de la grange, avec la porte vers la terrasse']],
        ['26', 'r-voorkeuken', ['De voorkeuken: hier kook je op gas', 'The front kitchen, where you cook on gas', 'Die vordere Küche: hier kocht ihr mit Gas', 'La cuisine de devant, au gaz']],
        ['26', 'r-keuken', ['De voorkeuken met houtkachel', 'The country kitchen with wood stove', 'Die Landküche mit Holzofen', 'La cuisine de campagne et son poêle']],
        ['26', 'r-tafel', ['Tafel gedekt, kachel ernaast', 'Table set, stove beside it', 'Gedeckter Tisch, daneben der Ofen', 'Table mise, poêle à côté']],
        ['26', 'r-platen', ['De kleine huiskamer met lp’s, boeken en een bed', 'The small living room with LPs, books and a bed', 'Das kleine Wohnzimmer mit LPs, Büchern und einem Bett', 'Le petit salon avec vinyles, livres et un lit']],
        ['26', 'r-slaap1', ['Slaapkamer onder het dak', 'Bedroom under the roof', 'Schlafzimmer unter dem Dach', 'Chambre sous le toit']],
        ['26', 'r-slaap2', ['Slaapkamer tussen de oude balken', 'Bedroom among the old beams', 'Schlafzimmer zwischen alten Balken', 'Chambre entre les vieilles poutres']],
        ['26', 'r-bad', ['De badkamer met douche', 'The bathroom with shower', 'Das Bad mit Dusche', 'La salle de bains avec douche']],
        ['26', 'r-voortuin', ['De voortuin, met plek voor een kleine auto', 'The front garden, with room for a small car', 'Der Vorgarten, mit Platz für ein kleines Auto', 'Le jardin de devant, avec place pour une petite voiture']],
        ['26', 'r-steeg', ['De steeg langs het huis naar de rivier', 'The lane beside the house, down to the river', 'Die Gasse am Haus hinunter zum Fluss', 'La ruelle qui descend à la rivière']],
        ['28', 'v-rivier', ['Het Vissershuis en zijn tuin aan de Cure', 'The Fisherhouse and its garden on the Cure', 'Das Fischerhaus mit Garten an der Cure', 'La Maison du Pêcheur et son jardin au bord de la Cure']],
        ['28', 'v-eettafel', ['Lange eettafel bij de kachel', 'Long dining table by the stove', 'Langer Esstisch am Ofen', 'Grande table près du poêle']],
        ['28', 'v-tuin', ['De tuin loopt door tot aan het water', 'The garden runs down to the water', 'Der Garten reicht bis ans Wasser', 'Le jardin descend jusqu’à l’eau']],
        ['28', 'v-eetkeuken', ['De eetkeuken met houtkachel', 'The kitchen-diner with wood stove', 'Die Wohnküche mit Holzofen', 'La cuisine avec son poêle à bois']],
        ['28', 'v-kamer', ['De huiskamer, met de deur naar de tuin', 'The living room, with the door to the garden', 'Das Wohnzimmer mit der Tür zum Garten', 'Le salon, avec la porte vers le jardin']],
        ['28', 'v-woonkamer', ['Huiskamer met oude schouw', 'Living room with old fireplace', 'Wohnzimmer mit altem Kamin', 'Salon avec cheminée ancienne']],
        ['28', 'v-slaap1', ['Slaapkamer met tweepersoonsbed', 'Bedroom with double bed', 'Schlafzimmer mit Doppelbett', 'Chambre avec lit double']],
        ['28', 'v-slaap2', ['Slaapkamer met twee bedden', 'Bedroom with two beds', 'Schlafzimmer mit zwei Betten', 'Chambre avec deux lits']],
        ['28', 'v-slaap3', ['Slaapkamer met oude tegelvloer', 'Bedroom with old tiled floor', 'Schlafzimmer mit altem Fliesenboden', 'Chambre au vieux carrelage']],
        ['28', 'v-slaap4', ['Slaapkamer met een tafeltje bij het raam', 'Bedroom with a small table by the window', 'Schlafzimmer mit Tischchen am Fenster', 'Chambre avec petite table près de la fenêtre']],
        ['28', 'v-bad', ['De badkamer met douche', 'The bathroom with shower', 'Das Bad mit Dusche', 'La salle de bains avec douche']],
        ['28', 'v-raam', ['Uitzicht op de tuin', 'View of the garden', 'Blick in den Garten', 'Vue sur le jardin']],
        ['28', 'v-achtergevel', ['De achterkant, gezien vanaf de rivier', 'The back of the house, seen from the river', 'Die Rückseite, vom Fluss aus gesehen', 'L’arrière, vu depuis la rivière']],
        ['28', 'v-erf', ['Het erf aan de straatkant', 'The courtyard on the street side', 'Der Hof zur Straße', 'La cour côté rue']],
    ],
];

# Vezelay.eu: ontwerp

**Waarom.** Gasten moeten het Rivierhuis (26) en het Vissershuis (28) met vertrouwen direct kunnen boeken. Nu zijn prijzen plaatjes en loopt reserveren via mail.

**Doel.** Nieuwe site zonder WordPress in NL/EN/DE/FR: huizen, foto's, prijzen, beschikbaarheid, boeken, omgeving, FAQ, reviews, contact, voorwaarden. Beheer voor boekingen, agenda, prijzen, teksten, FAQ, reviews, foto's, koppelingen en instellingen. Verhuurder: Koert.

**Niet.** Geen online betaalprovider (25% per overschrijving), geen eigen Airbnb/Booking.com-API (alleen voor partners).

**Mag niet.** Dubbele boekingen, verzonnen feiten of voorwaarden, wifi-wachtwoord of sleutelinfo openbaar, herkenbare AI-look.

## Aanpakken
1. PHP + SQLite, geen externe pakketten (gekozen): draait op de huidige LiteSpeed/PHP-hosting, uploaden is genoeg.
2. WordPress-thema met boekingsplugin: afgevallen, eigenaar wil van WordPress af.
3. Node-app: extra hosting en onderhoud.

## Regels
- Week van zaterdag tot zaterdag, 1 t/m 4 weken. Andere duur (half okt t/m half apr) via contact.
- Tarief geldt voor 2 volw. + 2 kind. of 3 volw. Extra volw. 50, extra kind 25 per week; de gunstigste van de twee pakketten geldt. Max 7 personen.
- Alleenreizend: 350 in weken van 395 of minder (eigen uitleg van "laagste seizoen").
- Schoonmaak 74, hond 25/week in overleg, toeristenbelasting 0,88 per volwassene per nacht. Linnen 10/20, keuken 7, handdoeken 10 pp.
- Borg 100, plus 50 per stookweek. Borg staat los van het totaal. Aanbetaling 25% van het totaal.
- Aanvraag houdt week 48 uur vast: aangevraagd > goedgekeurd > betaald, of afgewezen/verlopen/geannuleerd.
- Goedkeuren kan pas als IBAN is ingevuld en annuleringsvoorwaarden gepubliceerd zijn.
- Koppelen: per huis en platform iCal in en uit (uitvoer laat blokkades van datzelfde platform weg), plus REST-API met sleutel. Mislukte import wist nooit oude blokkades. Bij een aanvraag wordt eerst opnieuw opgehaald.
- Prijzen van een week zonder tarief: niet boekbaar.

## Vormgeving
Emaillen huisnummers 26/28 als herkenning en als knop in de weekkalender. Besley (letter van oude borden) en Alegreya Sans. Kleuren uit de foto's: emailblauw #1B3C87, luikrood #A3262A, muurgeel #EBCB7F, water #D9E7E6, inkt #1A2233, wit. De Cure als schematische routekaart. Eigen foto's; geen foto's met onduidelijke herkomst of herkenbare kinderen.

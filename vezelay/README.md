# vezelay.eu

Boekingssite voor het Rivierhuis (26) en het Vissershuis (28), in vier talen, met beheer. PHP 8.1 of hoger met `pdo_sqlite`, `curl`, `gd` (webp) en `mbstring`. Geen andere pakketten.

## Uitproberen op je hosting
1. Maak een back-up van de WordPress-site: bestanden en database.
2. Zet de inhoud van deze map in een submap, bijvoorbeeld `public_html/nieuw`. Neem ook de verborgen `.htaccess`-bestanden mee.
3. Zorg dat `data/` en `public/uploads/` schrijfbaar zijn.
4. Open `/nieuw/beheer`. De code om een wachtwoord te kiezen staat in `data/instelcode.txt`.
5. Zet bij Instellingen, Jouw gegevens het adres van de site op `https://vezelay.eu/nieuw` en werk het lijstje "Nog regelen" op de startpagina af.
6. Controleer of `https://vezelay.eu/nieuw/data/vezelay.sqlite` een foutpagina geeft en geen bestand.
7. Doe een proefboeking en kijk of de mails aankomen.

## Live gaan
Verplaats WordPress naar een map buiten `public_html`, zet deze bestanden in `public_html` en pas het adres aan naar `https://vezelay.eu`. Oude links naar de huizen, prijzen en omgeving sturen door. Vink daarna "Google mag de site vinden" aan.

## Goed om te weten
- **Back-up:** alles staat in `data/vezelay.sqlite` en `public/uploads/`. Bewaar daar regelmatig een kopie van.
- **Op de telefoon:** open `/beheer`, log in en kies in de browser "Zet op beginscherm". Een apparaat blijft 90 dagen ingelogd. Een nieuw wachtwoord logt alle apparaten uit.
- **Betalen:** in elke taal kan een gast met iDEAL of Bancontact betalen via Stripe (sleutel in Beheer > Instellingen > Betalen; de site zet beide dan zelf aan) of overmaken. Andere gasten maken altijd over naar de rekening van Koert, en dan klikt hij op "Geld is binnen". De site vraagt elke online betaling zelf na bij Stripe. Het seintje op `/stripe` maakt dat alleen sneller en wordt vanzelf aangemeld zodra de site live staat.
- **Contract:** de vaste tekst staat bij de teksten onder "Contract". Bij goedkeuren wordt een kopie bij de boeking bewaard, die daarna niet meer verandert.
- **Niet betaald:** een goedgekeurde boeking vervalt vanzelf na 7 dagen zonder betaling (Instellingen > Betalen). Koert krijgt een dag eerder een mail om op zijn bank te kijken.
- **Wachtwoord kwijt:** klik op "Wachtwoord vergeten?". Komt er geen mail, maak dan een bestand `data/instelcode.txt` met een eigen lange code en open `/beheer`.
- **Achtergrondklusjes** (agenda's ophalen, herinneringen, betalingen nakijken) lopen mee met bezoek aan de site, hoogstens elk kwartier. Wil je zeker weten dat het ook zonder bezoek gebeurt, laat dan een cronjob elk kwartier `php cron.php` draaien.
- **Koppelingen:** zie [API.md](API.md).

## Lokaal
```
php -S localhost:8000 -t public public/index.php
php tests/run.php
```
Lettertypes: EB Garamond en Ysabeau, SIL Open Font License.

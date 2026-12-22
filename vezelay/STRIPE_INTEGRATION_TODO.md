# Stripe: wat er nog moet gebeuren

De site gebruikt Stripe Checkout op een pagina van Stripe (hosted), op de Nederlandse en Franse pagina's, met iDEAL en Bancontact. De aanroep stond er al en is bijgewerkt volgens Checkout Studio.

## Values to Replace

Geen. `mode`, `success_url`, `cancel_url` en `line_items` worden per boeking ingevuld.

## Configured Parameters

**Bestand:** [src/payments.php](src/payments.php), functie `start_checkout()`

| Parameter | Waarde |
|---|---|
| ui_mode | hosted_page |
| billing_address_collection | auto |
| phone_number_collection.enabled | false |
| automatic_tax.enabled | false |
| allow_promotion_codes | false |
| submit_type | auto |
| integration_identifier | hosted_web_0001 |
| origin_context | web |

- `payment_method_collection` ontbreekt met opzet: die geldt alleen voor abonnementen.
- Verwijderd: `locale` (was de taal van de gast). Stripe kiest de taal nu zelf op basis van de browser.
- Gebleven: `customer_email`, `client_reference_id`, `allowed_payment_method_types`, `adaptive_pricing` (uit) en `payment_intent_data`.

## Instellen

1. Vul de geheime sleutel in bij Beheer > Instellingen > Betalen. Zet hem nooit in de code of in deze openbare repository. Er is geen `.env` nodig. De site zet iDEAL en Bancontact dan zelf aan. Een beperkte sleutel heeft daarvoor schrijfrecht op Payment Method Configurations nodig.
2. Het seintje op `/stripe` meldt de site zelf aan zodra hij live staat.

## Zo werkt het

1. De gast tekent het contract en klikt op Betaal.
2. `start_checkout()` maakt een betaalpagina en stuurt de gast erheen.
3. Na afloop vraagt de site bij Stripe zelf na of er betaald is. Op een melding van buiten vertrouwt hij niet.
4. De boeking staat vast en gast en eigenaar krijgen een mail.

## Testen

- Vul een `sk_test_`-sleutel in. iDEAL toont dan een proefpagina waar je de betaling laat lukken of mislukken. Kaarten staan uit, dus testkaarten werken niet.
- `php tests/run.php` gebruikt een nagebouwde Stripe.
- Doe voor livegang een kleine echte betaling en stort die terug.

## Meer

- https://support.stripe.com
- https://docs.stripe.com/mcp

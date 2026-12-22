# API

Basisadres: `https://vezelay.eu/api/v1`. Antwoorden zijn JSON, datums `jjjj-mm-dd`, bedragen in euro (behalve `quote`: centen). De einddatum is de vertrekdag.

De meeste verhuurplatformen koppel je met iCal, via Beheer > Instellingen > Andere platforms. Airbnb, Booking.com en Vrbo geven alleen aangesloten softwarepartners toegang tot hun eigen API. Deze API is voor zo'n partner (een channelmanager) of voor eigen koppelingen.

## Zonder sleutel
| Verzoek | Doet |
|---|---|
| `GET /houses` | Beide huizen |
| `GET /prices` | Weekprijzen |
| `GET /availability?house=26&from=&to=` | Bezette periodes |
| `GET /quote?house=26&from=2027-07-03&weeks=1&adults=2&children=0` | Totaalprijs zonder borg, in centen. `down` is de aanbetaling, over het bedrag met borg |

## Met sleutel
Maak een sleutel in Beheer > Instellingen > Andere platforms. Stuur hem mee als `X-Api-Key: ...` of `Authorization: Bearer ...`.

| Verzoek | Doet |
|---|---|
| `GET /bookings?from=` | Boekingen met gastgegevens |
| `POST /bookings` | Vaste boeking maken: `house, from, weeks, adults, children, name, email, source` |
| `POST /bookings/{id}/cancel` | Annuleren, zonder mail aan de gast |
| `GET /blocks` | Blokkades |
| `POST /blocks` | Periode blokkeren: `house, from, to, label` |
| `DELETE /blocks/{id}` | Blokkade weghalen (niet die van een iCal-platform) |

Bezet geeft code 409, foute invoer 422, een verkeerde sleutel 401.

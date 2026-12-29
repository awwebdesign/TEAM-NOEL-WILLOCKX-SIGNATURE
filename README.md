# Team Noel-Willockx: Signature

A concept site for Team Noel-Willockx (Ivan & Eddy). The first concept stays in `../TEAM NOEL-WILLOCKX`. The earlier "Het Oog" version (the canvas eye) is kept in `_oud/het-oog/`.

## Structure (client brief, 30 Nov 2026)

Home: **hero** with Ivan & Eddy → **Nieuws** → **Breeders** → **Racers** → **One Loft Racers** → **Strains** → footer. No visits, no prices.

- Each category has a slider on the home page (drag, arrows, keyboard, progress bar), a button to its overview (`All breeders`, ...), and a page per pigeon.
- Each pigeon page has the photo, ring, key facts, a video, the story, the race record (palmares) and the parents (linked when that pigeon is on the site), plus previous/next and a slider with "more".
- A strain page also shows every pigeon from that line.

| Category | Overview | Per pigeon |
| --- | --- | --- |
| Breeders | `breeders.html` | `breeder-<id>.html` |
| Racers | `racers.html` | `racer-<id>.html` |
| One Loft Racers | `one-loft-racers.html` | `one-loft-<id>.html` |
| Strains | `strains.html` | `strain-<id>.html` |

## Beheer (CMS)

De klant logt in op `/beheer/`, past iets aan en klikt op **Opslaan**. De site staat dan meteen goed. Niemand hoeft daarvoor in Combell te zijn. Het beheer draait volledig op de hosting zelf (PHP 8.0 of hoger, zonder database of extra diensten).

### Eerste keer online zetten (Combell)

1. Zet in het controlepaneel PHP op 8.0 of hoger en zet het SSL-certificaat (https) aan.
2. Upload alles naar de webmap (meestal `www`), **behalve** `_oud`, `_aw-cms`, `.git`, `.claude`, `.gitignore` en `README.md`. Neem de verborgen `.htaccess`-bestanden wel mee.
3. Open `https://<domein>/beheer/`. Er wordt een installatiecode gevraagd.
4. Open via Combell (bestandsbeheer of FTP) het bestand `beheer/inhoud/installatiecode.php`, neem de code over en kies je eigen login. Het bestand verdwijnt daarna vanzelf.
5. Maak bij **Gebruikers** een login met de rol *Klant* en geef die aan de klant.
6. Vul bij **Contactgegevens** de echte gegevens in en verwijder de voorbeelden op het overzicht.
7. Controleer dat `https://<domein>/_paginas/contact.html` geweigerd wordt (403). Zo niet, dan leest de hosting de `.htaccess`-bestanden niet: vraag Combell om dat aan te zetten.
8. Zet in `contact.php` bij `$FROM` een adres op het eigen domein en stuur een testbericht.

### Later iets aan het ontwerp wijzigen

Upload alleen de gewijzigde bestanden. **Overschrijf of wis nooit deze mappen op de server**, want daar staat het werk van de klant:

- `beheer/inhoud/`: inhoud, logins en vorige versies
- `uploads/`: foto's en pedigrees

Open daarna één keer het beheer: het merkt dat er nieuwe bestanden zijn en bouwt alle pagina's opnieuw met de inhoud van de klant. Neem af en toe een kopie van die twee mappen.

### Hoe het werkt

| Bestand | Doel |
| --- | --- |
| `beheer/bouw.php` | Sjablonen: maakt van de inhoud alle HTML-pagina's |
| `beheer/kern.php` | Opslaan, vorige versies, login, uploads |
| `beheer/index.php` | De schermen van het beheer |
| `beheer/startinhoud.php` | Beginsituatie; telt niet meer mee zodra er iets bewaard is |
| `_paginas/` | Teksten van Over ons en Contact (niet aanpasbaar in het beheer) |

- Elke wijziging bewaart eerst de vorige toestand (de laatste 80). Terugzetten kan bij **Vorige versies**.
- Een voorbeeld herken je aan het label *Voorbeeld*. Zolang er voorbeelden zijn, staat onderaan de site dat het een conceptontwerp is.
- **Wachtwoord vergeten:** een beheerder geeft een nieuw bij Gebruikers. Is de beheerder het zelf kwijt, verwijder dan `beheer/inhoud/gebruikers.php` op de server en begin opnieuw bij stap 3. De inhoud blijft staan.
- **Openingsfoto:** `HERO_FOTO` en `HERO_VRIJ` in `beheer/bouw.php`, dezelfde foto met en zonder achtergrond, even groot (3:2) en exact op elkaar.
- **Nakomelingen:** elke duif heeft een knop en een lijst. Wat de klant zelf intypt staat bovenaan; duiven op de site waarvan het ringnummer van vader of moeder klopt, komen er vanzelf bij.
- Het vorige bouwscript (`data.js` en `build.mjs`) staat in `_oud/bouwscript/` en wordt niet meer gebruikt.

## Startpagina van het CMS (`_aw-cms/`)

De losse startpagina van AW Webdesign: laadscherm, keuze van de website en dan de login van die site. Wie op dat toestel nog nooit een website koos, ziet eerst de titelpagina; daarna gaat het laadscherm rechtstreeks naar de keuze. Hoort niet bij de site van de klant, maar op een eigen (sub)domein van AW Webdesign, bijvoorbeeld `cms.awwebdesign.be`.

- Upload de inhoud van `_aw-cms/` naar dat (sub)domein.
- Vervang in `index.html` het adres `../beheer/` door `https://<domein>/beheer/`.
- Een site toevoegen: kopieer een `<li>` in de lijst en zet een liggende foto in `images/`. Verwijder de regels met `is-voorbeeld`.
- De lijst is openbaar: wie de pagina opent, ziet welke klanten erop staan.

## Preview

De pagina's zelf openen gewoon in de browser. Voor het beheer is PHP nodig:

```bash
php -S localhost:5181
```

This machine reports reduced motion: add `?motion=1` to see the animations.

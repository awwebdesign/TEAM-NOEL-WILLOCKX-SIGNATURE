/* ==========================================================================
   Team Noel-Willockx: inhoud
   --------------------------------------------------------------------------
   Duiven en bloedlijnen met `echt: true` zijn echte gegevens van de klant.
   Al de rest, ook de nieuwsberichten, is DEMO-INHOUD. Draai na elke wijziging
   `node build.mjs`: dat schrijft de overzichten en een pagina per duif.

   Vier rubrieken, elk met een slider op de homepage en een eigen overzicht:
     breeders  : kweekduiven      → breeders.html        + breeder-<id>.html
     racers    : vliegers          → racers.html          + racer-<id>.html
     oneloft   : one loft racers   → one-loft-racers.html + one-loft-<id>.html
     strains   : bloedlijnen       → strains.html         + strain-<id>.html

   Per duif:
     foto      : pad naar de foto (leeg = standaardFoto hieronder)
     onderFoto : regels die op de kaart onder de foto staan
     uitslagen : meer uitslagen voor de detailpagina, een per lijn
     pedigree  : pad naar een pdf of afbeelding, bv. 'pedigrees/farao.pdf'
                 (leeg = de stamboom uit vader / moeder, of "volgt binnenkort")
     video : pad of URL naar een .mp4 (leeg = "video volgt")
     vader / moeder zijn optioneel
   ========================================================================== */
window.NW_DATA = {

  standaardFoto: 'images/duif.webp',
  teamFoto: 'images/ivan-en-eddy.webp',
  /* openingsbeeld van de homepage: dezelfde foto met en zonder achtergrond, beide 2432 x 1621 */
  heroFoto: 'images/hero-ivan-en-eddy.webp',
  heroVrij: 'images/hero-ivan-en-eddy-vrij.webp',

  rubrieken: {
    breeders: {
      titel: 'Breeders', enkel: 'Breeder', label: 'Kweekduiven', pad: 'breeders.html', prefix: 'breeder-',
      intro: 'De duiven op ons kweekhok. Elk van hen heeft het eerst zelf bewezen in de mand, daarna in hun jongen.',
      alle: 'All breeders'
    },
    racers: {
      titel: 'Racers', enkel: 'Racer', label: 'Vliegers', pad: 'racers.html', prefix: 'racer-',
      intro: 'De ploeg die elk weekend in de mand gaat, van Quiévrain tot Limoges. Geselecteerd op de klok, niet op papier.',
      alle: 'All racers'
    },
    oneloft: {
      titel: 'One Loft Racers', enkel: 'One Loft Racer', label: 'One loft races', pad: 'one-loft-racers.html', prefix: 'one-loft-',
      intro: 'Onze duiven op neutraal terrein: zelfde hok, zelfde verzorging, enkel de duif telt.',
      alle: 'All one loft racers'
    },
    strains: {
      titel: 'Strains', enkel: 'Strain', label: 'Bloedlijnen', pad: 'strains.html', prefix: 'strain-',
      intro: 'De bloedlijnen waarop ons hok gebouwd is.',
      alle: 'All strains'
    }
  },

  breeders: [
    {
      echt: true, id: 'gargenton', naam: 'Gargenton', ring: 'BE14-6228656', jaar: 2014, lijn: 'van-de-wouwer',
      onderFoto: ['Basic breeder, direct Gaston Van de Wouwer'],
      /* typ hier meer uitslagen, een per lijn; na een | komt de tekst rechts te staan */
      uitslagen: `
      `,
      pedigree: '', foto: '', video: ''
    },
    {
      id: 'de-generaal', naam: 'De Generaal', ring: 'BE18-6032210', geslacht: 'doffer', kleur: 'Blauwband', oog: 'Oranje', jaar: 2018, lijn: 'generaal',
      kort: 'Onze stamdoffer. Vader en grootvader van 14 eerste-prijswinnaars.',
      tekst: ['Zelf drie keer bij de eerste tien provinciaal, en als kweker nog beter dan als vlieger. Zijn jongen vallen vroeg op de halve fond en houden dat jaren vol.',
        'We koppelen hem elk jaar aan een duivin uit een andere lijn. Zo blijft zijn snelheid in het hok, zonder dat de lijn te nauw wordt.'],
      palmares: ['Vader en grootvader van 14 eerste-prijswinnaars', '1e Prov. Melun | 3 204 duiven', '4e Nat. Zone Bourges | 6 118 duiven'],
      vader: { naam: 'Rik', ring: 'BE14-6011902' }, moeder: { naam: 'Blauwe Melun', ring: 'BE15-6020345' },
      foto: '', video: ''
    },
    {
      id: 'schone-marie', naam: 'Schone Marie', ring: 'BE19-6077154', geslacht: 'duivin', kleur: 'Schalie', oog: 'Rood', jaar: 2019, lijn: 'marie',
      kort: 'Zes eerste prijzen in twee seizoenen. Haar dochters vallen vroeg.',
      tekst: ['Een kleine, harde duivin met een opvallend rijk oog. Ze vloog zes keer eerste zonder dubbelingen, van Quiévrain tot Melun.',
        'Op het kweekhok geeft ze vooral sterke duivinnen. Drie van haar dochters staan zelf al op het kweekhok.'],
      palmares: ['6 × 1e prijs, zonder dubbelingen', '1e Asduif Snelheid Verbond 2021', 'Moeder van 2e Prov. Asduif Jongen 2024'],
      vader: { naam: 'Bliksem', ring: 'BE17-6044120' }, moeder: { naam: 'Greet', ring: 'BE16-6031877' },
      foto: '', video: ''
    },
    {
      id: 'oude-bourges', naam: 'Oude Bourges', ring: 'BE17-6090032', geslacht: 'doffer', kleur: 'Donker', oog: 'Rood', jaar: 2017, lijn: 'bourges',
      kort: 'De fonddoffer. Hard weer, kopwind, 500 kilometer en meer.',
      tekst: ['Hij won Bourges provinciaal tegen 4 812 duiven en werd 7e nationaal op Châteauroux. Daarna ging hij meteen naar het kweekhok.',
        'Zijn kleinzonen vliegen nog altijd vooraan als het zwaar wordt.'],
      palmares: ['1e Prov. Bourges | 4 812 duiven', '7e Nat. Châteauroux | 12 406 duiven', 'Grootvader van 3e Nat. Asduif Fond 2025'],
      vader: { naam: 'Zwarte Fond', ring: 'BE13-6070021' }, moeder: { naam: 'Limoges-duivin', ring: 'BE14-6088410' },
      foto: '', video: ''
    },
    {
      id: 'kleine-noel', naam: 'Kleine Noel', ring: 'BE20-6145519', geslacht: 'doffer', kleur: 'Schimmel', oog: 'Geel', jaar: 2020, lijn: 'noel',
      kort: 'Klein van stuk, vroeg rijp. Zijn jongen presteren al in hun geboortejaar.',
      tekst: ['Asduif bij de jongen in zijn eerste jaar. Sindsdien is hij de vader van de meeste vroege jongen op het hok.',
        'Ook op andere hokken: nakomelingen haalden twee keer de top 20 van een one loft race.'],
      palmares: ['1e Asduif Jongen Verbond 2020', 'Vader van 5 × 1e prijs bij de jongen', 'Nakomelingen in de top 20 van twee one loft races'],
      vader: { naam: 'Witoog', ring: 'BE17-6102233' }, moeder: { naam: 'Schimmelke', ring: 'BE18-6015590' },
      foto: '', video: ''
    },
    {
      id: 'stille-kracht', naam: 'Stille Kracht', ring: 'BE21-6130226', geslacht: 'duivin', kleur: 'Donker', oog: 'Oranje', jaar: 2021, lijn: 'bourges',
      kort: 'Moeder van de 3e Nationaal Asduif Fond 2025.',
      tekst: ['Dochter van De Generaal uit een fondduivin. Ze verbindt de snelheid van de ene lijn met de hardheid van de andere.',
        'Gekoppeld aan Oude Bourges gaf ze Kleine Bourges, die nu zelf in de ploeg vliegt.'],
      palmares: ['Moeder van 3e Nat. Asduif Fond 2025', '11e Prov. Argenton | 2 960 duiven'],
      vader: { naam: 'De Generaal', ring: 'BE18-6032210' }, moeder: { naam: 'Donkere Brive', ring: 'BE17-6090211' },
      foto: '', video: ''
    },
    {
      id: 'bliksem', naam: 'Bliksem', ring: 'BE20-6145603', geslacht: 'doffer', kleur: 'Blauwband', oog: 'Parel', jaar: 2020, lijn: 'marie',
      kort: 'Snelheidsdoffer met een parelmoer oog, zoon van Schone Marie.',
      tekst: ['Twee keer eerste op de snelheid voor hij naar het kweekhok ging. Hij geeft vooral jongen die vroeg rijp zijn.'],
      palmares: ['1e Quiévrain | 1 506 duiven', '1e Noyon | 988 duiven', '5e Prov. Asduif Snelheid 2022'],
      vader: { naam: 'Rappe', ring: 'BE18-6022870' }, moeder: { naam: 'Schone Marie', ring: 'BE19-6077154' },
      foto: '', video: ''
    }
  ],

  racers: [
    {
      echt: true, id: 'national-farao', naam: 'National Farao', ring: 'BE22-6104565', jaar: 2022,
      onderFoto: ['1. World Best Pigeon Long Distance', '1. Nat. Brive', '2. Nat. Ace KBDB Long Distance'],
      /* typ hier meer uitslagen, een per lijn; na een | komt de tekst rechts te staan */
      uitslagen: `
      `,
      pedigree: '', foto: '', video: ''
    },
    {
      id: 'kleine-bourges', naam: 'Kleine Bourges', ring: 'BE25-6118842', geslacht: 'doffer', kleur: 'Donker', oog: 'Rood', jaar: 2025, lijn: 'bourges',
      kort: '4 op 5 op de fond in 2026, met een 7e nationaal als uitschieter.',
      tekst: ['Jaarling die zich dit seizoen meteen liet zien op de fond. Gelost om 07:10 bij kopwind, geklokt na ruim zeven uur vliegen.'],
      palmares: ['7e Nat. Châteauroux | 12 406 duiven', '12e Prov. Châteauroux | 3 388 duiven', '4 op 5 op de fond in 2026'],
      vader: { naam: 'Oude Bourges', ring: 'BE17-6090032' }, moeder: { naam: 'Stille Kracht', ring: 'BE21-6130226' },
      foto: '', video: ''
    },
    {
      id: 'kapitein', naam: 'Kapitein', ring: 'BE22-6102800', geslacht: 'doffer', kleur: 'Blauwband', oog: 'Oranje', jaar: 2022, lijn: 'generaal',
      kort: 'De vaste waarde op de halve fond.',
      tekst: ['Al vier seizoenen in de ploeg en nooit buiten de prijzen op Melun.'],
      palmares: ['1e Melun | 1 887 duiven', '6e Prov. Bourges | 3 911 duiven'],
      vader: { naam: 'De Generaal', ring: 'BE18-6032210' }, moeder: { naam: 'Blauwe Melun', ring: 'BE15-6020345' },
      foto: '', video: ''
    },
    {
      id: 'zesde-zin', naam: 'Zesde Zin', ring: 'BE22-6102877', geslacht: 'doffer', kleur: 'Schimmel', oog: 'Geel', jaar: 2022, lijn: 'noel',
      kort: 'Vindt altijd de kortste weg naar huis.',
      tekst: ['Snelheidsduif met een neus voor slecht weer. Hoe moeilijker de vlucht, hoe beter hij zit.'],
      palmares: ['2e Noyon | 2 310 duiven', '8e Prov. Melun | 4 020 duiven'],
      vader: { naam: 'Kleine Noel', ring: 'BE20-6145519' }, moeder: { naam: 'Fien', ring: 'BE21-6130340' },
      foto: '', video: ''
    },
    {
      id: 'greta', naam: 'Greta', ring: 'BE22-6102941', geslacht: 'duivin', kleur: 'Witpen', oog: 'Parel', jaar: 2022, lijn: 'generaal',
      kort: 'Duivin met een lange adem op de halve fond.',
      tekst: ['Opvallende witpen. Ze vliegt het liefst als het warm is en de vlucht lang duurt.'],
      palmares: ['4e Melun | 2 204 duiven', '9e Prov. Fay-aux-Loges | 5 317 duiven'],
      vader: { naam: 'De Generaal', ring: 'BE18-6032210' }, moeder: { naam: 'Witpenneke', ring: 'BE19-6077230' },
      foto: '', video: ''
    },
    {
      id: 'zomerkind', naam: 'Zomerkind', ring: 'BE23-6055410', geslacht: 'duivin', kleur: 'Schalie', oog: 'Rood', jaar: 2023, lijn: 'marie',
      kort: 'Dochter van De Generaal × Schone Marie.',
      tekst: ['Uit onze beste koppeling. Won Noyon tegen 1 942 duiven met haar halfbroers vlak achter zich.'],
      palmares: ['1e Noyon | 1 942 duiven', '3e Quiévrain | 1 118 duiven'],
      vader: { naam: 'De Generaal', ring: 'BE18-6032210' }, moeder: { naam: 'Schone Marie', ring: 'BE19-6077154' },
      foto: '', video: ''
    },
    {
      id: 'zwarte-brive', naam: 'Zwarte Brive', ring: 'BE21-6130098', geslacht: 'doffer', kleur: 'Donker', oog: 'Oranje', jaar: 2021, lijn: 'bourges',
      kort: 'Voor de lange afstand: Limoges, Brive en verder.',
      tekst: ['Kleinzoon van Oude Bourges. Hij komt pas echt los boven de 600 kilometer.'],
      palmares: ['3e Prov. Limoges | 2 416 duiven', '21e Nat. Brive | 9 042 duiven'],
      vader: { naam: 'Oude Bourges', ring: 'BE17-6090032' }, moeder: { naam: 'Donkere Brive', ring: 'BE17-6090211' },
      foto: '', video: ''
    }
  ],

  oneloft: [
    {
      echt: true, id: 'grizzle-farao', naam: 'Grizzle Farao', ring: 'BE22-6220465', jaar: 2022,
      onderFoto: ['1. Ace & Car Winner Pyramids OLR'],
      /* typ hier meer uitslagen, een per lijn; na een | komt de tekst rechts te staan */
      uitslagen: `
      `,
      pedigree: '', foto: '', video: ''
    },
    {
      id: 'westwind', naam: 'Westwind', ring: 'BE26-6041187', geslacht: 'doffer', kleur: 'Blauwband', oog: 'Oranje', jaar: 2026, lijn: 'generaal',
      kort: 'Top 10 in de finale van een one loft race in Portugal.',
      tekst: ['Ingezonden als jong van De Generaal × Schone Marie. Hij vloog alle trainingen vooraan en hield dat vol tot in de finale.'],
      palmares: ['9e Finale, one loft race Portugal | 2 140 duiven', '3e Hot spot 2 | 2 260 duiven'],
      vader: { naam: 'De Generaal', ring: 'BE18-6032210' }, moeder: { naam: 'Schone Marie', ring: 'BE19-6077154' },
      foto: '', video: ''
    },
    {
      id: 'noorderlicht', naam: 'Noorderlicht', ring: 'BE26-6041203', geslacht: 'duivin', kleur: 'Schalie', oog: 'Rood', jaar: 2026, lijn: 'marie',
      kort: 'Asduif van de trainingsvluchten in Hongarije.',
      tekst: ['Rustige duivin die op de trainingen nooit buiten de eerste vijftig viel.'],
      palmares: ['1e Asduif trainingen | one loft race Hongarije', '22e Finale | 1 860 duiven'],
      vader: { naam: 'Bliksem', ring: 'BE20-6145603' }, moeder: { naam: 'Zomerkind', ring: 'BE23-6055410' },
      foto: '', video: ''
    },
    {
      id: 'kompas', naam: 'Kompas', ring: 'BE25-6118907', geslacht: 'doffer', kleur: 'Schimmel', oog: 'Geel', jaar: 2025, lijn: 'noel',
      kort: 'Finaleplaats in Zuid-Afrika, als jong van Kleine Noel.',
      tekst: ['Een kleine schimmel zoals zijn vader. Hij haalde de finale zonder één gemiste training.'],
      palmares: ['17e Finale, one loft race Zuid-Afrika | 3 400 duiven', '5e Hot spot 1 | 3 520 duiven'],
      vader: { naam: 'Kleine Noel', ring: 'BE20-6145519' }, moeder: { naam: 'Fien', ring: 'BE21-6130340' },
      foto: '', video: ''
    },
    {
      id: 'stormvogel', naam: 'Stormvogel', ring: 'BE25-6118960', geslacht: 'doffer', kleur: 'Donker', oog: 'Oranje', jaar: 2025, lijn: 'bourges',
      kort: 'Won de zware hot spot met tegenwind.',
      tekst: ['Op de hot spot met windkracht 5 recht op de kop kwam hij als eerste binnen. De lijn van Oude Bourges in een notendop.'],
      palmares: ['1e Hot spot 3, one loft race Spanje | 1 720 duiven', '31e Finale | 1 650 duiven'],
      vader: { naam: 'Zwarte Brive', ring: 'BE21-6130098' }, moeder: { naam: 'Avondster', ring: 'BE22-6103015' },
      foto: '', video: ''
    },
    {
      id: 'vale-fien', naam: 'Vale Fien', ring: 'BE26-6041312', geslacht: 'duivin', kleur: 'Vaal', oog: 'Geel', jaar: 2026, lijn: 'noel',
      kort: 'Volle zus van Zesde Zin, dit jaar ingezonden.',
      tekst: ['Ze zit nog in de race. Haar uitslagen vullen we aan zodra de finale gevlogen is.'],
      palmares: ['Nog in competitie | finale in het voorjaar'],
      vader: { naam: 'Kleine Noel', ring: 'BE20-6145519' }, moeder: { naam: 'Fien', ring: 'BE21-6130340' },
      foto: '', video: ''
    }
  ],

  strains: [
    { echt: true, id: 'van-de-wouwer', naam: 'Gaston Van de Wouwer', kort: '', foto: '' },
    { echt: true, id: 'roziers', naam: 'Jelle Roziers', kort: '', foto: '' },
    { echt: true, id: 'geerinckx', naam: 'Bart Geerinckx', kort: '', foto: '' },
    { echt: true, id: 'vandenheede', naam: 'F & J Vandenheede', kort: '', foto: '' },
    { echt: true, id: 'bostoen', naam: 'Sam Bostoen', kort: '', foto: '' },
    { echt: true, id: 'deblanc', naam: 'Youri Deblanc', kort: '', foto: '' },
    {
      id: 'generaal', naam: 'De Generaal', ring: 'BE18-6032210', geslacht: 'doffer', kleur: 'Blauwband', oog: 'Oranje', jaar: 2018,
      kort: 'Halve fond. Snelheid met reserve in de hand.',
      tekst: ['De lijn waar we zelf het meest uit kweken. Duiven met een soepele, lange vleugel die vroeg vallen tussen 300 en 500 kilometer.',
        'Ze combineert goed met de andere drie lijnen, en daarom zit ze in bijna elke koppeling op het hok.'],
      palmares: ['1e Prov. Melun | 3 204 duiven', '4e Nat. Zone Bourges | 6 118 duiven', '14 eerste-prijswinnaars in twee generaties'],
      foto: '', video: ''
    },
    {
      id: 'marie', naam: 'Schone Marie', ring: 'BE19-6077154', geslacht: 'duivin', kleur: 'Schalie', oog: 'Rood', jaar: 2019,
      kort: 'Snelheid en halve fond. De sterkste duivinnenlijn.',
      tekst: ['Zes eerste prijzen in twee seizoenen. Haar dochters vallen vroeg, van Quiévrain tot Melun.'],
      palmares: ['6 × 1e prijs, zonder dubbelingen', '1e Asduif Snelheid Verbond 2021', 'Moeder van 2e Prov. Asduif Jongen 2024'],
      foto: '', video: ''
    },
    {
      id: 'bourges', naam: 'Oude Bourges', ring: 'BE17-6090032', geslacht: 'doffer', kleur: 'Donker', oog: 'Rood', jaar: 2017,
      kort: 'Fond. Voor wie verder wil dan 500 kilometer.',
      tekst: ['Hard weer, kopwind, lange dagen: dan komen deze duiven boven. De lijn achter onze nationale uitslagen.'],
      palmares: ['1e Prov. Bourges | 4 812 duiven', '7e Nat. Châteauroux | 12 406 duiven', 'Grootvader van 3e Nat. Asduif Fond 2025'],
      foto: '', video: ''
    },
    {
      id: 'noel', naam: 'Kleine Noel', ring: 'BE20-6145519', geslacht: 'doffer', kleur: 'Schimmel', oog: 'Geel', jaar: 2020,
      kort: 'Jonge duiven en one loft races. Vroeg rijp.',
      tekst: ['Klein van stuk, vroeg rijp. Zijn jongen presteren al in hun geboortejaar, ook op andere hokken en in one loft races.'],
      palmares: ['1e Asduif Jongen Verbond 2020', 'Vader van 5 × 1e prijs bij de jongen', 'Top 20 in twee one loft races'],
      foto: '', video: ''
    }
  ],

  /* Nieuws: nieuwste bovenaan. De eerste drie staan ook op de homepage.
     datum = jjjj-mm-dd, link en foto zijn optioneel */
  nieuws: [
    {
      id: 'winterkweek-2026', datum: '2026-11-02', foto: 'images/ivan-en-eddy.webp',
      titel: 'Winterkweek gestart: twaalf koppels zitten samen',
      intro: "De kweekhokken zijn ontsmet, de schotels liggen klaar. Dit jaar zetten we 'De Generaal' voor het eerst tegen een dochter van 'Oude Bourges'.",
      tekst: [
        'De eerste eieren verwachten we half november. Elke koppeling lag al vast voor het seizoen afgelopen was: we kijken naar de uitslagen van ouders en grootouders, niet naar wat mooi staat op papier.',
        'De jongen uit de eerste ronde verwachten we in december. In het voorjaar beginnen ze aan hun eerste training rond het hok.'
      ],
      link: { tekst: 'Bekijk De Generaal', href: 'breeder-de-generaal.html' }
    },
    {
      id: 'westwind-portugal', datum: '2026-10-18',
      titel: 'Westwind 9e in de finale in Portugal',
      intro: 'Ons jong van De Generaal × Schone Marie haalt de top 10 tegen 2 140 duiven.',
      tekst: [
        'Westwind vloog alle trainingen vooraan en hield dat vol tot in de finale. Het is de beste one loft-uitslag tot nu toe voor het hok.'
      ],
      link: { tekst: 'Bekijk Westwind', href: 'one-loft-westwind.html' }
    },
    {
      id: 'seizoen-in-cijfers', datum: '2026-09-27',
      titel: 'Het seizoen in cijfers: 31 eerste prijzen',
      intro: 'Van Quiévrain tot Châteauroux: acht vluchten op provinciaal of nationaal niveau.',
      tekst: [
        'Vijf keer bij de eerste tien. De snelheidsploeg won op Noyon en Quiévrain telkens met meerdere duiven vooraan.',
        'We tellen geen dubbelingen mee. Elke prijs is behaald in het hoofdconcours.'
      ],
      link: { tekst: 'Naar de racers', href: 'racers.html' }
    },
    {
      id: 'chateauroux-nationaal', datum: '2026-09-12',
      titel: '7e Nationaal Châteauroux tegen 12 406 duiven',
      intro: "'Kleine Bourges' sluit zijn jaar af met zijn beste vlucht.",
      tekst: [
        'Gelost om 07:10 bij kopwind, geklokt na ruim zeven uur vliegen. Het is zijn vierde prijs op vijf fondvluchten dit seizoen.'
      ],
      link: { tekst: 'Bekijk Kleine Bourges', href: 'racer-kleine-bourges.html' }
    },
    {
      id: 'dubbel-melun', datum: '2026-08-29',
      titel: '1e en 3e Provinciaal Melun',
      intro: 'Twee kleinkinderen van De Generaal bij de eerste drie tegen 3 204 duiven.',
      tekst: [
        'Het is de tweede keer dat deze lijn provinciaal wint op Melun.'
      ],
      link: { tekst: 'De lijn van De Generaal', href: 'strain-generaal.html' }
    }
  ]
};

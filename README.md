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

## Editing content

Everything lives in **`data.js`**: pigeons per category, news, and the default photo. Then run:

```bash
node build.mjs
```

This writes every page as plain HTML (good for SEO; nothing is loaded in the browser). Pages for pigeons that no longer exist are removed automatically. `over-ons.html` and `contact.html` come from `_paginas/`.

- **Hero photo:** `heroFoto` plus `heroVrij`, the same photo with the background removed. Both must be the same size (3:2) and line up exactly: on the first scroll the background opens behind the cutout.
- **Real or demo:** entries with `echt: true` are real client data; everything else is still demo content.
- **Results per pigeon:** type them in `uitslagen`, one per line. Text after ` | ` is shown on the right.
- **Pedigree per pigeon:** `pedigree: 'pedigrees/name.pdf'` (or an image). Leave it empty to show the family tree from `vader`/`moeder`, or "volgt binnenkort". Every pigeon has a Pedigree button to `<page>-pedigree.html`.
- **Photo per pigeon:** `foto: 'images/name.webp'`. Leave it empty to use `images/duif.webp` (the concept photo, for now on every pigeon).
- **Video per pigeon:** `video: 'videos/name.mp4'`. Leave it empty to show "Video volgt" with a play button.
- **Automatic slider:** add `data-auto="5000"` to the `.slider` in `build.mjs` (`slider()` function). It is off by default.

## Preview

```bash
python -m http.server 5181
```

This machine reports reduced motion: add `?motion=1` to see the animations.

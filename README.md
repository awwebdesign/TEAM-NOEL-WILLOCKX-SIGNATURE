# Team Noel-Willockx · Signature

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

- **Photo per pigeon:** `foto: 'images/name.webp'`. Leave it empty to use `images/duif.webp` (the concept photo, for now on every pigeon).
- **Video per pigeon:** `video: 'videos/name.mp4'`. Leave it empty to show "Video volgt" with a play button.
- **Automatic slider:** add `data-auto="5000"` to the `.slider` in `build.mjs` (`slider()` function). It is off by default.

## Preview

```bash
python -m http.server 5181
```

This machine reports reduced motion: add `?motion=1` to see the animations.

# Team Noel-Willockx · Het Oog

Signature version of the Team Noel-Willockx concept site. The original stays untouched in `../TEAM NOEL-WILLOCKX`.

**Concept:** the pigeon's eye, the thing every fancier judges, is the signature. Every pigeon gets its own generated iris (seeded by its ring number, coloured by `oog` in `data.js`), so the eye works as its portrait.

- **Home hero:** the eye opens on load (the pupil contracts from black). It follows the cursor, dilates when you hover "Bekijk duiven te koop", and its bezel doubles as a clock (the orange dot is the real second hand). When you scroll, the camera dives into the pupil and the manifest rises out of the darkness.
- **Bloedlijnen:** pinned horizontal track on desktop. **Aanbod:** iris portraits whose pupils contract on hover. **Uitslagen:** distance ruler plus results board.
- **Every subpage** has its own eye in the header. Over ons has an annotated eye diagram and a year timeline.

## Files

| File | What |
| --- | --- |
| `_paginas/*.html` | Page content (the source). The meta line at the top sets title and description. |
| `build.mjs` | Wraps the content in the shared header, menu and footer and writes the root `*.html`. Run `node build.mjs` after editing. |
| `data.js` | Pigeons, bloodlines, news and results (demo content, unchanged from the original). |
| `oog.js` | The canvas iris renderer (`NWOog`). |
| `main.js` | Rendering of data plus motion: Lenis, GSAP ScrollTrigger, reveals, dialog, filters and form. |
| `style.css` | All styling. Tokens sit at the top of `:root`. |

## Preview

```bash
python -m http.server 5181
```

This machine reports reduced motion, so append `?motion=1` to see the animations (e.g. `http://localhost:5181/index.html?motion=1`). Visitors who ask for reduced motion get a still, complete version.

To use a real studio photo instead of the generated eye, fill in `foto` for that pigeon in `data.js`.

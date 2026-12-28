# Sachet de Placali du Roi en 3D

Le modèle 3D affiché dans le bandeau de `/placali` (vue « En 3D », `resources/js/product-3d.js`)
est construit **par script dans Blender** — rien n'est modelé à la main, tout se régénère.

| Fichier | Rôle |
|---|---|
| `build_pouch.py` | Construit le sachet (doypack 21 × 31 cm rempli de farine), ses matériaux, puis exporte le modèle, les rendus et la vidéo. |
| `tex-front.jpg` / `tex-back.jpg` | Les deux faces imprimées du sachet (1024 × 1498) : étiquette avant redressée à partir de la photo du sachet, étiquette arrière fournie par le client. |

## Régénérer

Blender 5.2 (portable suffit) :

```
blender -b --factory-startup -P resources/3d/placali/build_pouch.py -- <dossier de sortie> glb stills turntable
```

- `glb` → `placali-du-roi.glb`, à copier dans `public/models/` (≈ 1 Mo).
- `stills` → `rendu-face.png` (+ dos, profil), fond transparent. L'affiche du site
  (`public/models/placali-du-roi.webp`) est `rendu-face.png` recadré au centre d'un facteur
  1,15 (constante `ZOOM` de `product-3d.js`) puis réduit en 720 × 864 : la caméra 3D du site
  reprend exactement celle de Blender (objectif 95 mm, même position, angle de départ -22°),
  si bien que le modèle remplace l'affiche sans « saut ».
- `turntable` → `placali-du-roi-360.mp4` (1080 × 1080, 6 s, boucle parfaite).

## Changer l'étiquette

Remplacer la zone de l'étiquette dans `tex-front.jpg` / `tex-back.jpg` en gardant la mise en
page : papier blanc de x 10 % à 90 % et y 14 % à 89 % depuis le haut, étiquette de x 17 % à
83 % à partir de y 20 %, film transparent + zip au-dessus. Puis régénérer `glb` et `stills`.
Avec le fichier d'impression de l'étiquette (PDF/AI) plutôt qu'une photo, le rendu sera plus net.

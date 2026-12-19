# Lía: prompts para crear el personaje

Paso previo a los vídeos. Antes de generar cualquier clip hay que tener a Lía
fijada en unas pocas imágenes de referencia. Después se adjuntan en Higgsfield
para que todos los fotogramas salgan con la misma Lía.

Lía es rubia, tonificada y lleva top deportivo y mallas. El estilo es
ilustración semirrealista: proporciones y cara reales, acabado pintado, nada de
dibujo animado. Los prompts están en inglés porque los generadores de
imágenes lo siguen mejor.

## Orden de trabajo

1. **Imagen maestra.** Pega el prompt 1 y genera 4–8 variantes. Elige la que
   más te guste. A partir de aquí esa imagen *es* Lía.
2. **Hojas de referencia.** Usa los prompts 2, 3 y 4 en un modelo que acepte
   una imagen de referencia, y adjunta siempre la imagen maestra.
3. **Revisa la lista de comprobación** del final en cada imagen. Descarta las
   que fallen en algo, aunque sea un detalle: lo que falla aquí se repite en
   todos los vídeos.
4. **Guarda el juego final**: la imagen maestra, la hoja de giro, las
   expresiones y las poses. Esas son las imágenes que adjuntas en Higgsfield.

El prompt negativo del final va en todas las imágenes. Si el generador no
tiene campo de negativo, añádelo al final del prompt con «Avoid: » delante.

## 1. Imagen maestra (frente, cuerpo entero)

```text
Semi-realistic digital illustration of Lía, an attractive, confident Spanish female fitness coach in her late twenties, full body, standing in a confident relaxed pose facing the viewer, one hand on her hip, bright warm smile, looking at the camera. Character design: toned athletic hourglass figure with defined arms, visible toned abs and strong legs, sun-kissed light skin, bright eyes, expressive eyebrows, natural subtle makeup. Long golden blonde hair pulled into a high sporty ponytail. Outfit: fitted sky-blue (#0284c7) sports bra top with a deep scoop neckline showing cleavage, bare toned midriff, high-waisted fitted mid-grey (#5b6472) full-length leggings, white trainers. No logos, no jewellery. Art style: semi-realistic digital painting with realistic adult anatomy and proportions, realistic face with natural features, soft realistic lighting and shading, smooth polished finish, slightly stylised but not cartoon, high-end fitness brand illustration. Plain pale sky-blue background (#e0f2fe) with a soft oval floor shadow under her feet. Centered, whole body visible with margin, vertical 2:3 frame.
```

## 2. Hoja de giro (frente, perfil y espalda)

Adjunta la imagen maestra como referencia.

```text
Character turnaround sheet of the same character as in the reference image, Lía, a semi-realistic illustrated blonde female fitness coach. Three full-body views side by side at the same scale and the same height, standing relaxed with arms by her sides: front view, right side profile view facing right, back view. Exactly the same face, the same toned athletic body, the same high golden blonde ponytail, the same fitted sky-blue (#0284c7) scoop-neck sports bra top, bare midriff, high-waisted mid-grey (#5b6472) leggings and white trainers in all three views. In the back view the ponytail hangs down the centre of her back and the sports bra shows its back straps. Semi-realistic digital painting style, realistic proportions, soft realistic lighting. Plain pale sky-blue background (#e0f2fe), even spacing between the figures, no text, no labels. Horizontal 16:9 frame.
```

## 3. Expresiones

Adjunta la imagen maestra como referencia.

```text
Expression sheet of the same character as in the reference image, Lía, a semi-realistic illustrated blonde female fitness coach. Six head-and-shoulders portraits of her in a 3 by 2 grid, all facing the viewer, same face, same blonde ponytail and same sky-blue sports bra top in every portrait: 1) warm confident smile; 2) talking, mouth slightly open mid-sentence, friendly; 3) big happy open smile celebrating; 4) focused and concentrating, eyebrows slightly lowered, mouth relaxed; 5) attentive "careful!" look, eyebrows raised, small round open mouth; 6) playful wink with a smile. Semi-realistic digital painting style, realistic proportions, soft realistic lighting. Plain pale sky-blue background (#e0f2fe) behind every portrait, no text, no labels, no numbers. Square 1:1 frame.
```

## 4. Poses

Adjunta la imagen maestra como referencia. Genera cada pose por separado: así
sale mejor que todas juntas.

**4a. Saluda**

```text
The same character as in the reference image, Lía, a semi-realistic illustrated blonde female fitness coach, full body, facing the viewer, waving hello with one open hand raised at head height, the other hand on her hip, bright smile. Same face, same toned body, same high blonde ponytail, same sky-blue (#0284c7) scoop-neck sports bra top, bare midriff, mid-grey leggings and white trainers. Semi-realistic digital painting style, realistic proportions, soft realistic lighting. Plain pale sky-blue background (#e0f2fe) with a soft floor shadow. Vertical 2:3 frame, whole body visible, no text.
```

**4b. Explica**

```text
The same character as in the reference image, Lía, a semi-realistic illustrated blonde female fitness coach, full body, facing the viewer, explaining something: one hand raised near her shoulder with the index finger pointing up, the other arm relaxed, mouth slightly open as if talking, friendly confident expression. Same face, same toned body, same high blonde ponytail, same sky-blue (#0284c7) scoop-neck sports bra top, bare midriff, mid-grey leggings and white trainers. Semi-realistic digital painting style, realistic proportions, soft realistic lighting. Plain pale sky-blue background (#e0f2fe) with a soft floor shadow. Vertical 2:3 frame, whole body visible, no text.
```

**4c. Celebra**

```text
The same character as in the reference image, Lía, a semi-realistic illustrated blonde female fitness coach, full body, facing the viewer, celebrating with one fist raised above her head, big happy open smile. Same face, same toned body, same high blonde ponytail, same sky-blue (#0284c7) scoop-neck sports bra top, bare midriff, mid-grey leggings and white trainers. Semi-realistic digital painting style, realistic proportions, soft realistic lighting. Plain pale sky-blue background (#e0f2fe) with a soft floor shadow. Vertical 2:3 frame, whole body visible, no text.
```

**4d. Demostrando un ejercicio (sentadilla, de perfil)**

Sirve para comprobar que el generador mantiene a Lía cuando se mueve y que la
dibuja con buena técnica.

```text
The same character as in the reference image, Lía, a semi-realistic illustrated blonde female fitness coach, full body seen from the side, facing right, at the bottom of a bodyweight squat: feet flat on the floor about shoulder-width apart, heels down, thighs parallel to the floor, knees travelling forward over the toes, hips back, chest up, back straight and neutral, arms extended straight forward at shoulder height for balance, calm focused expression. Same face, same toned body, same high blonde ponytail, same sky-blue (#0284c7) sports bra top, bare midriff, mid-grey leggings and white trainers. Semi-realistic digital painting style, realistic proportions, soft realistic lighting. Plain pale sky-blue background (#e0f2fe) with a soft floor shadow. Square 1:1 frame, whole body visible, no text.
```

## Prompt negativo

```text
cartoon, flat vector, flat colours, mascot style, big head, big eyes, exaggerated proportions, anime, manga, chibi, Pixar style, 3D toy render, black outlines, thick outlines, sketch, watercolour, photograph, dark hair, brown hair, short hair, hair down, different face, different hairstyle, T-shirt, covered midriff, baggy clothes, shorts, different outfit, logos, brand names, text, letters, numbers, labels, watermark, extra fingers, missing fingers, fused fingers, extra limbs, extra arms, distorted hands, impossible joints, distorted body proportions, rounded back, heels lifted, knees caving in, jewellery, busy background, props
```

## Lista de comprobación de cada imagen

- [ ] Cara igual que en la imagen maestra.
- [ ] Pelo rubio en coleta alta.
- [ ] Top deportivo azul cielo con escote y la tripa al aire, sin logos.
- [ ] Mallas grises de talle alto, largas, y zapatillas blancas.
- [ ] Cuerpo tonificado y proporcionado, sin exagerar.
- [ ] Estilo semirrealista: ni dibujo animado ni foto.
- [ ] Cinco dedos en cada mano y articulaciones normales.
- [ ] Ni texto, ni letras, ni números en la imagen.
- [ ] En la sentadilla: talones apoyados, espalda recta y rodillas en la línea de los pies.

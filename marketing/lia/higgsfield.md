# Lía en Higgsfield: paquete de producción

Todo lo necesario para generar con IA en Higgsfield los vídeos de técnica de
Lía, sin rodaje. El contenido, las frases y los tiempos son los de
`guiones.md`, que sigue siendo el guion de referencia; la técnica coincide con
`app/data/tecnica-patrones.php`. Si cambias una frase, cámbiala primero en
`guiones.md`.

Los prompts para la IA van en inglés, porque los modelos lo siguen mejor. Lo
que dice Lía y el texto en pantalla, en castellano. Cada bloque de código se
pega tal cual: ya lleva dentro el personaje y el plató.

## 1. Flujo de trabajo

1. **Ten a mano las imágenes de Lía.** Están en `marketing/lia/referencias/`
   y se crearon con `prompts-personaje.md`: `lia-maestra.jpg` (la principal),
   `lia-giro.jpg` (frente, perfil y espalda), `lia-expresiones.jpg` y las
   poses `lia-saluda.jpg`, `lia-explica.jpg`, `lia-celebra.jpg` y
   `lia-sentadilla.jpg`.
2. **Adjúntalas siempre.** Lía es una ilustración semirrealista, así que no se
   entrena un Soul ID (está pensado para fotos de personas). En cada
   fotograma inicial adjunta como referencia `lia-maestra.jpg` y
   `lia-giro.jpg`, más la expresión o pose que más se parezca al clip, en un
   modelo de imagen que acepte imágenes de referencia.
3. **Graba la voz antes que la imagen.** Una sola voz de Lía para todos los
   vídeos: o la misma voz sintética siempre (mismo proveedor, misma voz, mismos
   ajustes), o el guion grabado por una sola persona. Graba cada vídeo entero
   con las frases de `guiones.md` y córtalo por clips con los tiempos de este
   documento. La voz nunca la inventa el modelo de vídeo.
4. **Genera los fotogramas iniciales.** Para cada clip, pega su «Fotograma
   inicial (EN)» con las imágenes de referencia del paso 2 adjuntas y el
   prompt negativo de la sección 2.
   Comprueba manos, barra, discos y pies antes de seguir: un fallo aquí se
   arrastra al vídeo.
5. **Anima cada clip.** Usa el fotograma como imagen inicial en el modelo
   indicado y pega su «Movimiento (EN)», más el prompt negativo. Genera 5 s si
   el clip dura 5 s o menos; si dura más, genera 8–10 s y recorta en edición.
   Varias tomas por clip y te quedas con la mejor. Si el modelo genera
   sonido (Veo 3.1 lo hace), silencia esa pista: solo vale la voz de Lía.
6. **Haz hablar a Lía.** Los clips «Lía habla a cámara» pasan por LipSync
   Studio (Kling Lipsync) con el trozo de audio de ese clip. Los clips de
   demostración no llevan lipsync: su frase va como voz en off.
7. **Monta en el editor** (CapCut o similar), en el orden y con la duración de
   cada clip. El texto en pantalla y los subtítulos se ponen aquí, en la
   edición, con la tipografía y el color de `guiones.md` (Figtree seminegrita,
   azul cielo `#0284c7`). **Nunca pidas texto a la IA**: deforma las letras.
   Las marcas de error («No:» en rojo, «Sí:» en azul) también van en edición.
8. **Revisa la técnica** con la tabla de cada vídeo y las notas de rodaje de
   `guiones.md` antes de publicar. Si un clip enseña mal el movimiento, se
   repite; no se publica «casi bien».

## 2. Bloques fijos

### Personaje (EN)

Va al principio de todo prompt de imagen. Ya está incluido en los prompts de
este documento.

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo.
```

### Plató (EN)

```text
Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame.
```

### Prompt negativo (EN)

Pégalo en el campo de negativo en todas las imágenes y vídeos. Si el modelo no
tiene campo de negativo, añade al final del prompt «Avoid: » y esta lista.

```text
distorted hands, extra fingers, missing fingers, fused fingers, extra limbs, extra arms, impossible joints, hyperextended knees, hyperextended elbows, twisted ankles, bent barbell, warped plates, mismatched plates, floating weights, equipment passing through the body, sliding feet, morphing face, changing face, changing outfit, different hair colour, text, letters, captions, subtitles, numbers, logos, brand names, watermark, blurry, low resolution, photorealistic, photograph, cartoon, flat vector, anime, chibi, big head, oversaturated, dark hair, brown hair, hair down, T-shirt, covered midriff, headband, different outfit
```

### Reglas para que la técnica salga bien

- Una acción por clip. Mejor dos clips de 5 s que uno de 10 s con dos cosas.
- Carga moderada siempre: barra olímpica con un disco igual por lado y cierres,
  mancuernas medianas. Nada de discos enormes ni barras dobladas.
- En los errores, el clip incorrecto pide el fallo «despacio y con poco peso»;
  el correcto repite la misma posición y cámara para que se puedan comparar.
- Si el modelo cambia la cara o la ropa, vuelve a generar el fotograma inicial;
  no lo corrijas en el prompt de movimiento.

## 3. Imágenes de referencia de Lía

Están en `referencias/` (junto a este documento):

| Imagen | Para qué |
|---|---|
| `lia-maestra.jpg` | La principal. Va en todos los fotogramas. |
| `lia-giro.jpg` | Frente, perfil y espalda. Va en todos los fotogramas. |
| `lia-expresiones.jpg` | Clips en los que habla a cámara o en primer plano. |
| `lia-saluda.jpg` | Saludos y despedidas. |
| `lia-explica.jpg` | Cuando señala o explica un punto. |
| `lia-celebra.jpg` | Finales y récords. |
| `lia-sentadilla.jpg` | Solo como referencia del personaje en movimiento. No sirve para la técnica: no llega a muslos paralelos y tiene un pie más adelantado que el otro. |

Si alguna vez la vuelves a generar, usa `prompts-personaje.md` y repasa su
lista de comprobación.

## 4. Vídeos

Cada clip dura 8 s como mucho y la suma de los clips da la duración del vídeo
en `guiones.md`. Los clips con «(voz en off)» no se sincronizan con la boca.

| Vídeo | Clips | Duración |
|---|---|---|
| Presentación: «Soy Lía» | 6 | 30 s |
| 1. Sentadilla | 15 | 72 s |
| 2. Bisagra de cadera | 15 | 72 s |
| 3. Zancada y una pierna | 14 | 72 s |
| 4. Puente y hip thrust | 14 | 69 s |
| 5. Press de pecho | 14 | 71 s |
| 6. Press de hombro | 14 | 68 s |
| 7. Dominada y jalón | 14 | 65 s |
| 8. Remo | 14 | 68 s |
| 9. Aperturas y cruces | 14 | 69 s |
| 10. Elevaciones y deltoides posterior | 15 | 70 s |
| 11. Curl de bíceps | 13 | 68 s |
| 12. Extensión de tríceps | 14 | 66 s |
| 13. Máquinas de pierna | 14 | 67 s |
| 14. Gemelo | 14 | 67 s |
| 15. Core | 13 | 66 s |
| 16. Agarre y trapecio | 14 | 66 s |
| 17. Movimientos de potencia | 15 | 70 s |
| 18. Cardio en máquina | 15 | 69 s |

**Total: 261 clips.**

---

### Presentación: «Soy Lía»

**Duración total:** 30 s · **Clips:** 6

**Si sale mal:** Si la cara cambia entre clips, vuelve a generar el fotograma inicial con las imágenes de referencia adjuntas y no describas rasgos nuevos en el prompt de movimiento. Si la boca no sincroniza, usa un plano más cerrado y sin manos delante de la cara.

#### Clip 0.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Hola. Soy Lía.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Lía

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up (head and shoulders) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, raising one open hand at chest height in a wave, standing in the studio set.
```

Movimiento (EN):

```text
She waves with an open hand, smiles warmly and lowers her hand while saying a short greeting. Camera: static close-up at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 0.2 · 3–8 s (5 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Entreno fuerza desde hace años y he visto casi todos los errores.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Entrenadora de fuerza

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing in front of the squat rack, hands relaxed at her sides.
```

Movimiento (EN):

```text
She talks to camera with a small open-hand gesture and a slight nod. Camera: static camera at eye level, very slow dolly in. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 0.3 · 8–12 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «No juzgo ninguno: los corrijo.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Entrenadora de fuerza

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to the flat bench, one hand resting on her hip.
```

Movimiento (EN):

```text
She finishes her sentence with a calm, confident expression and a small shrug. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 0.4 · 12–17 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «En cada vídeo te enseño un movimiento: cómo colocarte, qué tienes que notar y el fallo más típico.» (voz en off)
- **Texto en pantalla (ES, en edición):** Colocación · Ejecución · Error típico

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding one medium dumbbell vertically against her chest (goblet), feet shoulder-width apart, toes slightly out.
```

Movimiento (EN):

```text
Lía performs one smooth goblet squat: hips back and down, knees over toes, heels flat, neutral back, chest up, then stands up. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 0.5 · 17–22 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Siempre con el porqué.» (voz en off)
- **Texto en pantalla (ES, en edición):** Colocación · Ejecución · Error típico

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter rear view (45 degrees) at knee height. Lía is in a hip hinge with one knee and one hand on a flat bench, the other hand holding a medium dumbbell hanging straight below her shoulder, back flat.
```

Movimiento (EN):

```text
Lía rows the dumbbell toward her hip with the elbow close to her body, pauses, and lowers it under control. Back stays flat and still. Camera: static camera, three-quarter rear view at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 0.6 · 22–30 s (8 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Si duele, paramos. Si solo cuesta, seguimos. Técnica primero, peso después.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Técnica primero, peso después

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, raising her index finger in an 'explaining' gesture, standing in the studio set.
```

Movimiento (EN):

```text
She raises her index finger while speaking, then lowers it and finishes with a warm open smile. Camera: static camera at eye level, slow dolly in. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 1. Sentadilla

**Duración total:** 72 s · **Clips:** 15

**Si sale mal:** Si la barra atraviesa el cuello o se dobla, añade «the bar rests on the upper back below the neck, rigid and straight». Si los talones se levantan o los pies resbalan, añade «heels stay flat, feet do not move». Si las rodillas salen raras, acorta el clip a 5 s y una sola repetición.

#### Clip 1.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «La sentadilla empieza antes de bajar.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sentadilla

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing in front of the squat rack, a loaded barbell racked behind her at chest height.
```

Movimiento (EN):

```text
She says one short sentence to camera with a slight knowing smile. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.2 · 3–9 s (6 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Barra en la parte alta de la espalda, no en el cuello.» (voz en off)
- **Texto en pantalla (ES, en edición):** Pies a la anchura de los hombros

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands facing the squat rack; an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rests on the J-hooks at mid-chest height.
```

Movimiento (EN):

```text
Lía steps under the bar, sets it on her upper back below the neck, grips it just outside shoulder width, stands up to unrack it, takes two short steps back and sets her feet shoulder-width apart with toes slightly out. Camera: static camera, three-quarter front at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.3 · 9–14 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Pies a la anchura de los hombros y puntas algo abiertas.» (voz en off)
- **Texto en pantalla (ES, en edición):** Pies a la anchura de los hombros

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's feet at floor level. Lía's feet in white trainers on the black rubber floor, shoulder-width apart, toes slightly turned out.
```

Movimiento (EN):

```text
Lía shifts her weight slightly and settles both feet flat on the floor; the feet do not slide. Camera: low close-up at floor level, slow tilt up from the feet to the knees. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.4 · 14–19 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Uno: pie entero en el suelo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Pie entero apoyado

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's right foot, side view at floor level. Lía's right foot flat on the black rubber floor, heel, base of the big toe and base of the little toe in contact.
```

Movimiento (EN):

```text
As she starts to squat, the whole foot stays flat: heel, big toe base and little toe base never lift. Camera: static macro-style close-up at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.5 · 19–23 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Talón, base del dedo gordo y del meñique. Ahí tienes el equilibrio.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Pie entero apoyado

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
Lía slowly lowers into a back squat over 2 seconds: hips move back and down between her heels, knees track in the direction of her toes, heels stay flat, back stays neutral with a slight forward torso lean, down to about parallel; then she drives up, chest and hips rising together at the same rate, to full standing. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.6 · 23–28 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: baja entre los talones, con las rodillas siguiendo la dirección de las puntas.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Rodillas hacia las puntas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
Lía squats down between her heels with her knees moving outward in the direction of her toes, heels flat, neutral back, down to about parallel, then stands up. Knees stay aligned with the toes the whole time. Camera: static camera, three-quarter front at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.7 · 28–32 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Así la rodilla trabaja alineada.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Rodillas hacia las puntas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the front of Lía's knees and feet. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
During one squat, both knees track exactly over the toes on the way down and the way up. Camera: static close-up from the front at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.8 · 32–37 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: sube empujando el suelo, con pecho y cadera a la vez.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Pecho y cadera a la vez

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
Lía slowly lowers into a back squat over 2 seconds: hips move back and down between her heels, knees track in the direction of her toes, heels stay flat, back stays neutral with a slight forward torso lean, down to about parallel; then she drives up, chest and hips rising together at the same rate, to full standing. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.9 · 37–42 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Si sube primero el culo, cargas la espalda.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Pecho y cadera a la vez

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
From the bottom of the squat, Lía drives up by pushing the floor away, chest and hips rising together at the same rate, to full standing. Camera: side view at hip height, slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.10 · 42–48 s (6 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «El error más común: rodillas hacia dentro al subir.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: rodillas hacia dentro

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía squats down normally, then as she rises from the bottom both knees collapse inward toward each other (knee valgus), then she finishes standing. Slow and controlled. Camera: static camera, three-quarter front at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.11 · 48–54 s (6 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Empuja el suelo hacia fuera con los pies y baja el peso hasta que salga limpio.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: rodillas hacia las puntas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
Lía squats down and rises with her knees pushed out, tracking over her toes the whole way up, as if pushing the floor apart with her feet. Camera: static camera, three-quarter front at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.12 · 54–59 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Coge aire arriba y aprieta el abdomen. Baja en dos segundos.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire arriba · 2 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
Standing at the top, Lía takes a visible deep breath into her belly and braces her abs, then begins a slow descent. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.13 · 59–63 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Suelta el aire al pasar lo más duro.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire arriba · 2 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the squat rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on her upper back, below the neck, hands just outside shoulder width, feet shoulder-width apart, toes slightly turned out, heels flat. Rack safety bars set just below squat depth.
```

Movimiento (EN):

```text
Lía lowers slowly over 2 seconds to about parallel, then rises, exhaling through pursed lips as she passes the hardest part of the ascent. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.14 · 63–68 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «¿Empiezas? Sentadilla a un banco, sin peso o con una mancuerna en el pecho.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para empezar: sentadilla a un banco

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands in front of a flat bench holding one medium dumbbell vertically against her chest (goblet position), feet shoulder-width apart.
```

Movimiento (EN):

```text
Lía squats down until she lightly touches the bench with her glutes, without relaxing, then stands up. Heels flat, chest up, knees over toes. Camera: static camera, three-quarter front at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 1.15 · 68–72 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Técnica primero, peso después.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Para empezar: sentadilla a un banco

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding one dumbbell against her chest, standing next to a flat bench.
```

Movimiento (EN):

```text
She says a short closing sentence and smiles. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 2. Bisagra de cadera

**Duración total:** 72 s · **Clips:** 15

**Si sale mal:** Si la barra se separa de las piernas o atraviesa los muslos, añade «the bar slides down touching the front of her thighs». Si la espalda sale redonda donde no toca, refuerza «back long and neutral, no rounding». Si los discos cambian de tamaño, repite «identical plates on both sides».

#### Clip 2.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Aquí manda la cadera, no la espalda.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Bisagra de cadera

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to a loaded barbell on the floor.
```

Movimiento (EN):

```text
She says one short sentence to camera, then glances at the bar. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Barra sobre el medio del pie y pies a la anchura de la cadera.» (voz en off)
- **Texto en pantalla (ES, en edición):** Barra sobre el medio del pie

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands with an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on the floor over the middle of her feet, feet hip-width apart.
```

Movimiento (EN):

```text
Lía hinges at the hips and bends her knees to reach the bar, grips it just outside her legs, sets a long neutral back with shins touching the bar. Camera: static camera, three-quarter front at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.3 · 8–13 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Agarra justo por fuera de las piernas.» (voz en off)
- **Texto en pantalla (ES, en edición):** Barra sobre el medio del pie

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from above of Lía's feet and the bar. An olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) on the floor directly over the middle of Lía's feet, her hands gripping just outside her legs.
```

Movimiento (EN):

```text
Lía tightens her grip and pulls the slack out of the bar; the bar stays over mid-foot and does not move. Camera: static top-down close-up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.4 · 13–18 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: lleva la cadera atrás hasta notar tensión detrás de los muslos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Cadera atrás

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
Lía pushes her hips straight back over 3 seconds, knees softly bent, until she feels tension at the back of her thighs; the bar travels down along her thighs to just below the knees; back stays long. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.5 · 18–22 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Ahí están trabajando glúteo y femoral.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Cadera atrás

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
Lía performs a slow Romanian deadlift: she pushes her hips straight back over 3 seconds, knees stay softly bent, the bar slides down touching her thighs to just below the knees, back stays long and neutral, neck in line with the spine; then she drives her hips forward to stand tall without leaning back. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.6 · 22–27 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Dos: espalda larga y barra pegada a las piernas.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Barra pegada a las piernas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's thighs and the bar. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
During one Romanian deadlift, the bar stays in contact with her thighs all the way down and up. Camera: static side close-up at thigh height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.7 · 27–32 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Cuanto más lejos va la barra, más tira de tu zona lumbar.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Barra pegada a las piernas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
Lía performs a slow Romanian deadlift: she pushes her hips straight back over 3 seconds, knees stay softly bent, the bar slides down touching her thighs to just below the knees, back stays long and neutral, neck in line with the spine; then she drives her hips forward to stand tall without leaning back. Camera: side view at hip height, slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.8 · 32–37 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: empuja el suelo y lleva la cadera hacia la barra.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Empuja el suelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía is at the bottom of a Romanian deadlift, hips back, holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length just below her knees with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
From the bottom, Lía pushes the floor away and drives her hips forward toward the bar, finishing tall and straight with glutes squeezed, without leaning back. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.9 · 37–42 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Arriba, de pie y recta, sin echarte hacia atrás.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Empuja el suelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
Lía performs a slow Romanian deadlift: she pushes her hips straight back over 3 seconds, knees stay softly bent, the bar slides down touching her thighs to just below the knees, back stays long and neutral, neck in line with the spine; then she drives her hips forward to stand tall without leaning back. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.10 · 42–48 s (6 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «El error típico: redondear la espalda baja para llegar más abajo.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: espalda redonda

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía hinges too far down: past her natural range her lower back visibly rounds as the bar goes toward her shins, then she slowly stands back up. Slow and controlled. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.11 · 48–53 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Baja solo hasta donde la espalda siga larga. Ese es tu recorrido.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: baja hasta donde siga larga

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
Lía hinges only until her back starts to want to round, stopping just below the knees with a long neutral back, then stands up. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.12 · 53–58 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Coge aire y aprieta el abdomen antes de cada repetición.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire antes de cada repetición · 3 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
Standing tall, Lía takes a deep breath into her belly and braces her abs before the repetition. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.13 · 58–62 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Suéltalo arriba. En el rumano, baja en tres segundos.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire antes de cada repetición · 3 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) at arm's length in front of her thighs with an overhand grip just outside her legs, feet hip-width apart, knees softly bent, shoulders back, neutral spine.
```

Movimiento (EN):

```text
Lía lowers in a slow 3-second hip hinge, then stands up and exhales at the top. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.14 · 62–67 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Para aprender, un palo en la espalda: cabeza, espalda alta y sacro siempre tocándolo.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para aprender: bisagra con palo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet hip-width apart holding a long wooden broomstick vertically along her back, touching the back of her head, her upper back and her sacrum.
```

Movimiento (EN):

```text
Lía performs a slow hip hinge: hips move back, knees softly bent, the stick keeps touching her head, upper back and sacrum the whole time, then she stands up. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 2.15 · 67–72 s (5 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Primero el palo, luego la barra.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Para aprender: bisagra con palo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a wooden broomstick upright beside her.
```

Movimiento (EN):

```text
She says a short closing sentence and taps the stick lightly on the floor. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 3. Zancada y una pierna

**Duración total:** 72 s · **Clips:** 14

**Si sale mal:** Si las mancuernas se funden con las piernas o los pies resbalan, pide «feet stay planted on the floor, dumbbells hang at her sides». Si el paso sale raro, genera bajar y subir en clips separados de 5 s.

#### Clip 3.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Aquí cada pierna trabaja sola.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Zancada y una pierna

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a pair of medium dumbbells at her sides.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Pies a la anchura de la cadera, como en dos vías de tren.» (voz en off)
- **Texto en pantalla (ES, en edición):** Pies a la anchura de la cadera

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a pair of identical medium hex dumbbells at her sides, feet hip-width apart, neutral spine, eyes forward.
```

Movimiento (EN):

```text
Lía stands still with feet hip-width apart, like two parallel rail tracks, then shifts her weight calmly. Camera: static camera, three-quarter front at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.3 · 8–13 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Así no pierdes el equilibrio al dar el paso.» (voz en off)
- **Texto en pantalla (ES, en edición):** Pies a la anchura de la cadera

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Top-down view of Lía's feet. Lía's feet hip-width apart on the black rubber floor, parallel, toes forward.
```

Movimiento (EN):

```text
Lía takes one long step forward keeping the feet on two separate parallel lines. Camera: static top-down camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.4 · 13–18 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: paso largo y baja en vertical, con la rodilla de atrás hacia el suelo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Baja en vertical

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a pair of identical medium hex dumbbells at her sides, feet hip-width apart, neutral spine, eyes forward.
```

Movimiento (EN):

```text
Lía takes a long step forward and lowers straight down vertically, her back knee moving toward the floor until it almost touches, torso upright, then pushes back up through the front foot and returns to standing. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.5 · 18–23 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Así no te vas hacia delante.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Baja en vertical

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a pair of identical medium hex dumbbells at her sides, feet hip-width apart, neutral spine, eyes forward.
```

Movimiento (EN):

```text
Lía performs another forward lunge with a vertical descent, torso upright, back knee hovering just above the floor. Camera: side view at hip height, slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.6 · 23–29 s (6 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Dos: el peso en el pie de delante, en el pie entero.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Peso en el pie de delante

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's front foot. Lía in the bottom of a lunge, front foot flat on the floor.
```

Movimiento (EN):

```text
Lía rises from the lunge pushing through the whole front foot; heel and toes stay flat. Camera: static close-up at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.7 · 29–34 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Esa pierna es la que trabaja; la de atrás solo equilibra.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Peso en el pie de delante

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a pair of identical medium hex dumbbells at her sides, feet hip-width apart, neutral spine, eyes forward.
```

Movimiento (EN):

```text
Lía lunges with most of her weight on the front leg, the back leg only balancing, then pushes back up through the front foot. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.8 · 34–39 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: rodilla de delante alineada con el pie.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Rodilla en la línea del pie

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a pair of identical medium hex dumbbells at her sides, feet hip-width apart, neutral spine, eyes forward.
```

Movimiento (EN):

```text
Lía lunges forward; her front knee stays aligned with her front foot, travelling slightly past the toes but never caving inward, then she returns. Camera: static camera, three-quarter front at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.9 · 39–44 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Puede pasar la punta; lo importante es que no se meta hacia dentro.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Rodilla en la línea del pie

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the front of Lía's front knee and foot. Lía in the bottom of a lunge.
```

Movimiento (EN):

```text
During the lunge, the front knee stays in line with the second toe, not moving inward. Camera: static front close-up at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.10 · 44–50 s (6 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «El fallo más común: pisar en una sola línea, como en una cuerda floja. Te tambaleas.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: pies en una línea

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body front view at knee height. Lía stands tall holding a pair of identical medium hex dumbbells at her sides, feet hip-width apart, neutral spine, eyes forward.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía steps forward placing her front foot directly in line with her back foot, as on a tightrope, and visibly wobbles side to side as she lowers, then recovers. Slow and controlled. Camera: static front camera at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.11 · 50–56 s (6 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Separa los pies a lo ancho y se acaba.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: dos vías de tren

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body front view at knee height. Lía stands tall holding a pair of identical medium hex dumbbells at her sides, feet hip-width apart, neutral spine, eyes forward.
```

Movimiento (EN):

```text
Lía steps forward keeping her feet hip-width apart on two parallel lines and lowers steadily without wobbling. Camera: static front camera at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.12 · 56–63 s (7 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Coge aire al bajar y suéltalo al subir. Bajando, dos segundos. Sin rebotar abajo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 s bajando · sin rebote

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a pair of identical medium hex dumbbells at her sides, feet hip-width apart, neutral spine, eyes forward.
```

Movimiento (EN):

```text
Lía lowers into a lunge over 2 seconds, inhaling, without bouncing at the bottom, then rises exhaling. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.13 · 63–68 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Sin material: zancada hacia atrás, con una mano en la pared. Es más estable.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin material: zancada atrás con apoyo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands without weights next to the grey wall, one hand lightly on the wall, feet hip-width apart.
```

Movimiento (EN):

```text
Lía steps backward into a reverse lunge, lowering the back knee toward the floor, then steps forward to standing, hand lightly on the wall for balance. Camera: static camera, three-quarter front at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 3.14 · 68–72 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Técnica primero, peso después.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sin material: zancada atrás con apoyo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to the wall without weights.
```

Movimiento (EN):

```text
She says a short closing sentence calmly. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 4. Puente y hip thrust

**Duración total:** 69 s · **Clips:** 14

**Si sale mal:** Si la barra atraviesa la cadera o el banco se mueve, añade «the padded bar rests on top of her hips, the bench stays fixed». Si la cabeza mira al techo en el clip correcto, repite «chin tucked, eyes forward».

#### Clip 4.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Hip thrust: que trabaje el glúteo.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Hip thrust

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot at seated eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on the floor with her upper back against a flat bench.
```

Movimiento (EN):

```text
She says one short sentence to camera with a small smile. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Borde de los omóplatos en el banco y barra sobre la cadera, con almohadilla.» (voz en off)
- **Texto en pantalla (ES, en edición):** Omóplatos en el banco

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía sits on the floor next to a flat bench, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with a thick foam pad lying over her legs.
```

Movimiento (EN):

```text
Lía rolls the padded barbell up her legs to her hip crease, sets the lower edge of her shoulder blades on the bench and places her feet hip-width apart. Camera: static camera, three-quarter front at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.3 · 8–13 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Pies a la anchura de la cadera.» (voz en off)
- **Texto en pantalla (ES, en edición):** Omóplatos en el banco

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from above of Lía's hips. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
Lía adjusts the foam pad so it sits centred over her hips; the bar stays still. Camera: static close-up, slightly high angle. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.4 · 13–18 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: arriba, las tibias verticales.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Tibias verticales arriba

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
Lía drives through her whole feet and lifts her hips until her torso and thighs form one straight line, shins vertical at the top, chin tucked and eyes looking forward, ribs down; she holds the top for one second squeezing her glutes, then lowers her hips in 2 seconds; upper back pivots on the bench, feet stay planted. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.5 · 18–22 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Si los pies están muy lejos, trabaja más el femoral; muy cerca, el cuádriceps.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Tibias verticales arriba

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's lower legs. Lía is at the top of a hip thrust above the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
At the top of the hip thrust, Lía's shins are vertical; she holds still. Camera: static side close-up at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.6 · 22–27 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Dos: barbilla recogida y mirada al frente, no al techo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Mirada al frente

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's head and torso. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
As Lía lifts her hips, her chin stays tucked and her eyes look forward, ribs stay down. Camera: static side close-up at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.7 · 27–32 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Así las costillas bajan y la espalda no se arquea.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Mirada al frente

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
Lía drives through her whole feet and lifts her hips until her torso and thighs form one straight line, shins vertical at the top, chin tucked and eyes looking forward, ribs down; she holds the top for one second squeezing her glutes, then lowers her hips in 2 seconds; upper back pivots on the bench, feet stay planted. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.8 · 32–37 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: empuja con todo el pie y sube hasta que tronco y muslos formen una línea.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Tronco y muslos en línea

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
Lía drives through her whole feet and lifts her hips until her torso and thighs form one straight line, shins vertical at the top, chin tucked and eyes looking forward, ribs down; she holds the top for one second squeezing her glutes, then lowers her hips in 2 seconds; upper back pivots on the bench, feet stay planted. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.9 · 37–42 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Aprieta el glúteo un segundo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Tronco y muslos en línea

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
Lía lifts to the top until torso and thighs form a straight line and pauses one second squeezing her glutes. Camera: side view at hip height, slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.10 · 42–48 s (6 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «El error típico: pasarse arriba arqueando la espalda. Lo notas en los riñones, no en el glúteo.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: espalda arqueada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía lifts her hips and keeps going past the straight line, arching her lower back and tilting her head back to look at the ceiling, then lowers. Slow and controlled. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.11 · 48–53 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Para en la línea, costillas abajo.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: para en la línea

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
Lía lifts her hips and stops exactly when torso and thighs form a straight line, chin tucked, eyes forward, ribs down, then lowers. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.12 · 53–60 s (7 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Suelta el aire al subir, pausa de un segundo arriba y baja en dos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 s arriba · 2 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on the black rubber floor with the lower edge of her shoulder blades against the long side of a flat bench, knees bent, feet flat hip-width apart, an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rolled over her hip crease with a thick foam pad around the bar, hands holding the bar on both sides.
```

Movimiento (EN):

```text
Lía exhales as she lifts her hips, holds one second at the top, then lowers in 2 seconds. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.13 · 60–65 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Sin banco ni barra: puente de glúteo en el suelo. Cuando sea fácil, a una pierna.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin material: puente de glúteo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía lies on her back on a black mat, knees bent, feet flat hip-width apart, arms on the floor at her sides.
```

Movimiento (EN):

```text
Lía performs a glute bridge lifting her hips into a straight line from shoulders to knees, then lowers; on the second rep she extends one leg and bridges on a single leg. Camera: static camera, three-quarter front at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 4.14 · 65–69 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Eso es.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sin material: puente de glúteo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot at seated eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on a black exercise mat.
```

Movimiento (EN):

```text
She says a very short closing sentence with a nod. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 5. Press de pecho

**Duración total:** 71 s · **Clips:** 14

**Si sale mal:** Si la barra se dobla, atraviesa el pecho o los soportes, añade «rigid straight barbell, solid contact». Si las manos salen mal en la barra, pide un plano más abierto o genera solo la bajada. Si los pies se levantan, «feet flat on the floor».

#### Clip 5.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Press de banca: hombros seguros, pecho trabajando.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Press de pecho

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on the end of a flat bench.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Ojos debajo de la barra.» (voz en off)
- **Texto en pantalla (ES, en edición):** Omóplatos juntos y abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter view from behind her head at bench height. Lía sits on a flat bench in front of an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights; safety arms at chest height.
```

Movimiento (EN):

```text
Lía lies down with her eyes under the bar, pulls her shoulder blades together and down, and plants her feet flat on the floor. Camera: static camera, three-quarter view from behind her head. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.3 · 8–12 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Junta los omóplatos, llévalos hacia abajo y planta los pies en el suelo.» (voz en off)
- **Texto en pantalla (ES, en edición):** Omóplatos juntos y abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's feet beside the bench. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Lía presses her feet into the floor; they stay flat and still. Camera: static close-up at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.4 · 12–17 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Uno: agarre algo más ancho que los hombros, muñeca recta encima del codo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Muñeca sobre el codo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's hands and forearms on the bar. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Lía grips the bar with thumbs wrapped, wrists straight above elbows, and unracks it with straight arms. Camera: static close-up from the side at bar height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.5 · 17–22 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Así el peso pasa en línea por el antebrazo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Muñeca sobre el codo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter view from behind her head at bench height. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Lía lowers the bar in 2 seconds to her lower chest with elbows tucked at a moderate angle (about 45 degrees from her torso, not flared out), touches lightly without bouncing, then presses up and slightly back until the bar is over her shoulders with straight arms; shoulder blades stay pinned, feet stay flat, buttocks stay on the bench. Camera: static camera, three-quarter view from behind her head. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.6 · 22–28 s (6 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Dos: baja la barra a la parte baja del pecho, con los codos algo cerrados, no en cruz.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Codos algo cerrados

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter view from behind her head at bench height. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Lía lowers the bar in 2 seconds to her lower chest with elbows tucked at a moderate angle (about 45 degrees from her torso, not flared out), touches lightly without bouncing, then presses up and slightly back until the bar is over her shoulders with straight arms; shoulder blades stay pinned, feet stay flat, buttocks stay on the bench. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.7 · 28–33 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Así el hombro no sufre.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Codos algo cerrados

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Top-down view of Lía on the bench. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Seen from above, Lía lowers the bar to her lower chest with her elbows at about 45 degrees from her torso, not flared out like a T, then presses up. Camera: static overhead camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.8 · 33–38 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: empuja el suelo con los pies y la barra hacia encima de los hombros.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Empuja el suelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Lía lowers the bar in 2 seconds to her lower chest with elbows tucked at a moderate angle (about 45 degrees from her torso, not flared out), touches lightly without bouncing, then presses up and slightly back until the bar is over her shoulders with straight arms; shoulder blades stay pinned, feet stay flat, buttocks stay on the bench. Camera: static side camera at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.9 · 38–43 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Omóplatos quietos todo el rato.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Empuja el suelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Lía presses the bar from her lower chest up and slightly back to over her shoulders, feet driving into the floor, shoulder blades pinned. Camera: side view at bench height, slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.10 · 43–49 s (6 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «El fallo más visto: abrir los codos en cruz y rebotar la barra en el pecho.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: codos en cruz y rebote

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Top-down view of Lía on the bench. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía flares her elbows straight out to the sides like a T and lets the bar drop fast and bounce off her chest before pressing up. Light load, controlled demonstration. Camera: static overhead camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.11 · 49–54 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Ciérralos un poco, toca suave y empuja.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: codos algo cerrados, toque suave

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Top-down view of Lía on the bench. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
Lía lowers the bar with elbows slightly tucked, touches her lower chest softly without bouncing and presses up. Camera: static overhead camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.12 · 54–61 s (7 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Coge aire arriba, baja en dos segundos y suéltalo al empujar.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire arriba · 2 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía lies on a flat bench under an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) racked on the bench uprights, eyes directly under the bar, shoulder blades pulled together and down, small natural arch, feet flat on the floor, hands slightly wider than shoulder width with thumbs wrapped around the bar, wrists straight above elbows. Safety arms set at chest height.
```

Movimiento (EN):

```text
With arms straight, Lía takes a breath, lowers the bar in 2 seconds to her lower chest, then exhales as she presses up. Camera: static side camera at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.13 · 61–66 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «¿Empiezas, o no tienes banco? Flexiones con las manos en un banco o en la pared. Cuerpo en línea.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para empezar: flexiones inclinadas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía is in a push-up position with her hands on the edge of a sturdy flat bench, arms straight, body in one line from head to heels.
```

Movimiento (EN):

```text
Lía performs incline push-ups: she lowers her chest to the bench edge with elbows slightly tucked and body straight, then pushes back up. Camera: static camera, three-quarter front at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 5.14 · 66–71 s (5 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Sin prisa.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Para empezar: flexiones inclinadas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to a flat bench.
```

Movimiento (EN):

```text
She says a short closing sentence calmly. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 6. Press de hombro

**Duración total:** 68 s · **Clips:** 14

**Si sale mal:** Si la barra atraviesa la cara o la cabeza, añade «the bar travels just in front of her face, her chin moves back to let it pass». Si los brazos se doblan raro arriba, genera solo la subida en 5 s.

#### Clip 6.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Hombro: firme de pies a cabeza.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Press de hombro

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing in front of the squat rack with a barbell racked at chest height.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Barra apoyada arriba del pecho, manos justo por fuera de los hombros y antebrazos verticales.» (voz en off)
- **Texto en pantalla (ES, en edición):** Antebrazos verticales

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands facing the rack; an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) rests on the J-hooks at chest height.
```

Movimiento (EN):

```text
Lía grips the bar just outside shoulder width, sets it on her upper chest with forearms vertical, unracks it and steps back one short step with feet hip-width apart. Camera: static camera, three-quarter front at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.3 · 8–13 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Pies a la anchura de la cadera.» (voz en off)
- **Texto en pantalla (ES, en edición):** Antebrazos verticales

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the front of Lía's hands and forearms. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Lía holds the bar in the front rack, forearms vertical, wrists stacked over elbows; she stays still and breathes. Camera: static close-up at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.4 · 13–18 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: aprieta glúteos y abdomen antes de empujar.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Glúteos y abdomen firmes

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Lía visibly squeezes her glutes and braces her abs, standing tall, before pressing. Camera: static side camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.5 · 18–22 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Si el tronco está firme, la fuerza va a la barra.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Glúteos y abdomen firmes

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Lía presses the barbell straight up: she pulls her chin back to let the bar pass her face in a vertical line, and once the bar passes her forehead she moves her head forward under it, finishing with arms locked overhead, bar over mid-foot and biceps next to her ears; then she lowers it under control back to her upper chest. Torso stays upright, ribs down, no backward lean. Camera: static side camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.6 · 22–27 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Dos: aparta la cara, no la barra.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Aparta la cara

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's head and the bar. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
As Lía presses, she pulls her chin back so the bar passes straight up in front of her face, then her head moves forward under the bar. Camera: static side close-up at head height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.7 · 27–32 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Barbilla atrás y la barra sube recta. El camino recto es el más corto.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Aparta la cara

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Lía presses the barbell straight up: she pulls her chin back to let the bar pass her face in a vertical line, and once the bar passes her forehead she moves her head forward under it, finishing with arms locked overhead, bar over mid-foot and biceps next to her ears; then she lowers it under control back to her upper chest. Torso stays upright, ribs down, no backward lean. Camera: static side camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.8 · 32–37 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: cuando pase la frente, mete la cabeza debajo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Cabeza debajo de la barra

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Lía presses the barbell straight up: she pulls her chin back to let the bar pass her face in a vertical line, and once the bar passes her forehead she moves her head forward under it, finishing with arms locked overhead, bar over mid-foot and biceps next to her ears; then she lowers it under control back to her upper chest. Torso stays upright, ribs down, no backward lean. Camera: static side camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.9 · 37–42 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Arriba, barra encima del medio del pie y bíceps junto a las orejas.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Cabeza debajo de la barra

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the rack holding overhead with locked arms an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Lía holds the barbell overhead with arms locked, bar over mid-foot, biceps next to her ears, head through, then lowers it to her chest. Camera: side view at shoulder height, slow crane up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.10 · 42–47 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error típico: echarte hacia atrás y arquear la espalda para sacar la barra.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: espalda arqueada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía leans her torso back and arches her lower back strongly to push the bar up, then lowers it. Slow and controlled. Camera: static side camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.11 · 47–52 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Glúteo apretado, costillas abajo y quita peso.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: costillas abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Lía squeezes her glutes, keeps her ribs down and her torso vertical, and presses the bar straight up without leaning back. Camera: static side camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.12 · 52–59 s (7 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Coge aire antes de empujar y suéltalo arriba. Baja controlando, sin dejar caer la barra.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire antes de empujar

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall in front of the rack holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in the front rack: bar resting on top of her upper chest near the collarbones, hands just outside shoulder width, forearms vertical, feet hip-width apart, glutes and abs tight.
```

Movimiento (EN):

```text
Lía takes a breath, presses the bar overhead, exhales at the top and lowers it under control to her upper chest. Camera: static side camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.13 · 59–64 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Para empezar, sentada con respaldo y mancuernas. Sin material, flexión en pica, con la cadera alta.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para empezar: sentada con mancuernas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía sits on an upright bench with a backrest holding a pair of light dumbbells at shoulder height, palms forward.
```

Movimiento (EN):

```text
Lía presses both dumbbells overhead until her arms are straight, then lowers them to shoulder height; then the shot continues with Lía in a pike push-up, hips high, lowering her head toward the floor between her hands and pushing back up. Camera: static camera, three-quarter front at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 6.14 · 64–68 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Sin prisa.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Para empezar: sentada con mancuernas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on an upright bench with light dumbbells resting on her thighs.
```

Movimiento (EN):

```text
She says a very short closing sentence with a smile. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 7. Dominada y jalón

**Duración total:** 65 s · **Clips:** 14

**Si sale mal:** Si las manos atraviesan la barra o los dedos salen deformes, añade «hands wrapped firmly around the bar, five fingers each». Si el cuerpo flota, pide «real body weight, gravity». Si cuesta la repetición completa, genera subida y bajada en clips separados.

#### Clip 7.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Dominadas: primero los hombros, luego los brazos.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Dominada y jalón

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, hanging relaxed from a pull-up bar with both hands.
```

Movimiento (EN):

```text
She hangs from the bar and says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Agarre algo más ancho que los hombros.» (voz en off)
- **Texto en pantalla (ES, en edición):** Brazos estirados al empezar

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands on a plyo box under a pull-up bar mounted on the rack.
```

Movimiento (EN):

```text
Lía grips the bar slightly wider than shoulder width, steps off the box and settles into a still dead hang with straight arms and still legs. Camera: static camera, three-quarter front at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.3 · 8–12 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Empieza colgada, con los brazos estirados y las piernas quietas.» (voz en off)
- **Texto en pantalla (ES, en edición):** Brazos estirados al empezar

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter rear view (45 degrees) at shoulder height. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Lía hangs still with straight arms and legs together, breathing calmly. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.4 · 12–17 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: antes de doblar los codos, baja los hombros, lejos de las orejas.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Hombros abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter rear view (45 degrees) at shoulder height. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Without bending her elbows, Lía pulls her shoulders down away from her ears (scapular depression), holds one second, then relaxes back to the hang. Camera: static camera, three-quarter rear view at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.5 · 17–21 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Así arrancas con la espalda.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Hombros abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from behind of Lía's shoulder blades. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Lía's shoulder blades move down and slightly together as she starts the pull. Camera: static close-up from behind at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.6 · 21–26 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: lleva los codos hacia los bolsillos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Codos a los bolsillos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter rear view (45 degrees) at shoulder height. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Lía first pulls her shoulders down away from her ears without bending her elbows, then pulls her elbows down toward her back pockets, bringing her upper chest toward the bar until her chin clears it, then lowers herself in 2 to 3 seconds to a full dead hang with straight arms. Legs stay still, no swinging, no kipping. Camera: static camera, three-quarter rear view at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.7 · 26–30 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Pensar en codos, y no en manos, hace que tire el dorsal.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Codos a los bolsillos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from behind of Lía's elbows and back. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
As Lía pulls up, her elbows drive down toward her back pockets. Camera: static close-up from behind. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.8 · 30–35 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: sube el pecho hacia la barra y baja entera, hasta estirar los brazos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Recorrido completo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at chest height. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Lía first pulls her shoulders down away from her ears without bending her elbows, then pulls her elbows down toward her back pockets, bringing her upper chest toward the bar until her chin clears it, then lowers herself in 2 to 3 seconds to a full dead hang with straight arms. Legs stay still, no swinging, no kipping. Camera: static side camera at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.9 · 35–39 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Recorrido completo, cada repetición.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Recorrido completo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at chest height. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Lía lowers slowly from the top to a full dead hang with completely straight arms. Camera: static side camera at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.10 · 39–44 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error típico: balancearte y hacer medias repeticiones. En el jalón, echarte atrás para mover más peso.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: balanceo y medio recorrido

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at chest height. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía swings her legs and body back and forth and performs short half repetitions, never reaching straight arms at the bottom. Controlled demonstration. Camera: static side camera at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.11 · 44–49 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tronco quieto y menos carga.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: tronco quieto, recorrido completo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at chest height. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Lía performs a strict pull-up with a still body, from straight arms to chin over the bar and back to straight arms. Camera: static side camera at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.12 · 49–56 s (7 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Suelta el aire al subir y cógelo al bajar. Bajada de dos o tres segundos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2–3 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at chest height. Lía hangs from a straight pull-up bar mounted on the rack, overhand grip slightly wider than her shoulders, arms fully straight, legs straight and still together, feet off the floor, a plyo box nearby.
```

Movimiento (EN):

```text
Lía pulls up exhaling, then inhales as she lowers in a slow 3-second descent to straight arms. Camera: static side camera at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.13 · 56–61 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «¿Aún no sale ninguna? Goma elástica o negativas: sube con un salto y baja en cinco segundos.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para empezar: goma o negativas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands on a plyo box under the pull-up bar, a thick resistance band looped over the bar.
```

Movimiento (EN):

```text
Lía jumps up to bring her chin over the bar, then lowers herself very slowly over about five seconds to straight arms and steps back onto the box. Camera: static camera, three-quarter front at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 7.14 · 61–65 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Eso es.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Para empezar: goma o negativas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to the pull-up bar, one hand on the rack upright.
```

Movimiento (EN):

```text
She says a short closing sentence with an encouraging nod. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 8. Remo

**Duración total:** 68 s · **Clips:** 14

**Si sale mal:** Si la barra atraviesa las piernas o el torso cambia de ángulo en el clip correcto, añade «torso angle fixed at about 45 degrees, the bar travels in front of the legs». Si salen discos distintos, repite «identical plates».

#### Clip 8.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Remo: que lo note la espalda.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Remo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a loaded barbell in front of her thighs.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Con barra: bisagra de cadera, rodillas algo dobladas y tronco inclinado, más o menos a cuarenta y cinco grados.» (voz en off)
- **Texto en pantalla (ES, en edición):** Tronco a unos 45°

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) in front of her thighs.
```

Movimiento (EN):

```text
Lía hinges at the hips, knees softly bent, until her torso is inclined about 45 degrees with a long back, arms hanging straight. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.3 · 8–12 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** (sigue la frase del clip anterior)
- **Texto en pantalla (ES, en edición):** Tronco a unos 45°

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Lía holds the 45-degree hinge still, breathing, back neutral. Camera: slow dolly in, side view at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.4 · 12–17 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: espalda larga y tronco quieto.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Tronco quieto

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Lía rows the barbell toward her belly button keeping elbows close to her body, squeezes her shoulder blades together for one second at the top, then lowers the bar under control until her arms are straight. Her torso angle stays fixed at about 45 degrees throughout, no jerking or standing up. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.5 · 17–21 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Si el tronco sube con cada tirón, el que trabaja es el impulso.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Tronco quieto

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Lía rows the barbell toward her belly button keeping elbows close to her body, squeezes her shoulder blades together for one second at the top, then lowers the bar under control until her arms are straight. Her torso angle stays fixed at about 45 degrees throughout, no jerking or standing up. Camera: side view at hip height, slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.6 · 21–26 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: tira hacia el ombligo, con los codos cerca del cuerpo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Barra al ombligo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Lía rows the barbell toward her belly button keeping elbows close to her body, squeezes her shoulder blades together for one second at the top, then lowers the bar under control until her arms are straight. Her torso angle stays fixed at about 45 degrees throughout, no jerking or standing up. Camera: static camera, three-quarter front at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.7 · 26–31 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Así trabaja el dorsal además de la espalda alta.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Barra al ombligo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's elbow and torso. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
As Lía rows, her elbow brushes past her side and the bar reaches her belly button. Camera: static close-up at waist height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.8 · 31–36 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: arriba, junta los omóplatos un segundo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Junta los omóplatos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter rear view (45 degrees) at shoulder height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Lía rows the bar to her belly button and squeezes her shoulder blades together for one second. Camera: static camera, three-quarter rear view at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.9 · 36–40 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Luego baja controlando hasta estirar los brazos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Junta los omóplatos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter rear view (45 degrees) at shoulder height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Lía lowers the bar under control until her arms are straight. Camera: static camera, three-quarter rear view. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.10 · 40–45 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error más común: cargar demasiado y remar con todo el cuerpo.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: remar con todo el cuerpo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía jerks the bar up using her whole body: her torso swings up toward standing on every pull and drops back down. Controlled demonstration. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.11 · 45–50 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Baja el peso hasta que el tronco no se mueva.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: tronco fijo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Lía rows the barbell toward her belly button keeping elbows close to her body, squeezes her shoulder blades together for one second at the top, then lowers the bar under control until her arms are straight. Her torso angle stays fixed at about 45 degrees throughout, no jerking or standing up. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.12 · 50–58 s (8 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Suelta el aire al tirar y cógelo al bajar. Con barra pesada, abdomen apretado todo el rato.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire fuera al tirar

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands in a hip hinge holding an Olympic barbell loaded with one identical medium plate and a collar on each side (moderate load) with an overhand grip just outside her knees, knees softly bent, torso inclined about 45 degrees, back long and neutral, arms hanging straight.
```

Movimiento (EN):

```text
Lía exhales as she rows the bar to her belly button and inhales as she lowers it, abs braced, torso still. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.13 · 58–63 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Para empezar, remo a una mano apoyada en un banco. Sin material, una goma atada a algo firme.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para empezar: remo a una mano

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía has her left knee and left hand on a flat bench, back flat, holding a medium dumbbell in her right hand hanging below her shoulder.
```

Movimiento (EN):

```text
Lía rows the dumbbell toward her hip with her elbow close to her body, then lowers it under control. Back stays flat. Camera: static camera, three-quarter front at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 8.14 · 63–68 s (5 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Espalda primero, brazos después.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Para empezar: remo a una mano

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to a flat bench, holding a resistance band.
```

Movimiento (EN):

```text
She says a short closing sentence calmly. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 9. Aperturas y cruces

**Duración total:** 69 s · **Clips:** 14

**Si sale mal:** Si las mancuernas se funden entre sí o con las manos, añade «two separate dumbbells, they never touch». Si el codo se dobla en el clip correcto, repite «the slight elbow bend stays exactly the same».

#### Clip 9.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Aperturas: un abrazo, no un press.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Aperturas y cruces

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a pair of light dumbbells at her sides.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tumbada en el banco, omóplatos juntos y mancuernas arriba con las palmas enfrentadas.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos un poco doblados

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter view from behind her head at bench height. Lía sits on the end of a flat bench with a pair of light dumbbells resting on her thighs.
```

Movimiento (EN):

```text
Lía lies back on the bench and presses the dumbbells up over her chest, palms facing each other, elbows slightly bent, shoulder blades pulled together. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.3 · 8–12 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Codos un poco doblados.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos un poco doblados

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's arms over her chest. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
Lía holds the dumbbells over her chest, palms facing, elbows softly bent; she stays still. Camera: static close-up, slight slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.4 · 12–17 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Uno: ese ángulo del codo no cambia en toda la repetición.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Codo fijo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's elbow. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
During one fly, the angle of Lía's elbow stays exactly the same from top to bottom. Camera: static side close-up at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.5 · 17–22 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Si se dobla y se estira, se convierte en un press.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Codo fijo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
Lía performs a dumbbell fly: keeping the same slight elbow bend the whole time, she opens her arms in a wide arc over 2 to 3 seconds until her elbows are level with her torso and her chest is stretched, then closes them in the same arc as if hugging a large barrel, stopping just before the dumbbells touch. Camera: static side camera at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.6 · 22–28 s (6 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Dos: abre en arco hasta notar estiramiento en el pecho, con los codos a la altura del cuerpo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Codos a la altura del cuerpo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter view from behind her head at bench height. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
Lía performs a dumbbell fly: keeping the same slight elbow bend the whole time, she opens her arms in a wide arc over 2 to 3 seconds until her elbows are level with her torso and her chest is stretched, then closes them in the same arc as if hugging a large barrel, stopping just before the dumbbells touch. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.7 · 28–33 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Más abajo carga el hombro.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Codos a la altura del cuerpo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter view from behind her head at bench height. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
Lía opens her arms in a wide arc and stops with her elbows level with her torso, chest stretched, then holds briefly. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.8 · 33–38 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: cierra como si abrazaras un barril y aprieta el pecho arriba, sin chocar las mancuernas.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Cierra y aprieta

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
From the open position, Lía closes her arms in a wide arc as if hugging a large barrel, squeezes her chest at the top and stops just before the dumbbells touch. Camera: static camera, three-quarter front at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.9 · 38–42 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** (sigue la frase del clip anterior)
- **Texto en pantalla (ES, en edición):** 3 · Cierra y aprieta

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's chest and hands at the top of the fly. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
Lía squeezes her chest at the top with the dumbbells close but not touching and holds one second. Camera: static close-up, slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.10 · 42–47 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error típico: demasiado peso, así que los codos se doblan y bajas de más.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: codos que se doblan

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía lies on a flat bench holding a pair of heavier dumbbells straight above her chest with palms facing each other, elbows sheavierly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía lets her elbows bend a lot as she opens, dropping the dumbbells too low below her torso, then pushes them up like a press. Controlled demonstration. Camera: static camera, three-quarter front at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.11 · 47–52 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Coge mancuernas ligeras; aquí manda el control.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: peso ligero, codo fijo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
Lía performs a dumbbell fly: keeping the same slight elbow bend the whole time, she opens her arms in a wide arc over 2 to 3 seconds until her elbows are level with her torso and her chest is stretched, then closes them in the same arc as if hugging a large barrel, stopping just before the dumbbells touch. Camera: static camera, three-quarter front at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.12 · 52–59 s (7 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Coge aire al abrir, en dos o tres segundos. Suéltalo al cerrar.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2–3 s abriendo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía lies on a flat bench holding a pair of light dumbbells straight above her chest with palms facing each other, elbows slightly bent, shoulder blades pulled together, feet flat on the floor.
```

Movimiento (EN):

```text
Lía inhales as she opens her arms slowly over 3 seconds and exhales as she closes them. Camera: static side camera at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.13 · 59–64 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Para empezar, aperturas tumbada en el suelo: el suelo te marca el tope. Con dos botellas de agua ya sirve.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para empezar: aperturas en el suelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía lies on her back on a black mat holding two plastic water bottles straight above her chest, elbows slightly bent.
```

Movimiento (EN):

```text
Lía opens her arms in an arc until her upper arms gently touch the floor, then closes them above her chest. Camera: static camera, three-quarter front at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 9.14 · 64–69 s (5 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Sin prisa.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Para empezar: aperturas en el suelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot at seated eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on a black mat holding a water bottle.
```

Movimiento (EN):

```text
She says a very short closing sentence. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 10. Elevaciones y deltoides posterior

**Duración total:** 70 s · **Clips:** 15

**Si sale mal:** Si los brazos suben por encima de la cabeza o los hombros se encogen en el clip correcto, añade «arms stop at shoulder height, shoulders stay down». Si las mancuernas cambian de tamaño, «two identical light dumbbells».

#### Clip 10.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Elevaciones laterales: menos peso, más hombro.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Elevaciones y deltoides posterior

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a pair of small light dumbbells at her sides.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «De pie, mancuernas a los lados y codos un poco doblados.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos un poco doblados

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía settles into position: feet hip-width apart, elbows softly bent, torso leaning very slightly forward. Camera: static camera, three-quarter front at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.3 · 8–12 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Inclina el tronco un pelo hacia delante.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos un poco doblados

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's arm and dumbbell. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía's elbow is softly bent, dumbbell hanging at her side; she stays still. Camera: static close-up at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.4 · 12–17 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: sube llevando los codos, no las manos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Sube con los codos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía performs a lateral raise: leading with her elbows, she raises the dumbbells out to the sides and slightly in front of her body until her arms are level with her shoulders, shoulders stay down away from her ears, holds a brief moment, then lowers in 2 to 3 seconds. Torso stays still, no swinging. Camera: static camera, three-quarter front at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.5 · 17–22 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Así el trabajo se queda en el hombro y no en el antebrazo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Sube con los codos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the front of Lía's elbow and shoulder. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
As Lía raises the dumbbell, the elbow leads the movement and stays slightly higher than the hand. Camera: static close-up at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.6 · 22–27 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: sube un poco por delante del cuerpo, no en cruz pura.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Algo por delante del cuerpo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body view from a high angle in front of her. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía raises the dumbbells slightly in front of her body rather than straight out to the sides, up to shoulder height, then lowers. Camera: static high-angle camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.7 · 27–31 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Es el recorrido natural del hombro.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Algo por delante del cuerpo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía performs a lateral raise: leading with her elbows, she raises the dumbbells out to the sides and slightly in front of her body until her arms are level with her shoulders, shoulders stay down away from her ears, holds a brief moment, then lowers in 2 to 3 seconds. Torso stays still, no swinging. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.8 · 31–36 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: para a la altura de los hombros, con los hombros lejos de las orejas.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Hasta la altura de los hombros

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body front view at shoulder height. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía raises the dumbbells to exactly shoulder height and stops, shoulders down away from her ears, then lowers. Camera: static front camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.9 · 36–41 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Si se encogen, trabaja el trapecio.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Hasta la altura de los hombros

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the front of Lía's neck and shoulders. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
During the raise, Lía's shoulders stay down and her neck stays long. Camera: static close-up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.10 · 41–46 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error típico: balancear el cuerpo para subir mancuernas pesadas.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: balanceo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body front view at shoulder height. Lía stands tall holding a pair of heavier dumbbells at her sides, elbows sheavierly bent, torso leaning very sheavierly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía swings her torso and bounces her knees to heave the dumbbells up, shrugging her shoulders toward her ears. Controlled demonstration. Camera: static front camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.11 · 46–51 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Baja el peso; en este ejercicio, poco peso ya es mucho.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: peso ligero, cuerpo quieto

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body front view at shoulder height. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía performs a lateral raise: leading with her elbows, she raises the dumbbells out to the sides and slightly in front of her body until her arms are level with her shoulders, shoulders stay down away from her ears, holds a brief moment, then lowers in 2 to 3 seconds. Torso stays still, no swinging. Camera: static front camera at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.12 · 51–56 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Suelta el aire al subir, en un segundo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 s subiendo · 2–3 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body front view at shoulder height. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía raises the dumbbells in one second exhaling, then lowers slowly over 3 seconds without dropping her arms. Camera: static front camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.13 · 56–60 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Baja en dos o tres, sin dejar caer el brazo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 s subiendo · 2–3 s bajando

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a pair of light dumbbells at her sides, elbows slightly bent, torso leaning very slightly forward, shoulders relaxed down away from her ears.
```

Movimiento (EN):

```text
Lía performs a lateral raise: leading with her elbows, she raises the dumbbells out to the sides and slightly in front of her body until her arms are level with her shoulders, shoulders stay down away from her ears, holds a brief moment, then lowers in 2 to 3 seconds. Torso stays still, no swinging. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.14 · 60–65 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Sin mancuernas, gomas o dos botellas de agua. Si empiezas, hazlas sentada: cuesta más hacer trampa.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para empezar: sentada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía sits on the end of a flat bench holding two plastic water bottles at her sides.
```

Movimiento (EN):

```text
Lía performs a seated lateral raise with the bottles, elbows leading, up to shoulder height, torso still. Camera: static camera, three-quarter front at shoulder height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 10.15 · 65–70 s (5 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Lo vas a notar aquí.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Para empezar: sentada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on a bench, touching the side of her shoulder with one hand.
```

Movimiento (EN):

```text
She touches the side of her shoulder with her hand while saying a short closing sentence. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 11. Curl de bíceps

**Duración total:** 68 s · **Clips:** 13

**Si sale mal:** Si los antebrazos se doblan en un ángulo imposible o salen dedos de más, pide un plano medio, no tan cerrado, y «five fingers wrapped around each handle». Si el tronco se mueve en el clip correcto, añade «torso completely still».

#### Clip 11.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Curl: que trabaje solo el codo.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Curl de bíceps

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a pair of dumbbells at her sides.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «De pie, pies a la anchura de la cadera, mancuernas a los lados y palmas hacia delante.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos pegados al cuerpo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Lía settles into position, palms facing forward, elbows close to her sides, standing still. Camera: static camera, three-quarter front at waist height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.3 · 8–13 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Codos pegados al cuerpo.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos pegados al cuerpo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's elbow. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Lía's elbow rests against her side; she stays still. Camera: static close-up at waist height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.4 · 13–18 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: los codos se quedan quietos a los lados.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Codos quietos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Lía curls both dumbbells by bending only at the elbows, elbows stay fixed at her sides, until her forearms almost touch her biceps, squeezes for one second, then lowers in 2 to 3 seconds to fully straight arms. Torso and shoulders stay completely still. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.5 · 18–23 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Si se van hacia delante, ayuda el hombro y el bíceps descansa.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Codos quietos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's elbow during a curl. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
As Lía curls, her elbow stays pinned at her side and does not move forward. Camera: static close-up at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.6 · 23–28 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: sube hasta que el antebrazo casi toque el bíceps y aprieta un segundo arriba.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Aprieta arriba

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Lía curls the dumbbells until her forearms almost touch her biceps and squeezes for one second at the top. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.7 · 28–32 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** (sigue la frase del clip anterior)
- **Texto en pantalla (ES, en edición):** 2 · Aprieta arriba

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's arm at the top of the curl. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Lía holds the top of the curl, biceps squeezed, then begins to lower. Camera: slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.8 · 32–37 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: baja entero, hasta estirar el brazo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Baja entero

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Lía lowers the dumbbells slowly over 3 seconds until her arms are completely straight. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.9 · 37–41 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «La bajada también cuenta, y es donde más se suele regalar.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Baja entero

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Lía curls both dumbbells by bending only at the elbows, elbows stay fixed at her sides, until her forearms almost touch her biceps, squeezes for one second, then lowers in 2 to 3 seconds to fully straight arms. Torso and shoulders stay completely still. Camera: static side camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.10 · 41–47 s (6 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «El error típico: balancear el tronco para subir el peso.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: balanceo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands tall holding a pair of heavy dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía swings her torso back and uses her hips to heave the dumbbells up, elbows drifting forward. Controlled demonstration. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.11 · 47–52 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Apoya la espalda en una pared y baja la carga. Tronco quieto, brazo trabajando.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: espalda en la pared

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands with her back and head against the grey wall holding a pair of lighter dumbbells, palms forward.
```

Movimiento (EN):

```text
Lía curls the dumbbells with her back against the wall, torso completely still, elbows at her sides, then lowers fully. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.12 · 52–60 s (8 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Suelta el aire al subir, en un segundo. Coge aire al bajar, en dos o tres.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 s arriba · 2–3 s abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands tall holding a pair of light-to-medium dumbbells at her sides, palms facing forward, feet hip-width apart, elbows pinned to her sides.
```

Movimiento (EN):

```text
Lía curls up in one second exhaling, then lowers over 3 seconds inhaling. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 11.13 · 60–68 s (8 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Sin material: una goma bajo los pies o una mochila con libros. Mismas señales. Eso es.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin material: goma o mochila

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands on the middle of a resistance band holding one handle in each hand, palms forward.
```

Movimiento (EN):

```text
Lía curls the band handles up with elbows fixed at her sides, then lowers slowly. Camera: static camera, three-quarter front at waist height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 12. Extensión de tríceps

**Duración total:** 66 s · **Clips:** 14

**Si sale mal:** Si la cuerda o el cable atraviesan las manos o desaparecen, añade «the cable stays taut and connected to the rope». Si los codos se mueven en el clip correcto, «elbows fixed at her sides».

#### Clip 12.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Tríceps: el codo, quieto.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Extensión de tríceps

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to a cable machine.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «En polea: de pie, cerca de la máquina, tronco un poco inclinado y codos pegados a los costados.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos pegados a los costados

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands facing a cable machine with a rope attachment hanging from the top pulley.
```

Movimiento (EN):

```text
Lía grips the rope with both hands, steps close to the machine, leans her torso slightly forward and pins her elbows to her sides. Camera: static camera, three-quarter front at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.3 · 8–12 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** (sigue la frase del clip anterior)
- **Texto en pantalla (ES, en edición):** Codos pegados a los costados

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's elbows. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Lía's elbows rest at her sides; she holds still. Camera: static close-up at waist height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.4 · 12–17 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: los codos no se mueven.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Codos fijos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Lía performs a rope triceps pushdown: elbows stay fixed at her sides, only her forearms move, she extends her arms fully down and spreads the rope ends apart at the bottom, pauses one second, then lets the forearms rise under control just above horizontal. Torso stays still. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.5 · 17–21 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Solo baja y sube el antebrazo; así el que trabaja es el tríceps.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Codos fijos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's elbow. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
During the pushdown, the elbow stays in the same place; only the forearm moves. Camera: static close-up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.6 · 21–26 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: estira el brazo del todo abajo y, con cuerda, separa las manos al final.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Estira y separa la cuerda

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Lía extends her arms fully down and spreads the rope ends apart at the bottom, squeezing for one second. Camera: static camera, three-quarter front at waist height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.7 · 26–31 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Ahí se aprieta el tríceps.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Estira y separa la cuerda

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's hands and rope at the bottom. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Lía's hands spread the rope ends apart at full extension. Camera: static close-up at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.8 · 31–36 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: sube controlando hasta que el antebrazo pase de la horizontal, sin que los codos suban con él.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Sube sin mover los codos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Lía lets her forearms rise slowly until just above horizontal, elbows staying at her sides. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.9 · 36–40 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** (sigue la frase del clip anterior)
- **Texto en pantalla (ES, en edición):** 3 · Sube sin mover los codos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Lía performs a rope triceps pushdown: elbows stay fixed at her sides, only her forearms move, she extends her arms fully down and spreads the rope ends apart at the bottom, pauses one second, then lets the forearms rise under control just above horizontal. Torso stays still. Camera: static side camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.10 · 40–45 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error típico: meter el cuerpo y empujar con hombro y pecho porque pesa mucho.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: empujar con el cuerpo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía leans her whole body over the rope and pushes down with her shoulders and chest, elbows drifting forward and up. Controlled demonstration. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.11 · 45–50 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Quita carga y codos a los costados.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: solo el antebrazo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Lía performs a rope triceps pushdown: elbows stay fixed at her sides, only her forearms move, she extends her arms fully down and spreads the rope ends apart at the bottom, pauses one second, then lets the forearms rise under control just above horizontal. Torso stays still. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.12 · 50–57 s (7 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Suelta el aire al estirar y cógelo al subir. Abajo, un segundo de pausa.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 s de pausa abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at elbow height. Lía stands close to a cable machine facing it, holding a rope attachment set at the top pulley with both hands, torso leaning slightly forward, elbows pinned to her sides, forearms just above horizontal.
```

Movimiento (EN):

```text
Lía exhales as she extends down, pauses one second at the bottom, and inhales as her forearms rise. Camera: static side camera at elbow height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.13 · 57–62 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Sin polea: flexiones con las manos juntas en un banco o en la pared, codos pegados.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin material: flexiones con manos juntas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía is in a push-up position with her hands close together on the edge of a sturdy flat bench, arms straight, body in one line.
```

Movimiento (EN):

```text
Lía performs close-grip incline push-ups, elbows brushing her sides, body straight. Camera: static camera, three-quarter front at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 12.14 · 62–66 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Sin prisa.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sin material: flexiones con manos juntas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to a flat bench.
```

Movimiento (EN):

```text
She says a very short closing sentence. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 13. Máquinas de pierna

**Duración total:** 67 s · **Clips:** 14

**Si sale mal:** Si la máquina se deforma o las piernas atraviesan el rodillo, describe la máquina con menos detalle y añade «the shin pad stays in contact above the ankles». Si las placas aparecen flotando, «weight stack moves vertically on its guide rods».

#### Clip 13.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Las máquinas también se ajustan.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Máquinas de pierna

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot at seated eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on a leg extension machine.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.2 · 3–8 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Antes de empezar, ajusta.» (voz en off)
- **Texto en pantalla (ES, en edición):** Eje a la altura de la rodilla

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's knee and the machine pivot. Lía sits on a leg extension machine; the machine's pivot point is next to her knee.
```

Movimiento (EN):

```text
Lía adjusts the backrest so the pivot lines up with her knee, then the shin pad is lowered to rest just above her ankles. Camera: static close-up at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.3 · 8–13 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «El eje de la máquina, alineado con tu rodilla, y el rodillo justo encima del tobillo.» (voz en off)
- **Texto en pantalla (ES, en edición):** Eje a la altura de la rodilla

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of the shin pad above Lía's ankles. Lía sits upright on a leg extension machine, back flat against the backrest, hips against the seat, hands gripping the side handles, the machine pivot aligned with her knee joint, the shin pad resting just above her ankles, weight stack with a few plates selected.
```

Movimiento (EN):

```text
The shin pad rests just above Lía's ankles; she flexes her feet slightly. Camera: static close-up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.4 · 13–18 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: espalda y cadera pegadas, y agárrate a los asideros.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Espalda y cadera pegadas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía sits upright on a leg extension machine, back flat against the backrest, hips against the seat, hands gripping the side handles, the machine pivot aligned with her knee joint, the shin pad resting just above her ankles, weight stack with a few plates selected.
```

Movimiento (EN):

```text
Lía presses her back and hips into the seat and grips the side handles firmly, ready. Camera: static camera, three-quarter front at seat height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.5 · 18–22 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Así el esfuerzo se queda en la pierna.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Espalda y cadera pegadas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía sits upright on a leg extension machine, back flat against the backrest, hips against the seat, hands gripping the side handles, the machine pivot aligned with her knee joint, the shin pad resting just above her ankles, weight stack with a few plates selected.
```

Movimiento (EN):

```text
Lía extends her knees smoothly until her legs are straight, holds one second at the top, then lowers in 2 to 3 seconds without letting the weight plates touch. Back and hips stay pressed to the seat, no jerking. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.6 · 22–27 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: recorrido completo y sin tirones.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Recorrido completo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at seat height. Lía sits upright on a leg extension machine, back flat against the backrest, hips against the seat, hands gripping the side handles, the machine pivot aligned with her knee joint, the shin pad resting just above her ankles, weight stack with a few plates selected.
```

Movimiento (EN):

```text
Lía extends her knees smoothly until her legs are straight, holds one second at the top, then lowers in 2 to 3 seconds without letting the weight plates touch. Back and hips stay pressed to the seat, no jerking. Camera: static side camera at seat height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.7 · 27–31 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «En la extensión, un segundo arriba; en el curl, hasta el final.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Recorrido completo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at bench height. Lía lies face down on a lying leg curl machine, hips pressed into the pad, knees just off the edge, roller pad above her heels, hands on the handles.
```

Movimiento (EN):

```text
Lía curls her heels toward her glutes through the full range, then lowers under control. Hips stay on the pad. Camera: static side camera at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.8 · 31–36 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Tres: baja en dos o tres segundos, sin que las placas choquen.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Que no choquen las placas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of the machine's weight stack. The weight stack of a leg extension machine with a few plates selected.
```

Movimiento (EN):

```text
The plates rise and lower slowly and stop just before touching the rest of the stack, without clanking. Camera: static close-up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.9 · 36–40 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Si chocan, has soltado la tensión.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Que no choquen las placas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at seat height. Lía sits upright on a leg extension machine, back flat against the backrest, hips against the seat, hands gripping the side handles, the machine pivot aligned with her knee joint, the shin pad resting just above her ankles, weight stack with a few plates selected.
```

Movimiento (EN):

```text
Lía lowers the weight over 3 seconds without letting the plates touch. Camera: static side camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.10 · 40–45 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error típico, en el curl tumbado: levantar la cadera para subir el peso.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: cadera levantada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at bench height. Lía lies face down on a lying leg curl machine, roller above her heels, hands on the handles.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: As Lía curls, her hips lift up off the pad and her lower back arches to move the weight. Controlled demonstration. Camera: static side camera at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.11 · 45–50 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Cadera pegada al banco y baja la carga.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: cadera pegada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at bench height. Lía lies face down on a lying leg curl machine, hips pressed into the pad, roller above her heels.
```

Movimiento (EN):

```text
Lía curls with her hips pressed flat into the pad the whole time, then lowers under control. Camera: static side camera at bench height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.12 · 50–58 s (8 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Suelta el aire en el esfuerzo y cógelo al volver. No lo aguantes en cada repetición.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire fuera en el esfuerzo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at seat height. Lía sits upright on a leg extension machine, back flat against the backrest, hips against the seat, hands gripping the side handles, the machine pivot aligned with her knee joint, the shin pad resting just above her ankles, weight stack with a few plates selected.
```

Movimiento (EN):

```text
Lía exhales as she extends her legs and inhales as she lowers, steady rhythm. Camera: static side camera at seat height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.13 · 58–63 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Sin máquinas: curl femoral tumbada boca arriba, deslizando los talones sobre una toalla.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin máquina: curl con toalla

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor height. Lía lies on her back on a smooth floor, knees bent, heels resting on a folded towel, hips lifted in a bridge.
```

Movimiento (EN):

```text
Holding the bridge, Lía slides her heels away on the towel until her legs are almost straight, then pulls them back toward her glutes. Camera: static side camera at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 13.14 · 63–67 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Lo vas a notar aquí.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sin máquina: curl con toalla

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot at seated eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on the floor, touching the back of her thigh with one hand.
```

Movimiento (EN):

```text
She touches the back of her thigh while saying a short closing sentence. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 14. Gemelo

**Duración total:** 67 s · **Clips:** 14

**Si sale mal:** Si los pies atraviesan el escalón o resbalan, añade «the balls of her feet stay firmly on the edge of the step». Si el tobillo se dobla raro, plano más abierto y movimiento más lento.

#### Clip 14.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Gemelo: menos rebote, más recorrido.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Gemelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing on a wooden step block.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «De pie en un escalón, con la parte delantera del pie apoyada y los talones en el aire.» (voz en off)
- **Texto en pantalla (ES, en edición):** Talones en el aire

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía steps onto the edge of the step block, balls of her feet on the edge, heels hanging off, one hand on the rack for balance, knees straight but not locked. Camera: static side camera at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.3 · 8–13 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Rodillas estiradas, sin bloquear.» (voz en off)
- **Texto en pantalla (ES, en edición):** Talones en el aire

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's feet on the step. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía's heels hang off the edge; she stays still. Camera: static close-up at ankle height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.4 · 13–18 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Uno: baja el talón por debajo del escalón hasta notar el gemelo estirado.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Baja el talón

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's ankles. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía slowly lowers her heels below the level of the step until her calves are stretched. Camera: static close-up at ankle height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.5 · 18–22 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Ahí empieza el trabajo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Baja el talón

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía performs a slow calf raise: she lowers her heels below the step over 2 seconds until her calves stretch, pauses one second at the bottom, rises as high as possible onto the balls of her feet with weight over the big toe, pauses one second at the top, then lowers again. Camera: static side camera at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.6 · 22–27 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Dos: pausa de un segundo abajo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · 1 s de pausa abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's ankles. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía holds her heels at the bottom, below the step, completely still for one second, then rises smoothly. Camera: static close-up at ankle height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.7 · 27–31 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Así quitas el rebote del tendón y el músculo tiene que arrancar solo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · 1 s de pausa abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía performs a slow calf raise: she lowers her heels below the step over 2 seconds until her calves stretch, pauses one second at the bottom, rises as high as possible onto the balls of her feet with weight over the big toe, pauses one second at the top, then lowers again. Camera: static side camera at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.8 · 31–36 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: sube lo más alto que puedas, con el peso sobre el dedo gordo, y aprieta un segundo arriba.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Sube sobre el dedo gordo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía rises as high as possible onto the balls of her feet, weight over the big toe, and holds one second at the top. Camera: static camera, three-quarter front at ankle height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.9 · 36–40 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** (sigue la frase del clip anterior)
- **Texto en pantalla (ES, en edición):** 3 · Sube sobre el dedo gordo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's feet at the top. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
At the top, Lía's heels are high and her weight rests over the big toe. Camera: static close-up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.10 · 40–45 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error típico: rebotes rápidos a medio recorrido. Parecen muchas repeticiones, pero trabajas la mitad.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: rebote

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía bounces quickly up and down through a short half range, heels never dropping below the step. Controlled demonstration. Camera: static side camera at ankle height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.11 · 45–50 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Pausa abajo y recorrido entero.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: pausa y recorrido completo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía performs a slow calf raise: she lowers her heels below the step over 2 seconds until her calves stretch, pauses one second at the bottom, rises as high as possible onto the balls of her feet with weight over the big toe, pauses one second at the top, then lowers again. Camera: static side camera at ankle height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.12 · 50–58 s (8 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Respira con calma: suelta al subir, coge al bajar. Dos segundos bajando, uno abajo, uno arriba.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 s bajando · 1 abajo · 1 arriba

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands on the edge of a sturdy wooden step block with the balls of her feet on the edge and heels hanging off, knees straight but not locked, one hand resting on the rack upright for balance.
```

Movimiento (EN):

```text
Lía lowers in 2 seconds, pauses one second at the bottom, rises, pauses one second at the top, breathing calmly. Camera: static side camera at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.13 · 58–63 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Sin máquina: a una pierna en un escalón, con una mano en la pared para el equilibrio.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin material: a una pierna

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands on one foot on the edge of a wooden step block, the other foot hooked behind her ankle, one hand on the wall.
```

Movimiento (EN):

```text
Lía performs a slow single-leg calf raise: heel below the step, pause, rise as high as possible, pause. Camera: static camera, three-quarter front at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 14.14 · 63–67 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Eso es.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sin material: a una pierna

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing next to the step block, one hand on the wall.
```

Movimiento (EN):

```text
She says a very short closing sentence. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 15. Core

**Duración total:** 66 s · **Clips:** 13

**Si sale mal:** Si el cuerpo se dobla de forma imposible o los brazos atraviesan la colchoneta, añade «forearms rest on top of the mat, body rigid». Si en el clip correcto la cadera cae, repite «straight line from head to heels».

#### Clip 15.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «En la plancha cuenta cómo, no cuánto.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Core

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot at kneeling eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, kneeling on a black exercise mat.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Antebrazos en el suelo, codos debajo de los hombros.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos bajo los hombros

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor level. Lía kneels on a black exercise mat.
```

Movimiento (EN):

```text
Lía places her forearms on the mat with elbows under her shoulders, then steps her feet back one at a time into a forearm plank with straight legs. Camera: static side camera at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.3 · 8–12 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Piernas estiradas y pies a la anchura de la cadera.» (voz en off)
- **Texto en pantalla (ES, en edición):** Codos bajo los hombros

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's forearms on the mat. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía's elbows are directly under her shoulders; she holds still. Camera: static close-up at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.4 · 12–17 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Uno: aprieta glúteos y lleva las costillas abajo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Glúteos y costillas abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's hips and ribs. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía squeezes her glutes and draws her ribs down; her lower back flattens slightly and stays still. Camera: static side close-up at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.5 · 17–21 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Así la zona lumbar no se hunde.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Glúteos y costillas abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor level. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía holds the plank perfectly still, glutes tight, breathing calmly. Camera: static side camera at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.6 · 21–26 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: empuja el suelo con los antebrazos, como si quisieras alejarlo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Empuja el suelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at floor level. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía pushes the floor away with her forearms so her upper back rounds very slightly and her shoulders stop sagging; she holds. Camera: static camera, three-quarter front at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.7 · 26–30 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Los hombros dejan de colgar.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Empuja el suelo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's shoulders in the plank. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía's shoulders rise slightly as she pushes the floor away, then hold steady. Camera: static close-up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.8 · 30–35 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: una línea de la cabeza a los talones.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Cabeza y talones en línea

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor level. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía holds a straight line from head to heels, gaze to the floor, neck long. Camera: static side camera at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.9 · 35–39 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Mirada al suelo y cuello largo.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Cabeza y talones en línea

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor level. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía holds the plank still. Camera: side view at floor level, slow dolly along the body from heels to head. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.10 · 39–45 s (6 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «El error típico: la cadera se cae y lo notas en los riñones.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: cadera caída

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor level. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía lets her hips sag toward the floor, lower back arching, shoulders sinking. Controlled demonstration. Camera: static side camera at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.11 · 45–50 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Aprieta glúteo, y si no puedes, la serie ha terminado.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: glúteo apretado

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor level. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía squeezes her glutes and lifts her hips back into a straight line from head to heels, then holds. Camera: static side camera at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.12 · 50–58 s (8 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Respira corto y normal, sin aguantar el aire. Mejor veinte segundos bien hechos que un minuto hundida.» (voz en off)
- **Texto en pantalla (ES, en edición):** Respira · 20 s bien hechos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor level. Lía holds a forearm plank on a black exercise mat: forearms on the floor, elbows directly under her shoulders, legs straight, feet hip-width apart, body in one straight line from head to heels, glutes tight, gaze at the floor.
```

Movimiento (EN):

```text
Lía holds the plank while breathing short and steady, her belly moving slightly, body staying still. Camera: static side camera at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 15.13 · 58–66 s (8 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «Para empezar, plancha con las rodillas apoyadas. Mismas señales, menos palanca. Sin prisa.» (voz en off)
- **Texto en pantalla (ES, en edición):** Para empezar: rodillas apoyadas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at floor level. Lía holds a forearm plank with her knees resting on a black mat, body straight from head to knees.
```

Movimiento (EN):

```text
Lía holds the kneeling plank still, glutes tight, ribs down. Camera: static side camera at floor level. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 16. Agarre y trapecio

**Duración total:** 66 s · **Clips:** 14

**Si sale mal:** Si las mancuernas se balancean de forma rara o atraviesan las piernas, añade «dumbbells hang at her sides, clear of her legs». Si los pies se deslizan al andar, «natural walking steps, feet grip the floor».

#### Clip 16.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Coger peso y andar. Parece fácil.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Agarre y trapecio

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing behind two large hex dumbbells on the floor.
```

Movimiento (EN):

```text
She says one short sentence to camera with a dry smile. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Para recogerlo del suelo, bisagra o sentadilla, nunca con la espalda redonda.» (voz en off)
- **Texto en pantalla (ES, en edición):** Recoge con la cadera

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands between a pair of heavy-looking but realistic hex dumbbells on the floor.
```

Movimiento (EN):

```text
Lía hinges at the hips and bends her knees with a neutral back, grips both dumbbells and stands up tall. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.3 · 8–12 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Un peso en cada mano.» (voz en off)
- **Texto en pantalla (ES, en edición):** Recoge con la cadera

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía stands tall with the dumbbells at her sides, ready. Camera: static camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.4 · 12–17 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: de pie bien alta, hombros lejos de las orejas.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Alta, hombros abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía stands tall, shoulders draw down away from her ears, chest up; she holds still. Camera: static camera, three-quarter front at chest height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.5 · 17–21 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Así el trapecio sostiene sin encorvarte.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Alta, hombros abajo

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's neck and shoulders. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía's shoulders are down and her neck long while holding the dumbbells. Camera: static close-up. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.6 · 21–26 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Dos: aprieta las asas con fuerza.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Aprieta las asas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's hand gripping a dumbbell handle. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía squeezes the handle hard; knuckles and forearm tense, wrist straight. Camera: static close-up at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.7 · 26–30 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Un agarre firme protege la muñeca y es lo que estás entrenando.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Aprieta las asas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía holds the dumbbells still with a firm grip. Camera: slow orbit from the front to the side. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.8 · 30–35 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Tres: pasos cortos, mirada al frente y abdomen firme.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Pasos cortos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía performs a farmer's carry: she walks forward with short controlled steps, tall posture, shoulders away from her ears, abs braced, eyes forward, dumbbells hanging still at her sides without swinging, firm grip. Camera: side view at hip height, camera tracking alongside her. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.9 · 35–39 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Que las pesas no se balanceen.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Pasos cortos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía performs a farmer's carry: she walks forward with short controlled steps, tall posture, shoulders away from her ears, abs braced, eyes forward, dumbbells hanging still at her sides without swinging, firm grip. Camera: side view, camera tracking alongside her. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.10 · 39–44 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «El error típico: cuando el agarre se cansa, te inclinas y caminas encorvada.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: caminar encorvada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía walks with tired grip: her shoulders round forward, her torso leans and slumps, steps become uneven. Controlled demonstration. Camera: side view at hip height, camera tracking alongside her. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.11 · 44–49 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «En cuanto pierdas la postura, deja el peso.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: deja el peso

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía stops walking, hinges at the hips with a neutral back and sets both dumbbells down on the floor under control. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.12 · 49–56 s (7 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 8–10 s y recorta.
- **Lía dice (ES):** «Respira corto, sin soltar del todo el abdomen. Recorridos de veinte o treinta metros.» (voz en off)
- **Texto en pantalla (ES, en edición):** 20–30 m por serie

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a heavy-looking but realistic pair of hex dumbbells at her sides, shoulders down and slightly back, chest up, eyes forward, in a clear walkway in the studio.
```

Movimiento (EN):

```text
Lía performs a farmer's carry: she walks forward with short controlled steps, tall posture, shoulders away from her ears, abs braced, eyes forward, dumbbells hanging still at her sides without swinging, firm grip. Camera: side view at hip height, camera tracking alongside her. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.13 · 56–61 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Sin material: dos garrafas de agua o las bolsas de la compra. A una mano, trabaja también el core.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin material: garrafas o bolsas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding two plastic water jugs, one in each hand, in a clear walkway.
```

Movimiento (EN):

```text
Lía walks forward with tall posture; then she continues with only one jug in her right hand, torso staying upright and not leaning. Camera: side view at hip height, camera tracking alongside her. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 16.14 · 61–66 s (5 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Eso es.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sin material: garrafas o bolsas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a plastic water jug in one hand.
```

Movimiento (EN):

```text
She says a short closing sentence. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 17. Movimientos de potencia

**Duración total:** 70 s · **Clips:** 15

**Si sale mal:** Si la kettlebell sale volando o atraviesa el cuerpo, añade «she keeps both hands on the handle, the kettlebell travels between her thighs». Si sale una sentadilla en el clip correcto, repite «hip hinge, shins nearly vertical».

#### Clip 17.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Kettlebell swing: la cadera lanza la pesa.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Movimientos de potencia

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a medium kettlebell by the handle in front of her hips.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Pies algo más anchos que la cadera y la pesa un paso por delante.» (voz en off)
- **Texto en pantalla (ES, en edición):** Empieza con la pesa delante

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor one step in front of her.
```

Movimiento (EN):

```text
Lía hinges at the hips with a neutral back, grips the kettlebell handle with both hands and tilts it toward her, then hikes it back high between her thighs. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.3 · 8–13 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Bisagra, agárrala y llévala atrás entre los muslos.» (voz en off)
- **Texto en pantalla (ES, en edición):** Empieza con la pesa delante

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía hikes the kettlebell back between her thighs and pauses in the hinge, back flat. Camera: static side camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.4 · 13–18 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: es una bisagra, no una sentadilla.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Bisagra, no sentadilla

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía holds the bottom of the swing: hips back, shins nearly vertical, knees only slightly bent, kettlebell behind her knees. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.5 · 18–22 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Cadera atrás y espinillas casi verticales; las rodillas apenas se doblan.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Bisagra, no sentadilla

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up from the side of Lía's shins. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía's shins stay nearly vertical as the kettlebell passes between her thighs. Camera: static close-up at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.6 · 22–27 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: extiende la cadera de golpe y aprieta glúteos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · La cadera empuja

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía performs a Russian kettlebell swing: she hikes the kettlebell back high between her thighs in a hip hinge (shins nearly vertical, knees only slightly bent, neutral back), then snaps her hips forward to stand tall with glutes squeezed so the kettlebell floats up to chest height with straight relaxed arms; she lets it fall and hinges again as her forearms meet her inner thighs. Feet stay planted. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.7 · 27–32 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0 (o Cinema Studio / WAN Camera Control para el movimiento de cámara). Genera 5 s.
- **Lía dice (ES):** «Los brazos solo guían; la pesa sube por el empujón de la cadera.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · La cadera empuja

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía performs a Russian kettlebell swing: she hikes the kettlebell back high between her thighs in a hip hinge (shins nearly vertical, knees only slightly bent, neutral back), then snaps her hips forward to stand tall with glutes squeezed so the kettlebell floats up to chest height with straight relaxed arms; she lets it fall and hinges again as her forearms meet her inner thighs. Feet stay planted. Camera: side view, slow dolly in. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.8 · 32–37 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: arriba, de pie y firme, pesa a la altura del pecho.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Pesa a la altura del pecho

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
At the top of the swing, Lía stands tall with glutes squeezed, the kettlebell floating at chest height; she lets it fall and hinges again. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.9 · 37–42 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Déjala caer y haz la bisagra cuando casi te toque.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Pesa a la altura del pecho

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía performs a Russian kettlebell swing: she hikes the kettlebell back high between her thighs in a hip hinge (shins nearly vertical, knees only slightly bent, neutral back), then snaps her hips forward to stand tall with glutes squeezed so the kettlebell floats up to chest height with straight relaxed arms; she lets it fall and hinges again as her forearms meet her inner thighs. Feet stay planted. Camera: static side camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.10 · 42–47 s (5 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «El error típico: subir la pesa con los brazos y agacharte como en una sentadilla.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: brazos y sentadilla

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía squats down deeply with knees far forward and lifts the kettlebell with her arms and shoulders like a front raise. Controlled demonstration, light kettlebell. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.11 · 47–52 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Cadera atrás, antebrazos rozando los muslos abajo.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: cadera atrás

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía performs a Russian kettlebell swing: she hikes the kettlebell back high between her thighs in a hip hinge (shins nearly vertical, knees only slightly bent, neutral back), then snaps her hips forward to stand tall with glutes squeezed so the kettlebell floats up to chest height with straight relaxed arms; she lets it fall and hinges again as her forearms meet her inner thighs. Feet stay planted. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.12 · 52–57 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Suelta el aire con fuerza arriba y cógelo al bajar.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire fuera arriba · series cortas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía performs a Russian kettlebell swing: she hikes the kettlebell back high between her thighs in a hip hinge (shins nearly vertical, knees only slightly bent, neutral back), then snaps her hips forward to stand tall with glutes squeezed so the kettlebell floats up to chest height with straight relaxed arms; she lets it fall and hinges again as her forearms meet her inner thighs. Feet stay planted. She exhales sharply at the top of each swing. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.13 · 57–61 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Series cortas: cuando se ensucie la técnica, paras.» (voz en off)
- **Texto en pantalla (ES, en edición):** Aire fuera arriba · series cortas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands with feet slightly wider than hip width, a medium kettlebell on the floor about one step in front of her, hinged at the hips with a neutral back, both hands on the kettlebell handle.
```

Movimiento (EN):

```text
Lía finishes her set: she hikes the kettlebell back and parks it on the floor in front of her, then stands up. Camera: static side camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.14 · 61–66 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Sin pesa: practica la bisagra con una mochila, lenta. Cuando sea automática, hazla rápida.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin pesa: bisagra con mochila

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands tall holding a backpack by its top handle in both hands in front of her thighs.
```

Movimiento (EN):

```text
Lía performs a slow Romanian deadlift with the backpack, hips back, back long, then stands up. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 17.15 · 66–70 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Técnica primero, peso después.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sin pesa: bisagra con mochila

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a backpack in one hand.
```

Movimiento (EN):

```text
She says a short closing sentence with a calm smile. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

---

### 18. Cardio en máquina

**Duración total:** 69 s · **Clips:** 15

**Si sale mal:** Si los pedales o la cinta se deforman, pide un plano más abierto y movimiento más lento. Si el remo sale con las piernas y los brazos a la vez en el clip correcto, genera ida y vuelta en dos clips.

#### Clip 18.1 · 0–3 s (3 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Las máquinas de cardio también tienen técnica.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Cardio en máquina

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, standing between a stationary bike and a rowing machine.
```

Movimiento (EN):

```text
She says one short sentence to camera. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.2 · 3–8 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Primero, ajusta.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sillín a la altura de la cadera

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body three-quarter front view (45 degrees) at knee height. Lía stands next to a stationary bike, the saddle at the height of her hip bone.
```

Movimiento (EN):

```text
Lía adjusts the saddle height so it lines up with her hip, tightens the knob and steps back. Camera: static camera, three-quarter front at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.3 · 8–12 s (4 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «En la bici, el sillín a la altura de tu cadera, estando de pie junto a ella.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sillín a la altura de la cadera

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of the saddle beside Lía's hip. The saddle of a stationary bike level with Lía's hip as she stands beside it.
```

Movimiento (EN):

```text
Lía places her hand on the saddle to show it is level with her hip. Camera: static close-up at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.4 · 12–17 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Uno: con el pedal abajo, la rodilla queda un poco doblada.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Rodilla un poco doblada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on a stationary bike, hands on the handlebar, pedaling.
```

Movimiento (EN):

```text
Lía pedals at a steady easy pace; at the bottom of each stroke her knee stays slightly bent. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.5 · 17–22 s (5 s) · Detalle, voz en off

- **Modelo:** Veo 3.1. Genera 5 s.
- **Lía dice (ES):** «Si se estira del todo o va muy doblada, sufre.» (voz en off)
- **Texto en pantalla (ES, en edición):** 1 · Rodilla un poco doblada

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Close-up of Lía's knee at the bottom of the pedal stroke. Lía pedaling a stationary bike.
```

Movimiento (EN):

```text
At the bottom of each pedal stroke, Lía's knee is slightly bent, never fully straight. Camera: static close-up at knee height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.6 · 22–27 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Dos: en cinta y elíptica, suelta los pasamanos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Suelta los pasamanos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía walks briskly on a treadmill holding the front handrails.
```

Movimiento (EN):

```text
Lía lets go of the handrails and walks briskly with an upright posture and natural arm swing. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.7 · 27–31 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Si te cuelgas, trabajas menos y caminas torcida.» (voz en off)
- **Texto en pantalla (ES, en edición):** 2 · Suelta los pasamanos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía walks briskly on a treadmill without holding the handrails.
```

Movimiento (EN):

```text
Lía walks upright with natural arm swing and steady steps. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.8 · 31–36 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Tres: en el remo, primero piernas, luego tronco y al final brazos.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Piernas, tronco, brazos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on an indoor rowing machine at the catch position: shins vertical, knees bent, arms straight holding the handle, torso leaning slightly forward from the hips, feet strapped across the widest part of the foot.
```

Movimiento (EN):

```text
Lía performs one slow rowing stroke: legs push first, then she swings her torso slightly back, then pulls the handle to her lower ribs with elbows past her body; on the return arms extend first, then torso leans forward, then knees bend back to the catch. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.9 · 36–40 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «A la vuelta, al revés.» (voz en off)
- **Texto en pantalla (ES, en edición):** 3 · Piernas, tronco, brazos

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on an indoor rowing machine at the catch position: shins vertical, knees bent, arms straight holding the handle, torso leaning slightly forward from the hips, feet strapped across the widest part of the foot.
```

Movimiento (EN):

```text
Lía performs one slow rowing stroke: legs push first, then she swings her torso slightly back, then pulls the handle to her lower ribs with elbows past her body; on the return arms extend first, then torso leans forward, then knees bend back to the catch. Camera: static side camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.10 · 40–46 s (6 s) · Error, voz en off

- **Modelo:** Kling 3.0. Genera 8–10 s y recorta.
- **Lía dice (ES):** «El error típico en el remo: tirar con los brazos antes de empujar con las piernas.» (voz en off)
- **Texto en pantalla (ES, en edición):** No: brazos primero

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on an indoor rowing machine at the catch position: shins vertical, knees bent, arms straight holding the handle, torso leaning slightly forward from the hips, feet strapped across the widest part of the foot.
```

Movimiento (EN):

```text
Deliberately show this common technique mistake, slowly and safely, with a light load: Lía starts the stroke by bending her arms and pulling with them while her legs are still bent, then pushes with her legs afterward. Controlled demonstration. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.11 · 46–51 s (5 s) · Corrección, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Empuja primero; las piernas son lo más fuerte.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sí: piernas primero

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on an indoor rowing machine at the catch position: shins vertical, knees bent, arms straight holding the handle, torso leaning slightly forward from the hips, feet strapped across the widest part of the foot.
```

Movimiento (EN):

```text
Lía performs one slow rowing stroke: legs push first, then she swings her torso slightly back, then pulls the handle to her lower ribs with elbows past her body; on the return arms extend first, then torso leans forward, then knees bend back to the catch. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.12 · 51–56 s (5 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Respira con ritmo.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Suave: frases · Fuerte: palabras sueltas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, sitting on a stationary bike, pedaling slowly.
```

Movimiento (EN):

```text
She keeps pedaling slowly and talks to camera comfortably. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.13 · 56–60 s (4 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Para la intensidad, la prueba del habla: suave, hablas en frases; fuerte, solo palabras sueltas.» (voz en off)
- **Texto en pantalla (ES, en edición):** Suave: frases · Fuerte: palabras sueltas

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía sits on a stationary bike pedaling.
```

Movimiento (EN):

```text
Lía pedals harder, breathing faster, upright posture. Camera: static side camera. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.14 · 60–65 s (5 s) · Demostración, voz en off

- **Modelo:** Kling 3.0. Genera 5 s.
- **Lía dice (ES):** «Sin máquinas: caminar rápido, escaleras o comba con saltos bajos. Lo importante es moverte.» (voz en off)
- **Texto en pantalla (ES, en edición):** Sin máquinas: caminar, escaleras, comba

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Full-body side view (90-degree profile) at hip height. Lía stands holding a jump rope behind her heels.
```

Movimiento (EN):

```text
Lía skips rope with small low jumps on the balls of her feet, the rope turned by her wrists, elbows close to her sides. Camera: static side camera at hip height. Realistic human biomechanics, real weight and gravity, moderate load, normal speed unless stated. Feet stay planted unless the action says otherwise, hands keep a firm grip, equipment stays rigid and never passes through the body. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

#### Clip 18.15 · 65–69 s (4 s) · Lía habla a cámara (lipsync)

- **Modelo:** Kling 3.0 (imagen a vídeo) → LipSync Studio, Kling Lipsync, con el audio de Lía. Genera 5 s.
- **Lía dice (ES):** «Nos vemos en el siguiente.» (lipsync en este clip)
- **Texto en pantalla (ES, en edición):** Sin máquinas: caminar, escaleras, comba

Fotograma inicial (EN):

```text
Semi-realistic digital illustration of Lía, the same character as in the attached reference images: an attractive Spanish female fitness coach in her late twenties, toned athletic figure with visible abs, sun-kissed light skin, warm brown eyes, natural subtle makeup, long honey-blonde hair in a high ponytail tied with a light-blue scrunchie, wearing a light sky-blue racerback sports bra with a scoop neckline, bare midriff, high-waisted mid-grey full-length leggings with a wide waistband and white trainers, no logos, no jewellery. Semi-realistic digital painting style with realistic proportions and soft realistic lighting, not cartoon, not a photo. Setting: a clean fitness studio with a smooth seamless light-grey background wall, black rubber gym floor, a black squat rack with safety bars, a flat bench, a cable machine, a rack of dumbbells and kettlebells, soft even diffused lighting, uncluttered, no brands, no logos, no text. Vertical 9:16 frame. Shot: Medium shot (waist up) at eye level. Lía faces the camera, relaxed and friendly, mouth slightly open as if mid-sentence, holding a jump rope.
```

Movimiento (EN):

```text
She says a short closing sentence with a smile. Camera: static camera at eye level. She speaks Spanish to camera in a calm, friendly, conversational way, natural blinking and small head movements, mouth clearly visible and unobstructed by hands. Same face and outfit throughout. Single continuous shot, no cuts, no text.
```

# Beyond TV Movie & Show Review Template

Use this template to draft written and video reviews for Beyond TV.

> **How to publish:** Once your review is ready, copy its fields into `frontend/web/beyond-tv/data/reviews.json` keyed by the title's catalog `slug` (from `frontend/web/beyond-tv/data/catalog.json`) and set `"status": "published"`.

---

## Metadata
- **Title:**
- **Catalog Slug:**
- **Year:**
- **Where to Watch:** *(e.g. Free on Tubi / Pluto TV link, local library, or Beyond TV Original)*
- **Score (0–10):**
- **One-Line Verdict:**
- **Reviewer:** Beyond TV
- **Published Date:** YYYY-MM-DD

---

## Written Review

### Spoiler-Free Summary
*(2–3 sentences setting up the premise without giving away twists.)*

### Full Review Body
*(Write 2–4 paragraphs. In `reviews.json`, separate paragraphs with blank lines `\n\n`.)*

### What Works (Pros)
- 
- 
- 

### What Doesn't (Cons)
- 
- 

### Who It's For
*(e.g. Fans of 90s family comedies, late-night horror anthologies, etc.)*

---

## Video Review Script Outline
- **0:00 – 0:15 · Hook:** Open with the verdict tension or a standout moment that grabs attention.
- **0:15 – 0:45 · Premise:** Quick, spoiler-free setup of the movie/show and why we're reviewing it.
- **0:45 – 2:30 · 3 Talking Points:**
  1. *(Point 1 — e.g. Performances / Direction)*
  2. *(Point 2 — e.g. Standout scene / Music / Craft)*
  3. *(Point 3 — e.g. What holds up or falls short)*
- **2:30 – 2:50 · Verdict & Score:** Deliver the final score out of 10 and who should watch it.
- **2:50 – 3:00 · CTA:** *"Check out the full review, trailer, and where to watch on Beyond TV."*

---

## Fair-Use Notes (Video Reviews)
- Use official posters, stills, short clips (a few seconds at a time), or official trailer excerpts **strictly for commentary and critique**.
- Never replay full unedited scenes or long continuous segments.
- Keep your own voiceover and on-screen commentary driving the video over any clips.
- Only link your own channel's video review in `"video_review_youtube_id"` inside `reviews.json`.

# CEO Hats - Functional Specification

## 1. Project Overview & Purpose

**Unscrapable Insight:** Warm up exercises for workshops are often fun but add little to the thinking. CEO Hats is a fun and safe way to explore what participants would do if they ran the company—through the lens of notable CEOs whose styles they can apply to their thinking.

"CEO Hats" is a mobile-first web application designed to catalyze creative and strategic thinking during offsites and workshops. It allows facilitators to set up live claiming sessions where participants or teams adopt the style of iconic business leaders to solve real-world organizational problems. 

### Crucial UX Principle
The app is strictly a provocation and roleplaying tool. In order to preserve physical, high-energy collaboration in the room, participants brainstorm and capture their ideas on **physical Post-it notes**, not inside the app.

---

## 2. Core User Experience

- **Mobile-First Interface:** Cards are presented in a Tinder-style stack optimized for mobile screen dimensions (portrait layout).
- **Interactive Gestures (Swiper):** Swiping left or right cycles through the available CEOs.
- **3D Card Flip:** Tapping the card flips it 180 degrees.
  - **Card Front:** Contains the CEO portrait, Name, Company, and Archetype Badge (e.g. "The Visionary Dictator").
  - **Card Back:** Contains background biography, core leadership style bullets, and strategic provocations.

---

## 3. Blended Provocation Formula (1+2 Formula)

To keep cognitive load low and brainstorming structured, each CEO card displays exactly three provocations:
- **1 Shared Provocation:** A core question that appears on every card (e.g. *What is the very first thing they would change about our customer experience?*).
- **2 Specific Provocations:** Custom questions based on the unique management style of that specific CEO (e.g. Satya Nadella: *Where in our business are we acting as 'know-it-alls' instead of 'learn-it-alls'?*).

---

## 4. Architecture & Multi-Tenancy

Built to run on a standard Apache/PHP hosting environment (e.g., Dreamhost VPS).
- **Database (Auth & Routing):** MySQL handles user registration, secure magic-link logins, and stores deck IDs mapped to specific users.
- **Data Store (Cards):** Flattened CSV files saved securely in `/data/` and mapped to their respective decks.
- **Sessions:** Temporary claiming sessions are created by facilitators. Teams join via a QR code and claim a CEO. Once claimed, that CEO is locked out for other teams in real-time.

---

## 5. AI-Assisted Deck Generation

Facilitators can generate completely custom CEO decks (e.g. specialized for healthcare, finance, or retail) using an LLM (ChatGPT/Claude).
The dashboard provides a copy-pasteable **Master Prompt Template** that produces structured CSV output matching the system headers:
`id,name,company,archetype,background,style_bullets,specific_prov_1,specific_prov_2,specific_prov_3,image_filename`

Facilitators save this output as a `.csv` file and upload it directly to their deck in the dashboard.

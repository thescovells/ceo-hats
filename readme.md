# CEO Hats - Strategy Workshop Catalyst

"CEO Hats" is a mobile-first web application designed to catalyze creative and strategic thinking during offsites and workshops. It allows facilitators to set up live claiming sessions where participants or teams adopt the style of iconic business leaders to solve real-world organizational problems.

## The Unscrapable Insight
> Warm-up exercises for strategy workshops are often fun but add little to the thinking. CEO Hats is a fun and safe way to explore what participants would do if they ran the company—through the lens of notable CEOs whose styles they can apply to their thinking.

---

## 1. Core Concept & Philosophy

- **Safe Roleplaying:** By adopting the persona of a celebrity business leader like Steve Jobs, Satya Nadella, or Melanie Perkins, participants bypass their internal editors and are granted permission to be ruthlessly simple, empathetic, purpose-driven, or maverick without personal career risk.
- **Physical Friction:** The app is purely a provocation and roleplaying tool. To preserve physical, high-energy collaboration in the room, participants brainstorm and capture their ideas on **physical Post-it notes**, not inside the app.
- **The Blended Provocation Formula (1+2):** Each card uses a strict 1+2 provocation structure to prevent cognitive overload:
  - **1 Shared Provocation:** A core question (customer experience / team structure) that appears on every single card to anchor the baseline.
  - **2 Specific Provocations:** Custom questions based on the unique management style of that specific CEO.

---

## 2. Technical Architecture

- **Backend:** PHP 8+
- **Database Routing & Auth:** MySQL handles user registration, secure magic-link logins, and stores deck IDs mapped to specific users.
- **SQLite Fallback:** Uses SQLite for local dev environment auto-configuration.
- **Data Store (Cards):** Flat CSV files saved securely in `/data/` and mapped to their respective decks via unique Deck IDs.
- **Real-Time Claiming:** Live sessions are created by facilitators. Teams scan a QR code to join. Once claimed, that CEO is locked out for other teams in real-time.

---

## 3. Workshop Facilitation Guide

1. **Form Teams:** Divide the workshop participants into small breakout groups (3-5 people per group). Give each group a stack of Post-its.
2. **Start Session:** The facilitator logs in to the Dashboard, selects a card deck, and clicks **Start Live Session**. Project the Live Monitor page on the main room screen.
3. **Rush & Claim:** Groups scan the QR code on the projector. They type in their team name, scroll through the available CEOs, and tap **Claim CEO**. Once claimed, that CEO card locks out for everyone else in real-time.
4. **Provocation Storming:** Teams flip their claimed card to view their provocations. They spend 10-15 minutes brainstorming ideas applying that specific CEO's style to their company problem.
5. **Harvesting:** Teams write their best ideas on physical Post-its and stick them to the wall.

---

## 4. AI Prompt Template (To Customise Cards)

Facilitators can generate completely custom CEO decks (e.g. specialized for healthcare, finance, or retail) using ChatGPT or Claude. Copy the template below, replace the bracketed context, and paste it into the LLM:

```text
You are an expert workshop facilitator. I am running a strategy session for [INSERT CLIENT/INDUSTRY CONTEXT HERE].

I need you to generate a CSV file containing 8 Celebrity CEOs. For each CEO, rewrite 'specific_prov_1' and 'specific_prov_2' so they apply the CEO's unique management style directly to my client's specific industry context and challenges.

The CSV MUST have the following exact headers: id,name,company,archetype,background,style_bullets,specific_prov_1,specific_prov_2,specific_prov_3,image_filename

Make sure style_bullets uses | to separate bullets. Do not put markdown styling outside the code block. Output only the raw CSV block.

CEOs to generate:
1. Steve Jobs (Apple) - The Visionary Dictator
2. Yvon Chouinard (Patagonia) - The Purpose-Driven Rebel
3. Satya Nadella (Microsoft) - The Empathetic Transformer
4. Melanie Perkins (Canva) - The Democratizer
5. Mary Barra (General Motors) - The Crisis Manager
6. Reed Hastings (Netflix) - The Radical Candor Champion
7. Indra Nooyi (PepsiCo) - The Design-Thinking Strategist
8. Richard Branson (Virgin) - The Maverick Delegator
```

Save the AI's output as a **.csv** file, then go to your dashboard and upload it directly to your custom deck.

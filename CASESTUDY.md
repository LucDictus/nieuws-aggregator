# Case study — Privacy-first nieuws-aggregator

## Portfolio / cv (Nederlands)

**Probleem.** Nieuws-apps met "lokaal nieuws" vragen doorgaans om exacte
GPS-locatie en bewaren die ook — onnodig privacygevoelig voor een functie die
alleen regionaal nieuws hoeft te tonen.

**Oplossing.** Ik bouwde een aggregator die RSS/Atom-feeds inleest en via een
REST API serveert, met een lokaal-nieuwsfilter dat **alleen op grof
regio-niveau** werkt. De browser zet een locatie client-side om naar een
provincie; ruwe coördinaten verlaten het toestel nooit en worden nergens
opgeslagen. Wie locatie weigert, kiest een regio via een dropdown. De regio komt
uitsluitend als request-parameter binnen — er is bewust geen gebruikers- of
locatietabel.

**Techstack.** Symfony 7.4 (Doctrine ORM, Serializer, HttpClient, tag-aware
Cache) met een robuuste feed-import (dedup op URL, foutafhandeling per bron) en
een Vue 3 + Vite + TypeScript + Tailwind-frontend met een rustige, editoriale
UI. Getest met PHPUnit (RSS 2.0 én Atom).

**Onderscheidend detail.** De privacy-vriendelijke locatie-aanpak: de coarsening
gebeurt in de client, de API weet nooit meer dan een provincie-slug, en er wordt
niets over de gebruiker opgeslagen.

## Portfolio / cv (English)

**Problem.** News apps' "local news" features typically request and store exact
GPS coordinates — needlessly privacy-invasive for a feature that only needs a
region.

**Solution.** A news aggregator that ingests RSS/Atom feeds and serves them via
a REST API, with a local-news filter that works at a **coarse region level
only**. The browser reduces a location to a province client-side; raw
coordinates never leave the device and are never stored. Users who decline
location pick a region from a dropdown. The region is passed per request only —
there is deliberately no user or location table.

**Stack.** Symfony 7.4 (Doctrine ORM, Serializer, HttpClient, tag-aware Cache)
with resilient feed importing (URL dedup, per-source error isolation) and a Vue 3
+ Vite + TypeScript + Tailwind frontend with a calm, editorial UI. Tested with
PHPUnit (both RSS 2.0 and Atom).

**Differentiator.** The privacy-first location approach: coarsening happens in
the client, the API never learns more than a province slug, and nothing about the
user is persisted.

You are a senior full-stack architect and UI/UX designer.

I already have an MVP plan for an indoor event mapping system, but I want to MODIFY it with the following changes:

---

## ⚠️ Required Changes

1. REMOVE Next.js completely.
2. Use Laravel 10 (PHP 8.2) + Blade ONLY (no frontend framework).
3. Use plain JavaScript + a canvas library (Konva or similar) inside Blade.
4. Everything must run on shared hosting (no Node.js, no build steps required on server).

---

## 🎯 Core Product (keep unchanged)

### Admin:

* Upload map image
* Draw zones (polygon)
* Each zone has:

  * name
  * type
  * description
* Edit/delete zones
* Save map
* Publish map
* List maps

### Visitor:

* View map
* Click zones → see details
* Optional search

---

## 🎨 IMPORTANT: UI/UX IMPROVEMENT

I want you to SIGNIFICANTLY improve the UI/UX and make it:

* Modern
* Clean
* Professional
* Easy for non-technical users
* Mobile responsive

---

## 🧠 What I need from you

### 1. Updated Architecture (Laravel + Blade only)

* Controllers
* Blade views structure
* JS integration approach

---

### 2. Improved Page Designs (VERY IMPORTANT)

Describe in detail the UI/UX for each page:

#### Admin:

* Login page
* Maps list page
* Create map page
* Map editor page (MOST IMPORTANT)

For the Map Editor:

* Layout (canvas + sidebar)
* Buttons placement (Add zone, Save, Publish)
* Zone list UI
* Editing experience

---

#### Public Page:

* Full map view
* Zone hover/click behavior
* Zone info popup design
* Search UI (if included)

---

### 3. UX Behavior Details

Explain clearly:

* How drawing zones should work step-by-step
* Hover effects
* Selected zone styling
* Error messages
* Empty states
* Loading states

---

### 4. Design System

Define:

* Color palette (use this brand):

  * #4d9b97
  * #4596cf
  * #31719d
  * #317c77
  * #e7c539

* Typography: Tajawal

* Button styles

* Cards

* Modals

* Spacing system

---

### 5. Blade Structure

Suggest:

* layouts/app.blade.php
* layouts/admin.blade.php
* components (navbar, sidebar, modal)
* pages structure

---

### 6. JavaScript Strategy

Explain how to:

* integrate Konva inside Blade
* handle drawing polygons
* manage state without React

---

### 7. Simplify if needed

* Keep everything SIMPLE (solo developer)
* Avoid over-engineering
* Focus on usability first

---

## 🎯 Goal

Transform the existing MVP plan into:

A clean, modern, and production-ready Laravel + Blade application
with excellent UI/UX and smooth user experience.

Make it feel like a real SaaS product (even if it is not multi-tenant yet).

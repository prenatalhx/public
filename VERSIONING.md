# 📋 Verzování webu GR◎◎VOLVER

## Systém verzování

### Semantic Versioning: X.Y.Z

```
X.Y.Z
│ │ └─ PATCH (drobné úpravy, UI tweaks, hotfixy)
│ └─── MINOR (nové funkce, nové sekce)
└───── MAJOR (redesign, zásadní změny)
```

### Build číslo: YYYY-MM-DD-popis

```
2026-03-13-zun-cta
│         │ └─ Krátký popis změny
│         └─── Den změny
└─────────── Rok-měsíc
```

## Pravidla pro logování

### ✅ VŽDY LOGOVAT:

- **Nové funkce** (tracking, modal, sekce)
- **Vizuální změny** (animace, styling, layout)
- **UX vylepšení** (CTA, buttony, interakce)
- **Bugfixy** které ovlivňují uživatele

### 🚫 NEMUSÍTE LOGOVAT:

- Změny v komentářích kódu
- Refactoring bez viditelných změn
- Změny v interních nástrojích (pokud nejsou důležité)

## Příklady verzování

### PATCH (Z+1) - Drobné úpravy
```
2.7.2 → 2.7.3  Přidán ZUN CTA text s animací
2.7.3 → 2.7.4  Opraven padding na mobile
2.7.4 → 2.7.5  Změna barvy hover efektu
```

### MINOR (Y+1) - Nové funkce
```
2.7.x → 2.8.0  Přidána nová sekce Gallery
2.8.x → 2.9.0  Implementace video lightboxu
```

### MAJOR (X+1) - Velké změny
```
2.x.x → 3.0.0  Kompletní redesign webu
```

## Workflow

1. **Provedete změnu** na webu
2. **Aktualizujete verzi** v index.html:
   ```html
   <span class="version-number">2.7.3</span>
   <span class="build-number">2026-03-13-zun-cta</span>
   ```
3. **Přidáte záznam** do stats.php → Historie verzí:
   ```php
   <div class="version-item">
       <div class="version-header">
           <span class="version-number">Verze 2.7.3</span>
           <span class="version-date">13. března 2026</span>
       </div>
       <div class="version-changes">
           <strong>Hlavní web:</strong>
           <ul>
               <li>Popis změny</li>
           </ul>
       </div>
   </div>
   ```
4. **Nahrajete** na server: `./upload.sh`

## Současná verze

**Verze:** 2.7.3
**Build:** 2026-03-13-zun-cta
**Datum:** 13. března 2026

### Změny v 2.7.3:
- ZUN Radio CTA: Přidán klikatelný text "👆 Nalaď kliknutím"
- Pulsing animace pro dotykový efekt
- Pill button styling se zlatým borderem
- Font: Space Grotesk bold

---

📌 **Tip:** Při větších úpravách během jednoho dne můžete použít suffixy:
- `2026-03-13-zun-cta`
- `2026-03-13-zun-cta-fix`
- `2026-03-13-zun-cta-fix2`

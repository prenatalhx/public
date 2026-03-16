# 🎛️ GR◎◎VOLVER – Groove Culture Festival

Oficiální web pro GROOVOLVER festival – 25. 4. 2026 | MeetFactory Praha

---

## 📁 Struktura projektu

```
groovolver/
├── index.html      # Hlavní HTML struktura
├── style.css       # Styling (disco-funk estetika)
├── script.js       # Interaktivní prvky a animace
├── upload.sh       # Script pro nahrání na server
├── images/         # Grafiky (banner, poster, flyery)
│   ├── banner.png
│   ├── groovevolver-deska-retus.png
│   ├── gv-vol.png
│   └── GV-*.png (individuální flyery)
└── README.md       # Tento soubor
```

---

## 🎨 Design features

- **Barevné schéma**: Tmavé pozadí s zlatými, růžovými a oranžovými akcenty
- **Grafiky**: Vinyl-themed design s profesionálními postery a flyery
- **Animace**: Rotující vinyl disky, světelné paprsky, parallax efekty
- **Background overlays**: Banner v hero sekci, dekorativní vinyl prvky
- **Galerie**: Interaktivní galerie s flyery jednotlivých umělců
- **Responsivní**: Plně přizpůsobivý design pro mobile i desktop
- **One-page**: Plynulý scroll mezi sekcemi
- **Open Graph**: Optimalizováno pro sdílení na sociálních sítích

---

## 🚀 Nahrání na server

### Možnost 1: Použití upload scriptu

```bash
cd /Users/ondrejsaga/groovolver
./upload.sh
```

Zadejte heslo pro `groovolver.cz@ftp.groovolver.cz` když se vás to zeptá.

### Možnost 2: Ruční SCP

```bash
# Nahrát hlavní soubory
scp -P 222 index.html style.css script.js groovolver.cz@ftp.groovolver.cz:~/

# Nahrát grafiky
scp -P 222 -r images groovolver.cz@ftp.groovolver.cz:~/
```

### Možnost 3: SFTP Client (FileZilla, Cyberduck, atd.)

**Nastavení připojení:**
- Host: `ftp.groovolver.cz`
- Port: `222`
- Protokol: `SFTP` (SSH File Transfer Protocol)
- Username: `groovolver.cz`
- Password: *vaše heslo*

Nahrajte tyto soubory:
- `index.html`
- `style.css`
- `script.js`

---

## 🧪 Lokální testování

Web je možné otestovat lokálně pomocí Python HTTP serveru:

```bash
cd /Users/ondrejsaga/groovolver
python3 -m http.server 8000
```

Pak otevřete v prohlížeči: http://localhost:8000

---

## 📋 Struktura webu (sekce)

1. **Hero** - Logo, datum, místo, CTA tlačítko (s banner overlay)
2. **Line-up** - Live kapely a DJs (zvýrazněný Skyline)
3. **Program** - Timeline večera (17:00 - 03:00)
4. **O festivalu** - Popis + hlavní poster
5. **Vizuály** - Galerie s flyery jednotlivých umělců
6. **Vstupenky** - Cenové vlny a CTA
7. **Místo konání** - MeetFactory + mapa
8. **Partneři** - Loga (TBD)
9. **Kontakt** - Email, produkce, sociální sítě

---

## ✏️ Úpravy obsahu

### Přidání log partnerů

V `index.html` najděte sekci `#partneri` a nahraďte placeholder content za loga partnerů.

### Změna ticketing linku

Najděte v `index.html`:
```html
<a href="#" class="cta-button primary">🎟 Koupit vstupenku</a>
```

A nahraďte `href="#"` za skutečný link na ticketing platformu.

### Přidání sociálních sítí

V sekci `#kontakt` najděte:
```html
<a href="#" class="social-link">Facebook</a>
<a href="#" class="social-link">Instagram</a>
```

A doplňte skutečné URL adresy.

### Změna mapy

V sekci `#misto` můžete upravit Google Maps embed URL pro přesnější lokaci MeetFactory.

### Úprava galerie

V sekci `#gallery` můžete přidat nebo odebrat flyery z galerie. Všechny grafiky jsou uložené v `images/` složce.

---

## 🎯 TODO po nahrání

- [x] Přidat grafiky (banner, poster, flyery) ✅
- [x] Vytvořit galerii vizuálů ✅
- [x] Přidat Open Graph meta tags ✅
- [x] Doplnit Facebook link ✅
- [ ] Doplnit ticketing link
- [ ] Doplnit Instagram a YouTube (až budou dostupné)
- [ ] Přidat loga partnerů
- [ ] Doplnit kontaktní telefon
- [ ] Otestovat web na mobilu
- [ ] Nastavit SSL certifikát (https://)
- [ ] Přidat Google Analytics (volitelné)

---

## 📞 Kontakt

**Email:** info@groovolver.cz
**Produkce:** Funkonix

---

## 🛠️ Technologie

- Vanilla HTML5, CSS3, JavaScript
- Žádné dependencies
- Plně responsivní
- Optimalizováno pro rychlé načítání

---

**Vytvořeno pro GROOVOLVER 2026** 🎛️

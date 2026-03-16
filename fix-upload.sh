#!/bin/bash

# Fix upload script - přesune soubory do správného webového adresáře

echo "🔍 Zjišťuji strukturu adresářů na serveru..."
echo ""

ssh -p 222 groovolver.cz@ftp.groovolver.cz << 'ENDSSH'
echo "📁 Aktuální obsah domovského adresáře:"
ls -la ~/

echo ""
echo "🌐 Hledám webový root adresář..."

# Zkontrolovat běžné webové adresáře
if [ -d "www" ]; then
    echo "✅ Nalezen adresář: ~/www/"
    TARGET="www"
elif [ -d "public_html" ]; then
    echo "✅ Nalezen adresář: ~/public_html/"
    TARGET="public_html"
elif [ -d "htdocs" ]; then
    echo "✅ Nalezen adresář: ~/htdocs/"
    TARGET="htdocs"
elif [ -d "web" ]; then
    echo "✅ Nalezen adresář: ~/web/"
    TARGET="web"
else
    echo "❌ Webový root adresář nenalezen!"
    echo "Dostupné adresáře:"
    ls -d */ 2>/dev/null || echo "Žádné podadresáře"
    exit 1
fi

echo ""
echo "📋 Přesouvám soubory do $TARGET/..."
echo ""

# Přesunout soubory
mv -v ~/index.html ~/$TARGET/ 2>/dev/null
mv -v ~/style.css ~/$TARGET/ 2>/dev/null
mv -v ~/script.js ~/$TARGET/ 2>/dev/null
mv -v ~/images ~/$TARGET/ 2>/dev/null

echo ""
echo "✅ Hotovo! Kontroluji obsah..."
ls -lh ~/$TARGET/

ENDSSH

echo ""
echo "🎉 Web by měl být nyní dostupný na http://groovolver.cz"

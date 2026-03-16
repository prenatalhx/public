#!/bin/bash

# Diagnostic script - zkontroluje strukturu serveru

echo "🔍 DIAGNOSTIKA SERVERU"
echo "====================="
echo ""

ssh -p 222 groovolver.cz@ftp.groovolver.cz << 'ENDSSH'

echo "1️⃣ Domovský adresář (~/):"
echo "─────────────────────────"
ls -lah ~/
echo ""

echo "2️⃣ Hledám webové adresáře:"
echo "─────────────────────────"
for dir in www public_html htdocs web httpdocs domains; do
    if [ -d ~/$dir ]; then
        echo "✅ Nalezen: ~/$dir/"
        if [ -f ~/$dir/index.html ]; then
            echo "   → obsahuje index.html"
        else
            echo "   → neobsahuje index.html"
        fi
    fi
done
echo ""

echo "3️⃣ Pokud je v ~/www/:"
echo "─────────────────────────"
if [ -d ~/www ]; then
    ls -lah ~/www/
else
    echo "Adresář ~/www/ neexistuje"
fi
echo ""

echo "4️⃣ Hledám naše soubory:"
echo "─────────────────────────"
find ~/ -name "index.html" -o -name "groovolver*" 2>/dev/null | head -20

ENDSSH

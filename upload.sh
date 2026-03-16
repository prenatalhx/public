#!/bin/bash

# Upload script pro GR◎◎VOLVER web
# Nahraje soubory na server přes SCP

echo "🎛️ Nahrávám soubory na server groovolver.cz..."
echo ""

# Webový root adresář
WEBROOT="/public_html"

# Upload hlavních souborů přes SCP na port 222
echo "📄 Nahrávám HTML, CSS, JS do $WEBROOT..."
scp -P 222 index.html style.css script.js groovolver.cz@ftp.groovolver.cz:$WEBROOT/

# Upload PHP souborů (analytics)
echo "🔧 Nahrávám PHP soubory (analytics)..."
scp -P 222 counter.php ticket-clicks.php zun-clicks.php tracking.php stats.php export-stats.php groovolver.cz@ftp.groovolver.cz:$WEBROOT/

# Upload images složky rekurzivně
echo "🖼️  Nahrávám grafiky..."
scp -P 222 -r images groovolver.cz@ftp.groovolver.cz:$WEBROOT/

# Upload audio složek (tracky + reklamy)
echo "🎵 Nahrávám audio soubory..."
scp -P 222 -r audio reklama groovolver.cz@ftp.groovolver.cz:$WEBROOT/

echo ""
echo "✅ Hotovo! Web by měl být nyní dostupný na http://groovolver.cz"

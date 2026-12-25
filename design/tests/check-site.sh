#!/usr/bin/env bash
# Server-HTML checks for the multipage site (PT at /, EN at /en/), fetched logged out.
# Usage: bash design/tests/check-site.sh   → PASS/FAIL lines, exit code = number of failures.
# Replaces check-lower-page.sh, which tested the former one-page homepage.
set -u
SITE="http://caf-anatolia-restaurant.local"
TMP="${TMPDIR:-/tmp}/ca-site-$$"; mkdir -p "$TMP"
FAILS=0
pass() { echo "PASS  $1"; }
fail() { echo "FAIL  $1"; FAILS=$((FAILS + 1)); }
check() { if eval "$2"; then pass "$1"; else fail "$1"; fi; }

# key | PT path | EN path
PAGES="home|/|/en/
about|/sobre-nos/|/en/about/
gallery|/galeria/|/en/gallery/
menu|/ementa/|/en/menu/
contact|/contacto/|/en/contact/
reservations|/reservas/|/en/reservations/
privacy|/privacidade/|/en/privacy/"

count() { grep -oE "$1" "$2" | wc -l | tr -d ' '; }
TITLES="$TMP/titles"; : > "$TITLES"

while IFS='|' read -r key pt en; do
	for lang in pt en; do
		if [ "$lang" = pt ]; then path=$pt; other=$en; html_lang=pt-PT; switch=lang-item-en; else path=$en; other=$pt; html_lang=en-GB; switch=lang-item-pt; fi
		f="$TMP/$key-$lang.html"
		code=$(curl -4 -s -m 60 -o "$f" -w '%{http_code}' "$SITE$path")
		label="$key/$lang ($path)"
		check "$label 200" '[ "$code" = 200 ]'
		check "$label one <h1>" '[ "$(count "<h1[ >]" "$f")" = 1 ]'
		check "$label one <main>" '[ "$(count "<main[ >]" "$f")" = 1 ]'
		check "$label one <footer> (#colophon)" '[ "$(count "<footer[ >]" "$f")" = 1 ] && grep -q "id=\"colophon\"" "$f"'
		check "$label html lang=$html_lang" 'grep -q "<html lang=\"$html_lang\"" "$f"'
		title=$(grep -oE '<title>[^<]*' "$f" | head -1 | sed 's/<title>//')
		echo "$title" >> "$TITLES"
		check "$label title names the restaurant: $title" 'echo "$title" | grep -q "Café Anatolia"'
		if [ "$key" != privacy ]; then
			check "$label meta description" 'grep -qE "<meta name=\"description\" content=\"[^\"]{40,}" "$f"'
			check "$label og:image" 'grep -q "<meta property=\"og:image\"" "$f"'
		fi
		check "$label canonical is itself" 'grep -q "<link rel=\"canonical\" href=\"$SITE$path\"" "$f"'
		check "$label hreflang points to the other language" 'grep -qE "<link rel=\"alternate\" href=\"$SITE$other\" hreflang" "$f"'
		check "$label language switch goes to the same page" 'grep -oE "$switch[^>]*>[[:space:]]*<a href=\"[^\"]*\"" "$f" | head -1 | grep -q "href=\"$SITE$other\""'
		if [ "$key" != privacy ]; then
			check "$label nav marks the current page" 'grep -qE "<a href=\"$SITE$path\" aria-current=\"page\"" "$f"'
		fi
		check "$label skip link to #content" 'grep -q "class=\"skip-link screen-reader-text\"" "$f"'
		check "$label no old fonts or placeholders" '! grep -qiE "Caprasimo|lorem ipsum" "$f" && ! grep -qE "(^|[^A-Za-z])TODO([^A-Za-z]|$)" "$f"'
	done
done <<< "$PAGES"

dups=$(sort "$TITLES" | uniq -d | wc -l | tr -d ' ')
check "every page has its own title" '[ "$dups" = 0 ]'

# Page content that the journeys depend on
check "menu: Turkish and Portuguese panels" 'grep -q "id=\"menu-turco\"" "$TMP/menu-pt.html" && grep -q "id=\"menu-portugues\"" "$TMP/menu-pt.html"'
check "menu: posters can be enlarged and downloaded" '[ "$(count "class=\"cam-poster-link\"" "$TMP/menu-pt.html")" = 2 ] && [ "$(count "class=\"cam-download\"" "$TMP/menu-pt.html")" = 2 ]'
check "menu: order by phone" 'grep -q "href=\"tel:+351920409251\"" "$TMP/menu-pt.html"'
check "gallery: tiles open the viewer" '[ "$(count "class=\"[^\"]*ca-tile" "$TMP/gallery-pt.html")" -ge 6 ]'
check "reservations: booking app and phone" 'grep -q "id=\"ca-reserve-app\"" "$TMP/reservations-pt.html" && grep -q "href=\"tel:+351920409251\"" "$TMP/reservations-pt.html"'
check "contact: call and directions" 'grep -q "href=\"tel:+351920409251\"" "$TMP/contact-pt.html" && grep -q "google.com/maps/dir" "$TMP/contact-pt.html"'
check "home: old #anchors forward to the new pages" 'grep -q "menu-turco" "$TMP/home-pt.html" && grep -q "ca-reserve-app" "$TMP/home-pt.html"'

# Old links
loc=$(curl -4 -s -m 30 -o /dev/null -w '%{http_code} %{redirect_url}' "$SITE/?cab_ref=test")
check "old booking link /?cab_ref= → reservations ($loc)" 'echo "$loc" | grep -qE "^302 .*/reservas/\?cab_ref=test"'
for slug in about gallery contact reservations reservation book order; do
	res=$(curl -4 -s -L -m 30 -o /dev/null -w '%{http_code} %{url_effective}' "$SITE/$slug")
	check "old /$slug lands on a page ($res)" 'echo "$res" | grep -qE "^200 " && ! echo "$res" | grep -qE "$SITE/?$"'
done

rm -rf "$TMP"
echo "$FAILS failure(s)"
exit "$FAILS"

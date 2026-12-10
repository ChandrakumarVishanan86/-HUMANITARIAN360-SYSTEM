#!/bin/sh
# Regenerates database/seed.sql and the combined database/humanitarian360.sql export.
cd "$(dirname "$0")/.." || exit 1
php tools/generate_seed.php || exit 1
{ echo "-- HUMANITARIAN360 complete database export: structure + demonstration data"; echo "-- Import with phpMyAdmin (Import tab) or:  mysql -u root < humanitarian360.sql"; echo; cat database/schema.sql; echo; cat database/seed.sql; } > database/humanitarian360.sql
echo "database/humanitarian360.sql rebuilt"

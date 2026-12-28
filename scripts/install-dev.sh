#!/bin/sh
# Copies the working tree into the development wiki's skins folder.
# The home folder is closed to the web server, so the wiki cannot use the repository directly.
set -e
src=$(cd "$(dirname "$0")/.." && pwd)
dest=${1:?Usage: install-dev.sh /path/to/mediawiki/skins/Crosswalk [owner:group]}
owner=${2:-$(id -un):$(id -gn)}
php "$src/scripts/check-styles.php" "$(dirname "$(dirname "$dest")")"
find "$src/src" -name '*.php' -exec php -l {} + > /dev/null
python3 -m json.tool "$src/skin.json" > /dev/null
sudo rsync -a --delete --chown="$owner" --chmod=D755,F644 \
	--exclude=.git --exclude=node_modules --exclude=vendor --exclude=tests "$src/" "$dest/"
echo "Installed to $dest"

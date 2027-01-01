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
# The copy has no .git folder, so this file tells Special:Version the commit it is based on.
if head=$(git -C "$src" rev-parse HEAD 2>/dev/null); then
	branch=$(git -C "$src" rev-parse --abbrev-ref HEAD)
	date=$(git -C "$src" show -s --format=%ct HEAD)
	# Without a name or password that may be in the address
	url=$(git -C "$src" config --get remote.origin.url | sed 's#^\(https*://\)[^/@]*@#\1#' || true)
	printf '{ "head": "refs/heads/%s", "headSHA1": "%s", "headCommitDate": %s, "branch": "%s", "remoteURL": "%s" }\n' \
		"$branch" "$head" "$date" "$branch" "$url" | sudo tee "$dest/gitinfo.json" > /dev/null
	sudo chown "$owner" "$dest/gitinfo.json"
	sudo chmod 644 "$dest/gitinfo.json"
fi
echo "Installed to $dest"

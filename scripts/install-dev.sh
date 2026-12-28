#!/bin/sh
# Copies the working tree into the development wiki's skins folder.
# The home folder is closed to the web server, so the wiki cannot use the repository directly.
set -e
src=$(cd "$(dirname "$0")/.." && pwd)
dest=${1:-/opt/htdocs/mediawiki/skins/Crosswalk}
sudo rsync -a --delete --chown=meza-ansible:apache --chmod=D755,F644 \
	--exclude=.git --exclude=node_modules --exclude=vendor --exclude=tests "$src/" "$dest/"
echo "Installed to $dest"

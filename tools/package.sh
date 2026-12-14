#!/bin/sh
set -eu

cd "$(dirname "$0")/.."
root=$(pwd)
scoper=${PHP_SCOPER:?Set PHP_SCOPER to the path of the PHP-Scoper 0.19.0 PHAR}
build_php=${BUILD_PHP:-php}
output=${1:-"$root/output/pelican-pdf-product-sheets.zip"}
case "$output" in
	/*) ;;
	*) output="$root/$output" ;;
esac

composer install --no-dev --prefer-dist --no-interaction
work=$(mktemp -d "${TMPDIR:-/tmp}/pelican-package.XXXXXXXX")
trap 'rm -rf "$work"' EXIT HUP INT TERM
slug=pelican-pdf-product-sheets
stage="$work/$slug"
mkdir -p "$stage/vendor/composer"
cp -R assets blocks src templates "$stage/"
cp pelican-pdf-product-sheets.php readme.txt README.md CHANGELOG.md LICENSE uninstall.php composer.json composer.lock "$stage/"
mkdir "$stage/docs"
for doc in docs/*.md; do
	case "$doc" in
		docs/PRO-*) continue ;;
	esac
	cp "$doc" "$stage/docs/"
done
cp docs/DEJAVU-LICENSE.txt "$stage/docs/"
# Keep the notice with the other documentation in the installed plugin.
sed -e 's|](LICENSE)|](../LICENSE)|g' -e 's|](composer.lock)|](../composer.lock)|g' \
	-e 's|](docs/|](|g' -e 's|](vendor/|](../vendor/|g' THIRD-PARTY-LICENSES.md > "$stage/docs/THIRD-PARTY-LICENSES.md"
sed 's|](THIRD-PARTY-LICENSES.md)|](docs/THIRD-PARTY-LICENSES.md)|g' README.md > "$stage/README.md"

cp -R vendor/dompdf vendor/masterminds vendor/sabberworm "$stage/vendor/"
rm -f "$stage/vendor/dompdf/dompdf/phpunit.xml" "$stage/vendor/masterminds/html5/bin/entities.php"
# The Classic renderer uses DejaVu. Omit Adobe AFMs and their font map entries.
fonts="$stage/vendor/dompdf/dompdf/lib/fonts"
rm "$fonts/"*.afm "$fonts/mustRead.html"
"$build_php" -r '
	$path = $argv[1];
	$fonts = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
	$fonts = array_intersect_key($fonts, array_flip(["dejavu sans", "dejavu serif", "dejavu sans mono"]));
	if (count($fonts) !== 3 || false === file_put_contents($path, json_encode($fonts, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT) . PHP_EOL)) {
		exit(1);
	}
' "$fonts/installed-fonts.dist.json"
cp vendor/composer/ClassLoader.php vendor/composer/LICENSE "$stage/vendor/composer/"
"$build_php" "$scoper" scope --working-dir="$stage" --output-dir="$work/scoped" --config="$root/tools/scoper.inc.php" \
	--php-version=8.1 --quiet --no-interaction \
	vendor/dompdf vendor/masterminds vendor/sabberworm vendor/composer/ClassLoader.php src/PDF/DompdfEngine.php
cp -R "$work/scoped/." "$stage/"
cp "$root/tools/package-autoload.php" "$stage/vendor/autoload.php"

"${TEST_PHP:-php}" -d memory_limit=128M "$root/tests/run.php" "$stage" "$root/vendor/autoload.php"
mkdir -p "$(dirname "$output")"
(
	cd "$work"
	# Stable timestamps and entry order make runs from the same inputs reproducible.
	find "$slug" -type f -exec touch -t 200001010000 {} +
	find "$slug" -type f | LC_ALL=C sort | zip -q -X "$work/plugin.zip" -@
)
mv "$work/plugin.zip" "$output"
printf '%s\n' "$output"

if [ -n "${SOURCE_ZIP:-}" ]; then
	case "$SOURCE_ZIP" in
		/*) source_zip=$SOURCE_ZIP ;;
		*) source_zip="$root/$SOURCE_ZIP" ;;
	esac
	mkdir -p "$(dirname "$source_zip")"
	source_stage="$work/source/$slug"
	mkdir -p "$source_stage"
	cp -R assets blocks docs src templates tests tools "$source_stage/"
	find "$source_stage/docs" -type f -name 'PRO-*.md' -delete
	cp pelican-pdf-product-sheets.php uninstall.php composer.json composer.lock phpcs.xml.dist \
		readme.txt README.md CHANGELOG.md LICENSE THIRD-PARTY-LICENSES.md "$source_stage/"
	(
		cd "$work/source"
		find "$slug" -type f -exec touch -t 200001010000 {} +
		find "$slug" -type f | LC_ALL=C sort | zip -q -X "$work/source.zip" -@
	)
	mv "$work/source.zip" "$source_zip"
	printf '%s\n' "$source_zip"
fi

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
mkdir -p "$stage/vendor/composer" "$stage/docs"
cp -R assets blocks src templates "$stage/"
cp pelican-pdf-product-sheets.php uninstall.php readme.txt LICENSE composer.json composer.lock "$stage/"
cp THIRD-PARTY-LICENSES.md "$stage/THIRD-PARTY-LICENSES.txt"
cp docs/DEJAVU-LICENSE.txt "$stage/docs/"

cp -R vendor/dompdf vendor/masterminds vendor/sabberworm "$stage/vendor/"
# Retain upstream author credits as plain text in the installation archive.
mv "$stage/vendor/dompdf/dompdf/AUTHORS.md" "$stage/vendor/dompdf/dompdf/AUTHORS.txt"
mv "$stage/vendor/dompdf/php-svg-lib/AUTHORS.md" "$stage/vendor/dompdf/php-svg-lib/AUTHORS.txt"
find "$stage/vendor" -type f \( \
	-name 'README.md' -o -name 'CHANGELOG.md' -o -name 'RELEASE.md' -o \
	-name 'SECURITY.md' -o -name 'UPGRADING.md' -o -name 'composer.json' \
\) -delete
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

archive_files() {
	find "$slug" \( -iname '.codex' -o -iname '.agents' \) -prune -o \
		-type f ! -iname 'AGENTS.md' ! -iname 'CODEX.md' ! -name '.DS_Store' "$@" -print
}

mkdir -p "$(dirname "$output")"
(
	cd "$work"
	# Stable timestamps and entry order make runs from the same inputs reproducible.
	find "$slug" -type f -exec touch -t 200001010000 {} +
	archive_files ! -iname '*.md' | LC_ALL=C sort | zip -q -X "$work/plugin.zip" -@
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
		archive_files | LC_ALL=C sort | zip -q -X "$work/source.zip" -@
	)
	mv "$work/source.zip" "$source_zip"
	printf '%s\n' "$source_zip"
fi

# Third-party licenses

Pelican source is distributed under [GPL-3.0-or-later](LICENSE). The bundled components retain their original licenses. Package source URLs and exact revisions appear under `source` in [composer.lock](composer.lock). The scoped library files are readable PHP. The [development guide](docs/DEVELOPMENT.md) describes the build.

| Component | Release | License and notice |
| --- | --- | --- |
| Dompdf | 3.1.6 | LGPL-2.1 declaration and [license](vendor/dompdf/dompdf/LICENSE.LGPL) |
| PHP FontLib | 1.0.2 | LGPL-2.1-or-later and [license](vendor/dompdf/php-font-lib/LICENSE) |
| PHP SvgLib | 1.0.2 | LGPL-3.0-or-later and [license](vendor/dompdf/php-svg-lib/LICENSE) |
| Masterminds HTML5 | 2.13.0 | MIT and [license](vendor/masterminds/html5/LICENSE.txt) |
| Sabberworm PHP CSS Parser | 9.5.0 | MIT and [license](vendor/sabberworm/php-css-parser/LICENSE) |
| Composer ClassLoader | 2.8.9 build reference | MIT and [license](vendor/composer/LICENSE) |
| DejaVu font files and metrics shipped by Dompdf | Dompdf 3.1.6 distribution | [Bitstream Vera, Arev and DejaVu notices](docs/DEJAVU-LICENSE.txt). [Font project and source](https://github.com/dejavu-fonts/dejavu-fonts) |
| sRGB2014 color profile | Dompdf 3.1.6 distribution | [ICC distribution notice](vendor/dompdf/dompdf/lib/res/sRGB2014.icc.LICENSE) |

The production build omits the Adobe core-font AFM files and their font-map entries. The unmodified upstream Composer installation used for development also contains those files under the notice in `vendor/dompdf/dompdf/lib/fonts/mustRead.html`.

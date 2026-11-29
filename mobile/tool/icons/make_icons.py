"""Generate launcher icons for the Flutter app (Android, iOS, web) and the dashboard favicon
from the company's logo mark (blue on white).

Run from the repository root (needs Pillow):
    python3 mobile/tool/icons/make_icons.py mobile/tool/icons/mark.png mobile admin
"""
import json
import pathlib
import sys

from PIL import Image

MARK = Image.open(sys.argv[1]).convert('RGBA')
APP = pathlib.Path(sys.argv[2])            # mobile/
ADMIN = pathlib.Path(sys.argv[3])          # admin/
WHITE = (255, 255, 255, 255)


def icon(size, mark_width, background=WHITE, rgb=False):
    """Square icon with the mark centred, mark_width as a share of the icon width."""
    canvas = Image.new('RGBA', (size, size), background or (0, 0, 0, 0))
    w = max(1, round(size * mark_width))
    h = max(1, round(MARK.height * w / MARK.width))
    mark = MARK.resize((w, h), Image.LANCZOS)
    canvas.alpha_composite(mark, ((size - w) // 2, (size - h) // 2))
    return canvas.convert('RGB') if rgb else canvas


res = APP / 'android/app/src/main/res'
# Legacy square icons (pre-Android 8 launchers).
for folder, px in {'mdpi': 48, 'hdpi': 72, 'xhdpi': 96, 'xxhdpi': 144, 'xxxhdpi': 192}.items():
    icon(px, 0.66).save(res / f'mipmap-{folder}/ic_launcher.png', optimize=True)
# Adaptive icon foreground (108dp canvas). The mark's diagonal stays inside the 66dp safe circle.
for folder, px in {'mdpi': 108, 'hdpi': 162, 'xhdpi': 216, 'xxhdpi': 324, 'xxxhdpi': 432}.items():
    icon(px, 0.50, background=None).save(res / f'mipmap-{folder}/ic_launcher_foreground.png', optimize=True)

# iOS: opaque, every size listed in Contents.json.
ios = APP / 'ios/Runner/Assets.xcassets/AppIcon.appiconset'
for image in json.loads((ios / 'Contents.json').read_text())['images']:
    px = round(float(image['size'].split('x')[0]) * int(image['scale'].rstrip('x')))
    icon(px, 0.64, rgb=True).save(ios / image['filename'], optimize=True)

# Web (PWA): regular, maskable (80% safe zone) and favicon.
web = APP / 'web'
for px in (192, 512):
    icon(px, 0.66).save(web / f'icons/Icon-{px}.png', optimize=True)
    icon(px, 0.56).save(web / f'icons/Icon-maskable-{px}.png', optimize=True)
icon(32, 0.92, background=None).save(web / 'favicon.png', optimize=True)

# Dashboard tab icon.
icon(64, 0.92, background=None).save(ADMIN / 'public/favicon.png', optimize=True)
print('done')

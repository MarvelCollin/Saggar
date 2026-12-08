import sys
from pathlib import Path
import cv2

source, target = Path(sys.argv[1]), Path(sys.argv[2])
target.mkdir(parents=True, exist_ok=True)
for png in sorted(source.glob('*.png')):
    out = target / (png.stem + '.webp')
    if out.exists() and out.stat().st_mtime > png.stat().st_mtime:
        continue
    image = cv2.imread(str(png), cv2.IMREAD_COLOR)
    clean = cv2.fastNlMeansDenoisingColored(image, None, 3, 3, 5, 15)
    cv2.imwrite(str(out), clean, [cv2.IMWRITE_WEBP_QUALITY, 84])
    print(out.name, out.stat().st_size // 1024, 'KB')

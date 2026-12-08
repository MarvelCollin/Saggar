import sys
from PIL import Image

source, stem, *sizes = sys.argv[1:]
layer = Image.open(source).convert('RGBA')
image = Image.alpha_composite(Image.new('RGBA', layer.size, (46, 15, 6, 255)), layer).convert('RGB')
for size in map(int, sizes):
    height = round(image.height * size / image.width)
    out = f'{stem}-{size}.webp'
    image.resize((size, height), Image.LANCZOS).save(out, 'WEBP', quality=80, method=6)
    print(out, height)

import sys
from io import BytesIO
from fontTools.ttLib import TTFont
from PIL import Image, ImageDraw, ImageFont

font_path, out = sys.argv[1], sys.argv[2]
font = TTFont(font_path)
font.flavor = None
buffer = BytesIO()
font.save(buffer)
buffer.seek(0)
size = 512
image = Image.new('RGB', (size, size), (46, 15, 6))
draw = ImageDraw.Draw(image)
face = ImageFont.truetype(buffer, 680)
box = draw.textbbox((0, 0), 's', font=face)
x = (size - (box[2] - box[0])) / 2 - box[0]
y = (size - (box[3] - box[1])) / 2 - box[1]
draw.text((x, y), 's', font=face, fill=(195, 212, 203))
image.save(out, 'PNG', optimize=True)
print(out)

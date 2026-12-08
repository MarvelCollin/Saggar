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
scale = 2
width, height = 600 * scale, 120 * scale
image = Image.new('RGB', (width, height), (46, 15, 6))
draw = ImageDraw.Draw(image)
face = ImageFont.truetype(buffer, 84 * scale)
box = draw.textbbox((0, 0), 'saggar', font=face)
x = (width - (box[2] - box[0])) / 2 - box[0]
y = (height - (box[3] - box[1])) / 2 - box[1] - 6 * scale
draw.text((x, y), 'saggar', font=face, fill=(195, 212, 203))
image.save(out, 'PNG', optimize=True)
print(out)

import sys
import numpy as np
import cv2

black_path, white_path, out_path = sys.argv[1], sys.argv[2], sys.argv[3]
width = int(sys.argv[4]) if len(sys.argv) > 4 else 800
black = cv2.imread(black_path, cv2.IMREAD_COLOR).astype(np.float32) / 255
white = cv2.imread(white_path, cv2.IMREAD_COLOR).astype(np.float32) / 255
black = cv2.fastNlMeansDenoisingColored((black * 255).astype(np.uint8), None, 3, 3, 5, 15).astype(np.float32) / 255
backdrop = np.median(white[:8, :8].reshape(-1, 3), axis=0)
alpha = 1 - np.clip((white - black).mean(axis=2) / max(backdrop.mean(), 1e-3), 0, 1)
alpha = np.where(alpha < 0.02, 0, alpha)
colour = np.clip(black / np.maximum(alpha[..., None], 1e-3), 0, 1)
rgba = np.dstack([colour, alpha])
ys, xs = np.nonzero(alpha > 0.02)
pad = 8
rgba = rgba[max(ys.min() - pad, 0):ys.max() + pad, max(xs.min() - pad, 0):xs.max() + pad]
scale = width / rgba.shape[1]
rgba = cv2.resize(rgba, (width, round(rgba.shape[0] * scale)), interpolation=cv2.INTER_AREA)
cv2.imwrite(out_path, (rgba * 255).round().astype(np.uint8), [cv2.IMWRITE_WEBP_QUALITY, 86])
print(out_path, rgba.shape[1], 'x', rgba.shape[0])

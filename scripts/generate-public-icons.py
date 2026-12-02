"""Generate the code-native open-book mark as PNG; no external assets or services."""
from pathlib import Path
import math
import struct
import zlib

ROOT = Path(__file__).resolve().parent.parent / 'public' / 'icons'
ROOT.mkdir(parents=True, exist_ok=True)

def bezier(a, b, c, d):
    return [tuple((1-t)**3*a[j]+3*(1-t)**2*t*b[j]+3*(1-t)*t*t*c[j]+t**3*d[j] for j in (0, 1)) for t in [i/300 for i in range(301)]]

curves = bezier((256,356),(230,283),(139,275),(114,142)) + bezier((114,142),(205,142),(247,192),(256,250))
curves += [(512-x,y) for x,y in curves] + [(256,y) for y in range(250,357)]
for size in (192,512):
    pixels = bytearray([20,53,69] * size * size)
    radius = 11*size/512
    for px,py in curves:
        cx,cy = px*size/512,py*size/512
        for y in range(max(0,int(cy-radius)), min(size,math.ceil(cy+radius))):
            for x in range(max(0,int(cx-radius)), min(size,math.ceil(cx+radius))):
                distance = math.hypot(x+.5-cx,y+.5-cy)
                if distance <= radius:
                    alpha = min(1, radius-distance)
                    idx = (y*size+x)*3
                    for j,target in enumerate((247,211,153)):
                        pixels[idx+j] = max(pixels[idx+j], int((20,53,69)[j]*(1-alpha)+target*alpha))
    raw = b''.join(b'\x00' + pixels[y*size*3:(y+1)*size*3] for y in range(size))
    def chunk(kind, data):
        return struct.pack('!I',len(data))+kind+data+struct.pack('!I',zlib.crc32(kind+data)&0xffffffff)
    png = b'\x89PNG\r\n\x1a\n'+chunk(b'IHDR',struct.pack('!2I5B',size,size,8,2,0,0,0))+chunk(b'IDAT',zlib.compress(raw,9))+chunk(b'IEND',b'')
    (ROOT/f'app-{size}.png').write_bytes(png)
print('Public icons: 192 / 512 PNG')

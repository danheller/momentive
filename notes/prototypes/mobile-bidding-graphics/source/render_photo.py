import os, io, shutil, cairosvg
from PIL import Image
from scenes import ZIG, TILES
from scenes_photo import PHOTO
out=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','mobile-bidding-graphics','photo-variant')
os.makedirs(out+'/svg',exist_ok=True); os.makedirs(out+'/webp',exist_ok=True)
allx={**ZIG,**TILES,**PHOTO}
for name,fn in allx.items():
    s=fn()
    open(f'{out}/svg/{name}.svg','w').write(s)
    im=Image.open(io.BytesIO(cairosvg.svg2png(bytestring=s.encode(),scale=2))).convert('RGB')
    im.save(f'{out}/webp/{name}.webp','WEBP',quality=88); im.save(f'/tmp/p_{name}.png')
    print(name,im.size,os.path.getsize(f'{out}/webp/{name}.webp')//1024,'KB')
names=list(PHOTO)
ims=[Image.open(f'/tmp/p_{n}.png').resize((600,440)) for n in names]
sh=Image.new('RGB',(1210,890),'#888')
for i,im in enumerate(ims): sh.paste(im,((i%2)*610,(i//2)*450))
sh.save('/tmp/contact_p.png')

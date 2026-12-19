import os, io, cairosvg
from PIL import Image
from scenes import ZIG, TILES
out=os.path.join(os.path.dirname(__file__),'..','mobile-bidding-graphics'); os.makedirs(out+'/svg',exist_ok=True); os.makedirs(out+'/webp',exist_ok=True)
for name,fn in {**ZIG,**TILES}.items():
    s=fn()
    open(f'{out}/svg/{name}.svg','w').write(s)
    png=cairosvg.svg2png(bytestring=s.encode(),scale=2)
    im=Image.open(io.BytesIO(png)).convert('RGB')
    im.save(f'{out}/webp/{name}.webp','WEBP',quality=90)
    im.save(f'/tmp/{name}.png')
    print(name,im.size,os.path.getsize(f'{out}/webp/{name}.webp')//1024,'KB')
# contact sheet
names=list(ZIG)+list(TILES)
ims=[Image.open(f'/tmp/{n}.png').resize((600,int(600*Image.open(f'/tmp/{n}.png').height/Image.open(f'/tmp/{n}.png').width))) for n in names]
cols=3; rows=(len(ims)+cols-1)//cols
sheet=Image.new('RGB',(cols*610,rows*450),'#888')
for i,im in enumerate(ims): sheet.paste(im,((i%cols)*610,(i//cols)*450))
sheet.save('/tmp/contact.png')

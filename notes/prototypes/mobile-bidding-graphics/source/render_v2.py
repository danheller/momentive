import os, io, cairosvg
os.environ['NOBG']='1'
from PIL import Image
from scenes import ZIG, TILES
from scenes_photo import PHOTO
base=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','mobile-bidding-graphics','v2-no-backgrounds')
sets={'ui':{**ZIG,**TILES},'photo':{**ZIG,**TILES,**PHOTO}}
for k,d in sets.items():
    for sub in ('svg','webp'): os.makedirs(f'{base}/{k}/{sub}',exist_ok=True)
    for name,fn in d.items():
        s=fn(); open(f'{base}/{k}/svg/{name}.svg','w').write(s)
        im=Image.open(io.BytesIO(cairosvg.svg2png(bytestring=s.encode(),scale=2))).convert('RGBA')
        im.save(f'{base}/{k}/webp/{name}.webp','WEBP',quality=90)
        im.save(f'/tmp/v2_{k}_{name}.png')
        print(k,name,im.size,os.path.getsize(f'{base}/{k}/webp/{name}.webp')//1024,'KB')
# contact on white
def sheet(k,names,out):
    ims=[Image.open(f'/tmp/v2_{k}_{n}.png') for n in names]
    sh=Image.new('RGB',(1230,len(ims)//2*460+460),'#fff')
    for i,im in enumerate(ims):
        im=im.resize((600,int(600*im.height/im.width))); sh.paste(im,((i%2)*620,(i//2)*460),im)
    sh.save(out)
sheet('photo',['hero','z1-mobile-bidding','z2-catalog','z3-any-format','z4-checkout-reporting','z5-mobile-included','z6-silent-included','f1-donor-centered'],'/tmp/v2_contact.png')

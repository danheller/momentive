"""v3: designer photos (from Figma export) + restrained overlay cards, transparent background."""
import os, io, base64
os.environ['NOBG']='1'
import cairosvg
from PIL import Image
from lib import *

FIG='/sessions/brave-youthful-pasteur2bde62/mnt/givesmart/prototypes/figma-export-auctions-mobile-bidding/'
W,H=600,440

def photo(rel,x,y,w,h,fx=.5,fy=.5,r=20,zoom=1.0):
    im=Image.open(FIG+rel).convert('RGB')
    s=max(w/im.width,h/im.height)*zoom; nw,nh=im.width*s,im.height*s
    ox=min(max(fx*nw-w/2,0),nw-w); oy=min(max(fy*nh-h/2,0),nh-h)
    im=im.resize((round(nw*2),round(nh*2)),Image.LANCZOS).crop((round(ox*2),round(oy*2),round(ox*2+w*2),round(oy*2+h*2)))
    b=io.BytesIO(); im.save(b,'JPEG',quality=86); d=base64.b64encode(b.getvalue()).decode()
    cid=uid()
    o=shadow(x,y,w,h,r,1.0)
    o+=f'<clipPath id="{cid}"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}"/></clipPath>'
    o+=f'<image x="{x}" y="{y}" width="{w}" height="{h}" clip-path="url(#{cid})" preserveAspectRatio="none" href="data:image/jpeg;base64,{d}"/>'
    return o

def small_card(x,y,w,h,label,value,sub=None,vcol=INK,vsize=28):
    o=card(x,y,w,h,14)+t(x+18,y+26,label,12,600,MUTED)+t(x+18,y+26+vsize+4,value,vsize,700,vcol)
    if sub: o+=t(x+18,y+h-16,sub,11.5,600,MUTED)
    return o

# ---- hero: designer's hero pairing (woman + laptop, Napa package card, bidder badge)
def hero():
    o=photo('01-hero/07.jpg',150,24,400,392,.66,.35)
    # auction item card (left, overlapping photo)
    o+=card(24,236,236,150,14)
    o+=thumb_img('01-hero/03.png',36,248,212,86,.45)+t(36,358,'Napa Valley',12.5,700)+t(36,374,'Backroad & Railways · Pkg 100',10,600,MUTED)
    o+=rect(36,300,0,0,'#000')
    o+=t(248,374,'$3,520',15,700,ACC,'end')+t(248,358,'Top bid',10.5,600,MUTED,'end')
    # bidder badge
    o+=card(498,70,86,58,12,ACC)+t(541,96,'Bidder',12,600,'#fff','middle')+t(541,118,'#102',20,700,'#fff','middle')
    return svg(W,H,o)

def thumb_img(rel,x,y,w,h,fx=.5,r=8):
    im=Image.open(FIG+rel).convert('RGB')
    s=max(w/im.width,h/im.height); nw,nh=im.width*s,im.height*s
    ox=min(max(fx*nw-w/2,0),nw-w); oy=(nh-h)/2
    im=im.resize((round(nw*2),round(nh*2)),Image.LANCZOS).crop((round(ox*2),round(oy*2),round(ox*2+w*2),round(oy*2+h*2)))
    b=io.BytesIO(); im.save(b,'JPEG',quality=85); d=base64.b64encode(b.getvalue()).decode(); cid=uid()
    return f'<clipPath id="{cid}"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}"/></clipPath><image x="{x}" y="{y}" width="{w}" height="{h}" clip-path="url(#{cid})" preserveAspectRatio="none" href="data:image/jpeg;base64,{d}"/>'

# ---- z1 mobile bidding: golfers on a phone (designer pairing: mobile bidding & notifications)
def z1():
    o=photo('02-zigzag-1/02.png',24,28,450,384,.5,.4)
    o+=card(300,48,276,92,14)
    o+=f'<circle cx="332" cy="94" r="16" fill="{CORAL}"/>'+icon_badge(332,94,'bell','p').replace('rgba(255,255,255,.28)',CORAL)
    o+=t(360,84,'You’ve been outbid',13.5,700)+t(360,102,'Weekend Getaway · $450',11.5,600,MUTED)+t(360,124,'Tap to bid again',11.5,700,ACC)
    return svg(W,H,o)

# ---- z2 catalog management: two people at a laptop
def z2():
    o=photo('06-zigzag-5/02.jpg',130,28,450,384,.5,.45)
    o+=small_card(24,262,210,110,'Auction items','86','12 ready for pickup',INK,30)
    return svg(W,H,o)

# ---- z3 any format: event attendees with phones
def z3():
    o=photo('03-zigzag-2/02.jpg',24,28,450,384,.5,.42)
    o+=card(330,296,250,112,14)+t(348,322,'Bidders tonight',12,600,MUTED)+t(348,352,'148',28,700)
    o+=pill(348,366,64,20,'#d8f4ef')+t(380,380,'Online',10.5,700,'#0b6b60','middle')
    o+=pill(418,366,64,20,SOFT)+t(450,380,'In room',10.5,700,ACC,'middle')
    o+=bars(488,322,70,62,[.5,.7,.45,.85,1.0],6)
    return svg(W,H,o)

# ---- z4 checkout: cafe woman on phone (designer pairing: unified checkout & payments)
def z4():
    o=photo('04-zigzag-3/02.jpg',24,28,450,384,.55,.42)
    o+=card(310,52,266,74,14,ACC)
    o+=f'<circle cx="340" cy="89" r="14" fill="none" stroke="#fff" stroke-width="2"/>'+f'<path d="M333 89 l5 5 l9 -10" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>'
    o+=t(364,84,'Payment received',13.5,700,'#fff')+t(364,103,'$570.00 · Receipt sent',11.5,600,'#e2dcfa')
    return svg(W,H,o)

# ---- z5 mobile included: woman with phone and coffee
def z5():
    o=photo('01-hero/04.jpg',130,28,450,384,.7,.4)
    o+=card(24,70,248,96,14)+rect(24,70,248,26,ACC,14)+rect(24,84,248,12,ACC)+t(40,88,'Text message · now',11,700,'#fff')
    o+=t(40,118,'Welcome to the Spring Gala!',12.5,600)+t(40,136,'Tap to browse items and bid.',12.5,600)+t(40,154,'give.smart/gala',11.5,700,ACC)
    o+=card(24,300,200,70,14)+check(52,335,12)+t(74,331,'Checked in',13,700)+t(74,349,'Jordan M. · Paddle 214',10.5,600,MUTED)
    return svg(W,H,o)

# ---- z6 silent included: real GiveSmart dashboard in a laptop frame (honest reporting visual)
def z6():
    shot=Image.open(FIG+'05-zigzag-4-laptop/03.png').convert('RGB')
    sx,sy,sw,sh=60,70,480,246
    s=max(sw/shot.width,sh/shot.height); nw,nh=shot.width*s,shot.height*s
    im=shot.resize((round(nw*2),round(nh*2)),Image.LANCZOS).crop((0,0,sw*2,sh*2))
    b=io.BytesIO(); im.save(b,'JPEG',quality=88); d=base64.b64encode(b.getvalue()).decode(); cid=uid()
    o=shadow(sx-10,sy,sw+20,sh+10,16,1.2)+rect(sx-12,sy-12,sw+24,sh+24,'#1c1b29',16)
    o+=f'<clipPath id="{cid}"><rect x="{sx}" y="{sy}" width="{sw}" height="{sh}" rx="6"/></clipPath><image x="{sx}" y="{sy}" width="{sw}" height="{sh}" clip-path="url(#{cid})" preserveAspectRatio="none" href="data:image/jpeg;base64,{d}"/>'
    o+=f'<path d="M20 {sy+sh+14} h{sw+80} a6 6 0 0 1 -6 8 h{-(sw+68)} a6 6 0 0 1 -6 -8z" fill="#cfd0d8"/><rect x="{sx+sw/2-40}" y="{sy+sh+14}" width="80" height="5" rx="2.5" fill="#aeb0ba"/>'
    return svg(W,H,o)

V3={'hero':hero,'z1-mobile-bidding':z1,'z2-catalog':z2,'z3-any-format':z3,'z4-checkout-reporting':z4,'z5-mobile-included':z5,'z6-silent-included':z6}

if __name__=='__main__':
    out=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','mobile-bidding-graphics','v3-designer-photos')
    os.makedirs(out+'/webp',exist_ok=True); os.makedirs(out+'/svg',exist_ok=True)
    ims=[]
    for n,fn in V3.items():
        s=fn(); open(f'{out}/svg/{n}.svg','w').write(s)
        im=Image.open(io.BytesIO(cairosvg.svg2png(bytestring=s.encode(),scale=2))).convert('RGBA')
        im.save(f'{out}/webp/{n}.webp','WEBP',quality=90); ims.append(im); print(n,os.path.getsize(f'{out}/webp/{n}.webp')//1024,'KB')
    sh=Image.new('RGB',(1230,4*460),'#fff')
    for i,im in enumerate(ims):
        im=im.resize((600,440)); sh.paste(im,((i%2)*620,(i//2)*460),im)
    sh.save('/tmp/v3_contact.png')

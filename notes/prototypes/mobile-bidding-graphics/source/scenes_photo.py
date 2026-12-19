import base64, io, os
from PIL import Image
from lib import *
import scenes

IMG='/sessions/brave-youthful-pasteur2bde62/mnt/givesmart/app/public/wp-content/themes/momentive/assets/images/'

def photo(name,x,y,w,h,fx=.5,fy=.5,r=24,border=False):
    """cover-crop photo into (w,h) box; fx/fy = focal point (0-1) kept centered where possible"""
    im=Image.open(IMG+name).convert('RGB')
    s=max(w/im.width,h/im.height); nw,nh=im.width*s,im.height*s
    ox=min(max(fx*nw-w/2,0),nw-w); oy=min(max(fy*nh-h/2,0),nh-h)
    im=im.resize((round(nw*2),round(nh*2)),Image.LANCZOS).crop((round(ox*2),round(oy*2),round(ox*2+w*2),round(oy*2+h*2)))
    b=io.BytesIO(); im.save(b,'JPEG',quality=86); d=base64.b64encode(b.getvalue()).decode()
    cid=uid()
    o=shadow(x,y,w,h,r,1.6)
    o+=f'<clipPath id="{cid}"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}"/></clipPath>'
    o+=f'<image x="{x}" y="{y}" width="{w}" height="{h}" clip-path="url(#{cid})" preserveAspectRatio="none" href="data:image/jpeg;base64,{d}"/>'
    if border: o+=f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}" fill="none" stroke="#fff" stroke-width="3"/>'
    return o

W,H=600,440

def hero():
    o=photo('conference-check-in.webp',0,0,W,H,.5,.45,24,False)
    c,_=chip(24,34,'You’re outbid!','w','bell',12.5); o+=c
    o+=card(436,40,144,124,16)+t(450,66,'Auction goal',11.5,600,MUTED)+t(450,94,'$36,400',22,700)+t(450,112,'73% of $50,000',10.5,700,'#0f9a63')+progress(450,122,116,9,.73)+t(450,152,'148 bidders',10.5,600,MUTED)
    c,_=chip(34,372,'Bid placed','t','check',12.5); o+=c
    o+=card(400,300,176,92,16)+t(416,326,'Weekend Getaway',12.5,700)+t(416,344,'Your max bid',10.5,600,MUTED)+t(416,372,'$600',20,700)+pill(486,356,74,22,SOFT)+t(523,371,'Auto-bid',10.5,700,ACC,'middle')
    return svg(W,H,o,None)

def z1():
    o=photo('woman-smiling-at-her-phone.webp',250,24,326,392,.66,.35)
    o+=card(24,56,250,98,16)+rect(24,56,250,28,ACC,16)+rect(24,72,250,12,ACC)+t(40,75,'Text message · now',11.5,700,'#fff')
    o+=t(40,106,'You’ve been outbid on Weekend',12.5,600)+t(40,124,'Getaway. Tap to bid again:',12.5,600)+t(40,142,'give.smart/bid/214',12,700,ACC)
    c,_=chip(24,184,'Auto-bid up to $600','p','bolt',12.5); o+=c
    o+=card(24,252,226,130,16)+thumb(36,264,60,48,'sun',8)+t(108,282,'Weekend Getaway',12.5,700)+t(108,298,'Current bid $450',11,600,MUTED)
    o+=btn(36,326,202,38,'Bid $475',ACC,'#fff',13.5,11)
    return svg(W,H,o)

def z2():
    o=photo('purple-polo.webp',24,24,330,392,.48,.45)
    o+=card(268,64,314,250,18)
    o+=t(288,94,'Auction items',14,700)+pill(500,76,66,26,ACC,8)+t(533,93,'+ Add',11,700,'#fff','middle')
    rows=[('sun','Weekend Getaway','Ready'),('wine','Wine Night for 8','Ready'),('golf','Golf Foursome','Needs photo'),('art','Local Art Print','Pending')]
    for i,(k,n,s) in enumerate(rows):
        y=114+i*48
        o+=line(288,y,562,y)+thumb(288,y+8,36,32,k,6)+t(334,y+22,n,12,700)+t(334,y+37,'Procured',10,500,MUTED)
        col={'Ready':('#d8f4ef','#0b6b60'),'Needs photo':('#ffe5d6','#b4521f'),'Pending':(SOFT,ACC)}[s]
        o+=pill(480,y+14,82,20,col[0])+t(521,y+28,s,10,700,col[1],'middle')
    c,_=chip(300,346,'Packaged for pickup','w','check',12.5); o+=c
    c,_=chip(380,384,'Assigned: volunteers','p','check',11.5); o+=c if False else ''
    return svg(W,H,o)

def z4():
    o=photo('woman-uses-tablet.webp',246,24,330,392,.45,.4)
    o+=card(24,52,236,200,18)+t(44,82,'Receipt',12,600,MUTED)+t(44,112,'$570.00',26,700)+pill(176,90,64,22,'#d8f4ef')+t(208,105,'Paid',11,700,'#0b6b60','middle')
    for i,(n,a) in enumerate([('Weekend Getaway','$450'),('Wine Night','$120')]):
        y=130+i*32
        o+=line(44,y,240,y)+t(44,y+21,n,12.5,600)+t(240,y+21,a,12.5,700,INK,'end')
    o+=btn(44,200,196,36,'Checkout complete',ACC,'#fff',12.5,11)
    c,_=chip(32,276,'Receipt sent to bidder','w','send',12); o+=c
    o+=card(290,300,262,100,16)+t(308,326,'Total raised',11.5,600,MUTED)+t(308,356,'$72,400',24,700)
    o+=bars(450,320,86,60,[.4,.5,.46,.65,.8,.95],6)+'<path d="M310 378 l5 -9 l5 9z" fill="#0f9a63"/>'+t(326,378,'24% vs last year',10.5,700,'#0f9a63')
    return svg(W,H,o)

PHOTO={'hero':hero,'z1-mobile-bidding':z1,'z2-catalog':z2,'z4-checkout-reporting':z4}

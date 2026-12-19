from lib import *

W,H=600,440

def item_card(x,y,w,kind,name,bid,h=118):
    return rect(x,y,w,h,'#fff',12,f'stroke="{LINE}"')+thumb(x+6,y+6,w-12,h-50,kind,8)+t(x+10,y+h-24,name,11,700)+t(x+10,y+h-9,bid,10.5,600,MUTED)

# ---------- HERO ----------
def hero():
    ph=''
    ph+=t(16,44,'Spring Gala Auction',13,700)
    ph+=rect(16,54,150,26,'#fff',13,f'stroke="{LINE}"')+t(30,71,'Search items',11,500,MUTED)
    for i,c in enumerate(['All','Trips','Dining','Art']):
        ph+=pill(16+i*40+(0 if i<1 else 0),90,36,20,ACC if i==0 else SOFT)+t(34+i*40,104,c,10,700,'#fff' if i==0 else ACC,'middle')
    ph+=item_card(14,120,80,'sun','Getaway','$450',112)+item_card(100,120,80,'wine','Wine Night','$120',112)
    ph+=item_card(14,240,80,'golf','Golf Outing','$300',112)+item_card(100,240,80,'art','Art Print','$85',112)
    b=phone(205,28,194,384,ph)
    b+=chip(40,70,'You’ve been outbid!','c','bell',13)[0] if False else ''
    o=b
    # outbid alert (left top)
    c,_=chip(24,60,'You’re outbid!','w','bell',12.5); o+=c
    # max bid card (left bottom)
    o+=card(26,278,196,112,16)
    o+=t(42,304,'Set your max bid',12,600,MUTED)+t(42,334,'$600',26,700)+pill(120,316,86,22,SOFT)+t(163,331,'Auto-bid on',11,700,ACC,'middle')
    o+=progress(42,350,164,8,.62)+t(42,376,'Current bid $450',11.5,600,MUTED)
    # goal card (right)
    o+=card(396,110,176,130,16)
    o+=t(412,136,'Auction goal',12,600,MUTED)+t(412,166,'$36,400',24,700)+t(412,184,'73% of $50,000',11.5,600,'#0f9a63')
    o+=progress(412,196,144,10,.73)+t(412,226,'148 bidders · 212 bids',11,600,MUTED)
    # live bid chip right bottom
    c,_=chip(400,290,'Paddle raise $2,500','p','bolt',12); o+=c
    c,_=chip(420,340,'Bid placed','t','check',12.5); o+=c
    return svg(W,H,o)

# ---------- ZIG 1: mobile bidding ----------
def z1():
    ph=''
    ph+=thumb(0,0,178,140,'sun',0)
    ph+=t(14,168,'Weekend Getaway',15,700)+t(14,186,'Donated by Harbor Inn · Item 214',10.5,500,MUTED)
    ph+=t(14,222,'Current bid',10.5,600,MUTED)+t(14,248,'$450',26,700)
    ph+=pill(108,228,56,20,'#d8f4ef')+t(136,242,'Leading',10.5,700,'#0b6b60','middle')
    ph+=rect(14,262,150,34,'#fff',10,f'stroke="{LINE}"')+t(26,284,'Max bid',11.5,600,MUTED)+t(152,284,'$600',13,700,INK,'end')
    ph+=btn(14,306,150,40,'Bid $475',ACC,'#fff',14,12)
    ph+=t(89,366,'Next increment $25',10,500,MUTED,'middle')
    o=phone(60,26,194,388,ph)
    # text message notification
    o+=card(250,60,300,96,16)
    o+=rect(250,60,300,28,ACC,16)+rect(250,76,300,12,ACC)+t(266,79,'Text message · now',11.5,700,'#fff')
    o+=t(266,110,'You’ve been outbid on Weekend',12.5,600)+t(266,128,'Getaway. Tap to bid again:',12.5,600)+t(266,146,'give.smart/bid/214',12,700,ACC)
    o+=card(300,196,252,78,16)
    o+=t(318,224,'Your bids',12,600,MUTED)
    o+=check(326,250,9)+t(342,254,'Weekend Getaway',13,700)+t(536,254,'Winning',12,700,'#0f9a63','end')
    c,_=chip(300,312,'Auto-bid up to $600','p','bolt',12.5); o+=c
    c,_=chip(330,362,'Any phone, no app','w','check',12.5); o+=c
    return svg(W,H,o)

# ---------- ZIG 2: catalog dashboard ----------
def z2():
    o=card(30,48,400,300,18)
    o+=t(52,86,'Auction items',16,700)+pill(330,68,80,28,ACC,8)+t(370,87,'+ Add item',11.5,700,'#fff','middle')
    for i,(lbl,on) in enumerate([('All 86',1),('Trips 14',0),('Dining 22',0),('Art 18',0)]):
        o+=pill(52+i*84,104,76,22,ACC if on else SOFT)+t(90+i*84,119,lbl,10.5,700,'#fff' if on else ACC,'middle')
    rows=[('sun','Weekend Getaway','Harbor Inn','Ready'),('wine','Wine Tasting for 8','Vine & Co.','Ready'),('golf','Golf Foursome','Oak Hills','Needs photo'),('art','Local Art Print','M. Alvarez','Ready'),('gift','Spa Gift Basket','Bloom Spa','Pending')]
    for i,(k,n,d,s) in enumerate(rows):
        y=140+i*40
        o+=line(52,y-2,410,y-2)
        o+=thumb(52,y+3,30,28,k,6)+t(92,y+15,n,12.5,700)+t(92,y+30,'Donor: '+d,10.5,500,MUTED)
        col={'Ready':('#d8f4ef','#0b6b60'),'Needs photo':('#ffe5d6','#b4521f'),'Pending':(SOFT,ACC)}[s]
        o+=pill(322,y+8,88,20,col[0])+t(366,y+22,s,10.5,700,col[1],'middle')
    # side: catalog on a phone card
    o+=card(436,150,140,170,16)+t(450,174,'Packages',12,700,MUTED)
    o+=thumb(450,184,52,44,'wine',8)+thumb(508,184,52,44,'coffee',8)
    o+=t(450,252,'Date night',12.5,700)+t(450,268,'3 items · $240',11,600,MUTED)+btn(450,278,112,26,'Ready for pickup',SOFT,ACC,10.5,8)
    c,_=chip(56,372,'Assigned to Dana · volunteer','w','check',12); o+=c
    return svg(W,H,o,'bgw')

# ---------- ZIG 3: any format ----------
def z3():
    o=''
    labels=[('In person','Scan a QR code, bid from your seat','sun'),('Virtual','Bid from anywhere, chat built in','art'),('Hybrid','Room and remote bid together','golf')]
    xs=[40,214,388]
    for i,(l,s,k) in enumerate(labels):
        x=xs[i]
        o+=card(x,40,172,128,16)+rect(x+14,54,34,34,[ACC,TEAL,CORAL][i],10)
        o+=t(x+14,112,l,14.5,700)
        l1,l2={0:('Scan a QR code,','bid from your seat'),1:('Bid from anywhere,','chat built in'),2:('Room and remote','bid together')}[i]
        o+=t(x+14,129,l1,10.5,500,MUTED)+t(x+14,144,l2,10.5,500,MUTED)
        # icons
        cx,cy=x+31,71
        if i==0: o+=f'<rect x="{cx-9}" y="{cy-9}" width="7" height="7" fill="#fff"/><rect x="{cx+2}" y="{cy-9}" width="7" height="7" fill="#fff"/><rect x="{cx-9}" y="{cy+2}" width="7" height="7" fill="#fff"/><rect x="{cx+2}" y="{cy+2}" width="3" height="3" fill="#fff"/><rect x="{cx+6}" y="{cy+6}" width="3" height="3" fill="#fff"/>'
        if i==1: o+=f'<rect x="{cx-10}" y="{cy-7}" width="20" height="13" rx="2" fill="none" stroke="#fff" stroke-width="2"/><rect x="{cx-5}" y="{cy+8}" width="10" height="2" fill="#fff"/>'
        if i==2: o+=f'<circle cx="{cx-4}" cy="{cy}" r="7" fill="none" stroke="#fff" stroke-width="2"/><circle cx="{cx+5}" cy="{cy}" r="7" fill="none" stroke="#fff" stroke-width="2"/>'
    # connectors
    for x in (126,300,474):
        o+=f'<path d="M{x} 168 V196 H300 V214" fill="none" stroke="{ACC}" stroke-opacity=".5" stroke-width="2" stroke-dasharray="4 5"/>' if x!=300 else line(300,168,300,214,ACC+'80',2,'4 5')
    # shared leaderboard
    o+=card(110,214,380,196,18)
    o+=t(134,246,'One leaderboard · one checkout',13,700)+pill(398,230,70,22,'#d8f4ef')+t(433,245,'Live',11,700,'#0b6b60','middle')
    rowsd=[('1','Weekend Getaway','$450','In person'),('2','Golf Foursome','$410','Virtual'),('3','Wine Tasting','$320','Hybrid')]
    for i,(n,nm,b,src) in enumerate(rowsd):
        y=262+i*44
        o+=line(134,y,466,y)+f'<circle cx="148" cy="{y+22}" r="10" fill="{SOFT}"/>'+t(148,y+26,n,11,700,ACC,'middle')
        o+=t(168,y+20,nm,12.5,700)+t(168,y+34,src+' bidder',10.5,500,MUTED)+t(466,y+27,b,15,700,INK,'end')
    return svg(W,H,o)

# ---------- ZIG 4: checkout & reporting ----------
def z4():
    o=card(30,36,226,262,18)
    o+=t(50,68,'Receipt',12,600,MUTED)+t(50,98,'$570.00',28,700)
    o+=pill(166,76,72,22,'#d8f4ef')+t(202,91,'Paid',11.5,700,'#0b6b60','middle')
    for i,(n,a) in enumerate([('Weekend Getaway','$450'),('Wine Tasting','$120')]):
        y=126+i*34
        o+=line(50,y,238,y)+t(50,y+22,n,12.5,600)+t(238,y+22,a,12.5,700,INK,'end')
    o+=line(50,194,238,194)+t(50,216,'Card fee covered',12,600,MUTED)+check(228,211,8)
    o+=btn(50,234,188,40,'Checkout complete',ACC,'#fff',12.5,12)
    # report card
    o+=card(282,100,296,226,18)
    o+=t(302,132,'Total raised',12,600,MUTED)+t(302,164,'$72,400',28,700)+'<path d="M456 161 l5 -9 l5 9z" fill="#0f9a63"/>'+t(472,161,'24%',11.5,700,'#0f9a63')
    o+=bars(302,182,256,120,[.3,.42,.38,.55,.7,.64,.9],10)
    for i,l in enumerate(['Mon','Tue','Wed','Thu','Fri','Sat','Sun']):
        o+=t(272+i*(266-60)/6*1+ (266/7-10)/2 - i*0 + i*0 ,326,'',10)
    c,_=chip(330,356,'Receipt sent to bidder','w','send',12.5); o+=c
    c,_=chip(40,330,'Donation receipt sent','t','check',12.5); o+=c
    return svg(W,H,o,'bgw')

# ---------- ZIG 5: what's included w/ mobile bidding ----------
def z5():
    ph=t(16,42,'Messages',13,700)
    msgs=[('in','Welcome to the Spring Gala! Tap to browse items.'),('in','You’re outbid on Golf Foursome. Bid again?'),('out','Bid $325'),('ok','Bid placed · Winning')]
    y=58
    for k,m in msgs:
        if k=='in':
            ph+=rect(14,y,140,44,'#e6e2f8',14)+t(24,y+19,m[:22],10.5,500)+t(24,y+33,m[22:].strip(),10.5,500); y+=54
        elif k=='out':
            ph+=rect(100,y,70,28,ACC,14)+t(135,y+19,m,11.5,700,'#fff','middle'); y+=38
        else:
            ph+=rect(14,y,152,28,'#d8f4ef',14)+t(24,y+19,m,11.5,700,'#0b6b60'); y+=38
    ph+=btn(14,y+8,152,36,'Pay & checkout',INK,'#fff',12.5,11)+t(90,y+64,'Receipt will be emailed',10,500,MUTED,'middle')
    o=phone(210,26,190,388,ph)
    # left: check-in card
    o+=card(30,66,182,100,16)+t(46,92,'Check-in',12,600,MUTED)
    o+=f'<circle cx="62" cy="128" r="16" fill="{SOFT}"/>'+t(62,133,'JM',11.5,700,ACC,'middle')+t(88,124,'Jordan M.',13,700)+t(88,140,'Table 6 · Paddle 214',10.5,500,MUTED)
    o+=check(190,128,9)
    # right: donate/purchase
    o+=card(388,70,184,112,16)+t(404,96,'Add a donation',12,600,MUTED)
    for i,a in enumerate(['$25','$50','$100']):
        o+=rect(404+i*54,108,48,30,ACC if i==1 else '#fff',9,f'stroke="{ACC if i==1 else LINE}"')+t(428+i*54,128,a,12.5,700,'#fff' if i==1 else INK,'middle')
    o+=t(404,162,'Buy a raffle ticket · $20',11.5,600,MUTED)
    c,_=chip(34,214,'Text alerts on','p','bell',12.5); o+=c
    c,_=chip(396,238,'Self-checkout','w','check',12.5); o+=c
    c,_=chip(30,300,'Receipt emailed','t','send',12.5); o+=c
    c,_=chip(396,310,'Registered','w','check',12.5); o+=c
    return svg(W,H,o)

# ---------- ZIG 6: what's included w/ silent auctions ----------
def z6():
    o=card(36,46,290,224,18)
    o+=t(58,78,'Live auction display',12,700,MUTED)+pill(246,62,62,22,CORAL)+'<circle cx="262" cy="73" r="3" fill="#fff"/>'+t(284,77,'LIVE',10.5,700,'#fff','middle')
    o+=t(58,118,'$36,400',30,700)+t(58,138,'raised of $50,000',11.5,600,MUTED)
    o+=progress(58,150,246,12,.73)
    for i,(n,b) in enumerate([('Weekend Getaway','$450'),('Golf Foursome','$410'),('Wine Tasting','$320')]):
        y=178+i*30
        o+=line(58,y,304,y)+f'<circle cx="68" cy="{y+16}" r="8" fill="{SOFT}"/>'+t(68,y+20,str(i+1),10,700,ACC,'middle')+t(84,y+20,n,12,700)+t(304,y+20,b,12.5,700,INK,'end')
    # goal thermometer
    o+=card(352,46,120,214,18)+t(412,76,'Goal',12,700,MUTED,'middle')
    o+=thermo(396,90,32,116,.73)+t(412,240,'73%',16,700,INK,'middle')
    # printable sheet
    o+=f'<g transform="rotate(5 520 330)">'+card(430,214,128,168,6,'#fff',.9)+thumb(442,226,104,60,'sun',4)+t(442,306,'Weekend Getaway',11,700)+rect(442,314,92,5,'#e8e6f0',3)+rect(442,326,80,5,'#e8e6f0',3)+rect(442,338,88,5,'#e8e6f0',3)+t(442,368,'Min bid $200',10,700,ACC)+'</g>'
    c,_=chip(40,300,'Training for your team','w','check',12.5); o+=c
    c,_=chip(40,350,'Live support','p','bolt',12.5); o+=c
    c,_=chip(210,350,'Unlimited auctions','w','check',12.5); o+=c if False else ''
    return svg(W,H,o,'bgw')

ZIG={'hero':hero,'z1-mobile-bidding':z1,'z2-catalog':z2,'z3-any-format':z3,'z4-checkout-reporting':z4,'z5-mobile-included':z5,'z6-silent-included':z6}

# ======================= FEATURE TILES (600x340) =======================
TW,TH=600,340

def f1():  # Donor-centered bidding
    ph=thumb(0,0,178,100,'sun',0)+t(14,128,'Weekend Getaway',14,700)+t(14,148,'Your bid',10.5,600,MUTED)+t(14,172,'$475',24,700)+btn(14,186,150,36,'Pay now',ACC,'#fff',13,11)+t(89,244,'Secure card checkout',10,500,MUTED,'middle')
    o=phone(60,36,194,300,ph)
    c,_=chip(286,64,'You’re outbid!','c','bell'); o+=c
    o+=card(300,120,240,84,16)+t(318,146,'Self-checkout',12,600,MUTED)+t(318,176,'$570.00',22,700)+pill(450,158,74,22,'#d8f4ef')+t(487,173,'Paid',11,700,'#0b6b60','middle')
    c,_=chip(330,232,'Thank-you sent','t','check'); o+=c
    return svg(TW,TH,o)

def f2():  # Personalized text communication
    ph=t(16,42,'Messages',13,700)
    ph+=rect(14,56,150,48,'#e6e2f8',14)+t(24,76,'You’re outbid on Golf',10.5,500)+t(24,92,'Foursome. Bid again?',10.5,500)
    ph+=rect(96,114,68,28,ACC,14)+t(130,133,'Bid $325',11,700,'#fff','middle')
    ph+=rect(14,152,150,28,'#d8f4ef',14)+t(24,171,'Bid placed · Winning',11,700,'#0b6b60')+rect(14,192,150,48,'#e6e2f8',14)+t(24,212,'Auction closes in 10 min.',10.5,500)+t(24,228,'Last chance to bid!',10.5,500)
    o=phone(206,36,190,300,ph)
    c,_=chip(30,86,'Welcome text','p','send'); o+=c
    c,_=chip(30,150,'Outbid alerts','w','bell'); o+=c
    c,_=chip(30,214,'Winner notice','t','check'); o+=c
    o+=card(412,100,160,96,16)+t(428,126,'Texts sent',12,600,MUTED)+t(428,156,'1,284',24,700)+t(428,178,'98% delivered',11,700,'#0f9a63')
    return svg(TW,TH,o)

def f3():  # Interactive auction display
    o=card(60,36,480,268,18,'#14103a')
    o+=rect(60,36,480,268,'url(#gd)',18)
    o+=t(88,72,'Spring Gala · Live',13,700,'#cfc7f5')+pill(468,54,56,22,CORAL)+'<circle cx="482" cy="65" r="3" fill="#fff"/>'+t(502,69,'LIVE',10,700,'#fff','middle')
    o+=t(88,122,'$36,400',40,700,'#fff')+t(88,144,'73% of $50,000 goal',12.5,600,'#cfc7f5')
    o+=progress(88,158,424,14,.73,'#3a2d8f')
    for i,(n,b) in enumerate([('Weekend Getaway','$450'),('Golf Foursome','$410')]):
        y=190+i*50
        o+=rect(88,y,300,40,'#241a66',10)+t(104,y+25,f'{i+1}   {n}',13,700,'#fff')+t(372,y+25,b,14,700,'#fff','end')
    o+=rect(404,190,108,90,'#241a66',10)+t(458,218,'Paddle raise',10.5,600,'#cfc7f5','middle')+t(458,248,'$2,500',20,700,'#fff','middle')+t(458,266,'Chat · 24 live',10,600,'#46dcc9','middle')
    return svg(TW,TH,o)

def f4():  # Encourage more bidding
    o=card(40,32,330,276,16)
    o+=rect(40,32,330,86,'url(#gs)',16)+rect(40,60,330,58,'url(#gs)')+t(58,72,'Harbor Hope Gala',16,700,'#fff')+t(58,92,'Bid on 86 items · Ends Sat 9pm',11,600,'#ffe5c8')
    o+=rect(40,118,330,190,'#fff')
    o+=btn(268,76,86,26,'Start bidding','#fff','#2c2548',10.5,7)
    for i,k in enumerate(['sun','wine','golf']):
        o+=thumb(58+i*100,146,92,66,k,8)
    o+=t(58,240,'Goal progress',11.5,600,MUTED)+progress(58,250,294,10,.73)+t(58,282,'$36,400 raised · 73%',12,700)
    o+=card(396,70,172,118,16)+t(412,96,'Share progress',12,600,MUTED)
    o+=thermo(412,106,22,66,.73)+t(446,134,'73%',22,700)+t(446,152,'of goal',10.5,600,MUTED)
    c,_=chip(396,220,'Shareable link','p','send'); o+=c
    return svg(TW,TH,o)

def f5():  # Auction item management
    o=card(40,32,380,276,18)
    o+=t(60,64,'Item dashboard',14,700)+pill(330,46,74,26,ACC,8)+t(367,63,'+ Add item',11,700,'#fff','middle')
    for i,(k,n,d,s) in enumerate([('sun','Weekend Getaway','Procured','Ready'),('golf','Golf Foursome','Procured','Needs photo'),('wine','Wine Tasting','Requested','Pending')]):
        y=88+i*64
        o+=line(60,y,404,y)+thumb(60,y+10,48,44,k,8)+t(122,y+30,n,13,700)+t(122,y+46,d,10.5,500,MUTED)
        col={'Ready':('#d8f4ef','#0b6b60'),'Needs photo':('#ffe5d6','#b4521f'),'Pending':(SOFT,ACC)}[s]
        o+=pill(318,y+22,86,22,col[0])+t(361,y+37,s,10.5,700,col[1],'middle')
    o+=card(396,86,176,92,16)+t(412,112,'Packaging',12,600,MUTED)+t(412,142,'12 items',22,700)+t(412,162,'ready for pickup',11,600,'#0f9a63')
    c,_=chip(404,214,'Assigned: volunteers','w','check',12); o+=c
    return svg(TW,TH,o,'bgw')

def f6():  # Thoughtful stewardship
    o=card(60,32,290,280,16)
    o+=rect(60,32,290,34,ACC,16)+rect(60,50,290,16,ACC)+t(78,55,'Thank you, Jordan!',13,700,'#fff')
    o+=t(78,92,'Your gift to Harbor Hope',12,600,MUTED)+t(78,126,'$570.00',28,700)
    for i,(n,a) in enumerate([('Weekend Getaway','$450'),('Wine Tasting','$120')]):
        y=148+i*32
        o+=line(78,y,332,y)+t(78,y+21,n,12.5,600)+t(332,y+21,a,12.5,700,INK,'end')
    o+=line(78,212,332,212)+t(78,236,'Tax receipt attached',11.5,600,MUTED)+check(318,231,8)
    o+=btn(78,254,254,36,'View receipt',INK,'#fff',12.5,10)
    o+=card(380,80,180,98,16)+t(396,106,'Donor receipts',12,600,MUTED)+t(396,138,'86 sent',22,700)+t(396,160,'0 manual steps',11,700,'#0f9a63')
    c,_=chip(366,212,'Winner receipt sent','t','send',12); o+=c
    c,_=chip(366,262,'Thank-you call list','w','check',12); o+=c
    return svg(TW,TH,o)

TILES={'f1-donor-centered':f1,'f2-text-communication':f2,'f3-interactive-display':f3,'f4-encourage-bidding':f4,'f5-item-management':f5,'f6-stewardship':f6}

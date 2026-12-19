"""Generate momentive/layered-graphic block markup + clean photo files for the Mobile Bidding page."""
import json, os, re, shutil
from PIL import Image

ROOT='/sessions/brave-youthful-pasteur2bde62/mnt/givesmart/'
FIG=ROOT+'prototypes/figma-export-auctions-mobile-bidding/'
GFX=ROOT+'prototypes/mobile-bidding-graphics/'
OUT=GFX+'layered-graphic/'
PH=OUT+'upload-to-media-library/'
os.makedirs(PH,exist_ok=True)
BASE='https://giftwrap.wpenginepowered.com/wp-content/uploads/2026/12/'   # change if the files land in a different uploads folder
ACC='#6b4fd8'

# ------------------------------------------------------------------ photos
def crop(src,name,fx,fy,w=1200,h=1000,q=82):
    im=Image.open(FIG+src).convert('RGB')
    s=max(w/im.width,h/im.height); nw,nh=round(im.width*s),round(im.height*s)
    im=im.resize((nw,nh),Image.LANCZOS)
    ox=min(max(round(fx*nw-w/2),0),nw-w); oy=min(max(round(fy*nh-h/2),0),nh-h)
    im.crop((ox,oy,ox+w,oy+h)).save(PH+name,'WEBP',quality=q)
    return w,h
PHOTOS={
 'mb-hero.webp':('01-hero/07.jpg',.66,.36),
 'mb-bidding-golfers.webp':('02-zigzag-1/02.png',.5,.45),
 'mb-catalog-team.webp':('06-zigzag-5/02.jpg',.5,.45),
 'mb-formats-attendees.webp':('03-zigzag-2/02.jpg',.5,.42),
 'mb-checkout-phone.webp':('04-zigzag-3/02.jpg',.55,.42),
 'mb-included-phone.webp':('01-hero/04.jpg',.7,.42),
}
SIZES={n:crop(*v[:1],n,v[1],v[2]) for n,v in PHOTOS.items()}
crop('01-hero/03.png','mb-hero-napa-train.webp',.45,.5,w=800,h=360)
# feature-tile graphics (UI-only, no background) as plain images
for i,n in enumerate(['f1-donor-centered','f2-text-communication','f3-interactive-display','f4-encourage-bidding','f5-item-management','f6-stewardship'],1):
    shutil.copy(GFX+'v2-no-backgrounds/ui/webp/'+n+'.webp',PH+f'mb-tile-{i}.webp')

# ------------------------------------------------------------------ block helpers
def attrs(d): return json.dumps(d,separators=(',',':'),ensure_ascii=False)

def p(text,cls=None,style=None,align=None):
    a={}; c=[]
    if cls: a['className']=cls; c.append(cls)
    if align: a['align']=align; c.insert(0,'has-text-align-'+align)
    inl=''
    if style:
        a['style']=style
        t=style.get('typography',{}); col=style.get('color',{})
        parts=[]
        if 'text' in col: parts.append('color:'+col['text']); c.append('has-text-color')
        if 'fontSize' in t: parts.append('font-size:'+t['fontSize'])
        if 'fontWeight' in t: parts.append('font-weight:'+t['fontWeight'])
        inl=f' style="{";".join(parts)}"' if parts else ''
    cl=f' class="{" ".join(c)}"' if c else ''
    ah=(' '+attrs(a)) if a else ''
    return f'<!-- wp:paragraph{ah} -->\n<p{cl}{inl}>{text}</p>\n<!-- /wp:paragraph -->'

def bold(t,size=None,color=None,align=None):
    st={'typography':{'fontWeight':'700'}}
    if size: st['typography']['fontSize']=size
    if color: st['color']={'text':color}
    return p(t,None,st,align)
def muted(t,align=None): return p(t,None,{'typography':{'fontSize':'0.82em'},'color':{'text':'#5b5268'}},align)
def stat(t,align='left'): return p(t,'is-style-graphic-stat',None,align)
def accent(t): return p(t,None,{'typography':{'fontWeight':'700'},'color':{'text':'#68419e'}})

def img(url,alt=''):
    return f'<!-- wp:image {{"sizeSlug":"large","linkDestination":"none"}} -->\n<figure class="wp-block-image size-large"><img src="{url}" alt="{alt}"/></figure>\n<!-- /wp:image -->'

def meter(**k): return f'<!-- wp:momentive/graphic-meter {attrs(k)} /-->'
def pill(**k): return f'<!-- wp:momentive/graphic-pill {attrs(k)} /-->'

def overlay(inner,anchorX,anchorY,x,y,w,enter='fade-up',depth=-30,delay=0,variant='card',bg=None,text=None,pad=None):
    a={'anchorX':anchorX,'anchorY':anchorY,'offsetX':x,'offsetY':y,'width':w,'depth':depth,'enter':enter}
    if delay: a['delay']=delay
    if variant!='card': a['variant']=variant
    st={}
    if bg: st['color']={'background':bg}
    if text: st.setdefault('color',{})['text']=text
    if pad: st['spacing']={'padding':{'top':pad,'bottom':pad,'left':pad,'right':pad}}
    if st: a['style']=st
    return f'<!-- wp:momentive/graphic-overlay {attrs(a)} -->\n{inner}\n<!-- /wp:momentive/graphic-overlay -->'

def row(left,right,align='center'):
    return (f'<!-- wp:group {{"layout":{{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"{align}"}}}} -->\n'
            f'<div class="wp-block-group">{left}\n\n{right}</div>\n<!-- /wp:group -->')
def col(*items):
    return '<!-- wp:group {"layout":{"type":"constrained"}} -->\n<div class="wp-block-group">'+'\n\n'.join(items)+'</div>\n<!-- /wp:group -->'

def graphic(photo,alt,inset,*overlays,extra=None):
    w,h=SIZES[photo]
    a={'mediaUrl':BASE+photo,'mediaAlt':alt,'mediaWidth':w,'mediaHeight':h}
    if inset!='none': a['inset']=inset
    if extra: a.update(extra)
    return f'<!-- wp:momentive/layered-graphic {attrs(a)} -->\n\n'+'\n\n'.join(overlays)+'\n\n<!-- /wp:momentive/layered-graphic -->'

# ------------------------------------------------------------------ the seven graphics
def light(t,align=None): return p(t,None,{'typography':{'fontSize':'0.82em'},'color':{'text':'#e9e3fb'}},align)

HERO=graphic('mb-hero.webp','A woman smiles at her laptop while browsing an online auction','left',
  overlay(img(BASE+'mb-hero-napa-train.webp','')+'\n\n'+bold('Napa Valley Backroad &amp; Railways')+'\n\n'+row(muted('Package 100'),col(muted('Top bid','right'),stat('$3,520','right')),'bottom'),
          'left','bottom',0,8,60,depth=-30),
  overlay(col(light('Bidder'),bold('#102',size='1.6em',color='#ffffff')),'right','top',-4,12,0,enter='fade-left',depth=-55,bg=ACC,text='#ffffff',pad='0.7rem'))

Z1=graphic('mb-bidding-golfers.webp','Two golfers check an auction item on a phone','none',
  overlay(col(bold('You’ve been outbid'),muted('Weekend Getaway · $450'),accent('Tap to bid again')),
          'right','top',-5,4,58,enter='fade-left',depth=-45),
  pill(icon='bx-mobile-vibration',text='Instant outbid alerts',look='chip',anchorX='left',anchorY='bottom',offsetX=5,offsetY=8,depth=-45,enter='fade-up',delay=500))

Z2=graphic('mb-catalog-team.webp','Two colleagues review auction items together at a laptop','right',
  overlay(col(muted('Auction items'),stat('86'),muted('12 ready for pickup'),meter(variant='bar',value=14)),
          'right','top',-4,38,30,depth=-35),
  pill(icon='bx-package',text='Packaged for pickup',look='chip',anchorX='left',anchorY='bottom',offsetX=5,offsetY=8,depth=-45,enter='fade-right',delay=500))

Z3=graphic('mb-formats-attendees.webp','Event attendees bid from their phones','left',
  overlay(row(col(muted('Bidders tonight'),stat('148')),meter(variant='bars',values='50, 70, 45, 85, 100'),'bottom'),
          'left','bottom',0,9,52,depth=-30),
  pill(icon='bx-group',text='In person, virtual, hybrid',look='chip',anchorX='right',anchorY='top',offsetX=5,offsetY=9,depth=-45,enter='fade-left',delay=500))

Z4=graphic('mb-checkout-phone.webp','A woman pays for an auction item from her phone','right',
  overlay(col(muted('Receipt sent'),stat('$570.00'),muted('Weekend Getaway + 1 item')),
          'right','top',0,9,36,depth=-35,delay=400),
  pill(icon='bx-check-circle',text='Payment received',look='chip',anchorX='left',anchorY='bottom',offsetX=5,offsetY=8,depth=-45,enter='fade-up'))

Z5=graphic('mb-included-phone.webp','A woman looks at her phone while holding a cup of coffee','left',
  overlay(col(bold('Text message · now'),p('Welcome to the Spring Gala! Tap to bid.'),accent('give.smart/gala')),
          'left','top',0,8,58,enter='fade-right',depth=-40),
  pill(icon='bx-badge-check',text='Checked in · Paddle 214',look='chip',anchorX='left',anchorY='bottom',offsetX=0,offsetY=8,depth=-45,enter='fade-up',delay=500))

Z6='<!-- wp:pattern {"slug":"momentive/layered-graphic-dashboard"} /-->'

GR=[('hero','Hero — replaces the white placeholder group in the hero column',HERO),
    ('zigzag-1','Zig-zag 1 — Move your auction to mobile bidding',Z1),
    ('zigzag-2','Zig-zag 2 — Manage your whole catalog in one place',Z2),
    ('zigzag-3','Zig-zag 3 — Run any format from one platform',Z3),
    ('zigzag-4','Zig-zag 4 — Simplify checkout and reporting',Z4),
    ('zigzag-5','Zig-zag 5 — What’s included with Mobile Bidding',Z5),
    ('zigzag-6','Zig-zag 6 — What’s included with Silent Auctions (existing dashboard pattern)',Z6)]

# ------------------------------------------------------------------ validate block nesting + JSON
def validate(markup,label):
    stack=[]
    for m in re.finditer(r'<!--\s*(/)?wp:([a-z0-9/-]+)(\s+\{.*?\})?\s*(/)?-->',markup,flags=re.S):
        close,name,a,selfclose=m.groups()
        if a: json.loads(a.strip())
        if selfclose: continue
        if close:
            assert stack and stack[-1]==name,f'{label}: unbalanced {name}, stack {stack[-3:]}'
            stack.pop()
        else: stack.append(name)
    assert not stack,f'{label}: unclosed {stack}'
for k,_,m in GR: validate(m,k)

# snippets file
with open(OUT+'layered-graphics-snippets.html','w') as f:
    f.write('<!-- Mobile Bidding: momentive/layered-graphic markup. Paste each block into the code editor in place of its placeholder.\n'
            '     1) Upload everything in upload-to-media-library/ (photos use the mb-*.webp names).\n'
            '     2) Photo URLs assume '+BASE+' - find/replace if the uploads land elsewhere. -->\n\n')
    for k,desc,m in GR: f.write(f'<!-- ========== {k}: {desc} ========== -->\n{m}\n\n')

# ------------------------------------------------------------------ patched full-page block markup
src=open('/sessions/brave-youthful-pasteur2bde62/mnt/uploads/mobile-bidding.html').read()
ph=list(re.finditer(r'<!-- wp:group \{[^\n]*"className":"is-style-round shadow-diffuse"[^\n]*\} -->\n<div class="wp-block-group is-style-round[^\n]*></div>\n<!-- /wp:group -->',src))
print('placeholder groups found:',len(ph))
for m,(k,_,g) in reversed(list(zip(ph,GR))): src=src[:m.start()]+g+src[m.end():]
# zebra off in the zig-zag region
a=src.find('momentive/layered-graphic'); b=src.find('Everything You Need to Run')
seg=src[a:b].replace('"backgroundColor":"superlight-accent",','').replace(' has-superlight-accent-background-color has-background','')
src=src[:a]+seg+src[b:]
# tiles
tn=[0]
pat=re.compile(r'<!-- wp:media-text \{"mediaId":27549,"mediaLink":"[^"]*","(linkDestination)')
def tile(m):
    tn[0]+=1; return f'<!-- wp:media-text {{"mediaLink":"{BASE}mb-tile-{tn[0]}.webp","{m.group(1)}'
TALT=['Phone showing an outbid alert and self-checkout','Text message thread with alert labels','Live auction leaderboard display','Branded fundraising homepage with progress thermometer','Auction item dashboard','Thank-you receipt email']
src=pat.sub(tile,src)
n2=[0]
def timg(m):
    n2[0]+=1
    if n2[0]>6: return m.group(0)
    return f'<img src="{BASE}mb-tile-{n2[0]}.webp" alt="{TALT[n2[0]-1]}" class="size-full"/>'
src=re.sub(r'<img src="https://giftwrap[^"]*empty-lavender\.webp" alt="blank image" class="wp-image-27549 size-full"/>',timg,src)
print('tiles',tn[0],n2[0])
validate(src,'page')
open(OUT+'mobile-bidding-with-graphics.html','w').write(src)
print('ok',len(src))

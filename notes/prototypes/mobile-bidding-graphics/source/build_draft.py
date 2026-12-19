import re, base64, os, sys, mimetypes
ROOT='/sessions/brave-youthful-pasteur2bde62/mnt/givesmart/'
PUB=ROOT+'app/public'
SRC='/sessions/brave-youthful-pasteur2bde62/mnt/uploads/mobile-bidding-page-source.html'
GFX=ROOT+'prototypes/mobile-bidding-graphics/'
HOST='https://giftwrap.wpenginepowered.com'

def b64(path,mime=None):
    mime=mime or mimetypes.guess_type(path)[0] or 'application/octet-stream'
    if path.endswith('.svg'): mime='image/svg+xml'
    if path.endswith('.woff2'): mime='font/woff2'
    return f'data:{mime};base64,'+base64.b64encode(open(path,'rb').read()).decode()

def local(url):
    p=url.split('?')[0].replace(HOST,'')
    f=PUB+p
    return f if os.path.isfile(f) else None

def css_inline(url):
    f=local(url)
    if not f: return None
    css=open(f).read(); base=os.path.dirname(f)
    def u(m):
        ref=m.group(2).strip()
        if ref.startswith(('data:','http','#')): return m.group(0)
        p=os.path.normpath(os.path.join(base,ref.split('?')[0].split('#')[0]))
        if os.path.isfile(p) and os.path.getsize(p)<700000: return f'url("{b64(p)}")'
        return m.group(0)
    return re.sub(r'url\((["\']?)([^)"\']+)\1\)',u,css)

ALT={
 'hero':'Woman smiling at a laptop with a Napa Valley auction package card and bidder badge',
 'z1-mobile-bidding':'Two golfers bidding on a phone with an outbid alert',
 'z2-catalog':'Two colleagues reviewing auction items on a laptop',
 'z3-any-format':'Attendees bidding from their phones at an event',
 'z4-checkout-reporting':'Woman paying from her phone with a payment received confirmation',
 'z5-mobile-included':'Woman with a phone and coffee, with text message and check-in cards',
 'z6-silent-included':'GiveSmart dashboard on a laptop',
}
ORDER=['hero','z1-mobile-bidding','z2-catalog','z3-any-format','z4-checkout-reporting','z5-mobile-included','z6-silent-included']
TILES=['f1-donor-centered','f2-text-communication','f3-interactive-display','f4-encourage-bidding','f5-item-management','f6-stewardship']
TALT=['Phone showing an outbid alert and self-checkout','Text message thread with alert labels','Live auction leaderboard display','Branded fundraising homepage with progress thermometer','Auction item dashboard','Thank-you receipt email']

def build(out,watermark=False,zebra=False,zig_dir='v3-designer-photos',tile_dir='v2-no-backgrounds/ui'):
    s=open(SRC).read()
    # scripts / preloads
    s=re.sub(r'<script\b.*?</script>','',s,flags=re.S)
    s=re.sub(r'<link[^>]+rel=["\'](?:preload|preconnect|dns-prefetch)["\'][^>]*>','',s)
    # stylesheets -> inline
    seen=set()
    def sheet(m):
        tag=m.group(0); h=re.search(r'href=["\']([^"\']+)["\']',tag).group(1)
        if h in seen: return ''
        seen.add(h)
        c=css_inline(h) if h.startswith(HOST) else None
        return f'<style data-src="{h.split("/")[-1].split("?")[0]}">{c}</style>' if c else ''
    s=re.sub(r'<link[^>]+rel=["\']stylesheet["\'][^>]*>',sheet,s)
    # placeholders
    ph=list(re.finditer(r'<div[^>]*is-style-round shadow-diffuse[^>]*></div>',s))
    print('placeholders',len(ph))
    def fig(name,d,alt): return f'<figure class="wp-block-image size-full mb-img"><img src="{b64(GFX+d+"/webp/"+name+".webp","image/webp")}" alt="{alt}" style="width:100%;height:auto;display:block"/></figure>'
    reps=[fig(n,zig_dir,ALT[n]) for n in ORDER]
    for m,r in reversed(list(zip(ph,reps))): s=s[:m.start()]+r+s[m.end():]
    # tiles (media-text figures that still point at the blank placeholder)
    pat=re.compile(r'(<figure class="wp-block-media-text__media"><img[^>]*?src=")[^"]*empty-lavender\.webp("[^>]*?alt=")blank image(")')
    k=[0]
    def tile(m):
        if k[0]>=6: return m.group(0)
        n=TILES[k[0]]; a=TALT[k[0]]; k[0]+=1
        return m.group(1)+b64(GFX+tile_dir+'/webp/'+n+'.webp','image/webp')+m.group(2)+a+m.group(3)
    s=pat.sub(tile,s)
    print('tiles',k[0])
    # remote images -> local data URIs when available
    def img_url(m):
        url=m.group(2); f=local(url) if url.startswith(HOST) else None
        if f and os.path.getsize(f)<400000: return m.group(1)+b64(f)+m.group(3)
        return m.group(0)
    s=re.sub(r'(src=")(https://giftwrap[^"]+\.(?:svg|webp|png|jpg))(")',img_url,s)
    s=re.sub(r'\s(?:srcset|sizes)="[^"]*"','',s)
    # zebra
    if not zebra:
        a=s.find('mb-img'); b=s.find('Everything You Need to Run')
        seg=s[a:b].replace(' has-superlight-accent-background-color has-background','')
        s=s[:a]+seg+s[b:]
    # watermark eyebrows
    if watermark:
        def wm(m):
            long_=' wm-sm' if m.group(1)=='h3' else ''
            return m.group(0).replace('is-style-eyebrow','is-style-eyebrow wm-eyebrow'+long_)
        skip=('Billion','Up to')
        def f(m):
            txt=re.sub(r'<[^>]+>','',m.group(0))
            return m.group(0) if any(txt.strip().endswith(x) for x in skip) else wm(m)
        s=re.sub(r'<(p|h3)[^>]*\bis-style-eyebrow\b[^>]*>[^<]*',f,s)
        css='''<style id="wm">
.wm-eyebrow{position:relative;z-index:0;display:block;font-size:clamp(2.2rem,5vw,4.5rem)!important;line-height:.95!important;font-weight:800!important;letter-spacing:-.025em!important;text-transform:uppercase!important;color:rgba(91,71,214,.1)!important;margin:0 auto -.5em!important;text-wrap:balance;pointer-events:none;user-select:none}
.wm-eyebrow.wm-sm{font-size:clamp(1.6rem,2.6vw,2.4rem)!important;margin-bottom:-.35em!important}
.wm-eyebrow + *{position:relative;z-index:1}
</style>'''
        s=s.replace('</head>',css+'</head>')
    open(out,'w').write(s)
    print(out,round(os.path.getsize(out)/1e6,2),'MB')

if __name__=='__main__':
    D=ROOT+'prototypes/mobile-bidding-graphics/'
    build(D+'draft-mobile-bidding.html')
    build(D+'draft-mobile-bidding-watermark-eyebrows.html',watermark=True)

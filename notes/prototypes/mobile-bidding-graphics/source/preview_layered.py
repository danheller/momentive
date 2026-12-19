"""Static emulation of the theme's layered-graphic render.php output so overlay placement can be checked without WordPress."""
import re, json, os, base64, html
ROOT='/sessions/brave-youthful-pasteur2bde62/mnt/givesmart/'
THEME=ROOT+'app/public/wp-content/themes/momentive/'
D=ROOT+'prototypes/mobile-bidding-graphics/layered-graphic/'
PHOTOS=D+'upload-to-media-library/'
BASE='https://giftwrap.wpenginepowered.com/wp-content/uploads/2026/12/'

def uri(name):
    return 'data:image/webp;base64,'+base64.b64encode(open(PHOTOS+name,'rb').read()).decode()
def icon(slug):
    f=THEME+'assets/icons/'+slug+'.svg'
    return open(f).read() if os.path.exists(f) else ''

src=open(D+'layered-graphics-snippets.html').read()
blocks=re.split(r'<!-- ={10} (\S+): (.*?) ={10} -->',src)[1:]
items=[(blocks[i],blocks[i+1],blocks[i+2]) for i in range(0,len(blocks),3)]

TOK=re.compile(r'<!--\s*(/)?wp:([a-z0-9/-]+)(\s+\{.*?\})?\s*(/)?-->',re.S)

def render(markup):
    """convert block markup to html (layered-graphic family + passthrough core blocks)"""
    pos=0; stack=[]; out=[]
    def push(s): (stack[-1]['buf'] if stack else out).append(s)
    for m in TOK.finditer(markup):
        push(markup[pos:m.start()]); pos=m.end()
        close,name,a,sc=m.groups(); a=json.loads(a) if a else {}
        if close:
            fr=stack.pop(); inner=''.join(fr['buf'])
            push(wrap(fr['name'],fr['a'],inner)); continue
        if sc: push(wrap(name,a,'')); continue
        stack.append({'name':name,'a':a,'buf':[]})
    push(markup[pos:])
    return ''.join(out)

def wrap(name,a,inner):
    if name=='momentive/layered-graphic':
        w,h=a.get('mediaWidth',1200),a.get('mediaHeight',1000); inset=a.get('inset','none')
        ip=0 if inset=='none' else 16; ratio=(w/h)/(1-ip/100)
        cls='layered-graphic'+(f' has-inset-{inset}' if inset!='none' else '')
        fn=a['mediaUrl'].replace(BASE,'')
        return (f'<div class="wp-block-momentive-layered-graphic {cls}" style="--lg-inset:{ip}%;--lg-aspect:{round(ratio,4)};" data-parallax="1">'
                f'<div class="lg-stage"><figure class="lg-photo"><img class="lg-img" src="{uri(fn)}" alt="{html.escape(a.get("mediaAlt",""))}"/></figure>{inner}</div></div>')
    if name=='momentive/graphic-overlay':
        v=a.get('variant','card'); ax=a.get('anchorX','right'); ay=a.get('anchorY','bottom')
        cls=f'lg-overlay lg-overlay--{v} is-x-{ax} is-y-{ay}'+(' has-width' if a.get('width',40)>0 else '')
        st=f"--lg-x:{a.get('offsetX',0)};--lg-y:{a.get('offsetY',10)};--lg-w:{a.get('width',40)};--lg-depth:{a.get('depth',-30)};"
        s=a.get('style',{}); col=s.get('color',{}); pad=s.get('spacing',{}).get('padding',{})
        if 'background' in col: st+=f"background-color:{col['background']};"
        if 'text' in col: st+=f"color:{col['text']};"
        if pad: st+=f"padding:{pad['top']} {pad['right']} {pad['bottom']} {pad['left']};"
        return f'<div class="wp-block-momentive-graphic-overlay {cls}" style="{st}">{inner}</div>'
    if name=='momentive/graphic-pill':
        look=a.get('look','accent')
        st=f"--lg-x:{a.get('offsetX',-4)};--lg-y:{a.get('offsetY',8)};--lg-depth:{a.get('depth',-45)};"
        return (f'<div class="wp-block-momentive-graphic-pill lg-overlay lg-overlay--pill lg-pill lg-pill--{look} is-x-{a.get("anchorX","left")} is-y-{a.get("anchorY","bottom")}" style="{st}">'
                f'<span class="lg-pill__icon">{icon(a.get("icon",""))}</span><span class="lg-pill__text">{a.get("text","")}</span></div>')
    if name=='momentive/graphic-meter':
        v=a.get('variant','bar')
        if v=='bar': return f'<div class="wp-block-momentive-graphic-meter lg-meter lg-meter--bar" style="--lg-value:{a.get("value",70)};"><span class="lg-meter__track"><span class="lg-meter__fill"></span></span></div>'
        if v=='bars':
            nums=[n.strip() for n in a.get('values','').split(',') if n.strip()]
            bars=''.join(f'<span class="lg-meter__bar" style="--h:{n.split("/")[0]};--i:{i}"></span>' for i,n in enumerate(nums))
            return f'<div class="wp-block-momentive-graphic-meter lg-meter lg-meter--bars">{bars}</div>'
    return inner

CSS=open(THEME+'blocks/layered-graphic/layered-graphic.css').read()
MCSS=open(THEME+'assets/css/momentive.css').read()
import mimetypes
def inl(css,base):
    def u(m):
        ref=m.group(2)
        if ref.startswith(('data:','http','#')): return m.group(0)
        p=os.path.normpath(os.path.join(base,ref.split('?')[0]))
        if os.path.isfile(p) and os.path.getsize(p)<700000:
            mt='font/woff2' if p.endswith('woff2') else (mimetypes.guess_type(p)[0] or 'image/svg+xml')
            return f'url("data:{mt};base64,'+base64.b64encode(open(p,'rb').read()).decode()+'")'
        return m.group(0)
    return re.sub(r'url\((["\']?)([^)"\']+)\1\)',u,css)
MCSS=inl(MCSS,THEME+'assets/css')

cells=''
for k,desc,mk in items:
    mk=re.sub(r'<!-- wp:pattern.*?-->','',mk)
    body=render(mk) or '<p style="padding:2rem;color:#888">(uses existing momentive/layered-graphic-dashboard pattern)</p>'
    cells+=f'<section class="cell"><p class="cap">{k}</p><div class="col">{body}</div></section>'
page=f'''<!doctype html><meta charset="utf-8"><title>Layered graphics check</title><style>{MCSS}</style><style>{CSS}</style>
<style>body{{margin:0;padding:24px;background:#fff;font-family:Figtree,sans-serif}}.grid{{display:grid;grid-template-columns:1fr 1fr;gap:28px 40px;max-width:1200px;margin:auto}}.col{{width:100%;max-width:520px}}.cap{{font:600 12px Figtree;color:#888;margin:0 0 8px}}</style>
<div class="grid">{cells}</div>'''
open(D+'_check-layered-preview.html','w').write(page)
print(len(page))

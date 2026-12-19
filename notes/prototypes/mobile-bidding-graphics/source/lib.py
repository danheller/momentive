"""Tiny SVG scene kit in the style of the scroll-story prototype."""
INK='#1c1b29'; MUTED='#5b5a6e'; LINE='#e3e0f3'; ACC='#5b47d6'; SOFT='#e2dcfa'
TEAL='#19b8a6'; CORAL='#e2566f'; PAGE='#f7f6fd'

DEFS='''<defs>
<linearGradient id="bgl" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e9e3fb"/><stop offset="1" stop-color="#cfc4f6"/></linearGradient>
<linearGradient id="bgw" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#efebfb"/></linearGradient>
<linearGradient id="gp" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#9a88ff"/><stop offset=".7" stop-color="#5b47d6"/></linearGradient>
<linearGradient id="gc" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffb48f"/><stop offset="1" stop-color="#e2566f"/></linearGradient>
<linearGradient id="gt" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#46dcc9"/><stop offset="1" stop-color="#0f8f9b"/></linearGradient>
<linearGradient id="go" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#d89bff"/><stop offset="1" stop-color="#7a3fd0"/></linearGradient>
<linearGradient id="gs" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f2a65a"/><stop offset=".6" stop-color="#7a4f7c"/><stop offset="1" stop-color="#2c2548"/></linearGradient>
<linearGradient id="gb" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#19b8a6"/><stop offset="1" stop-color="#5b47d6"/></linearGradient>
<linearGradient id="gd" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2b1d7a"/><stop offset="1" stop-color="#14103a"/></linearGradient>
<linearGradient id="bar" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8f7df0"/><stop offset="1" stop-color="#5b47d6"/></linearGradient>
</defs>'''

_n=[0]
def uid():
    _n[0]+=1; return f'u{_n[0]}'

import os
NOBG=os.environ.get('NOBG')=='1'
def svg(w,h,body,bg='bgl',rings=True):
    r=''
    if NOBG: bg=None
    if bg:
        r=f'<rect width="{w}" height="{h}" fill="url(#{bg})"/>'
        if rings:
            r+=(f'<circle cx="{w*0.92}" cy="{h*0.05}" r="{h*0.42}" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="1.5"/>'
                f'<circle cx="{w*0.08}" cy="{h*1.0}" r="{h*0.55}" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width="1.5"/>'
                f'<circle cx="{w*0.92}" cy="{h*0.05}" r="{h*0.62}" fill="none" stroke="#5b47d6" stroke-opacity=".08" stroke-width="1.5"/>')
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" font-family="Figtree, sans-serif">{DEFS}{r}{body}</svg>'

def rect(x,y,w,h,fill,r=0,extra=''):
    return f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}" fill="{fill}" {extra}/>'

def shadow(x,y,w,h,r,s=1.0):
    out=''
    lv=[(22,.012),(16,.016),(11,.02),(7,.025),(4,.03),(2,.035)] if NOBG else [(26,.035),(18,.045),(11,.06),(6,.07)]
    if NOBG: s=min(s,1.0)
    for d,o in lv:
        d*=s
        out+=f'<rect x="{x-d/4}" y="{y+d*0.45}" width="{w+2*d/4}" height="{h+d/8}" rx="{r+d/4}" fill="#1b0f5c" fill-opacity="{o}"/>'
    return out

def card(x,y,w,h,r=16,fill='#fff',s=1.0,stroke=None):
    st=f' stroke="{stroke}" stroke-width="1"' if stroke else ''
    return shadow(x,y,w,h,r,s)+f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}" fill="{fill}"{st}/>'

def t(x,y,s,size=13,weight=600,fill=INK,anchor='start',extra=''):
    s=s.replace('&','&amp;')
    return f'<text x="{x}" y="{y}" font-size="{size}" font-weight="{weight}" fill="{fill}" text-anchor="{anchor}" {extra}>{s}</text>'

def chip(x,y,text,kind='w',icon='check',size=13):
    w=len(text)*size*0.56+ (54 if icon else 32)
    fill={'w':'#fff','p':ACC,'t':'#0fa192','c':CORAL}[kind]
    col=INK if kind=='w' else '#fff'
    o=shadow(x,y,w,38,19,0.8)+f'<rect x="{x}" y="{y}" width="{w}" height="38" rx="19" fill="{fill}"/>'
    tx=x+16
    if icon:
        o+=icon_badge(x+19,y+19,icon,kind)
        tx=x+38
    o+=t(tx,y+24,text,size,700,col)
    return o,w

def icon_badge(cx,cy,icon,kind='w'):
    bg={'check':TEAL,'bell':CORAL,'bolt':ACC,'send':ACC}.get(icon,TEAL)
    if kind in('p','t','c'): bg='rgba(255,255,255,.28)'
    o=f'<circle cx="{cx}" cy="{cy}" r="10" fill="{bg}"/>'
    if icon=='check': o+=f'<path d="M{cx-4.5} {cy+0.3} l3.2 3.3 l6-6.6" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
    elif icon=='bell': o+=f'<path d="M{cx-4.5} {cy+3.5} h9 l-1.5 -2 v-3 a3 3 0 0 0 -6 0 v3 z" fill="#fff"/><circle cx="{cx}" cy="{cy+5.2}" r="1.3" fill="#fff"/>'
    elif icon=='bolt': o+=f'<path d="M{cx+1} {cy-6} l-5 7 h4 l-1 5 l5-7 h-4z" fill="#fff"/>'
    elif icon=='send': o+=f'<path d="M{cx-5} {cy-4} l10 4 l-10 4 l2 -4z" fill="#fff"/>'
    return o

def check(cx,cy,r=9,fill=TEAL):
    return f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="{fill}"/><path d="M{cx-r*.42} {cy+r*.03} l{r*.3} {r*.32} l{r*.58} {-r*.64}" fill="none" stroke="#fff" stroke-width="{r*.22}" stroke-linecap="round" stroke-linejoin="round"/>'

def thumb(x,y,w,h,kind,r=10):
    """abstract item art"""
    cid=uid()
    o=f'<clipPath id="{cid}"><rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}"/></clipPath><g clip-path="url(#{cid})">'
    if kind=='sun':   # getaway
        o+=rect(x,y,w,h,'url(#gs)')+f'<circle cx="{x+w*.5}" cy="{y+h*.55}" r="{h*.22}" fill="#ffd9a0"/>'+f'<path d="M{x} {y+h} L{x+w*.3} {y+h*.62} L{x+w*.55} {y+h*.85} L{x+w*.8} {y+h*.55} L{x+w} {y+h*.8} V{y+h} Z" fill="#2c2548"/>'
    elif kind=='wine':
        o+=rect(x,y,w,h,'url(#gc)')+f'<path d="M{x+w*.38} {y+h*.2} h{w*.24} l{w*-.02} {h*.28} a{w*.1} {h*.1} 0 0 1 {w*-.2} 0z" fill="#fff" fill-opacity=".9"/><rect x="{x+w*.495}" y="{y+h*.5}" width="{w*.02}" height="{h*.25}" fill="#fff" fill-opacity=".9"/><rect x="{x+w*.4}" y="{y+h*.75}" width="{w*.2}" height="{h*.04}" rx="2" fill="#fff" fill-opacity=".9"/>'
    elif kind=='art':
        o+=rect(x,y,w,h,'url(#gp)')+f'<circle cx="{x+w*.35}" cy="{y+h*.4}" r="{h*.22}" fill="#ffb48f"/><circle cx="{x+w*.62}" cy="{y+h*.6}" r="{h*.28}" fill="#46dcc9" fill-opacity=".85"/>'
    elif kind=='golf':
        o+=rect(x,y,w,h,'url(#gt)')+f'<ellipse cx="{x+w*.5}" cy="{y+h*1.0}" rx="{w*.7}" ry="{h*.45}" fill="#0b6b60" fill-opacity=".7"/><circle cx="{x+w*.62}" cy="{y+h*.6}" r="{h*.09}" fill="#fff"/><rect x="{x+w*.3}" y="{y+h*.18}" width="{w*.025}" height="{h*.5}" fill="#fff"/><path d="M{x+w*.325} {y+h*.18} l{w*.2} {h*.1} l{-w*.2} {h*.1}z" fill="#ffd9a0"/>'
    elif kind=='gift':
        o+=rect(x,y,w,h,'url(#go)')+rect(x+w*.28,y+h*.4,w*.44,h*.36,'#fff',3,'fill-opacity=".92"')+rect(x+w*.47,y+h*.4,w*.06,h*.36,CORAL)+rect(x+w*.28,y+h*.52,w*.44,h*.06,CORAL)+f'<path d="M{x+w*.5} {y+h*.4} c{-w*.12} {-h*.2} {-w*.2} {-h*.04} {-w*.02} {h*0} M{x+w*.5} {y+h*.4} c{w*.12} {-h*.2} {w*.2} {-h*.04} {w*.02} {h*0}" fill="none" stroke="{CORAL}" stroke-width="3"/>'
    elif kind=='coffee':
        o+=rect(x,y,w,h,'#f2a65a')+f'<rect x="{x+w*.3}" y="{y+h*.35}" width="{w*.34}" height="{h*.34}" rx="4" fill="#fff"/><path d="M{x+w*.64} {y+h*.42} a{w*.1} {h*.1} 0 0 1 0 {h*.18}" fill="none" stroke="#fff" stroke-width="3"/>'
    o+='</g>'
    return o

def phone(x,y,w,h,inner,r=34):
    cid=uid()
    o=shadow(x,y,w,h,r,1.5)+rect(x,y,w,h,'#0e0b2b',r)
    o+=f'<clipPath id="{cid}"><rect x="{x+8}" y="{y+8}" width="{w-16}" height="{h-16}" rx="{r-7}"/></clipPath>'
    o+=f'<g clip-path="url(#{cid})">'+rect(x+8,y+8,w-16,h-16,PAGE)+f'<g transform="translate({x+8},{y+8})">{inner}</g></g>'
    o+=rect(x+w/2-26,y+14,52,13,'#0e0b2b',7)
    return o

def btn(x,y,w,h,text,fill=INK,col='#fff',size=13,r=10):
    return rect(x,y,w,h,fill,r)+t(x+w/2,y+h/2+size*0.35,text,size,700,col,'middle')

def pill(x,y,w,h,fill,r=None):
    return rect(x,y,w,h,fill,(r if r is not None else h/2))

def bars(x,y,w,h,vals,gap=7):
    n=len(vals); bw=(w-gap*(n-1))/n; o=''
    for i,v in enumerate(vals):
        bh=h*v
        o+=f'<rect x="{x+i*(bw+gap)}" y="{y+h-bh}" width="{bw}" height="{bh}" rx="4" fill="url(#bar)"/>'
    return o

def progress(x,y,w,h,pct,track='#e9e6f8'):
    return rect(x,y,w,h,track,h/2)+rect(x,y,w*pct,h,'url(#gb)',h/2)

def thermo(x,y,w,h,pct):
    """vertical thermometer"""
    o=rect(x,y,w,h,'#e9e6f8',w/2)
    fh=h*pct
    o+=f'<rect x="{x}" y="{y+h-fh}" width="{w}" height="{fh}" rx="{w/2}" fill="url(#gb)"/>'
    return o

def line(x1,y1,x2,y2,stroke=LINE,wd=1,dash=''):
    d=f' stroke-dasharray="{dash}"' if dash else ''
    return f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="{stroke}" stroke-width="{wd}"{d}/>'

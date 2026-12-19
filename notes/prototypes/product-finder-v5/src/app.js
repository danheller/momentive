/* ===================== v3: tracking, lookup, prefill ===================== */
// Every event goes to the GTM dataLayer (GA4 on the live site) and to this server's anonymous counts.
let SID=""; try{ SID=sessionStorage.getItem("finder_sid")||""; if(!SID){ SID=Math.random().toString(36).slice(2,12); sessionStorage.setItem("finder_sid",SID); } }catch(e){ SID=Math.random().toString(36).slice(2,12); }
function dl(event,data={}){
  window.dataLayer=window.dataLayer||[]; window.dataLayer.push(Object.assign({event},data));
}
const COUNTRY_NAMES={US:"United States",CA:"Canada",GB:"United Kingdom",AU:"Australia",NZ:"New Zealand",XX:"Somewhere else"};
const PRE_LABEL={org:"type of organization",team:"staff size",size:"member count",customer:"current software",platform:"contact system"};
// Country default: Cloudflare's country header on the live site, otherwise the browser's language setting.
function guessCountry(){
  const l=(navigator.languages&&navigator.languages[0]||navigator.language||"").toUpperCase(), m=l.match(/-([A-Z]{2})$/);
  if(m && COUNTRY_NAMES[m[1]==="UK"?"GB":m[1]]) return m[1]==="UK"?"GB":m[1];
  try{ const tz=Intl.DateTimeFormat().resolvedOptions().timeZone||"";
    if(/^Australia\//.test(tz)) return "AU"; if(/^Pacific\/Auckland/.test(tz)) return "NZ"; if(/^Europe\/London/.test(tz)) return "GB";
    if(/^America\/(Toronto|Vancouver|Edmonton|Winnipeg|Halifax|St_Johns|Regina|Moncton)/.test(tz)) return "CA"; }catch(e){}
  return "US";
}
let COUNTRY=guessCountry();

// Answers we filled in from public records or the website check: A._pre[field] = value. The visitor confirms each one.
function applyPrefill(p){
  A._pre=A._pre||{};
  Object.entries(p).forEach(([k,v])=>{ if(v && A[k]===undefined){ A[k]=v; A._pre[k]=v; } });
}
function clearPrefill(){ Object.keys(A._pre||{}).forEach(k=>{ if(A[k]===A._pre[k]) delete A[k]; }); A._pre={}; delete A.find; delete A.site; }

function renderFind(s){
  const n=steps().length, f=A.find;
  document.title=`${s.title} · Momentive product finder`;
  app.innerHTML=`
    ${phaseBar(s)}
    <h2 tabindex="-1">${esc(s.title)}</h2>
    <p class="hint">${esc(s.hint)}</p>
    <div id="findbody"></div>
    <div class="nav">
      <button type="button" class="ghost" data-back>Back</button>
      <button type="button" class="${f?"primary":"ghost"}" id="findnext">${f?"Next":"I'd rather answer questions"}</button>
    </div>`;
  app.querySelector("[data-back]").addEventListener("click",start);
  document.getElementById("findnext").addEventListener("click",()=>{
    if(!A.find) dl("finder_lookup_skip",{country:COUNTRY});
    idx++; render();
  });
  f ? drawFound() : drawSearch();
  app.querySelector("h2").focus();
  drawPanel();
}

function drawSearch(q=""){
  const body=document.getElementById("findbody");
  const supported=!["XX","NZ"].includes(COUNTRY);
  body.innerHTML=`
    <div class="findrow">
      <div class="field"><label for="country">Country</label>
        <select id="country">${Object.entries(COUNTRY_NAMES).map(([k,v])=>`<option value="${k}"${k===COUNTRY?" selected":""}>${v}</option>`).join("")}</select></div>
      <div class="field"><label for="orgq">Organization name</label>
        <input id="orgq" type="search" autocomplete="off" spellcheck="false" placeholder="${supported?"Start typing your organization's name":"Not available for this country yet"}" value="${esc(q)}"${supported?"":" disabled"} aria-describedby="findcount"></div>
    </div>
    <p class="meta" id="findcount" aria-live="polite">${supported?"":"We don't have public records for other countries yet. Choose “I'd rather answer questions” below."}</p>
    <ul class="matches" id="matches"></ul>
    <p class="src" id="attrib" style="color:var(--muted);font-size:.82rem"></p>`;
  const inp=document.getElementById("orgq"), sel=document.getElementById("country");
  sel.addEventListener("change",()=>{ COUNTRY=sel.value; drawSearch(inp.value); document.getElementById(COUNTRY==="XX"?"country":"orgq").focus(); });
  let t=null, seq=0, logged=false;
  inp.addEventListener("input",()=>{
    clearTimeout(t); const v=inp.value.trim();
    if(v.length<3){ document.getElementById("matches").innerHTML=""; document.getElementById("findcount").textContent=v?"Keep typing…":""; return; }
    t=setTimeout(async()=>{
      const my=++seq;
      try{
        const d={results:await localLookup(v,COUNTRY)};
        if(my!==seq) return;
        if(!logged){ dl("finder_lookup",{country:COUNTRY}); logged=true; }
        showMatches(d.results||[]);
      }catch(e){ document.getElementById("findcount").textContent="Search isn't working right now. You can answer questions instead."; }
    },250);
  });
  if(q && supported) inp.dispatchEvent(new Event("input"));
}

function showMatches(list){
  const ul=document.getElementById("matches"), cnt=document.getElementById("findcount");
  cnt.textContent = list.length ? `${list.length} possible match${list.length>1?"es":""}. Pick yours, or answer questions instead.` : "No matches yet. Try fewer words, or answer questions instead.";
  if(!list.length) dl("finder_lookup_none",{country:COUNTRY});
  ul.innerHTML=list.map((m,i)=>`<li><button type="button" data-i="${i}"><b>${esc(m.name)}</b><small>${esc([m.place,m.facts[0]].filter(Boolean).join(" · "))}</small></button></li>`).join("");
  ul.querySelectorAll("button").forEach(b=>b.addEventListener("click",()=>{
    const m=list[+b.dataset.i]; clearPrefill();
    A.find={id:m.id,name:m.name,place:m.place,website:m.website,facts:m.facts,source:m.source,attribution:m.attribution,prefill:m.prefill};
    applyPrefill(m.prefill);
    if(A.org) A._needsFor=null;                      // org changed: needs get their defaults on the next screen
    dl("finder_lookup_pick",{country:COUNTRY, source:m.id.split(":")[0], prefilled:Object.keys(m.prefill).join(",")});
    renderFind(STEPS[0]);
    
  }));
  const at=[...new Set(list.map(m=>m.attribution).filter(Boolean))];
  document.getElementById("attrib").textContent = at.length ? "Source: "+at.join(" ") : "";
}

function drawFound(){
  const f=A.find, body=document.getElementById("findbody"), st=A.site;
  const filled=Object.keys(A._pre||{}).map(k=>PRE_LABEL[k]).filter(Boolean);
  const sitefound = st && st.ok ? (st.momentive.length ? `It looks like you already use <b>${esc(st.momentive.map(x=>x.name).join(" and "))}</b>.` :
      st.found.length ? `Your website seems to use ${esc(st.found.map(x=>x.name).join(", "))}.` : "We didn't spot any membership software on your homepage.") : "";
  body.innerHTML=`
    <div class="found">
      <div class="who">${st&&st.logo?`<img src="${st.logo}" alt="">`:""}<div><p class="src" style="margin:0">Is this you?</p><h3>${esc(f.name)}</h3><p class="src">${esc(f.place||"")}</p></div></div>
      ${f.facts.length?`<ul>${f.facts.map(x=>`<li>${esc(x)}</li>`).join("")}</ul>`:""}
      <p class="src">From ${esc(f.source)}. ${filled.length?`We filled in your ${esc(filled.join(", "))}. You can change anything on the next screens.`:"You'll answer the questions as usual."}</p>
      <p><button type="button" class="linkish" id="notus">Not us? Search again</button></p>
    </div>`;
  document.getElementById("notus").addEventListener("click",()=>{ const q=f.name; clearPrefill(); renderFind(STEPS[0]); drawSearch(q); });
}

async function checkSite(url){
  const ws=document.getElementById("webstatus"); if(ws) ws.textContent="Checking your homepage…";
  try{
    const r=await fetch("/proto/finder/site",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({url})}); const d=await r.json();
    A.site=d;
    if(d.ok){
      ["customer","platform"].forEach(k=>{ if(A._pre&&A._pre[k]&&A[k]===A._pre[k]){ delete A[k]; delete A._pre[k]; } });
      const p={}; if(d.momentive.length) p.customer="yes"; if(d.platform) p.platform=d.platform;
      applyPrefill(p);
      dl("finder_site_check",{ok:true, found:d.found.map(x=>x.key).join(","), momentive:d.momentive.length>0});
    } else dl("finder_site_check",{ok:false});
  }catch(e){ A.site={ok:false,error:"We couldn't check that website."}; }
  if(steps()[idx] && steps()[idx].id==="find" && A.find) { drawFound(); if(!A.site.ok){ document.getElementById("webstatus").textContent=A.site.error+" That's fine: you'll answer one more question instead."; } }
}


/* ===== Offline organization lookup (embedded public-registry subset) ===== */
const REG_META={kindPlain:{"501(c)(3)": "Charity (501(c)(3))", "501(c)(4)": "Civic or social welfare group (501(c)(4))", "501(c)(5)": "Labor or agricultural group (501(c)(5))", "501(c)(6)": "Business league, chamber or trade group (501(c)(6))", "501(c)(7)": "Social or recreational club (501(c)(7))", "501(c)(8)": "Fraternal society (501(c)(8))", "501(c)(10)": "Fraternal society (501(c)(10))", "501(c)(19)": "Veterans' organization (501(c)(19))"},sourceName:{"us": "IRS records", "union": "US Department of Labor union reports", "ca": "Canada Revenue Agency charity list", "uk": "Charity Commission register", "au": "ACNC charity register", "nz": "NZ Charities Register"},attrib:{"us": "IRS Exempt Organizations Business Master File", "union": "US Department of Labor, Office of Labor-Management Standards", "ca": "Contains information licensed under the Open Government Licence \u2013 Canada.", "uk": "Contains public sector information licensed under the Open Government Licence v3.0.", "au": "Australian Charities and Not-for-profits Commission register, CC BY 3.0 AU", "nz": "New Zealand Charities Register (Department of Internal Affairs)"},cur:{us:"$",union:"$",ca:"C$",uk:"£",au:"A$",nz:"NZ$"}};
let REG=null;
const REG_READY=(async()=>{
  const bin=Uint8Array.from(atob(document.getElementById("regdata").textContent.trim()),c=>c.charCodeAt(0));
  const txt=await new Response(new Blob([bin]).stream().pipeThrough(new DecompressionStream("gzip"))).text();
  const d=JSON.parse(txt);
  d.key=d.r.map(r=>" "+r[3].toLowerCase().replace(/[^\p{L}\p{N}]+/gu," ").trim()+" ");
  d.low=d.r.map(r=>r[3].toLowerCase());
  REG=d; return d;
})();
function regMoney(n,src){ if(n==null) return null; const c=REG_META.cur[src]||"$";
  for(const [div,suf] of [[1e9,"billion"],[1e6,"million"],[1e3,"thousand"]]) if(n>=div) return `about ${c}${(n/div).toFixed(1).replace(/\.0$/,"")} ${suf}`;
  return c+n.toLocaleString("en-US"); }
async function localLookup(q,country){
  const d=await REG_READY; q=q.trim().toLowerCase().replace(/\s+/g," ").slice(0,80);
  const words=q.match(/[\p{L}\p{N}]+/gu)||[]; if(q.length<3||!words.length) return [];
  const ci=d.t.country.indexOf(country), last=words[words.length-1], full=words.slice(0,-1);
  const hits=[];
  for(let i=0;i<d.r.length;i++){
    if(ci>=0 && d.r[i][0]!==ci) continue;
    const k=d.key[i], starts=d.low[i].startsWith(q);
    if(!starts && !(k.includes(" "+last) && full.every(w=>k.includes(" "+w+" ")))) continue;
    const r=d.r[i], score=(starts?0.3:0)+q.length/Math.max(q.length,d.low[i].length)+Math.min(r[8]||0,5e7)/1e9;
    hits.push([score,i]);
  }
  hits.sort((a,b)=>b[0]-a[0]);
  return hits.slice(0,8).map(([,i])=>{
    const r=d.r[i], T=d.t, src=T.source[r[1]], kind=r[6]>=0?T.kind[r[6]]:null, og=r[7]>=0?T.org[r[7]]:null,
          region=r[5]>=0?T.region[r[5]]:null, yr=r[12]>=0?` (${T.year[r[12]]})`:"";
    const [rev,staff,vol,mem]=[r[8],r[9],r[10],r[11]];
    const facts=[];
    if(kind) facts.push(REG_META.kindPlain[kind]||(kind==="Other"?"Registered charity":kind));
    if(mem) facts.push(`${mem.toLocaleString("en-US")} members${yr}`);
    if(rev) facts.push(`Yearly income ${regMoney(rev,src)}${yr}`);
    if(staff!=null) facts.push(staff?`${staff.toLocaleString("en-US")} paid staff${yr}`:`No paid staff reported${yr}`);
    if(vol) facts.push(`${vol.toLocaleString("en-US")} volunteers${yr}`);
    const pre={}; if(og) pre.org=og;
    if(staff!=null){ if(staff>=6) pre.team="larger"; else if(staff>=1) pre.team="few"; else if((rev||0)<250000) pre.team="vol"; }
    if(mem && (src!=="union" || (rev||0)/mem>=5)) pre.size=mem<250?"xs":mem<1000?"s":mem<=10000?"m":"l";
    return {id:`${src}:${r[2]}`, name:r[3], place:[r[4],region].filter(Boolean).join(", "), website:null, facts,
            prefill:pre, source:REG_META.sourceName[src]||src, attribution:REG_META.attrib[src]};
  });
}

/* ===================== UI ===================== */
const app=document.getElementById("app"), panel=document.getElementById("panel"), grid=document.getElementById("grid"),
      live=document.getElementById("live"), mobilebar=document.getElementById("mobilebar");
let A={}, idx=-1;
const steps=()=>STEPS.filter(s=>!s.when||s.when(A));
const logo=(id,size="",alt=true)=>`<span class="logo ${size}"><img src="${LOGOS[id]||""}" alt="${alt?esc(P[id].name):""}" loading="lazy"></span>`;
const esc=s=>String(s).replace(/[&<>"]/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));

function phaseBar(s){
  const p=PHASE_OF[s.id]??0; A._maxp=Math.max(A._maxp||0,p);
  const frac=Math.max(p,A._maxp);
  return `<ol class="phases" aria-label="Progress">${PHASES.map((l,i)=>`<li class="${i<p?"done":i===p?"now":""}"${i===p?' aria-current="step"':""}><span>${i+1}</span>${esc(l)}</li>`).join("")}</ol>
    <div class="bar" aria-hidden="true"><i style="width:${Math.round((frac+0.5)/PHASES.length*100)}%"></i></div>`;
}
function start(){
  idx=-1; showPanel(false);
  document.title="Help me choose · Momentive product finder";
  app.classList.add("plain");
  app.innerHTML=`<div class="herogrid"><div><p class="eyebrow">Product finder</p>
    <h2 class="hero" tabindex="-1">Not sure which software is right for you?</h2>
    <p class="lead">Answer a few quick questions and we'll point you to the best fit, and tell you why.</p>
    <button type="button" class="primary big" id="go">Help me choose</button>
    <ul class="pills" aria-label="What to expect">
      <li><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M7.5 12.5l3 3 6-6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>A few quick questions</li><li><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M7.5 12.5l3 3 6-6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>No email needed</li><li><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M7.5 12.5l3 3 6-6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>A clear recommendation</li></ul></div>
    <div class="heroart" aria-hidden="true"><p>One of these is probably right for you</p>
      <div class="lg">${["wildapricot","mcpro","ym","netforum","cobalt","nimble","givesmart","path"].map(id=>logo(id,"",false)).join("")}</div></div></div>`;
  document.getElementById("go").addEventListener("click",()=>{idx=0; dl("finder_start",{country:COUNTRY}); render();});
}

function render(){
  const S=steps(), s=S[idx]; app.classList.remove("plain");
  dl("finder_step",{step:s.id, index:idx});
  if(s.type==="find") return renderFind(s);
  const n=S.length-1;
  document.title=`${PHASES[PHASE_OF[s.id]??0]}: ${s.title} · Momentive product finder`;
  const val=A[s.id], pre=A._pre&&A._pre[s.id]!==undefined&&A[s.id]===A._pre[s.id];
  const why = pre ? ((A._preSrc&&A._preSrc[s.id]==="text") ? "We picked this up from what you wrote." : `We filled this in from public records for ${A.find?A.find.name:"your organization"}.`) : "";
  app.innerHTML=`
    ${phaseBar(s)}
    <form novalidate>
      <fieldset aria-describedby="${pre?"pre ":""}${s.hint?"hint ":""}err">
        <legend class="sr">${esc(s.title)}</legend>
        <h2 tabindex="-1">${esc(s.title)}</h2>
        ${pre?`<p class="prefnote" id="pre">${esc(why)} Change it if it's wrong.</p>`:""}
        ${s.hint?`<p class="hint" id="hint">${esc(s.hint)}</p>`:""}
        ${s.id==="scope"&&A.find?`<p class="prefnote">You picked ${esc(A.find.name)}.</p>`:""}
        <div class="opts">${s.opts.map(([v,ic,l,sub])=>{
          const ck = s.type==="radio" ? val===v : (val||[]).includes(v);
          const badge = pre && ck ? `<span class="optbadge">Filled in for you</span>` : "";
          return `<label class="opt${v==="unsure"?" unsure":""}"><input type="${s.type==="radio"?"radio":"checkbox"}" name="${s.id}" value="${v}"${ck?" checked":""}>${ic?`<span class="ic" aria-hidden="true">${ic}</span>`:""}<span><b>${esc(l)}</b>${sub?`<small>${esc(sub)}</small>`:""}${badge}</span></label>`;}).join("")}</div>
      </fieldset>
      ${s.id==="needs"?`<div class="freetext"><label for="ft"><b>Or tell us in your own words</b></label>
        <textarea id="ft" rows="2" placeholder="For example: we run an annual conference with exhibitors and need to take dues online">${esc(A.free||"")}</textarea>
        <button type="button" class="ghost" id="ftgo">Pick these for me</button><p class="src" id="ftnote" role="status"></p></div>`:""}
      <p class="err" id="err" role="alert"></p>
      <div class="nav">
        <button type="button" class="ghost" data-back>Back</button>
        <button type="submit" class="primary">${idx===n-1?"Show my results":"Next"}</button>
      </div>
    </form>`;
  const form=app.querySelector("form");
  form.addEventListener("submit",e=>{e.preventDefault(); next(s,form);});
  app.querySelector("[data-back]").addEventListener("click",()=>{read(s,form); if(idx===0) start(); else {idx--; render();}});  // Tap a single-choice answer to move on. Keyboard (detail 0) never auto-advances.
  if(s.type==="radio") form.querySelectorAll("input").forEach(i=>i.addEventListener("click",e=>{ if(e.detail>0) setTimeout(()=>next(s,form),180); }));
  // "I'm not sure yet" and real needs are mutually exclusive
  if(s.id==="needs") form.addEventListener("change",e=>{
    const t=e.target; if(!t.checked) return;
    form.querySelectorAll('input[name="needs"]').forEach(i=>{ if((t.value==="unsure")!==(i.value==="unsure")) i.checked=false; });
    read(s,form); drawPanel();
  });
  if(s.id==="needs"){
    document.getElementById("ftgo").addEventListener("click",()=>{
      const t=document.getElementById("ft").value.trim(), note=document.getElementById("ftnote"); if(!t){ note.textContent="Type a sentence first."; return; }
      const r=readFreeText(t); A.free=t; dl("finder_free_text",{found:r.needs.join(",")});
      form.querySelectorAll('input[name="needs"]').forEach(i=>{ if(i.value==="unsure") i.checked=false; else if(r.needs.includes(i.value)) i.checked=true; });
      if(r.size && A.size===undefined){ A.size=r.size; A._pre=A._pre||{}; A._pre.size=r.size; A._preSrc=A._preSrc||{}; A._preSrc.size="text"; }
      read(s,form); drawPanel();
      note.textContent = r.needs.length||r.size ? `We picked: ${[...r.needs.map(x=>NEEDS.find(n=>n[0]===x)[2]), r.size?"about how many members you have":""].filter(Boolean).join("; ")}. Check the boxes above and change anything that's wrong.` : "We couldn't match that to anything. Pick from the list above.";
    });
  }
  app.querySelector("h2").focus();
  drawPanel();
}

function read(s,form){
  const v=[...form.querySelectorAll(`input[name="${s.id}"]:checked`)].map(i=>i.value);
  A[s.id]= s.type==="radio" ? v[0] : v; return v;
}

function next(s,form){
  const v=read(s,form);
  if(!v.length){ app.querySelector("#err").textContent = s.type==="radio" ? "Choose an answer to continue, or pick “I'm not sure”." : "Choose at least one, or pick “I'm not sure yet”."; form.querySelector("input").focus(); return; }
  if(A._pre && A._pre[s.id]!==undefined && A[s.id]!==A._pre[s.id]){
    dl("finder_prefill_changed",{field:s.id, from:A._pre[s.id], to:A[s.id]});
    A._changed=(A._changed||[]).concat(s.id); delete A._pre[s.id];
  }
  if(s.id==="scope" && A.scope==="part") ["size","team"].forEach(k=>{ if(A._pre&&A._pre[k]!==undefined&&A[k]===A._pre[k]){ delete A[k]; delete A._pre[k]; } });
  // drop answers to questions that no longer apply
  STEPS.forEach(x=>{ if(x.when && !x.when(A)) delete A[x.id]; });
  announce();
  if(idx>=steps().length-1) return results();
  idx++; render();
}

function announce(){
  if(!has(A,"members") || !A.size) return;
  const L=ladder(A); live.textContent = `${L.inCount} membership option${L.inCount===1?"":"s"} still match.`;
}

function showPanel(on){ panel.hidden=!on; mobilebar.hidden=!on; grid.classList.toggle("has-panel",on); }

function drawPanel(){
  const ne=effNeeds(A);
  if(!A.org){ showPanel(false); return; }
  showPanel(true);
  const L=ladder(A);
  const items=NEEDS.filter(([v])=>ne.includes(v)).map(([v,ic,l])=>{
    let prod="";
    if(v==="members") prod = L.pick ? (L.pick==="specialist"?"A specialist will help you choose":P[L.pick].name) : (A.size ? `${L.inCount} option${L.inCount===1?"":"s"} still match` : "Answer a few more questions");
    else if((v==="jobs"||v==="community") && L.pick==="ym") prod = "Included in YourMembership";
    else if(v==="certify" && L.pick==="cobalt" && A.certlevel!=="exams") prod = "Included in Cobalt";
    else prod = P[NEED_PRODUCT[v]].name;
    const lit = v!=="members" || L.pick;
    const pid = v==="members" ? (L.pick && L.pick!=="specialist" ? L.pick : null) : (prod===P[NEED_PRODUCT[v]].name ? NEED_PRODUCT[v] : null);
    return `<li class="${lit?"lit":""}"><span class="mk" aria-hidden="true">${lit?'<svg width="14" height="14" viewBox="0 0 20 20"><path d="M5 10.5l3.2 3L15 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>':""}</span><span><b>${esc(l)}</b>${pid?`<span style="display:block;margin-top:4px">${logo(pid,"sm")}</span>`:`<small>${esc(prod)}</small>`}</span></li>`;
  }).join("");
  const ladderHtml = ne.includes("members") ? `<details class="ladderbox"><summary>Membership options we're comparing</summary>
    <ul class="ladder">${LADDER.map(id=>{
      const o=L.out[id], cls = L.pick===id ? "pick" : o ? "out" : "in";
      return `<li class="${cls}"><span class="dot" aria-hidden="true">${cls==="pick"?"✓":o?"○":"●"}</span><span>${logo(id,"sm")}<small style="margin-top:3px">${o?esc("Not a match: "+o.charAt(0).toLowerCase()+o.slice(1)):esc(P[id].forWho)}</small></span></li>`;}).join("")}</ul>
    <div class="scale" aria-hidden="true"><span>Smaller groups</span><span>Larger organizations</span></div></details>` : "";
  const count = ne.length ? `${ne.length} need${ne.length>1?"s":""} picked` : "Pick what you need to build your plan";
  panel.innerHTML=`<h2 id="plan-h">Your plan so far</h2><p class="count">${count}</p>
    ${items?`<ul class="needs">${items}</ul>`:`<p class="empty">Your matches will show up here as you answer.</p>`}${ladderHtml}`;
  document.getElementById("mobilebtn").textContent = `See your plan (${ne.length})`;
}

// The share link carries the answers only: no website check details or logo.
function encode(){ try{ return btoa(unescape(encodeURIComponent(JSON.stringify(A,(k,v)=>k==="site"||k==="logo"?undefined:v)))); }catch(e){ return ""; } }

/* What the live version would post to HubSpot's form endpoint (api.hsforms.com .../submit/{portalId}/{formGuid}).
   Confirmed answers only; which ones started as suggestions is recorded separately. Property names are proposals. */
function hubspotPayload(R){
  const m=R.main, v=x=>Array.isArray(x)?x.join(";"):(x||"");
  const fields=[
    ["finder_org_type",A.org],["finder_needs",effNeeds(A)],["finder_member_count",A.size],["finder_staff_size",A.team],
    ["finder_contact_system",A.platform],["finder_certification_type",A.certlevel],["finder_scope",A.scope],["finder_money",A.money],["finder_multi_entity",A.entities],["finder_timeline",A.timeline],["finder_free_text_used",A.free?"yes":""],["finder_existing_customer",A.customer],
    ["finder_recommendation",m?m.id:"talk"],["finder_also_recommended",R.also],["country",COUNTRY_NAMES[COUNTRY]||COUNTRY],
    ["finder_registry_id",A.find?A.find.id:""],["finder_registry_org_name",A.find?A.find.name:""],
    ["finder_prefilled_fields",Object.keys(A._pre||{})],["finder_prefill_corrected",A._changed||[]],
    ["finder_website_detected",A.site&&A.site.ok?A.site.found.map(x=>x.name):[]]
  ].filter(([,x])=>x!==undefined&&x!==""&&!(Array.isArray(x)&&!x.length)).map(([name,x])=>({objectTypeId:"0-1",name,value:v(x)}));
  let hutk=""; try{ hutk=(document.cookie.match(/(?:^|; )hubspotutk=([^;]+)/)||[])[1]||""; }catch(e){}
  return {fields, context:{hutk:hutk||"(hubspotutk cookie on the live site)", pageUri:"https://momentivesoftware.com/help-me-choose/", pageName:"Help me choose"},
          legalConsentOptions:{consent:{consentToProcess:true,text:"(the form's consent text)",communications:[{value:false,subscriptionTypeId:"(marketing subscription id)",text:"Send me occasional news from Momentive"}]}}};
}

function results(){
  const R=plan(A); showPanel(false); app.classList.remove("plain");
  document.title="Your results · Momentive product finder";
  const m=R.main, cust=A.customer==="yes";
  let head, why=[], btn, price="", alt="";
  if(!m){
    head=`Let's talk it through`; why=["Tell us a little about your organization and we'll point you to the right fit."];
    btn={label:"Talk to someone", url:"https://momentivesoftware.com/contact-us/"};
  } else if(m.id==="specialist"){
    head=`Let's match you with a specialist`; why=m.why;
    btn={label:cust?"Talk to your account manager":"Talk to a specialist", url:"https://momentivesoftware.com/demo/"};
    alt=`<p class="meta">Several options fit. A few details decide it, like how many chapters or affiliates you run, how soon you need to launch, and your existing systems.</p><p class="meta">They'll walk you through these options:</p><p style="display:flex;gap:8px;flex-wrap:wrap">${m.options.map(i=>logo(i)).join("")}</p>`;
  } else {
    const p=P[m.id]; head=`<em>${p.name}</em> is your best fit.`; why=m.why.slice(0,2); price=p.price||"";
    btn = cust ? {label:"Talk to your account manager", url:"https://momentivesoftware.com/contact-us/"} : (p.cta || {label:m.talk?"Talk to a specialist":"See a demo", url:"https://momentivesoftware.com/demo/"});
  }
  const also=R.also.map(id=>`<div class="row"><p>${logo(id)}<small style="margin-top:6px">${esc(P[id].line)}</small></p><a href="${P[id].url}">Learn more<span class="sr"> about ${P[id].name}</span></a></div>`).join("");
  const altIds = m ? (m.alts||[m.alt]).filter(Boolean) : [];
  const compare = altIds.map(id=>`<div class="row"><p>${logo(id)}<small style="margin-top:6px">${esc(P[id].forWho)}</small></p><a href="${P[id].url}">Compare<span class="sr"> ${P[id].name}</span></a></div>`).join("");
  const S=steps();
  const summary=S.map((s,i)=>{
    if(s.type==="find") return A.find ? `<li><span><b>Your organization</b><br>${esc(A.find.name)}${A.find.place?`, ${esc(A.find.place)}`:""}</span><button type="button" class="ghost" data-edit="${i}">Change<span class="sr"> your organization</span></button></li>` : "";
    const v=A[s.id], lab=x=>{const o=s.opts.find(o=>o[0]===x); return o?o[2]:x;};
    const t=Array.isArray(v)?(v.length?v.map(lab).join(", "):"None"):lab(v);
    return `<li><span><b>${esc(s.title)}</b><br>${esc(t)}</span><button type="button" class="ghost" data-edit="${i}">Change<span class="sr"> your answer to: ${esc(s.title)}</span></button></li>`;}).join("");
  app.innerHTML=`
    <p class="qnum eyebrow">Your recommendation</p>
    ${m && P[m.id] ? logo(m.id,"lg",false) : ""}
    <h2 class="answer" tabindex="-1">${head}</h2>
    ${A.find?`<p class="meta" style="margin:0 0 10px">For ${esc(A.find.name)}${A.site&&A.site.ok&&A.site.momentive.length?` · We saw ${esc(A.site.momentive.map(x=>x.name).join(" and "))} on your website`:""}</p>`:""}
    ${A.free?`<p class="meta" style="margin:0 0 10px">You told us: “${esc(A.free.slice(0,160))}”</p>`:""}
    ${why.length?`<ul class="why">${why.map(w=>`<li>${esc(w)}</li>`).join("")}</ul>`:""}
    ${price?`<p class="price">${esc(price)}</p>`:""}
    <a class="btn primary big" id="cta" href="${btn.url}">${esc(btn.label)}</a>
    ${m && P[m.id] ? `<p class="meta"><a href="${P[m.id].url}">Learn more about ${P[m.id].name}</a></p>`:""}
    ${alt}
    ${also?`<div class="also"><h3>Also in your plan</h3>${also}</div>`:""}
    <div class="actions">
      <button type="button" class="ghost" id="share">Share these results</button>
      <button type="button" class="ghost" id="email" aria-expanded="false" aria-controls="emailform">Email me this</button>
    </div>
    <form class="emailform" id="emailform" novalidate hidden>
      <div class="field" style="margin:0"><label for="em">Your email</label>
        <input id="em" type="email" autocomplete="email" required aria-describedby="emerr"></div>
      <label class="check"><input type="checkbox" id="optin"><span>Also send me occasional news and tips from Momentive</span></label>
      <p class="err" id="emerr" role="alert" style="margin:0"></p>
      <div><button type="submit" class="primary">Send my results</button></div>
    </form>
    <p class="status" id="status" role="status"></p>
    <details><summary>Not quite right? See other options</summary>
      ${compare?`<h3 style="font-size:1rem">Also worth comparing</h3>${compare}`:""}
      <h3 style="font-size:1rem;margin-top:14px">Your answers</h3>
      <ul class="answers">${summary}</ul>
      <p><a href="https://momentivesoftware.com/contact-us/">Talk to someone instead</a></p>
    </details>
    <details><summary>For the web team: what the live version sends</summary>
      <p class="meta">Posted to HubSpot's form endpoint when the visitor emails their results or books a call. Not sent from this prototype.</p>
      <pre class="payload" id="payload"></pre>
      <p class="meta">GA4 events so far this visit (dataLayer): <span id="dlcount"></span></p>
    </details>
    <div class="nav"><button type="button" class="linkish" id="restart">Start over</button></div>`;
  const link=location.origin+location.pathname+"#r="+encode();
  const text=`Momentive software recommendation: ${m&&P[m.id]?P[m.id].name:"talk to a specialist"}${R.also.length?" plus "+R.also.map(i=>P[i].name).join(", "):""}.\n\nSee the results: ${link}`;
  dl("finder_result",{pick:m?m.id:"talk", also:R.also.join(","), used_lookup:!!A.find, prefilled:Object.keys(A._pre||{}).join(",")});
  document.getElementById("payload").textContent=JSON.stringify(hubspotPayload(R),null,1);
  document.getElementById("dlcount").textContent=(window.dataLayer||[]).map(e=>e.event).filter(Boolean).join(", ");
  document.getElementById("cta").addEventListener("click",()=>dl("finder_cta",{pick:m?m.id:"talk", label:btn.label}));
  const ef=document.getElementById("emailform"), eb=document.getElementById("email");
  eb.addEventListener("click",()=>{ ef.hidden=!ef.hidden; eb.setAttribute("aria-expanded",String(!ef.hidden)); if(!ef.hidden) document.getElementById("em").focus(); });
  ef.addEventListener("submit",e=>{
    e.preventDefault();
    const em=document.getElementById("em"), er=document.getElementById("emerr");
    if(!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(em.value.trim())){ er.textContent="Enter an email address like name@example.org."; em.focus(); return; }
    er.textContent=""; dl("finder_email",{optin:document.getElementById("optin").checked});
    ef.hidden=true; eb.setAttribute("aria-expanded","false");
    document.getElementById("status").textContent="Prototype: in the live version HubSpot emails your results now. Nothing was sent.";
  });
  document.getElementById("share").addEventListener("click",async()=>{
    const st=document.getElementById("status"); dl("finder_share",{});
    try{ if(navigator.share){ await navigator.share({title:"Our software recommendation", text, url:link}); st.textContent=""; }
         else { await navigator.clipboard.writeText(link); st.textContent="Link copied. Paste it anywhere to share."; } }
    catch(e){ if(e && e.name!=="AbortError") st.textContent="Copy this link to share: "+link; }
  });
  app.querySelectorAll("[data-edit]").forEach(b=>b.addEventListener("click",()=>{idx=+b.dataset.edit; render();}));
  document.getElementById("restart").addEventListener("click",()=>{A={}; history.replaceState(null,"",location.pathname); start();});
  history.replaceState(null,"",location.pathname+"#r="+encode());
  app.querySelector("h2").focus();
}

// Opening a shared link goes straight to the results.
(function boot(){
  const h=location.hash.match(/^#r=(.+)$/);
  if(h){ try{ A=JSON.parse(decodeURIComponent(escape(atob(h[1])))); if(A && A.org && A.customer) return results(); }catch(e){} A={}; }
  start();
})();
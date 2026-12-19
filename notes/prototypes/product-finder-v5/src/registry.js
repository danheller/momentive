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


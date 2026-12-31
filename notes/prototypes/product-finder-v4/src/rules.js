/* ===================== FIT RULES (product owners sign off this block) ===================== */
const P = {
  wildapricot:{name:"WildApricot", forWho:"Volunteer-run groups and clubs", url:"https://www.wildapricot.com/",
    cta:{label:"Try it free for 60 days", url:"https://www.wildapricot.com/pricing"}, price:"Starts at $66 a month", line:"Members, dues, events and a website in one easy tool."},
  mcpro:{name:"MemberClicks Professional", forWho:"Small associations of individual members", url:"https://momentivesoftware.com/products/memberclicks/", price:"Starts at $4,500 a year", line:"Membership software for small and growing associations."},
  mctrade:{name:"MemberClicks Trade", forWho:"Chambers and trade groups", url:"https://memberclicks.com/products/trade/", price:"Starts at $3,500 a year", line:"Membership software for groups whose members are businesses."},
  /* PLACEHOLDER (added Nov 2026): ThreeSixty was missing from v3. Copy is from its product page; the fit rules below are a first guess
     and need product marketing's call (especially ThreeSixty vs MemberClicks Trade for chambers and trade groups). No public price yet. */
  ts:{name:"ThreeSixty", forWho:"Associations that want membership, financials and events set up together", url:"https://momentivesoftware.com/products/threesixty/", line:"Membership, financials and events in one configurable system."},
  ym:{name:"YourMembership", forWho:"Associations with a few staff, 1,000 to 10,000 members", url:"https://momentivesoftware.com/products/yourmembership-ams/", line:"Membership software with an online community and job board built in."},
  netforum:{name:"NetForum", forWho:"Mid-size associations with a larger staff", url:"https://momentivesoftware.com/products/netforum-ams/", line:"Powerful membership software that's quick to get running."},
  cobalt:{name:"Cobalt", forWho:"Organizations that use Microsoft", url:"https://momentivesoftware.com/products/cobalt-ams/", line:"Membership software built on Microsoft, with certifications included."},
  nimble:{name:"Nimble", forWho:"Larger associations that use Salesforce", url:"https://momentivesoftware.com/solutions/association-management-software/", demo:"https://momentivesoftware.com/products/nimble-ams/#form", line:"Membership software built on Salesforce."},
  aptify:{name:"Aptify", forWho:"Unions and very large organizations", url:"https://momentivesoftware.com/products/aptify/", line:"Membership software for unions and large, complex organizations."},
  givesmart:{name:"GiveSmart", url:"https://momentivesoftware.com/products/givesmart/", line:"Fundraising for galas, auctions and online giving.", price:"No upfront cost on the pay-as-you-go plan"},
  mip:{name:"MIP Accounting", url:"https://momentivesoftware.com/products/mip-accounting/", line:"Accounting that tracks money by grant and fund."},
  a2z:{name:"A2Z Events", url:"https://momentivesoftware.com/products/a2z-events/", line:"Run conferences and trade shows, including vendor booths and badges."},
  path:{name:"Path LMS", url:"https://momentivesoftware.com/products/path-lms/", line:"Sell and deliver online courses and training."},
  cert:{name:"Certification Management", url:"https://momentivesoftware.com/solutions/certification-management/", line:"Run certification programs, from applications to exams and renewals."},
  careers:{name:"Momentive Careers", url:"https://momentivesoftware.com/products/momentive-careers/", line:"A job board for your members that also brings in revenue."},
  community:{name:"Momentive Community", url:"https://momentivesoftware.com/products/community/", line:"An online space for members to connect."},
  volunteer:{name:"VolunteerMatters", url:"https://momentivesoftware.com/products/volunteermatters/", line:"Sign up, schedule and track volunteers."},
};
const LADDER = ["wildapricot","mcpro","mctrade","ts","ym","netforum","cobalt","nimble","aptify"];
const NEEDS = [
  ["members","👥","Manage members and dues"],["fundraise","💝","Raise money"],["accounting","📒","Track money by grant or fund"],
  ["expo","🎪","Run a conference with vendor booths"],["learning","🎓","Offer online courses or training"],["certify","📜","Give out certifications or licenses"],
  ["jobs","💼","Post jobs for our members"],["community","💬","Give members an online space to connect"],["volunteers","🙋","Organize volunteers"]];
const NEED_PRODUCT = {fundraise:"givesmart",accounting:"mip",expo:"a2z",learning:"path",certify:"cert",jobs:"careers",community:"community",volunteers:"volunteer"};
const DEFAULT_NEEDS = {assoc:["members"],trade:["members"],club:["members"],union:["members"],nonprofit:["fundraise"],foundation:["accounting"],
  gov:["accounting"],ce:["learning"],credential:["certify"],events:["expo"],other:[]};

const STEPS = [
  {id:"find", type:"find", title:"Let's find your organization", hint:"Optional. We'll use public records to fill in some answers for you."},
  {id:"org", type:"radio", title:"What kind of organization are you?", opts:[
    ["assoc","🧑‍💼","A professional association","Our members are people"],
    ["trade","🏢","A chamber or trade group","Our members are businesses"],
    ["club","🤝","A club, chapter or volunteer group",""],
    ["union","✊","A union",""],
    ["nonprofit","💝","A nonprofit or charity",""],
    ["foundation","🏛️","A foundation",""],
    ["gov","🏫","A school district or government office",""],
    ["ce","🩺","A healthcare or training provider","We offer courses"],
    ["credential","📜","A certification or licensing board",""],
    ["events","🎪","An event or trade show company",""],
    ["other","❔","Something else",""]]},
  {id:"needs", type:"check", title:"What do you need help with?", hint:"Pick as many as you like. We've started you off with the usual ones.",
   opts:NEEDS.map(([v,ic,l])=>[v,ic,l,""]).concat([["unsure","🤔","I'm not sure yet",""]])},
  {id:"size", type:"radio", when:a=>has(a,"members"), title:"How many members do you have?", opts:[
    ["xs","","Fewer than 250",""],["s","","250 to 1,000",""],["m","","1,000 to 10,000",""],["l","","More than 10,000",""],["unsure","🤔","I'm not sure",""]]},
  {id:"team", type:"radio", when:a=>has(a,"members"), title:"Who runs things day to day?", opts:[
    ["vol","","All volunteers","No paid staff"],["few","","A few paid staff","About 1 to 5 people"],["larger","","A larger staff","6 or more people"],["unsure","🤔","I'm not sure",""]]},
  {id:"platform", type:"radio", when:a=>has(a,"members") && isLarge(a) && a.org!=="union", title:"Do you already use Salesforce or Microsoft for your contacts?",
   hint:"Some of our options are built on these. If you don't know, that's fine.", opts:[
    ["unsure","🤔","I'm not sure",""],["sf","","Yes, Salesforce",""],["ms","","Yes, Microsoft",""],["no","","No, neither",""]]},
  {id:"certlevel", type:"radio", when:a=>has(a,"certify"), title:"What do your certifications involve?", opts:[
    ["simple","","Mostly renewals and tracking hours",""],["exams","","Exams and testing",""],["unsure","🤔","I'm not sure",""]]},
  {id:"customer", type:"radio", title:"Do you already use any Momentive software?", opts:[
    ["no","","No",""],["yes","","Yes",""],["unsure","🤔","I'm not sure",""]]},
];

function has(a,n){return effNeeds(a).includes(n)}
function effNeeds(a){const n=a.needs||[]; return (n.includes("unsure")||!n.length) && a.org ? (DEFAULT_NEEDS[a.org]||[]).concat(n.filter(x=>x!=="unsure")) : n.filter(x=>x!=="unsure")}
function isLarge(a){return a.size==="l" || (a.size==="m" && a.team==="larger") || (a.size==="unsure" && a.team==="larger")}
function isSmall(a){return a.org==="club" || a.team==="vol" || a.size==="xs"}

/* Which membership options still fit, and why the others don't (shown in the plan panel). */
function ladder(a){
  const out={}; const no=(id,why)=>{ if(!out[id]) out[id]=why; };
  if(a.org==="trade") no("mcpro","For groups whose members are people");
  if(a.org && a.org!=="trade") no("mctrade","For chambers and trade groups");
  if(a.org==="club"){ ["ts","ym","netforum","cobalt","nimble","aptify"].forEach(id=>no(id,"For organizations with paid staff")); }
  if(a.org==="union"){ ["wildapricot","mcpro","mctrade","ts","ym"].forEach(id=>no(id,"Not built for unions")); }
  const sz={xs:["wildapricot","mcpro","mctrade"], s:["wildapricot","mcpro","mctrade","ts","ym"], m:["ts","ym","netforum","cobalt","nimble","aptify"], l:["netforum","cobalt","nimble","aptify"]}[a.size];
  if(sz) LADDER.forEach(id=>{ if(!sz.includes(id)) no(id, LADDER.indexOf(id) < LADDER.indexOf(sz[0]) ? "For smaller groups" : "For bigger organizations"); });
  if(a.team==="vol") LADDER.forEach(id=>{ if(id!=="wildapricot") no(id,"Needs paid staff to run it"); });
  if(a.team==="few") ["cobalt","nimble","aptify"].forEach(id=>no(id,"Needs a larger staff"));
  if(a.team==="larger") no("wildapricot","Made for volunteer-run groups");
  if(a.platform==="sf") LADDER.forEach(id=>{ if(id!=="nimble") no(id,"You use Salesforce, and Nimble is built on it"); });
  if(a.platform==="ms") LADDER.forEach(id=>{ if(id!=="cobalt") no(id,"You use Microsoft, and Cobalt is built on it"); });
  if(a.platform==="no"){ no("nimble","Built on Salesforce"); no("cobalt","Built on Microsoft"); }
  const done = has(a,"members") && a.size && a.team && (a.org==="union" || !isLarge(a) || a.platform);
  const pick = done ? pickMembership(a).id : null;
  if(pick && out[pick]) delete out[pick];
  return {out, pick, inCount: LADDER.filter(id=>!out[id]).length};
}

/* Final membership pick. id "specialist" means: very large, no platform; a person helps choose. */
function pickMembership(a){
  if(isSmall(a)) return {id:"wildapricot", why:[a.team==="vol"||a.org==="club"?"It's made for groups run by volunteers":"It's simple, affordable and you can set it up yourself","You can try it free for 60 days"], alt:a.org==="trade"?"mctrade":"mcpro"};
  if(a.org==="union") return {id:"aptify", why:["It's built for unions","A specialist will help set it up for you"], talk:true};
  if(a.platform==="sf") return {id:"nimble", why:["You already use Salesforce, and Nimble is built on it"]};
  if(a.platform==="ms") return {id:"cobalt", why:["You already use Microsoft, and Cobalt is built on it"].concat(has(a,"certify")?["Certifications are included"]:[])};
  if(a.size==="s" || (a.size==="unsure" && a.team==="few") || (a.size==="unsure" && a.team==="unsure"))
    return a.org==="trade" ? {id:"mctrade", why:["Your members are businesses","It's sized for groups like yours"], alt:"ym"}
                           : {id:"mcpro", why:["It's sized for small and growing associations","Your team can run it without IT help"], alt:"ym"};
  if(a.size==="m" && a.team!=="larger") return {id:"ym", why:["It fits associations your size with a small staff","An online community and job board are built in"], alt:"netforum"};
  if(a.size==="m" || a.size==="unsure") return {id:"netforum", why:["It has the depth a mid-size association needs","It's quick to get running"], alt:"nimble"};
  return {id:"specialist", why:["Large organizations have more choices to weigh","A specialist will walk you through the best options for you"], options:["netforum","nimble","aptify"], talk:true};
}

function plan(a){
  const items=[]; let main=null;
  if(has(a,"members")) main=pickMembership(a);
  effNeeds(a).forEach(n=>{
    if(n==="members") return;
    let id=NEED_PRODUCT[n];
    if(n==="certify" && main && main.id==="cobalt" && a.certlevel!=="exams") return;          // simple certifications are inside Cobalt
    if((n==="jobs"||n==="community") && main && main.id==="ym") return;                       // built into YourMembership
    items.push(id);
  });
  if(!main && items.length) main={id:items.shift(), why:[]};
  if(main && !main.why.length) main.why=defaultWhy(main.id,a);
  // PLACEHOLDER: until ThreeSixty has real rules, offer it as a comparison wherever the ladder doesn't rule it out.
  if(main && LADDER.includes(main.id) && main.id!=="ts"){ const L=ladder(a);
    main.alts=[main.alt].concat(L.out.ts?[]:["ts"]).filter((x,i,r)=>x&&x!==main.id&&r.indexOf(x)===i); }
  return {main, also:items.slice(0,4)};
}
function defaultWhy(id,a){
  return ({givesmart:["It's built for nonprofit fundraising","Galas, auctions and online giving in one place"],
    mip:["It tracks money by grant and fund",a.org==="gov"?"It's made for schools and government offices":"It's made for nonprofits and foundations"],
    a2z:["It's built for events with vendor booths"], path:["It's built for selling courses and training"],
    cert:[a.certlevel==="exams"?"It handles exams and testing":"It's built for certification programs"],
    careers:["It adds a job board that brings in revenue"], community:["It gives members a place to connect"], volunteer:["It makes volunteer scheduling easy"]}[id])||[];
}


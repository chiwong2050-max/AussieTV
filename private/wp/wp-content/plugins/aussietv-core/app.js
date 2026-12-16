(()=>{
const D=ATV.ch, $=id=>document.getElementById(id), esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const qs=new URLSearchParams(location.search);
let sec=qs.get("s")||LS.g("atv_sec","tv"); if(!["tv","radio","movies","later"].includes(sec)) sec="tv";
let cat="All", cc=LS.g("atv_cc",""), q="", shown=60;
let prefs=LS.g("atv_prefs",null), later=LS.g("atv_later",LS.g("atv_fav",[])), fam=LS.g("atv_fam",false);
$("fam").checked=fam;
const SN={tv:"TV",radio:"Radio",movies:"Free movies",later:"Favourites"};
function sync(){ if(!ATV.li) return; fetch("/wp-json/atv/v1/me",{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-WP-Nonce":ATV.rn},body:JSON.stringify({prefs:prefs||{},later})}).catch(()=>{}); }
if(ATV.li) fetch("/wp-json/atv/v1/me",{credentials:"same-origin",headers:{"X-WP-Nonce":ATV.rn}}).then(r=>r.json()).then(j=>{
  let ch=false; if(j.prefs&&!prefs){prefs=j.prefs;LS.s("atv_prefs",prefs);ch=true}
  if(Array.isArray(j.later)){const m=[...new Set([...later,...j.later])]; if(m.length!==later.length||m.length!==j.later.length){later=m;LS.s("atv_later",later);sync()} ch=true}
  if(ch) render();}).catch(()=>{});
function score(c){ if(!prefs) return 0; let s=0;
  if((prefs.cats||[]).includes(c.c)) s+=3; if((prefs.ccs||[]).includes(c.cc)) s+=2; if((prefs.langs||[]).includes(c.l)) s+=2;
  if(c.cc==="AU") s+=.5; if(c.nw) s+=.5; return s; }
function pool(){ let L=sec==="later"?D.filter(c=>later.includes(c.id)):D.filter(c=>c.s===sec); if(fam) L=L.filter(c=>c.f); return L; }
function card(c){
  const on=later.includes(c.id), tags=[];
  if(c.cc&&c.co) tags.push(`<span class="tag">${esc(c.co)}</span>`);
  if(c.l) tags.push(`<span class="tag">${esc(c.l)}</span>`);
  if(c.si) tags.push(`<span class="tag si">Free sign-in</span>`);
  if(c.g) tags.push(`<span class="tag si">${esc(c.g)}</span>`);
  if(c.sf) tags.push(`<span class="tag sf" title="${esc(c.fn)}">State-funded</span>`);
  if(c.nw) tags.push(`<span class="tag">New</span>`);
  return `<a class="tile" href="${esc(c.u)}" data-id="${esc(c.id)}" data-s="${c.s}" target="_blank" rel="noopener nofollow"><span class="badge" style="background:${esc(c.bc)}">${esc(c.bd)}</span><span class="n">${esc(c.n)}</span><span class="m">${esc(c.b)}${c.y?" · "+c.y:""} · ${esc(c.c)}</span><span class="d">${esc(c.d)}</span><span class="tags">${tags.join("")}</span>${c.cr?`<span class="cr">Source: ${esc(c.cr)}</span>`:""}<span class="watch">${c.s==="radio"?"Listen on":"Watch on"} ${esc(c.p)} ↗</span><button class="fav" aria-pressed="${on}" aria-label="Add to favourites" data-f="${esc(c.id)}">★</button></a>`;
}
function filters(){
  const P=pool(), cs=[...new Set(P.map(c=>c.cc+"|"+c.co))].filter(x=>x!=="|").sort((a,b)=>a.split("|")[1].localeCompare(b.split("|")[1]));
  if(cc && !cs.some(x=>x.startsWith(cc+"|"))) cc="";
  $("cc").innerHTML=`<option value="">🌏 All countries (${cs.length})</option>`+cs.map(x=>{const[k,v]=x.split("|");return `<option value="${esc(k)}"${k===cc?" selected":""}>${esc(v)}</option>`}).join("");
  const P2=cc?P.filter(c=>c.cc===cc):P, cats=["All",...[...new Set(P2.map(c=>c.c))].sort()]; if(!cats.includes(cat)) cat="All";
  $("chips").innerHTML=cats.map(x=>`<button class="chip" aria-pressed="${x===cat}" data-c="${esc(x)}">${esc(x)}</button>`).join("");
}
function render(){
  document.querySelectorAll(".tab").forEach(t=>t.setAttribute("aria-selected",t.dataset.s===sec));
  document.querySelectorAll(".nav a").forEach(a=>a.classList.toggle("on",a.dataset.sec===sec));
  filters();
  let L=pool(); if(cc) L=L.filter(c=>c.cc===cc); if(cat!=="All") L=L.filter(c=>c.c===cat);
  const t=q.trim().toLowerCase(); if(t) L=D.filter(c=>(!fam||c.f)&&[c.n,c.b,c.co,c.c,c.l,c.d].join(" ").toLowerCase().includes(t));
  L=L.map((c,i)=>[c,score(c),i]).sort((a,b)=>b[1]-a[1]||a[2]-b[2]).map(x=>x[0]);
  const fy=$("foryou");
  if(prefs&&!t&&!cc&&cat==="All"&&sec!=="later"){ const top=L.filter(c=>score(c)>=2).slice(0,8);
    fy.innerHTML=top.length?`<div class="foryou"><h2 class="cat">✨ For you</h2><div class="grid">${top.map(card).join("")}</div></div>`:""; } else fy.innerHTML="";
  const h=t?`Search results (${L.length})`:`${SN[sec]}${cc?" · "+esc($("cc").selectedOptions[0]?.text||""):""}${cat!=="All"?" · "+esc(cat):""} (${L.length})`;
  if(!L.length){ $("list").innerHTML=`<h2 class="cat">${h}</h2><div class="empty">${sec==="later"&&!t?"Tap ★ on any card to save it here.":"Nothing here yet — try another filter."}</div>`; return; }
  $("list").innerHTML=`<h2 class="cat">${h}</h2><div class="grid">${L.slice(0,shown).map(card).join("")}</div>`+(L.length>shown?`<button class="more" id="more">Show more (${L.length-shown})</button>`:"");
}
document.querySelectorAll(".tab").forEach(t=>t.onclick=()=>{sec=t.dataset.s;LS.s("atv_sec",sec);cat="All";shown=60;render()});
document.querySelectorAll(".nav a[data-sec]").forEach(a=>{ if(["tv","radio","movies","later"].includes(a.dataset.sec)) a.onclick=e=>{e.preventDefault();sec=a.dataset.sec;LS.s("atv_sec",sec);cat="All";shown=60;history.replaceState(null,"",sec==="tv"?"/":"/?s="+sec);render()}});
$("cc").onchange=e=>{cc=e.target.value;LS.s("atv_cc",cc);cat="All";shown=60;render()};
$("fam").onchange=e=>{fam=e.target.checked;LS.s("atv_fam",fam);render()};
$("q").oninput=e=>{q=e.target.value;shown=60;render()};
$("chips").onclick=e=>{const b=e.target.closest(".chip"); if(b){cat=b.dataset.c;shown=60;render()}};
document.addEventListener("click",e=>{ if(e.target.id==="more"){shown+=60;render();} });
let pend=null; const sh=$("shade"),dw=$("dw");
function closeS(){sh.classList.remove("open");dw.classList.remove("open");$("ip").classList.remove("open")}
document.querySelector("main").addEventListener("click",e=>{
  const f=e.target.closest(".fav"); if(f){e.preventDefault();e.stopPropagation();const id=f.dataset.f;later=later.includes(id)?later.filter(x=>x!==id):[...later,id];LS.s("atv_later",later);sync();render();return}
  const a=e.target.closest("a.tile"); if(!a) return;
  if(LS.g("atv_dw",false)) return; e.preventDefault(); pend=a.href; sh.classList.add("open"); dw.classList.add("open");
});
$("dwc").onclick=closeS; sh.onclick=closeS;
$("dwo").onclick=()=>{ if($("dwn").checked) LS.s("atv_dw",true); closeS(); if(pend) window.open(pend,"_blank","noopener"); };
/* interests picker */
const top=(k,n)=>{const m={};D.forEach(c=>{if(c[k])m[c[k]]=(m[c[k]]||0)+1});return Object.entries(m).sort((a,b)=>b[1]-a[1]).slice(0,n).map(x=>x[0])};
const coName={}; D.forEach(c=>coName[c.cc]=c.co);
function pick(){ const p=prefs||{cats:[],ccs:[],langs:[]};
  const mk=(el,arr,sel,lab)=>{$(el).innerHTML=arr.map(v=>`<button class="chip" aria-pressed="${sel.includes(v)}" data-v="${esc(v)}">${esc(lab?lab(v):v)}</button>`).join("");$(el).onclick=e=>{const b=e.target.closest(".chip");if(b)b.setAttribute("aria-pressed",b.getAttribute("aria-pressed")!=="true")}};
  mk("ipc",[...new Set(D.map(c=>c.c))].sort(),p.cats||[]); mk("ipcc",["AU",...top("cc",30).filter(x=>x!=="AU")],p.ccs||[],v=>coName[v]||v); mk("ipl",top("l",18),p.langs||[]);
  sh.classList.add("open"); $("ip").classList.add("open"); }
const val=el=>[...$(el).querySelectorAll('.chip[aria-pressed="true"]')].map(b=>b.dataset.v);
$("ipok").onclick=()=>{closeS();prefs={cats:val("ipc"),ccs:val("ipcc"),langs:val("ipl")};LS.s("atv_prefs",prefs);try{sync()}catch(e){}render()};
$("ipx").onclick=()=>{ closeS(); if(!prefs){prefs={cats:[],ccs:[],langs:[]};LS.s("atv_prefs",prefs)} };
addEventListener("keydown",e=>{if(e.key==="Escape")closeS()});
$("editint").onclick=e=>{e.preventDefault();pick()};
/* install prompt */
let bip=null; addEventListener("beforeinstallprompt",e=>{e.preventDefault();bip=e;$("inst").classList.add("show")});
$("instb").onclick=()=>{ if(bip){bip.prompt();bip=null;$("inst").classList.remove("show")} };
if(/iPhone|iPad/.test(navigator.userAgent)&&!navigator.standalone&&!LS.g("atv_ios",false)){$("inst").querySelector("span").textContent="📲 On iPhone/iPad: tap Share, then “Add to Home Screen”.";$("instb").textContent="OK";$("instb").onclick=()=>{LS.s("atv_ios",true);$("inst").classList.remove("show")};$("inst").classList.add("show")}
render(); if(prefs===null && !qs.get("noint") && !LS.g("atv_ipseen",false)) { LS.s("atv_ipseen",true); setTimeout(pick,400); }
})();

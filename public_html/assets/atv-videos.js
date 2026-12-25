/* Aussie TV curated video hub (20261223): Australian documentaries & travel videos.
   Lite YouTube embeds: the thumbnail is shown first and the youtube-nocookie iframe is
   only created after the visitor clicks play. No tracking, no YouTube API, no external libraries.
   Data: /assets/curated-videos.json (curated, verified videos only).
   Runs only on /, /plays-here/ and /free-movies/ and adds one section at the end of <main>. */
(function(){
"use strict";
if(window.ATVV)return;
window.ATVV={v:"20261223a"};
var D=document;
var ALL=["australia-travel","wildlife","outback","great-barrier-reef","aboriginal-culture","aussie-history","national-parks","public-broadcast"];
var CONFIG={
 "/":{heading:"Australian documentaries & travel videos",sub:"Curated Australian documentaries and travel videos from official YouTube channels. Search, or pick a topic.",cats:ALL,home:true},
 "/free-movies":{heading:"Free Australian documentaries",sub:"Documentaries about Australian history, Aboriginal and Torres Strait Islander culture, wildlife and the Great Barrier Reef.",cats:["aussie-history","aboriginal-culture","wildlife","great-barrier-reef"]},
 "/plays-here":{heading:"Australian travel & nature videos",sub:"Travel and nature videos about Australia, from city guides to outback road trips and national parks.",cats:["australia-travel","wildlife","outback","national-parks"]}
};
function here(){var p=String(location.pathname||"/").toLowerCase();if(p.length>1)p=p.replace(/\/+$/,"");return p||"/"}
var cfg=CONFIG[here()];
if(!cfg)return;
function esc(s){return String(s==null?"":s).replace(/[&<>"']/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]})}
function dur(s){s=Math.max(0,Math.round(+s||0));var h=Math.floor(s/3600),m=Math.floor(s%3600/60),x=s%60;return(h?h+":"+String(m).padStart(2,"0"):m)+":"+String(x).padStart(2,"0")}
function slugify(s){
 s=String(s||"");
 try{s=s.normalize("NFD").replace(/[\u0300-\u036f]/g,"")}catch(e){}
 s=s.toLowerCase().replace(/[^a-z0-9]+/g,"-").replace(/^-+|-+$/g,"");
 if(s.length>60){s=s.slice(0,60);if(s.indexOf("-")>=0)s=s.slice(0,s.lastIndexOf("-"));s=s.replace(/^-+|-+$/g,"")}
 return s;
}
function vpage(v){return "/videos/watch/"+(v.slug||(slugify(v.title)+"-"+v.id))+"/"}
function label(slug,sec){return(sec&&sec.label)||slug}
function populated(sec){return!!(sec&&sec.videos&&sec.videos.length>=2)}
function hubLink(slug,sec,inner){return populated(sec)?'<a href="/videos/'+esc(slug)+'/">'+inner+'</a>':inner}
function card(v){
 var u=vpage(v);
 return '<article class="atvv-card" data-title="'+esc(String(v.title||"").toLowerCase())+'">'+
  '<div class="atvv-media" data-id="'+esc(v.id)+'" data-title="'+esc(v.title)+'">'+
   '<img src="'+esc(v.thumb)+'" alt="'+esc(v.title)+'" loading="lazy" decoding="async" width="480" height="360">'+
   '<button type="button" class="atvv-play" aria-label="Play video: '+esc(v.title)+'">▶</button>'+
  '</div>'+
  '<div class="atvv-body"><h3><a href="'+esc(u)+'">'+esc(v.title)+'</a></h3><p class="atvv-meta">Credit: '+esc(v.channel)+' · '+dur(v.duration_s)+'</p>'+
  '<a class="atvv-watch" href="'+esc(u)+'">Video page</a></div></article>';
}
function play(m){
 var id=m.getAttribute("data-id");if(!id)return;
 var f=D.createElement("iframe");
 f.src="https://www.youtube-nocookie.com/embed/"+encodeURIComponent(id)+"?autoplay=1&playsinline=1&rel=0&modestbranding=1";
 f.title=m.getAttribute("data-title")||"Video";
 f.setAttribute("allow","accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture");
 f.setAttribute("allowfullscreen","");
 f.setAttribute("loading","lazy");
 m.textContent="";m.appendChild(f);
}
function build(d){
 var sections=d&&d.sections;if(!sections)return;
 var host=D.getElementById("main")||D.querySelector("main");
 if(!host||D.getElementById("atvv-hub"))return;
 var sec=D.createElement("section");
 sec.className="atvv-hub";sec.id="atvv-hub";sec.setAttribute("aria-labelledby","atvv-title");
 var html='<h2 id="atvv-title">'+esc(cfg.heading)+'</h2><p class="atvv-sub">'+esc(cfg.sub)+'</p>'+
  '<input type="search" class="atvv-search" id="atvv-search" placeholder="Search videos by title…" aria-label="Search videos by title" autocomplete="off">';
 if(cfg.home)html+='<div class="atvv-chips" id="atvv-chips" role="group" aria-label="Filter videos by topic"></div>';
 html+='<div id="atvv-groups"></div><p class="atvv-none" hidden>No videos match your search.</p>'+
  '<p class="atvv-more" style="margin-top:18px"><a href="/videos/">All Australian video topics →</a></p>';
 sec.innerHTML=html;
 host.appendChild(sec); /* just before </main> */
 var groups=sec.querySelector("#atvv-groups"),input=sec.querySelector("#atvv-search"),none=sec.querySelector(".atvv-none");
 var active="all";
 if(cfg.home){
  var chips=sec.querySelector("#atvv-chips");
  var list=[["all","All"]].concat(cfg.cats.filter(function(c){return sections[c]&&sections[c].videos&&sections[c].videos.length}).map(function(c){return[c,label(c,sections[c])]}));
  chips.innerHTML=list.map(function(x){return '<button type="button" class="atvv-chip" data-cat="'+esc(x[0])+'" aria-pressed="'+String(x[0]==="all")+'">'+esc(x[1])+'</button>'}).join("");
  chips.addEventListener("click",function(e){
   var b=e.target.closest&&e.target.closest(".atvv-chip");if(!b)return;
   active=b.getAttribute("data-cat")||"all";
   [].forEach.call(chips.querySelectorAll(".atvv-chip"),function(x){x.setAttribute("aria-pressed",String(x===b))});
   draw();
  });
 }
 function draw(){
  var q=input.value.trim().toLowerCase(),out="",shown=0;
  cfg.cats.forEach(function(slug){
   var s=sections[slug];if(!s||!s.videos||!s.videos.length)return;
   if(cfg.home&&active!=="all"&&slug!==active)return;
   var vs=s.videos.filter(function(v){return !q||String(v.title||"").toLowerCase().indexOf(q)>=0});
   if(!vs.length)return;
   var cap=(q||!cfg.home||active!=="all")?vs.length:3;
   var show=vs.slice(0,cap);
   out+='<div class="atvv-group" data-cat="'+esc(slug)+'"><h3>'+hubLink(slug,s,esc(label(slug,s)))+'</h3><div class="atvv-grid">'+show.map(card).join("")+'</div>';
   out+='<p class="atvv-more">'+hubLink(slug,s,"View all "+esc(label(slug,s))+" videos")+'</p></div>';
   shown++;
  });
  groups.innerHTML=out;
  none.hidden=shown>0;
  [].forEach.call(groups.querySelectorAll(".atvv-media"),function(m){
   var b=m.querySelector(".atvv-play");if(b)b.addEventListener("click",function(){play(m)});
  });
 }
 input.addEventListener("input",draw);
 draw();
}
fetch("/assets/curated-videos.json").then(function(r){return r.ok?r.json():null}).then(function(d){if(d)build(d)}).catch(function(){});
})();

// বাংলা মন্তব্য: ব্রাউজারের সব কাজ, মেনু মানচিত্র অফলাইন আর ভাষা। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
(function(){
"use strict";
var reduced=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Navigation toggles (public masthead + operations sidebar) */
var menu=document.getElementById('menuBtn'),side=document.getElementById('sidebar'),pub=document.getElementById('pubNav');
function setMenu(open){
  var target=side||pub; if(!target)return;
  target.classList.toggle('open',open);
  if(menu){menu.setAttribute('aria-expanded',open?'true':'false');
    menu.setAttribute('aria-label',open?'Close menu':(side?'Open operations menu':'Open menu'));}
}
if(menu&&(side||pub)) menu.addEventListener('click',function(){
  var target=side||pub; setMenu(!target.classList.contains('open'));
});
if(pub) pub.querySelectorAll('a').forEach(function(a){a.addEventListener('click',function(){setMenu(false);});});
window.addEventListener('resize',function(){if(window.innerWidth>700&&pub)setMenu(false);});
document.addEventListener('keydown',function(e){
  if(e.key==='Escape'){setMenu(false); if(menu)menu.focus();}
});
if(side) side.querySelectorAll('a').forEach(function(a){a.addEventListener('click',function(){setMenu(false);});});

/* Flash dismiss */
document.querySelectorAll('[data-dismiss]').forEach(function(btn){
  btn.addEventListener('click',function(){var a=btn.closest('.alert');if(a)a.remove();});
});

/* Show or hide password */
document.querySelectorAll('[data-password-toggle]').forEach(function(btn){
  btn.addEventListener('click',function(){
    var input=document.getElementById(btn.getAttribute('data-password-toggle'));
    if(!input)return;
    var show=input.type==='password';
    input.type=show?'text':'password';
    btn.textContent=show?'Hide':'Show';
    btn.setAttribute('aria-pressed',show?'true':'false');
    btn.setAttribute('aria-label',(show?'Hide':'Show')+' password');
    input.focus();
  });
});

/* Geography picker: division, district, upazila, union cascade plus
   full national union search, in the confirmed design. */
var BN = document.documentElement.lang === 'bn';
function bnText(en, bn){ return BN ? bn : en; }
document.querySelectorAll('[data-area-picker]').forEach(function(picker){
  var base=(window.SHONGJOG&&window.SHONGJOG.base)||'';
  var selects={};
  picker.querySelectorAll('select[data-level]').forEach(function(sel){selects[sel.getAttribute('data-level')]=sel;});
  var hidden=picker.querySelector('[data-area-value]');
  var chosen=picker.querySelector('[data-area-chosen]');
  var search=picker.querySelector('[data-union-search]');
  var results=picker.querySelector('[data-search-results]');
  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
  function fill(sel,rows,hintText){
    sel.innerHTML='';
    var first=document.createElement('option');first.value='';first.textContent=hintText;sel.appendChild(first);
    rows.forEach(function(row){
      var opt=document.createElement('option');
      opt.value=row.id;
      opt.textContent=row.name+' · '+row.name_bn;
      opt.setAttribute('data-name',row.name);opt.setAttribute('data-name-bn',row.name_bn);
      opt.setAttribute('data-path',row.path||row.name);
      opt.setAttribute('data-bbs',row.bbs_code||'');
      opt.setAttribute('data-lat',row.lat==null?'':row.lat);
      opt.setAttribute('data-lng',row.lng==null?'':row.lng);
      sel.appendChild(opt);
    });
    sel.disabled=rows.length===0;
  }
  function resetFrom(level){
    var order=['division','district','upazila','union'];
    var placeholders={
      district:bnText('Choose division first','আগে বিভাগ বাছুন'),
      upazila:bnText('Choose district first','আগে জেলা বাছুন'),
      union:bnText('Choose upazila first','আগে উপজেলা বাছুন')};
    for(var i=order.indexOf(level)+1;i<order.length;i++) fill(selects[order[i]],[],placeholders[order[i]]);
    hidden.value='';
    chosen.innerHTML='<span class="mut">'+bnText('No union chosen yet. Search above or choose step by step.','কোনো ইউনিয়ন বাছা হয়নি। ওপরে খুঁজুন অথবা ধাপে ধাপে বাছুন।')+'</span>';
  }
  function loadChildren(parentId,level,hintText){
    return fetch(base+'/api/v1/geography/children?parent_id='+encodeURIComponent(parentId),{headers:{Accept:'application/json'}})
      .then(function(r){return r.json();})
      .then(function(payload){ fill(selects[level],(payload&&payload.data)||[],hintText); })
      .catch(function(){ fill(selects[level],[],hintText); });
  }
  function showChosen(opt){
    if(!opt||!opt.value){ resetFrom('upazila'); return; }
    hidden.value=opt.value;
    var path=(opt.getAttribute('data-path')||'').split(',').map(function(v){return v.trim();});
    var coords=(opt.getAttribute('data-lat')&&opt.getAttribute('data-lng'))
      ? Number(opt.getAttribute('data-lat')).toFixed(4)+', '+Number(opt.getAttribute('data-lng')).toFixed(4)
      : bnText('No coordinates listed','স্থানাঙ্ক নেই');
    chosen.innerHTML='<b>'+esc(opt.getAttribute('data-name'))+' · '+esc(opt.getAttribute('data-name-bn'))+'</b><br>'
      +esc(path.slice(1).join(' · '))
      +'<br><span class="mono small">BBS '+esc(opt.getAttribute('data-bbs')||bnText('not listed','তালিকায় নেই'))+' · '+esc(coords)+'</span>';
  }
  selects.division.addEventListener('change',function(){
    resetFrom('division');
    if(this.value) loadChildren(this.value,'district',bnText('Choose district','জেলা বাছুন'));
  });
  selects.district.addEventListener('change',function(){
    resetFrom('district');
    if(this.value) loadChildren(this.value,'upazila',bnText('Choose upazila','উপজেলা বাছুন'));
  });
  selects.upazila.addEventListener('change',function(){
    resetFrom('upazila');
    if(this.value) loadChildren(this.value,'union',bnText('Choose union','ইউনিয়ন বাছুন'));
  });
  selects.union.addEventListener('change',function(){ showChosen(this.options[this.selectedIndex]); });
  if(search&&results){
    var timer=null;
    search.addEventListener('input',function(){
      clearTimeout(timer);
      var q=search.value.trim();
      if(q.length<2){results.hidden=true;results.innerHTML='';return;}
      timer=setTimeout(function(){
        fetch(base+'/api/v1/geography/search?q='+encodeURIComponent(q),{headers:{Accept:'application/json'}})
          .then(function(r){return r.json();})
          .then(function(payload){
            var rows=(payload&&payload.data)||[];
            results.innerHTML='';
            if(!rows.length){
              results.innerHTML='<li><button type="button" disabled>'+bnText('No match found','কোনো মিল পাওয়া যায়নি')+'</button></li>';
              results.hidden=false;return;
            }
            rows.slice(0,8).forEach(function(row){
              var li=document.createElement('li');
              var b=document.createElement('button');b.type='button';
              var parts=(row.path||'').split(',').map(function(v){return v.trim();});
              b.innerHTML=esc(row.name)+' · '+esc(row.name_bn)
                +'<span class="meta">'+esc(parts.slice(1).join(' · '))+'</span>';
              b.addEventListener('click',function(){
                hidden.value=row.id;
                var optRow=document.createElement('option');
                optRow.value=row.id;
                optRow.setAttribute('data-name',row.name);optRow.setAttribute('data-name-bn',row.name_bn);
                optRow.setAttribute('data-path',row.path||row.name);optRow.setAttribute('data-bbs',row.bbs_code||'');
                optRow.setAttribute('data-lat',row.lat==null?'':row.lat);optRow.setAttribute('data-lng',row.lng==null?'':row.lng);
                showChosen(optRow);
                results.hidden=true;search.value=row.name;
              });
              li.appendChild(b);results.appendChild(li);
            });
            results.hidden=false;
          })
          .catch(function(){results.hidden=true;});
      },220);
    });
    document.addEventListener('click',function(e){ if(!picker.contains(e.target)) results.hidden=true; });
  }
});

/* Aid ledger data layer. Server figures render first and are cached in
   localStorage, so a reload keeps them. The ledger endpoint then
   replaces and recaches them. A failed fetch keeps the cached figures
   on screen with a status line. */
(function(){
  var card=document.querySelector('[data-ledger-card]');
  if(!card) return;
  var CACHE_KEY='shongjog.ledger.v1';
  var endpoint=card.getAttribute('data-ledger-endpoint')||'';
  function clean(d){
    if(!d||typeof d!=='object') return null;
    var out={updatedAt:(typeof d.updatedAt==='string'?d.updatedAt:null),source:'backend',
      unit:(typeof d.unit==='string'&&d.unit?d.unit:'units'),
      item:(typeof d.item==='string'?d.item:null),area:(typeof d.area==='string'?d.area:null)};
    var keys=['approvedNeed','verifiedDelivered','qualifyingIncoming','pledged','gap'];
    for(var i=0;i<keys.length;i++){
      var v=Number(d[keys[i]]==null?0:d[keys[i]]);
      if(!isFinite(v)||v<0) return null;
      out[keys[i]]=Math.round(v*100)/100;
    }
    if(d.gap==null) out.gap=Math.max(0,out.approvedNeed-out.verifiedDelivered-out.qualifyingIncoming);
    return out;
  }
  function loadCache(){ try{return clean(JSON.parse(window.localStorage.getItem(CACHE_KEY)||'null'));}catch(e){return null;} }
  function saveCache(d){ try{window.localStorage.setItem(CACHE_KEY,JSON.stringify(d));}catch(e){} }
  function fmt(n){ return Number(n).toLocaleString('en-GB'); }
  function render(d,failed){
    document.querySelectorAll('[data-ledger]').forEach(function(el){
      el.textContent=fmt(d[el.getAttribute('data-ledger')]||0);
    });
    document.querySelectorAll('[data-ledger-unit]').forEach(function(el){ el.textContent=d.unit; });
    var pct=d.approvedNeed>0?Math.min(100,Math.round(d.verifiedDelivered/d.approvedNeed*100)):0;
    var fill=document.getElementById('ledgerBarFill');
    var bar=document.getElementById('ledgerBar');
    if(fill) fill.style.width=pct+'%';
    if(bar){bar.setAttribute('aria-valuenow',String(pct));bar.setAttribute('aria-label',BN?'বিতরণের অগ্রগতি':'Delivery progress');}
    var done=document.getElementById('ledgerDeliveredPct');
    var rest=document.getElementById('ledgerRemaining');
    if(done) done.textContent=(BN?'বিতরণ হয়েছে ':'Delivered ')+pct+'%';
    if(rest) rest.textContent=d.approvedNeed>0
      ? (BN?'অবশিষ্ট ':'Remaining ')+fmt(d.gap)+' '+d.unit
      : (BN?'অনুমোদনের পর ঘাটতি দেখা যাবে':'Gap appears after approval');
    var status=document.getElementById('ledgerStatus');
    var context=document.getElementById('ledgerContext');
    if(status){
      if(failed){
        status.textContent=BN?'শেষ সংরক্ষিত সংখ্যা দেখানো হচ্ছে। সরাসরি হালনাগাদ ব্যর্থ হয়েছে।':'Showing last saved figures. Live update failed.';
        status.hidden=false;
      }else if(d.approvedNeed>0){
        status.hidden=true;
      }else{
        status.textContent=BN?'এখনো অনুমোদিত চাহিদা রেকর্ড হয়নি। যাচাইয়ের পর সংখ্যা এখানে দেখা যাবে।':'No approved need recorded yet. Figures will appear here after verification.';
        status.hidden=false;
      }
    }
    if(context){
      var label=[d.item,d.area].filter(Boolean).join(' · ');
      context.textContent=label;
      context.hidden=!(d.approvedNeed>0&&label);
    }
  }
  var initial=null;
  try{ initial=clean(JSON.parse(card.getAttribute('data-ledger-initial')||'null')); }catch(e){}
  var current=initial||loadCache()||clean({approvedNeed:0,verifiedDelivered:0,qualifyingIncoming:0,pledged:0,gap:0});
  render(current,false);
  saveCache(current);
  function refreshLedger(){
    if(!endpoint||!window.fetch) return Promise.resolve(current);
    return window.fetch(endpoint,{headers:{Accept:'application/json'},cache:'no-store'})
      .then(function(r){ if(!r.ok) throw new Error('ledger fetch failed'); return r.json(); })
      .then(function(payload){
        var next=clean(payload&&payload.data?payload.data:payload);
        if(!next) throw new Error('ledger payload invalid');
        current=next;saveCache(current);render(current,false);
        return current;
      })
      .catch(function(){ render(current,true); return current; });
  }
  window.SHONGJOG_LEDGER={get:function(){return current;},refresh:refreshLedger};
  refreshLedger();
})();

/* Bangla interface text. The dictionary carries the confirmed preview
   wording. Exact text matches only, so record data stays untouched. */
(function(){
  if(!BN||!window.SHONGJOG_BN) return;
  var dict=window.SHONGJOG_BN;
  function translate(root){
    var walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,{
      acceptNode:function(node){
        var tag=node.parentElement?node.parentElement.tagName:'';
        if(tag==='SCRIPT'||tag==='STYLE'||tag==='TEXTAREA') return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var nodes=[];var node;
    while((node=walker.nextNode())) nodes.push(node);
    nodes.forEach(function(n){
      var raw=n.nodeValue;var key=raw.trim();
      if(key&&dict[key]) n.nodeValue=raw.replace(key,dict[key]);
    });
    root.querySelectorAll('[placeholder],[aria-label],[title]').forEach(function(el){
      ['placeholder','aria-label','title'].forEach(function(attr){
        var v=el.getAttribute(attr);
        if(v&&dict[v.trim()]) el.setAttribute(attr,dict[v.trim()]);
      });
    });
  }
  translate(document.body);
  var observer=new MutationObserver(function(mutations){
    mutations.forEach(function(m){
      m.addedNodes.forEach(function(n){ if(n.nodeType===1) translate(n); });
    });
  });
  observer.observe(document.body,{childList:true,subtree:true});
})();

/* Submit feedback: busy state without disabling (submission must proceed) */
document.querySelectorAll('form[method="post"],form[method="POST"]').forEach(function(form){
  form.addEventListener('submit',function(){
    var btn=form.querySelector('button[type="submit"],button:not([type])');
    if(btn&&!btn.classList.contains('is-busy')){btn.classList.add('is-busy');btn.setAttribute('aria-busy','true');}
  });
});

/* Restrained entrance motion. Content is fully visible without GSAP. */
if(window.gsap&&!reduced){
  var els=document.querySelectorAll('[data-reveal]');
  if(els.length){
    gsap.fromTo(els,{y:18,opacity:0},{y:0,opacity:1,duration:.7,ease:'expo.out',stagger:.07,clearProps:'transform,opacity'});
  }
  var segs=document.querySelectorAll('.segbar i');
  if(segs.length){
    segs.forEach(function(s){var w=s.style.width;s.style.width='0%';
      gsap.to(s,{width:w,duration:.9,ease:'expo.out',delay:.15,clearProps:'width'});});
  }
}

if('serviceWorker' in navigator){ navigator.serviceWorker.register((window.SHONGJOG.base||'')+'/sw.js').catch(function(){}); }
// Offline queue (IndexedDB)
var DB='shongjog-offline',STORE='queue';
function idb(){return new Promise(function(res,rej){var r=indexedDB.open(DB,1);r.onupgradeneeded=function(){r.result.createObjectStore(STORE,{keyPath:'client_uuid'});};r.onsuccess=function(){res(r.result);};r.onerror=function(){rej(r.error);};});}
function queueAdd(item){return idb().then(function(db){return new Promise(function(res,rej){var tx=db.transaction(STORE,'readwrite');tx.objectStore(STORE).put(item);tx.oncomplete=res;tx.onerror=function(){rej(tx.error);};});});}
function queueAll(){return idb().then(function(db){return new Promise(function(res,rej){var rq=db.transaction(STORE).objectStore(STORE).getAll();rq.onsuccess=function(){res(rq.result||[]);};rq.onerror=function(){rej(rq.error);};});});}
function queueDel(id){return idb().then(function(db){return new Promise(function(res){var tx=db.transaction(STORE,'readwrite');tx.objectStore(STORE).delete(id);tx.oncomplete=res;});});}
function refreshOffline(){var bar=document.getElementById('offlineBar');if(!bar)return;queueAll().then(function(q){bar.hidden=navigator.onLine&&q.length===0;var c=document.getElementById('queueCount');if(c)c.textContent=q.length?(' Queued: '+q.length):'';}).catch(function(){bar.hidden=navigator.onLine;});}
function syncQueue(){if(!navigator.onLine)return;queueAll().then(function(q){q.forEach(function(item){
  fetch((window.SHONGJOG.base||'')+'/api/v1/sync',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':window.SHONGJOG.csrf},body:JSON.stringify(item)})
  .then(function(r){return r.json();}).then(function(j){if(j.success){queueDel(item.client_uuid).then(refreshOffline);}}).catch(function(){});
});});}
window.addEventListener('online',function(){refreshOffline();syncQueue();});
window.addEventListener('offline',refreshOffline);refreshOffline();syncQueue();
// Intercept incident form when offline
document.querySelectorAll('form[data-offline="incident"]').forEach(function(form){
  form.addEventListener('submit',function(ev){
    if(navigator.onLine) return;
    ev.preventDefault();
    var fd=new FormData(form),data={};fd.forEach(function(v,k){if(k!=='evidence')data[k]=v;});
    data.client_uuid=(crypto.randomUUID?crypto.randomUUID():'uuid-'+Date.now()+'-'+Math.random().toString(16).slice(2));
    data.type='incident';data.queued_at=new Date().toISOString();
    queueAdd(data).then(function(){refreshOffline();alert('Saved on this device. It will sync when you are back online.');form.reset();});
  });
});
// Map (MAP_DATA contract unchanged: areas / incidents / facilities)
var el=document.getElementById('map');
if(el&&window.MAP_DATA){
  var data=window.MAP_DATA;
  if(typeof L==='undefined'){ el.innerHTML='<div class="empty" style="margin:18px"><h3>Map unavailable</h3><p>Use the area summaries below. All figures remain available.</p></div>'; }
  else{
    var countryBounds=L.latLngBounds([20.5,88.0],[26.7,92.7]);
    var map=L.map('map',{scrollWheelZoom:false,maxBounds:L.latLngBounds([19.4,86.4],[27.8,94.2]),maxBoundsViscosity:.85});
    function fitCountry(){
      var w=el.clientWidth||window.innerWidth;
      var pad=w<560?[10,10]:(w<1024?[18,18]:[28,28]);
      map.fitBounds(countryBounds,{padding:pad,animate:false});
    }
    fitCountry();
    map.on('focus click',function(){map.scrollWheelZoom.enable();});
    var tiles=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'© OpenStreetMap contributors'}).addTo(map);
  tiles.on('tileerror',function(){var fb=document.getElementById('mapFallback');if(fb)fb.hidden=false;});
    var layers={areas:L.layerGroup().addTo(map),incidents:L.layerGroup().addTo(map),facilities:L.layerGroup().addTo(map)};
    var colors={critical:'#b4232a',high:'#d97706',medium:'#2456a6',ok:'#0e6b4f',stale:'#6b7280'};
    (data.areas||[]).forEach(function(a){
      if(!a.lat||!a.lng)return;
      var c=a.gap>0?(a.priority==='critical'?colors.critical:colors.high):colors.ok;
      var m=L.circleMarker([a.lat,a.lng],{radius:14,color:c,weight:3,fillColor:c,fillOpacity:.35}).addTo(layers.areas);
      m.bindPopup('<strong>'+a.name+'</strong><br>'+(a.path||'')+(a.bbs_code?'<br>'+a.bbs_code:'')+'<br>'+a.event+'<br>Approved need: '+a.approved+'<br>Verified delivered: '+a.delivered+'<br>Qualifying incoming: '+a.incoming+'<br><strong>Remaining gap: '+a.gap+'</strong><br>Updated: '+a.updated+(a.stale?' <b>(STALE)</b>':''));
      m.on('click',function(){var t=document.getElementById('area-'+a.id);if(t){t.scrollIntoView({behavior:reduced?'auto':'smooth',block:'center'});t.style.outline='3px solid #b4232a';setTimeout(function(){t.style.outline='';},1600);}});
    });
    (data.incidents||[]).forEach(function(i){
      if(!i.lat||!i.lng)return;
      var verified=i.status==='verified';
      L.marker([i.lat,i.lng]).addTo(layers.incidents).bindPopup('<strong>'+i.reference+'</strong> '+(verified?'VERIFIED':'UNVERIFIED')+'<br>'+i.category+' · '+i.area+'<br>'+i.description+'<br>Updated: '+i.updated+(i.stale?' <b>(STALE)</b>':''));
    });
    (data.facilities||[]).forEach(function(f){
      if(!f.lat||!f.lng)return;
      L.circleMarker([f.lat,f.lng],{radius:8,color:'#0e6b4f',weight:2,fillColor:'#fff',fillOpacity:1}).addTo(layers.facilities).bindPopup('<strong>'+f.name+'</strong><br>'+f.type+' · '+f.status+(f.capacity?'<br>Capacity: '+f.capacity:''));
    });
    document.querySelectorAll('[data-layer]').forEach(function(cb){
      cb.addEventListener('change',function(){var l=layers[cb.getAttribute('data-layer')];if(!l)return;if(cb.checked)l.addTo(map);else map.removeLayer(l);});
    });
    fitCountry();
    var resizeTimer=null;
    window.addEventListener('resize',function(){
      clearTimeout(resizeTimer);
      resizeTimer=setTimeout(function(){map.invalidateSize();fitCountry();},160);
    });
    window.addEventListener('orientationchange',function(){
      setTimeout(function(){map.invalidateSize();fitCountry();},260);
    });
  }
}
// Confirm dangerous actions
document.querySelectorAll('form[data-confirm]').forEach(function(f){f.addEventListener('submit',function(e){if(!confirm(f.getAttribute('data-confirm')))e.preventDefault();});});
})();

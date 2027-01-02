/* Woven Whale theme */
(()=>{
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)],rs=n=>'₹'+Number(n).toLocaleString('en-IN');
const calm=matchMedia('(prefers-reduced-motion:reduce)').matches,open=d=>{if(!d||d.open)return;d.tabIndex=-1;d.showModal();if(d.id!=='find')d.focus({preventScroll:true})};
let tt;const toast=t=>{const e=$('#toast');e.textContent=t;try{e.hidePopover()}catch{}try{e.showPopover()}catch{}requestAnimationFrame(()=>e.classList.add('on'));clearTimeout(tt);tt=setTimeout(()=>{e.classList.remove('on');setTimeout(()=>{try{e.hidePopover()}catch{}},300)},2600)};
addEventListener('click',e=>{const T=s=>e.target.closest&&e.target.closest(s);let b;
  if(b=T('[data-open]')){const d=document.getElementById(b.dataset.open);if(!d)return;e.preventDefault();if(d.id!=='off'&&d.id!=='exch')$$('dialog[open]').forEach(x=>x!==d&&!x.closest('#info')&&x.close());if(d.id==='bag')bagGo();else if(d.id==='wish')wishGo();else open(d);if(d.id==='find')$('#q').focus()}
  else if(T('#mf')){$('#menu').close();open($('#find'));$('#q').focus()}
  else if(T('[data-x]'))T('dialog').close();
  else if(b=T('[data-q]')){$('#q').value=b.dataset.q;$('#q').dispatchEvent(new Event('input'));$('#q').focus()}
  else if(b=T('[data-mt]')){$$('[data-mt]').forEach(x=>x.setAttribute('aria-pressed',x===b));$$('#menu .mp').forEach((m,i)=>m.hidden=i!=b.dataset.mt)}
  else if(e.target.tagName==='DIALOG')e.target.close()});
const post=async(ep,o)=>{const f=new FormData;for(const k in o)f.append(k,o[k]);const r=await fetch(WW.ajax.replace('%%endpoint%%',ep),{method:'POST',body:f,credentials:'same-origin'}),t=await r.text();return JSON.parse(t.slice(t.indexOf('{')))};
const cnt=n=>{const c=$('#count');if(c)c.textContent=n||''};
/* ---------- GA4: one event each, sent once Google's tag is there ---------- */
const GA=JSON.parse($('#ww-ga')?.textContent||'{}'),gq=[];let gt=0;
const ga=(n,d)=>{if(typeof window.gtag==='function'){try{gtag('event',n,d)}catch{}return}gq.push([n,d]);if(!gt){let c=0;gt=setInterval(()=>{if(typeof window.gtag==='function'){clearInterval(gt);gq.splice(0).forEach(x=>ga(...x))}else if(++c>40)clearInterval(gt)},500)}};
{const card=(c,i)=>({item_id:c.dataset.id||c.dataset.gi,item_name:($('[data-h]',c)?.getAttribute('aria-label')||'').replace(/^Save /,'')||$('b',c)?.textContent,price:+c.dataset.p||undefined,index:i}),LN=GA.list||(document.body.classList.contains('home')?'Homepage':'Product page'),LI=LN.toLowerCase().replace(/[^a-z0-9]+/g,'-');
 if(GA.item)ga('view_item',{currency:GA.cur,value:GA.item.price,items:[GA.item]});
 if(GA.list){const l=$$('#shop .lc').filter(c=>c.offsetParent).slice(0,20);if(l.length)ga('view_item_list',{item_list_id:LI,item_list_name:LN,items:l.map(card)})}
 const S=[['hero_slider','#eh'],['product_gallery','.shots'],['product_summary','.b.first'],['product_grid','#shop'],['related_products','#similar'],['product_tabs','.b.det'],['cart_items','#lines'],['cart_totals','#sum'],['footer','[role=contentinfo]']],sec=e=>S.find(s=>e.closest&&e.closest(s[1]));
 document.addEventListener('click',e=>{const s=sec(e.target),a=e.target.closest&&e.target.closest('a,button');if(s)ga('section_click',{section_name:s[0],page_path:location.pathname,cta_label:(a?.innerText||'').trim().slice(0,60),link_url:a?.href||''});
  const c=a&&a.tagName==='A'&&e.target.closest('.lc,[data-gi]');if(c)ga('select_item',{item_list_id:LI,item_list_name:LN,items:[card(c,[...c.parentNode.children].indexOf(c))]})},true);
 if('IntersectionObserver'in window){const f=[];S.forEach(s=>{const e=$(s[1]);if(e)f.push([e,s[0],e.getBoundingClientRect().top])});f.sort((a,b)=>a[2]-b[2]);const o=new IntersectionObserver(l=>l.forEach(x=>{if(!x.isIntersecting||(x.intersectionRatio<.5&&x.intersectionRect.height<innerHeight*.4))return;const i=f.findIndex(y=>y[0]===x.target);ga('section_view',{section_name:f[i][1],section_order:i+1,page_path:location.pathname});o.unobserve(x.target)}),{threshold:[0,.1,.25,.5]});f.forEach(x=>o.observe(x[0]))}}
/* add to bag: WooCommerce's own request, so its plugins hear about it */
/* *word* in a sentence becomes bold */
const bold=(x,s)=>x.replaceChildren(...s.split('*').map((t,i)=>{if(!(i%2))return document.createTextNode(t);const e=document.createElement('b');e.textContent=t;return e}));
const NOADD='Could not add it. Please check your internet and try again.',SOLD='This size has just sold out. Please choose another one.';
const add=async(id,q=1)=>{const j=await post('add_to_cart',{product_id:id,quantity:q,ww_bag:1});if(j.error||!j.fragments)throw Object.assign(new Error('not added'),{sold:1});return j},sorry=e=>toast(e&&e.sold?SOLD:NOADD);
/* The other plugins hear about it the way WooCommerce tells them. "jquery" is emptied so Site Kit does not send a second, empty add_to_cart: we send the full one. */
/* The product is in the bag at this point. A fault in another plugin must never look like a failed add. */
const done=j=>{try{const b=JSON.parse(j.fragments['ww-bag']);paint(b);fresh=Date.now()}catch{}try{tell(j)}catch(e){console.error('Another plugin failed after the add:',e)}};
const tell=j=>{const F=j.fragments||{};for(const k in F)if(/^#count$/.test(k))$$(k).forEach(e=>e.outerHTML=F[k]);else if(k!=='ww-added'&&/facebook/.test(k)&&window.jQuery)jQuery(k).replaceWith(F[k]);
 let i=null;try{i=JSON.parse(F['ww-added'])}catch{}if(i){const{vid,...x}=i;ga('add_to_cart',{currency:GA.cur,value:x.price*x.quantity,items:[x]});if(window.glaGtagData)ga('add_to_cart',{send_to:'GLA',ecomm_pagetype:'cart',event_category:'ecommerce',items:[{id:'gla_'+vid,name:x.item_name,price:x.price,quantity:x.quantity,category:x.item_category,google_business_vertical:'retail'}],['developer_id.'+glaGtagData.developer_id]:true})}
 if(window.jQuery){const b=jQuery('<button>').attr({'data-product_id':i?i.item_id:'','data-quantity':i?i.quantity:1});b.jquery='';jQuery(document.body).trigger('added_to_cart',i?[F,j.cart_hash,b]:[F,j.cart_hash])}};
const busy=(b,v)=>v?b.setAttribute('aria-busy','true'):b.removeAttribute('aria-busy');
/* ---------- bag ---------- */
const B=$('#bag'),offs=j=>{if(j.offers&&$('#ofl'))$('#ofl').outerHTML=j.offers},hash=()=>(document.cookie.match(/woocommerce_cart_hash=([^;]+)/)||[])[1]||'',store=(k,v)=>{try{v===undefined?sessionStorage.removeItem(k):sessionStorage.setItem(k,JSON.stringify(v))}catch{}},stored=k=>{try{return JSON.parse(sessionStorage.getItem(k))}catch{return null}};
let fresh=0,shown='',bn=0;const paint=j=>{if(j.html!==shown||!$('#lines,#empty',B)){$('#bagin').outerHTML=j.html;shown=j.html}cnt(j.count);offs(j);store('ww-bag',{h:hash(),html:j.html,count:j.count})};
/* Looking at the bag never greys it out: the last one is shown at once and checked quietly. Only a change shows the thin line at the top. */
const bag=async(op,key='',val='')=>{const n=++bn,quiet=op==='get';if(!quiet)B.setAttribute('aria-busy','true');try{const j=await post('ww_bag',{op,key,val});if(n===bn){paint(j);fresh=Date.now()}if(j.msg)toast(j.msg);return j}catch{if(!quiet||!$('#lines,#empty',B))toast('That did not work. Please try again.')}finally{if(n===bn)B.removeAttribute('aria-busy')}};
const last=()=>{const c=stored('ww-bag');if(c&&c.h&&c.h===hash()&&!$('#lines,#empty',B)){$('#bagin').outerHTML=c.html;shown=c.html;cnt(c.count);return true}return false};
/* ---------- Fastrr: opens over the page with the bag, or with one product ---------- */
const frReady=async()=>{if(!window.HeadlessCheckout?.checkout&&!document.querySelector('script[src*="'+WW.fr.split('?')[0]+'"]')){const s=document.createElement('script');s.src=WW.fr;document.head.append(s)}for(let i=0;i<70;i++){if(window.HeadlessCheckout?.checkout&&window.cart_product_details)return true;await new Promise(r=>setTimeout(r,100))}return false};
const frWarm=()=>{if(WW.fr)frReady()};
const pay=async(only,own)=>{const back=()=>own?own():(location.href=WW.checkout);if(!WW.fr||!/^Asia\/(Kolkata|Calcutta)$/.test(Intl.DateTimeFormat().resolvedOptions().timeZone))return back();
 const[ok,j]=await Promise.all([frReady(),post('ww_fr',only?{only}:{}).catch(()=>null)]);if(j?.msg){toast(j.msg);if(!only)bag('get');return}if(!ok||!j?.items)return back();
 let items;try{items=JSON.parse(cart_product_details(j.items)).order_details.items}catch{return back()}
 $$('dialog[open]').forEach(d=>{if(d!==B||!cartPg)d.close()});HeadlessCheckout.checkout(null,items,j.code||null);await new Promise(r=>setTimeout(r,1500))};
B.addEventListener('click',async e=>{const b=e.target.closest('[data-pay]');if(!b||!WW.fr||e.ctrlKey||e.metaKey)return;e.preventDefault();if(b.getAttribute('aria-busy'))return;busy(b,1);try{await pay()}finally{busy(b,0)}});
const cartPg=!!$('[data-openbag]');if(cartPg)$('#info').replaceChildren(Object.assign(document.createElement('h1'),{className:'vh',textContent:'Your bag'}),B);
const bagGo=()=>{if(cartPg){if(!B.open){B.show();if(B.contains(document.activeElement))document.activeElement.blur()}scrollTo(0,0)}else open(B);frWarm();if($('#lines,#empty',B)&&Date.now()-fresh<4000)return Promise.resolve();last();return bag('get')};
B.addEventListener('change',e=>{const t=e.target;if(t.dataset.bq)bag('qty',t.dataset.bq,t.value);else if(t.dataset.bz)bag('size',t.dataset.bz,t.value)});
B.addEventListener('click',async e=>{const T=s=>e.target.closest(s);let b;if(b=T('[data-rm]'))bag('rm',b.dataset.rm);else if(b=T('[data-mv]')){if(!wish.includes(+b.dataset.id))heart(+b.dataset.id);bag('rm',b.dataset.mv)}else if(b=T('[data-pm]'))bag('pay','',b.dataset.pm);else if(b=T('[data-cr]'))bag('nocoupon','',b.dataset.cr);
  else if(b=T('#ua')){busy(b,1);try{done(await add($('#uw').value));toast('Added to your bag')}catch(e){sorry(e);busy(b,0)}}});
const coupon=async c=>{$('#oe').textContent='';const co=document.body.classList.contains('ww-co');const j=co?await post('ww_bag',{op:'coupon',val:c}):await bag('coupon','',c);if(!j)return;if(j.ok){$('#off').close();if(co){toast(j.msg);jQuery(document.body).trigger('update_checkout')}else if(!B.open)toast(c.toUpperCase()+' applied to your bag')}else $('#oe').textContent=j.msg};
addEventListener('click',async e=>{const T=s=>e.target.closest&&e.target.closest(s);let b;if(b=T('[data-ca]'))coupon(b.dataset.ca);else if(b=T('#off [data-cr]')){offs(await post('ww_bag',{op:'nocoupon',val:b.dataset.cr}));$('#off').close();if(document.body.classList.contains('ww-co'))jQuery(document.body).trigger('update_checkout');else if(B.open)bag('get')}});
/* offers: show what fits this bag, each time the panel opens */
new MutationObserver(()=>{if($('#off').open){$('#oe').textContent='';post('ww_bag',{op:'get'}).then(offs,()=>{})}}).observe($('#off'),{attributes:true,attributeFilter:['open']});
$('#ocf').onsubmit=e=>{e.preventDefault();const v=$('#ocode').value.trim();if(v)coupon(v)};
B.addEventListener('close',()=>{if(cartPg)location.href=WW.shop});
/* ---------- wishlist ---------- */
let wish=[];try{wish=JSON.parse(localStorage.getItem('ww-wl')||'[]')}catch{}
const marks=()=>$$('[data-h]').forEach(b=>b.setAttribute('aria-pressed',wish.includes(+b.dataset.h))),keep=()=>{try{localStorage.setItem('ww-wl',JSON.stringify(wish))}catch{}marks()};
const heart=id=>{const h=wish.includes(id);wish=h?wish.filter(x=>x!==id):[id,...wish];keep();if(!h){clearTimeout(wt);wt=setTimeout(()=>wishGet().catch(()=>{}),500)}toast(h?'Removed from wishlist':'Saved to your wishlist');if(document.body.classList.contains('logged-in'))post('ww_wish',{ids:wish.join(','),save:1}).catch(()=>{});return !h};
/* The saved cards are kept on the device, so the list opens at once. Prices and stock are then checked quietly. */
let wt,wh='';const wishDraw=h=>{if(h===wh&&$('#wr').childElementCount)return;wh=h;$('#wr').innerHTML=h;$$('#wr .lc').forEach(c=>{const b=$('[data-h]',c);if(b&&!wish.includes(+b.dataset.h))c.remove()});const n=wish.length-$$('#wr .lc').length;if(n>0&&!wishOk)$('#wr').insertAdjacentHTML('beforeend','<i class="skc"></i>'.repeat(Math.min(n,6)));marks();$('#we').hidden=wish.length>0};
let wishOk=false;const wishGet=async()=>{const j=await post('ww_wish',{ids:wish.join(',')});wish=j.ids;keep();try{localStorage.setItem('ww-wh',j.html)}catch{}wishOk=true;wh='';wishDraw(j.html);wishOk=false;$('#we').hidden=!!j.html};
const wishGo=async()=>{open($('#wish'));if(!$('#wr .lc')||$$('#wr .lc').length!==wish.length){let h='';try{h=localStorage.getItem('ww-wh')||''}catch{}wh='';wishDraw(h)}$('#we').hidden=wish.length>0;try{await wishGet()}catch{$$('#wr .skc').forEach(x=>x.remove())}};
addEventListener('pageshow',e=>{if(!e.persisted)return;try{wish=JSON.parse(localStorage.getItem('ww-wl')||'[]')}catch{}marks();const c=stored('ww-bag');if(c)cnt(c.count)});
addEventListener('click',e=>{const b=e.target.closest&&e.target.closest('[data-h]');if(!b)return;e.preventDefault();const on=heart(+b.dataset.h);if(!on&&b.closest('#wr')){b.closest('.lc').remove();$('#we').hidden=wish.length>0}});marks();
/* ---------- quick add from a card ---------- */
{const Q=$('#qk'),qb=$('#qb');let sel=0;addEventListener('click',e=>{const b=e.target.closest&&e.target.closest('[data-qa]');if(!b)return;const c=b.closest('.lc'),z=JSON.parse(c.dataset.z||'[]'),a=$('a',c);sel=0;
  if(!z.length){busy(b,1);add(c.dataset.id).then(j=>{done(j);toast('Added to your bag')},e=>sorry(e)).finally(()=>busy(b,0));return}
  const cols=[...new Set(z.map(x=>x[3]))];if(cols.length>1){location.href=a.href;return}
  $('#qk-t').innerHTML='<span class="fw">Choose</span> your size';qb.innerHTML='<div class="qi"><span></span><div><b></b><small></small><span class="pr"></span><a>See full details</a></div></div><p class="know" hidden></p><div class="zq" role="group" aria-label="Size"></div><p class="qh"><span id="qt">Tap to choose</span></p><p class="rstf" id="qd" aria-live="polite" hidden></p><button type="button" class="go off" id="qg">Select a size</button>'+(WW.exch?'<p class="qx">'+WW.exch.replace(/[<&]/g,'')+'</p>':'');
  const im=$('img',a).cloneNode();im.removeAttribute('sizes');im.sizes='78px';$('.qi>span',qb).replaceWith(im);$('.qi b',qb).textContent=$('.tx b',c).textContent;$('.qi small',qb).textContent=$('.tx small',c).textContent;$('.qi .pr',qb).innerHTML=$('.pr',c).innerHTML;$('.qi a',qb).href=a.href;if(c.dataset.w){const w=$('.know',qb);w.textContent=c.dataset.w;w.hidden=false}
  z.forEach(x=>{const k=document.createElement('button');k.type='button';k.textContent=x[1];k.dataset.qz=x[0];k.dataset.qs=x[4]||'';if(x[5])k.dataset.d='Ships '+x[5];k.disabled=!x[2];k.setAttribute('aria-pressed','false');$('.zq',qb).append(k)});$$('dialog[open]').forEach(d=>d.close());open(Q)});
 Q.addEventListener('click',async e=>{const k=e.target.closest('[data-qz]'),g=e.target.closest('#qg');if(k){sel=k.dataset.qz;$$('[data-qz]',Q).forEach(x=>x.setAttribute('aria-pressed',x===k));$('#qt').textContent='Size '+k.textContent;{const d=$('#qd');bold(d,k.dataset.qs);d.hidden=!k.dataset.qs}const q=$('#qg');q.classList.remove('off');q.textContent='Add to bag'}
  else if(g){if(!sel){const z=$('.zq',Q);z.classList.remove('shk');void z.offsetWidth;z.classList.add('shk');return}busy(g,1);try{done(await add(sel));Q.close();bagGo()}catch(e){busy(g,0);sorry(e)}}})}
/* account: sign in or new */
{const A=$('.aw1');if(A){const E=$$('form.ai',A);let tab=$('[data-at="1"]',A)?.getAttribute('aria-pressed')==='true'?1:0,mail=!!$('.woocommerce-error,.is-error');const O=[];
 const draw=()=>{$$('[data-at]',A).forEach(x=>x.setAttribute('aria-pressed',+x.dataset.at===tab));E.forEach((f,i)=>{f.removeAttribute('style');f.hidden=i!==tab||(!!O[i]&&!mail)});O.forEach((o,i)=>{if(o)o.hidden=i!==tab||mail})};
 /* SMS Alert prints its mobile forms at the end of the page: bring them here */
 const otp=()=>{['.loginwithotp','.signupwithmobile'].forEach((c,i)=>{const o=$(c);if(!o||O[i]||!E[i])return;$$(c).forEach(x=>x!==o&&x.remove());O[i]=o;o.classList.add('tl','otpf');E[i].before(o);const l=$('label',o),t=$('input[type=tel]',o);if(l&&t){l.textContent='Mobile number';if(!t.id)t.id='otp_m'+i;l.htmlFor=t.id;t.autocomplete='tel-national';t.inputMode='numeric'}const b=$('.button__text',o);if(b)b.textContent=i?'Create account with OTP':'Send OTP';
   const k=(x,w)=>{const a=document.createElement('button');a.type='button';a.className='lk otps';a.textContent=w;a.onclick=()=>{mail=!mail;draw()};x.append(a)};if(!i){k(o,'Use email and password');k(E[i],'Use mobile OTP')}});draw()};
 $$('[data-at]',A).forEach(b=>b.onclick=()=>{tab=+b.dataset.at;if(tab)mail=false;draw()});otp();document.addEventListener('DOMContentLoaded',otp);addEventListener('load',()=>setTimeout(()=>{otp();draw()},50))}}
$$('[data-sure]').forEach(a=>a.addEventListener('click',e=>{if(a.dataset.ok)return;e.preventDefault();a.dataset.ok=1;a.textContent='Tap again to cancel the order';toast(a.dataset.sure)}));
/* ---------- search ---------- */
{const D=$('#find'),I=$('#q'),R=$('#fr'),F=$('#find form'),home=R.innerHTML,skip=['for','men','mens','man','the','in','and','with'];let L=null,cur=-1,ask=null;
 const el=(t,c,x)=>{const e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e},past=()=>{try{const a=JSON.parse(localStorage.getItem('ww-q')||'[]');return Array.isArray(a)?a.filter(x=>typeof x==='string').slice(0,5):[]}catch{return[]}},save=w=>{w=w.trim();if(w.length>1)try{localStorage.setItem('ww-q',JSON.stringify([w,...past().filter(x=>x.toLowerCase()!==w.toLowerCase())].slice(0,5)))}catch{}};
 const near=(a,b)=>{if(Math.abs(a.length-b.length)>1)return false;let p=[...Array(b.length+1).keys()];for(let i=1;i<=a.length;i++){const n=[i];for(let j=1;j<=b.length;j++)n[j]=Math.min(p[j]+1,n[j-1]+1,p[j-1]+(a[i-1]!==b[j-1]));p=n}return p[b.length]<2};
 const words=q=>q.toLowerCase().split(/[^a-z0-9]+/).filter(w=>w&&!skip.includes(w)).map(w=>w.length>3&&w.endsWith('s')?w.slice(0,-1):w);
 const mark=(e,t,W)=>{const w=W.filter(x=>t.toLowerCase().includes(x)).sort((a,b)=>b.length-a.length)[0];if(!w){e.textContent=t;return e}const i=t.toLowerCase().indexOf(w);e.append(t.slice(0,i),el('mark','',t.slice(i,i+w.length)),t.slice(i+w.length));return e};
 const rows=(P,W)=>{const u=el('ul','fp');P.forEach(x=>{const l=el('li'),a=el('a'),s=el('span'),m=el('img');a.href=x[3];m.alt='';m.width=46;m.height=56;if(x[4])m.src=x[4];s.append(mark(el('b'),x[0],W),el('small','',x[1]));a.append(m,s,el('strong','',x[2]));a.onclick=()=>save(I.value);l.append(a);u.append(l)});return u};
 const draw=()=>{cur=-1;const q=I.value.trim(),W=words(q);if(!q){R.innerHTML=home;const p=past();if(p.length){const h=el('h3','','Your last searches'),c=el('button','','Clear'),d=el('div','fh');c.type='button';c.onclick=()=>{try{localStorage.removeItem('ww-q')}catch{}draw();I.focus()};h.append(c);p.forEach(w=>{const b=el('button','',w);b.type='button';b.dataset.q=w;d.append(b)});R.prepend(h,d)}return}
  if(!L){R.replaceChildren(el('p','fno soft','Looking…'));return}
  const hit=x=>{const H=x[5].split(/[^a-z0-9]+/);return W.every(w=>x[5].includes(w)||w.length>3&&H.some(h=>near(h,w)))},M=L.filter(hit).map((x,i)=>[W.some(w=>x[0].toLowerCase().split(' ').some(n=>n.startsWith(w)))?0:1,i,x]).sort((a,b)=>a[0]-b[0]||a[1]-b[1]).map(x=>x[2]);
  if(!M.length){const n=el('p','fno');n.append('Nothing found for ',el('b','','“'+q+'”'),'. Try a colour, or shirt or kurta.');R.replaceChildren(n);R.insertAdjacentHTML('beforeend',home);return}
  R.replaceChildren(el('h3','',M.length+(M.length===1?' product':' products')),rows(M.slice(0,innerWidth<768?3:5),W));if(M.length>(innerWidth<768?3:5)){const b=el('button','fal','See all '+M.length+' products');b.type='submit';b.setAttribute('form','ff');R.append(b)}};
 try{const c=JSON.parse(sessionStorage.getItem('ww-f')||'0');if(c&&Date.now()-c.t<6e5)L=c.l}catch{}
 const load=()=>ask=ask||L||fetch(WW.ajax.replace('%%endpoint%%','ww_find')).then(r=>r.text()).then(t=>{L=JSON.parse(t.slice(t.indexOf('[')));try{sessionStorage.setItem('ww-f',JSON.stringify({t:Date.now(),l:L}))}catch{}if(D.open)draw()}).catch(()=>{ask=null;L=null;if(I.value)R.replaceChildren(el('p','fno soft','Press Enter to search.'))});
 F.id='ff';I.addEventListener('input',()=>{load();draw()});F.addEventListener('submit',()=>save(I.value));new MutationObserver(()=>{if(D.open){load();draw()}}).observe(D,{attributes:true,attributeFilter:['open']});
 I.addEventListener('keydown',e=>{const A=$$('.fp a',R);if(!A.length||!['ArrowDown','ArrowUp','Enter'].includes(e.key))return;if(e.key==='Enter'){if(cur>=0){e.preventDefault();save(I.value);location.href=A[cur].href}return}e.preventDefault();cur=(cur+(e.key==='ArrowDown'?1:-1)+A.length+1)%(A.length+1);if(cur===A.length)cur=-1;A.forEach((a,i)=>a.classList.toggle('cur',i===cur))})}
/* ---------- order changes and profile ---------- */
{const W=$('#osw');if(W)W.addEventListener('click',e=>{const b=e.target.closest('[data-sw]');if(!b)return;const f=b.closest('form'),on=b.getAttribute('aria-pressed')!=='true';$$('[data-sw]',f).forEach(x=>x.setAttribute('aria-pressed',x===b&&on));$$('.szs',f).forEach(x=>x.hidden=on?x.dataset.for!==b.dataset.sw:x.dataset.for!=='own');$$('[name=v]',f).forEach(x=>x.checked=false);$('.go',f).disabled=true;const s=$('.szs:not([hidden])',f);if(on&&s)s.scrollIntoView({block:'nearest',behavior:calm?'auto':'smooth'})});
 if(W)W.addEventListener('change',e=>{if(e.target.name==='v')$('.go',e.target.form).disabled=false});
 $$('.osd form').forEach(f=>f.addEventListener('submit',e=>{if(f.dataset.go){e.preventDefault();return}const c=$$('[name="items[]"]',f);if(c.length&&!c.some(x=>x.checked)){e.preventDefault();toast('Please choose an item');return}f.dataset.go=1;busy($('.go',f),1)}));addEventListener('pageshow',e=>{if(e.persisted)$$('.osd form').forEach(f=>{delete f.dataset.go;busy($('.go',f),0)})});
 const P=$('.pfm');if(P){const v=$('#avp'),F=$('#ww_photo');P.addEventListener('change',async e=>{
  if(e.target.name==='ww_av'){F.value='';v.replaceChildren(e.target.nextElementSibling.cloneNode(true))}
  else if(e.target===F&&F.files[0]){const f=F.files[0];try{const im=new Image,u=URL.createObjectURL(f);im.src=u;await im.decode();const q=Math.min(im.naturalWidth,im.naturalHeight),c=document.createElement('canvas');c.width=c.height=480;c.getContext('2d').drawImage(im,(im.naturalWidth-q)/2,(im.naturalHeight-q)/3,q,q,0,0,480,480);URL.revokeObjectURL(u);const b=await new Promise(r=>c.toBlob(r,'image/jpeg',.88)),d=new DataTransfer;d.items.add(new File([b],'me.jpg',{type:'image/jpeg'}));F.files=d.files;const p=new Image;p.className='avs';p.alt='';p.src=c.toDataURL('image/jpeg',.88);v.replaceChildren(p);$$('[name=ww_av]',P).forEach(x=>x.checked=false);toast('Looks good. Press Save to keep it.')}catch{F.value='';toast('We could not open that photo. Please try another one.')}}})}}
/* ---------- shop ---------- */
{const S=$('#shop');if(S){const L=$$('#lg .lc'),D=S.dataset,st={cat:D.cat,kind:D.kind,sort:D.sort,size:'',col:new Set,n:24},Z=$('#lsz'),O=$('#lsr'),kb=$$('[data-k0]',S);L.forEach((c,i)=>{c._i=i;c._z=JSON.parse(c.dataset.z||'[]').filter(z=>z[2]).map(z=>z[1])});
 const u=new URLSearchParams(location.search);(u.get('colour')||'').split(',').filter(Boolean).forEach(x=>st.col.add(x));
 const wm=document.createElement('div');wm.id='lm';$('#lmore').replaceWith(wm);
 const inCat=d=>!st.cat||(st.cat==='sale'?d.sale==='1':d.c===st.cat),
 hit=c=>{const d=c.dataset;return inCat(d)&&(!st.kind||d.k===st.kind)&&(!st.size||c._z.includes(st.size))&&(!st.col.size||st.col.has(d.col))},
 by={rec:(a,b)=>a._i-b._i,best:(a,b)=>b.dataset.s-a.dataset.s,new:(a,b)=>b.dataset.d-a.dataset.d,low:(a,b)=>a.dataset.p-b.dataset.p,high:(a,b)=>b.dataset.p-a.dataset.p,off:(a,b)=>b.dataset.o-a.dataset.o},
 go=()=>{const l=L.filter(hit).sort((a,b)=>b.dataset.in-a.dataset.in||by[st.sort](a,b)||a._i-b._i),G=$('#lg');L.forEach(c=>c.hidden=true);l.forEach((c,i)=>{G.append(c);c.hidden=i>=st.n});
  $('#lc').textContent=l.length+(l.length===1?' product':' products');$('#lnone').hidden=l.length>0;const v=Math.min(st.n,l.length);wm.innerHTML=l.length>v?`<p>You have seen ${v} of ${l.length}</p><i style="--p:${v/l.length*100}%"></i><button type="button" data-more>Show more</button>`:'';
  $('#lap').replaceChildren(...[...st.col].map(v=>{const b=document.createElement('button');b.type='button';b.dataset.fc=v;b.innerHTML='<span></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17"/></svg>';b.firstChild.textContent=v[0].toUpperCase()+v.slice(1);b.setAttribute('aria-label','Remove '+v);return b}));
  kb.forEach(b=>b.setAttribute('aria-pressed',b.dataset.k0===st.kind));if(Z)Z.parentElement.classList.toggle('on',!!st.size);[Z,O].forEach(x=>{if(x)x.parentElement.querySelector('.slv').textContent=x.selectedOptions[0].textContent})};
 const head=()=>{if(D.all===undefined||!kb.length)return;const t=st.kind?kb.find(b=>b.dataset.k0===st.kind).textContent:D.all,w=t.split(' '),h=$('#lt'),f=document.createElement('span');f.className='fw';f.textContent=w.shift();h.replaceChildren(f,' '+w.join(' '))};
 /* the bar slides away while scrolling down and comes back on the way up */
 const B=$('.ltb',S),R=innerWidth<768?$('.lsl',B):B,N=$('.nav');let y=scrollY,acc=0,rest=0;
 const lay=()=>{S.style.setProperty('--nt',N.getBoundingClientRect().height+(parseFloat(getComputedStyle(N).top)||0)+'px')},
 mv=()=>{const n=Math.max(0,scrollY),d=n-y;y=n;const stuck=$('#lg').getBoundingClientRect().top<R.getBoundingClientRect().bottom-1;S.classList.toggle('stk',stuck);if(!stuck){S.classList.remove('off');acc=0;return}if(performance.now()<rest)return;acc=d*acc<0?d:acc+d;if(acc>8)S.classList.add('off');else if(acc<-12)S.classList.remove('off')},
 top=()=>{if(!S.classList.contains('stk'))return;rest=performance.now()+400;const t=$('#lg').getBoundingClientRect().top+scrollY-R.getBoundingClientRect().bottom;scrollTo({top:Math.max(0,t),behavior:'instant'})};
 lay();addEventListener('resize',lay);addEventListener('scroll',mv,{passive:true});
 if(Z)Z.onchange=()=>{st.size=Z.value;st.n=24;go();top()};O.onchange=()=>{st.sort=O.value;st.n=24;go();top()};
 addEventListener('click',e=>{const T=s=>e.target.closest&&e.target.closest(s);let b;if(b=T('#shop [data-k0]')){st.kind=b.dataset.k0;st.n=24;head();go();top()}else if(b=T('[data-fc]')){st.col.delete(b.dataset.fc);go()}else if(T('[data-more]')){st.n+=24;go()}});
 /* coming back with the browser's own memory of the boxes */
 const back=()=>{if(Z&&Z.value!==st.size||O.value!==st.sort){st.size=Z?Z.value:'';st.sort=O.value}go()};back();addEventListener('pageshow',back)}}
/* ---------- homepage ---------- */
{const H=$('#home');if(H){const hov=matchMedia('(hover:hover)').matches,ok=c=>toast(c+' copied. Use it in your bag');
 H.addEventListener('click',e=>{const t=q=>e.target.closest(q);let b;if(b=t('[data-el]')){const i=+b.dataset.el;$$('[data-el]',H).forEach((x,k)=>{x.setAttribute('aria-pressed',k===i);x.classList.toggle('ring-2',k===i);x.classList.toggle('ring-[#1D1B16]',k===i)});$$('[data-lt]',H).forEach((x,k)=>x.hidden=k!==i);$$('[data-lp]',H).forEach((x,k)=>x.hidden=k!==i);$('#e3b').style.cssText=`width:${b.dataset.w}%;background:${b.dataset.c}`;$('#e3g').href=b.dataset.go}
  else if(b=t('[data-en]')){const r=$('.no-scrollbar',b.closest('.min-w-0'));r.scrollBy({left:b.dataset.en*(r.firstElementChild.offsetWidth+12)*(r.clientWidth>900?2:1),behavior:calm?'auto':'smooth'})}
  else if(b=t('[data-ecp]')){const c=b.dataset.ecp;try{navigator.clipboard.writeText(c).then(()=>ok(c),()=>toast('Your code is '+c))}catch{toast('Your code is '+c)}}});
 if(!hov){const o=new IntersectionObserver(l=>l.forEach(e=>e.target.classList.toggle('lit',e.isIntersecting)),{rootMargin:'-32% 0px -32% 0px'});$$('.clr',H).forEach(m=>o.observe(m.parentElement))}
 $$('.animate-marquee',H).forEach(m=>new IntersectionObserver(l=>m.style.animationPlayState=l[0].isIntersecting?'running':'paused').observe(m));
 const T=$('#eh');if(T){const X=$$('[data-es]',T),D=$$('[data-ed]',T),P=$('#epa');let i=0,stop=calm,tm=0,vis=true,x0=0;
 const pf=()=>{P.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="'+(stop?'M8 5l11 7-11 7z':'M9 6v12M15 6v12')+'"/></svg>';P.setAttribute('aria-label',stop?'Play banners':'Pause banners')},g=n=>{i=(n+X.length)%X.length;X.forEach((s,k)=>{const on=k===i;s.classList.toggle('is-active',on);if(on&&s.dataset.i)T.style.setProperty('--ink',s.dataset.i);s.inert=!on;s.style.opacity=on?1:0;s.style.zIndex=on?10:0});D.forEach((d,k)=>{d.setAttribute('aria-current',k===i);d.firstElementChild.style.cssText=k===i?'width:40px':'width:12px;opacity:.5'})},
 run=()=>{clearInterval(tm);if(!stop&&X.length>1)tm=setInterval(()=>{if(vis&&!document.hidden&&!$('dialog[open]'))g(i+1)},T.dataset.sec*1000)},hold=()=>{stop=true;pf();run()};
 D.forEach((d,k)=>d.onclick=()=>{hold();g(k)});P.onclick=()=>{stop=!stop;T.classList.toggle('hld',stop);pf();run()};const sea=$('.sea',T);if(sea){const[ca,cb]=$$('canvas',sea),M=$$('.whl',sea),A=ca.getContext('2d'),B=cb.getContext('2d'),K=document.createElement('canvas'),C=K.getContext('2d'),c=4,R=10,
  /* four cloths: temple border, ikat, jamdani, check */
  hs=x=>(x*7919%13)/13,PT=[
   {t:'#e9b949',f:(x,r)=>r<2||r===9?'#e9b949':r<8&&Math.abs(x%12-5.5)<(8-r)*.95?'#e9b949':r<6&&x%12>11?'#f6e7c8':'#7d1f2c'},
   {t:'#f4e6cf',f:(x,r)=>{const d=Math.abs(x%18-8.5)+Math.abs(r-4.5)*1.5+hs(x)*2;return d<3?'#c4452f':d<7?'#f4e6cf':x%18===17?'#8fb0d8':'#25396e'}},
   {t:'#a33a2c',f:(x,r)=>{const a=x%16-7,b=r-5,q=Math.abs(a)+Math.abs(b);return r<1||r>8?'#a33a2c':q<1?'#e9b949':(a===0||b===0)&&q<4?'#a33a2c':q===2?'#5f7d3f':'#f3e1cb'}},
   {t:'#8f1f26',f:(x,r)=>{const a=x%14<3,b=r===2||r===3||r===7;return a&&b?'#5d1219':a||b?'#a8323a':'#dfe5c8'}}];
  let W=0,S=0,H=0,z=0,dpr=1,cols=0,pi=0,row=4,dir=1,x=0,ph='weave',t0=0,last=0,tow=0,raf=0,bits=[],done=0,hop=0;
  const dk=(h,k)=>{const n=parseInt(h.slice(1),16);return`rgb(${[16,8,0].map(s=>Math.round((n>>s&255)*k)).join()})`},
  cell=(a,r)=>{const q=PT[pi].f(a,r);C.fillStyle=dk(q,(a+r)&1?.86:1);C.fillRect(a*c,(R-1-r)*c,c,c);C.fillStyle='#ffffff26';C.fillRect(a*c,(R-1-r)*c,c,1)},
  fill=(r,a,b)=>{for(let k=Math.max(0,a);k<Math.min(cols,b);k++){cell(k,r);cell(k,r+1)}},
  size=()=>{const w=T.clientWidth;if(w===W)return;W=w;dpr=Math.min(2,devicePixelRatio||1);S=R*c;H=sea.clientHeight;z=M[0].clientWidth;cols=Math.ceil(W/c);for(const k of[ca,cb]){k.width=W*dpr;k.height=H*dpr;k.getContext('2d').setTransform(dpr,0,0,dpr,0,0)}K.width=cols*c;K.height=S;for(let r=0;r<row;r+=2)fill(r,0,cols);x=-z;done=0;dir=1;ph='weave'},
  pop=(X,Y,n)=>{for(let k=0;k<n;k++){const a=-Math.PI*(k+.5)/n;bits.push({x:X,y:Y,u:Math.cos(a)*(34+k%3*22),v:Math.sin(a)*(70+k%4*26),l:1,r:2+k%3,b:0})}},
  bub=(X,Y)=>bits.push({x:X,y:Y,u:(Math.random()-.5)*14,v:-22-Math.random()*16,l:1,r:2.5+Math.random()*3.5,b:1}),
  put=(m,X,Y,rot,k)=>{m.style.transform=`translate(${(X-m.clientWidth/2).toFixed(1)}px,${(Y-m.clientHeight/2).toFixed(1)}px) scaleX(${k}) rotate(${rot.toFixed(1)}deg)`},
  /* threads of the warp, seen only near the whale: one layer behind it, one in front, like the shed of a loom */
  warp=(g,X,Y,o)=>{const q=z*.95;for(let a=Math.ceil((X-q)/14)*14+o;a<X+q;a+=14){const d=1-Math.abs(a-X)/q;if(d<=0)continue;const h=(z*.5)*Math.sqrt(d)+6,G=g.createLinearGradient(0,Y+10,0,Y-h);G.addColorStop(0,`rgba(255,246,230,${.75*d})`);G.addColorStop(1,'rgba(255,246,230,0)');g.strokeStyle=G;g.lineWidth=1.2;g.beginPath();g.moveTo(a,H);g.lineTo(a+(o?2:-2)*d,Y-h);g.stroke()}},
  cloth=(wv,dx)=>{const top=H-S;if(!wv&&!dx){B.drawImage(K,0,0,K.width,S,0,top,K.width,S);return}for(let a=0;a<W+12;a+=12){const y=Math.sin(a/70+last/260)*wv;B.drawImage(K,a,0,12,S,a+dx,top+y,12.5,S+8)}},
  spd=()=>W<768?150:Math.min(360,W/4.4),
  step=(now)=>{raf=requestAnimationFrame(step);if(now-last<(W<768?30:15))return;const dt=Math.min(.05,(now-last)/1000);last=now;A.clearRect(0,0,W,H);B.clearRect(0,0,W,H);
   const fell=H-row*c,sw=Math.sin(now/330);let X=x,Y=fell-z*.255+sw*2.5,rot=sw*3,wv=0,dx=0;
   if(ph==='weave'){x+=dir*spd()*dt;X=x;const u=(x+z)/(W+2*z),p=dir>0?u:1-u;
     /* every second way across it leaps once */
     if(row%4===2){const a=.38,b=.62;if(p>a&&p<b){const q=(p-a)/(b-a);Y-=Math.sin(Math.PI*q)*Math.min(H-S-z*.5,W<768?z*.55:z*.8);rot=(q-.5)*62;if(!hop){hop=1;pop(x,fell,9)}}else if(hop===1&&p>=b){hop=0;pop(x,fell,9)}}
     const e=Math.round((x-dir*z*.3)/c);if(dir>0){if(e>done){fill(row,done,e);done=e}}else if(e<done){fill(row,e,done);done=e}
     if(Math.random()<dt*3)bub(x-dir*z*.1,fell-z*.3);
     if(dir>0?x>W+z:x<-z){dir>0?fill(row,done,cols):fill(row,0,done);row+=2;dir=-dir;done=dir>0?0:cols;hop=0;if(row>=R){ph='joy';t0=now;dir=1;x=-z}}
     cloth(0,0);const tx=x-dir*z*.46,ty=Y+(hop?4:-z*.04);B.strokeStyle=PT[pi].t;B.lineWidth=2;B.lineCap='round';B.beginPath();const sx=done*c;B.moveTo(sx,fell-2);B.quadraticCurveTo((sx+tx)/2,Math.max(ty,fell)+1,tx,ty);B.stroke();warp(A,X,fell,0);warp(B,X,fell,7)}
   else if(ph==='joy'){/* the cloth moves like the sea and the whale leaps over it */const q=(now-t0)/4300;wv=5*Math.sin(Math.PI*Math.min(1,q));X=-z+(W+2*z)*q;const n=W<768?2:3,s=q*n%1,top=H-S;Y=top+z*.25-Math.sin(Math.PI*s)*Math.min(H-S-z*.12,z*(W<768?.95:1.3));rot=(s-.5)*78;const g=Math.floor(q*n);if(g!==hop){hop=g;pop(X,top,11)}cloth(wv,0);if(q>=1){ph='tow';x=-z*.2;hop=0;t0=now}}
   else{/* it takes the finished cloth along and leaves an empty loom */const u=Math.min(1,(now-t0)/900);x+=spd()*1.25*u*dt;X=x;Y=H-S+4+sw*3;dx=Math.max(0,x+z*.2);cloth(3,dx);if(dx>W+z){pi=(pi+1)%PT.length;row=0;ph='weave';dir=1;x=-z;done=0;hop=0;C.clearRect(0,0,K.width,S)}}
   put(M[0],X,Y,rot,ph==='weave'?dir:1);
   {const g=ph==='weave'?dir:1,lag=z*1.02,X2=X-g*lag;let Y2=(ph==='weave'?fell:H-S)-z*.06+Math.sin(now/240)*2,r2=Math.sin(now/240)*5;if(ph==='joy'){const q=(now-t0-330)/4300,n=W<768?2:3,s=Math.max(0,q)*n%1;Y2=H-S+z*.2-Math.sin(Math.PI*s)*z*.75;r2=(s-.5)*70}put(M[1],ph==='joy'?X-lag*.9:X2,Y2,r2,g)}
   bits=bits.filter(b=>(b.l-=dt*(b.b?.8:1.25))>0);for(const b of bits){b.x+=b.u*dt;b.y+=b.v*dt;if(!b.b)b.v+=230*dt;B.globalAlpha=Math.min(1,b.l*1.6);B.beginPath();B.arc(b.x,b.y,b.r,0,7);if(b.b){B.strokeStyle='#fff6e6';B.lineWidth=1.4;B.stroke()}else{B.fillStyle='#fff6e6';B.fill()}B.globalAlpha=1}},
  ply=()=>{const off=calm||T.classList.contains('hld')||T.classList.contains('off')||document.hidden;cancelAnimationFrame(raf);raf=0;if(!off){const n=performance.now();t0+=n-last;last=n;raf=requestAnimationFrame(step)}};
  const go=()=>{size();if(calm){row=R;for(let r=0;r<R;r+=2)fill(r,0,cols);cloth(0,0);put(M[0],W*.5,H-S-z*.12,-4,1);put(M[1],W*.5-z,H-S-z*.05,0,1)}else ply()};
  new MutationObserver(l=>l.some(m=>m.target===T)&&ply()).observe(T,{attributes:true,attributeFilter:['class']});document.addEventListener('visibilitychange',ply);addEventListener('resize',()=>{clearTimeout(sea._r);sea._r=setTimeout(size,250)});setTimeout(go,900)}T.addEventListener('touchstart',e=>x0=e.touches[0].clientX,{passive:true});T.addEventListener('touchend',e=>{const d=e.changedTouches[0].clientX-x0;if(Math.abs(d)>45){hold();g(i+(d<0?1:-1))}},{passive:true});new IntersectionObserver(l=>{vis=l[0].isIntersecting;T.classList.toggle('off',!vis)}).observe(T);g(0);pf();run()}
 const io=new IntersectionObserver(l=>l.forEach(x=>{if(x.isIntersecting){x.target.classList.add('is-in');io.unobserve(x.target)}}),{rootMargin:'0px 0px -6% 0px'});$$('.reveal',H).forEach(x=>io.observe(x))}}
/* ---------- checkout ---------- */
{const F=$('form.checkout');if(F&&window.jQuery){const J=jQuery,f=n=>F.elements[n],v=n=>(f(n)?.value||'').trim(),R={billing_first_name:[x=>x.length>1,'Please enter your name.'],billing_phone:[x=>/^[6-9]\d{9}$/.test(x.replace(/\D/g,'').slice(-10)),'Please enter a 10-digit mobile number.'],billing_postcode:[x=>/^[1-8]\d{5}$/.test(x),'Please enter a 6-digit PIN code.'],billing_city:[x=>x.length>1,'Please enter your city.'],billing_state:[x=>x,'Please choose your state.'],billing_address_1:[x=>x.length>4,'Please enter your house and street.'],billing_email:[x=>x?/^\S+@\S+\.\S+$/.test(x):!f('ww_account')?.checked,()=>v('billing_email')?'Please check the email address.':'Please add your email, or untick "Create an account".']};
 const chk=(n,quiet)=>{const ok=!!R[n][0](v(n)),d=$(`[data-fd="${n}"]`);if(!d)return ok;d.classList.toggle('fok',ok&&!!v(n));if(!quiet||ok){d.classList.toggle('fno',!ok);$('#e_'+n).textContent=ok?'':typeof R[n][1]==='string'?R[n][1]:R[n][1]();f(n).setAttribute('aria-invalid',!ok)}return ok};
 const ST={11:'DL',12:'HR',13:'HR',14:'PB',15:'PB',16:'CH',17:'HP',18:'JK',19:'JK',20:'UP',21:'UP',22:'UP',23:'UP',24:'UK',25:'UP',26:'UP',27:'UP',28:'UP',30:'RJ',31:'RJ',32:'RJ',33:'RJ',34:'RJ',36:'GJ',37:'GJ',38:'GJ',39:'GJ',40:'MH',41:'MH',42:'MH',43:'MH',44:'MH',45:'MP',46:'MP',47:'MP',48:'MP',49:'CG',50:'TS',51:'AP',52:'AP',53:'AP',56:'KA',57:'KA',58:'KA',59:'KA',60:'TN',61:'TN',62:'TN',63:'TN',64:'TN',67:'KL',68:'KL',69:'KL',70:'WB',71:'WB',72:'WB',73:'WB',74:'WB',75:'OR',76:'OR',77:'OR',78:'AS',80:'BR',81:'BR',82:'BR',83:'JH',84:'BR',85:'BR'};
 const pin=()=>{const z=v('billing_postcode'),ok=/^[1-8]\d{5}$/.test(z);if(!ok)return;const s=ST[z.slice(0,2)],o=f('billing_state');if(s&&!o.dataset.t){const q=[s,{TS:'TG',OR:'OD',CG:'CT',UK:'UT'}[s]].find(c=>[...o.options].some(x=>x.value===c));if(q){o.value=q;chk('billing_state')}}};
 f('billing_state').addEventListener('change',e=>{e.target.dataset.t=1});f('billing_postcode').addEventListener('input',e=>{e.target.value=e.target.value.replace(/\D/g,'').slice(0,6);if(e.target.value.length===6){chk('billing_postcode');pin();J(document.body).trigger('update_checkout')}});f('billing_phone').addEventListener('input',e=>e.target.value=e.target.value.replace(/[^\d+ ]/g,''));
 f('ww_account')?.addEventListener('change',()=>chk('billing_email'));
 Object.keys(R).forEach(n=>f(n)&&f(n).addEventListener('blur',()=>v(n)&&chk(n)));
 let step=1;const K=$('#kgo'),lab=()=>{const c=$('[name=payment_method]:checked');K.textContent=step===1?'Continue to payment':!c||c.value==='cod'?'Place order':'Pay '+$('#ktt').textContent},
 show=(n,push)=>{step=n;$('#kerr').replaceChildren();$('#k1').hidden=n!==1;$('#k2').hidden=n!==2;$('#s1').className=n===1?'on':'dn';$('#s2').className=n===2?'on':'';if(n===2){const d=$('#kaa');d.replaceChildren();const a=document.createElement('b'),p=document.createElement('p');a.textContent=v('billing_first_name');p.textContent=[v('billing_address_1'),v('billing_address_2'),v('billing_city'),f('billing_state').selectedOptions[0]?.text].filter(Boolean).join(', ')+' '+v('billing_postcode')+', +91 '+v('billing_phone').replace(/\D/g,'').slice(-10);d.append(a,p)}lab();if(push)history.pushState({k:n},'');scrollTo(0,0)};
 K.onclick=()=>{if(step===1){const bad=Object.keys(R).filter(n=>f(n)&&!chk(n));if(bad.length){f(bad[0]).focus();return}show(2,true)}else $('#place_order').click()};
 $('#kch').onclick=()=>history.state?.k===2?history.back():show(1);addEventListener('popstate',()=>show(history.state?.k===2?2:1));F.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.matches('input')&&step===1){e.preventDefault();K.click()}});
 F.addEventListener('change',e=>{if(e.target.name==='payment_method'){lab();J(document.body).trigger('update_checkout')}});
 J(document.body).on('updated_checkout',lab).on('checkout_error',()=>{const e=$('.woocommerce-NoticeGroup-checkout,.woocommerce-error');if(e&&!$('#kerr').contains(e))$('#kerr').replaceChildren(e);
  /* an address problem: go back to the address and mark the exact box */
  const L=$$('#kerr li'),M=L.map(l=>[l,l.dataset.id&&$('#e_'+l.dataset.id)?l.dataset.id:'']).filter(x=>x[1]);
  if(M.length){if(step===2)show(1);M.forEach(([l,n])=>{chk(n,1);const d=$(`[data-fd="${n}"]`);d.classList.remove('fok');d.classList.add('fno');$('#e_'+n).textContent=l.textContent.trim();f(n).setAttribute('aria-invalid',true);l.remove()});if(M.length===L.length)$('#kerr').replaceChildren();f(M[0][1]).focus();return}
  scrollTo(0,0)});
 const sv=()=>{try{sessionStorage.setItem('ww-ad',JSON.stringify(Object.keys(R).concat('billing_address_2').reduce((o,n)=>(o[n]=v(n),o),{})))}catch{}};F.addEventListener('input',sv);try{const o=JSON.parse(sessionStorage.getItem('ww-ad')||'{}');for(const n in o)if(f(n)&&!v(n)&&o[n])f(n).value=o[n]}catch{}
 {const t=f('billing_phone'),d=t.value.replace(/\D/g,'');if(d.length>10)t.value=d.slice(-10)}Object.keys(R).forEach(n=>f(n)&&v(n)&&chk(n,1));pin();$('#ks').open=innerWidth>=768;lab()}}
if(cartPg){if($('#lines,#empty',B)){fresh=Date.now();shown=''}bagGo()}if($('[data-openwish]'))wishGo();
/* a filled bag is fetched in a quiet moment, so it opens at once */
addEventListener('load',()=>setTimeout(()=>{if(cartPg||B.open||!+($('#count')?.textContent||0))return;if(!last())bag('get')},2500));
/* photos in the rows further down start before they are reached */
addEventListener('load',()=>setTimeout(()=>{if(navigator.connection&&navigator.connection.saveData)return;$$('.rail').forEach(r=>$$('.lc',r).slice(0,innerWidth<768?3:6).forEach(c=>{const i=$('img',c);if(i)i.loading='eager'}))},700));
/* computer: Shop All panel */
{const m=$('#mega'),t=$('.mgt'),b=$('#mgb'),n=$('.nav');if(m&&t){let h;const set=v=>{clearTimeout(h);m.inert=!v;n.classList.toggle('mo',v);b.setAttribute('aria-expanded',v)};
  const late=v=>{clearTimeout(h);h=setTimeout(()=>set(v),v?90:220)};if(matchMedia('(hover:hover)').matches)for(const x of[t,m]){x.addEventListener('mouseenter',()=>late(true));x.addEventListener('mouseleave',()=>late(false))}
  b.onclick=()=>set(m.inert);addEventListener('keydown',e=>{if(e.key==='Escape'&&!m.inert){set(false);b.focus()}});addEventListener('click',e=>{if(!m.inert&&!e.target.closest('#mega,.mgt'))set(false)})}}
/* footer groups stay open on larger screens */
{const q=matchMedia('(min-width:768px)'),f=()=>$$('.fd').forEach(d=>d.open=q.matches);f();q.addEventListener('change',f);addEventListener('click',e=>{if(q.matches&&e.target.closest('.fd summary'))e.preventDefault()})}
/* hover photo, only for a mouse */
if(matchMedia('(hover:hover)').matches)$$('.ww-2nd').forEach(i=>i.closest('a').addEventListener('pointerenter',()=>{if(!i.dataset.s)return;if(i.dataset.ss)i.srcset=i.dataset.ss;i.src=i.dataset.s;delete i.dataset.s},{once:true}));
/* email sign-up */
{const f=$('#enl');if(f)f.onsubmit=async e=>{e.preventDefault();const b=$('button',f);busy(b,1);try{const j=await post('ww_news',{email:f.email.value.trim(),site:f.site.value});toast(j.ok?'Thank you. You are on the list':'Please check the email address');if(j.ok)f.reset()}catch{toast('That did not work. Please try again.')}busy(b,0)}}
/* workshop films */
$$('[data-film]').forEach(d=>{const v=$('video',d),b=$('button',d);let stop=calm,seen=false;const face=()=>{b.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="'+(stop?'M8 5l11 7-11 7z':'M9 6v12M15 6v12')+'"/></svg>';b.setAttribute('aria-label',stop?'Play':'Pause')},go=()=>{!stop&&seen?v.play().catch(()=>{}):v.pause()};face();b.onclick=()=>{stop=!stop;face();go()};new IntersectionObserver(l=>{seen=l[0].isIntersecting;go()},{threshold:.25}).observe(d)});
{const st=$('#story');if(st){const C=[['Tied','Small parts of the plain yarn are bound tight with cord.'],['Dyed','The yarn goes into the dye. Under the cord, it stays light.'],['Woven','On the loom, the light parts line up into the pattern.'],['Yours','This is the real cloth. Nothing on it is printed.']],m=$$('#pause>video,#pause>img',st),sg=$$('.seg i',st),pb=$('#pause');let si=0,on=false,play=false,left=0,last=0;
const icon=()=>{pb.classList.toggle('playing',play);$('span',pb).innerHTML='<svg viewBox="0 0 24 24"><path d="'+(play?'M7 5h3.5v14H7zM13.5 5H17v14h-3.5z':'M8 5l11 7-11 7z')+'"/></svg>';pb.setAttribute('aria-label',play?'Pause':'Play')},run=()=>{m.forEach((v,i)=>{if(v.pause&&(i!==si||!on||!play))v.pause()});const v=m[si];if(on&&play&&v.play)v.play().catch(()=>{})},
to=i=>{si=(i+4)%4;left=0;m.forEach((v,k)=>v.classList.toggle('show',k===si));const v=m[si];if(v.play&&v.readyState)v.currentTime=0;$('.cap h3',st).textContent=C[si][0]+'.';$('.cap p',st).textContent=C[si][1];sg.forEach((s,k)=>s.style.setProperty('--p',k<si?1:0));run()},
tick=t=>{if(!on)return;const v=m[si],dt=Math.min(100,t-last);last=t;if(play){let p;if(v.play){p=v.duration?v.currentTime/(v.duration+.6):0;if(v.ended){left+=dt;p=(v.duration+left/1000)/(v.duration+.6)}}else{left+=dt;p=left/4000}sg[si].style.setProperty('--p',Math.min(1,p));if(p>=1){if(si===3){play=false;icon()}to(si+1)}}requestAnimationFrame(tick)};
new IntersectionObserver(e=>{const w=on;on=e[e.length-1].isIntersecting;if(on)m[0].preload='auto';run();if(on&&!w){last=performance.now();requestAnimationFrame(tick)}},{threshold:.35}).observe(st);pb.onclick=()=>{play=!play;icon();run()};icon();to(0)}}
/* film pictures load when the film is near */
{const V=$$('video[data-poster]'),s=v=>{v.poster=v.dataset.poster;v.removeAttribute('data-poster')};if(V.length){if(!('IntersectionObserver'in window))V.forEach(s);else{const o=new IntersectionObserver(l=>l.forEach(e=>{if(e.isIntersecting){s(e.target);o.unobserve(e.target)}}),{rootMargin:'500px'});V.forEach(v=>o.observe(v))}}}
/* the other banners load after the first one is on the screen */
{const r=()=>setTimeout(()=>document.documentElement.classList.add('rdy'),300);document.readyState==='complete'?r():addEventListener('load',r,{once:true})}
/* ---------- help pages ---------- */
{const f=$('#enq');if(f){const q=new URLSearchParams(location.search).get('about');if(q)[...(f.eab?.options||[])].forEach(o=>{if(o.text===q)f.eab.value=q});f.noValidate=true;f.addEventListener('input',e=>e.target.removeAttribute('aria-invalid'));f.addEventListener('submit',async e=>{e.preventDefault();const b=$('button',f),m=$('#ene');if(b.getAttribute('aria-busy'))return;m.textContent='';busy(b,1);try{const j=await post('ww_enq',Object.fromEntries(new FormData(f)));if(j.ok){f.hidden=true;const d=$('.end');d.hidden=false;d.focus({preventScroll:true});d.scrollIntoView({behavior:calm?'auto':'smooth',block:'center'})}else{m.textContent=j.h;const x=j.at&&f[j.at];if(x){x.setAttribute('aria-invalid','true');x.focus()}}}catch{m.textContent='That did not work. Please try again, or ask us on WhatsApp.'}busy(b,0)})}}
{const f=$('#trf');if(f)f.addEventListener('submit',async e=>{e.preventDefault();const b=$('button',f),m=$('#tre'),o=$('#tro');if(b.disabled)return;m.textContent='';b.disabled=true;b.textContent='Looking…';try{const j=await post('ww_track',{ono:f.ono.value,who:f.who.value});if(j.ok){o.innerHTML=j.h;const r=$('.trr',o);r.focus({preventScroll:true});r.scrollIntoView({behavior:calm?'auto':'smooth',block:'nearest'})}else{o.innerHTML='';m.textContent=j.h}}catch{m.textContent='That did not work. Please try again.'}b.disabled=false;b.textContent='Track'})}
{const f=$('.fqf'),I=$('#fqi');if(f){f.hidden=false;const D=$$('.fq details'),S=$$('.fq'),N=$('.fq0');f.addEventListener('submit',e=>{e.preventDefault();I.blur()});I.addEventListener('input',()=>{const w=I.value.toLowerCase().split(/\s+/).filter(x=>x.length>1);let n=0;D.forEach(d=>{const t=d.textContent.toLowerCase(),ok=w.every(x=>t.includes(x));d.hidden=!ok;d.open=ok&&w.length>0&&I.value.trim().length>2;n+=ok});S.forEach(s=>s.hidden=!$$('details',s).some(d=>!d.hidden));if(N)N.style.display=n?'':'block'})}}
{const c=$('.hnv [aria-current]');if(c){const d=c.parentNode;d.scrollLeft=c.offsetLeft-20}}
/* ---------- search box types examples ---------- */
{const I=$('#q'),D=$('#find'),T=(I?.dataset.try||'').split('|').filter(Boolean),base=I?.placeholder;if(T.length&&!calm){let t=0;const stop=()=>{clearTimeout(t);I.placeholder=base},go=()=>{let w=0,n=0,d=1;const f=()=>{if(!D.open){stop();return}if(!I.value){n+=d;I.placeholder='Try “'+T[w].slice(0,n)+(d>0&&n<T[w].length?'':'”')}t=setTimeout(f,n>=T[w].length&&d>0?(d=-1,1600):n<=0?(d=1,w=(w+1)%T.length,300):d>0?75:30)};t=setTimeout(f,900)};new MutationObserver(()=>D.open?go():stop()).observe(D,{attributes:true,attributeFilter:['open']})}}
/* ---------- homepage: look closer ---------- */
{const S=$('#touch');if(S){const F=$$('figure',S),B=$$('[data-cz]',S),L=$('.gl',S),W=$('.gw',S);let k=0;
 const to=n=>{k=n;F.forEach((f,i)=>f.classList.toggle('on',i===n));$$('.tcp',S).forEach((c,i)=>c.hidden=i!==n);B.forEach((b,i)=>b.setAttribute('aria-pressed',i===n));L.classList.remove('on');const m=$('img',F[n]);m.loading='eager'};
 S.addEventListener('click',e=>{const b=e.target.closest('[data-cz]');if(b)to(+b.dataset.cz)});
 const mv=e=>{if(e.target.closest('a')){L.classList.remove('on');return}const r=W.getBoundingClientRect(),m=$('img',F[k]),x=e.clientX-r.left,y=e.clientY-r.top,s=Math.max(r.width/(m.naturalWidth||1),r.height/(m.naturalHeight||1)),w=m.naturalWidth*s,h=m.naturalHeight*s,z=1.9,R=L.offsetWidth/2;if(!m.naturalWidth)return;L.style.backgroundImage='url("'+(m.currentSrc||m.src)+'")';L.style.backgroundSize=w*z+'px '+h*z+'px';L.style.backgroundPosition=(R-(x+(w-r.width)/2)*z)+'px '+(R-(y+(h-r.height)/2)*z)+'px';L.style.transform='translate('+(x-R)+'px,'+(y-R-(e.pointerType==='touch'?70:0))+'px)';L.classList.add('on');W.classList.add('used')};
 W.addEventListener('pointermove',mv);W.addEventListener('pointerdown',mv);['pointerleave','pointercancel','pointerup'].forEach(n=>W.addEventListener(n,e=>{if(n!=='pointerup'||e.pointerType==='touch')L.classList.remove('on')}))}}
/* the header leaves while you scroll down and returns when you scroll up */
{const n=$('.nav'),D=document.documentElement;if(n){let y=scrollY,acc=0;const edge=()=>document.body.classList.contains('ovl')?innerHeight*.95:420;addEventListener('scroll',()=>{const q=Math.max(0,scrollY),d=q-y;y=q;n.classList.toggle('sc',q>innerHeight*.8);acc=d*acc<0?d:acc+d;if(q<edge()||acc<-10)D.classList.remove('nh');else if(acc>14&&!n.classList.contains('mo')&&!n.matches(':focus-within'))D.classList.add('nh')},{passive:true});n.addEventListener('focusin',()=>D.classList.remove('nh'))}}
const nav=$('.nav'),pj=$('#ww-p');
nav.classList.add('on');if(!pj)return;
const P=JSON.parse(pj.textContent);let cur=null;
/* photos */
const gal=$('#gal'),dots=$$('#dots button'),at=()=>Math.round(gal.scrollLeft/gal.clientWidth);
gal.addEventListener('scroll',()=>{const n=at();dots.forEach((d,i)=>{d.classList.toggle('on',i===n);d.setAttribute('aria-current',i===n)})},{passive:true});
dots.forEach((d,i)=>d.onclick=()=>gal.scrollTo({left:i*gal.clientWidth,behavior:calm?'auto':'smooth'}));
{const z=$('#zoom'),sl=$('#sl'),th=$('#th'),go=(i,b)=>sl.scrollTo({left:i*sl.clientWidth,behavior:b});
 $$('button',gal).forEach((b,i)=>b.onclick=()=>{if(!sl.childElementCount){$$('button',gal).forEach((q,k)=>{const d=document.createElement('div'),m=new Image;m.src=q.dataset.full;m.alt='';m.loading='lazy';d.append(m);sl.append(d);const t=document.createElement('button'),s=new Image;t.setAttribute('aria-label','Photo '+(k+1));s.src=$('img',q).currentSrc||$('img',q).src;s.alt='';t.append(s);t.onclick=()=>go(k,'smooth');th.append(t);
   m.onclick=e=>{const r=d.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height;if(d.classList.toggle('z'))d.scrollTo((d.scrollWidth-d.clientWidth)*x,(d.scrollHeight-d.clientHeight)*y)}})}
   open(z);requestAnimationFrame(()=>go(i,'instant'))});
 z.addEventListener('keydown',e=>{const d={ArrowLeft:-1,ArrowRight:1}[e.key];if(d){e.preventDefault();go(Math.round(sl.scrollLeft/sl.clientWidth)+d,'smooth')}})}
/* sizes */
const szs=$$('.sz button[data-v]'),fit=$('#fit');
/* a size that is being restocked says when it is sent, and the delivery card says the same */
const sent=$('.dlv ol small.pk'),sent0=sent?sent.textContent:'',soon=v=>{fit.classList.toggle('rstf',!!(v&&v.d));if(sent)sent.textContent=v&&v.dd?'On '+v.dd:sent0;if(v&&v.d){bold(fit,v.d)}else fit.textContent=v&&v.q!==null&&v.q>0&&v.q<=P.low?`Only ${v.q} left in ${v.s}`:''};
const pick=b=>{const v=P.sizes.find(x=>x.id==b.dataset.v);if(!v.in){soon();fit.textContent=`Size ${v.s} is sold out.`;return}cur=v;szs.forEach(x=>x.setAttribute('aria-pressed',x===b));
  {const m=$('#fm'),t=P.fits&&P.fits[v.s];if(m){m.hidden=!t;m.textContent=t||''}}soon(v);$('#pr').textContent=rs(v.p);const o=v.m>v.p;$('#mw0').hidden=$('#pc').hidden=!o;if(o){$('#mrp').textContent=rs(v.m);$('#pc').textContent=Math.round(100-v.p/v.m*100)+'% off'}{const d=$('#dfee');if(d)d.textContent=P.free!==null&&v.p>=P.free?'Free':P.fee}};
szs.forEach(b=>b.onclick=()=>pick(b));
$$('.cl button').forEach(b=>b.onclick=()=>{P.colour=b.dataset.c;if($('#fm'))$('#fm').hidden=true;$$('.cl button').forEach(x=>x.setAttribute('aria-pressed',x===b));$('#cnm').textContent=b.textContent;cur=null;soon();let g='';szs.forEach(x=>{const v=P.sizes.find(y=>y.id==x.dataset.v);x.hidden=v.c!==P.colour;x.setAttribute('aria-pressed',false);if(!x.hidden)g=v.img||g});const i=$('#gal img');if(g){i.removeAttribute('srcset');i.src=g;i.parentElement.dataset.full=g;gal.scrollTo({left:0})}});
/* other colours are other pages: the chosen size goes along */
{const K='ww-z',N=$('#cgn'),A=$$('.cg a');let z='';try{z=sessionStorage.getItem(K)||'';sessionStorage.removeItem(K)}catch{}
 if(z){const b=szs.find(b=>!b.hidden&&P.sizes.find(x=>x.id==b.dataset.v&&x.s===z&&x.in));if(b)pick(b)}
 A.forEach(a=>{const nm=N.textContent;a.addEventListener('click',e=>{if(a.getAttribute('aria-current')){e.preventDefault();return}try{if(cur)sessionStorage.setItem(K,cur.s)}catch{}});a.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse')N.textContent=a.dataset.cn});a.addEventListener('pointerleave',()=>{N.textContent=nm})})}
/* a link, an ad or Google can ask for one colour and size */
{const u=new URLSearchParams(location.search),sl=x=>String(x||'').toLowerCase().trim().replace(/[\s_]+/g,'-');let c='',z='';u.forEach((v,k)=>{if(/^attribute_/.test(k)){if(/colou?r/.test(k))c=sl(v);else if(/size|waist/.test(k))z=sl(v)}});
 if(c&&c!==P.colour){const b=$$('.cl button').find(b=>sl(b.dataset.c)===c);if(b)b.click()}
 if(z){const f={small:'s',medium:'m',large:'l','extra-large':'xl'},b=szs.find(b=>!b.hidden&&!b.disabled&&[z,f[z]].includes(sl(b.textContent)));if(b&&P.sizes.find(x=>x.id==b.dataset.v)?.in)b.click()}}
const need=()=>{if(!P.sizes.length)return P.id;if(cur)return cur.id;fit.textContent='Please choose a size.';const s=$('#szp');s.classList.remove('shake');void s.offsetWidth;s.classList.add('shake');s.scrollIntoView({block:'center',behavior:calm?'auto':'smooth'});return 0};
const run=async(b,ids,go)=>{if(ids.includes(0)||b.getAttribute('aria-busy'))return;b.setAttribute('aria-busy','true');try{let j;if(go){await pay(ids[0],async()=>{done(await add(ids[0]));location.href=WW.checkout});b.removeAttribute('aria-busy');return}for(const i of ids)j=await add(i);done(j);bagGo()}catch(e){sorry(e)}b.removeAttribute('aria-busy')};
$$('[data-add]').forEach(b=>b.onclick=()=>run(b,[need()]));$$('[data-buy]').forEach(b=>b.onclick=()=>run(b,[need()],true));
{let w=0;const B=$('#both');$$('.ws button').forEach(b=>b.onclick=()=>{w=+b.dataset.w;$$('.ws button').forEach(x=>x.setAttribute('aria-pressed',x===b))});if(B)B.onclick=()=>{if(!w){toast('Choose a waist size first');return}run(B,[need(),w])}}
/* floating buttons once the page buttons have gone past */
{const bi=$('#bi'),p=$('.bar.pb'),dt=$('.b.det');if(p&&bi){let q=0;const f=()=>{q=0;const lim=innerHeight-90,e=dt?dt.getBoundingClientRect().bottom:1e9;p.classList.toggle('up',bi.getBoundingClientRect().bottom<60&&e>lim)};addEventListener('scroll',()=>{q=q||requestAnimationFrame(f)},{passive:true});addEventListener('resize',f);f()}
 const L=$('.lm');if(L){if(!('IntersectionObserver'in window))L.classList.add('in');else new IntersectionObserver((l,o)=>l.forEach(x=>{if(x.isIntersecting){L.classList.add('in');o.disconnect()}}),{threshold:.35}).observe(L)}}
/* delivery dates, Sundays skipped */
})();

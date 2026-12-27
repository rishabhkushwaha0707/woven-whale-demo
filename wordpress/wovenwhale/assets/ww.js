/* Woven Whale theme */
(()=>{
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)],rs=n=>'₹'+Number(n).toLocaleString('en-IN');
const calm=matchMedia('(prefers-reduced-motion:reduce)').matches,open=d=>{if(d&&!d.open)d.showModal()};
let tt;const toast=t=>{const e=$('#toast');e.textContent=t;try{e.hidePopover()}catch{}try{e.showPopover()}catch{}requestAnimationFrame(()=>e.classList.add('on'));clearTimeout(tt);tt=setTimeout(()=>{e.classList.remove('on');setTimeout(()=>{try{e.hidePopover()}catch{}},300)},2600)};
addEventListener('click',e=>{const T=s=>e.target.closest&&e.target.closest(s);let b;
  if(b=T('[data-open]')){const d=document.getElementById(b.dataset.open);open(d);if(d&&d.id==='find')$('#q').focus()}
  else if(T('#mf')){$('#menu').close();open($('#find'));$('#q').focus()}
  else if(T('[data-x]'))T('dialog').close();
  else if(b=T('[data-q]')){$('#q').value=b.dataset.q;$('#find form').submit()}
  else if(b=T('[data-mt]')){$$('[data-mt]').forEach(x=>x.setAttribute('aria-pressed',x===b));$$('#menu .mp').forEach((m,i)=>m.hidden=i!=b.dataset.mt)}
  else if(e.target.tagName==='DIALOG')e.target.close()});
/* computer: Shop All panel */
{const m=$('#mega'),t=$('.mgt'),b=$('#mgb'),n=$('.nav');if(m&&t){let h;const set=v=>{clearTimeout(h);m.inert=!v;n.classList.toggle('mo',v);b.setAttribute('aria-expanded',v)};
  const late=v=>{clearTimeout(h);h=setTimeout(()=>set(v),v?90:220)};if(matchMedia('(hover:hover)').matches)for(const x of[t,m]){x.addEventListener('mouseenter',()=>late(true));x.addEventListener('mouseleave',()=>late(false))}
  b.onclick=()=>set(m.inert);addEventListener('keydown',e=>{if(e.key==='Escape'&&!m.inert){set(false);b.focus()}});addEventListener('click',e=>{if(!m.inert&&!e.target.closest('#mega,.mgt'))set(false)})}}
/* footer groups stay open on larger screens */
{const q=matchMedia('(min-width:768px)'),f=()=>$$('.fd').forEach(d=>d.open=q.matches);f();q.addEventListener('change',f);addEventListener('click',e=>{if(q.matches&&e.target.closest('.fd summary'))e.preventDefault()})}
const nav=$('.nav'),pj=$('#ww-p');
if(!pj){nav.classList.add('on');return}
const P=JSON.parse(pj.textContent);let cur=null;
const hd=()=>{const s=$('.shots');nav.classList.toggle('on',!s||s.getBoundingClientRect().bottom<90||innerWidth>=768)};hd();addEventListener('scroll',hd,{passive:true});addEventListener('resize',hd);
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
const pick=b=>{const v=P.sizes.find(x=>x.id==b.dataset.v);if(!v.in){fit.textContent=`Size ${v.s} is sold out.`;return}cur=v;szs.forEach(x=>x.setAttribute('aria-pressed',x===b));
  fit.textContent=v.q!==null&&v.q>0&&v.q<=2?`Only ${v.q} left in ${v.s}`:'';$('#pr').textContent=rs(v.p);const o=v.m>v.p;$('#mw0').hidden=$('#pc').hidden=!o;if(o){$('#mrp').textContent=rs(v.m);$('#pc').textContent=Math.round(100-v.p/v.m*100)+'% off'}$('#dfee').textContent=v.p>=999?'Free':'₹50'};
szs.forEach(b=>b.onclick=()=>pick(b));
$$('.cl button').forEach(b=>b.onclick=()=>{P.colour=b.dataset.c;$$('.cl button').forEach(x=>x.setAttribute('aria-pressed',x===b));$('#cnm').textContent=b.textContent;cur=null;fit.textContent='';let g='';szs.forEach(x=>{const v=P.sizes.find(y=>y.id==x.dataset.v);x.hidden=v.c!==P.colour;x.setAttribute('aria-pressed',false);if(!x.hidden)g=v.img||g});const i=$('#gal img');if(g){i.removeAttribute('srcset');i.src=g;i.parentElement.dataset.full=g;gal.scrollTo({left:0})}});
const need=()=>{if(!P.sizes.length)return P.id;if(cur)return cur.id;fit.textContent='Please choose a size.';const s=$('#szp');s.classList.remove('shake');void s.offsetWidth;s.classList.add('shake');s.scrollIntoView({block:'center',behavior:calm?'auto':'smooth'});return 0};
/* add to bag: WooCommerce's own request, so its plugins hear about it */
const add=async id=>{const f=new FormData;f.append('product_id',id);f.append('quantity',1);const r=await fetch(WW.ajax.replace('%%endpoint%%','add_to_cart'),{method:'POST',body:f,credentials:'same-origin'});const t=await r.text(),j=JSON.parse(t.slice(t.indexOf('{')));if(!r.ok||j.error||!j.fragments)throw 0;return j};
const done=(j,b)=>{for(const k in j.fragments||{})$$(k).forEach(e=>e.outerHTML=j.fragments[k]);if(window.jQuery)jQuery(document.body).trigger('added_to_cart',[j.fragments,j.cart_hash])};
const run=async(b,ids,go)=>{if(ids.includes(0))return;b.setAttribute('aria-busy','true');try{let j;for(const i of ids)j=await add(i);done(j,b);if(go)location.href=WW.checkout;else toast(ids.length>1?'Both added to your bag':'Added to your bag')}catch{toast('Could not add it. It may have just sold out.')}b.removeAttribute('aria-busy')};
$$('[data-add]').forEach(b=>b.onclick=()=>run(b,[need()]));$$('[data-buy]').forEach(b=>b.onclick=()=>run(b,[need()],true));
{let w=0;const B=$('#both');$$('.ws button').forEach(b=>b.onclick=()=>{w=+b.dataset.w;$$('.ws button').forEach(x=>x.setAttribute('aria-pressed',x===b))});if(B)B.onclick=()=>{if(!w){toast('Choose a waist size first');return}run(B,[need(),w])}}
/* floating buttons once the page buttons have gone past */
{const bi=$('#bi'),p=$('.bar.pb');if(p)new IntersectionObserver(l=>p.classList.toggle('up',!l[0].isIntersecting&&l[0].boundingClientRect.top<0)).observe(bi)}
/* delivery dates, Sundays skipped */
const day=k=>{const t=new Date;while(k>0){t.setDate(t.getDate()+1);if(t.getDay())k--}return t.toLocaleDateString('en-IN',{day:'numeric',month:'short'})},eta=$('#eta'),gen=()=>eta.innerHTML=`Metro cities: ${day(4)} to ${day(7)}<br>Other cities: ${day(6)} to ${day(10)}`,zone=v=>/^(110|400|700|600|560|500)/.test(v)?[4,7]:/^(19|79|737|744)/.test(v)?[8,12]:[6,10];gen();
$('#pf').onsubmit=e=>{e.preventDefault();const v=$('#pin').value.trim();if(/^[1-8]\d{5}$/.test(v)){const z=zone(v);eta.textContent=`Estimated ${day(z[0])} to ${day(z[1])}`;$('#bad').textContent=''}else{gen();$('#bad').textContent='Please enter a 6-digit PIN code.'}};
$('#pin').oninput=e=>e.target.value=e.target.value.replace(/\D/g,'').slice(0,6);
})();

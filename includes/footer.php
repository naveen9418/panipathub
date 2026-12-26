</main>
<footer><div class="wrap footer-grid"><div class="footer-brand"><a href="<?=e(url())?>"><img src="<?=e(url('assets/images/logo/logo.png'))?>" alt="PanipatHub.in"></a><p>Your destination for computers, IT hardware, networking and security products.</p><small>&copy; <?=date('Y')?> PanipatHub.in. All rights reserved.</small></div>
<div><h3>Shop</h3><a href="<?=e(url('shop.php'))?>">All products</a><a href="<?=e(url('category/laptops'))?>">Laptops</a><a href="<?=e(url('category/computer-components'))?>">Computer components</a><a href="<?=e(url('category/networking-products'))?>">Networking</a><a href="<?=e(url('category/cctv-cameras'))?>">CCTV cameras</a></div>
<div><h3>Customer care</h3><a href="<?=e(url('account.php'))?>">My account & orders</a><a href="<?=e(url('cart.php'))?>">Shopping cart</a><a href="<?=e(url('checkout.php'))?>">Checkout</a><a href="<?=e(url('seller/register.php'))?>">Become a seller</a><a href="<?=e(url('seller/login.php'))?>">Seller login</a><a href="<?=e(url('admin/login.php'))?>">Admin login</a></div>
<div><h3>Shopping information</h3><p>Sample catalogue for local testing. Product names, prices, stock and warranty are demo data and must be verified before launch.</p><div class="footer-social"><span><i data-lucide="shield-check"></i> Secure browsing</span><span><i data-lucide="truck"></i> Delivery information at checkout</span></div></div></div></footer>
<div class="image-lightbox" id="imageLightbox" aria-hidden="true"><button type="button" class="lightbox-close" aria-label="Close image viewer">×</button><button type="button" class="lightbox-zoom lightbox-zoom-in" aria-label="Zoom in">＋</button><button type="button" class="lightbox-zoom lightbox-zoom-out" aria-label="Zoom out">−</button><img src="" alt="" id="lightboxImage"><p id="lightboxCaption"></p></div>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.383.0/dist/umd/lucide.min.js"></script>
<script>
window.lucide&&lucide.createIcons();
document.querySelectorAll('.product-card').forEach(card=>card.addEventListener('pointerenter',()=>card.classList.add('hovered')));
(function(){
 const modal=document.getElementById('imageLightbox');if(!modal)return;
 const image=document.getElementById('lightboxImage');let scale=1,tx=0,ty=0,drag=false,startX=0,startY=0,baseX=0,baseY=0;
 function apply(){image.style.transform='translate('+tx+'px,'+ty+'px) scale('+scale+')';image.style.cursor=scale>1?'grab':'zoom-in';}
 function reset(){scale=1;tx=0;ty=0;apply();}
 function open(src,alt){image.src=src;image.alt=alt||'Product image';document.getElementById('lightboxCaption').textContent=alt||'';modal.classList.add('open');modal.setAttribute('aria-hidden','false');document.body.classList.add('lightbox-open');reset();}
 function close(){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');document.body.classList.remove('lightbox-open');image.src='';}
 function zoomBy(delta){scale=Math.max(1,Math.min(3,scale+delta));if(scale===1){tx=0;ty=0;}apply();}
 document.querySelectorAll('.image-view-trigger,.js-image-preview').forEach(el=>el.addEventListener('click',ev=>{ev.preventDefault();open(el.dataset.fullImage,el.dataset.imageAlt);}));
 modal.querySelector('.lightbox-close').addEventListener('click',close);
 modal.addEventListener('click',ev=>{if(ev.target===modal)close();});
 modal.querySelector('.lightbox-zoom-in').addEventListener('click',()=>zoomBy(.35));
 modal.querySelector('.lightbox-zoom-out').addEventListener('click',()=>zoomBy(-.35));
 image.addEventListener('wheel',ev=>{ev.preventDefault();zoomBy(ev.deltaY<0?.2:-.2);},{passive:false});
 image.addEventListener('pointerdown',ev=>{if(scale<=1)return;drag=true;startX=ev.clientX;startY=ev.clientY;baseX=tx;baseY=ty;image.setPointerCapture(ev.pointerId);});
 image.addEventListener('pointermove',ev=>{if(!drag)return;tx=baseX+(ev.clientX-startX);ty=baseY+(ev.clientY-startY);apply();});
 image.addEventListener('pointerup',()=>drag=false);image.addEventListener('pointercancel',()=>drag=false);
 document.addEventListener('keydown',ev=>{if(ev.key==='Escape')close();if(modal.classList.contains('open')&&(ev.key==='+'||ev.key==='='))zoomBy(.25);if(modal.classList.contains('open')&&ev.key==='-')zoomBy(-.25);});
})();
</script>
</body></html>

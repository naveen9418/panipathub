<?php
require dirname(__DIR__).'/config/shop.php';
$p = rows(PRODUCT_SQL.'AND p.slug=?', [qs('slug')])[0] ?? null;
if (!$p) http_response_code(404);
$title = ($p['name'] ?? 'Product not found').' | PanipatHub.in';
$canonical = url('product.php?slug='.rawurlencode($p['slug'] ?? ''));
$gallery = $p ? rows('SELECT path,alt_text FROM product_images WHERE product_id=? ORDER BY sort_order,id',[$p['id']]) : [];
$specs = $p ? rows('SELECT name,value FROM product_attributes WHERE product_id=? ORDER BY sort_order,id',[$p['id']]) : [];
$related = $p ? rows(PRODUCT_SQL.'AND p.category_id=? AND p.id<>? ORDER BY p.is_bestseller DESC,p.id DESC LIMIT 4',[$p['category_id'],$p['id']]) : [];
$reviews = $p ? rows('SELECT r.rating,r.body,r.created_at,u.name FROM product_reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.is_approved=1 ORDER BY r.created_at DESC LIMIT 8',[$p['id']]) : [];
require ROOT.'/includes/header.php';
if (!$p): ?><div class="empty-panel"><h2>Product not found</h2><a class="btn" href="<?=e(url('shop.php'))?>">Continue shopping</a></div>
<?php else:
$galleryItems = $gallery;
if (!$galleryItems) $galleryItems = [['path'=>$p['image_path'],'alt_text'=>$p['name']]];
?>
<p class="crumbs"><a href="<?=e(url())?>">Home</a> / <a href="<?=e(url('shop.php'))?>">Shop</a> / <?=e($p['name'])?></p>
<div class="pdp amazon-pdp">
  <section class="gallery amazon-gallery" aria-label="Product image gallery">
    <div class="gallery-thumbs-column">
      <button type="button" class="thumb-scroll thumb-scroll-up" aria-label="Scroll thumbnails up">⌃</button>
      <div class="gallery-thumbs" id="productThumbs">
        <?php foreach ($galleryItems as $i=>$g): ?>
          <button type="button" class="gallery-thumb <?=$i===0?'active':''?>" data-image="<?=e(url($g['path']))?>" data-alt="<?=e($g['alt_text'] ?: $p['name'])?>" aria-label="View product image <?=($i+1)?>">
            <?=img($g['path'],$g['alt_text'] ?: $p['name'])?>
          </button>
        <?php endforeach ?>
      </div>
      <button type="button" class="thumb-scroll thumb-scroll-down" aria-label="Scroll thumbnails down">⌄</button>
    </div>
    <div class="product-image-stage">
      <button type="button" class="main-product-image image-view-trigger" id="mainProductImage"
        data-full-image="<?=e(url($galleryItems[0]['path']))?>" data-image-alt="<?=e($galleryItems[0]['alt_text'] ?: $p['name'])?>"
        aria-label="Open large product image">
        <?=img($galleryItems[0]['path'],$galleryItems[0]['alt_text'] ?: $p['name'],'main-photo')?>
        <span class="view-image-hint"><i data-lucide="zoom-in"></i> Click to zoom</span>
      </button>
      <div class="gallery-image-count"> <?=count($galleryItems)?> image<?=count($galleryItems)===1?'':'s'?> · Select thumbnails to view</div>
    </div>
  </section>
  <div class="detail-copy">
    <div class="detail-kicker"><span><?=e($p['brand'] ?: 'PanipatHub selection')?></span><span class="condition"><?=e(ucfirst($p['item_condition']))?></span></div>
    <h1><?=e($p['name'])?></h1><p class="sku-line">Product code: <?=e($p['sku'])?></p>
    <div class="pdp-rating"><span class="stars">★★★★★</span><b><?=number_format((float)($p['rating_avg'] ?? 0),1)?> / 5</b><span><?= (int)($p['rating_count'] ?? 0) ?> sample customer ratings</span></div>
    <div class="detail-price"><strong>₹<?=number_format((float)$p['selling_price'],2)?></strong><?php if ($p['mrp'] > $p['selling_price']): ?><s>₹<?=number_format((float)$p['mrp'],2)?></s><span class="save-tag">Save ₹<?=number_format((float)($p['mrp']-$p['selling_price']),0)?></span><?php endif ?></div>
    <p class="tax-note">Inclusive of GST · Sample testing price</p>
    <div class="detail-availability"><span class="stock-dot <?=$p['stock']>0?'in-stock':'out-stock'?>"><?=$p['stock']>0?'In stock':'Currently out of stock'?></span><span><i data-lucide="shield-check"></i> Warranty: <?=e($p['warranty'] ?: 'As specified by seller')?></span></div>
    <?php if ($p['stock'] > 0): ?><form method="post" action="<?=e(url('cart.php'))?>" class="detail-cart"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button class="btn" name="add" value="1"><i data-lucide="shopping-cart"></i> Add to cart</button><a class="outline-btn" href="<?=e(url('cart.php'))?>">View cart</a></form><?php endif ?>
    <div class="delivery-note"><i data-lucide="truck"></i><span><b>Delivery information</b><small>Shipping options and charges are shown during checkout.</small></span></div>
    <div class="delivery-note"><i data-lucide="badge-check"></i><span><b>Product information</b><small>This is a sample catalogue listing. Confirm exact model, availability and warranty before purchase.</small></span></div>
    <h3>Product description</h3><p class="description-text"><?=nl2br(e($p['description']))?></p>
  </div>
</div>
<?php if ($specs): ?><section class="home-section"><div class="section-heading"><div><span class="eyebrow">PRODUCT INFORMATION</span><h2>Technical specifications</h2></div></div><table class="spec-table"><?php foreach ($specs as $s): ?><tr><td><strong><?=e($s['name'])?></strong></td><td><?=e($s['value'])?></td></tr><?php endforeach ?></table></section><?php endif ?>
<section class="home-section reviews-section"><div class="section-heading"><div><span class="eyebrow">CUSTOMER VOICE</span><h2>Customer feedback & ratings</h2><p>Sample demo reviews for website preview — not verified purchase feedback.</p></div><div class="review-score"><strong><?=number_format((float)($p['rating_avg'] ?? 0),1)?></strong><span class="stars">★★★★★</span><small><?= (int)($p['rating_count'] ?? 0) ?> sample ratings</small></div></div>
<?php if ($reviews): ?><div class="review-grid"><?php foreach($reviews as $rv): ?><article class="review-card"><div class="review-top"><b><?=e($rv['name'])?></b><span class="stars"><?=str_repeat('★',(int)$rv['rating'])?><?=str_repeat('☆',5-(int)$rv['rating'])?></span></div><p><?=e($rv['body'])?></p><small>Sample feedback · <?=e(date('d M Y',strtotime($rv['created_at'])))?></small></article><?php endforeach ?></div><?php else: ?><p class="empty">No sample reviews yet. Run the demo product seeder to add preview feedback.</p><?php endif ?></section>
<?php if ($related): ?><section class="home-section"><div class="section-heading"><div><span class="eyebrow">YOU MAY ALSO LIKE</span><h2>Related products</h2></div><a class="section-link" href="<?=e(url('shop.php'))?>">Explore more</a></div><div class="product-grid"><?php foreach ($related as $p): require ROOT.'/includes/product_card.php'; endforeach ?></div></section><?php endif ?>
<?php endif; require ROOT.'/includes/footer.php'; ?>
<script>
(function(){
 const main=document.getElementById('mainProductImage'), rail=document.getElementById('productThumbs');
 if(!main||!rail)return;
 rail.querySelectorAll('.gallery-thumb').forEach(btn=>btn.addEventListener('click',()=>{
   main.dataset.fullImage=btn.dataset.image;main.dataset.imageAlt=btn.dataset.alt;
   main.innerHTML='<img class="main-photo" src="'+btn.dataset.image+'" alt="'+btn.dataset.alt.replace(/"/g,'&quot;')+'"><span class="view-image-hint"><i data-lucide="zoom-in"></i> Click to zoom</span>';
   rail.querySelectorAll('.gallery-thumb').forEach(x=>x.classList.remove('active'));btn.classList.add('active');
   if(window.lucide)lucide.createIcons();
 }));
 document.querySelector('.thumb-scroll-up')?.addEventListener('click',()=>rail.scrollBy({top:-180,behavior:'smooth'}));
 document.querySelector('.thumb-scroll-down')?.addEventListener('click',()=>rail.scrollBy({top:180,behavior:'smooth'}));
})();
</script>

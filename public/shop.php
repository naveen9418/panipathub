<?php
require dirname(__DIR__).'/config/shop.php';
$q = qs('q'); $cat = qs('category'); $sort = qs('sort'); $page = max(1,min(10000,(int)qs('page')));
$min=qs('min'); $max=qs('max'); $cond=qs('condition'); $stock=qs('stock');
$selectedBrands = array_values(array_unique(array_filter(array_map('intval',(array)($_GET['brand'] ?? [])),fn($v)=>$v>0)));
$categorySql = ''; $categoryArgs=[];
if ($cat!=='') {
    $categorySql = ' AND p.category_id IN (SELECT c.id FROM categories c LEFT JOIN categories up ON up.id=c.parent_id WHERE c.slug=? OR up.slug=?) ';
    $categoryArgs=[$cat,$cat];
}
$brandChoices = rows("SELECT b.id,b.name,COUNT(DISTINCT p.id) product_count FROM brands b JOIN products p ON p.brand_id=b.id AND p.status='active' WHERE b.is_active=1 ".$categorySql." GROUP BY b.id,b.name ORDER BY b.name", $categoryArgs);
$sql=PRODUCT_SQL; $a=[];
if ($cat!=='') { $sql.='AND p.category_id IN (SELECT c.id FROM categories c LEFT JOIN categories up ON up.id=c.parent_id WHERE c.slug=? OR up.slug=?) '; array_push($a,$cat,$cat); }
if ($q!=='') { $sql.='AND (p.name LIKE ? OR p.sku LIKE ? OR EXISTS (SELECT 1 FROM brands bx WHERE bx.id=p.brand_id AND bx.name LIKE ?) OR EXISTS (SELECT 1 FROM categories cx WHERE cx.id=p.category_id AND cx.name LIKE ?)) '; $like='%'.addcslashes($q,'%_\\').'%'; array_push($a,$like,$like,$like,$like); }
if ($selectedBrands) { $marks=implode(',',array_fill(0,count($selectedBrands),'?')); $sql.="AND p.brand_id IN ($marks) "; array_push($a,...$selectedBrands); }
if (is_numeric($min)) {$sql.='AND p.selling_price>=? ';$a[]=$min;}
if (is_numeric($max)) {$sql.='AND p.selling_price<=? ';$a[]=$max;}
if (in_array($cond,['new','refurbished','used'],true)) {$sql.='AND p.item_condition=? ';$a[]=$cond;}
if ($stock==='1') $sql.='AND i.quantity>0 ';
$order=['low'=>'p.selling_price','high'=>'p.selling_price DESC','rating'=>'rating_avg DESC,p.id DESC'][$sort]??'p.id DESC';
$list=rows($sql."ORDER BY $order LIMIT 13 OFFSET ".(($page-1)*12),$a);
$more=count($list)>12; $list=array_slice($list,0,12);
$name=$cat?(rows('SELECT name FROM categories WHERE slug=?',[$cat])[0]['name']??'Products'):'All products';
$title=$name.' | PanipatHub.in';
if ($cat!=='') $canonical=url('category/'.rawurlencode($cat));
require ROOT.'/includes/header.php';
$opt=function(array $l,string $sel){foreach($l as $k=>$v) echo '<option value="'.e((string)$k).'"'.((string)$k===$sel?' selected':'').'>'.e($v).'</option>';};
?>
<p class="crumbs"><a href="<?=e(url())?>">Home</a> / <?=e($name)?></p>
<div class="cathead"><h1><?=e($q!==''?"Results for “{$q}”":$name)?></h1><p>Browse <?=e($name)?> at PanipatHub.in</p>
<?php foreach(rows('SELECT c.name,c.slug FROM categories c JOIN categories p ON p.id=c.parent_id WHERE p.slug=? AND c.is_active=1 ORDER BY c.sort_order',[$cat]) as $x):?><a href="<?=e(url('category/'.$x['slug']))?>"><?=e($x['name'])?></a><?php endforeach?></div>
<div class="listing">
<form class="card filters" id="catalogFilters" action="<?=e(url('shop.php'))?>" method="get">
<h3>Filter products</h3><input type="hidden" name="q" value="<?=e($q)?>">
<label>Category<select name="category" data-auto-submit><?php $opt([''=>'All categories']+array_column(rows('SELECT slug,name FROM categories WHERE is_active=1 ORDER BY name'),'name','slug'),$cat)?></select></label>
<section class="filter-group"><h4>Brand <small>(<?=count($brandChoices)?> available)</small></h4>
<?php if (!$brandChoices):?><small>No brands available in this category.</small><?php else:?>
<div class="brand-filter-list"><?php foreach($brandChoices as $b):?><label class="filter-check"><input type="checkbox" name="brand[]" value="<?=(int)$b['id']?>" <?=in_array((int)$b['id'],$selectedBrands,true)?'checked':''?> data-auto-submit><span><?=e($b['name'])?></span><small>(<?=(int)$b['product_count']?>)</small></label><?php endforeach?></div><?php endif?>
</section>
<label>Minimum price<input type="number" name="min" min="0" value="<?=e($min)?>" placeholder="₹ Min" data-auto-submit></label>
<label>Maximum price<input type="number" name="max" min="0" value="<?=e($max)?>" placeholder="₹ Max" data-auto-submit></label>
<label>Condition<select name="condition" data-auto-submit><?php $opt([''=>'All conditions','new'=>'New','refurbished'=>'Refurbished','used'=>'Used'],$cond)?></select></label>
<label>Sort by<select name="sort" data-auto-submit><?php $opt([''=>'Newest','low'=>'Price: low to high','high'=>'Price: high to low','rating'=>'Top rated'],$sort)?></select></label>
<label class="filter-check"><input type="checkbox" name="stock" value="1" <?=$stock==='1'?'checked':''?> data-auto-submit><span>In stock only</span></label>
<div class="filter-actions"><button type="submit">Apply filters</button><a href="<?=e(url('shop.php'.($cat!==''?'?category='.rawurlencode($cat):'')))?>">Clear all</a></div>
</form>
<div class="listing-results">
<div class="results-toolbar"><strong><?=count($list)?> products shown</strong><span><?=count($selectedBrands)?> brand filter(s) selected</span></div>
<?php if(!$list):?><p class="empty">No products match these filters. Try clearing a brand or price filter.</p><?php endif?>
<div class="product-grid"><?php foreach($list as $p) require ROOT.'/includes/product_card.php';?></div>
<p><?php foreach(['Previous'=>$page>1?$page-1:0,'Next'=>$more?$page+1:0] as $l=>$n) if($n):?><a class="btn" href="?<?=e(http_build_query(array_merge($_GET,['page'=>$n])))?>"><?=$l?></a> <?php endif?></p>
</div></div>
<script>
document.querySelectorAll('#catalogFilters [data-auto-submit]').forEach(function(el){el.addEventListener('change',function(){document.getElementById('catalogFilters').requestSubmit();});});
</script>
<?php require ROOT.'/includes/footer.php';?>

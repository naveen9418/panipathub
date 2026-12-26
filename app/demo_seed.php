<?php
function demo_seed(bool $remove = false): string {
    $q = fn(string $s, array $a = []) => db()->prepare($s)->execute($a);
    if ($remove) {
        $q("DELETE FROM products WHERE sku LIKE 'DEMO-%'");
        $q("DELETE FROM brands WHERE slug LIKE 'demo-%'");
        return "Demo products and related product reviews removed.";
    }
    $data = json_decode(file_get_contents(ROOT.'/database/demo_products.json'), true);
    $n = 0;
    $reviewUsers = [
        ['PanipatHub Demo Customer 1','demo.customer1@panipathub.local'],
        ['PanipatHub Demo Customer 2','demo.customer2@panipathub.local'],
        ['PanipatHub Demo Customer 3','demo.customer3@panipathub.local'],
        ['PanipatHub Demo Customer 4','demo.customer4@panipathub.local'],
        ['PanipatHub Demo Customer 5','demo.customer5@panipathub.local']
    ];
    $userIds = [];
    foreach ($reviewUsers as $u) {
        $q("INSERT IGNORE INTO users (name,email,password_hash,is_active) VALUES (?,?,?,1)",
            [$u[0],$u[1],password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        $userIds[] = (int)(rows("SELECT id FROM users WHERE email=?",[$u[1]])[0]['id'] ?? 0);
    }
    foreach ($data as $slug => $items) foreach ($items as $d) {
        $brandName = trim($d['brand'] ?? 'Generic');
        $brandSlug = 'brand-'.strtolower(preg_replace('/[^a-z0-9]+/','-', $brandName));
        $q("INSERT INTO brands (name,slug,is_active) VALUES (?,?,1) ON DUPLICATE KEY UPDATE name=VALUES(name),is_active=1",[$brandName,$brandSlug]);
    }
    $brands = [];
    foreach (rows("SELECT id,name FROM brands WHERE slug LIKE 'brand-%'") as $b) $brands[$b['name']] = (int)$b['id'];

    foreach (rows('SELECT id,slug FROM categories WHERE is_active=1') as $c) {
        foreach ($data[$c['slug']] ?? [] as $i => $d) {
            $k = $i + 1; $sku = 'DEMO-'.$c['id'].'-'.$k;
            $brandId = $brands[$d['brand'] ?? 'Generic'] ?? null;
            $condition = $d['condition'] ?? ($c['slug']==='refurbished-computers' ? 'refurbished' : 'new');
            $q('INSERT INTO products (category_id,brand_id,name,slug,sku,description,mrp,selling_price,warranty,item_condition,status,is_bestseller) VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE brand_id=VALUES(brand_id),name=VALUES(name),description=VALUES(description),mrp=VALUES(mrp),selling_price=VALUES(selling_price),item_condition=VALUES(item_condition)',
              [$c['id'],$brandId,$d['name'],strtolower($sku),$sku,$d['description'],round($d['price']*1.2),$d['price'],'1 year (demo)',$condition,'active',$k<=2 && $c['id']%3===0 ? 1 : 0]);
            $id = (int)(rows('SELECT id FROM products WHERE sku=?',[$sku])[0]['id'] ?? 0);
            $q('INSERT INTO inventory (product_id,quantity) VALUES (?,10) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)',[$id]);
            foreach (['product_images','product_attributes'] as $t) $q("DELETE FROM $t WHERE product_id=?",[$id]);
            $q('INSERT INTO product_images (product_id,path,alt_text,sort_order) VALUES (?,?,?,0)',[$id,$d['image'],$d['name']]);
            $image2 = preg_replace('/\.webp$/','-2.webp',$d['image']);
            if (is_file(ROOT.'/public/'.$image2)) $q('INSERT INTO product_images (product_id,path,alt_text,sort_order) VALUES (?,?,?,1)',[$id,$image2,$d['name'].' alternate gallery image']);
            $o=0; foreach ($d['specs'] as $key=>$val) $q('INSERT INTO product_attributes (product_id,name,value,sort_order) VALUES (?,?,?,?)',[$id,$key,$val,$o++]);

            // Clearly labelled sample feedback so the preview never presents invented reviews as verified purchases.
            $reviewTexts = [
                'Good presentation and useful product details for comparing options.',
                'The listing is easy to understand. Please confirm exact stock and warranty before ordering.',
                'Nice demo catalogue experience with clear specifications.',
                'Product information is organised well and the images help with browsing.',
                'A useful sample listing. Final model and price should be confirmed with the seller.'
            ];
            for ($r=0;$r<3;$r++) {
                $uid = $userIds[($id+$r)%count($userIds)];
                if ($uid) $q('INSERT IGNORE INTO product_reviews (product_id,user_id,rating,body,is_approved) VALUES (?,?,?,?,1)',
                    [$id,$uid,[5,4,5][($id+$r)%3],$reviewTexts[($id+$r)%count($reviewTexts)]]);
            }
            $n++;
        }
    }
    return "Demo products ready: $n; brand filters and sample review ratings refreshed.";
}

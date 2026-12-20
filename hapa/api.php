<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$input = requestData();

try {
    switch ($action) {
        case 'bootstrap':
            $isAdmin = !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
            $users = $isAdmin ? $pdo->query("SELECT id,name,phone,email,address,role,created_at FROM users ORDER BY id DESC")->fetchAll() : [];
            jsonResponse([
                'ok' => true,
                'session_user' => $_SESSION['user'] ?? null,
                'products' => $pdo->query('SELECT * FROM products ORDER BY id ASC')->fetchAll(),
                'promotions' => $pdo->query('SELECT * FROM promotions ORDER BY id ASC')->fetchAll(),
                'reviews' => $pdo->query('SELECT * FROM reviews ORDER BY id DESC')->fetchAll(),
                'orders' => $isAdmin ? $pdo->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll() : (!empty($_SESSION['user']) ? (function() use ($pdo) { $q=$pdo->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC'); $q->execute([$_SESSION['user']['id']]); return $q->fetchAll(); })() : []),
                'order_items' => $isAdmin ? $pdo->query('SELECT * FROM order_items ORDER BY id ASC')->fetchAll() : (!empty($_SESSION['user']) ? (function() use ($pdo) { $q=$pdo->prepare('SELECT oi.* FROM order_items oi INNER JOIN orders o ON o.id=oi.order_id WHERE o.user_id=? ORDER BY oi.id ASC'); $q->execute([$_SESSION['user']['id']]); return $q->fetchAll(); })() : []),
                'stock_logs' => $isAdmin ? $pdo->query('SELECT * FROM stock_logs ORDER BY id DESC')->fetchAll() : [],
                'chat_messages' => $isAdmin ? $pdo->query('SELECT * FROM chat_messages ORDER BY id ASC')->fetchAll() : (function() use ($pdo) { $email=$_SESSION['user']['email']??'guest@hapamart.vn'; $q=$pdo->prepare('SELECT * FROM chat_messages WHERE user_email=? ORDER BY id ASC'); $q->execute([$email]); return $q->fetchAll(); })(),
                'users' => $users,
            ]);

        case 'login':
            $email = strtolower(trim((string)($input['email'] ?? '')));
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
            $stmt->execute([$email]); $user = $stmt->fetch();
            if (!$user || !password_verify((string)($input['password'] ?? ''), $user['password_hash'])) jsonResponse(['ok'=>false,'error'=>'Email hoặc mật khẩu không đúng'], 401);
            unset($user['password_hash']); $_SESSION['user'] = $user;
            jsonResponse(['ok'=>true,'user'=>$user]);

        case 'register':
            $name=trim((string)($input['name']??'')); $phone=trim((string)($input['phone']??''));
            $email=strtolower(trim((string)($input['email']??''))); $address=trim((string)($input['address']??'')); $pass=(string)($input['password']??'');
            if ($name==='' || $email==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)) jsonResponse(['ok'=>false,'error'=>'Vui lòng nhập họ tên và email hợp lệ.'],422);
            if (!isStrongPassword($pass)) jsonResponse(['ok'=>false,'error'=>'Mật khẩu cần ít nhất 8 ký tự, 1 chữ hoa và 1 ký tự đặc biệt.'],422);
            $stmt=$pdo->prepare("INSERT INTO users(name,phone,email,address,role,password_hash) VALUES(?,?,?,?,'customer',?)");
            try {$stmt->execute([$name,$phone,$email,$address,password_hash($pass,PASSWORD_DEFAULT)]);} catch(PDOException $e){if($e->getCode()==='23000') jsonResponse(['ok'=>false,'error'=>'Email đã tồn tại.'],409); throw $e;}
            $user=['id'=>(int)$pdo->lastInsertId(),'name'=>$name,'phone'=>$phone,'email'=>$email,'address'=>$address,'role'=>'customer']; $_SESSION['user']=$user;
            jsonResponse(['ok'=>true,'user'=>$user]);

        case 'logout': $_SESSION=[]; session_destroy(); jsonResponse(['ok'=>true]);

        case 'checkout':
            $items=$input['items']??[]; if(!is_array($items)||!count($items)) jsonResponse(['ok'=>false,'error'=>'Giỏ hàng trống.'],400);
            $name=trim((string)($input['customer_name']??'')); $phone=trim((string)($input['phone']??'')); $address=trim((string)($input['address']??''));
            if($name===''||$phone===''||$address==='') jsonResponse(['ok'=>false,'error'=>'Vui lòng nhập đủ họ tên, số điện thoại và địa chỉ.'],422);
            $pdo->beginTransaction();
            try {
                $subtotal=0; $resolved=[];
                foreach($items as $it){$pid=(int)($it['product_id']??0);$qty=max(1,(int)($it['qty']??1));$st=$pdo->prepare('SELECT * FROM products WHERE id=? FOR UPDATE');$st->execute([$pid]);$p=$st->fetch();if(!$p|| (int)$p['stock']<$qty) throw new RuntimeException('Sản phẩm không đủ tồn kho: '.($p['name']??'Không tìm thấy sản phẩm'));$subtotal+=(int)$p['price']*$qty;$resolved[]=['p'=>$p,'qty'=>$qty];}
                $promoCode=strtoupper(trim((string)($input['promo_code']??'')));$discount=0;$applied=null;
                if($promoCode!==''){$st=$pdo->prepare('SELECT * FROM promotions WHERE code=? AND active=1 LIMIT 1');$st->execute([$promoCode]);$promo=$st->fetch();if($promo&&(int)$subtotal>=(int)$promo['min_order']){$discount=$promo['type']==='percent'?(int)round($subtotal*(int)$promo['value']/100):(int)$promo['value'];$discount=min($discount,$subtotal);$applied=$promo['code'];}}
                $shipping=$subtotal>=250000?0:15000;if($applied==='FREESHIP')$shipping=max(0,$shipping-15000);$total=max(0,$subtotal-$discount+$shipping);
                $code='HM'.date('ymd').random_int(1000,9999);
                $st=$pdo->prepare("INSERT INTO orders(code,user_id,customer_name,phone,customer_email,address,payment_method,promo_code,subtotal,discount,shipping_fee,total,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'pending')");
                $st->execute([$code,$_SESSION['user']['id']??null,$name,$phone,trim((string)($input['customer_email']??($_SESSION['user']['email']??''))),$address,($input['payment_method']??'COD')==='QR'?'QR':'COD',$applied,$subtotal,$discount,$shipping,$total]);$orderId=(int)$pdo->lastInsertId();
                $ins=$pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,price,qty) VALUES(?,?,?,?,?)');$upd=$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?');$log=$pdo->prepare('INSERT INTO stock_logs(product_id,change_qty,reason) VALUES(?,?,?)');
                foreach($resolved as $r){$p=$r['p'];$q=$r['qty'];$ins->execute([$orderId,$p['id'],$p['name'],$p['price'],$q]);$upd->execute([$q,$p['id']]);$log->execute([$p['id'],-$q,"Xuất kho đơn $code"]);}
                $pdo->commit();jsonResponse(['ok'=>true,'code'=>$code,'total'=>$total]);
            } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

        case 'add_review':
            $pid=(int)($input['product_id']??0);$comment=trim((string)($input['comment']??''));$rating=max(1,min(5,(int)($input['rating']??5)));
            if($comment==='')jsonResponse(['ok'=>false,'error'=>'Vui lòng nhập nội dung đánh giá.'],422);
            $st=$pdo->prepare('INSERT INTO reviews(product_id,user_id,user_name,rating,comment) VALUES(?,?,?,?,?)');$st->execute([$pid,$_SESSION['user']['id']??null,$_SESSION['user']['name']??'Khách vãng lai',$rating,$comment]);jsonResponse(['ok'=>true]);

        case 'chat':
            $email=$_SESSION['user']['email']??'guest@hapamart.vn';$msg=trim((string)($input['message']??''));if($msg==='')jsonResponse(['ok'=>false,'error'=>'Tin nhắn trống.'],422);
            $ins=$pdo->prepare('INSERT INTO chat_messages(user_email,sender,message) VALUES(?,?,?)');$ins->execute([$email,'customer',$msg]);$lower=mb_strtolower($msg,'UTF-8');$reply='Cảm ơn bạn đã nhắn tin. Nhân viên HAPA MART sẽ phản hồi sớm nhất.';
            if(str_contains($lower,'giờ')||str_contains($lower,'mở cửa'))$reply='HAPA MART mở cửa từ 07:00 đến 22:00 mỗi ngày.';elseif(str_contains($lower,'mã')||str_contains($lower,'giảm'))$reply='Bạn có thể dùng mã HAPA10, GIAM30K hoặc FREESHIP.';elseif(str_contains($lower,'ship')||str_contains($lower,'giao'))$reply='Phí giao 15.000đ, miễn phí đơn từ 250.000đ.';
            $ins->execute([$email,'bot',$reply]);jsonResponse(['ok'=>true]);

        case 'admin_save_product':
            requireAdmin();$id=(int)($input['id']??0);$name=trim((string)($input['name']??''));$category=trim((string)($input['category']??'Rau củ'));$price=max(0,(int)($input['price']??0));$stock=max(0,(int)($input['stock']??0));$image=trim((string)($input['image']??''));$desc=trim((string)($input['description']??''));if($name==='')jsonResponse(['ok'=>false,'error'=>'Tên sản phẩm không được để trống.'],422);
            if($id){$st=$pdo->prepare('SELECT stock FROM products WHERE id=?');$st->execute([$id]);$old=$st->fetchColumn();if($old===false)jsonResponse(['ok'=>false,'error'=>'Không tìm thấy sản phẩm.'],404);$pdo->prepare('UPDATE products SET name=?,category=?,price=?,stock=?,image=?,description=? WHERE id=?')->execute([$name,$category,$price,$stock,$image,$desc,$id]);$diff=$stock-(int)$old;if($diff)$pdo->prepare('INSERT INTO stock_logs(product_id,change_qty,reason) VALUES(?,?,?)')->execute([$id,$diff,'Điều chỉnh kho bởi Admin']);}
            else{$pdo->prepare('INSERT INTO products(name,category,price,stock,image,description) VALUES(?,?,?,?,?,?)')->execute([$name,$category,$price,$stock,$image,$desc]);$new=(int)$pdo->lastInsertId();if($stock)$pdo->prepare('INSERT INTO stock_logs(product_id,change_qty,reason) VALUES(?,?,?)')->execute([$new,$stock,'Nhập kho sản phẩm mới']);}jsonResponse(['ok'=>true]);

        case 'admin_delete_product': requireAdmin();$pdo->prepare('DELETE FROM products WHERE id=?')->execute([(int)($input['id']??0)]);jsonResponse(['ok'=>true]);
        case 'admin_import_stock': requireAdmin();$id=(int)($input['id']??0);$qty=max(1,(int)($input['qty']??0));$pdo->beginTransaction();$st=$pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');$st->execute([$qty,$id]);if(!$st->rowCount())throw new RuntimeException('Không tìm thấy sản phẩm.');$pdo->prepare('INSERT INTO stock_logs(product_id,change_qty,reason) VALUES(?,?,?)')->execute([$id,$qty,'Nhập thêm hàng bởi Admin']);$pdo->commit();jsonResponse(['ok'=>true]);
        case 'admin_order_status': requireAdmin();$status=(string)($input['status']??'pending');if(!in_array($status,['pending','confirmed','shipping','completed','cancelled'],true))jsonResponse(['ok'=>false,'error'=>'Trạng thái không hợp lệ.'],422);$pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$status,(int)($input['id']??0)]);jsonResponse(['ok'=>true]);
        case 'admin_toggle_promo': requireAdmin();$pdo->prepare('UPDATE promotions SET active=IF(active=1,0,1) WHERE id=?')->execute([(int)($input['id']??0)]);jsonResponse(['ok'=>true]);
        case 'admin_add_promo': requireAdmin();$code=strtoupper(trim((string)($input['code']??'')));$title=trim((string)($input['title']??''));$type=($input['type']??'fixed')==='percent'?'percent':'fixed';$value=max(0,(int)($input['value']??0));$min=max(0,(int)($input['min_order']??50000));if($code===''||$title===''||$value<=0)jsonResponse(['ok'=>false,'error'=>'Vui lòng nhập đủ thông tin mã giảm giá.'],422);$pdo->prepare('INSERT INTO promotions(code,title,type,value,min_order,description,active) VALUES(?,?,?,?,?,?,1)')->execute([$code,$title,$type,$value,$min,$title]);jsonResponse(['ok'=>true]);
        case 'admin_reply_chat': requireAdmin();$email=trim((string)($input['user_email']??''));$msg=trim((string)($input['message']??''));if($email===''||$msg==='')jsonResponse(['ok'=>false,'error'=>'Thiếu email hoặc nội dung.'],422);$pdo->prepare("INSERT INTO chat_messages(user_email,sender,message) VALUES(?,'admin',?)")->execute([$email,$msg]);jsonResponse(['ok'=>true]);
        case 'admin_save_user': requireAdmin();$id=(int)($input['id']??0);$name=trim((string)($input['name']??''));$phone=trim((string)($input['phone']??''));$email=strtolower(trim((string)($input['email']??'')));$address=trim((string)($input['address']??''));$role=($input['role']??'customer')==='admin'?'admin':'customer';$pass=(string)($input['password']??'');if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL))jsonResponse(['ok'=>false,'error'=>'Tên hoặc email không hợp lệ.'],422);if($pass!==''&&!isStrongPassword($pass))jsonResponse(['ok'=>false,'error'=>'Mật khẩu cần ít nhất 8 ký tự, 1 chữ hoa và 1 ký tự đặc biệt.'],422);if($id){$sql='UPDATE users SET name=?,phone=?,email=?,address=?,role=?';$args=[$name,$phone,$email,$address,$role];if($pass!==''){$sql.=',password_hash=?';$args[]=password_hash($pass,PASSWORD_DEFAULT);}$sql.=' WHERE id=?';$args[]=$id;$pdo->prepare($sql)->execute($args);}else{if($pass==='')jsonResponse(['ok'=>false,'error'=>'Cần nhập mật khẩu cho tài khoản mới.'],422);$pdo->prepare('INSERT INTO users(name,phone,email,address,role,password_hash) VALUES(?,?,?,?,?,?)')->execute([$name,$phone,$email,$address,$role,password_hash($pass,PASSWORD_DEFAULT)]);}jsonResponse(['ok'=>true]);
        case 'admin_delete_user': requireAdmin();$id=(int)($input['id']??0);if($id===(int)$_SESSION['user']['id'])jsonResponse(['ok'=>false,'error'=>'Không thể tự xóa tài khoản đang đăng nhập.'],422);$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);jsonResponse(['ok'=>true]);
        case 'admin_update_review': requireAdmin();$pdo->prepare('UPDATE reviews SET user_name=?,rating=?,comment=? WHERE id=?')->execute([trim((string)($input['user_name']??'')),max(1,min(5,(int)($input['rating']??5))),trim((string)($input['comment']??'')),(int)($input['id']??0)]);jsonResponse(['ok'=>true]);
        case 'admin_delete_review': requireAdmin();$pdo->prepare('DELETE FROM reviews WHERE id=?')->execute([(int)($input['id']??0)]);jsonResponse(['ok'=>true]);
        case 'admin_reset_db': requireAdmin();jsonResponse(['ok'=>false,'error'=>'Chức năng khôi phục dữ liệu mẫu đã bị tắt để tránh xóa nhầm dữ liệu MySQL.'],403);
        default: jsonResponse(['ok'=>false,'error'=>'Action không hợp lệ: '.$action],400);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $msg = $e instanceof PDOException && $e->getCode()==='23000' ? 'Dữ liệu bị trùng hoặc đang được tham chiếu.' : $e->getMessage();
    jsonResponse(['ok'=>false,'error'=>$msg],400);
}

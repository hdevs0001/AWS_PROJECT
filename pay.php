<?php
require __DIR__.'/config.php';
$o=q("SELECT * FROM orders WHERE id=? AND user_id=? AND payment_method='Online' AND order_status<>'Cancelled'",[(int)($_GET['order'] ?? 0),$_SESSION['uid'] ?? 0])->fetch();
if (!$o || !RAZORPAY_KEY_SECRET) go('index.php');
$pay=q('SELECT * FROM payments WHERE order_id=?',[$o['id']])->fetch(); $msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $pid=post('razorpay_payment_id');
    if (hash_equals(hash_hmac('sha256',$pay['transaction_id'].'|'.$pid,RAZORPAY_KEY_SECRET),post('razorpay_signature'))) {
        q("UPDATE orders SET payment_status='Paid' WHERE id=?",[$o['id']]); q("UPDATE payments SET payment_status='Paid' WHERE order_id=?",[$o['id']]); $o['payment_status']='Paid';
    } else $msg='Payment could not be verified.';
}
if ($o['payment_status']!=='Paid' && !$pay['transaction_id']) {
    $c=curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_USERPWD=>RAZORPAY_KEY_ID.':'.RAZORPAY_KEY_SECRET,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['amount'=>(int)round($o['total_amount']*100),'currency'=>'INR','receipt'=>$o['order_number']])]);
    $pay['transaction_id']=json_decode((string)curl_exec($c),true)['id'] ?? null;
    if ($pay['transaction_id']) q('UPDATE payments SET transaction_id=? WHERE order_id=?',[$pay['transaction_id'],$o['id']]); else $msg='Payment service unavailable. Reload to retry.';
}
head_html('Payment'); echo '<h1>Order '.e($o['order_number']).'</h1><p class="note">'.e($msg).'</p>';
if ($o['payment_status']==='Paid') echo '<p>Payment received. Thank you.</p>';
elseif ($pay['transaction_id']) echo '<p>Amount due: '.money($o['total_amount']).'</p><form method="post">'.field().'<script src="https://checkout.razorpay.com/v1/checkout.js" data-key="'.e(RAZORPAY_KEY_ID).'" data-order_id="'.e($pay['transaction_id']).'" data-name="CloudMart"></script></form>';
foot_html();

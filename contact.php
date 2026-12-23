<?php
require __DIR__.'/config.php'; $msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $m=post('email');
    if (!filter_var($m,FILTER_VALIDATE_EMAIL) || strlen($m)>190) $msg='Enter a valid email.';
    elseif (!allow('form')) $msg='Too many submissions. Try later.';
    elseif (isset($_POST['newsletter'])) { q('INSERT IGNORE INTO newsletter_subscribers(email) VALUES(?)',[$m]); $msg='You are subscribed.'; }
    else {
        $v=[post('name'),$m,post('phone'),post('subject'),post('message')];
        if (!$v[0] || !$v[3] || !$v[4] || strlen($v[0])>100 || strlen($v[2])>20 || strlen($v[3])>150 || strlen($v[4])>5000) $msg='Fill name, subject and message.';
        else { q('INSERT INTO contact_messages(name,email,phone,subject,message) VALUES(?,?,?,?,?)',$v); $msg='Message sent.'; }
    }
}
head_html('Contact'); echo '<h1>Contact us</h1><p>Email: support@cloudmart.example<br>Phone and address: add yours here</p><p class="note">'.e($msg).'</p><form class="stack" method="post">'.field().'<input name="name" placeholder="Name" required><input name="email" type="email" placeholder="Email" required><input name="phone" placeholder="Phone"><input name="subject" placeholder="Subject" required><textarea name="message" rows="5" placeholder="Message" required></textarea><button>Send message</button></form><h2>Newsletter</h2><form method="post">'.field().'<input type="email" name="email" placeholder="Email" required><button name="newsletter" value="1">Subscribe</button></form>';
foot_html();

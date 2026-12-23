<?php
require __DIR__.'/_auth.php';
if (isset($_POST['read'])) { q("UPDATE contact_messages SET status='read' WHERE id=?",[(int)post('id')]); go('enquiries.php'); }
if (isset($_POST['delete'])) { q('DELETE FROM contact_messages WHERE id=?',[(int)post('id')]); go('enquiries.php'); }
top('Enquiries');
foreach (q('SELECT * FROM contact_messages ORDER BY id DESC') as $m) echo '<details class="row"><summary>'.e($m['subject']).' from '.e($m['name']).' ('.e($m['status']).')</summary><p>'.e($m['email']).' '.e($m['phone']).'</p><p>'.nl2br(e($m['message'])).'</p>'.btn('read','Mark as read',$m['id']).btn('delete','Delete',$m['id']).'</details>';

<?php
require __DIR__.'/_auth.php';
if (isset($_POST['read'])) { q("UPDATE contact_messages SET status='read' WHERE id=?",[(int)post('id')]); go('enquiries.php'); }
if (isset($_POST['delete'])) { q('DELETE FROM contact_messages WHERE id=?',[(int)post('id')]); go('enquiries.php'); }
top('Enquiries'); $rows=q('SELECT * FROM contact_messages ORDER BY id DESC')->fetchAll();
echo '<div class="admin-panel admin-table-panel"><div class="admin-table-wrap"><table class="admin-table admin-data-table"><thead><tr><th>Customer</th><th>Subject</th><th>Message</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
if(!$rows) echo '<tr><td colspan="6" class="admin-empty-cell">No customer enquiries yet.</td></tr>';
foreach($rows as $m) {
 echo '<tr><td><b>'.e($m['name']).'</b><small class="admin-cell-sub">'.e($m['email']).'</small><small class="admin-cell-sub">'.e($m['phone']??'').'</small></td><td>'.e($m['subject']).'</td><td class="admin-message-cell"><details><summary>Read message</summary><p>'.nl2br(e($m['message'])).'</p></details></td><td>'.e(date('d M Y',strtotime($m['created_at']))).'</td><td><span class="admin-status">'.e(ucfirst($m['status'])).'</span></td><td><div class="admin-inline-actions">'.btn('read','Mark read',(int)$m['id']).btn('delete','Delete',(int)$m['id']).'</div></td></tr>';
}
echo '</tbody></table></div></div>';

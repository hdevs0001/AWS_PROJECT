<?php
require __DIR__.'/_auth.php';
if(isset($_GET['export']) && $_GET['export']==='csv'){
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="cloudmart-newsletter-subscribers.csv"');
    $out=fopen('php://output','w');
    fputcsv($out,['Email','Status','Subscribed at']);
    foreach(q('SELECT email,status,created_at FROM newsletter_subscribers ORDER BY id DESC') as $s) fputcsv($out,[$s['email'],$s['status']?'Active':'Unsubscribed',$s['created_at']]);
    fclose($out); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $id=(int)post('id');
    if(isset($_POST['toggle'])) q('UPDATE newsletter_subscribers SET status=1-status WHERE id=?',[$id]);
    if(isset($_POST['delete'])) q('DELETE FROM newsletter_subscribers WHERE id=?',[$id]);
    go('newsletter.php');
}
top('Newsletter subscribers');
echo '<div class="admin-panel-heading"><p class="admin-panel-note">Manage mailing list consent and export the current list.</p><a class="admin-export-link" href="?export=csv">↓ Export CSV</a></div>';
$like=search();
$rows=q('SELECT * FROM newsletter_subscribers WHERE email LIKE ? ORDER BY id DESC',[$like])->fetchAll();
echo '<div class="admin-panel admin-table-panel"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Email</th><th>Status</th><th>Subscribed</th><th>Actions</th></tr></thead><tbody>';
if(!$rows) echo '<tr><td colspan="4">No subscribers found.</td></tr>';
foreach($rows as $s) echo '<tr><td><b>'.e($s['email']).'</b></td><td><span class="admin-status">'.($s['status']?'Active':'Unsubscribed').'</span></td><td>'.e(date('d M Y',strtotime($s['created_at']))).'</td><td><div class="admin-inline-actions">'.btn('toggle',$s['status']?'Unsubscribe':'Activate',(int)$s['id']).btn('delete','Delete',(int)$s['id']).'</div></td></tr>';
echo '</tbody></table></div></div>';

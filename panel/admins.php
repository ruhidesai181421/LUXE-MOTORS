<?php
/* Admin — Admin team: add, edit and remove the people who can use this panel. */
$mode = $_GET['mode'] ?? '';
$listUrl = admin_url(['tab' => 'admins']);
$me = current_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($form === 'admin_save'){
        $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $pass = (string)($_POST['password'] ?? '');
        if (strlen($name) < 2) $errors[] = 'Please enter the name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        elseif (db_value("SELECT COUNT(*) FROM admins WHERE email = ? AND id <> ?", 'si', [$email, $id]) > 0) $errors[] = 'This email is already used by another admin.';
        if (!$id && strlen($pass) < 6) $errors[] = 'A new admin needs a password of at least 6 characters.';
        if ($id && $pass !== '' && strlen($pass) < 6) $errors[] = 'A new password must be at least 6 characters (or leave it empty).';
        if (!$errors){
            if ($id){
                db_exec("UPDATE admins SET name = ?, email = ? WHERE id = ?", 'ssi', [$name, $email, $id]);
                if ($pass !== '') db_exec("UPDATE admins SET password = ? WHERE id = ?", 'si', [password_hash($pass, PASSWORD_DEFAULT), $id]);
                log_activity('Updated admin account of ' . $name);
            } else {
                db_exec("INSERT INTO admins (name, email, password) VALUES (?, ?, ?)", 'sss', [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                log_activity('Added new admin account for ' . $name);
            }
            flash_set('admin', 'Admin account saved.');
            go($listUrl);
        }
        $mode = $id ? 'edit' : 'new';
        $_GET['id'] = $id;
    }

    if ($form === 'admin_delete'){
        $a = db_row("SELECT * FROM admins WHERE id = ?", 'i', [$id]);
        if (!$a) go($listUrl);
        if ((int)$a['id'] === (int)$me['id']) flash_set('admin_err', 'You cannot delete the account you are signed in with.');
        elseif ((int)db_value("SELECT COUNT(*) FROM admins") <= 1) flash_set('admin_err', 'There must be at least one admin.');
        else { db_exec("DELETE FROM admins WHERE id = ?", 'i', [$id]); log_activity('Deleted admin account of ' . $a['name']); flash_set('admin', 'Admin account deleted.'); }
        go($listUrl);
    }
}

if (isset($_GET['delete'])){
    $a = db_row("SELECT * FROM admins WHERE id = ?", 'i', [(int)$_GET['delete']]);
    if ($a){ confirm_box('Delete this admin?', '<b>' . e($a['name']) . '</b> (' . e($a['email']) . ') will no longer be able to sign in.', 'admin_delete', $a['id'], $listUrl); return; }
}

if ($mode === 'new' || $mode === 'edit'){
    $aid = (int)($_GET['id'] ?? 0);
    $a = $mode === 'edit' ? db_row("SELECT * FROM admins WHERE id = ?", 'i', [$aid]) : null;
    if ($mode === 'edit' && !$a){ echo '<div class="empty"><p>Admin not found.</p></div>'; return; }
    if ($errors) $a = ['name' => $_POST['name'] ?? '', 'email' => $_POST['email'] ?? ''];
    ?>
    <div class="adm-bar"><h2 class="h3"><?php echo $mode === 'edit' ? 'Edit <em class="it">admin</em>' : 'Add an <em class="it">admin</em>'; ?></h2><a class="link-arrow" href="<?php echo e($listUrl); ?>">← Back</a></div>
    <?php if ($errors): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form class="panel adm-form" method="post" action="<?php echo e(admin_url(['tab' => 'admins', 'mode' => $mode, 'id' => $aid])); ?>"><?php echo csrf_field(); ?>
      <input type="hidden" name="form" value="admin_save"><input type="hidden" name="id" value="<?php echo $mode === 'edit' ? $aid : 0; ?>">
      <div class="field"><label for="ad-name">Full name</label><input id="ad-name" name="name" required maxlength="80" value="<?php echo e($a['name'] ?? ''); ?>"></div>
      <div class="field"><label for="ad-email">Email (used to sign in)</label><input id="ad-email" name="email" type="email" required maxlength="120" value="<?php echo e($a['email'] ?? ''); ?>"></div>
      <div class="field"><label for="ad-pass"><?php echo $mode === 'edit' ? 'New password <span class="hint">(leave empty to keep the current one)</span>' : 'Password'; ?></label><input id="ad-pass" name="password" type="text" maxlength="60" autocomplete="off" <?php echo $mode === 'new' ? 'required minlength="6"' : ''; ?>></div>
      <div class="wide"><button class="btn" type="submit">Save admin <?php echo ico('arrow'); ?></button></div>
    </form>
    <?php
    return;
}

$admins = db_all("SELECT * FROM admins ORDER BY id");
?>
<div class="adm-bar"><p class="small"><?php echo count($admins); ?> admin<?php echo count($admins) === 1 ? '' : 's'; ?> can sign in</p><a class="btn btn--sm" href="<?php echo e(admin_url(['tab' => 'admins', 'mode' => 'new'])); ?>">+ Add an admin</a></div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Name</th><th>Email</th><th>Added</th><th class="tr">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($admins as $a): ?>
  <tr>
    <td><b><?php echo e($a['name']); ?></b><?php echo (int)$a['id'] === (int)$me['id'] ? ' <span class="badge badge--b">You</span>' : ''; ?></td>
    <td><?php echo e($a['email']); ?></td>
    <td class="small"><?php echo e(fmt_date($a['created_at'])); ?></td>
    <td class="tr nowrap">
      <a class="tact" href="<?php echo e(admin_url(['tab' => 'admins', 'mode' => 'edit', 'id' => $a['id']])); ?>">Edit</a>
      <?php if ((int)$a['id'] !== (int)$me['id']): ?><a class="tact tact--danger" href="<?php echo e(admin_url(['tab' => 'admins', 'delete' => $a['id']])); ?>">Delete</a><?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>

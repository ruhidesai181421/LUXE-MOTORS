<?php
/* Admin — Website Content: change the texts of the home page and the footer.
   Leave a box empty to use the original text. Values are saved in the `settings` table. */
$defaults = site_defaults();
$tableOk = db_row("SELECT 1 AS ok FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'settings'") !== null;
$errors = [];

if ($tableOk && ($_POST['form'] ?? '') === 'content_save'){
    $new = [];
    foreach ($defaults as $key => $d){
        $v = trim((string)($_POST['f_' . $key] ?? ''));
        $max = $d[3] === 'text' ? 600 : 200;
        if (strlen($v) > $max) $errors[] = $d[1] . ' is too long (maximum ' . $max . ' characters).';
        if ($d[3] === 'url' && $v !== '' && !preg_match('~^https?://[^\s]+$~i', $v)) $errors[] = $d[1] . ' must start with http:// or https://';
        $new[$key] = $v;
    }
    if (!$errors){
        foreach ($new as $key => $v){
            db_exec("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)", 'ss', [$key, $v]);
        }
        log_activity('Updated the website content');
        flash_set('admin', 'The website content was saved. Open the website to see the changes.');
        go(admin_url(['tab' => 'content']));
    }
}
$groups = [];
foreach ($defaults as $key => $d) $groups[$d[0]][$key] = $d;
$saved = $tableOk ? $SETTINGS : [];
if ($errors) foreach ($defaults as $key => $d) $saved[$key] = (string)($_POST['f_' . $key] ?? '');
?>
<?php if (!$tableOk): ?>
  <div class="form-err">The <b>settings</b> table does not exist yet. Import <b>database/upgrade.sql</b> in phpMyAdmin (it is safe and removes nothing), then reload this page.</div>
<?php else: ?>
<div class="panel">
  <h3 class="h3">Change the <em class="it">website texts</em></h3>
  <p class="small mt-s">These texts appear on the home page and in the footer on every page. In titles, type <b>|</b> for a new line and <b>*word*</b> for an italic word. <b>{cars}</b> shows the number of cars. An empty box uses the original text.</p>
</div>
<?php if ($errors): ?><div class="form-err mt-m"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
<form method="post" action="<?php echo e(admin_url(['tab' => 'content'])); ?>"><?php echo csrf_field(); ?>
  <input type="hidden" name="form" value="content_save">
  <?php foreach ($groups as $gname => $items): ?>
  <section class="panel adm-form adm-block">
    <h4 class="adm-form__h"><?php echo e($gname); ?></h4>
    <?php foreach ($items as $key => $d): $val = $saved[$key] ?? ''; ?>
      <div class="field<?php echo $d[3] === 'text' ? ' wide' : ''; ?>">
        <label for="f-<?php echo e($key); ?>"><?php echo e($d[1]); ?></label>
        <?php if ($d[3] === 'text'): ?>
          <textarea id="f-<?php echo e($key); ?>" name="f_<?php echo e($key); ?>" maxlength="600" placeholder="<?php echo e($d[2]); ?>"><?php echo e($val); ?></textarea>
        <?php else: ?>
          <input id="f-<?php echo e($key); ?>" name="f_<?php echo e($key); ?>" maxlength="200" value="<?php echo e($val); ?>" placeholder="<?php echo e($d[2]); ?>">
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>
  <div class="adm-quick"><button class="btn" type="submit">Save website content <?php echo ico('arrow'); ?></button></div>
</form>
<?php endif; ?>

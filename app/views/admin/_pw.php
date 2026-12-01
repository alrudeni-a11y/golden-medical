<?php /* حقل كلمة مرور مع زر إظهار/إخفاء: $pwName, $pwLabel, $pwAuto, $pwReq */ $pwId = 'pw_' . $pwName . '_' . ($GLOBALS['pwc'] = ($GLOBALS['pwc'] ?? 0) + 1); ?>
<div class="row"><label class="l" for="<?= $pwId ?>"><?= e($pwLabel) ?></label>
  <div class="pw"><input class="ctl" type="password" id="<?= $pwId ?>" name="<?= e($pwName) ?>" autocomplete="<?= e($pwAuto ?? 'new-password') ?>"<?= !empty($pwReq) ? ' required' : '' ?>>
  <button type="button" class="pw-eye" onclick="const i=this.previousElementSibling;i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'إظهار':'إخفاء'">إظهار</button></div>
</div>

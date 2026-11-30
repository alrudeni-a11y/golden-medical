<div class="top"><h1>حجز جديد (هاتفي / حضوري)</h1></div>
<div class="panel">
<form method="post" class="form"><?= csrf_field() ?>
  <div class="g2">
    <div class="row"><label class="l">الفرع</label><select class="ctl" name="branch_id"><?php foreach ($branchesAll as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
    <div class="row"><label class="l">التخصص</label><select class="ctl" name="specialty_id" id="spSel"><?php foreach ($specsAll as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="row"><label class="l">الطبيب</label><select class="ctl" name="doctor_id" id="docSel"><option value="">أي طبيب متاح</option><?php foreach ($docsAll as $d): ?><option value="<?= $d['id'] ?>" data-s="<?= (int)$d['specialty_id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
  <div class="g2">
    <div class="row"><label class="l">التاريخ *</label><input class="ctl" type="date" name="date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="row"><label class="l">الوقت *</label><input class="ctl" type="time" name="time" step="300" required></div>
  </div>
  <div class="g2">
    <div class="row"><label class="l">اسم المريض *</label><input class="ctl" name="name" required></div>
    <div class="row"><label class="l">الهاتف (8 أرقام) *</label><input class="ctl" name="phone" inputmode="numeric" maxlength="8" required></div>
  </div>
  <div class="g2">
    <div class="row"><label class="l">العمر</label><input class="ctl" name="age" type="number" min="0" max="120"></div>
    <div class="row"><label class="l">الجنس</label><select class="ctl" name="gender"><option value="M">ذكر</option><option value="F">أنثى</option></select></div>
  </div>
  <div class="row"><label class="l">نوع الزيارة</label><select class="ctl" name="visit_type"><option value="new">زيارة جديدة</option><option value="followup">متابعة</option></select></div>
  <div class="row"><label class="l">سبب الزيارة</label><textarea class="ctl" name="notes" rows="2"></textarea></div>
  <div><button class="btn pri">حفظ الحجز (مؤكد)</button></div>
</form>
</div>
<script>
const sp=document.getElementById('spSel'),ds=document.getElementById('docSel');
const sync=()=>{[...ds.options].forEach(o=>{if(o.value)o.hidden=o.dataset.s!==sp.value});if(ds.selectedOptions[0]?.hidden)ds.value=''};
sp.addEventListener('change',sync);sync();
</script>

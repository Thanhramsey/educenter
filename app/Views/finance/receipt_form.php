<?= $this->extend('layouts/app') ?><?= $this->section('content') ?>
<div class="card"><div class="card-body"><?= view('finance/_receipt_form',['receipt'=>$receipt,'students'=>$students]) ?></div></div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/app') ?><?= $this->section('content') ?>
<div class="card"><div class="card-body"><?= view('finance/_cancel_receipt',['receipt'=>$receipt]) ?></div></div>
<?= $this->endSection() ?>

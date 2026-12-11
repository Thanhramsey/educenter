<?= $this->extend('layouts/app') ?><?= $this->section('content') ?>
<div class="card"><div class="card-body"><?= view('finance/_payment_form',['package'=>$package]) ?></div></div>
<?= $this->endSection() ?>

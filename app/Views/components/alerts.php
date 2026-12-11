<?php if ($message = session()->getFlashdata('message')): ?><div class="alert alert-success" role="status"><?= esc($message) ?></div><?php endif ?>
<?php if ($error = session()->getFlashdata('error')): ?><div class="alert alert-danger" role="alert"><?= esc($error) ?></div><?php endif ?>

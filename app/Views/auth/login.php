<!doctype html><html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Đăng nhập · <?= esc($center['name']) ?></title>
<?php if (! empty($center['logo_file_id'])): ?><link rel="icon" type="image/png" href="<?= site_url('center-logo') ?>?v=<?= (int) $center['logo_file_id'] ?>"><link rel="apple-touch-icon" href="<?= site_url('center-logo') ?>?v=<?= (int) $center['logo_file_id'] ?>"><?php else: ?><link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg') ?>"><link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>"><link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>"><?php endif ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/tabler/tabler.min.css') ?>"><link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/be-vietnam-pro.css') ?>"><link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head><body class="d-flex flex-column login-page">
<main class="page page-center"><div class="container container-tight py-4">
    <div class="text-center mb-4"><span class="brand-mark mx-auto mb-3">E</span><h1 class="h2"><?= esc($center['name']) ?></h1><p class="text-secondary">Một nơi để quản lý, thêm thời gian để dạy.</p></div>
    <div class="card card-md"><div class="card-body"><h2 class="h2 text-center mb-4">Đăng nhập</h2>
        <?= $this->include('components/alerts') ?>
        <form method="post" action="<?= site_url('login') ?>"><?= csrf_field() ?>
            <div class="mb-3"><label for="username" class="form-label">Tên đăng nhập</label><input class="form-control" id="username" name="username" required maxlength="30" autocomplete="username" value="<?= esc(session()->getFlashdata('username') ?? '', 'attr') ?>" autofocus></div>
            <div class="mb-3"><label for="password" class="form-label">Mật khẩu</label><input class="form-control" type="password" id="password" name="password" required maxlength="72" autocomplete="current-password"></div>
            <button class="btn btn-primary w-100" type="submit">Đăng nhập</button>
        </form>
        <p class="text-secondary small mt-4 mb-0">Quên mật khẩu? Liên hệ chủ trung tâm để được cấp mật khẩu tạm thời.</p>
    </div></div>
    <p class="text-center text-secondary small mt-3">Tài khoản do trung tâm cấp · Không đăng ký công khai</p>
</div></main><script src="<?= base_url('assets/app.js') ?>" defer></script></body></html>

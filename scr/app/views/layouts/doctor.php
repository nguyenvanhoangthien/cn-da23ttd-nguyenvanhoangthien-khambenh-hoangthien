<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'MedBook – Bác sĩ' ?></title>
    <link rel="icon" type="image/svg+xml" href="/CN/public/images/favicon.svg">
    <link rel="stylesheet" href="/CN/style.css?v=32">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <?= $extraHead ?? '' ?>
</head>
<body>
<?php include __DIR__ . '/../../../bacsi/includes/navbar.php'; ?>
<?= $content ?>
<?php include __DIR__ . '/../../../includes/footer.php'; ?>
</body>
</html>

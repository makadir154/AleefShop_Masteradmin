<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Something went wrong</title>
    <style>body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#111827;margin:0}.box{max-width:560px;margin:10vh auto;background:#fff;border:1px solid #e5e7eb;padding:32px;border-radius:16px}.muted{color:#6b7280;font-size:14px}.btn{display:inline-block;margin-top:18px;padding:10px 14px;background:#14532d;color:#fff;text-decoration:none;border-radius:8px}</style>
</head>
<body><div class="box"><h1>We couldn't complete that request.</h1><p>Please try again. If the problem continues, contact the administrator and provide this request ID.</p><p class="muted">Request ID: <?php echo e($requestId ?? '-'); ?></p><a class="btn" href="<?php echo e(url()->previous()); ?>">Go back</a></div></body>
</html>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/errors/500.blade.php ENDPATH**/ ?>
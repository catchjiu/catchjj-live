<?php
http_response_code(404);
require_once __DIR__ . '/includes/app_paths.php';
$home = htmlspecialchars(app_path('/'), ENT_QUOTES, 'UTF-8');
$blog = htmlspecialchars(app_path('/blog'), ENT_QUOTES, 'UTF-8');
$zh = htmlspecialchars(app_path('/index-zh'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page not found | Catch Jiu Jitsu</title>
    <meta name="robots" content="noindex">
    <link rel="canonical" href="https://catchjj.com/404">
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="stylesheet" href="/css/catchjj.css">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #08080a; color: #cbd5e1; font-family: Inter, system-ui, sans-serif; padding: 2rem; }
        .box { max-width: 32rem; text-align: center; }
        h1 { color: #fff; font-size: 1.75rem; margin: 0 0 0.75rem; }
        p { margin: 0 0 1.5rem; line-height: 1.6; }
        a { color: #a78bfa; }
        .links { display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Page not found</h1>
        <p>That address is not a page on Catch Jiu Jitsu. Try the homepage, the Chinese site, or the blog.</p>
        <p class="links">
            <a href="<?php echo $home; ?>">Home</a>
            <a href="<?php echo $zh; ?>">中文</a>
            <a href="<?php echo $blog; ?>">Blog</a>
        </p>
    </div>
</body>
</html>

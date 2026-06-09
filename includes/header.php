<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'IT Helpdesk System'; ?></title>
    
    <!-- Common CSS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <!-- Page Specific CSS -->
    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body class="bg-light">
<div id="wrapper">
    <?php include 'sidebar.php'; ?>
    <div class="main-content" id="content">
        <div class="d-print-none">
            <?php include 'navbar.php'; ?>
        </div>
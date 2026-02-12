<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to list files in a directory
function listFiles($dir) {
    $result = [];
    $files = scandir($dir);
    
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $path = $dir . '/' . $file;
            $result[] = [
                'name' => $file,
                'path' => $path,
                'is_dir' => is_dir($path),
                'size' => filesize($path),
                'url' => str_replace('C:/xampp/htdocs', 'http://localhost', $path)
            ];
        }
    }
    
    return $result;
}

// Check uploads directory
$uploadsDir = 'C:/xampp/htdocs/web-rental/uploads';
$uploadsFiles = listFiles($uploadsDir);

// Check cars directory
$carsDir = 'C:/xampp/htdocs/web-rental/uploads/cars';
$carsFiles = is_dir($carsDir) ? listFiles($carsDir) : [];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Image Debugger</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .directory { margin-bottom: 30px; }
        .file { margin: 5px 0; padding: 5px; background: #f5f5f5; }
        .file img { max-width: 200px; max-height: 150px; }
    </style>
</head>
<body>
    <h1>Image Debugger</h1>
    
    <div class="directory">
        <h2>Uploads Directory (<?php echo $uploadsDir; ?>)</h2>
        <?php if (empty($uploadsFiles)): ?>
            <p>No files found in uploads directory.</p>
        <?php else: ?>
            <?php foreach ($uploadsFiles as $file): ?>
                <div class="file">
                    <?php if (!$file['is_dir']): ?>
                        <div><strong>File:</strong> <?php echo $file['name']; ?> (<?php echo $file['size']; ?> bytes)</div>
                        <div><strong>URL:</strong> <a href="<?php echo $file['url']; ?>" target="_blank"><?php echo $file['url']; ?></a></div>
                        <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $file['name'])): ?>
                            <img src="<?php echo $file['url']; ?>" alt="<?php echo $file['name']; ?>">
                        <?php endif; ?>
                    <?php else: ?>
                        <div><strong>Directory:</strong> <?php echo $file['name']; ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="directory">
        <h2>Cars Directory (<?php echo $carsDir; ?>)</h2>
        <?php if (empty($carsFiles)): ?>
            <p>No files found in cars directory.</p>
        <?php else: ?>
            <?php foreach ($carsFiles as $file): ?>
                <div class="file">
                    <div><strong>File:</strong> <?php echo $file['name']; ?> (<?php echo $file['size']; ?> bytes)</div>
                    <div><strong>URL:</strong> <a href="<?php echo $file['url']; ?>" target="_blank"><?php echo $file['url']; ?></a></div>
                    <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $file['name'])): ?>
                        <img src="<?php echo $file['url']; ?>" alt="<?php echo $file['name']; ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>

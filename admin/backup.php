<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
require_once __DIR__ . '/../config/database.php';

// Get database connection
$pdo = getDBConnection();
$dbName = DB_NAME;

// Create SQL dump
function createSQLDump(PDO $pdo, string $dbName): string {
    $output = "-- Database Backup for {$dbName}\n";
    $output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $output .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $output .= "SET time_zone = \"+00:00\";\n\n";
    
    // Get all tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        $output .= "\n-- Table structure for `{$table}`\n";
        $output .= "DROP TABLE IF EXISTS `{$table}`;\n";
        
        $createTable = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
        $output .= $createTable['Create Table'] . ";\n\n";
        
        // Get table data
        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($rows) > 0) {
            $output .= "-- Dumping data for table `{$table}`\n";
            $output .= "INSERT INTO `{$table}` VALUES\n";
            
            $values = [];
            foreach ($rows as $row) {
                $rowValues = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $rowValues[] = 'NULL';
                    } else {
                        $rowValues[] = $pdo->quote($value);
                    }
                }
                $values[] = '(' . implode(',', $rowValues) . ')';
            }
            $output .= implode(",\n", $values) . ";\n\n";
        }
    }
    
    return $output;
}

// Create backup
$sqlDump = createSQLDump($pdo, $dbName);
$backupFileName = 'backup_' . $dbName . '_' . date('Y-m-d_His') . '.sql';
$zipFileName = 'backup_' . $dbName . '_' . date('Y-m-d_His') . '.zip';

// Create temporary SQL file
$tempSQLFile = sys_get_temp_dir() . '/' . $backupFileName;
file_put_contents($tempSQLFile, $sqlDump);

// Create ZIP archive
if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    $tempZipFile = sys_get_temp_dir() . '/' . $zipFileName;
    
    if ($zip->open($tempZipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        $zip->addFile($tempSQLFile, $backupFileName);
        $zip->close();
        
        // Send file to browser
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFileName . '"');
        header('Content-Length: ' . filesize($tempZipFile));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        
        readfile($tempZipFile);
        
        // Cleanup
        unlink($tempZipFile);
        unlink($tempSQLFile);
        exit;
    } else {
        die('Failed to create ZIP archive. Please ensure ZipArchive extension is enabled.');
    }
} else {
    // Fallback: send SQL file directly if ZIP not available
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $backupFileName . '"');
    header('Content-Length: ' . filesize($tempSQLFile));
    echo $sqlDump;
    unlink($tempSQLFile);
    exit;
}




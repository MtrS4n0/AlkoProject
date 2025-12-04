<?php

require_once("config.php");
require_once("view.php");
require_once("controller.php");

use Shuchkin\SimpleXLSX;
// Set default charset
$cs = ini_get("default_charset");

// Vars
$columnNames = [];
$columnNamesMap = [];
$alkoData = [];
$priceListDate = "";

// Create map for column names to their indexes
function createColumnNamesMap($cn) {
    $cnMap = [];
    for($i = 0; $i < count($cn); $i++) {
        $cnMap[$cn[$i]] = $i;
    }
    return $cnMap;
}
// Initialize model by loading data from xlsx file
function initModel($local_filename_xlsx) {
    global $priceListDate;
    
    if ($xlsx = SimpleXLSX::parse($local_filename_xlsx)) {
        $rows = $xlsx->rows();
        $priceListDate = $rows[0][0];     // first row contains date
        $columnNames   = $rows[3];        // header row
        $columnNamesMap = createColumnNamesMap($columnNames);
        $rawData       = array_slice($rows, 4); // data starts at row 4

        // Create associative array for each product with their column names
        $alkoData = [];
        foreach ($rawData as $r) {
            $assoc = [];
            foreach ($columnNamesMap as $colName => $idx) {
                $assoc[$colName] = $r[$idx] ?? null; // use null if missing
            }
            $alkoData[] = $assoc;
        }

        return [$alkoData, $columnNamesMap];
    } else {
        echo SimpleXLSX::parseError();
        return [[], []];
    }
}

// Filenames
$remote_filename_xlsx ="https://www.alko.fi/INTERSHOP/static/WFS/Alko-OnlineShop-Site/-/Alko-OnlineShop/fi_FI/Alkon%20Hinnasto%20Tekstitiedostona/alkon-hinnasto-tekstitiedostona.xlsx";
$local_filename_xlsx = __DIR__ . "/data/alko_hinnasto.xlsx";

// Fetch and save the xlsx file from remote URL
function fetchXlsx($remote_filename_xlsx, $local_filename_xlsx) {
    $xlsxContent = file_get_contents($remote_filename_xlsx);
    if($xlsxContent === false) {
        echo ("Failed to fecth URL content.");
        return false;
    }
    echo "Fetch successful. ";
    // Save to local filé
    $bytesWritten = file_put_contents($local_filename_xlsx , $xlsxContent);
    if($bytesWritten === false) {
        echo "Error: cannot save file.";
        return false;
    }
    // Great success
    echo "Saved $bytesWritten bytes to $local_filename_xlsx.";
    return true;
}

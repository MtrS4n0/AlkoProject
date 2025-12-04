<?php
// Create table headers
function createColumnHeaders($columns2Include) {
    $t = "<thead><tr>";
    for($i = 0; $i < count($columns2Include); $i++ ) {
        $val = $columns2Include[$i];
        $t .= '<th scope="col">'.$val."</th>";
    }
    $t .= "</tr></thead>";    
    return $t;
}
// Create a table row for a product
function createTableRow($product,$columns2Include) {
    $t = "<tr>";
    foreach($columns2Include as $i => $columnName) {
        $item = $product[$columnName] ?? '';
        if($i == 0) {
            $t .= '<th scope="row">'.$item.'</th>';
        } else {
            $t .= "<td>".$item."</td>";
        }
    }
    $t .= "</tr>";    
    return $t;    
}

// Create html table for alko products
function createAlkoProductsTable($products, $columns2Include, $columnNamesMap, $filters, $tblId) {
    $limitCounter = 0;
    $limitCounterLow = $filters['LIMIT']*$filters['PAGE'];
    $limitCounterHigh = $limitCounterLow + $filters['LIMIT'];
    
    if($tblId != null) {
        $t = "<table id=\"$tblId\" class=\"table\">";    
    } else {
        $t = '<table class="table">';    
    }
    $t .= createColumnHeaders($columns2Include); 
    $t .= '<tbody>';
    foreach($products as $product) {
        $product = $product ?? [];
        
        // Filters for TYPE, COUNTRY, BOTTLESIZE, PRICELOW, PRICEHIGH, ENERGYLOW, ENERGYHIGH
        $typeVal = $product['Tyyppi'] ?? '';
        if ($filters['TYPE'] !== null && $filters['TYPE'] !== 'ALL' && stripos($typeVal, (string)$filters['TYPE']) === false) continue;

        $countryVal = $product['Valmistusmaa'] ?? '';
        if ($filters['COUNTRY'] !== null && $filters['COUNTRY'] !== 'ALL' && stripos($countryVal, (string)$filters['COUNTRY']) === false) continue;

        $bottleVal = $product['Pullokoko'] ?? '';
        if ($filters['BOTTLESIZE'] !== null && $filters['BOTTLESIZE'] !== 'ALL' && stripos($bottleVal, (string)$filters['BOTTLESIZE']) === false) continue;
        
        $priceVal = isset($product['Hinta']) ? floatval(str_replace(',', '.', $product['Hinta'])) : null;
        if ($filters['PRICELOW'] !== null && $priceVal !== null && $priceVal < $filters['PRICELOW']) continue;
        if ($filters['PRICEHIGH'] !== null && $priceVal !== null && $priceVal > $filters['PRICEHIGH']) continue;

        $energyVal = isset($product['Energia kcal/100 ml']) ? floatval(str_replace(',', '.', $product['Energia kcal/100 ml'])) : null;
        if ($filters['ENERGYLOW'] !== null && $energyVal !== null && $energyVal < $filters['ENERGYLOW']) continue;
        if ($filters['ENERGYHIGH'] !== null && $energyVal !== null && $energyVal > $filters['ENERGYHIGH']) continue;

        
        // Limit items to include into table for pagination
        $limitCounter++;
        if($limitCounter > $limitCounterLow) {
            $t .= createTableRow($product, $columns2Include);
            if($limitCounter >= $limitCounterHigh) {
                break;
            }
        }
    }
    $t .= '</tbody>';
    $t .= "</table>";
    // Return table html
    return $t;
}
// Generate view based on mode
function generateView($alkoData, $filters, $tblId=null) {
    global $columns2Include, $columnNamesMap;
    // Determine mode and generate appropriate view
    if($filters['MODE'] === 'view') {
        $alkoProductTable = createAlkoProductsTable(
            $alkoData, $columns2Include, $columnNamesMap, $filters, $tblId);
        return $alkoProductTable;
     } else if ($filters['MODE'] === 'update') {
         // TODO: Update the csv file | Too afraid to delete it now
         return "<h2>Update csv file from original source</h2>";
     } else {
         // TODO unknown command | Too afraid to delete it now
         return "<h2>Unknown command </h2>";
     }
}
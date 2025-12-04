<?php

function handleRequest() {
    global $alkoData;
    $filters = [];
    
    // Get filter parameters from GET request
    $filters['MODE'] = $_GET['mode'] ?? "view";
    $filters['TYPE'] = ($_GET['type'] ?? 'ALL') !== 'ALL' ? $_GET['type'] : null;
    $filters['COUNTRY'] = ($_GET['country'] ?? 'ALL') !== 'ALL' ? $_GET['country'] : null;
    $filters['BOTTLESIZE'] = ($_GET['bottle_size'] ?? 'ALL') !== 'ALL' ? $_GET['bottle_size'] : null;
    $filters['LIMIT'] = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : 25;
    $filters['PAGE'] = isset($_GET['page']) ? max(0, intval($_GET['page'])) : 0;
    $filters['PRICELOW'] = isset($_GET['priceLow']) && $_GET['priceLow'] !== '' ? floatval($_GET['priceLow']) : null;
    $filters['PRICEHIGH'] = isset($_GET['priceHigh']) && $_GET['priceHigh'] !== '' ? floatval($_GET['priceHigh']) : null;
    $filters['ENERGYLOW'] = isset($_GET['energyLow']) && $_GET['energyLow'] !== '' ? floatval($_GET['energyLow']) : null;
    $filters['ENERGYHIGH'] = isset($_GET['energyHigh']) && $_GET['energyHigh'] !== '' ? floatval($_GET['energyHigh']) : null;


    // Apply filters to data
    $filteredData = array_filter($alkoData, function($row) use ($filters) {
        if ($filters['TYPE'] !== null && stripos($row['Tyyppi'] ?? '', (string)$filters['TYPE']) === false) return false;
        if ($filters['COUNTRY'] !== null && stripos($row['Valmistusmaa'] ?? '', (string)$filters['COUNTRY']) === false) return false;
        if ($filters['BOTTLESIZE'] !== null && stripos($row['Pullokoko'] ?? '', (string)$filters['BOTTLESIZE']) === false) return false;

        if ($filters['PRICELOW'] || $filters['PRICEHIGH']) {
            $price = isset($row['Hinta']) ? floatval(str_replace(',', '.', $row['Hinta'])) : null;
            if ($filters['PRICELOW'] && $price < $filters['PRICELOW']) return false;
            if ($filters['PRICEHIGH'] && $price > $filters['PRICEHIGH']) return false;
        }
        if ($filters['ENERGYLOW'] || $filters['ENERGYHIGH']) {
            $energy = isset($row['Energia kcal/100 ml']) ? floatval(str_replace(',', '.', $row['Energia kcal/100 ml'])) : null;
            if ($filters['ENERGYLOW'] && $energy < $filters['ENERGYLOW']) return false;
            if ($filters['ENERGYHIGH'] && $energy > $filters['ENERGYHIGH']) return false;
        }
        return true;
        });
    // Important: reindex array 
    return [$filters, array_values($filteredData)]; 
    }
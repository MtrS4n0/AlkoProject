<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <title>Alkon tuotekatalogi</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" integrity="sha384-JcKb8q3iqJ61gNV9KGb8thSsNjpSL0n8PARn9HuZOnIxN0hoP+VmmDGMN5t9UJ0Z" crossorigin="anonymous">
        <link rel="stylesheet" href="styles.css">
    </head>
    <body>
        <?php
        // Troubleshooting lines, uncomment to see errors
        // ini_set('display_errors', 1);
        // ini_set('display_startup_errors', 1);
        // error_reporting(E_ALL);

        // Require necessary files
        require("model.php");
        require_once("controller.php");
        require_once("view.php");
        require_once __DIR__ . '/vendor/autoload.php';

        // Check that SimpleXLSX class is available
        if (!class_exists('\Shuchkin\SimpleXLSX')) {
            die("SimpleXLSX not found — check composer install and autoload path.");
        }

        // Filenames
        $remote_filename_xlsx = "https://www.alko.fi/INTERSHOP/static/WFS/Alko-OnlineShop-Site/-/Alko-OnlineShop/fi_FI/Alkon%20Hinnasto%20Tekstitiedostona/alkon-hinnasto-tekstitiedostona.xlsx";
        $local_filename_xlsx = __DIR__ . "/data/alko_hinnasto.xlsx";

        // Manual update function junction
        if (isset($_POST['update'])) {
            if (fetchXlsx($remote_filename_xlsx, $local_filename_xlsx)) {
                echo "Updated successfully!";
            } else {
                echo "Update failed.";
            }
        }

        // Parse and load data
        [$alkoData, $columnNamesMap] = initModel($local_filename_xlsx); // Full data
        list($filters, $filteredData) = handleRequest($alkoData, $columnNamesMap); // Apply filters
        $alkoProductTable = generateView($filteredData, $filters, 'products'); // Generate HTML table
        // Get rows and date info
        $rowsFound = count($filteredData);
        echo "<div id=\"tbl-header\" class=\"alert alert-success\" role=\"\"> $priceListDate (Total items $rowsFound)</div>";

        // For debugging: list all unique product types
        // echo "<pre>";
        // print_r(array_unique(array_column($alkoData, 'Tyyppi')));
        // echo "</pre>";

        // Get current page
        $currpage = isset($filters['PAGE']) ? $filters['PAGE'] : 0;

        // Array for building query strings
        $filterParams = [];
        // Add GET if not empty for each filter
        if (!empty($_GET['type'])) $filterParams['type'] = $_GET['type'];
        if (!empty($_GET['country'])) $filterParams['country'] = $_GET['country'];
        if (!empty($_GET['bottle_size'])) $filterParams['bottle_size'] = $_GET['bottle_size'];
        if (!empty($_GET['priceLow'])) $filterParams['priceLow'] = $_GET['priceLow'];
        if (!empty($_GET['priceHigh'])) $filterParams['priceHigh'] = $_GET['priceHigh'];
        if (!empty($_GET['energyLow'])) $filterParams['energyLow'] = $_GET['energyLow'];
        if (!empty($_GET['energyHigh'])) $filterParams['energyHigh'] = $_GET['energyHigh'];

        // Pagination calculations
        $totalRows = count($filteredData);
        $limit     = $filters['LIMIT'];
        $currPage  = isset($filters['PAGE']) ? (int)$filters['PAGE'] : 0;
        $maxPage   = max(0, ceil($totalRows / $limit) - 1);
        // Calculate Prev/Next page numbers
        $prevPage  = ($currPage > 0 ? $currPage - 1 : 0);
        $nextPage  = ($currPage < $maxPage ? $currPage + 1 : $maxPage);
        // Disabled when at the ends
        $prevDisabled = ($currPage <= 0) ? 'disabled' : '';
        $nextDisabled = ($currPage >= $maxPage) ? 'disabled' : '';

        // Build query strings for Prev/Next buttons
        $prevQuery = http_build_query(array_merge($filterParams, ['page' => $prevPage]));
        $nextQuery = http_build_query(array_merge($filterParams, ['page' => $nextPage]));

        // Toolbar start in bootstrap style
        echo "<div class='btn-toolbar mb-3 d-flex align-items-center' role='toolbar'>";

        // Prev/Next
        echo "<div class='btn-group mr-2 align-items-center' role='group'>";
        echo "<a href='./index.php?$prevQuery' class='btn btn-primary $prevDisabled'>Prev</a>";
        echo "<a href='./index.php?$nextQuery' class='btn btn-primary $nextDisabled'>Next</a>";
        echo "</div>";

        // Filter form
        echo "<form method='get' class='form-inline mr-2'>";

        // Type filter
        $types = array_unique(array_column($alkoData, 'Tyyppi'));
        sort($types);
        echo '<select name="type" class="form-control form-control-sm mr-1">';
        $typeSelected = $_GET['type'] ?? 'ALL';
        echo '<option value="ALL"' . ($typeSelected === 'ALL' ? ' selected' : '') . '>All types</option>';
        foreach ($types as $type) {
            $selected = ($typeSelected === $type) ? ' selected' : '';
            echo '<option value="' . htmlspecialchars($type, ENT_QUOTES) . '"' . $selected . '>' . htmlspecialchars($type) . '</option>';
        }
        echo '</select>';

        // Country filter
        $countries = array_unique(array_column($alkoData, 'Valmistusmaa'));
        sort($countries);
        echo '<select name="country" class="form-control form-control-sm mr-1">';
        $countrySelected = $_GET['country'] ?? 'ALL';
        echo '<option value="ALL"' . ($countrySelected === 'ALL' ? ' selected' : '') . '>Select country</option>';
        foreach ($countries as $country) {
            $selected = ($countrySelected === $country) ? ' selected' : '';
            echo '<option value="' . htmlspecialchars($country, ENT_QUOTES) . '"' . $selected . '>' . htmlspecialchars($country) . '</option>';
        }
        echo '</select>';

        // Bottle size filter
        $bottleSizes = array_unique(array_column($alkoData, 'Pullokoko'));
        sort($bottleSizes);
        echo '<select name="bottle_size" class="form-control form-control-sm mr-1">';
        $bottleSelected = $_GET['bottle_size'] ?? 'ALL';
        echo '<option value="ALL"' . ($bottleSelected === 'ALL' ? ' selected' : '') . '>All sizes</option>';
        foreach ($bottleSizes as $size) {
            $selected = ($bottleSelected === $size) ? ' selected' : '';
            echo '<option value="' . htmlspecialchars($size, ENT_QUOTES) . '"' . $selected . '>' . htmlspecialchars($size) . '</option>';
        }
        echo '</select>';

        // Price range filter
        echo "<input type='number' step='0.01' name='priceLow' placeholder='Min price' value='" . (isset($_GET['priceLow']) ? $_GET['priceLow'] : '') . "' class='form-control form-control-sm mr-1'>";
        echo "<input type='number' step='0.01' name='priceHigh' placeholder='Max price' value='" . (isset($_GET['priceHigh']) ? $_GET['priceHigh'] : '') . "' class='form-control form-control-sm mr-1'>";

        // Energy range filter
        echo "<input type='number' name='energyLow' placeholder='Min kcal' value='" . (isset($_GET['energyLow']) ? $_GET['energyLow'] : '') . "' class='form-control form-control-sm mr-1'>";
        echo "<input type='number' name='energyHigh' placeholder='Max kcal' value='" . (isset($_GET['energyHigh']) ? $_GET['energyHigh'] : '') . "' class='form-control form-control-sm mr-1'>";

        // Filter button
        echo "<button type='submit' class='btn btn-primary'>Set Filter</button>";

        // End filter form
        echo "</form>";

        // Update
        echo "<div class='btn-group' role='group'>";
        echo "<form method='post' style='display:inline;'>";
        echo "<button type='submit' name='update' class='btn btn-primary btn-sm'>Update Price List</button>";
        echo "</form>";
        echo "</div>";

        echo "</div>"; // end toolbar
        // display products table here
        echo $alkoProductTable;
        ?>
    </body>
</html>

# Alkon tuotekatalogi / Alko's product catalog

This PHP-app shows the pricelisting and product catalog of Alko with columns: number, name, bottle size, price, price per litre, type,
country of origin, year, alcohol % and energy kcal/100 ml
and a UI to use filters: type, origin, bottle size, price, energy contents

App is built with MVC-structure and utilizes SimpleXLSX-library to read remote Excel file.

## Project structure

- **index.php**  
    Loads model, controller and view and builds the UI<br>
        - Checks if SimpleXLSX-library is available<br>
        - Displays **Update Price List** button connected to remote Excel from Alko's website<br>
        - Gathers filters (type, origin, bottle size, price, energy)<br>
        - Buttons for paging<br>
        - Displays products in a HTML table

- **model.php**<br>
    Reads data and formats the model for the table<br>
        - `initModel()` parses XLSX file with SimpleXLSX library<br>
            - First row = Date<br>
            - Forth row = Column header<br>
            - Fifth row = Actual data<br>
            - Transforms to assosiative table<br>
        - `fetchXlsx()` fetches table from Alko's website and saves it as `data/alko_hinnasto.xlsx` file<br>
        - `createColumnNamesMap()` creates index map from headers

- **controller.php** <br>
    Includes `handleRequest()` function that reads filters from `$_GET` parameters and filters data
        - Drop down menus for **Type, Origin, Bottle size**<br>
        - **Min** and **max** for price <br>
        - Paging with `LIMIT` and `PAGE`<br>
    Returns used filters and filtered data

- **view.php**  <br>
    Generates HTML view<br>
        - `createColumnHeaders()` creates table headers<br>
        - `createTableRow()` product row<br>
        - `createAlkoProductsTable()` builds table according to filters and paging<br>
        - `generateView()` chooses `MODE` for `view`, `update` and `unknown`

- **config.php**  <br>
    Defines columns to include in the display

- **styles.css**  <br>
    Styles of the UI

- **data/alko_hinnasto.xlsx**  <br>
    Local data file

- **vendor/**  <br>
    Libraries installed by Composer (e.g. SimpleXLSX)

## Data flow

1. **Fetching the file**<br>
    Remote XLSX file is located at Alko's official website:<br>
        https://www.alko.fi/INTERSHOP/static/WFS/Alko-OnlineShop-Site/-/Alko-OnlineShop/fi_FI/Alkon%20Hinnasto%20Tekstitiedostona/alkon-hinnasto-tekstitiedostona.xlsx<br>
    Function `fetchXlsx()` in `model.php` downloads this file and saves it locally as `data/alko_hinnasto.xlsx`.

2. **Reading the file**<br>
    Function `initModel()` in `model.php` parses the local XLSX file using the SimpleXLSX library.<br>
    First row contains the date of the price list.<br>
    Fourth row contains column headers.<br>
    Data starts from fifth row.

3. **Transforming the data**<br>
    Each row is converted into associative PHP array where keys are column names (e.g. `Tyyppi`, `Valmistusmaa`, `Hinta`).<br>
    All rows are stored in `$alkoData`.<br>
    Column headers are mapped into `$columnNamesMap`.

4. **Filtering and displaying**<br>
    `controller.php` applies filters (type, origin, bottle size, price, energy).<br>
    `view.php` generates the HTML table based on filtered data.<br>
    `index.php` puts everything together and shows the UI with filters, paging, and update button.
